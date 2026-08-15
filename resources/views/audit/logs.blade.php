@extends('layouts.app')

@section('title', 'System Audit Trail')
@section('page-title', 'Security Audit Trail Log')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Audit Trail</li>
@endsection

@section('content')
<div class="card card-outline card-danger">
    <div class="card-header bg-light">
        <h5 class="m-0 font-weight-bold text-danger"><i class="fas fa-shield-alt mr-2"></i>System Operations Activity Logs</h5>
    </div>
    <div class="card-body p-0 text-sm">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th style="width: 150px;">Timestamp</th>
                    <th>Log Description</th>
                    <th>Component / Model</th>
                    <th>Causer Employee</th>
                    <th>Logged Properties</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="font-weight-bold">{{ $log->created_at->format('d-M-Y H:i:s') }}</td>
                        <td class="font-weight-bold text-primary">{{ $log->description }}</td>
                        <td><span class="badge badge-light border">{{ basename(str_replace('\\', '/', $log->subject_type)) }}</span></td>
                        <td>
                            @if($log->causer)
                                <span class="font-weight-bold">{{ $log->causer->name }}</span> <small class="text-muted">({{ $log->causer->employee_id }})</small>
                            @else
                                <span class="text-muted">System Scheduler</span>
                            @endif
                        </td>
                        <td>
                            @if($log->properties && count($log->properties) > 0)
                                <pre class="bg-light p-2 mb-0 rounded text-xs" style="max-height: 100px; overflow-y: auto;">{{ json_encode($log->properties, JSON_PRETTY_PRINT) }}</pre>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No activity logged in database trail.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
