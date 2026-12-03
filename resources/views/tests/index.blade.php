@extends('layouts.app')

@section('title', 'Test Master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div class="mb-2 mb-sm-0">
            <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Tests</h1>
            <p class="text-muted mb-0">Manage laboratory tests, pricing, parameters, and reference ranges.</p>
        </div>
        <div class="d-flex align-items-center flex-wrap">
            <div class="dropdown mr-2">
                <button type="button"
                        class="btn btn-outline-success btn-custom dropdown-toggle"
                        id="exportPriceListDropdown"
                        data-toggle="dropdown"
                        aria-haspopup="true"
                        aria-expanded="false">
                    <i class="fas fa-download mr-2" aria-hidden="true"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-right shadow border-0 py-1" aria-labelledby="exportPriceListDropdown" style="min-width: 190px;">
                    <a class="dropdown-item d-flex align-items-center py-2 js-export-link"
                       data-base-href="{{ route('tests.download-prices') }}"
                       href="{{ route('tests.download-prices', array_filter(['search' => $search, 'status' => $status])) }}">
                        <i class="fas fa-file-pdf text-danger mr-2" aria-hidden="true"></i>
                        <span>Export as PDF</span>
                    </a>
                    <a class="dropdown-item d-flex align-items-center py-2 js-export-link"
                       data-base-href="{{ route('tests.export-excel') }}"
                       href="{{ route('tests.export-excel', array_filter(['search' => $search, 'status' => $status])) }}">
                        <i class="fas fa-file-excel text-success mr-2" aria-hidden="true"></i>
                        <span>Export as Excel</span>
                    </a>
                </div>
            </div>
            @can('settings.edit')
                <a href="{{ route('tests.create') }}" id="openAddTestModalBtn" class="btn btn-primary btn-custom">
                    <i class="fas fa-plus mr-2" aria-hidden="true"></i> Add Test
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
                            <div class="h2 mb-0 font-weight-bold mt-1" id="summaryTotalTests">{{ $totalTests }}</div>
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
                            <div class="h2 mb-0 font-weight-bold mt-1" id="summaryActiveTests">{{ $activeTests }}</div>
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
                            <div class="h2 mb-0 font-weight-bold mt-1" id="summaryInactiveTests">{{ $inactiveTests }}</div>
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

@can('settings.edit')
<!-- Add Test Responsive Overlay Modal -->
<div class="modal fade test-master-modal" id="addTestModal" tabindex="-1" role="dialog" aria-labelledby="addTestModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title font-weight-bold text-dark" id="addTestModalTitle">
                    <i class="fas fa-plus-circle text-primary mr-2" aria-hidden="true"></i>New Test Registration
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route('tests.store') }}" method="POST" id="createTestForm" class="d-flex flex-column" style="min-height: 0; overflow: hidden; flex: 1 1 auto;">
                @csrf
                <div class="modal-body p-3 p-md-4" style="overflow-y: auto; flex: 1 1 auto;">
                    <div id="addTestErrorAlert" class="alert alert-danger d-none mb-3" role="alert"></div>
                    @include('tests.partials.create_fields', ['departments' => $departments])
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary font-weight-bold px-4" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary font-weight-bold px-4 shadow-sm" id="addTestSubmitBtn">
                        <i class="fas fa-save mr-2" aria-hidden="true"></i> Save Test
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

<!-- View / Edit Test Responsive Overlay Modal -->
<div class="modal fade test-master-modal test-master-modal-xl" id="viewTestModal" tabindex="-1" role="dialog" aria-labelledby="viewTestModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
            <div class="modal-header border-bottom align-items-center">
                <div class="d-flex align-items-center flex-wrap pr-2" style="min-width: 0;">
                    <h5 class="modal-title font-weight-bold text-dark text-truncate" id="viewTestModalTitle">
                        <i class="fas fa-flask text-info mr-2" aria-hidden="true"></i>Test Details
                    </h5>
                    <span id="viewTestModalStatus" class="ml-2"></span>
                </div>
                <div class="d-flex align-items-center ml-auto">
                    <a href="#" id="viewTestExternalLink" class="btn btn-sm btn-outline-secondary mr-2" title="Open in full page" aria-label="Open test in full page">
                        <i class="fas fa-external-link-alt" aria-hidden="true"></i>
                    </a>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body">
                <div id="viewTestLoading" class="test-master-modal-loading">
                    <div class="spinner-border text-primary mb-2" role="status" aria-hidden="true"></div>
                    <span class="text-muted font-weight-bold small">Loading test configuration...</span>
                </div>
                <iframe id="viewTestIframe" class="test-master-modal-iframe" title="Test Details" style="display: none;"></iframe>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-secondary font-weight-bold px-4" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    let searchTimer;
    let currentPage = {{ $tests->currentPage() }};
    const searchInput = $('input[name="search"]');
    const statusSelect = $('select[name="status"]');
    const tableWrapper = $('#tests-table-wrapper');

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });

    window.performSearch = function(page = 1, customPerPage = null, withSummary = false) {
        currentPage = page;
        const query = searchInput.val();
        const status = statusSelect.val();
        const perPage = customPerPage || tableWrapper.find('.per-page-selector').first().val() || 15;

        tableWrapper.css('opacity', '0.5');

        $.ajax({
            url: "{{ route('tests.index') }}",
            type: 'GET',
            dataType: withSummary ? 'json' : 'html',
            data: {
                search: query,
                status: status,
                per_page: perPage,
                page: page,
                ajax: 1,
                with_summary: withSummary ? 1 : 0
            },
            success: function(response) {
                if (withSummary && typeof response === 'object') {
                    tableWrapper.html(response.html);
                    $('#summaryTotalTests').text(response.totalTests);
                    $('#summaryActiveTests').text(response.activeTests);
                    $('#summaryInactiveTests').text(response.inactiveTests);
                } else {
                    tableWrapper.html(response);
                }
                tableWrapper.css('opacity', '1');

                // Update browser URL without reloading
                const newUrl = new URL(window.location.href);
                if (query) newUrl.searchParams.set('search', query); else newUrl.searchParams.delete('search');
                if (status) newUrl.searchParams.set('status', status); else newUrl.searchParams.delete('status');
                newUrl.searchParams.set('per_page', perPage);
                newUrl.searchParams.set('page', page);
                window.history.replaceState({}, '', newUrl);

                // Keep Export PDF & Excel links in sync with active search/status filters
                document.querySelectorAll('.js-export-link').forEach(function(link) {
                    const exportUrl = new URL(link.getAttribute('data-base-href'), window.location.origin);
                    if (query) exportUrl.searchParams.set('search', query);
                    if (status) exportUrl.searchParams.set('status', status);
                    link.setAttribute('href', exportUrl.toString());
                });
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

    /* ============================================================
       ADD TEST MODAL
       ============================================================ */
    const addModal = $('#addTestModal');
    const createForm = document.getElementById('createTestForm');

    if (addModal.length && createForm) {
        const testCodeInput = createForm.querySelector('#test_code');
        const testTypeSelect = createForm.querySelector('#test_type');
        const singleTestFields = createForm.querySelector('#single_test_fields');
        const resultTypeField = createForm.querySelector('#result_type');
        const errorAlert = document.getElementById('addTestErrorAlert');
        const submitBtn = document.getElementById('addTestSubmitBtn');
        const defaultSubmitHtml = submitBtn.innerHTML;

        function toggleSingleFields() {
            if (testTypeSelect.value === 'single') {
                singleTestFields.style.display = 'flex';
                resultTypeField.setAttribute('required', 'required');
            } else {
                singleTestFields.style.display = 'none';
                resultTypeField.removeAttribute('required');
            }
        }

        function clearCreateFormErrors() {
            errorAlert.classList.add('d-none');
            errorAlert.innerHTML = '';
            createForm.querySelectorAll('.is-invalid').forEach(function(el) {
                el.classList.remove('is-invalid');
            });
            createForm.querySelectorAll('.js-ajax-error').forEach(function(el) {
                el.remove();
            });
        }

        function renderValidationErrors(errors) {
            clearCreateFormErrors();
            const messages = [];
            Object.keys(errors || {}).forEach(function(field) {
                const fieldMsgs = errors[field] || [];
                fieldMsgs.forEach(function(m) { messages.push(m); });
                const input = createForm.querySelector('[name="' + field + '"]');
                if (input) {
                    input.classList.add('is-invalid');
                    const feedback = document.createElement('span');
                    feedback.className = 'invalid-feedback d-block js-ajax-error';
                    feedback.innerHTML = '<strong>' + fieldMsgs[0] + '</strong>';
                    const group = input.closest('.input-group') || input;
                    group.insertAdjacentElement('afterend', feedback);
                }
            });
            if (messages.length) {
                errorAlert.innerHTML = '<strong>Please fix the following errors:</strong><ul class="mb-0 mt-1 pl-3">' +
                    messages.map(function(m) { return '<li>' + $('<div>').text(m).html() + '</li>'; }).join('') +
                    '</ul>';
                errorAlert.classList.remove('d-none');
                addModal.find('.modal-body').scrollTop(0);
            }
        }

        testCodeInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9_-]/g, '');
        });
        testTypeSelect.addEventListener('change', toggleSingleFields);

        $('#openAddTestModalBtn').on('click', function(e) {
            e.preventDefault();
            clearCreateFormErrors();
            toggleSingleFields();
            addModal.modal('show');
        });

        addModal.on('shown.bs.modal', function() {
            if (testCodeInput) testCodeInput.focus();
        });

        addModal.on('hidden.bs.modal', function() {
            createForm.reset();
            clearCreateFormErrors();
            toggleSingleFields();
            submitBtn.disabled = false;
            submitBtn.innerHTML = defaultSubmitHtml;
        });

        createForm.addEventListener('submit', function(e) {
            e.preventDefault();
            clearCreateFormErrors();
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i> Saving...';

            fetch(createForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: new FormData(createForm)
            })
            .then(function(res) {
                return res.json().then(function(data) {
                    return { ok: res.ok, status: res.status, data: data };
                });
            })
            .then(function(result) {
                if (!result.ok) {
                    if (result.status === 422 && result.data && result.data.errors) {
                        renderValidationErrors(result.data.errors);
                    } else {
                        errorAlert.textContent = (result.data && result.data.message) ? result.data.message : 'Unable to save test. Please try again.';
                        errorAlert.classList.remove('d-none');
                    }
                    return;
                }

                addModal.modal('hide');
                Toast.fire({
                    icon: 'success',
                    title: (result.data && result.data.message) ? result.data.message : 'Test created successfully.'
                });
                window.performSearch(1, null, true);
            })
            .catch(function() {
                errorAlert.textContent = 'Network error while saving test. Please try again.';
                errorAlert.classList.remove('d-none');
            })
            .finally(function() {
                submitBtn.disabled = false;
                submitBtn.innerHTML = defaultSubmitHtml;
            });
        });
    }

    /* ============================================================
       VIEW / EDIT TEST MODAL
       ============================================================ */
    const viewModal = $('#viewTestModal');
    const viewIframe = document.getElementById('viewTestIframe');
    const viewLoading = document.getElementById('viewTestLoading');
    const viewTitle = document.getElementById('viewTestModalTitle');
    const viewStatus = document.getElementById('viewTestModalStatus');
    const viewExternalLink = document.getElementById('viewTestExternalLink');

    function renderViewModalStatus(isActive) {
        if (!viewStatus) return;
        if (isActive === null || isActive === undefined) {
            viewStatus.innerHTML = '';
            return;
        }
        viewStatus.innerHTML = isActive
            ? '<span class="badge badge-pill badge-success-soft px-3 py-1 font-weight-bold" style="font-size: 0.85rem;">● Active</span>'
            : '<span class="badge badge-pill badge-danger-soft px-3 py-1 font-weight-bold" style="font-size: 0.85rem;">● Inactive</span>';
    }

    $(document).on('click', '.js-view-test-btn', function(e) {
        e.preventDefault();
        const url = $(this).data('test-url') || $(this).attr('href');
        const title = $(this).data('test-title') || 'Test Details';
        const activeAttr = $(this).attr('data-test-active');

        viewTitle.innerHTML = '<i class="fas fa-flask text-info mr-2" aria-hidden="true"></i>' + $('<div>').text(title).html();
        renderViewModalStatus(activeAttr !== undefined ? activeAttr === '1' : null);
        viewExternalLink.setAttribute('href', url);
        viewIframe.style.display = 'none';
        viewLoading.style.display = 'flex';

        const modalUrl = url + (url.indexOf('?') === -1 ? '?modal=1' : '&modal=1');
        viewIframe.setAttribute('src', modalUrl);
        viewModal.modal('show');
    });

    if (viewIframe) {
        viewIframe.addEventListener('load', function() {
            const currentSrc = viewIframe.getAttribute('src');
            if (!currentSrc || currentSrc === 'about:blank') return;
            viewLoading.style.display = 'none';
            viewIframe.style.display = 'block';
        });
    }

    viewModal.on('hidden.bs.modal', function() {
        if (viewIframe) {
            viewIframe.style.display = 'none';
            viewIframe.setAttribute('src', 'about:blank');
        }
        viewLoading.style.display = 'flex';
        viewTitle.innerHTML = '<i class="fas fa-flask text-info mr-2" aria-hidden="true"></i>Test Details';
        renderViewModalStatus(null);
    });

    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin || !event.data || typeof event.data !== 'object') {
            return;
        }
        if (event.data.type === 'testMasterUpdated') {
            window.performSearch(currentPage, null, true);
        } else if (event.data.type === 'testMasterTitle' && event.data.title) {
            viewTitle.innerHTML = '<i class="fas fa-flask text-info mr-2" aria-hidden="true"></i>' + $('<div>').text(event.data.title).html();
            if (typeof event.data.isActive === 'boolean') {
                renderViewModalStatus(event.data.isActive);
            }
        } else if (event.data.type === 'testMasterModalEscape') {
            if (viewModal.hasClass('show')) {
                viewModal.modal('hide');
            }
        }
    });
});
</script>
@endpush
@endsection
