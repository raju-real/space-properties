@extends('layouts.admin')
@php $editing = $followUp->exists; @endphp
@section('title', $editing ? __('Edit Follow-up') : __('New Follow-up'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Follow-up') : __('Schedule Follow-up') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.follow-ups.index') }}">{{ __('Follow-ups') }}</a> / {{ $editing ? __('Edit') : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.follow-ups.update', $followUp) : route('admin.follow-ups.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    @foreach(['lead_id' => \App\Models\Lead::class, 'requirement_id' => \App\Models\Requirement::class] as $h => $hc)<input type="hidden" name="{{ $h }}" value="{{ old($h, uid_of($hc, $followUp->$h)) }}">@endforeach
    <div class="card" style="max-width:900px">
        <div class="card-body">
            <div class="row g-3">
                @include('partials.client-select', ['selected' => $followUp->client_id ? \App\Models\Client::find($followUp->client_id) : null, 'col' => 'col-md-6'])
                @include('partials.property-select', ['selected' => $followUp->property_id ? \App\Models\Property::withTrashed()->find($followUp->property_id) : null, 'col' => 'col-md-6', 'required' => false, 'label' => __('Property (optional)'), 'all' => 1])
                @include('partials.field', ['name' => 'follow_up_at', 'label' => __('Follow-up Date & Time'), 'type' => 'datetime', 'value' => $followUp->follow_up_at, 'required' => true, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'method', 'label' => __('Method'), 'type' => 'select', 'options' => opts('followup_methods'), 'value' => $followUp->method, 'required' => true, 'col' => 'col-md-4', 'empty' => false])
                @include('partials.staff-select', ['value' => $followUp->assigned_to, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'note', 'label' => __('Follow-up Note (what to discuss)'), 'type' => 'textarea', 'value' => $followUp->note, 'col' => 'col-12'])
                @if($editing)
                    @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => opts('followup_statuses'), 'value' => $followUp->status, 'col' => 'col-md-4', 'empty' => false])
                    @include('partials.field', ['name' => 'outcome', 'label' => __('Outcome'), 'type' => 'textarea', 'rows' => 2, 'value' => $followUp->outcome, 'col' => 'col-md-8'])
                @endif
            </div>
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save') }}</button>
            <a href="{{ route('admin.follow-ups.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
