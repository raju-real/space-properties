@extends('layouts.admin')
@php $editing = $requirement->exists; @endphp
@section('title', $editing ? __('Edit Requirement') : __('New Requirement'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Requirement') . ' · ' . $requirement->code : __('New Client Requirement') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.requirements.index') }}">{{ __('Requirements') }}</a> / {{ $editing ? $requirement->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.requirements.update', $requirement) : route('admin.requirements.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section">{{ __('1. Client') }}</div>
                    @if($editing || $client)
                        <input type="hidden" name="client_mode" value="existing">
                        <div class="row g-3">
                            @include('partials.client-select', ['selected' => $client, 'col' => 'col-12'])
                        </div>
                    @else
                        @php $mode = old('client_mode', 'new'); @endphp
                        <div class="choice-cards mb-3">
                            <input type="radio" class="btn-check" name="client_mode" id="cm_new" value="new" data-client-mode @checked($mode === 'new')>
                            <label class="btn" for="cm_new"><i class="bi bi-person-plus me-1"></i>{{ __('New client') }}</label>
                            <input type="radio" class="btn-check" name="client_mode" id="cm_ex" value="existing" data-client-mode @checked($mode === 'existing')>
                            <label class="btn" for="cm_ex"><i class="bi bi-person-check me-1"></i>{{ __('Existing client') }}</label>
                        </div>
                        <div class="row g-3 {{ $mode === 'new' ? '' : 'd-none' }}" data-client-pane="new">
                            @include('partials.field', ['name' => 'new_client_name', 'label' => __('Client Name'), 'value' => null, 'col' => 'col-md-4', 'required' => false])
                            @include('partials.field', ['name' => 'new_client_mobile', 'label' => __('Mobile Number'), 'type' => 'tel', 'value' => null, 'col' => 'col-md-4', 'placeholder' => '01XXXXXXXXX', 'attrs' => 'data-dup-check="#dupBox"'])
                            @include('partials.field', ['name' => 'new_client_whatsapp', 'label' => __('WhatsApp Number'), 'type' => 'tel', 'value' => null, 'col' => 'col-md-4', 'placeholder' => __('If different')])
                            <div class="col-12" id="dupBox"></div>
                            <div class="col-12 small text-muted mt-0"><i class="bi bi-info-circle"></i> {{ __('If this mobile number already exists, the requirement is linked to that client automatically (no duplicate).') }}</div>
                        </div>
                        <div class="row g-3 {{ $mode === 'existing' ? '' : 'd-none' }}" data-client-pane="existing">
                            @include('partials.client-select', ['selected' => null, 'col' => 'col-12', 'required' => false, 'allowNew' => false])
                        </div>
                    @endif

                    <div class="form-section mt-4">{{ __('2. Requirement details') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'details', 'label' => __('Requirement / Client message'), 'type' => 'textarea', 'rows' => 4, 'value' => $requirement->details, 'required' => true, 'col' => 'col-12',
                            'placeholder' => __('Paste the WhatsApp message or write the requirement, e.g. "Need 3 bed flat in Mirpur, budget 80 lakh, ready flat"')])
                        <div class="col-md-4">
                            <label class="form-label">{{ __('Wants to') }} <span class="req">*</span></label>
                            <div class="choice-cards">
                                @foreach(opts('requirement_purposes') as $k => $l)
                                    <input type="radio" class="btn-check" name="purpose" id="p_{{ $k }}" value="{{ $k }}" @checked(old('purpose', $requirement->purpose) === $k)>
                                    <label class="btn px-4" for="p_{{ $k }}">{{ $l }}</label>
                                @endforeach
                            </div>
                        </div>
                        @include('partials.field', ['name' => 'property_type', 'label' => __('Property Type'), 'type' => 'select', 'options' => opts('property_types'), 'list' => 'property_types', 'quick' => true, 'value' => $requirement->property_type, 'col' => 'col-md-4', 'empty' => __('Any')])
                        @include('partials.field', ['name' => 'preferred_location', 'label' => __('Preferred Location(s)'), 'value' => $requirement->preferred_location, 'col' => 'col-md-4', 'placeholder' => __('e.g. Mirpur, Uttara')])
                        @include('partials.field', ['name' => 'budget_min', 'label' => __('Budget from'), 'type' => 'money', 'value' => $requirement->budget_min, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'budget_max', 'label' => __('Budget up to'), 'type' => 'money', 'value' => $requirement->budget_max, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'size_min', 'label' => __('Size from'), 'type' => 'number', 'value' => $requirement->size_min, 'col' => 'col-4 col-md-2'])
                        @include('partials.field', ['name' => 'size_max', 'label' => __('Size up to'), 'type' => 'number', 'value' => $requirement->size_max, 'col' => 'col-4 col-md-2'])
                        @include('partials.field', ['name' => 'size_unit', 'label' => __('Size unit'), 'type' => 'select', 'options' => opts('size_units'), 'value' => $requirement->size_unit, 'col' => 'col-4 col-md-2', 'empty' => false])
                        @include('partials.field', ['name' => 'bedrooms', 'label' => __('Min. Bedrooms'), 'type' => 'number', 'value' => $requirement->bedrooms, 'col' => 'col-6 col-md-3'])
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card position-sticky" style="top:80px">
                <div class="card-body">
                    <div class="form-section">{{ __('3. Follow-up') }}</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">{{ __('Received via') }} <span class="req">*</span></label>
                            <div class="choice-cards">
                                @foreach(['whatsapp' => 'bi-whatsapp', 'phone' => 'bi-telephone', 'facebook' => 'bi-facebook', 'walk_in' => 'bi-person-walking', 'referral' => 'bi-people', 'website' => 'bi-globe'] as $k => $icon)
                                    <input type="radio" class="btn-check" name="source" id="s_{{ $k }}" value="{{ $k }}" @checked(old('source', $requirement->source) === $k)>
                                    <label class="btn btn-sm" for="s_{{ $k }}"><i class="bi {{ $icon }}"></i> {{ opt_label('sources', $k) }}</label>
                                @endforeach
                            </div>
                        </div>
                        @include('partials.field', ['name' => 'next_follow_up_at', 'label' => __('Next Follow-up Date & Time'), 'type' => 'datetime', 'value' => $requirement->next_follow_up_at, 'col' => 'col-12', 'help' => __('A reminder is created automatically for the assigned staff.')])
                        @include('partials.field', ['name' => 'follow_up_method', 'label' => __('Follow-up by'), 'type' => 'select', 'options' => opts('followup_methods'), 'value' => old('follow_up_method', $requirement->source === 'whatsapp' ? 'whatsapp' : 'call'), 'col' => 'col-6', 'empty' => false])
                        @include('partials.field', ['name' => 'priority', 'label' => __('Priority'), 'type' => 'select', 'options' => opts('priorities'), 'value' => $requirement->priority, 'col' => 'col-6', 'empty' => false])
                        @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => opts('requirement_statuses'), 'value' => $requirement->status, 'col' => 'col-6', 'empty' => false])
                        @include('partials.staff-select', ['value' => $requirement->assigned_to, 'col' => 'col-6', 'label' => __('Assign to')])
                        @unless($editing)
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="hidden" name="create_lead" value="0">
                                    <input class="form-check-input" type="checkbox" name="create_lead" value="1" id="cl" @checked(old('create_lead', true))>
                                    <label class="form-check-label small" for="cl">{{ __('Also add to Leads pipeline (New Lead)') }}</label>
                                </div>
                            </div>
                        @endunless
                    </div>
                </div>
                <div class="sticky-actions d-flex gap-2">
                    <button class="btn btn-gold flex-grow-1" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save Requirement') }}</button>
                    <a href="{{ $editing ? route('admin.requirements.show', $requirement) : route('admin.requirements.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
