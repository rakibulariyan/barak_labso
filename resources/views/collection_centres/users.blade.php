@extends('layouts.app')

@section('title', 'CC Users')

@section('content')
<div class="container-fluid pb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-1"><i class="fas fa-user-friends text-primary mr-2"></i>Collection Centre Users</h1>
            <p class="text-muted mb-0">Manage login accounts and centre assignments securely.</p>
        </div>
        <button class="btn btn-primary shadow-sm mt-2 mt-md-0" data-toggle="modal" data-target="#userModal">
            <i class="fas fa-user-plus mr-1"></i> Add CC User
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
            ['Total users', $totalUsers, 'primary', 'fa-users'],
            ['Active users', $activeUsers, 'success', 'fa-user-check'],
            ['Inactive users', $inactiveUsers, 'warning', 'fa-user-lock'],
            ['Centres with users', $assignedCentres, 'info', 'fa-clinic-medical'],
        ] as $card)
            <div class="col-6 col-xl-3">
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
            <form class="form-row align-items-center" method="GET" action="{{ route('collection-centres.users.index') }}">
                <div class="col-lg-5 mb-2 mb-lg-0">
                    <div class="input-group input-group-sm">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                        </div>
                        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, login ID, email or mobile">
                    </div>
                </div>
                <div class="col-sm-4 col-lg-2 mb-2 mb-lg-0">
                    <select name="status" class="form-control form-control-sm">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-sm-5 col-lg-3 mb-2 mb-lg-0">
                    <select name="collection_centre_id" class="form-control form-control-sm">
                        <option value="">All centres</option>
                        @foreach($centres as $centre)
                            <option value="{{ $centre->id }}" @selected((string) request('collection_centre_id') === (string) $centre->id)>{{ $centre->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-auto">
                    <button class="btn btn-sm btn-outline-primary mr-1">Filter</button>
                    <a href="{{ route('collection-centres.users.index') }}" class="btn btn-sm btn-light">Reset</a>
                </div>
            </form>
        </div>

        <div class="card-body border-bottom py-2">
            <div class="d-flex justify-content-between align-items-center small text-muted">
                <span><i class="fas fa-info-circle mr-1"></i>{{ $users->total() }} matching account{{ $users->total() === 1 ? '' : 's' }}</span>
                <span>Page {{ $users->currentPage() }} of {{ max(1, $users->lastPage()) }}</span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Login ID</th>
                        <th>User</th>
                        <th>Contact</th>
                        <th>Assigned centre</th>
                        <th>Last login</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td><span class="badge badge-dark">{{ $user->employee_id }}</span></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mr-2" style="width:34px;height:34px">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <strong>{{ $user->name }}</strong>
                                        <div class="small text-muted">Created {{ optional($user->created_at)->format('d M Y') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                {{ $user->email ?: '-' }}
                                <div class="small text-muted">{{ $user->mobile ?: 'No mobile' }}</div>
                            </td>
                            <td>{{ $user->collectionCentre?->display_name ?: 'Unassigned' }}</td>
                            <td>{{ $user->last_login_at ? $user->last_login_at->format('d M Y, h:i A') : 'Never' }}</td>
                            <td>
                                <span class="badge badge-{{ $user->status === 'active' ? 'success' : 'secondary' }}">
                                    <i class="fas fa-circle small mr-1"></i>{{ ucfirst($user->status) }}
                                </span>
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button"
                                    class="btn btn-sm btn-outline-info js-edit-user"
                                    title="Edit user"
                                    data-toggle="modal"
                                    data-target="#editUserModal"
                                    data-action="{{ route('collection-centres.users.update', $user) }}"
                                    data-name="{{ $user->name }}"
                                    data-email="{{ $user->email }}"
                                    data-mobile="{{ $user->mobile }}"
                                    data-centre="{{ $user->collection_centre_id }}"
                                    data-status="{{ $user->status }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form class="d-inline" method="post" action="{{ route('collection-centres.users.toggle', $user) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-warning" title="Activate/deactivate" data-toggle="tooltip">
                                        <i class="fas fa-power-off"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="fas fa-user-slash fa-2x d-block mb-2"></i>
                                <strong>No CC users found</strong>
                                <div class="small mt-1">Try changing the filters or create the first centre user.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-between align-items-center">
            <form class="form-inline small text-muted" method="get">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <input type="hidden" name="collection_centre_id" value="{{ request('collection_centre_id') }}">
                <label class="mr-2">Rows per page</label>
                <select name="per_page" class="form-control form-control-sm" onchange="this.form.submit()">
                    <option value="10" @selected($perPage === 10)>10</option>
                    <option value="15" @selected($perPage === 15)>15</option>
                    <option value="25" @selected($perPage === 25)>25</option>
                    <option value="50" @selected($perPage === 50)>50</option>
                </select>
            </form>
            <div class="mt-2 mt-md-0">{{ $users->links() }}</div>
        </div>
    </div>
</div>

<!-- Modal: Add CC User -->
<div class="modal fade" id="userModal">
    <div class="modal-dialog modal-lg">
        <form method="post" action="{{ route('collection-centres.users.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus text-primary mr-2"></i>Add CC User</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small">
                    <i class="fas fa-shield-alt mr-1"></i>Each account is restricted to exactly one active collection centre.
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Full name</label>
                        <input name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Mobile number</label>
                        <input name="mobile" class="form-control">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Email / login contact</label>
                        <input name="email" type="email" class="form-control">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Assigned centre</label>
                        <select name="collection_centre_id" class="form-control" required>
                            <option value="">Select active centre</option>
                            @foreach($centres as $centre)
                                <option value="{{ $centre->id }}">{{ $centre->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Password</label>
                        <input name="password" type="password" class="form-control" minlength="8" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Confirm password</label>
                        <input name="password_confirmation" type="password" class="form-control" minlength="8" required>
                    </div>
                </div>
                <input type="hidden" name="status" value="active">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Create user</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit CC User -->
<div class="modal fade" id="editUserModal">
    <div class="modal-dialog modal-lg">
        <form method="post" action="" class="modal-content" id="editUserForm">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-edit text-info mr-2"></i>Edit CC User</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Full name</label>
                        <input name="name" id="edit_user_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Mobile number</label>
                        <input name="mobile" id="edit_user_mobile" class="form-control">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Email</label>
                        <input name="email" id="edit_user_email" type="email" class="form-control">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Assigned centre</label>
                        <select name="collection_centre_id" id="edit_user_centre" class="form-control" required>
                            @foreach($centres as $centre)
                                <option value="{{ $centre->id }}">{{ $centre->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>New password <small class="text-muted">(optional)</small></label>
                        <input name="password" type="password" class="form-control" minlength="8">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Confirm new password</label>
                        <input name="password_confirmation" type="password" class="form-control" minlength="8">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Account status</label>
                        <select name="status" id="edit_user_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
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
    $('.js-edit-user').on('click', function() {
        const b = $(this), f = $('#editUserForm');
        f.attr('action', b.data('action'));
        $('#edit_user_name').val(b.data('name') || '');
        $('#edit_user_email').val(b.data('email') || '');
        $('#edit_user_mobile').val(b.data('mobile') || '');
        $('#edit_user_centre').val(b.data('centre') || '');
        $('#edit_user_status').val(b.data('status') || 'active');
    });
});
</script>
@endpush
@endsection
