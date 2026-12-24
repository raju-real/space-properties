@extends('layouts.admin')
@php $editing = $inquiry->exists; @endphp
@section('title', $editing ? __('Edit Inquiry') : __('Log Inquiry'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Inquiry') . ' · ' . $inquiry->code : __('Log Property Inquiry') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.inquiries.index') }}">{{ __('Inquiries') }}</a> / {{ $editing ? $inquiry->code : __('New') }}</div>
    </div>
</div>

@php
    $client = $inquiry->client_id ? \App\Models\Client::find($inquiry->client_id) : null;
    $property = $inquiry->property_id ? \App\Models\Property::withTrashed()->find($inquiry->property_id) : null;
@endphp
<form method="POST" action="{{ $editing ? route('admin.inquiries.update', $inquiry) : route('admin.inquiries.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <div class="form-section">{{ __('Who called / messaged?') }}</div>
            @if($editing || $client)
                <input type="hidden" name="client_mode" value="existing">
                <div class="row g-3">@include('partials.client-select', ['selected' => $client, 'col' => 'col-12'])</div>
            @else
                @php $mode = old('client_mode', 'existing'); @endphp
                <div class="choice-cards mb-3">
                    <input type="radio" class="btn-check" name="client_mode" id="cm_ex" value="existing" data-client-mode @checked($mode === 'existing')>
                    <label class="btn" for="cm_ex"><i class="bi bi-person-check me-1"></i>{{ __('Existing client') }}</label>
                    <input type="radio" class="btn-check" name="client_mode" id="cm_new" value="new" data-client-mode @checked($mode === 'new')>
                    <label class="btn" for="cm_new"><i class="bi bi-person-plus me-1"></i>{{ __('New caller') }}</label>
                </div>
                <div class="row g-3 {{ $mode === 'existing' ? '' : 'd-none' }}" data-client-pane="existing">
                    @include('partials.client-select', ['selected' => null, 'col' => 'col-12', 'required' => false, 'allowNew' => false])
                </div>
                <div class="row g-3 {{ $mode === 'new' ? '' : 'd-none' }}" data-client-pane="new">
                    @include('partials.field', ['name' => 'new_client_name', 'label' => __('Caller Name'), 'value' => null, 'col' => 'col-md-4'])
                    @include('partials.field', ['name' => 'new_client_mobile', 'label' => __('Mobile Number'), 'type' => 'tel', 'value' => null, 'col' => 'col-md-4', 'attrs' => 'data-dup-check="#dupBox"'])
                    @include('partials.field', ['name' => 'new_client_whatsapp', 'label' => __('WhatsApp Number'), 'type' => 'tel', 'value' => null, 'col' => 'col-md-4'])
                    <div class="col-12" id="dupBox"></div>
                </div>
            @endif

            <div class="form-section mt-4">{{ __('About which property?') }}</div>
            <div class="row g-3">
                @include('partials.property-select', ['selected' => $property, 'col' => 'col-12', 'all' => 1])
                @include('partials.field', ['name' => 'inquiry_at', 'label' => __('Inquiry Date & Time'), 'type' => 'datetime', 'value' => $inquiry->inquiry_at, 'required' => true, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'source', 'label' => __('Inquiry Source'), 'type' => 'select', 'options' => opts('sources'), 'value' => $inquiry->source, 'required' => true, 'col' => 'col-md-4', 'empty' => false])
                @include('partials.staff-select', ['name' => 'received_by', 'value' => $inquiry->received_by, 'col' => 'col-md-4', 'label' => __('Call Received By')])
                <div class="col-12">
                    <label class="form-label">{{ __('Client Interest Status') }}</label>
                    <div class="choice-cards">
                        @foreach(opts('interest_statuses') as $k => $l)
                            <input type="radio" class="btn-check" name="interest_status" id="is_{{ $k }}" value="{{ $k }}" @checked(old('interest_status', $inquiry->interest_status) === $k)>
                            <label class="btn" for="is_{{ $k }}">{{ $l }}</label>
                        @endforeach
                    </div>
                </div>
                @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'value' => $inquiry->notes, 'col' => 'col-12', 'placeholder' => __('What did the client ask?')])
            </div>

            @unless($editing)
                <div class="form-section mt-4">{{ __('Next steps (optional)') }}</div>
                <div class="row g-3 align-items-end">
                    @include('partials.field', ['name' => 'follow_up_at', 'label' => __('Schedule follow-up call'), 'type' => 'datetime', 'value' => null, 'col' => 'col-md-5'])
                    <div class="col-md-7">
                        <div class="form-check mb-2">
                            <input type="hidden" name="create_lead" value="0">
                            <input class="form-check-input" type="checkbox" name="create_lead" value="1" id="cl" @checked(old('create_lead', true))>
                            <label class="form-check-label" for="cl">{{ __('Add to Leads pipeline (if interested)') }}</label>
                        </div>
                    </div>
                </div>
            @endunless
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save Inquiry') }}</button>
            <a href="{{ route('admin.inquiries.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
