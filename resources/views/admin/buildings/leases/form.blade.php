@extends('layouts.admin')
@php $editing = $lease->exists; @endphp
@section('title', $editing ? __('Edit Agreement') : __('New Rent Agreement'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Agreement') . ' · ' . $lease->code : __('New Rent Agreement') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.leases.index') }}">{{ __('Rent Agreements') }}</a> / {{ $editing ? $lease->code : __('New') }}</div>
    </div>
    @if(auth()->user()->seesAllRecords())<a href="{{ route('admin.leases.template') }}" class="btn btn-light"><i class="bi bi-file-earmark-richtext me-1"></i>{{ __('Agreement template') }}</a>@endif
</div>

<form method="POST" action="{{ $editing ? route('admin.leases.update', $lease) : route('admin.leases.store') }}" enctype="multipart/form-data">
    @csrf @if($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section">{{ __('Unit & tenant') }}</div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="f_unit_id">{{ __('Unit') }} <span class="req">*</span></label>
                            @if($editing)
                                <div class="form-control-plaintext fw-600">{{ optional($lease->unit)->name }} <span class="text-muted fw-normal">· {{ optional(optional($lease->unit)->building)->name }}</span></div>
                                <div class="form-text">{{ __('To move the tenant to another unit, end this agreement and make a new one.') }}</div>
                            @else
                                <select name="unit_id" id="f_unit_id" class="form-select @error('unit_id') is-invalid @enderror" required>
                                    <option value="">{{ __('Select a vacant unit') }}</option>
                                    @foreach($unitGroups as $bName => $group)
                                        <optgroup label="{{ $bName }}">
                                            @foreach($group as $u)
                                                <option value="{{ $u->unique_id }}" @selected(old('unit_id', uid($lease->unit)) === $u->unique_id)
                                                        data-charges="{{ json_encode((object) ($u->charges ?? [])) }}" data-total="{{ $u->total_rent }}" data-due-day="{{ $u->building->rent_due_day ?? 5 }}">
                                                    {{ $u->name }}{{ $u->floor ? ' · ' . __('Floor') . ' ' . $u->floor : '' }} · {{ money($u->total_rent) }}{{ $u->status === 'maintenance' ? ' (' . __('Under Maintenance') . ')' : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('unit_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @if($unitGroups->isEmpty())<div class="form-text text-danger">{{ __('No vacant unit. Add units to a building first.') }} <a href="{{ route('admin.buildings.index') }}">{{ __('Buildings') }}</a></div>@endif
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="f_tenant_id">{{ __('Tenant') }} <span class="req">*</span>
                                @unless($editing)<a href="{{ route('admin.tenants.create', ['return' => 'lease', 'unit_id' => old('unit_id', uid($lease->unit))]) }}" class="small ms-2" id="newTenantLink"><i class="bi bi-person-plus"></i> {{ __('New tenant') }}</a>@endunless</label>
                            <select name="tenant_id" id="f_tenant_id" class="form-select @error('tenant_id') is-invalid @enderror" required>
                                <option value="">{{ __('Select tenant') }}</option>
                                @foreach($tenants as $t)<option value="{{ $t->unique_id }}" @selected(old('tenant_id', uid($lease->tenant)) === $t->unique_id)>{{ $t->name }} · {{ $t->mobile }} ({{ $t->code }})</option>@endforeach
                            </select>
                            @error('tenant_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="form-section mt-4">{{ __('Monthly rent & charges') }}</div>
                    @if($editing)<div class="alert alert-info small py-2"><i class="bi bi-info-circle me-1"></i>{{ __('Changes apply to bills created from now on. Bills already created can be edited in Monthly Collection.') }}</div>@endif
                    @include('partials.charges', ['charges' => $lease->charges, 'total' => $lease->total_rent, 'idPrefix' => 'lc'])

                    <div class="form-section mt-4">{{ __('Term, deposit & payment') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'start_date', 'label' => __('Agreement start'), 'type' => 'date', 'value' => $lease->start_date, 'required' => true, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'end_date', 'label' => __('Agreement expiry'), 'type' => 'date', 'value' => $lease->end_date, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'rent_due_day', 'label' => __('Rent due day of month'), 'type' => 'number', 'value' => $lease->rent_due_day, 'required' => true, 'col' => 'col-6 col-md-3', 'min' => 1, 'attrs' => 'max="28" step="1"'])
                        @include('partials.field', ['name' => 'notice_months', 'label' => __('Notice period (months)'), 'type' => 'number', 'value' => $lease->notice_months, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'security_deposit', 'label' => __('Security deposit'), 'type' => 'money', 'value' => $lease->security_deposit, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'advance_amount', 'label' => __('Advance rent'), 'type' => 'money', 'value' => $lease->advance_amount, 'col' => 'col-md-6', 'help' => __('Kept for the record; adjust it in the bills when it is used.')])
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Agreement terms') }}</div>
                    @include('partials.field', ['name' => 'terms', 'label' => null, 'type' => 'textarea', 'rows' => 10, 'value' => $lease->terms, 'col' => 'col-12', 'editor' => 'full', 'placeholder' => __('Write the agreement terms and conditions here...')])
                    @include('admin.buildings.leases._tokens')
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
                            <label class="form-check-label" for="bill_now">{{ __('Create this month\'s bill now') }}</label>
                        </div>
                        <div class="small text-muted mb-2">{{ __('Otherwise it is created with the other bills in Monthly Collection.') }}</div>
                    @endunless
                    @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'type' => 'textarea', 'rows' => 3, 'value' => $lease->notes, 'col' => 'col-12 px-0'])
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><i class="bi bi-check-lg me-1"></i>{{ $editing ? __('Save') : __('Create agreement') }}</button>
                    <a href="{{ $editing ? route('admin.leases.show', $lease) : route('admin.leases.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Documents') }} <span class="small text-muted fw-normal">({{ __('signed agreement, stamp paper...') }})</span></div>
                    @include('partials.doc-rows')
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
// picking a unit copies its rent, charges and the building's due day
$(function () {
    const box = document.querySelector('[data-charge-box]');
    $('#f_unit_id').on('change', function () {
        const opt = this.selectedOptions[0];
        if (!opt || !opt.value) return;
        spmCharges(box).fill(JSON.parse(opt.dataset.charges || '{}'), opt.dataset.total);
        const due = document.getElementById('f_rent_due_day');
        if (due && opt.dataset.dueDay) due.value = opt.dataset.dueDay;
        const link = document.getElementById('newTenantLink');
        if (link) { const u = new URL(link.href); u.searchParams.set('unit_id', opt.value); link.href = u; }
    });
});
</script>
@endpush
