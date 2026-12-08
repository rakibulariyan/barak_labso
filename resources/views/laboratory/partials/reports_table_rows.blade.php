@forelse($orders as $ord)
    @php
        $report = $ord->currentReport;
        $patient = $ord->patient;
        $ageDisplay = $patient ? $patient->getAgeDisplayOn($ord->created_at) : 'N/A';
        $genderDisplay = $patient && $patient->gender ? ucfirst($patient->gender) : '-';
        $sharesCount = (int) ($ord->shares_count ?? 0);
    @endphp
    <tr class="rr-row" data-order-id="{{ $ord->id }}">
        <td class="align-middle pl-3">
            <div class="d-flex flex-column">
                <span class="rr-patient-name font-weight-bold">
                    {{ $patient->name ?? 'Unknown Patient' }}
                </span>
                <div class="rr-meta text-muted d-flex flex-wrap align-items-center mt-1">
                    <span class="rr-req-id mr-2">
                        <i class="fas fa-hashtag fa-xs mr-1 opacity-75"></i>{{ $ord->order_number }}
                    </span>
                    <span class="mr-2">&middot;</span>
                    <span>{{ $ageDisplay }} / {{ $genderDisplay }}</span>
                    @if($patient && $patient->patient_id && $patient->patient_id !== 'N/A')
                        <span class="d-none d-md-inline mx-2">&middot;</span>
                        <span class="d-none d-md-inline">{{ $patient->patient_id }}</span>
                    @endif
                </div>
            </div>
        </td>
        <td class="align-middle">
            @if($report)
                <span class="rr-version-badge {{ $report->version > 1 ? 'rr-version-amended' : 'rr-version-initial' }}"
                      title="Report Version {{ $report->version }}{{ $report->version > 1 ? ' (Amended)' : '' }}"
                      data-toggle="tooltip">
                    v{{ $report->version }}
                </span>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="align-middle">
            @if($report && $report->released_at)
                <div class="rr-date-primary">{{ $report->released_at->format('d M Y') }}</div>
                <div class="rr-date-secondary text-muted">{{ $report->released_at->format('h:i A') }}</div>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="align-middle d-none d-lg-table-cell">
            @if($report)
                <span class="rr-status-pill rr-status-verified">
                    <i class="fas fa-check-circle mr-1"></i>Verified
                </span>
                @if($sharesCount > 0)
                    <button type="button"
                            class="btn btn-link btn-xs p-0 ml-2 text-info rr-share-count-btn btn-share-history"
                            data-order-id="{{ $ord->id }}"
                            data-history-url="{{ route('reports.share-history', $ord->id) }}"
                            title="View {{ $sharesCount }} share record(s)"
                            data-toggle="tooltip">
                        <i class="fas fa-share-alt mr-1"></i>{{ $sharesCount }}
                    </button>
                @endif
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        <td class="align-middle text-right pr-3">
            @if($report)
                <div class="rr-actions d-inline-flex align-items-center justify-content-end">
                    @can('results.enter')
                        <a href="{{ route('results.edit', $ord->id) }}"
                           class="rr-icon-btn rr-btn-edit mr-1"
                           title="Edit Report"
                           data-toggle="tooltip"
                           aria-label="Edit Report">
                            <i class="fas fa-pen"></i>
                            <span class="sr-only">Edit</span>
                        </a>
                    @endcan

                    <div class="btn-group mr-1">
                        <button type="button"
                                class="rr-icon-btn rr-btn-print dropdown-toggle rr-no-caret"
                                data-toggle="dropdown"
                                data-bs-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                title="Print Report"
                                aria-label="Print Report">
                            <i class="fas fa-print"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm rr-dropdown-menu">
                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', $ord->id) }}" target="_blank">
                                <i class="fas fa-file-pdf text-danger mr-2" style="width: 16px;"></i> Print All (Default)
                            </a>
                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', ['id' => $ord->id, 'header_style' => 'letterhead_report']) }}" target="_blank">
                                <i class="fas fa-columns text-info mr-2" style="width: 16px;"></i> Print with Letterhead
                            </a>
                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', ['id' => $ord->id, 'header_style' => 'standard']) }}" target="_blank">
                                <i class="fas fa-heading text-secondary mr-2" style="width: 16px;"></i> Print with Header
                            </a>
                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', ['id' => $ord->id, 'header_style' => 'without_header']) }}" target="_blank">
                                <i class="fas fa-file-alt text-muted mr-2" style="width: 16px;"></i> Print without Header
                            </a>
                            <div class="dropdown-divider my-1"></div>
                            <a class="dropdown-item py-1 btn-custom-print" href="javascript:void(0);"
                               data-order-id="{{ $ord->id }}"
                               data-order-number="{{ $ord->order_number }}"
                               data-patient-name="{{ $patient->name ?? 'Unknown Patient' }}"
                               data-fetch-url="{{ route('reports.eligible-tests', $ord->id) }}"
                               data-print-url="{{ route('reports.pdf', $ord->id) }}">
                                <i class="fas fa-sliders-h text-primary mr-2" style="width: 16px;"></i> Custom Print
                            </a>
                            <div class="dropdown-divider my-1"></div>
                            <a class="dropdown-item py-1" href="{{ route('reports.pdf', ['id' => $ord->id, 'action' => 'download']) }}">
                                <i class="fas fa-download text-secondary mr-2" style="width: 16px;"></i> Download PDF
                            </a>
                        </div>
                    </div>

                    <button type="button"
                            class="rr-icon-btn rr-btn-share mr-1 btn-share-report"
                            data-order-id="{{ $ord->id }}"
                            data-prepare-url="{{ route('reports.share-prepare', $ord->id) }}"
                            data-share-url="{{ route('reports.share', $ord->id) }}"
                            title="Share Report"
                            data-toggle="tooltip"
                            aria-label="Share Report">
                        <i class="fas fa-share-nodes"></i>
                    </button>

                    <div class="btn-group">
                        <button type="button"
                                class="rr-icon-btn rr-btn-more dropdown-toggle rr-no-caret"
                                data-toggle="dropdown"
                                data-bs-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                title="More Actions"
                                aria-label="More Actions">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right shadow-sm rr-dropdown-menu">
                            <a class="dropdown-item py-1 btn-share-history" href="javascript:void(0);"
                               data-order-id="{{ $ord->id }}"
                               data-history-url="{{ route('reports.share-history', $ord->id) }}">
                                <i class="fas fa-history text-info mr-2" style="width: 16px;"></i> Share History
                                @if($sharesCount > 0)
                                    <span class="badge badge-info ml-1">{{ $sharesCount }}</span>
                                @endif
                            </a>
                            <a class="dropdown-item py-1" href="{{ route('orders.show', $ord->id) }}">
                                <i class="fas fa-file-medical text-secondary mr-2" style="width: 16px;"></i> View Request
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="5" class="text-center text-muted py-5">
            <i class="fas fa-folder-open fa-2x mb-2 d-block opacity-50"></i>
            <div class="font-weight-bold">No released reports found</div>
            <div class="small">Try adjusting your search query, date range, or version filter.</div>
        </td>
    </tr>
@endforelse
