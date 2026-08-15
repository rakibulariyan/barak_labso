@extends('layouts.app')

@section('title', 'Role Permissions')
@section('page-title', 'Role Access Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Role Access</li>
@endsection

@section('content')
<div class="row">
    @foreach($roles as $role)
        <div class="col-md-6 mb-4">
            <div class="card card-outline card-primary h-100">
                <div class="card-header bg-light">
                    <h5 class="m-0 font-weight-bold text-primary"><i class="fas fa-user-shield mr-2"></i>{{ $role->name }}</h5>
                </div>
                <div class="card-body text-sm">
                    <form action="{{ route('roles.update', $role->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        @foreach($permissionGroups as $group)
                            <div class="mb-3 border-bottom pb-2">
                                <h6 class="font-weight-bold text-muted mb-2">{{ $group->name }} Permissions</h6>
                                <div class="row">
                                    @foreach($group->permissions as $perm)
                                        <div class="col-sm-6 mb-1">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" name="permissions[]" id="perm_{{ $role->id }}_{{ $perm->id }}" value="{{ $perm->id }}" class="custom-control-input" {{ $role->permissions->contains($perm->id) ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="perm_{{ $role->id }}_{{ $perm->id }}">
                                                    {{ $perm->name }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        <button type="submit" class="btn btn-primary btn-block font-weight-bold mt-3"><i class="fas fa-save mr-1"></i> Update {{ $role->name }} Permissions</button>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
