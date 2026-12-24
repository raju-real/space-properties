@extends('layouts.admin')
@section('title', __('Buildings'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Buildings') }}</h1>
        <div class="crumbs">{{ __('Building Management') }} · {{ __('Units, tenants, rent agreements and monthly collection') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.collection.index') }}" class="btn btn-light"><i class="bi bi-cash-coin me-1"></i>{{ __('Monthly Collection') }}</a>
        <a href="{{ route('admin.buildings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Add Building') }}</a>
    </div>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search building ID, name, location, owner...') }}"></div>
        <div class="col-6 col-lg-3"><select name="active" class="form-select"><option value="">{{ __('Active & inactive') }}</option><option value="1" @selected(request('active') === '1')>{{ __('Active') }}</option><option value="0" @selected(request('active') === '0')>{{ __('Inactive') }}</option></select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="row g-3">
    @forelse($buildings as $b)
        @php $occ = $b->units_count ? round($b->occupied_count / $b->units_count * 100) : 0; $due = max(0, (float) $b->month_billed - (float) $b->month_paid); @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 building-card {{ $b->is_active ? '' : 'row-inactive' }}">
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-2 mb-2">
                        <div class="min-w-0">
                            <a href="{{ route('admin.buildings.show', $b) }}" class="h6 fw-bold mb-0 d-block text-truncate">{{ $b->name }}</a>
                            <div class="cell-sub text-truncate"><span class="code-pill">{{ $b->code }}</span> @if($b->location)<i class="bi bi-geo-alt ms-1"></i> {{ $b->location }}@endif</div>
                        </div>
                        <span class="building-icon"><i class="bi bi-building"></i></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1"><span>{{ __('Occupancy') }}</span><span class="fw-600">{{ $b->occupied_count }} / {{ $b->units_count }} ({{ $occ }}%)</span></div>
                    <div class="progress mb-3" style="height:7px"><div class="progress-bar bg-success" style="width: {{ $occ }}%"></div></div>
                    <div class="row g-2 text-center small">
                        <div class="col-4"><div class="mini-stat"><div class="fw-bold text-success">{{ $b->vacant_count }}</div>{{ __('Vacant') }}</div></div>
                        <div class="col-4"><div class="mini-stat"><div class="fw-bold">{{ money($b->monthly_rent ?? 0) }}</div>{{ __('Rent / month') }}</div></div>
                        <div class="col-4"><div class="mini-stat"><div class="fw-bold {{ $due > 0 ? 'text-danger' : 'text-success' }}">{{ money($due) }}</div>{{ __('Due this month') }}</div></div>
                    </div>
                    @if($b->owner_name || $b->property)
                        <div class="cell-sub mt-2 text-truncate">@if($b->owner_name)<i class="bi bi-person me-1"></i>{{ $b->owner_name }}@endif @if($b->property)<i class="bi bi-link-45deg ms-1"></i>{{ $b->property->code }}@endif</div>
                    @endif
                </div>
                <div class="card-footer bg-white d-flex gap-2">
                    <a href="{{ route('admin.buildings.show', $b) }}" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-grid-3x3-gap me-1"></i>{{ __('Units') }}</a>
                    <a href="{{ route('admin.collection.index', ['building_id' => $b->unique_id]) }}" class="btn btn-sm btn-light flex-fill"><i class="bi bi-cash-coin me-1"></i>{{ __('Collection') }}</a>
                    <a href="{{ route('admin.buildings.edit', $b) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card"><div class="card-body">@include('partials.empty', ['icon' => 'bi-building', 'title' => __('No buildings yet'), 'text' => __('Add a building, then its units (flats, shops...) with their rent and charges.'), 'action' => route('admin.buildings.create')])</div></div></div>
    @endforelse
</div>
<div class="mt-3">@include('partials.pagination', ['paginator' => $buildings])</div>
@endsection
