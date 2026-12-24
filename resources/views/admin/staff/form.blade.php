@extends('layouts.admin')
@php $editing = $user->exists; $self = $editing && $user->id === auth()->id(); @endphp
@section('title', $editing ? __('Edit Staff') : __('Add Staff'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Staff') . ' · ' . $user->name : __('Add Staff Account') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.staff.index') }}">{{ __('Staff') }}</a> / {{ $editing ? $user->staff_id : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.staff.update', $user) : route('admin.staff.store') }}" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <div class="form-section">{{ __('Profile') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'name', 'label' => __('Full Name'), 'value' => $user->name, 'required' => true, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'staff_id', 'label' => __('Staff ID'), 'value' => $user->staff_id, 'col' => 'col-md-3', 'placeholder' => __('Auto (STF-0001)')])
                @include('partials.field', ['name' => 'designation', 'label' => __('Designation'), 'value' => $user->designation, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'phone', 'label' => __('Mobile'), 'type' => 'tel', 'value' => $user->phone, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'value' => $user->email, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'joining_date', 'label' => __('Joining Date'), 'type' => 'date', 'value' => $user->joining_date, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'address', 'label' => __('Address'), 'type' => 'textarea', 'rows' => 2, 'value' => $user->address, 'col' => 'col-md-8'])
                <div class="col-md-4">
                    <label class="form-label">{{ __('Photo') }}</label>
                    <div class="d-flex gap-2 align-items-center">
                        @if($user->photoUrl())<img src="{{ $user->photoUrl() }}" class="avatar" alt="">@endif
                        <input type="file" name="photo" accept="image/*" class="form-control">
                    </div>
                    @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-section mt-4">{{ __('Login & access') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'username', 'label' => __('Username (login ID)'), 'value' => $user->username, 'required' => true, 'col' => 'col-md-4', 'attrs' => 'autocomplete="off"'])
                @php $roles = opts('roles'); if (! auth()->user()->isSuperAdmin()) unset($roles['super_admin']); @endphp
                @include('partials.field', ['name' => 'role', 'label' => __('Role'), 'type' => 'select', 'options' => $roles, 'value' => $user->role, 'required' => true, 'col' => 'col-md-4', 'empty' => false, 'attrs' => $self ? 'disabled' : ''])
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="isActive" @checked(old('is_active', $user->is_active)) @disabled($self)>
                        <label class="form-check-label" for="isActive">{{ __('Account active (can log in)') }}</label>
                    </div>
                </div>
                @if($self)<input type="hidden" name="role" value="{{ $user->role }}"><input type="hidden" name="is_active" value="1">@endif
                @include('partials.field', ['name' => 'password', 'label' => $editing ? __('New Password (leave blank to keep)') : __('Password'), 'type' => 'password', 'required' => ! $editing, 'col' => 'col-md-4', 'attrs' => 'autocomplete="new-password" minlength="6"'])
                @include('partials.field', ['name' => 'password_confirmation', 'label' => __('Confirm Password'), 'type' => 'password', 'required' => ! $editing, 'col' => 'col-md-4', 'attrs' => 'autocomplete="new-password"'])
                <div class="col-md-4 small text-muted d-flex align-items-end"><span><i class="bi bi-shield-lock me-1"></i>{{ __('Minimum 6 characters. Module access is controlled in Settings → Role Permissions.') }}</span></div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
            <a href="{{ $editing ? route('admin.staff.show', $user) : route('admin.staff.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button>
        </div>
    </div>
</form>
@endsection
