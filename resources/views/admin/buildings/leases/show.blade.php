@extends('layouts.admin')
@section('title', $lease->code)

@section('content')
@php $t = $lease->tenant; $u = $lease->unit; $due = $unpaid->sum(fn ($b) => $b->due()); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Rent Agreement') }} <span class="code-pill fs-6 align-middle">{{ $lease->code }}</span> {!! badge($lease->status, $lease->statusLabel()) !!}
            @if($lease->isExpired())<span class="badge badge-soft-danger">{{ __('Agreement expired') }}</span>@elseif($lease->isExpiringSoon())<span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span>@endif</h1>
        <div class="crumbs"><a href="{{ route('admin.leases.index') }}">{{ __('Rent Agreements') }}</a> / {{ $lease->code }} · {{ optional($t)->name }} · {{ optional($u)->name }}, {{ optional($lease->building)->name }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.leases.print', $lease) }}" target="_blank" class="btn btn-light"><i class="bi bi-printer me-1"></i>{{ __('Print agreement') }}</a>
        <a href="{{ route('admin.leases.edit', $lease) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @if($lease->status === 'active')<button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#endLease"><i class="bi bi-box-arrow-right me-1"></i>{{ __('End agreement') }}</button>@endif
        @include('partials.delete', ['action' => route('admin.leases.destroy', $lease), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-cash"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->total_rent) }}</span><span class="label">{{ __('Rent / month') }} · {{ __('due day') }} {{ $lease->rent_due_day }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-safe"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->security_deposit) }}</span><span class="label">{{ __('Security deposit') }}@if($lease->advance_amount > 0) · {{ __('advance') }} {{ money($lease->advance_amount) }}@endif</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($lease->collections->sum('amount')) }}</span><span class="label">{{ __('Total paid') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-exclamation-diamond"></i></span><span><span class="value d-block {{ $due > 0 ? 'text-danger' : '' }}" style="font-size:1.1rem">{{ money($due) }}</span><span class="label">{{ __('Due') }} · {{ trans_choice(':count month|:count months', $unpaid->count(), ['count' => $unpaid->count()]) }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-person-vcard"></i>{{ __('Tenant & unit') }}</span></div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>{{ __('Tenant') }}</dt><dd>@if($t)<a href="{{ route('admin.tenants.show', $t) }}" class="fw-600">{{ $t->name }}</a> <span class="cell-sub">{{ $t->code }}</span>@endif</dd>
                    <dt>{{ __('Mobile') }}</dt><dd>@if($t)<a href="tel:{{ $t->mobile }}">{{ $t->mobile }}</a> @if($t->whatsappLink())<a href="{{ $t->whatsappLink() }}" target="_blank" class="text-success ms-1"><i class="bi bi-whatsapp"></i></a>@endif @endif</dd>
                    <dt>{{ __('NID') }}</dt><dd>{{ optional($t)->nid ?: '-' }}</dd>
                    <dt>{{ __('Unit') }}</dt><dd>{{ optional($u)->name }} @if($u && $u->floor)· {{ __('Floor') }} {{ $u->floor }}@endif · <a href="{{ route('admin.buildings.show', $lease->building) }}">{{ optional($lease->building)->name }}</a></dd>
                    <dt>{{ __('Period') }}</dt><dd>{{ dt($lease->start_date) }} → {{ $lease->end_date ? dt($lease->end_date) : __('Open') }}</dd>
                    <dt>{{ __('Notice period') }}</dt><dd>{{ trans_choice(':count month|:count months', $lease->notice_months, ['count' => $lease->notice_months]) }}</dd>
                    @if($lease->status === 'ended')<dt>{{ __('Ended on') }}</dt><dd>{{ dt($lease->ended_on) }} @if($lease->end_note)<div class="cell-sub">{{ $lease->end_note }}</div>@endif</dd>@endif
                </dl>
                @if($lease->notes)<div class="small text-muted mt-2" style="white-space:pre-line">{{ $lease->notes }}</div>@endif
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-list-ul"></i>{{ __('Monthly rent & charges') }}</span></div>
            <ul class="list-group list-group-flush">
                @foreach($lease->chargeLines() as $line)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ $line['label'] }}</span><span>{{ money($line['amount']) }}</span></li>
                @endforeach
                @if(abs($lease->chargesSum() - $lease->total_rent) > 0.009 && $lease->chargesSum() > 0)
                    <li class="list-group-item d-flex justify-content-between small text-muted"><span>{{ __('Adjustment') }}</span><span>{{ money($lease->total_rent - $lease->chargesSum()) }}</span></li>
                @endif
                <li class="list-group-item d-flex justify-content-between fw-bold"><span>{{ __('Total') }}</span><span>{{ money($lease->total_rent) }}</span></li>
            </ul>
        </div>
        @include('partials.documents', ['documents' => $lease->documents, 'owner' => $lease, 'ownerType' => 'lease', 'title' => __('Agreement documents')])
    </div>

    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-cash-coin"></i>{{ __('Collect rent') }}</span>
                <a href="{{ route('admin.collection.index', ['building_id' => uid($lease->building)]) }}" class="small">{{ __('Monthly Collection') }} →</a></div>
            <div class="card-body">
                @if(session('money_receipt'))<div class="alert alert-success py-2 small d-flex justify-content-between align-items-center"><span><i class="bi bi-check-circle me-1"></i>{{ __('Money receipt') }} {{ session('money_receipt') }}</span><a href="{{ route('admin.collection.receipt', session('money_receipt')) }}" target="_blank" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i>{{ __('Print') }}</a></div>@endif
                @if($unpaid->isEmpty())
                    <div class="text-muted small"><i class="bi bi-check2-circle text-success me-1"></i>{{ __('Nothing is due. Bills are created each month in Monthly Collection.') }}</div>
                @else
                    <div class="small mb-2">{{ __('Unpaid') }}: @foreach($unpaid as $b)<span class="badge badge-soft-{{ $b->status === 'partial' ? 'warning' : 'danger' }} me-1">{{ $b->monthLabel() }} {{ money($b->due()) }}</span>@endforeach</div>
                    <form method="POST" action="{{ route('admin.collection.collect') }}" class="row g-2 align-items-end">
                        @csrf
                        <input type="hidden" name="lease_id" value="{{ $lease->unique_id }}">
                        @include('partials.field', ['name' => 'amount', 'label' => __('Amount'), 'type' => 'money', 'value' => $due, 'required' => true, 'col' => 'col-md-4', 'help' => __('Pays the oldest month first.')])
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
            <div class="card-header"><span class="title"><i class="bi bi-receipt"></i>{{ __('Monthly bills') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Month') }}</th><th class="text-end">{{ __('Bill') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($lease->bills as $b)
                    <tr>
                        <td class="td-main fw-600 text-nowrap">{{ $b->monthLabel() }}<div class="cell-sub">{{ $b->code }}</div></td>
                        <td class="text-end text-nowrap">{{ money($b->amount) }}</td>
                        <td class="text-end text-nowrap">{{ money($b->paid) }}</td>
                        <td class="text-end text-nowrap {{ $b->due() > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($b->due()) }}</td>
                        <td>{!! badge($b->status, $b->statusLabel()) !!}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.bills.print', $b) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print bill') }}"><i class="bi bi-printer"></i></a>
                            <a href="{{ route('admin.collection.index', ['month' => $b->month, 'building_id' => uid($lease->building), 'q' => optional($u)->name]) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit in Monthly Collection') }}"><i class="bi bi-pencil"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted small py-4">{{ __('No bills yet.') }} <a href="{{ route('admin.collection.index', ['building_id' => uid($lease->building)]) }}">{{ __('Monthly Collection') }}</a></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-cash-stack"></i>{{ __('Money receipts') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('For months') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($receipts as $no => $rows)
                    @php $r = $rows->first(); @endphp
                    <tr>
                        <td class="td-main"><span class="code-pill">{{ $no }}</span></td>
                        <td class="text-nowrap">{{ dt($r->paid_at) }}<div class="cell-sub">{{ optional($r->collector)->name }}</div></td>
                        <td class="small">{{ $rows->map(fn ($x) => optional($x->bill)->month ? \App\Models\UnitBill::labelForMonth($x->bill->month) : '')->filter()->implode(', ') }}</td>
                        <td>{{ $r->methodLabel() }}@if($r->reference)<div class="cell-sub">{{ $r->reference }}</div>@endif</td>
                        <td class="text-end fw-600 text-nowrap">{{ money($rows->sum('amount')) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.collection.receipt', $no) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print receipt') }}"><i class="bi bi-printer"></i></a>
                            @include('partials.delete', ['action' => route('admin.collection.receipt.destroy', $no), 'confirm' => __('Delete this money receipt? The months it paid become due again.')])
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

@if($lease->status === 'active')
<div class="modal fade" id="endLease" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.leases.end', $lease) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title">{{ __('End agreement') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                @include('partials.field', ['name' => 'ended_on', 'label' => __('Tenant left on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-12'])
                @include('partials.field', ['name' => 'end_note', 'label' => __('Note'), 'col' => 'col-12', 'placeholder' => __('e.g. deposit returned after deducting the electricity bill')])
                <div class="col-12 small text-muted">{{ __('The unit becomes vacant. Unpaid bills stay in the Due Report until they are collected.') }} @if($due > 0)<span class="text-danger fw-600">{{ __('Due now') }}: {{ money($due) }}</span>@endif</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-danger">{{ __('End agreement') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection
