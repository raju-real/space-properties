@extends('layouts.admin')
@section('title', $lease->code)

@section('content')
@php $c = $lease->client; $p = $lease->property; $due = $unpaid->sum(fn ($b) => $b->due()); $next = $lease->nextPeriodStart(); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Land Lease') }} <span class="code-pill fs-6 align-middle">{{ $lease->code }}</span> {!! badge($lease->status, $lease->statusLabel()) !!}
            @if($lease->isExpired())<span class="badge badge-soft-danger">{{ __('Lease expired') }}</span>@elseif($lease->isExpiringSoon())<span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span>@endif</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Leases') }}</a> / {{ $lease->code }} · {{ optional($c)->name }} · {{ optional($p)->code }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.land-leases.print', $lease) }}" target="_blank" class="btn btn-light"><i class="bi bi-printer me-1"></i>{{ __('Print lease') }}</a>
        <a href="{{ route('admin.land-leases.edit', $lease) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @if($lease->status === 'active')<button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#endLease"><i class="bi bi-box-arrow-right me-1"></i>{{ __('End lease') }}</button>@endif
        @include('partials.delete', ['action' => route('admin.land-leases.destroy', $lease), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-cash"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->currentRent()) }}</span><span class="label">{{ __('Current rent') }} {{ $lease->perLabel() }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-safe"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->security_deposit) }}</span><span class="label">{{ __('Security deposit') }}@if($lease->advance_amount > 0) · {{ __('advance') }} {{ money($lease->advance_amount) }}@endif</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->collections->sum('amount')) }}</span><span class="label">{{ __('Total paid') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-exclamation-diamond"></i></span><span><span class="value d-block {{ $due > 0 ? 'text-danger' : '' }}" style="font-size:1.1rem">{{ money($due) }}</span><span class="label">{{ __('Due') }} · {{ trans_choice(':count period|:count periods', $unpaid->count(), ['count' => $unpaid->count()]) }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-map"></i>{{ __('Land & lessee') }}</span></div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>{{ __('Lessee') }}</dt><dd>@if($c)<a href="{{ route('admin.clients.show', $c) }}" class="fw-600">{{ $c->name }}</a> <span class="cell-sub">{{ $c->code }}</span>@endif</dd>
                    <dt>{{ __('Mobile') }}</dt><dd>@if($c)<a href="tel:{{ $c->mobile }}">{{ $c->mobile }}</a> @if($c->whatsappLink())<a href="{{ $c->whatsappLink() }}" target="_blank" class="text-success ms-1" title="{{ __('WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>@endif @endif</dd>
                    <dt>{{ __('Land') }}</dt><dd>@if($p)<a href="{{ route('admin.properties.show', $p) }}">{{ $p->code }}</a> · {{ $p->title }}<div class="cell-sub">{{ $p->location }}</div>@endif</dd>
                    <dt>{{ __('Portion leased') }}</dt><dd>{{ $lease->portion ?: __('Whole land') }}</dd>
                    <dt>{{ __('Land area') }}</dt><dd>{{ $lease->land_area ?: '-' }}</dd>
                    <dt>{{ __('Land use') }}</dt><dd>{{ $lease->landUseLabel() ?: '-' }}</dd>
                    <dt>{{ __('Period') }}</dt><dd>{{ dt($lease->start_date) }} → {{ $lease->end_date ? dt($lease->end_date) : __('Open') }}</dd>
                    <dt>{{ __('Billing cycle') }}</dt><dd>{{ $lease->cycleLabel() }}<div class="cell-sub">{{ money($lease->rent_amount) }} {{ $lease->perLabel() }}</div></dd>
                    <dt>{{ __('Rent increase') }}</dt><dd>{{ $lease->increment_percent > 0 && $lease->increment_years > 0 ? __(':pct% every :years year(s)', ['pct' => num($lease->increment_percent), 'years' => $lease->increment_years]) : __('None') }}</dd>
                    <dt>{{ __('Pay within') }}</dt><dd>{{ __('Within :count days of each period start', ['count' => $lease->due_days]) }}</dd>
                    <dt>{{ __('Next period') }}</dt><dd>{{ $next ? dt($next) : '-' }}</dd>
                    <dt>{{ __('Notice period') }}</dt><dd>{{ trans_choice(':count month|:count months', $lease->notice_months, ['count' => $lease->notice_months]) }}</dd>
                    <dt>{{ __('Responsible Staff') }}</dt><dd>{{ optional($lease->assignee)->name ?: '-' }}</dd>
                    @if($lease->status === 'ended')<dt>{{ __('Ended on') }}</dt><dd>{{ dt($lease->ended_on) }} @if($lease->end_note)<div class="cell-sub">{{ $lease->end_note }}</div>@endif</dd>@endif
                </dl>
                @if($lease->notes)<div class="small text-muted mt-2" style="white-space:pre-line">{{ $lease->notes }}</div>@endif
            </div>
        </div>
        @include('partials.documents', ['documents' => $lease->documents, 'owner' => $lease, 'ownerType' => 'land_lease', 'title' => __('Lease documents')])
    </div>

    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-cash-coin"></i>{{ __('Collect rent') }}</span>
                <a href="{{ route('admin.land-rent.index', ['property_id' => uid($p)]) }}" class="small">{{ __('Land Rent Collection') }} →</a></div>
            <div class="card-body">
                @if(session('land_receipt'))<div class="alert alert-success py-2 small d-flex justify-content-between align-items-center"><span><i class="bi bi-check-circle me-1"></i>{{ __('Money receipt') }} {{ session('land_receipt') }}</span><a href="{{ route('admin.land-receipts.show', session('land_receipt')) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i>{{ __('Print') }}</a></div>@endif
                @if($missing > 0)
                    <div class="alert alert-warning py-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span><i class="bi bi-receipt me-1"></i>{{ trans_choice(':count period has started without a bill.|:count periods have started without a bill.', $missing, ['count' => $missing]) }}</span>
                        <form method="POST" action="{{ route('admin.land-rent.generate') }}" class="m-0">@csrf<input type="hidden" name="property_id" value="{{ uid($p) }}">
                            <button class="btn btn-sm btn-warning fw-600" data-loading="..."><i class="bi bi-lightning-charge me-1"></i>{{ __('Create bills') }}</button></form>
                    </div>
                @endif
                @if($unpaid->isEmpty())
                    <div class="text-muted small"><i class="bi bi-check2-circle text-success me-1"></i>{{ __('Nothing is due. Bills are created for each period in Land Rent Collection.') }}</div>
                @else
                    <div class="small mb-2">{{ __('Unpaid') }}: @foreach($unpaid as $b)<span class="badge badge-soft-{{ $b->status === 'partial' ? 'warning' : 'danger' }} me-1">{{ $b->periodLabel() }} {{ money($b->due()) }}</span>@endforeach</div>
                    <form method="POST" action="{{ route('admin.land-rent.collect') }}" class="row g-2 align-items-end">
                        @csrf
                        <input type="hidden" name="land_lease_id" value="{{ $lease->unique_id }}">
                        @include('partials.field', ['name' => 'amount', 'label' => __('Amount'), 'type' => 'money', 'value' => $due, 'required' => true, 'col' => 'col-md-4', 'help' => __('Pays the oldest period first.')])
                        @include('partials.field', ['name' => 'paid_at', 'label' => __('Paid on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-6 col-md-4'])
                        @include('partials.field', ['name' => 'method', 'label' => __('Method'), 'type' => 'select', 'options' => opts('payment_methods'), 'value' => 'cash', 'empty' => false, 'col' => 'col-6 col-md-4'])
                        @include('partials.field', ['name' => 'reference', 'label' => __('Reference / Trx ID'), 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'note', 'label' => __('Note'), 'col' => 'col-md-5'])
                        <div class="col-md-3"><button class="btn btn-success w-100" data-loading="..."><i class="bi bi-check-lg me-1"></i>{{ __('Collect') }}</button></div>
                    </form>
                @endif
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-receipt"></i>{{ __('Rent bills') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Period') }}</th><th>{{ __('Pay by') }}</th><th class="text-end">{{ __('Bill') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($lease->bills as $b)
                    <tr>
                        <td class="td-main fw-600 text-nowrap">{{ $b->periodLabel() }}<div class="cell-sub">{{ $b->code }}</div></td>
                        <td class="text-nowrap small {{ $b->isOverdue() ? 'text-danger' : '' }}">{{ dt($b->due_date) }}</td>
                        <td class="text-end text-nowrap">{{ money($b->amount) }}</td>
                        <td class="text-end text-nowrap">{{ money($b->paid) }}</td>
                        <td class="text-end text-nowrap {{ $b->due() > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($b->due()) }}</td>
                        <td>{!! badge($b->status, $b->statusLabel()) !!}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.land-bills.print', $b) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print bill') }}"><i class="bi bi-printer"></i></a>
                            <button type="button" class="btn btn-sm btn-icon btn-light" data-edit-bill="{{ route('admin.land-bills.update', $b) }}" data-amount="{{ $b->amount }}" data-due-date="{{ optional($b->due_date)->toDateString() }}"
                                    data-note="{{ $b->note }}" data-paid="{{ $b->paid }}" data-title="{{ $b->code }} · {{ $b->periodLabel() }}" title="{{ __('Edit bill') }}"><i class="bi bi-pencil"></i></button>
                            @if($b->paid <= 0)@include('partials.delete', ['action' => route('admin.land-bills.destroy', $b), 'confirm' => __('Delete this bill?')])@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted small py-4">{{ __('No bills yet.') }} <a href="{{ route('admin.land-rent.index') }}">{{ __('Land Rent Collection') }}</a></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-cash-stack"></i>{{ __('Money receipts') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('For period') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($receipts as $no => $rows)
                    @php $r = $rows->first(); @endphp
                    <tr>
                        <td class="td-main"><span class="code-pill">{{ $no }}</span></td>
                        <td class="text-nowrap">{{ dt($r->paid_at) }}<div class="cell-sub">{{ optional($r->collector)->name }}</div></td>
                        <td class="small">{{ $rows->map(fn ($x) => $x->bill ? $x->bill->periodLabel() : '')->filter()->implode(', ') }}</td>
                        <td>{{ $r->methodLabel() }}@if($r->reference)<div class="cell-sub">{{ $r->reference }}</div>@endif</td>
                        <td class="text-end fw-600 text-nowrap">{{ money($rows->sum('amount')) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.land-receipts.show', $no) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print receipt') }}"><i class="bi bi-printer"></i></a>
                            @if(auth()->user()->canDelete())@include('partials.delete', ['action' => route('admin.land-receipts.destroy', $no), 'confirm' => __('Delete this money receipt? The periods it paid become due again.')])@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted small py-4">{{ __('No payments yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

@include('admin.lands._bill-modal')

@if($lease->status === 'active')
<div class="modal fade" id="endLease" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.land-leases.end', $lease) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title">{{ __('End lease') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                @include('partials.field', ['name' => 'ended_on', 'label' => __('Land handed back on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-12'])
                @include('partials.field', ['name' => 'end_note', 'label' => __('Note'), 'col' => 'col-12', 'placeholder' => __('e.g. deposit returned after deducting the unpaid rent')])
                <div class="col-12 small text-muted">{{ __('The land becomes available again. Unpaid bills stay in the Land Due Report until they are collected.') }} @if($due > 0)<span class="text-danger fw-600">{{ __('Due now') }}: {{ money($due) }}</span>@endif</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-danger">{{ __('End lease') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection
