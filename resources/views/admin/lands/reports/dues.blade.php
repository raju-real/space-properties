@extends('layouts.admin')
@section('title', __('Land Due Report'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Land Due Report') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Management') }}</a> / {{ __('Unpaid land rent, per lessee') }}</div>
    </div>
    @include('admin.buildings.reports._export')
</div>

<form class="filter-bar" method="GET">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="r_date">{{ __('As of date') }}</label><input placeholder="{{ __('Select date') }}" type="date" name="date" id="r_date" value="{{ $asOf->toDateString() }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">{{ __('Land') }}</label><select name="property_id" class="form-select"><option value="">{{ __('All lands') }}</option>@foreach($properties as $id => $n)<option value="{{ $id }}" @selected($propertyId === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">{{ __('Billing cycle') }}</label><select name="cycle" class="form-select"><option value="">{{ __('Any') }}</option>@foreach(opts('land_billing_cycles') as $k => $l)<option value="{{ $k }}" @selected(request('cycle') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">{{ __('Overdue') }}</label><select name="overdue" class="form-select"><option value="">{{ __('Any') }}</option>@foreach([1, 30, 90, 180, 365] as $n)<option value="{{ $n }}" @selected($minDays === $n)>{{ $n === 1 ? __('Overdue only') : __(':count days or more', ['count' => $n]) }}</option>@endforeach</select></div>
        @include('partials.filter-actions', ['reset' => route('admin.land-reports.dues')])
    </div>
</form>

<div class="row g-3 mb-3">
    @foreach($report['cards'] as $label => $value)
        <div class="col-6 col-lg-4"><div class="card stat-card"><span class="icon {{ $loop->first ? 'ic-red' : ($loop->last ? 'ic-gold' : 'ic-navy') }}"><i class="bi {{ $loop->first ? 'bi-hourglass-split' : ($loop->last ? 'bi-alarm' : 'bi-people') }}"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ $value }}</span><span class="label">{{ $label }}</span></span></div></div>
    @endforeach
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Lessee') }}</th><th>{{ __('Land') }}</th><th>{{ __('Unpaid periods') }}</th><th class="text-end">{{ __('Billed') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Overdue (days)') }}</th><th class="text-end">{{ __('Total due') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($lines as $l)
                @php $lease = $l['lease']; $c = $lease->client; $periods = $l['bills']->map(fn ($b) => $b->periodLabel())->implode(', '); @endphp
                <tr>
                    <td class="td-main">@if($c)<a href="{{ route('admin.clients.show', $c) }}" class="fw-600">{{ $c->name }}</a><div class="cell-sub"><a href="tel:{{ $c->mobile }}">{{ $c->mobile }}</a></div>@endif</td>
                    <td>{{ optional($lease->property)->code }} · {{ \Illuminate\Support\Str::limit(optional($lease->property)->title, 28) }}
                        <div class="cell-sub"><a href="{{ route('admin.land-leases.show', $lease) }}">{{ $lease->code }}</a> · {{ $lease->cycleLabel() }} @if($lease->status === 'ended'){!! badge('ended', __('Ended')) !!}@endif</div></td>
                    <td><span class="fw-600">{{ $l['bills']->count() }}</span><div class="cell-sub">{{ $periods }}</div></td>
                    <td class="text-end text-nowrap">{{ money($l['billed']) }}</td>
                    <td class="text-end text-nowrap">{{ money($l['paid']) }}</td>
                    <td class="text-end text-nowrap {{ $l['overdue_days'] >= 90 ? 'text-danger fw-600' : '' }}">{{ $l['overdue_days'] ?: '—' }}</td>
                    <td class="text-end text-nowrap text-danger fw-bold">{{ money($l['due']) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($c && $wa = $c->whatsappLink(__('Dear :name, your unpaid land rent for :land is :amount (:periods). Please pay soon. Thank you. - :company', ['name' => $c->name, 'land' => optional($lease->property)->title, 'amount' => money($l['due']), 'periods' => $periods, 'company' => setting('company_name')])))
                            <a href="{{ $wa }}" target="_blank" class="btn btn-sm btn-icon btn-light text-success" title="{{ __('Send reminder on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>
                        @endif
                        <a href="{{ route('admin.land-leases.show', $lease) }}" class="btn btn-sm btn-success"><i class="bi bi-cash-coin me-1"></i>{{ __('Collect') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-emoji-smile', 'title' => __('No dues'), 'text' => __('Every land rent bill up to this date is paid.')])</td></tr>
            @endforelse
            </tbody>
            @if($lines->count())
                <tfoot><tr class="fw-bold"><td colspan="3">{{ __('Total') }} ({{ $lines->count() }})</td><td class="text-end text-nowrap">{{ money($lines->sum('billed')) }}</td><td class="text-end text-nowrap">{{ money($lines->sum('paid')) }}</td><td></td><td class="text-end text-nowrap text-danger">{{ money($lines->sum('due')) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
