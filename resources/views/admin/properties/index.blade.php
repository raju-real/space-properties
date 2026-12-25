@extends('layouts.admin')
@section('title', __('Properties'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Properties') }}</h1>
        <div class="crumbs">{{ __('Land, flats, houses & commercial properties') }}</div>
    </div>
    <div class="d-flex gap-2">
        <div class="btn-group">
            <a href="{{ uid_url_with(['view' => 'table']) }}" class="btn btn-light {{ $view === 'table' ? 'active' : '' }}" title="{{ __('Table view') }}"><i class="bi bi-list-ul"></i></a>
            <a href="{{ uid_url_with(['view' => 'grid']) }}" class="btn btn-light {{ $view === 'grid' ? 'active' : '' }}" title="{{ __('Website view') }}"><i class="bi bi-grid-3x2-gap"></i></a>
        </div>
        <a href="{{ route('admin.properties.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Add Property') }}</a>
    </div>
</div>

<div class="status-tabs">
    @php $q = uid_except(['status', 'active', 'page']); @endphp
    <a href="{{ route('admin.properties.index', $q) }}" class="{{ ! request('status') && ! request()->filled('active') ? 'active' : '' }}">{{ __('All') }}<span class="count">{{ $counts['all'] }}</span></a>
    @foreach(config('crm.property_statuses') as $key => $label)
        <a href="{{ route('admin.properties.index', $q + ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ __($label) }}<span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
    <a href="{{ route('admin.properties.index', $q + ['active' => '0']) }}" class="{{ request('active') === '0' ? 'active' : '' }}"><i class="bi bi-eye-slash me-1"></i>{{ __('Inactive') }}<span class="count">{{ $counts['inactive'] }}</span></a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <input type="hidden" name="view" value="{{ $view }}">
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search ID, title, location, owner...') }}">
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="type" class="form-select"><option value="">{{ __('All types') }}</option>
                @foreach(opts('property_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="purpose" class="form-select"><option value="">{{ __('Sale / Rent') }}</option>
                @foreach(opts('property_purposes') as $k => $l)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="active" class="form-select"><option value="">{{ __('Active & inactive') }}</option>
                <option value="1" @selected(request('active') === '1')>{{ __('Active only') }}</option>
                <option value="0" @selected(request('active') === '0')>{{ __('Inactive only') }}</option></select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="assigned_to" class="form-select"><option value="">{{ __('All staff') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('assigned_to') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg"><input type="number" name="price_min" value="{{ request('price_min') }}" class="form-control" placeholder="{{ __('Min price') }}"></div>
        <div class="col-6 col-md-3 col-lg"><input type="number" name="price_max" value="{{ request('price_max') }}" class="form-control" placeholder="{{ __('Max price') }}"></div>
        @include('partials.filter-actions', ['reset' => route('admin.properties.index', ['view' => $view])])
    </div>
</form>

@if($view === 'grid')
    <div class="row g-3">
        @forelse($properties as $p)
            <div class="col-sm-6 col-lg-4 col-xxl-3">
                <div class="property-card {{ $p->is_active ? '' : 'row-inactive' }}">
                    <a href="{{ route('admin.properties.show', $p) }}" class="img d-block">
                        @include('partials.property-thumb', ['p' => $p, 'class' => ''])
                        <span class="tags">{!! badge($p->status, $p->statusLabel()) !!} <span class="badge badge-gold">{{ $p->purposeLabel() }}</span></span>
                        <span class="price-tag">{{ $p->price ? money($p->price) : __('Price on call') }}</span>
                    </a>
                    <div class="body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <a href="{{ route('admin.properties.show', $p) }}" class="title">{{ $p->title }}</a>
                            <span class="code-pill">{{ $p->code }}</span>
                        </div>
                        <div class="loc"><i class="bi bi-geo-alt"></i> {{ $p->location }}</div>
                        <div class="meta">
                            <span><i class="bi bi-house"></i> {{ $p->typeLabel() }}</span>
                            <span><i class="bi bi-arrows-angle-expand"></i> {{ $p->sizeLabel() }}</span>
                            @if($p->bedrooms)<span><i class="bi bi-door-closed"></i> {{ $p->bedrooms }} {{ __('Bed') }}</span>@endif
                            <span><i class="bi bi-telephone-inbound"></i> {{ $p->inquiries_count }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" data-toggle-active="{{ route('admin.properties.toggle', $p) }}" @checked($p->is_active) id="ga{{ $p->unique_id }}">
                                <label class="form-check-label small" for="ga{{ $p->unique_id }}">{{ $p->is_active ? __('Active') : __('Inactive') }}</label>
                            </div>
                            <a href="{{ route('admin.properties.edit', $p) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="card">@include('partials.empty', ['icon' => 'bi-buildings', 'action' => route('admin.properties.create'), 'actionLabel' => __('Add Property')])</div></div>
        @endforelse
    </div>
    <div class="card mt-3">@include('partials.pagination', ['paginator' => $properties])</div>
@else
    <div class="card table-card">
        <div class="table-responsive">
            <table class="table table-mobile align-middle">
                <thead>
                <tr>
                    <th>{!! sort_link('code', __('Property')) !!}</th>
                    <th>{!! sort_link('type', __('Type')) !!}</th>
                    <th>{!! sort_link('location', __('Location')) !!}</th>
                    <th>{!! sort_link('size', __('Size')) !!}</th>
                    <th>{!! sort_link('price', __('Price')) !!}</th>
                    <th>{{ __('Owner') }}</th>
                    <th>{!! sort_link('inquiries_count', __('Inquiries')) !!}</th>
                    <th style="min-width:140px">{!! sort_link('status', __('Status')) !!}</th>
                    <th>{{ __('Active') }}</th>
                    <th class="text-end">{{ __('Actions') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse($properties as $p)
                    <tr class="{{ $p->is_active ? '' : 'row-inactive' }}">
                        <td class="td-main">
                            <div class="d-flex align-items-center gap-2">
                                @include('partials.property-thumb', ['p' => $p, 'class' => 'thumb'])
                                <div class="min-w-0">
                                    <a href="{{ route('admin.properties.show', $p) }}" class="cell-title d-block text-truncate" style="max-width:240px">{{ $p->title }}</a>
                                    <span class="code-pill">{{ $p->code }}</span>
                                    <span class="cell-sub ms-1">{{ $p->purposeLabel() }}</span>
                                    @if($p->is_featured)<i class="bi bi-star-fill text-gold small" title="{{ __('Featured') }}"></i>@endif
                                </div>
                            </div>
                        </td>
                        <td data-label="{{ __('Type') }}">{{ $p->typeLabel() }}</td>
                        <td data-label="{{ __('Location') }}">{{ $p->location }}</td>
                        <td data-label="{{ __('Size') }}" class="text-nowrap">{{ $p->sizeLabel() }}</td>
                        <td data-label="{{ __('Price') }}" class="text-nowrap fw-600">{{ $p->price ? money($p->price) : '-' }}</td>
                        <td data-label="{{ __('Owner') }}"><div>{{ $p->owner_name }}</div><div class="cell-sub">{{ $p->owner_mobile }}</div></td>
                        <td data-label="{{ __('Inquiries') }}"><a href="{{ route('admin.inquiries.index', ['property_id' => $p->unique_id]) }}" class="badge badge-soft-primary">{{ $p->inquiries_count }}</a></td>
                        <td data-label="{{ __('Status') }}">
                            <select class="form-select form-select-sm" data-quick-status="{{ route('admin.properties.status', $p) }}">
                                @foreach(opts('property_statuses') as $k => $l)<option value="{{ $k }}" @selected($p->status === $k)>{{ $l }}</option>@endforeach
                            </select>
                        </td>
                        <td data-label="{{ __('Active') }}">
                            <div class="form-check form-switch form-switch-lg m-0">
                                <input class="form-check-input" type="checkbox" role="switch" data-toggle-active="{{ route('admin.properties.toggle', $p) }}" @checked($p->is_active) title="{{ __('Active / Inactive') }}">
                            </div>
                        </td>
                        <td class="td-actions text-end text-nowrap">
                            <a href="{{ route('admin.properties.show', $p) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View') }}"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.properties.edit', $p) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                            @include('partials.delete', ['action' => route('admin.properties.destroy', $p)])
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10">@include('partials.empty', ['icon' => 'bi-buildings', 'action' => route('admin.properties.create'), 'actionLabel' => __('Add Property')])</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['paginator' => $properties])
    </div>
@endif
@endsection
