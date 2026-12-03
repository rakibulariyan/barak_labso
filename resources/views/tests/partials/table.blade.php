<div class="card shadow-sm border-0">
    <div class="table-responsive">
        <table class="table table-custom table-hover mb-0">
            <thead>
                <tr>
                    <th>Test Code</th>
                    <th>Test Name</th>
                    <th>Department</th>
                    <th>Test Type</th>
                    <th class="text-center">Parameters</th>
                    <th class="text-right">Price</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tests as $test)
                    <tr>
                        <td class="font-weight-bold text-primary">{{ $test->test_code }}</td>
                        <td>
                            <div>{{ $test->test_name }}</div>
                        </td>
                        <td>{{ $test->testDepartment->name ?? '—' }}</td>
                        <td>
                            @if($test->test_type === 'manual_external')
                                <span class="badge badge-info-soft font-weight-bold">Manual / External</span>
                            @else
                                <span class="text-capitalize">{{ str_replace('_', ' ', $test->test_type) }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge badge-pill badge-light font-weight-bold px-2 py-1" style="font-size: 0.9rem;">
                                {{ in_array($test->test_type, ['single', 'manual_external']) ? '—' : $test->parameters_count }}
                            </span>
                        </td>
                        <td class="text-right font-weight-bold text-dark">
                            {{ \App\Models\Setting::get('currency_symbol', '₹') }} {{ number_format($test->price, 2) }}
                        </td>
                        <td>
                            @if($test->is_active)
                                <span class="badge badge-pill badge-success-soft">Active</span>
                            @else
                                <span class="badge badge-pill badge-danger-soft">Inactive</span>
                            @endif
                        </td>
                        <td class="text-right text-nowrap">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('tests.show', $test->id) }}"
                                   class="btn btn-sm btn-info btn-custom px-2 js-view-test-btn"
                                   data-test-url="{{ route('tests.show', $test->id) }}"
                                   data-test-title="{{ $test->test_name }} ({{ $test->test_code }})"
                                   data-test-active="{{ $test->is_active ? '1' : '0' }}"
                                   title="View / Edit Test">
                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                </a>
                                @can('settings.edit')
                                    <form action="{{ route('tests.destroy', $test->id) }}" method="POST" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to delete or deactivate test {{ addslashes($test->test_name) }}? Unreferenced tests will be permanently removed; referenced tests will be safely deactivated.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-custom px-2" title="Delete / Deactivate Test">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="fas fa-flask fa-3x mb-3 text-light"></i>
                            <p class="mb-0">No tests registered matching your filters.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $tests, 'itemName' => 'tests'])
</div>

