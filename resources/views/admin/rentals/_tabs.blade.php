<div class="status-tabs">
    <a href="{{ route('admin.rentals.index') }}" class="{{ $tab === 'rentals' && ! request('expiring') ? 'active' : '' }}"><i class="bi bi-key me-1"></i>{{ __('Rental Agreements') }}</a>
    <a href="{{ route('admin.rentals.index', ['expiring' => 1]) }}" class="{{ request('expiring') ? 'active' : '' }}"><i class="bi bi-alarm me-1"></i>{{ __('Expiring in 30 days') }}</a>
    <a href="{{ route('admin.rentals.index', ['tab' => 'properties']) }}" class="{{ $tab === 'properties' && ! request('occupancy') ? 'active' : '' }}"><i class="bi bi-buildings me-1"></i>{{ __('Rental Properties') }}</a>
    <a href="{{ route('admin.rentals.index', ['tab' => 'properties', 'occupancy' => 'vacant']) }}" class="{{ request('occupancy') === 'vacant' ? 'active' : '' }}">{{ __('Vacant') }}</a>
    <a href="{{ route('admin.rentals.index', ['tab' => 'properties', 'occupancy' => 'occupied']) }}" class="{{ request('occupancy') === 'occupied' ? 'active' : '' }}">{{ __('Occupied') }}</a>
    <a href="{{ route('admin.maintenance.index') }}"><i class="bi bi-tools me-1"></i>{{ __('Maintenance') }}</a>
</div>
