@extends('layouts.app')

@section('title', 'Test Master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Tests</h1>
            <p class="text-muted mb-0">Manage laboratory tests, pricing, parameters, and reference ranges.</p>
        </div>
        <div>
            <a href="{{ route('tests.download-prices') }}" class="btn btn-outline-success btn-custom mr-2">
                <i class="fas fa-download mr-2"></i> Download Price List
            </a>
            @can('settings.edit')
                <a href="{{ route('tests.create') }}" class="btn btn-primary btn-custom">
                    <i class="fas fa-plus mr-2"></i> Add Test
                </a>
            @endcan
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-4 mb-xl-0">
            <div class="card card-kpi gradient-primary text-white border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-weight-bold small">Total Tests</div>
                            <div class="h2 mb-0 font-weight-bold mt-1">{{ $totalTests }}</div>
                        </div>
                        <div class="icon-shape bg-white-20 rounded-circle text-white">
                            <i class="fas fa-vial fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4 mb-xl-0">
            <div class="card card-kpi gradient-success text-white border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-weight-bold small">Active Tests</div>
                            <div class="h2 mb-0 font-weight-bold mt-1">{{ $activeTests }}</div>
                        </div>
                        <div class="icon-shape bg-white-20 rounded-circle text-white">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4 mb-xl-0">
            <div class="card card-kpi gradient-danger text-white border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-white-50 text-uppercase font-weight-bold small">Inactive Tests</div>
                            <div class="h2 mb-0 font-weight-bold mt-1">{{ $inactiveTests }}</div>
                        </div>
                        <div class="icon-shape bg-white-20 rounded-circle text-white">
                            <i class="fas fa-times-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body py-3">
            <form action="{{ route('tests.index') }}" method="GET" class="row align-items-center">
                <div class="col-md-6 mb-2 mb-md-0">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text bg-white border-right-0" style="border-radius: 0.5rem 0 0 0.5rem;">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                        </div>
                        <input type="text" name="search" class="form-control" style="border-radius: 0 0.5rem 0.5rem 0; border-left: 0;" placeholder="Search test name or code..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <select name="status" class="form-control" style="border-radius: 0.5rem;">
                        <option value="">All Status</option>
                        <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-secondary btn-custom w-100">
                        <i class="fas fa-filter mr-2"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tests Table Wrapper -->
    <div id="tests-table-wrapper">
        @include('tests.partials.table', ['tests' => $tests])
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    let searchTimer;
    const searchInput = $('input[name="search"]');
    const statusSelect = $('select[name="status"]');
    const tableWrapper = $('#tests-table-wrapper');

    window.performSearch = function(page = 1, customPerPage = null) {
        const query = searchInput.val();
        const status = statusSelect.val();
        const perPage = customPerPage || tableWrapper.find('.per-page-selector').first().val() || 15;

        tableWrapper.css('opacity', '0.5');

        $.ajax({
            url: "{{ route('tests.index') }}",
            type: 'GET',
            data: {
                search: query,
                status: status,
                per_page: perPage,
                page: page,
                ajax: 1
            },
            success: function(response) {
                tableWrapper.html(response);
                tableWrapper.css('opacity', '1');
                
                // Update browser URL without reloading
                const newUrl = new URL(window.location.href);
                if (query) newUrl.searchParams.set('search', query); else newUrl.searchParams.delete('search');
                if (status) newUrl.searchParams.set('status', status); else newUrl.searchParams.delete('status');
                newUrl.searchParams.set('per_page', perPage);
                newUrl.searchParams.set('page', page);
                window.history.replaceState({}, '', newUrl);
            },
            error: function() {
                tableWrapper.css('opacity', '1');
                console.error('Failed to fetch filtered tests.');
            }
        });
    };

    // Keyup search input with debounce
    searchInput.on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            window.performSearch(1);
        }, 250);
    });

    // Change status select
    statusSelect.on('change', function() {
        window.performSearch(1);
    });

    // Prevent default form submission
    searchInput.closest('form').on('submit', function(e) {
        e.preventDefault();
        window.performSearch(1);
    });

    // Intercept desktop and mobile pagination clicks dynamically
    $(document).on('click', '#tests-table-wrapper .custom-pagination-container a', function(e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (!href || href === '#' || href.startsWith('javascript:')) return;

        const url = new URL(href, window.location.origin);
        const page = url.searchParams.get('page') || 1;
        const perPage = url.searchParams.get('per_page') || tableWrapper.find('.per-page-selector').first().val() || 15;
        window.performSearch(page, perPage);
    });
});
</script>
@endpush
@endsection
