<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\DashboardMetricsService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $caps = DashboardMetricsService::getCapabilities($user);

        // If user has no operational dashboard permissions, route to employee portal
        $hasAnyOperationalCap = collect($caps)->contains(true);
        if (! $hasAnyOperationalCap) {
            return redirect()->route('portal.dashboard');
        }

        $dateRange = (string) $request->input('date_range', 'today');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $chartDays = (int) $request->input('chart_days', 7);

        $dashboard = DashboardMetricsService::getDashboardData($user, $dateRange, $dateFrom, $dateTo, $chartDays);
        $presets = DashboardMetricsService::DATE_PRESETS;
        $labName = Setting::get('lab_name', 'Barak Pathology Laboratory');
        $currentDate = Carbon::now(PaymentService::getTimezone())->format('l, d M Y');

        return view('dashboards.overview', compact('dashboard', 'presets', 'labName', 'currentDate'));
    }

    public function data(Request $request)
    {
        $user = Auth::user();
        $caps = DashboardMetricsService::getCapabilities($user);
        if (! collect($caps)->contains(true)) {
            abort(403, 'Unauthorized dashboard access.');
        }

        $dateRange = (string) $request->input('date_range', 'today');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $chartDays = (int) $request->input('chart_days', 7);
        $refresh = $request->boolean('refresh');

        $payload = DashboardMetricsService::getDashboardData($user, $dateRange, $dateFrom, $dateTo, $chartDays, $refresh);

        return response()->json($payload);
    }
}
