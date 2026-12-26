@extends('layouts.admin')
@section('title', __('Land Collection Report'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Land Collection Report') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Management') }}</a> / {{ __('Land rent received') }}</div>
    </div>
    @include('admin.buildings.reports._export')
</div>

<form class="filter-bar" method="GET">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="r_from">{{ __('From') }}</label><input placeholder="{{ __('From date') }}" type="date" name="from" id="r_from" value="{{ $from->toDateString() }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="r_to">{{ __('To') }}</label><input placeholder="{{ __('To date') }}" type="date" name="to" id="r_to" value="{{ $to->toDateString() }}" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">{{ __('Land') }}</label><select name="property_id" class="form-select"><option value="">{{ __('All lands') }}</option>@foreach($properties as $id => $n)<option value="{{ $id }}" @selected($propertyId === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">{{ __('Method') }}</label><select name="method" class="form-select"><option value="">{{ __('All') }}</option>@foreach(opts('payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1">{{ __('Collected by') }}</label><select name="collected_by" class="form-select"><option value="">{{ __('Anyone') }}</option>@foreach($staff as $id => $n)<option value="{{ $id }}" @selected(uid_input('collected_by') === $id)>{{ $n }}</option>@endforeach</select></div>
        @include('partials.filter-actions', ['reset' => route('admin.land-reports.collections')])
    </div>
</form>

<div class="row g-3 mb-3">
    @foreach($report['cards'] as $label => $value)
        <div class="col-6 col-lg"><div class="card stat-card"><span class="icon {{ $loop->first ? 'ic-green' : 'ic-navy' }}"><i class="bi {{ $loop->first ? 'bi-cash-stack' : ($loop->index === 1 ? 'bi-receipt' : 'bi-wallet2') }}"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ $value }}</span><span class="label">{{ $label }}</span></span></div></div>
    @endforeach
</div>

@if($byProperty->count() > 1)
    <div class="card mb-3"><div class="card-body py-2 d-flex flex-wrap gap-3">
        @foreach($byProperty as $b)
            <a href="{{ uid_url_with(['property_id' => $b['uid']]) }}" class="mini-stat"><i class="bi bi-map me-1"></i>{{ $b['name'] }} <b>{{ money($b['total']) }}</b> <span class="text-muted small">({{ $b['count'] }})</span></a>
        @endforeach
    </div></div>
@endif

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Receipt') }}</th><th>{{ __('Lessee') }}</th><th>{{ __('Land') }}</th><th>{{ __('For period') }}</th><th>{{ __('Method') }}</th><th>{{ __('Collected by') }}</th><th class="text-end">{{ __('Amount') }}</th></tr></thead>
            <tbody>
            @forelse($rows as $r)
                <tr>
                    <td class="text-nowrap">{{ dt($r->paid_at) }}</td>
                    <td><a href="{{ route('admin.land-receipts.show', $r->receipt_no) }}" target="_blank" class="fw-600">{{ $r->receipt_no }}</a></td>
                    <td>@if($r->client)<a href="{{ route('admin.clients.show', $r->client) }}">{{ $r->client->name }}</a>@endif</td>
                    <td>{{ optional($r->property)->code }}<div class="cell-sub">@if($r->lease)<a href="{{ route('admin.land-leases.show', $r->lease) }}">{{ $r->lease->code }}</a>@endif</div></td>
                    <td class="text-nowrap">{{ $r->bill ? $r->bill->periodLabel() : '—' }}</td>
                    <td>{{ $r->methodLabel() }}@if($r->reference)<div class="cell-sub">{{ $r->reference }}</div>@endif</td>
                    <td>{{ optional($r->collector)->name }}</td>
                    <td class="text-end text-nowrap fw-600">{{ money($r->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-cash-stack', 'title' => __('No collections'), 'text' => __('Nothing was received in this period.')])</td></tr>
            @endforelse
            </tbody>
            @if($rows->count())
                <tfoot><tr class="fw-bold"><td colspan="7">{{ __('Total') }} ({{ $rows->count() }})</td><td class="text-end text-nowrap">{{ money($rows->sum('amount')) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
