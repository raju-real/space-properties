@extends('layouts.admin')
@php $editing = $lead->exists; @endphp
@section('title', $editing ? __('Edit Lead') : __('New Lead'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Lead') . ' · ' . $lead->code : __('New Lead') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.leads.index') }}">{{ __('Leads') }}</a> / {{ $editing ? $lead->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.leads.update', $lead) : route('admin.leads.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="requirement_id" value="{{ old('requirement_id', uid_of(\App\Models\Requirement::class, $lead->requirement_id)) }}">
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <div class="row g-3">
                @include('partials.client-select', ['selected' => $lead->client_id ? \App\Models\Client::find($lead->client_id) : null, 'col' => 'col-md-6'])
                @include('partials.property-select', ['selected' => $lead->property_id ? \App\Models\Property::withTrashed()->find($lead->property_id) : null, 'col' => 'col-md-6', 'required' => false, 'label' => __('Interested Property (optional)'), 'priceTarget' => '#f_expected_value'])
                @include('partials.field', ['name' => 'stage', 'label' => __('Stage'), 'type' => 'select', 'options' => opts('lead_stages'), 'value' => $lead->stage, 'required' => true, 'col' => 'col-md-3', 'empty' => false])
                @include('partials.field', ['name' => 'priority', 'label' => __('Priority'), 'type' => 'select', 'options' => opts('lead_priorities'), 'list' => 'lead_priorities', 'quick' => true, 'value' => $lead->priority, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'source', 'label' => __('Source'), 'type' => 'select', 'options' => opts('sources'), 'value' => $lead->source, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'expected_value', 'label' => __('Expected Deal Value'), 'type' => 'money', 'value' => $lead->expected_value, 'col' => 'col-md-3'])
                @include('partials.staff-select', ['value' => $lead->assigned_to, 'col' => 'col-md-6', 'label' => __('Assign Lead to Staff')])
                @include('partials.field', ['name' => 'lost_reason', 'label' => __('Lost Reason (if lost)'), 'value' => $lead->lost_reason, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'value' => $lead->notes, 'col' => 'col-12'])
            </div>
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save Lead') }}</button>
            <a href="{{ $editing ? route('admin.leads.show', $lead) : route('admin.leads.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
