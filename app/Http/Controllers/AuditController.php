<?php

namespace App\Http\Controllers;

use Spatie\Activitylog\Models\Activity;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index()
    {
        $this->authorize('audit.view');
        
        // Fetch recent logs
        $logs = Activity::with('causer')
            ->orderByDesc('id')
            ->take(100)
            ->get();

        return view('audit.logs', compact('logs'));
    }
}
