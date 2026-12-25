@extends('layouts.admin')
@section('title', $building->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $building->name }} <span class="code-pill fs-6 align-middle">{{ $building->code }}</span> @unless($building->is_active)<span class="badge badge-soft-secondary">{{ __('Inactive') }}</span>@endunless</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Buildings') }}</a> / {{ $building->name }} @if($building->location)· <i class="bi bi-geo-alt"></i> {{ $building->location }}@endif</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.units.create', ['building_id' => $building->unique_id]) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Add Units') }}</a>
        <a href="{{ route('admin.collection.index', ['building_id' => $building->unique_id]) }}" class="btn btn-light"><i class="bi bi-cash-coin me-1"></i>{{ __('Monthly Collection') }}</a>
        <a href="{{ route('admin.buildings.edit', $building) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.buildings.destroy', $building), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-door-open"></i></span><span><span class="value d-block">{{ $stats['occupied'] }} / {{ $stats['units'] }}</span><span class="label">{{ __('Occupied units') }} · {{ $stats['vacant'] }} {{ __('vacant') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-cash"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($stats['rent']) }}</span><span class="label">{{ __('Rent / month (running agreements)') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($summary['paid']) }} <small class="text-muted fw-normal">/ {{ money($summary['billed']) }}</small></span><span class="label">{{ __('Collected this month') }} ({{ $summary['rate'] }}%)</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-exclamation-diamond"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($summary['due'] + $summary['older_due']) }}</span><span class="label">{{ __('Total due') }} · {{ __('earlier months') }} {{ money($summary['older_due']) }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="status-tabs mb-2">
            <a href="{{ route('admin.buildings.show', $building) }}" class="{{ request('status') ? '' : 'active' }}">{{ __('All units') }}<span class="count">{{ $stats['units'] }}</span></a>
            @foreach(opts('unit_statuses') as $k => $l)
                <a href="{{ route('admin.buildings.show', [$building, 'status' => $k]) }}" class="{{ request('status') === $k ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
        <div class="card table-card">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Unit') }}</th><th>{{ __('Type') }}</th><th>{{ __('Monthly rent') }}</th><th>{{ __('Status') }}</th><th>{{ __('Tenant') }}</th><th>{{ __('Due') }}</th><th class="text-end"></th></tr></thead>
                    <tbody>
                    @forelse($units as $u)
                        @php $lease = $u->activeLease; $due = (float) ($dues[$u->id] ?? 0); @endphp
                        <tr class="{{ $u->is_active ? '' : 'row-inactive' }}">
                            <td class="td-main"><span class="unit-name">{{ $u->name }}</span><div class="cell-sub">@if($u->floor){{ __('Floor') }} {{ $u->floor }}@endif @if($u->size) · {{ $u->size }}@endif @if($u->bedrooms) · {{ $u->bedrooms }} {{ __('Beds') }}@endif</div></td>
                            <td>{{ $u->typeLabel() }}</td>
                            <td class="text-nowrap"><span class="fw-600">{{ money($lease->total_rent ?? $u->total_rent) }}</span>
                                @php $lines = ($lease ?? $u)->chargeLines(); @endphp
                                @if(count($lines))<div class="cell-sub" title="{{ collect($lines)->map(fn ($l) => $l['label'] . ': ' . money($l['amount']))->implode(' · ') }}" data-bs-toggle="tooltip">{{ count($lines) }} {{ __('charges') }} <i class="bi bi-info-circle"></i></div>@endif</td>
                            <td>{!! badge($u->status, $u->statusLabel()) !!}</td>
                            <td>@if($lease && $lease->tenant)<a href="{{ route('admin.tenants.show', $lease->tenant) }}" class="fw-600">{{ $lease->tenant->name }}</a><div class="cell-sub"><a href="tel:{{ $lease->tenant->mobile }}">{{ $lease->tenant->mobile }}</a> · <a href="{{ route('admin.leases.show', $lease) }}">{{ $lease->code }}</a></div>@else<span class="text-muted">—</span>@endif</td>
                            <td class="text-nowrap">@if($due > 0)<span class="fw-600 text-danger">{{ money($due) }}</span>@else<span class="text-muted">—</span>@endif</td>
                            <td class="td-actions text-end text-nowrap">
                                @if($lease)
                                    <a href="{{ route('admin.leases.show', $lease) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Agreement & rent') }}" data-bs-toggle="tooltip"><i class="bi bi-file-earmark-text"></i></a>
                                @elseif($u->status === 'vacant' && $u->is_active)
                                    <a href="{{ route('admin.leases.create', ['unit_id' => $u->unique_id]) }}" class="btn btn-sm btn-success" title="{{ __('New agreement for this unit') }}" data-bs-toggle="tooltip"><i class="bi bi-key me-1"></i>{{ __('Rent out') }}</a>
                                @endif
                                <a href="{{ route('admin.units.edit', $u) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                                @unless($lease)@include('partials.delete', ['action' => route('admin.units.destroy', $u)])@endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-door-open', 'title' => __('No units yet'), 'text' => __('Add the flats, shops or offices of this building with their rent and charges.'), 'action' => route('admin.units.create', ['building_id' => $building->unique_id])])</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-info-circle"></i>{{ __('Building details') }}</span></div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>{{ __('Address') }}</dt><dd>{{ $building->address ?: '-' }}</dd>
                    <dt>{{ __('Floors') }}</dt><dd>{{ $building->floors ?: '-' }}</dd>
                    <dt>{{ __('Owner') }}</dt><dd>{{ $building->owner_name ?: '-' }} @if($building->owner_mobile)<div><a href="tel:{{ $building->owner_mobile }}">{{ $building->owner_mobile }}</a></div>@endif</dd>
                    <dt>{{ __('Caretaker') }}</dt><dd>{{ $building->caretaker_name ?: '-' }} @if($building->caretaker_mobile)<div><a href="tel:{{ $building->caretaker_mobile }}">{{ $building->caretaker_mobile }}</a></div>@endif</dd>
                    <dt>{{ __('Rent due day') }}</dt><dd>{{ $building->rent_due_day }}</dd>
                    @if($building->property)<dt>{{ __('CRM property') }}</dt><dd>@if(auth()->user()->canAccess('properties'))@if(can_open($building->property))<a href="{{ route('admin.properties.show', $building->property) }}">{{ $building->property->code }} · {{ $building->property->title }}</a>@else<span>{{ $building->property->code }} · {{ $building->property->title }}</span>@endif @else{{ $building->property->code }}@endif</dd>@endif
                </dl>
                @if($building->notes)<div class="small text-muted mt-2" style="white-space:pre-line">{{ $building->notes }}</div>@endif
            </div>
        </div>
        @include('partials.documents', ['documents' => $building->documents, 'owner' => $building, 'ownerType' => 'building', 'title' => __('Building documents')])
    </div>
</div>
@endsection
