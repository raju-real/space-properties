@extends('layouts.admin')
@section('title', __('Commissions'))

@section('content')
@php $e = $editing; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Commissions') }}</h1>
        <div class="crumbs">{{ __('Property-wise buyer, seller and staff commission') }}</div>
    </div>
    <div class="d-flex gap-2">
        <div class="card px-3 py-1 small"><span class="text-muted">{{ __('Total') }}</span><strong>{{ money($totals['amount']) }}</strong></div>
        <div class="card px-3 py-1 small"><span class="text-muted">{{ __('Paid / Received') }}</span><strong class="text-success">{{ money($totals['paid']) }}</strong></div>
        <div class="card px-3 py-1 small"><span class="text-muted">{{ __('Due') }}</span><strong class="text-danger">{{ money($totals['amount'] - $totals['paid']) }}</strong></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><span class="title"><i class="bi bi-{{ $e ? 'pencil' : 'plus-circle' }}"></i>{{ $e ? __('Edit commission') : __('Add commission') }}</span>
        @if($e)<a href="{{ route('admin.commissions.index') }}" class="small">{{ __('Cancel edit') }}</a>@endif</div>
    <div class="card-body">
        <form method="POST" action="{{ $e ? route('admin.commissions.update', $e) : route('admin.commissions.store') }}" class="row g-2 align-items-end">
            @csrf @if($e) @method('PUT') @endif
            @include('partials.field', ['name' => 'party', 'label' => __('Commission Type'), 'type' => 'select', 'options' => opts('commission_parties'), 'value' => $e->party ?? 'seller', 'col' => 'col-md-2', 'empty' => false, 'required' => true, 'id' => 'partySel'])
            @include('partials.property-select', ['selected' => $e?->property, 'col' => 'col-md-3', 'required' => false, 'all' => 1])
            @include('partials.field', ['name' => 'party_name', 'label' => __('Buyer / Seller name'), 'value' => $e->party_name ?? null, 'col' => 'col-md-2'])
            @include('partials.field', ['name' => 'user_id', 'label' => __('Staff (for staff commission)'), 'type' => 'select', 'options' => $staff->pluck('name', 'id')->all(), 'value' => $e->user_id ?? null, 'col' => 'col-md-2'])
            @include('partials.field', ['name' => 'amount', 'label' => __('Amount'), 'type' => 'number', 'value' => $e->amount ?? null, 'col' => 'col-md-1', 'required' => true])
            @include('partials.field', ['name' => 'paid_amount', 'label' => __('Paid'), 'type' => 'number', 'value' => $e->paid_amount ?? 0, 'col' => 'col-md-1'])
            @include('partials.field', ['name' => 'date', 'label' => __('Date'), 'type' => 'date', 'value' => $e->date ?? today(), 'col' => 'col-md-1', 'required' => true])
            @include('partials.field', ['name' => 'note', 'label' => __('Note'), 'value' => $e->note ?? null, 'col' => 'col-md-10'])
            <input type="hidden" name="booking_id" value="{{ uid_of(\App\Models\Booking::class, $e->booking_id ?? null) }}">
            <div class="col-md-2"><button class="btn btn-primary w-100">{{ $e ? __('Update') : __('Add') }}</button></div>
        </form>
    </div>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search party, property, note...') }}"></div>
        <div class="col-6 col-md-3 col-lg"><select name="party" class="form-select"><option value="">{{ __('All types') }}</option>@foreach(opts('commission_parties') as $k => $l)<option value="{{ $k }}" @selected(request('party') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><select name="status" class="form-select"><option value="">{{ __('All statuses') }}</option>@foreach(opts('commission_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><select name="user_id" class="form-select"><option value="">{{ __('All staff') }}</option>@foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('user_id') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('date', __('Date')) !!}</th><th>{!! sort_link('party', __('Type')) !!}</th><th>{{ __('Party') }}</th><th>{{ __('Property') }}</th><th>{{ __('Booking') }}</th><th>{!! sort_link('amount', __('Amount')) !!}</th><th>{!! sort_link('paid_amount', __('Paid')) !!}</th><th>{{ __('Due') }}</th><th>{!! sort_link('status', __('Status')) !!}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($commissions as $c)
                <tr>
                    <td class="td-main">{{ dt($c->date) }}@if($c->note)<div class="cell-sub">{{ $c->note }}</div>@endif</td>
                    <td data-label="{{ __('Type') }}">{!! badge($c->party === 'staff' ? 'site_visit' : ($c->party === 'buyer' ? 'confirmed' : 'in_progress'), $c->partyLabel()) !!}</td>
                    <td data-label="{{ __('Party') }}">{{ $c->partyName() }}</td>
                    <td data-label="{{ __('Property') }}">@if($c->property)@if(auth()->user()->canAccess('properties'))@if(can_open($c->property))<a href="{{ route('admin.properties.show', $c->property) }}">{{ $c->property->code }}</a>@else<span>{{ $c->property->code }}</span>@endif @else{{ $c->property->code }}@endif @endif</td>
                    <td data-label="{{ __('Booking') }}">@if($c->booking)@if(can_open($c->booking))<a href="{{ route('admin.bookings.show', $c->booking) }}">{{ $c->booking->code }}</a>@else<span>{{ $c->booking->code }}</span>@endif @endif</td>
                    <td data-label="{{ __('Amount') }}" class="fw-600 text-nowrap">{{ money($c->amount) }}</td>
                    <td data-label="{{ __('Paid') }}" class="text-success text-nowrap">{{ money($c->paid_amount) }}</td>
                    <td data-label="{{ __('Due') }}" class="text-nowrap {{ $c->dueAmount() > 0 ? 'text-danger' : 'text-muted' }}">{{ money($c->dueAmount()) }}</td>
                    <td data-label="{{ __('Status') }}">{!! badge($c->status, $c->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.commissions.index', ['edit' => $c->unique_id]) }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.commissions.destroy', $c)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="10">@include('partials.empty', ['icon' => 'bi-percent'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $commissions])
</div>
@endsection
