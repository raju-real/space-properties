@extends('admin.buildings._print')
@php $t = $lease->tenant; $u = $lease->unit; $b = $lease->building; @endphp
@section('print-title', __('Rent Agreement') . ' ' . $lease->code)
@section('head-right')<div class="fw-bold">{{ $lease->code }}</div><div>{{ __('Date') }}: {{ dt($lease->start_date) }}</div>@endsection

@section('sheet')
<div class="doc-title">{{ __('House Rent Agreement') }}</div>
<div class="row g-3 mb-3">
    <div class="col-6">
        <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Landlord') }}</div>
        <dl class="kv">
            <dt>{{ __('Name') }}</dt><dd>{{ optional($b)->owner_name ?: setting('company_name') }}</dd>
            @if(optional($b)->owner_mobile)<dt>{{ __('Mobile') }}</dt><dd>{{ $b->owner_mobile }}</dd>@endif
            <dt>{{ __('Managed by') }}</dt><dd>{{ setting('company_name') }}</dd>
        </dl>
    </div>
    <div class="col-6">
        <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Tenant') }}</div>
        <dl class="kv">
            <dt>{{ __('Name') }}</dt><dd>{{ optional($t)->name }}</dd>
            <dt>{{ __('NID') }}</dt><dd>{{ optional($t)->nid ?: '—' }}</dd>
            <dt>{{ __('Mobile') }}</dt><dd>{{ optional($t)->mobile }}</dd>
            <dt>{{ __('Permanent address') }}</dt><dd>{{ optional($t)->permanent_address ?: '—' }}</dd>
            @if(optional($t)->emergency_name)<dt>{{ __('Emergency contact') }}</dt><dd>{{ $t->emergency_name }} ({{ $t->emergency_relation }}) {{ $t->emergency_mobile }}</dd>@endif
        </dl>
    </div>
</div>
<div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Premises') }}</div>
<dl class="kv mb-3">
    <dt>{{ __('Building') }}</dt><dd>{{ optional($b)->name }}, {{ optional($b)->address ?: optional($b)->location }}</dd>
    <dt>{{ __('Unit') }}</dt><dd>{{ optional($u)->name }} @if(optional($u)->floor)· {{ __('Floor') }} {{ $u->floor }}@endif · {{ optional($u)->typeLabel() }} @if(optional($u)->size)· {{ $u->size }}@endif</dd>
    <dt>{{ __('Period') }}</dt><dd>{{ dt($lease->start_date) }} → {{ $lease->end_date ? dt($lease->end_date) : __('Open') }}</dd>
</dl>
<table class="lines mb-3">
    <thead><tr><th>{{ __('Monthly rent & charges') }}</th><th class="text-end" style="width:30%">{{ __('Amount') }}</th></tr></thead>
    <tbody>
        @foreach($lease->chargeLines() as $line)<tr><td>{{ $line['label'] }}</td><td class="text-end">{{ money($line['amount']) }}</td></tr>@endforeach
        @if(abs($lease->chargesSum() - $lease->total_rent) > 0.009 && $lease->chargesSum() > 0)<tr><td>{{ __('Adjustment') }}</td><td class="text-end">{{ money($lease->total_rent - $lease->chargesSum()) }}</td></tr>@endif
    </tbody>
    <tfoot><tr><td>{{ __('Total monthly rent') }}</td><td class="text-end">{{ money($lease->total_rent) }}</td></tr></tfoot>
</table>
<dl class="kv mb-3">
    <dt>{{ __('Security deposit') }}</dt><dd>{{ money($lease->security_deposit) }}</dd>
    @if($lease->advance_amount > 0)<dt>{{ __('Advance rent') }}</dt><dd>{{ money($lease->advance_amount) }}</dd>@endif
    <dt>{{ __('Rent due by') }}</dt><dd>{{ __('Day :day of each month', ['day' => $lease->rent_due_day]) }}</dd>
    <dt>{{ __('Notice period') }}</dt><dd>{{ trans_choice(':count month|:count months', $lease->notice_months, ['count' => $lease->notice_months]) }}</dd>
</dl>
@if($lease->terms)
    <div class="fw-bold mb-1" style="color:#0f2a4a">{{ __('Terms and conditions') }}</div>
    <div class="terms">{!! $lease->renderedTerms() !!}</div>
@endif
<div class="sign">
    <div>{{ __('Landlord') }}</div>
    <div>{{ __('Tenant') }}</div>
    <div>{{ __('Witness') }} 1</div>
    <div>{{ __('Witness') }} 2</div>
</div>
@endsection
