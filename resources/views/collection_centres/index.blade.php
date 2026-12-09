@extends('layouts.app')

@section('title', 'Manage Collection Centres')

@section('content')
<div class="container-fluid pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-clinic-medical text-primary mr-2"></i>Collection Centres</h1>
            <p class="text-muted mb-0">Manage centre profiles, status and assigned users.</p>
        </div>
        <button class="btn btn-primary shadow-sm mt-2 mt-md-0" data-toggle="modal" data-target="#centreModal">
            <i class="fas fa-plus mr-1"></i> Add Centre
        </button>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="row">
        @foreach([
            ['Total Centres', $total, 'primary', 'fa-clinic-medical'],
            ['Active Centres', $active, 'success', 'fa-check-circle'],
            ['Inactive Centres', $inactive, 'warning', 'fa-pause-circle'],
            ['CC Users', $users, 'info', 'fa-user-friends'],
        ] as $card)
            <div class="col-sm-6 col-xl-3">
                <div class="info-box shadow-sm">
                    <span class="info-box-icon bg-{{ $card[2] }}"><i class="fas {{ $card[3] }}"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">{{ $card[0] }}</span>
                        <span class="info-box-number">{{ number_format($card[1]) }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-header">
            <form class="form-row align-items-center" method="GET" action="{{ route('collection-centres.index') }}">
                <div class="col-md-5 mb-2 mb-md-0">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search code, name or mobile">
                    </div>
                </div>
                <div class="col-md-3 mb-2 mb-md-0">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-sm btn-outline-primary mr-1">Filter</button>
                    <a href="{{ route('collection-centres.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Code</th>
                        <th>Centre</th>
                        <th>Contact</th>
                        <th>Mobile</th>
                        <th>Location</th>
                        <th>Registrations</th>
                        <th>Users</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($centres as $centre)
                        <tr>
                            <td><span class="badge badge-dark">{{ $centre->code }}</span></td>
                            <td>
                                <a href="{{ route('collection-centres.show', $centre) }}" class="font-weight-bold">{{ $centre->name }}</a>
                            </td>
                            <td>{{ $centre->contact_person ?: '-' }}</td>
                            <td>{{ $centre->mobile ?: '-' }}</td>
                            <td>{{ collect([$centre->district, $centre->state])->filter()->join(', ') ?: '-' }}</td>
                            <td>{{ number_format($centre->lab_orders_count) }}</td>
                            <td>{{ number_format($centre->users_count) }}</td>
                            <td>
                                <span class="badge badge-{{ $centre->is_active ? 'success' : 'secondary' }}">
                                    <i class="fas fa-circle small mr-1"></i>{{ $centre->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" title="View centre" data-toggle="tooltip" href="{{ route('collection-centres.show', $centre) }}">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button"
                                    class="btn btn-sm btn-outline-info js-edit-centre"
                                    title="Edit centre"
                                    data-toggle="modal"
                                    data-target="#editCentreModal"
                                    data-id="{{ $centre->id }}"
                                    data-action="{{ route('collection-centres.update', $centre) }}"
                                    data-name="{{ $centre->name }}"
                                    data-contact-person="{{ $centre->contact_person }}"
                                    data-mobile="{{ $centre->mobile }}"
                                    data-alternative-mobile="{{ $centre->alternative_mobile }}"
                                    data-email="{{ $centre->email }}"
                                    data-state="{{ $centre->state }}"
                                    data-district="{{ $centre->district }}"
                                    data-police-station="{{ $centre->police_station }}"
                                    data-pincode="{{ $centre->pincode }}"
                                    data-address="{{ $centre->address }}"
                                    data-active="{{ $centre->is_active ? 1 : 0 }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form class="d-inline" method="post" action="{{ route('collection-centres.toggle', $centre) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-warning" title="Activate/deactivate" data-toggle="tooltip">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </form>
                                @if($centre->lab_orders_count == 0 && $centre->users_count == 0 && !$centre->trashed())
                                    <form class="d-inline" method="post" action="{{ route('collection-centres.destroy', $centre) }}" onsubmit="return confirm('Archive this collection centre?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Archive centre" data-toggle="tooltip">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="fas fa-inbox fa-2x d-block mb-2"></i>
                                No collection centres found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $centres->links() }}</div>
    </div>
</div>

<!-- Modal: Add Centre -->
<div class="modal fade" id="centreModal">
    <div class="modal-dialog modal-lg">
        <form method="post" action="{{ route('collection-centres.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle text-primary mr-2"></i>Add Collection Centre</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    @foreach([
                        ['name', 'Centre Name', 'required'],
                        ['contact_person', 'Contact Person', ''],
                        ['mobile', 'Mobile Number', ''],
                        ['alternative_mobile', 'Alternative Mobile', ''],
                        ['email', 'Email Address', ''],
                        ['state', 'State', ''],
                        ['district', 'District', ''],
                        ['police_station', 'Police Station', ''],
                        ['pincode', 'Pincode', ''],
                    ] as $field)
                        <div class="col-md-6 form-group">
                            <label>{{ $field[1] }}</label>
                            <input name="{{ $field[0] }}" class="form-control" {{ $field[2] }}>
                        </div>
                    @endforeach
                    <div class="col-12 form-group">
                        <label>Complete Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Centre</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Centre -->
<div class="modal fade" id="editCentreModal">
    <div class="modal-dialog modal-lg">
        <form method="post" action="" class="modal-content" id="editCentreForm">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit text-info mr-2"></i>Edit Collection Centre</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    @foreach([
                        ['name', 'Centre Name'],
                        ['contact_person', 'Contact Person'],
                        ['mobile', 'Mobile Number'],
                        ['alternative_mobile', 'Alternative Mobile'],
                        ['email', 'Email Address'],
                        ['state', 'State'],
                        ['district', 'District'],
                        ['police_station', 'Police Station'],
                        ['pincode', 'Pincode'],
                    ] as $field)
                        <div class="col-md-6 form-group">
                            <label>{{ $field[1] }}</label>
                            <input name="{{ $field[0] }}" id="edit_{{ $field[0] }}" class="form-control" {{ $field[0] === 'name' ? 'required' : '' }}>
                        </div>
                    @endforeach
                    <div class="col-12 form-group">
                        <label>Complete Address</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" class="custom-control-input" name="is_active" value="1" id="edit_is_active">
                            <label class="custom-control-label" for="edit_is_active">Centre is active</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn btn-info"><i class="fas fa-save mr-1"></i> Save changes</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
$(function() {
    $('[data-toggle="tooltip"]').tooltip();
    $('.js-edit-centre').on('click', function() {
        const b = $(this), f = $('#editCentreForm');
        f.attr('action', b.data('action'));
        ['name', 'contact-person', 'mobile', 'alternative-mobile', 'email', 'state', 'district', 'police-station', 'pincode', 'address'].forEach(k => {
            $('#edit_' + k.replace(/-/g, '_')).val(b.data(k) || '');
        });
        $('#edit_is_active').prop('checked', String(b.data('active')) === '1');
    });

    const editId = @json(request('edit'));
    if (editId) {
        const targetBtn = $('.js-edit-centre[data-id="' + editId + '"]');
        if (targetBtn.length) {
            targetBtn.trigger('click');
        }
    }
});
</script>
@endpush
@endsection
