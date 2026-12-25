@extends('layouts.admin')
@section('title', __('Bookings & Sales'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Bookings & Sales') }}</h1>
        <div class="crumbs">{{ __('Property bookings, agreements, payments and final sale status') }}</div>
    </div>
    <a href="{{ route('admin.bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Booking') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search booking, agreement, client, property...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="status" class="form-select"><option value="">{{ __('Booking status') }}</option>
                @foreach(opts('booking_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="sale_status" class="form-select"><option value="">{{ __('Sale status') }}</option>
                @foreach(opts('sale_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('sale_status') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        @if(auth()->user()->seesAllRecords())
        <div class="col-6 col-md-3 col-lg">
            <select name="assigned_to" class="form-select"><option value="">{{ __('All staff') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('assigned_to') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        @endif
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{!! sort_link('code', __('Booking')) !!}</th><th>{{ __('Client') }}</th><th>{{ __('Property') }}</th>
                <th>{!! sort_link('agreed_price', __('Agreed Price')) !!}</th><th>{{ __('Paid') }}</th><th>{{ __('Due') }}</th>
                <th>{!! sort_link('status', __('Booking')) !!}</th><th>{!! sort_link('sale_status', __('Sale')) !!}</th><th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($bookings as $b)
                <tr>
                    <td class="td-main"><a href="{{ route('admin.bookings.show', $b) }}" class="code-pill">{{ $b->code }}</a><div class="cell-sub">{{ dt($b->booking_date) }} @if($b->agreement_no)· {{ $b->agreement_no }}@endif</div></td>
                    <td data-label="{{ __('Client') }}">@if($b->client && auth()->user()->canAccess('clients') && $b->client->isVisibleTo(auth()->user()))@if(can_open($b->client))<a href="{{ route('admin.clients.show', $b->client) }}" class="fw-600">{{ $b->client->name }}</a>@else<span class="fw-600">{{ $b->client->name }}</span>@endif @else<span class="fw-600">{{ optional($b->client)->name }}</span>@endif<div class="cell-sub">{{ optional($b->client)->mobile }}</div></td>
                    <td data-label="{{ __('Property') }}">{{ optional($b->property)->code }}<div class="cell-sub">{{ \Illuminate\Support\Str::limit(optional($b->property)->title, 28) }}</div></td>
                    <td data-label="{{ __('Agreed Price') }}" class="fw-600 text-nowrap">{{ money($b->agreed_price) }}</td>
                    <td data-label="{{ __('Paid') }}" class="text-success text-nowrap">{{ money($b->paidTotal()) }}</td>
                    <td data-label="{{ __('Due') }}" class="text-nowrap {{ $b->dueAmount() > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($b->dueAmount()) }}</td>
                    <td data-label="{{ __('Booking') }}">{!! badge($b->status, $b->statusLabel()) !!}</td>
                    <td data-label="{{ __('Sale') }}">{!! badge($b->sale_status === 'sold' ? 'sold' : ($b->sale_status === 'cancelled' ? 'cancelled' : 'in_progress'), $b->saleStatusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.bookings.show', $b) }}" title="{{ __('View') }}" aria-label="{{ __('View') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.bookings.edit', $b) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.bookings.destroy', $b)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">@include('partials.empty', ['icon' => 'bi-journal-check', 'action' => route('admin.bookings.create'), 'actionLabel' => __('New Booking')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $bookings])
</div>
@endsection
