<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    /**
     * Map of technical model/subject types to human-readable component labels.
     */
    public const COMPONENT_MAP = [
        'LabOrder' => 'Lab Order',
        'App\\Models\\LabOrder' => 'Lab Order',
        'lab_orders' => 'Lab Order',
        'Patient' => 'Patient',
        'App\\Models\\Patient' => 'Patient',
        'Invoice' => 'Invoice',
        'App\\Models\\Invoice' => 'Invoice',
        'Expense' => 'Expense',
        'App\\Models\\Expense' => 'Expense',
        'ReferralPartner' => 'Referral Partner',
        'App\\Models\\ReferralPartner' => 'Referral Partner',
        'Setting' => 'Lab Configuration',
        'App\\Models\\Setting' => 'Lab Configuration',
        'settings' => 'Lab Configuration',
        'PrefixIdConfig' => 'Prefix ID Config',
        'App\\Models\\PrefixIdConfig' => 'Prefix ID Config',
        'Test' => 'Test Master',
        'App\\Models\\Test' => 'Test Master',
        'User' => 'User Account',
        'App\\Models\\User' => 'User Account',
        'Employee' => 'Employee Record',
        'App\\Models\\Employee' => 'Employee Record',
        'Payment' => 'Payment / Collection',
        'App\\Models\\Payment' => 'Payment / Collection',
        'ReferralSettlement' => 'Referral Settlement',
        'App\\Models\\ReferralSettlement' => 'Referral Settlement',
    ];

    public function index(Request $request)
    {
        $this->authorize('audit.view');

        $query = Activity::with('causer')->orderByDesc('id');

        // 1. Date Range Filter
        $dateRange = $request->input('date_range', 'all');
        $tz = config('app.timezone', 'Asia/Kolkata');
        $now = Carbon::now($tz);

        if ($dateRange === 'today') {
            $query->whereDate('created_at', $now->toDateString());
        } elseif ($dateRange === 'yesterday') {
            $query->whereDate('created_at', $now->copy()->subDay()->toDateString());
        } elseif ($dateRange === 'this_week') {
            $query->whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()]);
        } elseif ($dateRange === 'this_month') {
            $query->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);
        } elseif ($dateRange === 'last_month') {
            $lastMonth = $now->copy()->subMonth();
            $query->whereBetween('created_at', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()]);
        } elseif ($dateRange === 'custom') {
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }
        }

        // 2. User / Employee Filter
        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('causer_id', $request->user_id);
        }

        // 3. Component Filter
        if ($request->filled('component') && $request->component !== 'all') {
            $comp = $request->component;
            $query->where(function ($q) use ($comp) {
                $q->where('subject_type', 'like', "%{$comp}%")
                  ->orWhere('log_name', 'like', "%{$comp}%");
            });
        }

        // 4. Action / Event Filter
        if ($request->filled('action') && $request->action !== 'all') {
            $action = strtolower($request->action);
            $query->where(function ($q) use ($action) {
                $q->where('event', $action)
                  ->orWhere('description', 'like', "%{$action}%");
            });
        }

        // 5. Keyword Search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('subject_id', 'like', "%{$search}%")
                  ->orWhere('properties', 'like', "%{$search}%")
                  ->orWhereHasMorph('causer', [User::class], function ($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('employee_id', 'like', "%{$search}%");
                  });
            });
        }

        // Pagination
        $perPage = (int)$request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $logs = $query->paginate($perPage)->withQueryString();

        // Prepare users for filter dropdown
        $users = User::orderBy('name')->get();

        // Available component options
        $components = [
            'LabOrder' => 'Lab Order',
            'Setting' => 'Lab Configuration',
            'PrefixIdConfig' => 'Prefix ID Config',
            'Patient' => 'Patient',
            'Invoice' => 'Invoice',
            'Expense' => 'Expense',
            'ReferralPartner' => 'Referral Partner',
            'ReferralSettlement' => 'Referral Settlement',
            'Test' => 'Test Master',
            'User' => 'User Account',
            'Employee' => 'Employee Record',
            'Payment' => 'Payment / Collection',
        ];

        return view('audit.logs', compact('logs', 'users', 'components', 'dateRange'));
    }

    public function destroy($id)
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Only administrators can delete audit log records.');
        }

        $log = Activity::findOrFail($id);
        $desc = $log->description;
        $log->delete();

        return redirect()->back()->with('success', "Audit log record #{$id} deleted successfully.");
    }

    public function bulkDestroy(Request $request)
    {
        if (!auth()->user()?->hasRole('admin')) {
            abort(403, 'Only administrators can delete audit log records.');
        }

        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|exists:activity_log,id',
        ]);

        $count = Activity::whereIn('id', $request->ids)->delete();

        return redirect()->back()->with('success', "Successfully deleted {$count} selected audit log record(s).");
    }

    /**
     * Map model subject type or log name to friendly display name.
     */
    public static function getComponentDisplayName(?string $subjectType, ?string $logName = null): string
    {
        if ($subjectType) {
            $baseName = class_basename($subjectType);
            if (isset(self::COMPONENT_MAP[$baseName])) {
                return self::COMPONENT_MAP[$baseName];
            }
            if (isset(self::COMPONENT_MAP[$subjectType])) {
                return self::COMPONENT_MAP[$subjectType];
            }
            return preg_replace('/(?<!\ )[A-Z]/', ' $0', $baseName);
        }

        if ($logName && $logName !== 'default') {
            if (isset(self::COMPONENT_MAP[$logName])) {
                return self::COMPONENT_MAP[$logName];
            }
            return ucwords(str_replace(['_', '-'], ' ', $logName));
        }

        return 'System Configuration';
    }
}
