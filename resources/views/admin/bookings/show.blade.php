@extends('layouts.admin')
@section('title', $booking->code)

@section('content')
@php $paid = $booking->paidTotal(); $due = $booking->dueAmount(); $pct = $booking->agreed_price > 0 ? min(100, round($paid / $booking->agreed_price * 100)) : 0; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Booking') }} <span class="code-pill fs-6 align-middle">{{ $booking->code }}</span>
            {!! badge($booking->status, $booking->statusLabel()) !!} {!! badge($booking->sale_status === 'sold' ? 'sold' : $booking->sale_status, $booking->saleStatusLabel()) !!}</h1>
        <div class="crumbs"><a href="{{ route('admin.bookings.index') }}">{{ __('Bookings') }}</a> / {{ $booking->code }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.bookings.edit', $booking) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.bookings.destroy', $booking), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-tag"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($booking->agreed_price) }}</span><span class="label">{{ __('Agreed Price') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-bookmark-check"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($booking->booking_amount) }}</span><span class="label">{{ __('Booking Amount') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($paid) }}</span><span class="label">{{ __('Total Paid') }} ({{ $pct }}%)</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-hourglass-split"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($due) }}</span><span class="label">{{ __('Due') }}</span></span></div></div>
</div>
<div class="progress mb-3" style="height:8px"><div class="progress-bar bg-success" style="width:{{ $pct }}%"></div></div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="detail-list" style="grid-template-columns:1fr 1fr">
                    <div><dt>{{ __('Client') }}</dt><dd>@if(can_open($booking->client))<a href="{{ route('admin.clients.show', $booking->client) }}">{{ optional($booking->client)->name }}</a>@else<span>{{ optional($booking->client)->name }}</span>@endif <div class="small text-muted">{{ optional($booking->client)->mobile }}</div></dd></div>
                    <div><dt>{{ __('Property') }}</dt><dd>@if(can_open($booking->property))<a href="{{ route('admin.properties.show', $booking->property) }}">{{ optional($booking->property)->code }}</a>@else<span>{{ optional($booking->property)->code }}</span>@endif <div class="small text-muted">{{ optional($booking->property)->title }}</div></dd></div>
                    <div><dt>{{ __('Booking Date') }}</dt><dd>{{ dt($booking->booking_date) }}</dd></div>
                    <div><dt>{{ __('Sales Executive') }}</dt><dd>{{ optional($booking->assignee)->name ?? '-' }}</dd></div>
                    <div><dt>{{ __('Agreement No.') }}</dt><dd>{{ $booking->agreement_no ?: '-' }}</dd></div>
                    <div><dt>{{ __('Agreement Date') }}</dt><dd>{{ dt($booking->agreement_date) }}</dd></div>
                    <div><dt>{{ __('Final Sale Status') }}</dt><dd>{{ $booking->saleStatusLabel() }}</dd></div>
                    <div><dt>{{ __('Sale Date') }}</dt><dd>{{ dt($booking->sold_at) }}</dd></div>
                </dl>
                @if($booking->agreement_notes)<hr><div class="small fw-600 text-muted text-uppercase">{{ __('Sale Agreement Information') }}</div><div class="small rich-text">{!! rich_text($booking->agreement_notes) !!}</div>@endif
                @if($booking->notes)<div class="small mt-2 text-muted">{{ $booking->notes }}</div>@endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-plus-circle"></i>{{ __('Receive payment') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.payments.store') }}" class="row g-2">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->unique_id }}">
                    <div class="col-6"><label class="form-label small">{{ __('Amount') }}</label><input type="number" step="any" min="1" name="amount" class="form-control" placeholder="0" value="{{ $due > 0 ? num($due) : '' }}" required></div>
                    <div class="col-6"><label class="form-label small">{{ __('Date') }}</label><input placeholder="{{ __('Payment date') }}" type="date" name="paid_at" class="form-control" value="{{ today()->toDateString() }}" required></div>
                    <div class="col-6"><label class="form-label small">{{ __('Method') }}</label><select name="method" class="form-select">@foreach(opts('payment_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6"><label class="form-label small">{{ __('Purpose') }}</label><select name="purpose" class="form-select">@foreach(opts('payment_purposes') as $k => $l)<option value="{{ $k }}" @selected($k === 'installment')>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12"><input name="reference" class="form-control" placeholder="{{ __('Reference (cheque no / transaction ID)') }}"></div>
                    <div class="col-12"><input name="note" class="form-control" placeholder="{{ __('Note') }}"></div>
                    <div class="col-12"><button class="btn btn-success w-100" data-loading="..."><i class="bi bi-check2-circle me-1"></i>{{ __('Save payment & create receipt') }}</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-receipt"></i>{{ __('Payment History') }}</span></div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Receipt') }}</th><th>{{ __('Date') }}</th><th>{{ __('Purpose') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($booking->payments as $p)
                    <tr>
                        <td class="td-main"><span class="code-pill">{{ $p->code }}</span>@if($p->reference)<div class="cell-sub">{{ $p->reference }}</div>@endif</td>
                        <td data-label="{{ __('Date') }}">{{ dt($p->paid_at) }}</td>
                        <td data-label="{{ __('Purpose') }}">{{ $p->purposeLabel() }}</td>
                        <td data-label="{{ __('Method') }}">{{ $p->methodLabel() }}</td>
                        <td data-label="{{ __('Amount') }}" class="text-end fw-600">{{ money($p->amount) }}</td>
                        <td class="td-actions text-end text-nowrap">
                            <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" class="btn btn-sm btn-light" title="{{ __('Print receipt') }}"><i class="bi bi-printer"></i></a>
                            @include('partials.delete', ['action' => route('admin.payments.destroy', $p)])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4 small">{{ __('No payments yet.') }}</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr class="fw-bold"><td colspan="4" class="text-end">{{ __('Total Paid') }}</td><td class="text-end">{{ money($paid) }}</td><td></td></tr></tfoot>
            </table></div>
        </div>

        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-percent"></i>{{ __('Commission') }}</span>
                @if(auth()->user()->canAccess('accounts'))<a href="{{ route('admin.commissions.index', ['property_id' => uid($booking->property)]) }}" class="small">{{ __('Manage') }} →</a>@endif</div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Type') }}</th><th>{{ __('Party') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid / Received') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse($booking->commissions as $c)
                    <tr>
                        <td class="td-main">{{ $c->partyLabel() }}</td>
                        <td data-label="{{ __('Party') }}">{{ $c->partyName() }}</td>
                        <td data-label="{{ __('Amount') }}">{{ money($c->amount) }}</td>
                        <td data-label="{{ __('Paid') }}">{{ money($c->paid_amount) }}</td>
                        <td data-label="{{ __('Status') }}">{!! badge($c->status, $c->statusLabel()) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4 small">{{ __('No commission entries.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if(auth()->user()->canAccess('accounts'))
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('admin.commissions.store') }}" class="row g-2 align-items-end">
                        @csrf
                        <input type="hidden" name="booking_id" value="{{ $booking->unique_id }}">
                        <input type="hidden" name="property_id" value="{{ uid_of(\App\Models\Property::class, $booking->property_id) }}">
                        <input type="hidden" name="date" value="{{ today()->toDateString() }}">
                        <div class="col-md-3"><label class="form-label small">{{ __('Type') }}</label><select name="party" class="form-select form-select-sm" onchange="this.form.querySelector('.staff-pick').classList.toggle('d-none', this.value!=='staff');this.form.querySelector('.name-pick').classList.toggle('d-none', this.value==='staff')">@foreach(opts('commission_parties') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="col-md-3 name-pick"><label class="form-label small">{{ __('Party name') }}</label><input name="party_name" class="form-control form-control-sm" placeholder="{{ __('Enter :label', ['label' => __('Party name')]) }}"></div>
                        <div class="col-md-3 staff-pick d-none"><label class="form-label small">{{ __('Staff') }}</label><select name="user_id" class="form-select form-select-sm"><option value="">{{ __('Select :label', ['label' => __('Staff')]) }}</option>@foreach($staff as $s)<option value="{{ $s->unique_id }}">{{ $s->name }}</option>@endforeach</select></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Amount') }}</label><input type="number" step="any" name="amount" class="form-control form-control-sm" placeholder="0" required></div>
                        <div class="col-md-2"><label class="form-label small">{{ __('Paid') }}</label><input type="number" step="any" name="paid_amount" class="form-control form-control-sm" value="0" placeholder="0"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">{{ __('Add') }}</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
