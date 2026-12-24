@extends('layouts.admin')
@php $editing = $unit->exists; @endphp
@section('title', $editing ? __('Edit Unit') : __('Add Units'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Unit') . ' · ' . $unit->name : __('Add Units') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Buildings') }}</a> / <a href="{{ route('admin.buildings.show', $building) }}">{{ $building->name }}</a> / {{ $editing ? $unit->name : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.units.update', $unit) : route('admin.units.store') }}">
    @csrf @if($editing) @method('PUT') @endif
    <input type="hidden" name="building_id" value="{{ $building->unique_id }}">
    <div class="card" style="max-width:1100px">
        <div class="card-body">
            <div class="form-section">{{ __('Unit') }}</div>
            <div class="row g-3">
                @if($editing)
                    @include('partials.field', ['name' => 'name', 'label' => __('Unit name / number'), 'value' => $unit->name, 'required' => true, 'col' => 'col-md-4', 'placeholder' => __('e.g. 3B')])
                @else
                    @include('partials.field', ['name' => 'name', 'label' => __('Unit name / number'), 'value' => null, 'required' => true, 'col' => 'col-md-4', 'placeholder' => __('e.g. 2A, 2B, 3A, 3B'), 'help' => __('To add several units with the same rent and charges, separate the names with commas.')])
                @endif
                @include('partials.field', ['name' => 'floor', 'label' => __('Floor'), 'value' => $unit->floor, 'col' => 'col-6 col-md-2', 'placeholder' => __('e.g. 3rd')])
                @include('partials.field', ['name' => 'unit_type', 'label' => __('Unit type'), 'type' => 'select', 'options' => opts('unit_types'), 'value' => $unit->unit_type, 'required' => true, 'empty' => false, 'col' => 'col-6 col-md-3'])
                @include('partials.field', ['name' => 'size', 'label' => __('Size'), 'value' => $unit->size, 'col' => 'col-md-3', 'placeholder' => __('e.g. 1250 sft')])
                @include('partials.field', ['name' => 'bedrooms', 'label' => __('Bedrooms'), 'type' => 'number', 'value' => $unit->bedrooms, 'col' => 'col-6 col-md-2'])
                @include('partials.field', ['name' => 'bathrooms', 'label' => __('Bathrooms'), 'type' => 'number', 'value' => $unit->bathrooms, 'col' => 'col-6 col-md-2'])
                @if($unit->status === 'occupied')
                    <div class="col-md-4"><label class="form-label">{{ __('Status') }}</label><div class="form-control-plaintext">{!! badge('occupied', $unit->statusLabel()) !!} @if($unit->activeLease)<a href="{{ route('admin.leases.show', $unit->activeLease) }}" class="small ms-1">{{ $unit->activeLease->code }} · {{ optional($unit->activeLease->tenant)->name }}</a>@endif</div></div>
                @else
                    @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => ['vacant' => __('Vacant'), 'maintenance' => __('Under Maintenance')], 'value' => $unit->status, 'empty' => false, 'col' => 'col-md-4', 'help' => __('A unit becomes Occupied when an agreement is made.')])
                @endif
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="u_active" @checked(old('is_active', $unit->is_active))>
                        <label class="form-check-label" for="u_active">{{ __('Active') }}</label>
                    </div>
                </div>
            </div>

            <div class="form-section mt-4">{{ __('Monthly rent & charges') }}</div>
            @if($unit->activeLease)
                <div class="alert alert-info small py-2"><i class="bi bi-info-circle me-1"></i>{{ __('The running agreement keeps its own rent and charges. Change them in the agreement; this is the standard rent for future tenants.') }}</div>
            @endif
            @include('partials.charges', ['charges' => $unit->charges, 'total' => $unit->total_rent, 'idPrefix' => 'uc'])

            <div class="row g-3 mt-1">
                @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'rows' => 2, 'value' => $unit->notes, 'col' => 'col-12'])
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2 justify-content-end">
            <a href="{{ route('admin.buildings.show', $building) }}" class="btn btn-light">{{ __('Cancel') }}</a>
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button>
        </div>
    </div>
</form>
@endsection
