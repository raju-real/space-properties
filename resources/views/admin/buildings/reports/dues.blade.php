@extends('layouts.admin')
@section('title', __('Due Report'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Due Report') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Building Management') }}</a> / {{ __('Unpaid rent and bills, per tenant') }}</div>
    </div>
    @include('admin.buildings.reports._export')
</div>

<form class="filter-bar" method="GET">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3"><label class="form-label small mb-1" for="r_month">{{ __('Up to month') }}</label><input placeholder="{{ __('Select month') }}" type="month" name="month" id="r_month" value="{{ $asOf }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">{{ __('Building') }}</label><select name="building_id" class="form-select"><option value="">{{ __('All buildings') }}</option>@foreach($buildings as $id => $n)<option value="{{ $id }}" @selected($buildingId === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3"><label class="form-label small mb-1">{{ __('Months due') }}</label><select name="min_months" class="form-select"><option value="">{{ __('Any') }}</option>@foreach([2, 3, 6] as $n)<option value="{{ $n }}" @selected((int) request('min_months') === $n)>{{ __(':count months or more', ['count' => $n]) }}</option>@endforeach</select></div>
        @include('partials.filter-actions', ['reset' => route('admin.building-reports.dues')])
    </div>
</form>

<div class="row g-3 mb-3">
    @foreach($report['cards'] as $label => $value)
        <div class="col-6 col-lg-4"><div class="card stat-card"><span class="icon {{ $loop->first ? 'ic-red' : ($loop->last ? 'ic-gold' : 'ic-navy') }}"><i class="bi {{ $loop->first ? 'bi-hourglass-split' : ($loop->last ? 'bi-door-closed' : 'bi-people') }}"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ $value }}</span><span class="label">{{ $label }}</span></span></div></div>
    @endforeach
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Tenant') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Unpaid months') }}</th><th class="text-end">{{ __('Billed') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Total due') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($lines as $l)
                @php $lease = $l['lease']; $t = $lease->tenant; @endphp
                <tr>
                    <td class="td-main">@if($t)<a href="{{ route('admin.tenants.show', $t) }}" class="fw-600">{{ $t->name }}</a><div class="cell-sub"><a href="tel:{{ $t->mobile }}">{{ $t->mobile }}</a></div>@endif</td>
                    <td><span class="unit-name">{{ optional($lease->unit)->name }}</span><div class="cell-sub">{{ optional($lease->building)->name }} · <a href="{{ route('admin.leases.show', $lease) }}">{{ $lease->code }}</a> @if($lease->status === 'ended'){!! badge('ended', __('Ended')) !!}@endif</div></td>
                    <td><span class="fw-600 {{ count($l['months']) >= 3 ? 'text-danger' : '' }}">{{ count($l['months']) }}</span>
                        <div class="cell-sub">{{ collect($l['months'])->map(fn ($m) => \App\Models\UnitBill::labelForMonth($m))->implode(', ') }}</div></td>
                    <td class="text-end text-nowrap">{{ money($l['billed']) }}</td>
                    <td class="text-end text-nowrap">{{ money($l['paid']) }}</td>
                    <td class="text-end text-nowrap text-danger fw-bold">{{ money($l['due']) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($t && $wa = $t->whatsappLink(__('Dear :name, your unpaid rent for :unit (:building) is :amount for :months. Please pay soon. Thank you. - :company', ['name' => $t->name, 'unit' => optional($lease->unit)->name, 'building' => optional($lease->building)->name, 'amount' => money($l['due']), 'months' => collect($l['months'])->map(fn ($m) => \App\Models\UnitBill::labelForMonth($m))->implode(', '), 'company' => setting('company_name')])))
                            <a href="{{ $wa }}" target="_blank" class="btn btn-sm btn-icon btn-light text-success" title="{{ __('Send reminder on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>
                        @endif
                        <a href="{{ route('admin.leases.show', $lease) }}" class="btn btn-sm btn-success"><i class="bi bi-cash-coin me-1"></i>{{ __('Collect') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-emoji-smile', 'title' => __('No dues'), 'text' => __('Every bill up to this month is paid.')])</td></tr>
            @endforelse
            </tbody>
            @if($lines->count())
                <tfoot><tr class="fw-bold"><td colspan="3">{{ __('Total') }} ({{ $lines->count() }})</td><td class="text-end text-nowrap">{{ money($lines->sum('billed')) }}</td><td class="text-end text-nowrap">{{ money($lines->sum('paid')) }}</td><td class="text-end text-nowrap text-danger">{{ money($lines->sum('due')) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
