<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expense;
use App\Models\LabOrder;
use App\Models\OrderTest;
use Illuminate\Http\Request;

class ReportAnalyticsController extends Controller
{
    public function lab()
    {
        $this->authorize('reports.view');

        // Clinical counts
        $totalTestsCount = OrderTest::count();
        
        $statusBreakdown = OrderTest::select('result_status', \DB::raw('count(*) as total'))
            ->groupBy('result_status')
            ->get()
            ->pluck('total', 'result_status')
            ->toArray();

        $departmentBreakdown = OrderTest::join('tests', 'order_tests.test_id', '=', 'tests.id')
            ->join('test_departments', 'tests.test_department_id', '=', 'test_departments.id')
            ->select('test_departments.name', \DB::raw('count(*) as total'))
            ->groupBy('test_departments.name')
            ->get();

        return view('reports.analytics_lab', compact('totalTestsCount', 'statusBreakdown', 'departmentBreakdown'));
    }

    public function revenue()
    {
        $this->authorize('billing.view');

        // Financial sums
        $accruedBilling = Invoice::sum('total');
        $cashCollected = Invoice::sum('amount_paid');
        $totalDues = Invoice::sum('amount_due');
        $totalExpenses = Expense::sum('amount');
        
        $netProfit = $cashCollected - $totalExpenses;

        $monthlyCollections = Invoice::select(
            \DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
            \DB::raw('SUM(amount_paid) as total')
        )
        ->groupBy('month')
        ->orderBy('month')
        ->get();

        return view('reports.analytics_revenue', compact('accruedBilling', 'cashCollected', 'totalDues', 'totalExpenses', 'netProfit', 'monthlyCollections'));
    }
}
