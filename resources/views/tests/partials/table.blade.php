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
                        <td class="text-capitalize">{{ str_replace('_', ' ', $test->test_type) }}</td>
                        <td class="text-center">
                            <span class="badge badge-pill badge-light font-weight-bold px-2 py-1" style="font-size: 0.9rem;">
                                {{ $test->test_type === 'single' ? '—' : $test->parameters_count }}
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
                        <td class="text-right">
                            <a href="{{ route('tests.show', $test->id) }}" class="btn btn-sm btn-info btn-custom px-3">
                                <i class="fas fa-eye mr-1"></i> View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-flask fa-3x mb-3 text-light"></i>
                            <p class="mb-0">No tests registered matching your filters.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white border-0 py-3">
        <div class="d-flex justify-content-between align-items-center">
            <div class="text-muted small">
                Showing {{ $tests->firstItem() ?? 0 }} to {{ $tests->lastItem() ?? 0 }} of {{ $tests->total() }} tests
            </div>
            <div>
                {{ $tests->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>
