@php
    $tz = \App\Services\PaymentService::getTimezone();
    $user = auth()->user();
    $isAdmin = $user?->hasRole('admin') ?? false;
    $canEdit = $isAdmin || ($user?->hasPermission('patients.edit') ?? false);
    $canDelete = $isAdmin || ($user?->hasPermission('patients.delete') ?? false);
    $canCreateOrder = $isAdmin || ($user?->hasPermission('orders.create') ?? false);

    $sortIcon = function (string $col) use ($sortBy, $sortDir): string {
        if ($sortBy !== $col) {
            return '<i class="fas fa-sort text-muted opacity-50" aria-hidden="true"></i>';
        }
        return $sortDir === 'asc'
            ? '<i class="fas fa-sort-up text-primary" aria-hidden="true"></i>'
            : '<i class="fas fa-sort-down text-primary" aria-hidden="true"></i>';
    };

    $genderBadgeMap = [
        'male' => ['class' => 'lis-badge-primary', 'label' => 'Male'],
        'female' => ['class' => 'lis-badge-info', 'label' => 'Female'],
        'other' => ['class' => 'lis-badge-muted', 'label' => 'Other'],
    ];

    $avatarColors = [
        'male' => 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;',
        'female' => 'background: #fdf2f8; color: #be185d; border: 1px solid #fbcfe8;',
        'other' => 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;',
    ];
@endphp

<div class="table-responsive">
    <table class="table table-hover lis-table mb-0" id="patients-table" aria-label="Patient Management Directory">
        <thead>
            <tr>
                @if($canDelete)
                    <th scope="col" class="text-center" style="width: 34px;">
                        <input type="checkbox" id="selectAllPatients" class="cursor-pointer" title="Select / deselect eligible patients on this page" aria-label="Select all eligible patients on this page">
                    </th>
                @endif
                <th scope="col">
                    <a href="#" class="lis-sort-link js-patient-sort" data-sort="name">
                        Patient {!! $sortIcon('name') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-patient-sort" data-sort="age">
                        Age &amp; Gender {!! $sortIcon('age') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-patient-sort" data-sort="city">
                        Mobile &amp; City {!! $sortIcon('city') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-patient-sort" data-sort="last_visit_at">
                        Visits &amp; Last Visit {!! $sortIcon('last_visit_at') !!}
                    </a>
                </th>
                <th scope="col">
                    <a href="#" class="lis-sort-link js-patient-sort" data-sort="created_at">
                        Registered {!! $sortIcon('created_at') !!}
                    </a>
                </th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($patients as $patient)
                @php
                    $isEligibleDelete = ((int) ($patient->lab_orders_count ?? 0) === 0) && ((int) ($patient->invoices_count ?? 0) === 0);
                    $genderKey = strtolower((string) $patient->gender);
                    $gBadge = $genderBadgeMap[$genderKey] ?? $genderBadgeMap['other'];
                    $avatarStyle = $avatarColors[$genderKey] ?? $avatarColors['other'];

                    // Compute initials
                    $words = preg_split('/\s+/', trim((string) $patient->name), -1, PREG_SPLIT_NO_EMPTY);
                    $initials = '';
                    if (!empty($words)) {
                        $initials = mb_strtoupper(mb_substr($words[0], 0, 1));
                        if (count($words) > 1) {
                            $initials .= mb_strtoupper(mb_substr(end($words), 0, 1));
                        }
                    }
                    $initials = $initials ?: 'P';

                    $regDate = $patient->created_at?->copy()->timezone($tz);
                    $lastVisit = $patient->last_visit_at ? \Carbon\Carbon::parse($patient->last_visit_at)->timezone($tz) : null;
                    $visitsCount = (int) ($patient->valid_visits_count ?? 0);
                @endphp
                <tr>
                    @if($canDelete)
                        <td class="align-middle text-center">
                            @if($isEligibleDelete)
                                <input type="checkbox"
                                       class="patient-row-checkbox cursor-pointer"
                                       value="{{ $patient->id }}"
                                       data-patient-id="{{ $patient->patient_id }}"
                                       data-name="{{ $patient->name }}"
                                       aria-label="Select {{ $patient->name }}">
                            @else
                                <input type="checkbox"
                                       disabled
                                       title="Patients with existing orders or invoices cannot be bulk deleted"
                                       aria-label="Patient with history cannot be selected for deletion">
                            @endif
                        </td>
                    @endif
                    <td class="align-middle">
                        <div class="d-flex align-items-center" style="gap: 10px;">
                            <div class="rounded-circle d-flex align-items-center justify-content-center font-weight-bold flex-shrink-0"
                                 style="width: 34px; height: 34px; font-size: 0.76rem; {{ $avatarStyle }}"
                                 aria-hidden="true">
                                {{ $initials }}
                            </div>
                            <div class="min-width-0">
                                <a href="{{ route('patients.show', $patient->id) }}" class="font-weight-semibold text-dark text-decoration-none d-block text-truncate" style="max-width: 220px;" title="{{ $patient->name }}">
                                    {{ $patient->name }}
                                </a>
                                <div class="lis-subtext text-muted lis-mono">{{ $patient->patient_id }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="d-flex align-items-center" style="gap: 6px;">
                            <span class="font-weight-semibold text-dark">{{ $patient->age_display }}</span>
                            <span class="lis-badge {{ $gBadge['class'] }}">
                                <span class="lis-badge-dot" aria-hidden="true"></span>{{ $gBadge['label'] }}
                            </span>
                        </div>
                    </td>
                    <td class="align-middle text-nowrap">
                        <div class="font-weight-semibold text-dark lis-mono">{{ $patient->mobile ?: '—' }}</div>
                        <div class="lis-subtext text-muted">{{ $patient->city ?: '—' }}</div>
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($visitsCount > 0)
                            <div class="d-flex align-items-center" style="gap: 6px;">
                                <span class="lis-badge {{ $visitsCount > 1 ? 'lis-badge-success' : 'lis-badge-info' }}">
                                    <span class="lis-badge-dot" aria-hidden="true"></span>{{ $visitsCount }} {{ Str::plural('visit', $visitsCount) }}
                                </span>
                            </div>
                            @if($lastVisit)
                                <div class="lis-subtext text-muted">Last: {{ $lastVisit->format('d M Y') }}</div>
                            @endif
                        @else
                            <span class="lis-badge lis-badge-muted">No visits</span>
                        @endif
                    </td>
                    <td class="align-middle text-nowrap">
                        @if($regDate)
                            <div class="font-weight-semibold text-dark">{{ $regDate->format('d M Y') }}</div>
                            <div class="lis-subtext text-muted">{{ $regDate->format('h:i A') }}</div>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="align-middle text-right text-nowrap">
                        <div class="lis-actions d-inline-flex align-items-center justify-content-end">
                            <a href="{{ route('patients.show', $patient->id) }}"
                               class="btn btn-icon-action"
                               data-toggle="tooltip"
                               data-placement="top"
                               title="Patient History"
                               aria-label="View history for {{ $patient->name }}">
                                <i class="fas fa-history" aria-hidden="true"></i>
                            </a>

                            @if($canEdit)
                                <a href="{{ route('patients.edit', $patient->id) }}"
                                   class="btn btn-icon-action btn-icon-primary"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="Edit Patient"
                                   aria-label="Edit {{ $patient->name }}">
                                    <i class="fas fa-edit" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($canCreateOrder)
                                <a href="{{ route('orders.create', ['patient_id' => $patient->id]) }}"
                                   class="btn btn-icon-action btn-icon-success"
                                   data-toggle="tooltip"
                                   data-placement="top"
                                   title="New Test Request"
                                   aria-label="Create new test request for {{ $patient->name }}">
                                    <i class="fas fa-file-medical" aria-hidden="true"></i>
                                </a>
                            @endif

                            <div class="dropdown d-inline-block">
                                <button type="button"
                                        class="btn btn-icon-action"
                                        id="patientMenu{{ $patient->id }}"
                                        data-toggle="dropdown"
                                        aria-haspopup="true"
                                        aria-expanded="false"
                                        title="More actions"
                                        aria-label="More actions for {{ $patient->name }}">
                                    <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right lis-dropdown-menu shadow-sm border" aria-labelledby="patientMenu{{ $patient->id }}">
                                    <a class="dropdown-item" href="{{ route('patients.show', $patient->id) }}">
                                        <i class="fas fa-user-circle text-info mr-2" aria-hidden="true"></i> View Full Profile
                                    </a>
                                    @if($canDelete)
                                        <button type="button"
                                                class="dropdown-item text-danger btn-delete-single-patient"
                                                data-id="{{ $patient->id }}"
                                                data-patient-id="{{ $patient->patient_id }}"
                                                data-name="{{ $patient->name }}">
                                            <i class="fas fa-trash-alt mr-2" aria-hidden="true"></i> Delete Patient
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $canDelete ? 7 : 6 }}" class="text-center text-muted py-5">
                        <i class="fas fa-user-injured fa-2x mb-2 d-block text-secondary" style="opacity: 0.45;" aria-hidden="true"></i>
                        <div class="font-weight-semibold text-dark">No patients found</div>
                        <div class="small">Try adjusting your search query, or switch Date Range to <strong>All Time</strong> for historical records.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('components.pagination', ['paginator' => $patients, 'itemName' => 'patients'])
