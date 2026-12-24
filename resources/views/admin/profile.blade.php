@extends('layouts.admin')
@section('title', __('My Profile'))

@section('content')
<div class="page-head">
    <div class="d-flex gap-3 align-items-center">
        @if($user->photoUrl())<img src="{{ $user->photoUrl() }}" class="avatar avatar-lg" alt="">@else<span class="avatar avatar-lg avatar-gold">{{ $user->initials() }}</span>@endif
        <div><h1 class="mb-1">{{ $user->name }}</h1><div class="crumbs"><span class="code-pill">{{ $user->staff_id }}</span> · {{ $user->roleLabel() }} · {{ '@' . $user->username }}</div></div>
    </div>
</div>

<form method="POST" action="{{ route('admin.profile.update') }}">
    @csrf @method('PUT')
    <div class="card" style="max-width:820px">
        <div class="card-body">
            <div class="form-section">{{ __('My details') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'name', 'label' => __('Full Name'), 'value' => $user->name, 'required' => true, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'phone', 'label' => __('Mobile'), 'type' => 'tel', 'value' => $user->phone, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'value' => $user->email, 'col' => 'col-md-6'])
            </div>
            <div class="form-section mt-4">{{ __('Change password') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'current_password', 'label' => __('Current Password'), 'type' => 'password', 'col' => 'col-md-4', 'attrs' => 'autocomplete="current-password"'])
                @include('partials.field', ['name' => 'password', 'label' => __('New Password'), 'type' => 'password', 'col' => 'col-md-4', 'attrs' => 'autocomplete="new-password" minlength="6"'])
                @include('partials.field', ['name' => 'password_confirmation', 'label' => __('Confirm Password'), 'type' => 'password', 'col' => 'col-md-4', 'attrs' => 'autocomplete="new-password"'])
                <div class="col-12 form-text">{{ __('Leave the password fields blank to keep your current password.') }}</div>
            </div>
        </div>
        <div class="card-footer bg-white text-end"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button></div>
    </div>
</form>
@endsection
