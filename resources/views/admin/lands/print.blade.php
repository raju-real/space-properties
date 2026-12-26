@extends('admin.buildings._print')
@php $c = $lease->client; $p = $lease->property; @endphp
@section('print-title', __('Land Lease') . ' ' . $lease->code)
@section('head-right')<div class="fw-bold">{{ $lease->code }}</div><div>{{ __('Date') }}: {{ dt($lease->start_date) }}</div>@endsection

@section('sheet')
<div class="doc-title">{{ __('Land Lease Agreement') }}</div>
<div class="row g-3 mb-3">
    <div class="col-6">
        <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Lessor') }}</div>
        <dl class="kv">
            <dt>{{ __('Name') }}</dt><dd>{{ optional($p)->owner_name ?: setting('company_name') }}</dd>
            @if(optional($p)->owner_mobile)<dt>{{ __('Mobile') }}</dt><dd>{{ $p->owner_mobile }}</dd>@endif
            <dt>{{ __('Managed by') }}</dt><dd>{{ setting('company_name') }}</dd>
        </dl>
    </div>
    <div class="col-6">
        <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Lessee') }}</div>
        <dl class="kv">
            <dt>{{ __('Name') }}</dt><dd>{{ optional($c)->name }}</dd>
            <dt>{{ __('Mobile') }}</dt><dd>{{ optional($c)->mobile }}</dd>
            <dt>{{ __('Address') }}</dt><dd>{{ optional($c)->address ?: '—' }}</dd>
        </dl>
    </div>
</div>
<div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Land') }}</div>
<dl class="kv mb-3">
    <dt>{{ __('Property') }}</dt><dd>{{ optional($p)->code }} · {{ optional($p)->title }}</dd>
    <dt>{{ __('Address') }}</dt><dd>{{ optional($p)->address ?: optional($p)->location }}</dd>
    <dt>{{ __('Portion leased') }}</dt><dd>{{ $lease->portion ?: __('Whole land') }}@if($lease->land_area) · {{ $lease->land_area }}@endif</dd>
    @if($lease->land_use)<dt>{{ __('Land use') }}</dt><dd>{{ $lease->landUseLabel() }}</dd>@endif
    <dt>{{ __('Period') }}</dt><dd>{{ dt($lease->start_date) }} → {{ $lease->end_date ? dt($lease->end_date) : __('Open') }}</dd>
</dl>
<table class="lines mb-3">
    <thead><tr><th>{{ __('Rent & payment') }}</th><th class="text-end" style="width:40%">{{ __('Amount') }}</th></tr></thead>
    <tbody>
        <tr><td>{{ __('Rent') }} · {{ $lease->cycleLabel() }}</td><td class="text-end">{{ money($lease->rent_amount) }} {{ $lease->perLabel() }}</td></tr>
        <tr><td>{{ __('Rent increase') }}</td><td class="text-end">{{ $lease->increment_percent > 0 && $lease->increment_years > 0 ? __(':pct% every :years year(s)', ['pct' => num($lease->increment_percent), 'years' => $lease->increment_years]) : __('None') }}</td></tr>
        <tr><td>{{ __('Security deposit') }}</td><td class="text-end">{{ money($lease->security_deposit) }}</td></tr>
        @if($lease->advance_amount > 0)<tr><td>{{ __('Advance rent') }}</td><td class="text-end">{{ money($lease->advance_amount) }}</td></tr>@endif
        <tr><td>{{ __('Pay within') }}</td><td class="text-end">{{ __('Within :count days of each period start', ['count' => $lease->due_days]) }}</td></tr>
        <tr><td>{{ __('Notice period') }}</td><td class="text-end">{{ trans_choice(':count month|:count months', $lease->notice_months, ['count' => $lease->notice_months]) }}</td></tr>
    </tbody>
</table>
@if($lease->terms)
    <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Terms and conditions') }}</div>
    <div class="terms">{!! $lease->renderedTerms() !!}</div>
@endif
<div class="sign">
    <div>{{ __('Lessor') }}</div>
    <div>{{ __('Lessee') }}</div>
    <div>{{ __('Witness') }} 1</div>
    <div>{{ __('Witness') }} 2</div>
</div>
@endsection
