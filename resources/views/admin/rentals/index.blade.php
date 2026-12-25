@extends('layouts.admin')
@section('title', __('Rental Management'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Rental Management') }}</h1>
        <div class="crumbs">{{ __('Owner & tenant, rent, deposit, rent collection and agreement expiry') }}</div>
    </div>
    <a href="{{ route('admin.rentals.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Rental') }}</a>
</div>

@include('admin.rentals._tabs')

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('expiring'))<input type="hidden" name="expiring" value="1">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search rental ID, tenant, property...') }}"></div>
        <div class="col-6 col-lg-3"><select name="status" class="form-select"><option value="">{{ __('All statuses') }}</option>@foreach(opts('rental_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('code', __('Rental')) !!}</th><th>{{ __('Property / Owner') }}</th><th>{{ __('Tenant') }}</th><th>{!! sort_link('monthly_rent', __('Rent')) !!}</th><th>{{ __('Deposit') }}</th><th>{!! sort_link('end_date', __('Agreement')) !!}</th><th>{{ __('This month') }}</th><th>{!! sort_link('status', __('Status')) !!}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($rentals as $r)
                @php $paidNow = $r->paidForMonth($month); @endphp
                <tr>
                    <td class="td-main"><a href="{{ route('admin.rentals.show', $r) }}" class="code-pill">{{ $r->code }}</a></td>
                    <td data-label="{{ __('Property') }}">@if($r->property)@if(can_open($r->property))<a href="{{ route('admin.properties.show', $r->property) }}" class="fw-600">{{ $r->property->title }}</a>@else<span class="fw-600">{{ $r->property->title }}</span>@endif<div class="cell-sub">{{ $r->property->code }} · {{ __('Owner') }}: {{ $r->property->owner_name }} {{ $r->property->owner_mobile }}</div>@endif</td>
                    <td data-label="{{ __('Tenant') }}">@if($r->tenant)@if(can_open($r->tenant))<a href="{{ route('admin.clients.show', $r->tenant) }}">{{ $r->tenant->name }}</a>@else<span>{{ $r->tenant->name }}</span>@endif<div class="cell-sub">{{ $r->tenant->mobile }}</div>@endif</td>
                    <td data-label="{{ __('Rent') }}" class="fw-600 text-nowrap">{{ money($r->monthly_rent) }}<div class="cell-sub">{{ __('Due day') }}: {{ $r->rent_due_day }}</div></td>
                    <td data-label="{{ __('Deposit') }}" class="text-nowrap">{{ money($r->security_deposit) }}</td>
                    <td data-label="{{ __('Agreement') }}" class="text-nowrap small">{{ dt($r->start_date) }} → {{ $r->end_date ? dt($r->end_date) : __('Open') }}
                        @if($r->isExpired())<div><span class="badge badge-soft-danger">{{ __('Expired') }}</span></div>@elseif($r->isExpiringSoon())<div><span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span></div>@endif</td>
                    <td data-label="{{ __('This month') }}">
                        @if($r->status !== 'active')<span class="text-muted">-</span>
                        @elseif($paidNow >= $r->monthly_rent)<span class="badge badge-soft-success">{{ __('Paid') }}</span>
                        @elseif($paidNow > 0)<span class="badge badge-soft-warning">{{ __('Partial') }} {{ money($paidNow) }}</span>
                        @else<span class="badge badge-soft-danger">{{ __('Unpaid') }}</span>@endif
                    </td>
                    <td data-label="{{ __('Status') }}">{!! badge($r->status === 'active' ? 'occupied' : 'ended', $r->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.rentals.show', $r) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View / collect rent') }}" data-bs-toggle="tooltip"><i class="bi bi-cash-coin"></i></a>
                        <a href="{{ route('admin.rentals.edit', $r) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.rentals.destroy', $r)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">@include('partials.empty', ['icon' => 'bi-key', 'action' => route('admin.rentals.create')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $rentals])
</div>
@endsection
