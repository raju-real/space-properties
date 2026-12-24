@extends('layouts.admin')
@php $editing = $visit->exists; @endphp
@section('title', $editing ? __('Update Site Visit') : __('Book Site Visit'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Update Site Visit') : __('Book Site Visit') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.site-visits.index') }}">{{ __('Site Visits') }}</a> / {{ $editing ? __('Edit') : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.site-visits.update', $visit) : route('admin.site-visits.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="lead_id" value="{{ old('lead_id', uid_of(\App\Models\Lead::class, $visit->lead_id)) }}">
    <div class="card" style="max-width:900px">
        <div class="card-body">
            <div class="row g-3">
                @include('partials.client-select', ['selected' => $visit->client_id ? \App\Models\Client::find($visit->client_id) : null, 'col' => 'col-md-6'])
                @include('partials.property-select', ['selected' => $visit->property_id ? \App\Models\Property::withTrashed()->find($visit->property_id) : null, 'col' => 'col-md-6'])
                @include('partials.field', ['name' => 'visit_at', 'label' => __('Visit Date & Time'), 'type' => 'datetime', 'value' => $visit->visit_at, 'required' => true, 'col' => 'col-md-4'])
                @include('partials.staff-select', ['value' => $visit->assigned_to, 'col' => 'col-md-4', 'label' => __('Assigned Staff Member')])
                @include('partials.field', ['name' => 'status', 'label' => __('Visit Status'), 'type' => 'select', 'options' => opts('visit_statuses'), 'value' => $visit->status, 'required' => true, 'col' => 'col-md-4', 'empty' => false])
                @include('partials.field', ['name' => 'feedback', 'label' => __('Client Feedback'), 'type' => 'textarea', 'value' => $visit->feedback, 'col' => 'col-md-7'])
                @include('partials.field', ['name' => 'next_action', 'label' => __('Next Action'), 'value' => $visit->next_action, 'col' => 'col-md-5', 'placeholder' => __('e.g. Send revised price offer')])
                @if($editing)
                    @include('partials.field', ['name' => 'next_follow_up_at', 'label' => __('Create follow-up on (optional)'), 'type' => 'datetime', 'value' => null, 'col' => 'col-md-5'])
                @endif
            </div>
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save') }}</button>
            <a href="{{ route('admin.site-visits.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
