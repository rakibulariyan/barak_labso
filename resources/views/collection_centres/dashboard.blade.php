@extends('layouts.app')

@section('title', 'Collection Centre Dashboard')

@section('content')
<div class="container-fluid pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-clinic-medical text-primary mr-2"></i>Collection Centre Dashboard</h1>
            <p class="text-muted mb-0">Centre-wise registration, report turnaround, and billing overview.</p>
        </div>
        <form class="form-inline mt-2 mt-md-0" method="GET" action="{{ route('collection-centres.dashboard') }}">
            <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm mr-2" aria-label="From date">
            <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm mr-2" aria-label="To date">
            <select name="collection_centre_id" class="form-control form-control-sm mr-2" aria-label="Collection Centre">
                @if(!\App\Services\CollectionCentreAccess::isCcUser())
                    <option value="">All Centres</option>
                @endif
                @foreach($centres as $c)
                    <option value="{{ $c->id }}" @selected((string) $selectedCentre === (string) $c->id)>{{ $c->display_name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-primary shadow-sm mr-1">
                <i class="fas fa-filter mr-1"></i> Apply
            </button>
            <a href="{{ route('collection-centres.dashboard') }}" class="btn btn-sm btn-light">Reset</a>
        </form>
    </div>

    <div class="row">
        @foreach([
            ['Total Centres', number_format($totalCentres), 'primary', 'fa-clinic-medical'],
            ['Active Centres', number_format($activeCentres), 'success', 'fa-check-circle'],
            ['Registrations', number_format($registrations), 'info', 'fa-user-plus'],
            ['Test Orders', number_format($orders), 'indigo', 'fa-vials'],
            ['Pending Reports', number_format($pending), 'warning', 'fa-clock'],
            ['Released Reports', number_format($released), 'success', 'fa-file-medical'],
            ['Total Billing', '₹' . number_format($billing, 2), 'primary', 'fa-file-invoice-dollar'],
            ['Outstanding Dues', '₹' . number_format($outstanding, 2), 'danger', 'fa-exclamation-circle'],
        ] as $card)
            <div class="col-6 col-md-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-{{ $card[2] }}"><i class="fas {{ $card[3] }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $card[0] }}</span>
                        <span class="info-box-number">{{ $card[1] }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card card-outline card-primary shadow-sm mt-2">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-chart-bar mr-2"></i>Centre-wise Registrations</h3>
            @if(auth()->user()->hasPermission('collection_centres.manage'))
                <a href="{{ route('collection-centres.index') }}" class="btn btn-sm btn-outline-primary ml-auto">
                    <i class="fas fa-cog mr-1"></i> Manage Centres
                </a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Collection Centre</th>
                        <th class="text-right">Registrations</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byCentre as $row)
                        <tr>
                            <td class="font-weight-semibold">
                                @if($row->collectionCentre)
                                    <a href="{{ route('collection-centres.show', $row->collectionCentre->id) }}">
                                        {{ $row->collectionCentre->display_name }}
                                    </a>
                                @else
                                    Main Laboratory
                                @endif
                            </td>
                            <td class="text-right font-weight-bold">{{ number_format($row->total) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="text-center text-muted py-4">
                                <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                No registrations found for the selected date range.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
