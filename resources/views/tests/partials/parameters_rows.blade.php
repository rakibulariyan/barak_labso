@forelse($test->parameters as $index => $param)
    <tr data-id="{{ $param->id }}">
        <td class="drag-handle text-muted" style="cursor: move;">
            <i class="fas fa-grip-vertical"></i>
        </td>
        <td class="index-num font-weight-bold">{{ $index + 1 }}</td>
        <td>
            <div class="font-weight-bold text-dark">
                {{ $param->parameter_name }}
                @if($param->parameter_test_id)
                    <span class="badge badge-info-soft ml-2 font-weight-normal" style="font-size: 0.75rem;"><i class="fas fa-link mr-1"></i> Reusable Test</span>
                @endif
            </div>
        </td>
        <td>
            <span class="badge badge-light-soft font-weight-bold text-uppercase" style="font-size: 0.8rem;">
                {{ $param->result_type }}
            </span>
        </td>
        <td class="font-weight-bold">{{ $param->unit ?: '—' }}</td>
        <td>
            @if($param->is_active)
                <span class="badge badge-pill badge-success-soft">Active</span>
            @else
                <span class="badge badge-pill badge-danger-soft">Inactive</span>
            @endif
        </td>
        <td class="text-right">
            @can('settings.edit')
                @if(!$param->parameter_test_id)
                    <button class="btn btn-sm btn-light btn-custom text-primary mr-1" onclick="openEditParameterDrawer({{ json_encode($param) }})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                @endif
                <form action="{{ route('tests.toggle-parameter', $param->id) }}" method="POST" class="d-inline-block toggle-parameter-form">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-light btn-custom text-danger">
                        <i class="fas fa-power-off"></i>
                    </button>
                </form>
            @endcan
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center py-5 text-muted">
            <i class="fas fa-list fa-3x mb-3 text-light"></i>
            <p class="mb-0">No parameters mapped to this test yet. Click "Add Parameter" to configure.</p>
        </td>
    </tr>
@endforelse
