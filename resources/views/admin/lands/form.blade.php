@extends('layouts.admin')
@php $editing = $lease->exists; @endphp
@section('title', $editing ? __('Edit Land Lease') : __('New Land Lease'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Land Lease') . ' · ' . $lease->code : __('New Land Lease') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Leases') }}</a> / {{ $editing ? $lease->code : __('New') }}</div>
    </div>
    @if(auth()->user()->seesAllRecords())<a href="{{ route('admin.land-leases.template') }}" class="btn btn-light"><i class="bi bi-file-earmark-richtext me-1"></i>{{ __('Lease template') }}</a>@endif
</div>

<form method="POST" action="{{ $editing ? route('admin.land-leases.update', $lease) : route('admin.land-leases.store') }}" enctype="multipart/form-data">
    @csrf @if($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section">{{ __('Land & lessee') }}</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="f_property_id">{{ __('Land / property') }} <span class="req">*</span></label>
                            @if($editing)
                                <div class="form-control-plaintext fw-600">{{ optional($lease->property)->code }} · {{ optional($lease->property)->title }}</div>
                                <div class="form-text">{{ __('To lease another land, end this lease and make a new one.') }}</div>
                            @else
                                <select name="property_id" id="f_property_id" class="form-select @error('property_id') is-invalid @enderror" required>
                                    <option value="">{{ __('Select land') }}</option>
                                    @foreach($propertyGroups as $gName => $group)
                                        <optgroup label="{{ $gName }}">
                                            @foreach($group as $p)
                                                <option value="{{ $p->unique_id }}" @selected(old('property_id', uid($lease->property)) === $p->unique_id)
                                                        data-area="{{ $p->size ? $p->sizeLabel() : '' }}" data-rent="{{ $p->purpose === 'rent' ? (float) $p->price : '' }}">
                                                    {{ $p->label }}{{ $p->status === 'rented' ? ' · ' . __('Rented') : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('property_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">{{ __('Add the land in Properties first (type: Land). A rented land can still be leased in parts.') }}</div>
                            @endif
                        </div>
                        @include('partials.client-select', ['selected' => $client, 'col' => 'col-md-6', 'label' => __('Lessee (client)')])
                        @include('partials.field', ['name' => 'portion', 'label' => __('Portion leased'), 'value' => $lease->portion, 'col' => 'col-md-4', 'placeholder' => __('e.g. Whole land / North side / Plot 3')])
                        @include('partials.field', ['name' => 'land_area', 'label' => __('Land area'), 'value' => $lease->land_area, 'col' => 'col-md-4', 'placeholder' => __('e.g. 20 Decimal')])
                        @include('partials.field', ['name' => 'land_use', 'label' => __('Land use'), 'type' => 'select', 'options' => opts('land_uses'), 'list' => 'land_uses', 'quick' => true, 'value' => $lease->land_use, 'col' => 'col-md-4'])
                    </div>

                    <div class="form-section mt-4">{{ __('Rent & billing cycle') }}</div>
                    @if($editing)<div class="alert alert-info small py-2"><i class="bi bi-info-circle me-1"></i>{{ __('Changes apply to bills created from now on. Bills already created can be edited in Land Rent Collection.') }}</div>@endif
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'billing_cycle', 'label' => __('Billing cycle'), 'type' => 'select', 'options' => opts('land_billing_cycles'), 'value' => $lease->billing_cycle, 'empty' => false, 'required' => true, 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'cycle_months', 'label' => __('Months per bill'), 'type' => 'number', 'value' => $lease->cycle_months, 'col' => 'col-md-2', 'min' => 1, 'step' => 1, 'placeholder' => __('e.g. 2')])
                        @include('partials.field', ['name' => 'rent_amount', 'label' => __('Rent per period'), 'type' => 'money', 'value' => $lease->rent_amount, 'required' => true, 'col' => 'col-md-3'])
                        @include('partials.field', ['name' => 'due_days', 'label' => __('Pay within (days)'), 'type' => 'number', 'value' => $lease->due_days, 'required' => true, 'col' => 'col-md-3', 'step' => 1, 'help' => __('Days after a period starts. After that the bill is overdue.')])
                        @include('partials.field', ['name' => 'increment_percent', 'label' => __('Rent increase (%)'), 'type' => 'number', 'value' => $lease->increment_percent, 'col' => 'col-6 col-md-3', 'max' => 100])
                        @include('partials.field', ['name' => 'increment_years', 'label' => __('Increase every (years)'), 'type' => 'number', 'value' => $lease->increment_years, 'col' => 'col-6 col-md-3', 'step' => 1])
                        <div class="col-md-6 small text-muted align-self-center" data-increment-hint></div>
                    </div>

                    <div class="form-section mt-4">{{ __('Term, deposit & notice') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'start_date', 'label' => __('Lease start'), 'type' => 'date', 'value' => $lease->start_date, 'required' => true, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'end_date', 'label' => __('Lease expiry'), 'type' => 'date', 'value' => $lease->end_date, 'col' => 'col-6 col-md-3', 'help' => __('Leave empty for an open lease.')])
                        @include('partials.field', ['name' => 'security_deposit', 'label' => __('Security deposit'), 'type' => 'money', 'value' => $lease->security_deposit, 'col' => 'col-6 col-md-2'])
                        @include('partials.field', ['name' => 'advance_amount', 'label' => __('Advance rent'), 'type' => 'money', 'value' => $lease->advance_amount, 'col' => 'col-6 col-md-2'])
                        @include('partials.field', ['name' => 'notice_months', 'label' => __('Notice period (months)'), 'type' => 'number', 'value' => $lease->notice_months, 'col' => 'col-md-2', 'step' => 1])
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Lease terms') }}</div>
                    @include('partials.field', ['name' => 'terms', 'label' => null, 'type' => 'textarea', 'rows' => 10, 'value' => $lease->terms, 'col' => 'col-12', 'editor' => 'full', 'placeholder' => __('Write the lease terms and conditions here...')])
                    @include('admin.lands._tokens')
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card mb-3">
                <div class="card-body">
                    @unless($editing)
                        <div class="form-check">
                            <input type="hidden" name="bill_now" value="0">
                            <input class="form-check-input" type="checkbox" name="bill_now" value="1" id="bill_now" @checked(old('bill_now', true))>
                            <label class="form-check-label" for="bill_now">{{ __('Create the bills of periods that have started') }}</label>
                        </div>
                        <div class="small text-muted mb-3">{{ __('Otherwise they are created with the other bills in Land Rent Collection.') }}</div>
                    @endunless
                    <div class="row g-3">
                        @include('partials.staff-select', ['value' => $lease->assigned_to, 'col' => 'col-12', 'label' => __('Responsible Staff')])
                        @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'rows' => 3, 'value' => $lease->notes, 'col' => 'col-12'])
                    </div>
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-check-lg me-1"></i>{{ $editing ? __('Save') : __('Create lease') }}</button>
                    <a href="{{ $editing ? route('admin.land-leases.show', $lease) : route('admin.land-leases.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Documents') }} <span class="small text-muted fw-normal">({{ __('signed lease, deed, mutation papers...') }})</span></div>
                    @include('partials.doc-rows')
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
@php
    $cycleText = [
        'monthly' => __('per month'), 'quarterly' => __('per 3 months'), 'half_yearly' => __('per 6 months'), 'yearly' => __('per year'),
        'custom' => __('per :count months'), 'one_time' => __('for the whole term'),
        'inc' => __('The rent goes up :pct% every :years year(s) from the start date.'), 'noinc' => __('No yearly increase.'),
    ];
@endphp
<script>
// billing cycle: "every N months" shows the months box, one-time needs an expiry; picking a land copies its area and rent
$(function () {
    const L = @json($cycleText);
    const cycle = document.getElementById('f_billing_cycle'), months = document.getElementById('f_cycle_months');
    const end = document.getElementById('f_end_date'), hint = document.createElement('div');
    hint.className = 'form-text'; document.getElementById('f_rent_amount').closest('[class*=col-]').appendChild(hint);
    const pct = document.getElementById('f_increment_percent'), yrs = document.getElementById('f_increment_years'), incHint = document.querySelector('[data-increment-hint]');
    function sync() {
        const c = cycle.value, box = months.closest('[class*=col-]');
        box.classList.toggle('d-none', c !== 'custom');
        months.required = c === 'custom';
        end.required = c === 'one_time';
        hint.textContent = (L[c] || '').replace(':count', months.value || 'N');
        const p = +pct.value || 0, y = +yrs.value || 0;
        incHint.textContent = p > 0 && y > 0 ? L.inc.replace(':pct', p).replace(':years', y) : L.noinc;
    }
    [cycle, months, pct, yrs].forEach(el => el.addEventListener('input', sync));
    cycle.addEventListener('change', sync);
    sync();
    $('#f_property_id').on('change', function () {
        const opt = this.selectedOptions[0];
        if (!opt || !opt.value) return;
        const area = document.getElementById('f_land_area'), rent = document.getElementById('f_rent_amount');
        if (opt.dataset.area && !area.value) area.value = opt.dataset.area;
        if (opt.dataset.rent && !(+rent.value)) rent.value = opt.dataset.rent;
    });
});
</script>
@endpush
