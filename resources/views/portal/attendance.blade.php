@extends('layouts.app')

@section('title', 'My Attendance')
@section('page-title', 'My Attendance Summary')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('portal.dashboard') }}">My Portal</a></li>
    <li class="breadcrumb-item active">My Attendance</li>
@endsection

@section('content')
<div class="card card-primary card-outline mb-4">
    <div class="card-body">
        <form action="{{ route('portal.attendance') }}" method="GET" class="form-inline">
            <div class="form-group mr-3">
                <label for="month" class="mr-2 font-weight-bold">Month:</label>
                <select name="month" id="month" class="form-control">
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ sprintf('%02d', $m) }}" {{ $month == sprintf('%02d', $m) ? 'selected' : '' }}>
                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endfor
                </select>
            </div>
            
            <div class="form-group mr-3">
                <label for="year" class="mr-2 font-weight-bold">Year:</label>
                <select name="year" id="year" class="form-control">
                    @for($y = date('Y') - 2; $y <= date('Y'); $y++)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1"></i> View</button>
        </form>
    </div>
</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h5 class="m-0 font-weight-bold text-info">
            <i class="fas fa-calendar-alt mr-2"></i> Attendance Log for {{ date('F Y', mktime(0, 0, 0, $month, 1, $year)) }}
        </h5>
    </div>
    <div class="card-body p-0">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Check In</th>
                    <th>Check Out</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $att)
                    <tr>
                        <td class="font-weight-bold">{{ $att->date->format('d-M-Y') }}</td>
                        <td>
                            <span class="badge badge-{{ $att->status->color }} px-3 py-1 font-weight-bold text-sm">
                                {{ $att->status->name }}
                            </span>
                        </td>
                        <td>{{ $att->check_in ? date('h:i A', strtotime($att->check_in)) : '-' }}</td>
                        <td>{{ $att->check_out ? date('h:i A', strtotime($att->check_out)) : '-' }}</td>
                        <td>{{ $att->remarks ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No attendance marked for this month.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
