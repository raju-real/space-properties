@extends('layouts.admin')
@php $editing = $building->exists; @endphp
@section('title', $editing ? __('Edit Building') : __('Add Building'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Building') . ' · ' . $building->name : __('Add Building') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Buildings') }}</a> / {{ $editing ? $building->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.buildings.update', $building) : route('admin.buildings.store') }}" enctype="multipart/form-data">
    @csrf @if($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Building') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'name', 'label' => __('Building name'), 'value' => $building->name, 'required' => true, 'col' => 'col-md-6', 'placeholder' => __('e.g. Green View Tower')])
                        @include('partials.field', ['name' => 'location', 'label' => __('Location / Area'), 'value' => $building->location, 'col' => 'col-md-6', 'placeholder' => __('e.g. Mirpur 10')])
                        @include('partials.field', ['name' => 'address', 'label' => __('Full Address'), 'value' => $building->address, 'col' => 'col-12'])
                        @include('partials.field', ['name' => 'floors', 'label' => __('Number of floors'), 'type' => 'number', 'value' => $building->floors, 'col' => 'col-6 col-md-4'])
                        @include('partials.field', ['name' => 'rent_due_day', 'label' => __('Rent due day of month'), 'type' => 'number', 'value' => $building->rent_due_day, 'required' => true, 'col' => 'col-6 col-md-4', 'min' => 1, 'attrs' => 'max="28" step="1"', 'help' => __('Default for new agreements')])
                        @include('partials.property-select', ['selected' => $building->property_id ? \App\Models\Property::withTrashed()->find($building->property_id) : null, 'required' => false, 'all' => 1, 'col' => 'col-md-4', 'label' => __('Linked CRM property (optional)')])
                    </div>
                    <div class="form-section mt-4">{{ __('Owner & caretaker') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'owner_name', 'label' => __('Owner (landlord) name'), 'value' => $building->owner_name, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'owner_mobile', 'label' => __('Owner mobile'), 'type' => 'tel', 'value' => $building->owner_mobile, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'caretaker_name', 'label' => __('Caretaker / manager name'), 'value' => $building->caretaker_name, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'caretaker_mobile', 'label' => __('Caretaker mobile'), 'type' => 'tel', 'value' => $building->caretaker_mobile, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'value' => $building->notes, 'col' => 'col-12'])
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="b_active" @checked(old('is_active', $building->is_active))>
                        <label class="form-check-label fw-600" for="b_active">{{ __('Active') }}</label>
                    </div>
                    <div class="small text-muted mt-1">{{ __('Inactive buildings are hidden from new agreements.') }}</div>
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button>
                    <a href="{{ $editing ? route('admin.buildings.show', $building) : route('admin.buildings.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Documents') }} <span class="small text-muted fw-normal">({{ __('deed, holding tax, plan...') }})</span></div>
                    @include('partials.doc-rows')
                    @if($editing && $building->documents->isNotEmpty())<div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>{{ trans_choice(':count document is saved; open or delete it on the building page.|:count documents are saved; open or delete them on the building page.', $building->documents->count(), ['count' => $building->documents->count()]) }}</div>@endif
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
