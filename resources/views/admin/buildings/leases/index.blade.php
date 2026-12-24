@extends('layouts.admin')
@section('title', __('Rent Agreements'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Rent Agreements') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Building Management') }}</a> / {{ __('Rent Agreements') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if(auth()->user()->seesAllRecords())<a href="{{ route('admin.leases.template') }}" class="btn btn-light"><i class="bi bi-file-earmark-richtext me-1"></i>{{ __('Agreement template') }}</a>@endif
        <a href="{{ route('admin.leases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Agreement') }}</a>
    </div>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.leases.index', uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') || request('expiring') ? '' : 'active' }}">{{ __('All') }}</a>
    <a href="{{ route('admin.leases.index', ['status' => 'active'] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') === 'active' ? 'active' : '' }}">{{ __('Active') }}</a>
    <a href="{{ route('admin.leases.index', ['expiring' => 1] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('expiring') ? 'active' : '' }}">{{ __('Expiring / expired') }}</a>
    <a href="{{ route('admin.leases.index', ['status' => 'ended'] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') === 'ended' ? 'active' : '' }}">{{ __('Ended') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @foreach(['status', 'expiring'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search agreement ID, tenant, unit, building...') }}"></div>
        <div class="col-6 col-lg-3"><select name="building_id" class="form-select"><option value="">{{ __('All buildings') }}</option>@foreach($buildings as $id => $n)<option value="{{ $id }}" @selected(uid_input('building_id') === $id)>{{ $n }}</option>@endforeach</select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{!! sort_link('code', __('Agreement')) !!}</th><th>{{ __('Tenant') }}</th><th>{{ __('Unit') }}</th><th>{!! sort_link('total_rent', __('Rent')) !!}</th><th>{!! sort_link('end_date', __('Period')) !!}</th><th>{!! sort_link('status', __('Status')) !!}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($leases as $l)
                <tr>
                    <td class="td-main"><a href="{{ route('admin.leases.show', $l) }}" class="code-pill">{{ $l->code }}</a></td>
                    <td>@if($l->tenant)<a href="{{ route('admin.tenants.show', $l->tenant) }}" class="fw-600">{{ $l->tenant->name }}</a><div class="cell-sub">{{ $l->tenant->mobile }}</div>@endif</td>
                    <td>{{ optional($l->unit)->name }}<div class="cell-sub">{{ optional($l->building)->name }}</div></td>
                    <td class="fw-600 text-nowrap">{{ money($l->total_rent) }}<div class="cell-sub">{{ __('Due day') }}: {{ $l->rent_due_day }}</div></td>
                    <td class="small text-nowrap">{{ dt($l->start_date) }} → {{ $l->status === 'ended' ? dt($l->ended_on) : ($l->end_date ? dt($l->end_date) : __('Open')) }}
                        @if($l->isExpired())<div><span class="badge badge-soft-danger">{{ __('Expired') }}</span></div>@elseif($l->isExpiringSoon())<div><span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span></div>@endif</td>
                    <td>{!! badge($l->status, $l->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.leases.print', $l) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print agreement') }}"><i class="bi bi-printer"></i></a>
                        <a href="{{ route('admin.leases.show', $l) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View / collect rent') }}"><i class="bi bi-cash-coin"></i></a>
                        <a href="{{ route('admin.leases.edit', $l) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-file-earmark-text', 'action' => route('admin.leases.create')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $leases])
</div>
@endsection
