@extends('layouts.admin')
@section('title', __('Payments'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Payment History') }}</h1>
        <div class="crumbs">{{ __('All client payments with printable money receipts') }}</div>
    </div>
    <div class="card px-3 py-2"><span class="small text-muted">{{ __('Total (filtered)') }}</span><span class="fw-bold fs-5" style="color:var(--spm-navy)">{{ money($total) }}</span></div>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search receipt, booking, client, reference...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="method" class="form-select"><option value="">{{ __('All methods') }}</option>
                @foreach(opts('payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="purpose" class="form-select"><option value="">{{ __('All purposes') }}</option>
                @foreach(opts('payment_purposes') as $k => $l)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('code', __('Receipt')) !!}</th><th>{!! sort_link('paid_at', __('Date')) !!}</th><th>{{ __('Client') }}</th><th>{{ __('Booking / Property') }}</th><th>{{ __('Purpose') }}</th><th>{!! sort_link('method', __('Method')) !!}</th><th class="text-end">{!! sort_link('amount', __('Amount')) !!}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td class="td-main"><span class="code-pill">{{ $p->code }}</span>@if($p->reference)<div class="cell-sub">{{ $p->reference }}</div>@endif</td>
                    <td data-label="{{ __('Date') }}">{{ dt($p->paid_at) }}</td>
                    <td data-label="{{ __('Client') }}">{{ optional($p->client)->name }}</td>
                    <td data-label="{{ __('Booking') }}">@if($p->booking)@if(can_open($p->booking))<a href="{{ route('admin.bookings.show', $p->booking) }}">{{ $p->booking->code }}</a>@else<span>{{ $p->booking->code }}</span>@endif <div class="cell-sub">{{ optional($p->booking->property)->title }}</div>@endif</td>
                    <td data-label="{{ __('Purpose') }}">{{ $p->purposeLabel() }}</td>
                    <td data-label="{{ __('Method') }}">{{ $p->methodLabel() }}</td>
                    <td data-label="{{ __('Amount') }}" class="text-end fw-600 text-nowrap">{{ money($p->amount) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.payments.receipt', $p) }}" target="_blank" title="{{ __('Print receipt') }}" aria-label="{{ __('Print receipt') }}" class="btn btn-sm btn-light"><i class="bi bi-printer"></i></a>
                        @include('partials.delete', ['action' => route('admin.payments.destroy', $p)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-receipt'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $payments])
</div>
@endsection
