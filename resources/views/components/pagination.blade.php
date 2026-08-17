@php
    $currentPage = $paginator->currentPage();
    $lastPage = max(1, $paginator->lastPage());
    $perPage = (int)$paginator->perPage();
    $total = $paginator->total();
    $from = $paginator->firstItem() ?? 0;
    $to = $paginator->lastItem() ?? 0;
    $perPageOptions = $perPageOptions ?? [15, 25, 50, 100];
    $itemName = $itemName ?? 'records';

    // Calculate sliding window elements for desktop pagination
    $pages = [];
    if ($lastPage <= 7) {
        for ($i = 1; $i <= $lastPage; $i++) {
            $pages[] = $i;
        }
    } else {
        if ($currentPage <= 4) {
            for ($i = 1; $i <= 5; $i++) {
                $pages[] = $i;
            }
            $pages[] = '...';
            $pages[] = $lastPage;
        } elseif ($currentPage >= $lastPage - 3) {
            $pages[] = 1;
            $pages[] = '...';
            for ($i = $lastPage - 4; $i <= $lastPage; $i++) {
                $pages[] = $i;
            }
        } else {
            $pages[] = 1;
            $pages[] = '...';
            for ($i = $currentPage - 2; $i <= $currentPage + 2; $i++) {
                $pages[] = $i;
            }
            $pages[] = '...';
            $pages[] = $lastPage;
        }
    }
@endphp

<div class="custom-pagination-container py-3 px-3 border-top bg-white">
    <!-- Desktop & Tablet Layout (>= 768px) -->
    <div class="d-none d-md-flex justify-content-between align-items-center flex-wrap">
        <!-- Result count -->
        <div class="text-muted small mb-2 mb-md-0">
            Showing <span class="font-weight-bold text-dark">{{ number_format($from) }}</span>
            to <span class="font-weight-bold text-dark">{{ number_format($to) }}</span>
            of <span class="font-weight-bold text-dark">{{ number_format($total) }}</span> {{ $itemName }}
        </div>

        <!-- Rows per page selector -->
        <div class="d-flex align-items-center mb-2 mb-md-0 mx-2">
            <label class="text-muted small mb-0 mr-2 font-weight-normal text-nowrap">Rows per page:</label>
            <select class="form-control form-control-sm custom-select custom-select-sm per-page-selector shadow-none"
                    style="width: 72px; height: 32px; font-size: 0.85rem; border-radius: 4px;"
                    onchange="handlePerPageChange(this)">
                @foreach($perPageOptions as $option)
                    <option value="{{ $option }}" {{ $perPage === $option ? 'selected' : '' }}>
                        {{ $option }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Desktop Pagination Buttons with Ellipsis -->
        <nav aria-label="{{ ucfirst($itemName) }} pagination" class="mb-2 mb-md-0">
            <ul class="pagination pagination-sm mb-0 align-items-center" style="gap: 3px;">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true" aria-label="Previous">
                        <span class="page-link shadow-none border-0 text-muted px-2" style="background: transparent; cursor: not-allowed;">
                            <i class="fas fa-chevron-left mr-1"></i> Previous
                        </span>
                    </li>
                @else
                    <li class="page-item">
                        <a class="page-link shadow-none border rounded text-secondary px-2"
                           href="{{ $paginator->previousPageUrl() }}"
                           rel="prev"
                           aria-label="Previous"
                           style="background: #f8f9fa;">
                            <i class="fas fa-chevron-left mr-1"></i> Previous
                        </a>
                    </li>
                @endif

                {{-- Page Numbers & Ellipsis --}}
                @foreach ($pages as $p)
                    @if ($p === '...')
                        <li class="page-item disabled" aria-disabled="true">
                            <span class="page-link shadow-none border-0 text-muted px-2" style="background: transparent; font-weight: bold; letter-spacing: 1px;">
                                &hellip;
                            </span>
                        </li>
                    @elseif ($p === $currentPage)
                        <li class="page-item active" aria-current="page">
                            <span class="page-link shadow-none font-weight-bold rounded px-3"
                                  style="background-color: #4e73df; border-color: #4e73df; color: #fff; min-width: 32px; text-align: center;">
                                {{ $p }}
                            </span>
                        </li>
                    @else
                        <li class="page-item">
                            <a class="page-link shadow-none border rounded text-dark px-3"
                               href="{{ $paginator->url($p) }}"
                               style="background: #fff; min-width: 32px; text-align: center;">
                                {{ $p }}
                            </a>
                        </li>
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <a class="page-link shadow-none border rounded text-secondary px-2"
                           href="{{ $paginator->nextPageUrl() }}"
                           rel="next"
                           aria-label="Next"
                           style="background: #f8f9fa;">
                            Next <i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true" aria-label="Next">
                        <span class="page-link shadow-none border-0 text-muted px-2" style="background: transparent; cursor: not-allowed;">
                            Next <i class="fas fa-chevron-right ml-1"></i>
                        </span>
                    </li>
                @endif
            </ul>
        </nav>
    </div>

    <!-- Mobile Layout (< 768px) -->
    <div class="d-flex d-md-none flex-column align-items-center">
        <div class="d-flex justify-content-between align-items-center w-100 mb-2">
            <div class="text-muted small">
                Showing <span class="font-weight-bold text-dark">{{ number_format($from) }}-{{ number_format($to) }}</span> of <span class="font-weight-bold text-dark">{{ number_format($total) }}</span>
            </div>
            <div class="d-flex align-items-center">
                <span class="text-muted small mr-1">Rows:</span>
                <select class="form-control form-control-sm custom-select custom-select-sm per-page-selector shadow-none"
                        style="width: 60px; height: 28px; font-size: 0.8rem; padding: 2px 6px;"
                        onchange="handlePerPageChange(this)">
                    @foreach($perPageOptions as $option)
                        <option value="{{ $option }}" {{ $perPage === $option ? 'selected' : '' }}>
                            {{ $option }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center w-100 mt-1">
            @if ($paginator->onFirstPage())
                <button class="btn btn-sm btn-light border text-muted px-3" disabled style="opacity: 0.6; cursor: not-allowed;">
                    <i class="fas fa-chevron-left mr-1"></i> Prev
                </button>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-sm btn-light border text-dark px-3">
                    <i class="fas fa-chevron-left mr-1"></i> Prev
                </a>
            @endif

            <span class="text-dark small font-weight-bold px-2 py-1 bg-light rounded border">
                {{ $currentPage }} / {{ $lastPage }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-sm btn-light border text-dark px-3">
                    Next <i class="fas fa-chevron-right ml-1"></i>
                </a>
            @else
                <button class="btn btn-sm btn-light border text-muted px-3" disabled style="opacity: 0.6; cursor: not-allowed;">
                    Next <i class="fas fa-chevron-right ml-1"></i>
                </button>
            @endif
        </div>
    </div>
</div>

<script>
if (typeof window.handlePerPageChange !== 'function') {
    window.handlePerPageChange = function(selectElem) {
        const perPage = selectElem.value;
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('per_page', perPage);
        currentUrl.searchParams.set('page', '1');
        
        // If there's an active AJAX search/filter handler listening on container
        const tableWrapper = selectElem.closest('#tests-table-wrapper') || selectElem.closest('.ajax-table-wrapper');
        if (tableWrapper && typeof window.performSearch === 'function') {
            window.performSearch(1, perPage);
        } else {
            window.location.href = currentUrl.toString();
        }
    };
}
</script>
