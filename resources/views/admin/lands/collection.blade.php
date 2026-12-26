@extends('layouts.admin')
@section('title', __('Land Rent Collection'))

@php
    $tabs = ['due' => __('With dues'), 'overdue' => __('Overdue'), 'all' => __('All running leases')];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Land Rent Collection') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Management') }}</a> / {{ __('Due bills, rent collection and money receipts') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.land-reports.dues', array_filter(['property_id' => $propertyId])) }}" class="btn btn-light"><i class="bi bi-exclamation-diamond me-1"></i>{{ __('Land Due Report') }}</a>
        <a href="{{ route('admin.land-reports.collections', array_filter(['property_id' => $propertyId])) }}" class="btn btn-light"><i class="bi bi-journal-check me-1"></i>{{ __('Land Collection Report') }}</a>
    </div>
</div>

<form class="filter-bar" method="GET">
    <input type="hidden" name="show" value="{{ $show }}">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search lessee, lease ID or land...') }}"></div>
        <div class="col-6 col-md-3"><select name="property_id" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All lands') }}</option>@foreach($properties as $id => $n)<option value="{{ $id }}" @selected($propertyId === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><select name="cycle" class="form-select" onchange="this.form.submit()"><option value="">{{ __('Any billing cycle') }}</option>@foreach(opts('land_billing_cycles') as $k => $l)<option value="{{ $k }}" @selected(request('cycle') === $k)>{{ $l }}</option>@endforeach</select></div>
        @include('partials.filter-actions', ['reset' => route('admin.land-rent.index')])
    </div>
</form>

@if(session('land_receipt'))
    <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-check-circle me-1"></i>{{ __('Money receipt') }} <b>{{ session('land_receipt') }}</b> {{ __('is ready.') }}</span>
        <a href="{{ route('admin.land-receipts.show', session('land_receipt')) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i>{{ __('Print money receipt') }}</a>
    </div>
@endif
@if($missing > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-receipt me-1"></i>{{ trans_choice(':count rent period has started without a bill.|:count rent periods have started without a bill.', $missing, ['count' => $missing]) }}</span>
        <form method="POST" action="{{ route('admin.land-rent.generate') }}" class="m-0">@csrf
            @if($propertyId)<input type="hidden" name="property_id" value="{{ $propertyId }}">@endif
            <button type="submit" class="btn btn-sm btn-warning fw-600" data-loading="..."><i class="bi bi-lightning-charge me-1"></i>{{ __('Create due bills now') }}</button>
        </form>
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-hourglass-split"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['due']) }}</span><span class="label">{{ __('Total due') }}</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-alarm"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['overdue']) }}</span><span class="label">{{ __('Overdue') }}</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['received_month']) }}</span><span class="label">{{ __('Received this month') }}</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-wallet2"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['received_year']) }}</span><span class="label">{{ __('Received this year') }}</span></span></div></div>
    <div class="col-12 col-lg"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-map"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ $summary['running'] }}</span><span class="label">{{ __('Running land leases') }}</span></span></div></div>
</div>

<div class="status-tabs">
    @foreach($tabs as $k => $l)
        <a href="{{ route('admin.land-rent.index', ['show' => $k] + uid_except(['show', 'page'])) }}" class="{{ $show === $k ? 'active' : '' }}">{{ $l }}</a>
    @endforeach
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Lessee') }}</th><th>{{ __('Land') }}</th><th>{{ __('Rent') }}</th><th>{{ __('Unpaid periods') }}</th><th class="text-end">{{ __('Overdue') }}</th><th class="text-end">{{ __('Total due') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($leases as $l)
                @php
                    $c = $l->client; $bills = $unpaid[$l->id] ?? collect(); $dueSum = (float) $l->due_sum;
                    $first = $bills->first();
                    $wa = $c && $dueSum > 0 ? $c->whatsappLink(__('Dear :name, your land rent for :land (:periods) is :amount. Please pay by :date. Thank you. - :company', [
                        'name' => $c->name, 'land' => optional($l->property)->title, 'periods' => $bills->map(fn ($b) => $b->periodLabel())->implode(', '),
                        'amount' => money($dueSum), 'date' => dt($bills->max('due_date')), 'company' => setting('company_name')])) : null;
                    $running = 0;
                    $opts = $bills->map(function ($b) use (&$running) { $running += $b->due(); return ['start' => $b->period_start->toDateString(), 'label' => $b->periodLabel(), 'total' => round($running, 2)]; })->values();
                @endphp
                <tr>
                    <td class="td-main">@if($c)<a href="{{ route('admin.clients.show', $c) }}" class="fw-600">{{ $c->name }}</a><div class="cell-sub"><a href="tel:{{ $c->mobile }}">{{ $c->mobile }}</a> · <a href="{{ route('admin.land-leases.show', $l) }}">{{ $l->code }}</a></div>@endif</td>
                    <td>{{ optional($l->property)->code }} · {{ \Illuminate\Support\Str::limit(optional($l->property)->title, 28) }}<div class="cell-sub">{{ $l->portion ?: __('Whole land') }}@if($l->land_area) · {{ $l->land_area }}@endif</div></td>
                    <td class="text-nowrap">{{ money($l->rent_amount) }}<div class="cell-sub">{{ $l->cycleLabel() }}</div></td>
                    <td>@forelse($bills as $b)<span class="badge badge-soft-{{ $b->isOverdue() ? 'danger' : 'warning' }} me-1 mb-1" title="{{ __('Pay by') }} {{ dt($b->due_date) }}">{{ $b->periodLabel() }} · {{ money($b->due()) }}</span>@empty<span class="text-muted small">—</span>@endforelse
                        @if($l->oldest_due && \Illuminate\Support\Carbon::parse($l->oldest_due)->lt(today()))<div class="cell-sub text-danger">{{ __('Overdue since :date', ['date' => dt($l->oldest_due)]) }}</div>@endif</td>
                    <td class="text-end text-nowrap {{ $l->overdue_sum > 0 ? 'text-danger' : 'text-muted' }}">{{ money($l->overdue_sum ?? 0) }}</td>
                    <td class="text-end text-nowrap fw-bold {{ $dueSum > 0 ? 'text-danger' : 'text-muted' }}">{{ money($dueSum) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($dueSum > 0)
                            <button type="button" class="btn btn-sm btn-success" data-collect data-lease="{{ $l->unique_id }}" data-bills="{{ $opts->toJson() }}"
                                    data-title="{{ optional($c)->name }} · {{ optional($l->property)->code }} {{ $l->portion ? '· ' . $l->portion : '' }}"><i class="bi bi-cash-coin me-1"></i>{{ __('Collect') }}</button>
                            <a href="{{ route('admin.land-bills.print', $bills->last()) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print bill') }}"><i class="bi bi-printer"></i></a>
                        @endif
                        @if($wa)<a href="{{ $wa }}" target="_blank" class="btn btn-sm btn-icon btn-light text-success" title="{{ __('Send reminder on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>@endif
                        <a href="{{ route('admin.land-leases.show', $l) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Lease details, bills and receipts') }}"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-emoji-smile', 'title' => $show === 'all' ? __('No running land leases') : __('No dues'), 'text' => $missing ? __('Use the button above to create the bills of periods that have started.') : __('Every land rent bill is paid.')])</td></tr>
            @endforelse
            </tbody>
            @if($leases->count())
                <tfoot><tr class="fw-bold"><td colspan="4">{{ __('Total') }} ({{ $leases->count() }})</td><td class="text-end text-nowrap">{{ money($leases->sum('overdue_sum')) }}</td><td class="text-end text-nowrap text-danger">{{ money($leases->sum('due_sum')) }}</td><td></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>

{{-- collect land rent --}}
<div class="modal fade" id="collectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.land-rent.collect') }}" class="modal-content">
            @csrf
            <input type="hidden" name="land_lease_id">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-cash-coin text-success me-2"></i>{{ __('Collect land rent') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12 fw-600" data-collect-title></div>
                <div class="col-12">
                    <label class="form-label" for="cm_upto">{{ __('Pay up to period') }}</label>
                    <select name="upto" id="cm_upto" class="form-select"></select>
                    <div class="form-text">{{ __('The oldest period is paid first.') }}</div>
                </div>
                @include('partials.field', ['name' => 'amount', 'label' => __('Amount received'), 'type' => 'money', 'required' => true, 'col' => 'col-md-6', 'id' => 'cm_amount'])
                @include('partials.field', ['name' => 'paid_at', 'label' => __('Paid on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-md-6', 'id' => 'cm_date'])
                @include('partials.field', ['name' => 'method', 'label' => __('Method'), 'type' => 'select', 'options' => opts('payment_methods'), 'value' => 'cash', 'empty' => false, 'col' => 'col-md-6', 'id' => 'cm_method'])
                @include('partials.field', ['name' => 'reference', 'label' => __('Reference / Trx ID'), 'col' => 'col-md-6', 'id' => 'cm_ref'])
                @include('partials.field', ['name' => 'note', 'label' => __('Note'), 'col' => 'col-12', 'id' => 'cm_note'])
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn btn-success" data-loading="..."><i class="bi bi-check-lg me-1"></i>{{ __('Collect & make receipt') }}</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const fmt = n => '{{ config('crm.currency') }} ' + (+n).toLocaleString('en-IN');
    const cm = document.getElementById('collectModal'), f = cm.querySelector('form'), upto = f.querySelector('#cm_upto');
    upto.addEventListener('change', () => { const o = upto.selectedOptions[0]; if (o) f.amount.value = +o.dataset.total; });
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-collect]');
        if (!b) return;
        const bills = JSON.parse(b.dataset.bills || '[]');
        f.land_lease_id.value = b.dataset.lease;
        upto.innerHTML = '';
        bills.forEach((x, i) => upto.add(new Option(x.label + ' — ' + fmt(x.total), x.start, false, i === bills.length - 1)));
        [...upto.options].forEach((o, i) => o.dataset.total = bills[i].total);
        f.amount.value = bills.at(-1)?.total || '';
        cm.querySelector('[data-collect-title]').textContent = b.dataset.title;
        bootstrap.Modal.getOrCreateInstance(cm).show();
        setTimeout(() => f.amount.select(), 400);
    });
    @if($errors->any() && old('land_lease_id'))
        document.querySelector(`[data-collect][data-lease="{{ old('land_lease_id') }}"]`)?.click();
    @endif
})();
</script>
@endpush
