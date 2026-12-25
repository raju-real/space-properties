@extends('layouts.admin')
@section('title', __('Monthly Collection'))

@php
    $m = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month . '-01');
    $nav = fn ($to) => route('admin.collection.index', array_filter(['month' => $to, 'building_id' => $buildingId]));
    $monthLabel = \App\Models\UnitBill::labelForMonth($month);
    $totals = ['amount' => $bills->sum('amount'), 'paid' => $bills->sum('paid'), 'due' => $bills->sum(fn ($b) => $b->due()), 'older' => $bills->sum(fn ($b) => (float) optional($older[$b->lease_id] ?? null)->due)];
@endphp

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Monthly Collection') }} · {{ $monthLabel }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Building Management') }}</a> / {{ __('Bills, rent collection and dues of the month') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.building-reports.dues', array_filter(['month' => $month, 'building_id' => $buildingId])) }}" class="btn btn-light"><i class="bi bi-exclamation-diamond me-1"></i>{{ __('Due Report') }}</a>
        <a href="{{ route('admin.building-reports.collections', array_filter(['from' => $m->toDateString(), 'to' => $m->copy()->endOfMonth()->toDateString(), 'building_id' => $buildingId])) }}" class="btn btn-light"><i class="bi bi-journal-check me-1"></i>{{ __('Collection Report') }}</a>
    </div>
</div>

<form class="filter-bar" method="GET">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-auto">
            <div class="input-group month-nav">
                <a href="{{ $nav($m->copy()->subMonth()->format('Y-m')) }}" class="btn btn-light" title="{{ __('Previous month') }}"><i class="bi bi-chevron-left"></i></a>
                <input placeholder="{{ __('Select month') }}" type="month" name="month" value="{{ $month }}" class="form-control" onchange="this.form.submit()" aria-label="{{ __('Month') }}">
                <a href="{{ $nav($m->copy()->addMonth()->format('Y-m')) }}" class="btn btn-light" title="{{ __('Next month') }}"><i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
        <div class="col-6 col-md-3"><select name="building_id" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All buildings') }}</option>@foreach($buildings as $id => $n)<option value="{{ $id }}" @selected($buildingId === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-md"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search tenant or unit...') }}"></div>
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @include('partials.filter-actions', ['reset' => route('admin.collection.index', ['month' => $month])])
    </div>
</form>

@if(session('money_receipt'))
    <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-check-circle me-1"></i>{{ __('Money receipt') }} <b>{{ session('money_receipt') }}</b> {{ __('is ready.') }}</span>
        <a href="{{ route('admin.collection.receipt', session('money_receipt')) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i>{{ __('Print money receipt') }}</a>
    </div>
@endif
@if($missing > 0)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-receipt me-1"></i>{{ trans_choice(':count running agreement has no bill for :month yet.|:count running agreements have no bill for :month yet.', $missing, ['count' => $missing, 'month' => $monthLabel]) }}</span>
        <form method="POST" action="{{ route('admin.collection.generate') }}" class="m-0">@csrf
            <input type="hidden" name="month" value="{{ $month }}">@if($buildingId)<input type="hidden" name="building_id" value="{{ $buildingId }}">@endif
            <button type="submit" class="btn btn-sm btn-warning fw-600" data-loading="..."><i class="bi bi-lightning-charge me-1"></i>{{ __('Create bills for :month', ['month' => $monthLabel]) }}</button>
        </form>
    </div>
@endif

<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-receipt"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['billed']) }}</span><span class="label">{{ __('Billed this month') }}</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['paid']) }}</span><span class="label">{{ __('Collected') }} ({{ $summary['rate'] }}%)</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-hourglass-split"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['due']) }}</span><span class="label">{{ __('Due this month') }}</span></span></div></div>
    <div class="col-6 col-lg"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-clock-history"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['older_due']) }}</span><span class="label">{{ __('Earlier dues') }}</span></span></div></div>
    <div class="col-12 col-lg"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-wallet2"></i></span><span><span class="value d-block" style="font-size:1.05rem">{{ money($summary['received']) }}</span><span class="label">{{ __('Cash received in :month', ['month' => $monthLabel]) }}</span></span></div></div>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.collection.index', uid_except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}">{{ __('All bills') }}<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(opts('bill_statuses') as $k => $l)
        <a href="{{ route('admin.collection.index', ['status' => $k] + uid_except(['status', 'page'])) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}<span class="count">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
    @if($vacant)<span class="ms-auto small text-muted align-self-center"><i class="bi bi-door-open me-1"></i>{{ trans_choice(':count unit is vacant|:count units are vacant', $vacant, ['count' => $vacant]) }}</span>@endif
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{{ __('Unit') }}</th><th>{{ __('Tenant') }}</th><th class="text-end">{{ __('Bill') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th class="text-end">{{ __('Earlier dues') }}</th><th>{{ __('Status') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($bills as $b)
                @php
                    $old = $older[$b->lease_id] ?? null; $oldDue = (float) optional($old)->due; $payable = $b->due() + $oldDue;
                    $t = $b->tenant;
                    $wa = $t && $payable > 0 ? $t->whatsappLink(__('Dear :name, your rent bill for :month (:unit, :building) is :amount. Total payable now: :payable. Please pay by :date. Thank you. - :company', [
                        'name' => $t->name, 'month' => $b->monthLabel(), 'unit' => optional($b->unit)->name, 'building' => optional($b->building)->name, 'amount' => money($b->amount),
                        'payable' => money($payable), 'date' => dt($b->due_date), 'company' => setting('company_name')])) : null;
                @endphp
                <tr>
                    <td class="td-main"><span class="unit-name">{{ optional($b->unit)->name }}</span><div class="cell-sub">{{ optional($b->building)->name }}</div></td>
                    <td>@if($t)<a href="{{ route('admin.tenants.show', $t) }}" class="fw-600">{{ $t->name }}</a><div class="cell-sub"><a href="tel:{{ $t->mobile }}">{{ $t->mobile }}</a> · <a href="{{ route('admin.leases.show', $b->lease) }}">{{ optional($b->lease)->code }}</a></div>@endif</td>
                    <td class="text-end text-nowrap"><span class="fw-600">{{ money($b->amount) }}</span>
                        @php $lines = $b->chargeLines(); @endphp
                        @if(count($lines))<div class="cell-sub" title="{{ collect($lines)->map(fn ($l) => $l['label'] . ': ' . money($l['amount']))->implode(' · ') }}" data-bs-toggle="tooltip">{{ count($lines) }} {{ __('charges') }} <i class="bi bi-info-circle"></i></div>@endif</td>
                    <td class="text-end text-nowrap">{{ money($b->paid) }}</td>
                    <td class="text-end text-nowrap {{ $b->due() > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($b->due()) }}</td>
                    <td class="text-end text-nowrap">@if($oldDue > 0)<span class="text-danger">{{ money($oldDue) }}</span><div class="cell-sub">{{ trans_choice(':count month|:count months', $old->months, ['count' => $old->months]) }}</div>@else<span class="text-muted">—</span>@endif</td>
                    <td>{!! badge($b->status, $b->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($payable > 0)
                            <button type="button" class="btn btn-sm btn-success" data-collect
                                    data-lease="{{ uid($b->lease) }}" data-month="{{ $b->month }}" data-payable="{{ $payable }}" data-this="{{ $b->due() }}"
                                    data-title="{{ optional($t)->name }} · {{ optional($b->unit)->name }}, {{ optional($b->building)->name }}"><i class="bi bi-cash-coin me-1"></i>{{ __('Collect') }}</button>
                        @endif
                        <button type="button" class="btn btn-sm btn-icon btn-light" data-edit-bill="{{ route('admin.bills.update', $b) }}"
                                data-charges="{{ json_encode((object) ($b->charges ?? [])) }}" data-amount="{{ $b->amount }}" data-due-date="{{ optional($b->due_date)->toDateString() }}"
                                data-note="{{ $b->note }}" data-paid="{{ $b->paid }}" data-title="{{ $b->code }} · {{ optional($b->unit)->name }} · {{ $b->monthLabel() }}" title="{{ __('Edit bill') }}"><i class="bi bi-pencil"></i></button>
                        <a href="{{ route('admin.bills.print', $b) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print bill') }}"><i class="bi bi-printer"></i></a>
                        @if($wa)<a href="{{ $wa }}" target="_blank" class="btn btn-sm btn-icon btn-light text-success" title="{{ __('Send reminder on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>@endif
                        @if($b->paid <= 0)@include('partials.delete', ['action' => route('admin.bills.destroy', $b), 'confirm' => __('Delete this bill?')])@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-receipt', 'title' => __('No bills for :month', ['month' => $monthLabel]), 'text' => $missing ? __('Use the button above to create this month\'s bills from the running agreements.') : __('There are no running agreements in this month.')])</td></tr>
            @endforelse
            </tbody>
            @if($bills->count())
                <tfoot><tr class="fw-bold"><td colspan="2">{{ __('Total') }} ({{ $bills->count() }})</td><td class="text-end text-nowrap">{{ money($totals['amount']) }}</td><td class="text-end text-nowrap">{{ money($totals['paid']) }}</td><td class="text-end text-nowrap text-danger">{{ money($totals['due']) }}</td><td class="text-end text-nowrap">{{ money($totals['older']) }}</td><td colspan="2"></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>

{{-- collect rent --}}
<div class="modal fade" id="collectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.collection.collect') }}" class="modal-content">
            @csrf
            <input type="hidden" name="lease_id"><input type="hidden" name="upto_month">
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-cash-coin text-success me-2"></i>{{ __('Collect rent') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12 fw-600" data-collect-title></div>
                <div class="col-12 small text-muted" data-collect-hint></div>
                @include('partials.field', ['name' => 'amount', 'label' => __('Amount received'), 'type' => 'money', 'required' => true, 'col' => 'col-md-6', 'id' => 'cm_amount', 'help' => __('Pays the oldest month first.')])
                @include('partials.field', ['name' => 'paid_at', 'label' => __('Paid on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-md-6', 'id' => 'cm_date'])
                @include('partials.field', ['name' => 'method', 'label' => __('Method'), 'type' => 'select', 'options' => opts('payment_methods'), 'value' => 'cash', 'empty' => false, 'col' => 'col-md-6', 'id' => 'cm_method'])
                @include('partials.field', ['name' => 'reference', 'label' => __('Reference / Trx ID'), 'col' => 'col-md-6', 'id' => 'cm_ref'])
                @include('partials.field', ['name' => 'note', 'label' => __('Note'), 'col' => 'col-12', 'id' => 'cm_note'])
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button type="submit" class="btn btn-success" data-loading="..."><i class="bi bi-check-lg me-1"></i>{{ __('Collect & make receipt') }}</button></div>
        </form>
    </div>
</div>

{{-- edit one month's bill (e.g. this month's electricity) --}}
<div class="modal fade" id="billModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="POST" class="modal-content" id="billForm">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-receipt text-gold me-2"></i>{{ __('Edit bill') }} · <span data-bill-title></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                @include('partials.charges', ['charges' => [], 'total' => null, 'totalName' => 'amount', 'totalLabel' => __('Bill total'), 'idPrefix' => 'bc'])
                <div class="row g-3 mt-1">
                    @include('partials.field', ['name' => 'due_date', 'label' => __('Pay by'), 'type' => 'date', 'col' => 'col-md-4', 'id' => 'bc_due'])
                    @include('partials.field', ['name' => 'note', 'label' => __('Note on the bill'), 'col' => 'col-md-8', 'id' => 'bc_note', 'placeholder' => __('e.g. electricity meter 1520 → 1710')])
                </div>
                <div class="small text-muted mt-2" data-bill-paid></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save bill') }}</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const L = @json(['payable' => __('Total payable now: :amount (this month :this, earlier months :older).'), 'paid' => __('Already collected: :amount. The total cannot be less than that.')]);
    const fmt = n => '{{ config('crm.currency') }} ' + (+n).toLocaleString('en-IN');
    const cm = document.getElementById('collectModal');
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-collect]');
        if (b) {
            const f = cm.querySelector('form');
            f.lease_id.value = b.dataset.lease; f.upto_month.value = b.dataset.month;
            f.amount.value = +b.dataset.payable; f.amount.max = +b.dataset.payable;
            cm.querySelector('[data-collect-title]').textContent = b.dataset.title;
            cm.querySelector('[data-collect-hint]').textContent = L.payable.replace(':amount', fmt(b.dataset.payable)).replace(':this', fmt(b.dataset.this)).replace(':older', fmt(b.dataset.payable - b.dataset.this));
            bootstrap.Modal.getOrCreateInstance(cm).show();
            setTimeout(() => f.amount.select(), 400);
        }
        const eb = e.target.closest('[data-edit-bill]');
        if (eb) {
            const m = document.getElementById('billModal'), f = document.getElementById('billForm');
            f.action = eb.dataset.editBill;
            m.querySelector('[data-bill-title]').textContent = eb.dataset.title;
            spmCharges(m.querySelector('[data-charge-box]')).fill(JSON.parse(eb.dataset.charges || '{}'), eb.dataset.amount);
            f.querySelector('[name=due_date]').value = eb.dataset.dueDate || '';
            const dp = document.getElementById('bc_due_dp');
            if (dp && window.jQuery) eb.dataset.dueDate ? $(dp).datepicker('update', new Date(eb.dataset.dueDate + 'T00:00:00')) : $(dp).datepicker('clearDates');
            f.note.value = eb.dataset.note || '';
            m.querySelector('[data-bill-paid]').textContent = +eb.dataset.paid > 0 ? L.paid.replace(':amount', fmt(eb.dataset.paid)) : '';
            bootstrap.Modal.getOrCreateInstance(m).show();
        }
    });
    @if($errors->any() && old('lease_id'))
        // a failed collection: open the form again with the message
        document.querySelector(`[data-collect][data-lease="{{ old('lease_id') }}"]`)?.click();
    @endif
})();
</script>
@endpush
