@extends('layouts.admin')
@section('title', __('Maintenance'))

@section('content')
@php $e = $editing; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Maintenance Records') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.rentals.index') }}">{{ __('Rentals') }}</a> / {{ __('Maintenance') }}</div>
    </div>
    <div class="card px-3 py-2"><span class="small text-muted">{{ __('Total cost (filtered)') }}</span><span class="fw-bold fs-5">{{ money($total) }}</span></div>
</div>

<div class="card mb-3">
    <div class="card-header"><span class="title"><i class="bi bi-{{ $e ? 'pencil' : 'plus-circle' }}"></i>{{ $e ? __('Edit maintenance record') : __('Add maintenance record') }}</span>
        @if($e)<a href="{{ route('admin.maintenance.index') }}" class="small">{{ __('Cancel edit') }}</a>@endif</div>
    <div class="card-body">
        <form method="POST" action="{{ $e ? route('admin.maintenance.update', $e) : route('admin.maintenance.store') }}" class="row g-2 align-items-end">
            @csrf @if($e) @method('PUT') @endif
            <input type="hidden" name="rental_id" value="{{ uid_of(\App\Models\Rental::class, $e->rental_id ?? null) }}">
            @include('partials.property-select', ['selected' => $e?->property ?? (uid_input('property_id') ? \App\Models\Property::withTrashed()->find(uid_input('property_id')) : null), 'col' => 'col-md-4', 'all' => 1])
            @include('partials.field', ['name' => 'title', 'label' => __('Work / issue'), 'value' => $e->title ?? null, 'required' => true, 'col' => 'col-md-4'])
            @include('partials.field', ['name' => 'date', 'label' => __('Date'), 'type' => 'date', 'value' => $e->date ?? today(), 'required' => true, 'col' => 'col-6 col-md-2'])
            @include('partials.field', ['name' => 'cost', 'label' => __('Cost'), 'type' => 'number', 'value' => $e->cost ?? null, 'col' => 'col-6 col-md-2'])
            @include('partials.field', ['name' => 'vendor', 'label' => __('Vendor / mistri'), 'value' => $e->vendor ?? null, 'col' => 'col-md-3'])
            @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => opts('maintenance_statuses'), 'value' => $e->status ?? 'pending', 'empty' => false, 'col' => 'col-md-2'])
            @include('partials.field', ['name' => 'description', 'label' => __('Description'), 'value' => $e->description ?? null, 'col' => 'col-md-5'])
            <div class="col-md-2"><button class="btn btn-primary w-100">{{ $e ? __('Update') : __('Add') }}</button></div>
        </form>
    </div>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-6"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search work, vendor, property...') }}"></div>
        <div class="col-6 col-lg-3"><select name="status" class="form-select"><option value="">{{ __('All statuses') }}</option>@foreach(opts('maintenance_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
        @if(uid_input('property_id'))<input type="hidden" name="property_id" value="{{ uid_input('property_id') }}">@endif
        @include('partials.filter-actions', ['reset' => route('admin.maintenance.index')])
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('date', __('Date')) !!}</th><th>{{ __('Work / issue') }}</th><th>{{ __('Property') }}</th><th>{{ __('Vendor') }}</th><th>{!! sort_link('status', __('Status')) !!}</th><th class="text-end">{!! sort_link('cost', __('Cost')) !!}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($records as $m)
                <tr>
                    <td class="td-main">{{ dt($m->date) }}</td>
                    <td data-label="{{ __('Work / issue') }}"><span class="fw-600">{{ $m->title }}</span>@if($m->description)<div class="cell-sub">{{ \Illuminate\Support\Str::limit($m->description, 80) }}</div>@endif</td>
                    <td data-label="{{ __('Property') }}">@if($m->property)@if(can_open($m->property))<a href="{{ route('admin.properties.show', $m->property) }}">{{ $m->property->code }}</a>@else<span>{{ $m->property->code }}</span>@endif <div class="cell-sub">{{ $m->property->title }}</div>@endif
                        @if($m->rental)<div class="cell-sub">@if(can_open($m->rental))<a href="{{ route('admin.rentals.show', $m->rental) }}">{{ $m->rental->code }}</a>@else<span>{{ $m->rental->code }}</span>@endif </div>@endif</td>
                    <td data-label="{{ __('Vendor') }}">{{ $m->vendor }}</td>
                    <td data-label="{{ __('Status') }}">{!! badge($m->status, $m->statusLabel()) !!}</td>
                    <td data-label="{{ __('Cost') }}" class="text-end fw-600 text-nowrap">{{ money($m->cost) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.maintenance.index', ['edit' => $m->unique_id]) }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.maintenance.destroy', $m)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-tools'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $records])
</div>
@endsection
