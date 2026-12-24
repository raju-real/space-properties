{{-- Dashboard: Building Management this month --}}
@php $bs = $buildingStats; $occ = $bs['units'] ? round($bs['occupied'] / $bs['units'] * 100) : 0; @endphp
<div class="card mb-3">
    <div class="card-header">
        <span class="title"><i class="bi bi-building"></i>{{ __('Building rent') }} · {{ \App\Models\UnitBill::labelForMonth($bs['month']) }}</span>
        <a href="{{ route('admin.collection.index') }}" class="small">{{ __('Monthly Collection') }} →</a>
    </div>
    <div class="card-body">
        @if($bs['missing'] > 0)
            <div class="alert alert-warning py-2 small d-flex justify-content-between align-items-center gap-2 mb-3">
                <span><i class="bi bi-receipt me-1"></i>{{ trans_choice(':count running agreement has no bill for :month yet.|:count running agreements have no bill for :month yet.', $bs['missing'], ['count' => $bs['missing'], 'month' => \App\Models\UnitBill::labelForMonth($bs['month'])]) }}</span>
                <a href="{{ route('admin.collection.index') }}" class="btn btn-sm btn-warning">{{ __('Create bills') }}</a>
            </div>
        @endif
        <div class="row g-2 text-center small">
            <div class="col-6 col-md"><div class="mini-stat"><div class="fw-bold">{{ money($bs['billed']) }}</div>{{ __('Billed') }}</div></div>
            <div class="col-6 col-md"><div class="mini-stat"><div class="fw-bold text-success">{{ money($bs['paid']) }}</div>{{ __('Collected') }} ({{ $bs['rate'] }}%)</div></div>
            <div class="col-6 col-md"><a href="{{ route('admin.collection.index', ['status' => 'due']) }}" class="mini-stat w-100"><div class="fw-bold {{ $bs['due'] > 0 ? 'text-danger' : '' }}">{{ money($bs['due']) }}</div>{{ __('Due this month') }}</a></div>
            <div class="col-6 col-md"><a href="{{ route('admin.building-reports.dues') }}" class="mini-stat w-100"><div class="fw-bold {{ $bs['older_due'] > 0 ? 'text-danger' : '' }}">{{ money($bs['older_due']) }}</div>{{ __('Earlier dues') }}</a></div>
            <div class="col-6 col-md"><a href="{{ route('admin.units.index', ['status' => 'vacant']) }}" class="mini-stat w-100"><div class="fw-bold">{{ $bs['occupied'] }} / {{ $bs['units'] }} ({{ $occ }}%)</div>{{ __('Units rented') }} · {{ $bs['vacant'] }} {{ __('vacant') }}</a></div>
            @if($bs['expiring'])<div class="col-6 col-md"><a href="{{ route('admin.leases.index', ['expiring' => 1]) }}" class="mini-stat w-100"><div class="fw-bold text-danger">{{ $bs['expiring'] }}</div>{{ __('Agreements ending in 30 days') }}</a></div>@endif
        </div>
    </div>
</div>
