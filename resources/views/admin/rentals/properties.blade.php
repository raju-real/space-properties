@extends('layouts.admin')
@section('title', __('Rental Properties'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Rental Properties') }}</h1>
        <div class="crumbs">{{ __('Vacant / occupied status of rental properties') }}</div>
    </div>
    <a href="{{ route('admin.rentals.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Rental') }}</a>
</div>

@include('admin.rentals._tabs')

<form class="filter-bar" method="GET">
    <input type="hidden" name="tab" value="properties">
    @if(request('occupancy'))<input type="hidden" name="occupancy" value="{{ request('occupancy') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search property ID, title, location, owner...') }}"></div>
        @include('partials.filter-actions', ['reset' => route('admin.rentals.index', ['tab' => 'properties'])])
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Property') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Asking Rent') }}</th><th>{{ __('Occupancy') }}</th><th>{{ __('Current Tenant') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($properties as $p)
                @php $ar = $p->activeRental; @endphp
                <tr>
                    <td class="td-main"><div class="d-flex gap-2 align-items-center">@include('partials.property-thumb', ['p' => $p, 'class' => 'thumb'])<div>@if(can_open($p))<a href="{{ route('admin.properties.show', $p) }}" class="fw-600">{{ $p->title }}</a>@else<span class="fw-600">{{ $p->title }}</span>@endif <div class="cell-sub">{{ $p->code }} · {{ $p->location }}</div></div></div></td>
                    <td data-label="{{ __('Owner') }}">{{ $p->owner_name }}<div class="cell-sub">{{ $p->owner_mobile }}</div></td>
                    <td data-label="{{ __('Asking Rent') }}" class="text-nowrap">{{ money($p->price) }}</td>
                    <td data-label="{{ __('Occupancy') }}">@if($ar)<span class="badge badge-soft-danger">{{ __('Occupied') }}</span>@else<span class="badge badge-soft-success">{{ __('Vacant') }}</span>@endif</td>
                    <td data-label="{{ __('Current Tenant') }}">@if($ar && $ar->tenant)<a href="{{ route('admin.rentals.show', $ar) }}">{{ $ar->tenant->name }}</a><div class="cell-sub">{{ money($ar->monthly_rent) }} / {{ __('month') }}@if($ar->end_date) · {{ __('until') }} {{ dt($ar->end_date) }}@endif</div>@else<span class="text-muted">-</span>@endif</td>
                    <td class="td-actions text-end text-nowrap">
                        @if(! $ar)<a href="{{ route('admin.rentals.create', ['property_id' => $p->unique_id]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-person-plus me-1"></i>{{ __('Rent out') }}</a>@endif
                        <a href="{{ route('admin.maintenance.index', ['property_id' => $p->unique_id]) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Maintenance') }}" data-bs-toggle="tooltip"><i class="bi bi-tools"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">@include('partials.empty', ['icon' => 'bi-buildings'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $properties])
</div>
@endsection
