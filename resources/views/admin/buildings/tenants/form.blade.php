@extends('layouts.admin')
@php $editing = $tenant->exists; @endphp
@section('title', $editing ? __('Edit Tenant') : __('Add Tenant'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Tenant') . ' · ' . $tenant->name : __('Add Tenant') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.tenants.index') }}">{{ __('Tenants') }}</a> / {{ $editing ? $tenant->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.tenants.update', $tenant) : route('admin.tenants.store') }}" enctype="multipart/form-data">
    @csrf @if($editing) @method('PUT') @endif
    @if(request('return') === 'lease')<input type="hidden" name="return" value="lease"><input type="hidden" name="unit_id" value="{{ uid_input('unit_id') }}">@endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section">{{ __('Tenant information') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'name', 'label' => __('Full name'), 'value' => $tenant->name, 'required' => true, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'mobile', 'label' => __('Mobile'), 'type' => 'tel', 'value' => $tenant->mobile, 'required' => true, 'col' => 'col-md-3', 'placeholder' => '01XXXXXXXXX'])
                        @include('partials.field', ['name' => 'alt_mobile', 'label' => __('Other mobile'), 'type' => 'tel', 'value' => $tenant->alt_mobile, 'col' => 'col-md-3'])
                        @include('partials.field', ['name' => 'nid', 'label' => __('NID number'), 'value' => $tenant->nid, 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'value' => $tenant->email, 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'occupation', 'label' => __('Occupation / workplace'), 'value' => $tenant->occupation, 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'family_members', 'label' => __('Family members'), 'type' => 'number', 'value' => $tenant->family_members, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'present_address', 'label' => __('Present address'), 'value' => $tenant->present_address, 'col' => 'col-md-9'])
                        @include('partials.field', ['name' => 'permanent_address', 'label' => __('Permanent address'), 'value' => $tenant->permanent_address, 'col' => 'col-12'])
                    </div>
                    <div class="form-section mt-4">{{ __('Emergency contact') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'emergency_name', 'label' => __('Name'), 'value' => $tenant->emergency_name, 'col' => 'col-md-5', 'id' => 'f_em_name'])
                        @include('partials.field', ['name' => 'emergency_relation', 'label' => __('Relation'), 'value' => $tenant->emergency_relation, 'col' => 'col-md-3', 'placeholder' => __('e.g. Brother')])
                        @include('partials.field', ['name' => 'emergency_mobile', 'label' => __('Mobile'), 'type' => 'tel', 'value' => $tenant->emergency_mobile, 'col' => 'col-md-4', 'id' => 'f_em_mobile'])
                        @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'rows' => 2, 'value' => $tenant->notes, 'col' => 'col-12'])
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Documents') }} <span class="small text-muted fw-normal">({{ __('NID, photo, signed agreement...') }})</span></div>
                    @include('partials.doc-rows')
                    @if($editing && $tenant->documents->isNotEmpty())<div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>{{ trans_choice(':count document is saved; open or delete it on the tenant page.|:count documents are saved; open or delete them on the tenant page.', $tenant->documents->count(), ['count' => $tenant->documents->count()]) }}</div>@endif
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="t_active" @checked(old('is_active', $tenant->is_active))>
                        <label class="form-check-label fw-600" for="t_active">{{ __('Active') }}</label>
                    </div>
                    <div class="small text-muted mt-1">{{ __('Inactive tenants are hidden from new agreements.') }}</div>
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button>
                    <a href="{{ $editing ? route('admin.tenants.show', $tenant) : route('admin.tenants.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
