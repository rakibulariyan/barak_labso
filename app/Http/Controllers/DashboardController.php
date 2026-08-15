<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\LabOrder;
use App\Models\Invoice;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\LeaveApplication;
use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\OrderTest;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Identify role (highest privilege first: admin -> pathologist -> technician -> receptionist -> employee portal default)
        if ($user->hasRole('admin')) {
            return $this->adminDashboard();
        } elseif ($user->hasRole('pathologist')) {
            return $this->pathologistDashboard();
        } elseif ($user->hasRole('technician')) {
            return $this->technicianDashboard();
        } elseif ($user->hasRole('receptionist')) {
            return $this->receptionistDashboard();
        } else {
            return redirect()->route('portal.dashboard');
        }
    }

    private function adminDashboard()
    {
        $today = date('Y-m-d');
        
        $metrics = [
            'today_patients' => Patient::whereDate('created_at', $today)->count(),
            'today_orders' => LabOrder::whereDate('created_at', $today)->count(),
            'today_revenue' => Invoice::whereDate('created_at', $today)->sum('amount_paid'),
            'pending_results' => OrderTest::where('result_status', 'pending')->count(),
            'pending_verification' => OrderTest::where('result_status', 'submitted')->count(),
            'reports_released' => LabOrder::where('status', 'released')->whereDate('updated_at', $today)->count(),
            
            // Employee metrics
            'total_employees' => Employee::count(),
            'present_today' => Attendance::whereDate('date', $today)
                ->whereHas('status', function($q) { $q->where('counts_as_present', true); })->count(),
            'absent_today' => Attendance::whereDate('date', $today)
                ->whereHas('status', function($q) { $q->where('code', 'A'); })->count(),
            'on_leave' => Attendance::whereDate('date', $today)
                ->whereHas('status', function($q) { $q->where('code', 'OL'); })->count(),
            'pending_leaves' => LeaveApplication::where('status', 'pending')->count(),
            
            // Financials
            'today_expenses' => Expense::whereDate('expense_date', $today)->sum('amount'),
            'monthly_expenses' => Expense::whereMonth('expense_date', date('m'))->whereYear('expense_date', date('Y'))->sum('amount'),
            
            // Inventory
            'low_stock_items' => InventoryItem::all()->filter(function($item) {
                return $item->stock <= $item->minimum_stock;
            })->count(),
        ];

        return view('dashboards.admin', compact('metrics'));
    }

    private function pathologistDashboard()
    {
        $today = date('Y-m-d');
        
        $metrics = [
            'pending_verification' => OrderTest::where('result_status', 'submitted')->count(),
            'corrections_requested' => OrderTest::where('result_status', 'correction_required')->count(),
            'approved_today' => LabOrder::where('status', 'verified')->whereDate('updated_at', $today)->count(),
            'released_today' => LabOrder::where('status', 'released')->whereDate('updated_at', $today)->count(),
        ];

        return view('dashboards.pathologist', compact('metrics'));
    }

    private function technicianDashboard()
    {
        $metrics = [
            'pending_results' => OrderTest::where('result_status', 'pending')->count(),
            'corrections_requested' => OrderTest::where('result_status', 'correction_required')->count(),
            'submitted_results' => OrderTest::where('result_status', 'submitted')->count(),
            'completed_results' => OrderTest::where('result_status', 'verified')->count(),
        ];

        return view('dashboards.technician', compact('metrics'));
    }

    private function receptionistDashboard()
    {
        $today = date('Y-m-d');

        $metrics = [
            'today_patients' => Patient::whereDate('created_at', $today)->count(),
            'today_orders' => LabOrder::whereDate('created_at', $today)->count(),
            'today_billing' => Invoice::whereDate('created_at', $today)->sum('total'),
            'pending_payments' => Invoice::where('payment_status', 'pending')->count(),
            'reports_ready' => LabOrder::where('status', 'released')->count(),
        ];

        return view('dashboards.receptionist', compact('metrics'));
    }
}
