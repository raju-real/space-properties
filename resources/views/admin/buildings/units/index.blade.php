@extends('layouts.admin')
@section('title', __('Units'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Units') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Buildings') }}</a> / {{ __('All units, vacant and occupied') }}</div>
    </div>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.units.index', uid_except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}">{{ __('All') }}<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(opts('unit_statuses') as $k => $l)
        <a href="{{ route('admin.units.index', ['status' => $k] + uid_except(['status', 'page'])) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}<span class="count">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search unit, floor, building, tenant...') }}"></div>
        <div class="col-6 col-lg-3"><select name="building_id" class="form-select"><option value="">{{ __('All buildings') }}</option>@foreach($buildings as $id => $n)<option value="{{ $id }}" @selected(uid_input('building_id') === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><select name="unit_type" class="form-select"><option value="">{{ __('All types') }}</option>@foreach(opts('unit_types') as $k => $l)<option value="{{ $k }}" @selected(request('unit_type') === $k)>{{ $l }}</option>@endforeach</select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{!! sort_link('name', __('Unit')) !!}</th><th>{{ __('Building') }}</th><th>{{ __('Type') }}</th><th>{!! sort_link('total_rent', __('Monthly rent')) !!}</th><th>{!! sort_link('status', __('Status')) !!}</th><th>{{ __('Tenant') }}</th><th>{{ __('Due') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($units as $u)
                @php $lease = $u->activeLease; $due = (float) ($dues[$u->id] ?? 0); @endphp
                <tr class="{{ $u->is_active ? '' : 'row-inactive' }}">
                    <td class="td-main"><span class="unit-name">{{ $u->name }}</span><div class="cell-sub">@if($u->floor){{ __('Floor') }} {{ $u->floor }}@endif @if($u->size) · {{ $u->size }}@endif</div></td>
                    <td><a href="{{ route('admin.buildings.show', $u->building) }}">{{ optional($u->building)->name }}</a></td>
                    <td>{{ $u->typeLabel() }}</td>
                    <td class="fw-600 text-nowrap">{{ money($lease->total_rent ?? $u->total_rent) }}</td>
                    <td>{!! badge($u->status, $u->statusLabel()) !!}</td>
                    <td>@if($lease && $lease->tenant)<a href="{{ route('admin.tenants.show', $lease->tenant) }}">{{ $lease->tenant->name }}</a><div class="cell-sub">{{ $lease->tenant->mobile }}</div>@else<span class="text-muted">—</span>@endif</td>
                    <td class="text-nowrap">@if($due > 0)<span class="fw-600 text-danger">{{ money($due) }}</span>@else<span class="text-muted">—</span>@endif</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($lease)<a href="{{ route('admin.leases.show', $lease) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Agreement & rent') }}"><i class="bi bi-file-earmark-text"></i></a>
                        @elseif($u->status === 'vacant' && $u->is_active)<a href="{{ route('admin.leases.create', ['unit_id' => $u->unique_id]) }}" class="btn btn-sm btn-success"><i class="bi bi-key me-1"></i>{{ __('Rent out') }}</a>@endif
                        <a href="{{ route('admin.units.edit', $u) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-door-open'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $units])
</div>
@endsection
