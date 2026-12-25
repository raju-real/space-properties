@extends('layouts.admin')
@php $editing = $rental->exists; @endphp
@section('title', $editing ? __('Edit Rental') : __('New Rental'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Rental') . ' · ' . $rental->code : __('New Rental Agreement') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.rentals.index') }}">{{ __('Rentals') }}</a> / {{ $editing ? $rental->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.rentals.update', $rental) : route('admin.rentals.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <div class="form-section">{{ __('Property & tenant') }}</div>
            <div class="row g-3">
                @include('partials.property-select', ['selected' => $rental->property_id ? \App\Models\Property::withTrashed()->find($rental->property_id) : null, 'col' => 'col-md-6', 'all' => 1, 'priceTarget' => '#f_monthly_rent', 'help' => null])
                @include('partials.client-select', ['name' => 'tenant_id', 'label' => __('Tenant (client)'), 'selected' => $rental->tenant_id ? \App\Models\Client::find($rental->tenant_id) : null, 'col' => 'col-md-6'])
                <div class="col-12 small text-muted"><i class="bi bi-info-circle me-1"></i>{{ __('Owner (landlord) details are taken from the property record.') }} @if(auth()->user()->canAccess('clients')){{ __('Tenant not in the list?') }} <a href="{{ route('admin.clients.create', ['type' => 'tenant']) }}" target="_blank">{{ __('Add new client') }}</a>@endif</div>
            </div>
            <div class="form-section mt-4">{{ __('Rent & agreement') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'monthly_rent', 'label' => __('Monthly Rent'), 'type' => 'money', 'value' => $rental->monthly_rent, 'required' => true, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'security_deposit', 'label' => __('Security Deposit / Advance'), 'type' => 'money', 'value' => $rental->security_deposit, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'rent_due_day', 'label' => __('Rent due day of month'), 'type' => 'number', 'value' => $rental->rent_due_day, 'required' => true, 'col' => 'col-md-4', 'min' => 1, 'attrs' => 'max="28" step="1"'])
                @include('partials.field', ['name' => 'start_date', 'label' => __('Agreement Start'), 'type' => 'date', 'value' => $rental->start_date, 'required' => true, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'end_date', 'label' => __('Agreement Expiry'), 'type' => 'date', 'value' => $rental->end_date, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => opts('rental_statuses'), 'value' => $rental->status, 'required' => true, 'col' => 'col-md-4', 'empty' => false])
                @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'value' => $rental->notes, 'col' => 'col-12'])
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
            <a href="{{ $editing ? route('admin.rentals.show', $rental) : route('admin.rentals.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button>
        </div>
    </div>
</form>
@endsection
