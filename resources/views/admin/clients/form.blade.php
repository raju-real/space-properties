@extends('layouts.admin')
@php $editing = $client->exists; @endphp
@section('title', $editing ? __('Edit Client') : __('Add Client'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Client') . ' · ' . $client->code : __('Add New Client') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.clients.index') }}">{{ __('Clients') }}</a> / {{ $editing ? $client->name : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.clients.update', $client) : route('admin.clients.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="redirect_to" value="{{ old('redirect_to', request('redirect_to')) }}">
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <div class="form-section">{{ __('Contact') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'name', 'label' => __('Client Name'), 'value' => $client->name, 'required' => true, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'type', 'label' => __('Client Type'), 'type' => 'select', 'options' => opts('client_types'), 'value' => $client->type, 'required' => true, 'col' => 'col-md-6', 'empty' => false])
                @include('partials.field', ['name' => 'mobile', 'label' => __('Mobile Number'), 'type' => 'tel', 'value' => $client->mobile, 'required' => true, 'col' => 'col-md-4', 'placeholder' => '01XXXXXXXXX', 'attrs' => 'data-dup-check="#dupBox"' . ($editing ? ' data-except="' . $client->id . '"' : '')])
                @include('partials.field', ['name' => 'whatsapp', 'label' => __('WhatsApp Number'), 'type' => 'tel', 'value' => $client->whatsapp, 'col' => 'col-md-4', 'placeholder' => __('Leave empty if same as mobile')])
                @include('partials.field', ['name' => 'email', 'label' => __('Email'), 'type' => 'email', 'value' => $client->email, 'col' => 'col-md-4'])
                <div class="col-12" id="dupBox"></div>
                @include('partials.field', ['name' => 'address', 'label' => __('Address'), 'value' => $client->address, 'col' => 'col-12'])
            </div>

            <div class="form-section mt-4">{{ __('Interest & budget') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'budget_min', 'label' => __('Budget (min)'), 'type' => 'money', 'value' => $client->budget_min, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'budget_max', 'label' => __('Budget (max)'), 'type' => 'money', 'value' => $client->budget_max, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'preferred_property_type', 'label' => __('Preferred Property Type'), 'type' => 'select', 'options' => opts('property_types'), 'list' => 'property_types', 'quick' => true, 'value' => $client->preferred_property_type, 'col' => 'col-md-3', 'empty' => __('Any')])
                @include('partials.field', ['name' => 'preferred_location', 'label' => __('Preferred Location'), 'value' => $client->preferred_location, 'col' => 'col-md-3'])
            </div>

            <div class="form-section mt-4">{{ __('CRM') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'source', 'label' => __('Source'), 'type' => 'select', 'options' => opts('sources'), 'value' => $client->source, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'registered_at', 'label' => __('Registration Date'), 'type' => 'date', 'value' => $client->registered_at, 'col' => 'col-md-4'])
                @include('partials.staff-select', ['value' => $client->assigned_to, 'col' => 'col-md-4', 'label' => __('Assigned Sales Executive')])
                @include('partials.field', ['name' => 'notes', 'label' => __('Client Notes'), 'type' => 'textarea', 'value' => $client->notes, 'col' => 'col-12'])
            </div>

            @if(session('duplicates'))
                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="confirm_duplicate" value="1" id="cd">
                    <label class="form-check-label fw-600 text-danger" for="cd">{{ __('Save anyway (I checked, this is a different person)') }}</label>
                </div>
            @endif
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save Client') }}</button>
            <a href="{{ $editing ? route('admin.clients.show', $client) : route('admin.clients.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
