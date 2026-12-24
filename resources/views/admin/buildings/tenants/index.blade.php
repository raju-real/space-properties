@extends('layouts.admin')
@section('title', __('Tenants'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Tenants') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.buildings.index') }}">{{ __('Building Management') }}</a> / {{ __('Tenants') }}</div>
    </div>
    <a href="{{ route('admin.tenants.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>{{ __('Add Tenant') }}</a>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.tenants.index', uid_except(['status', 'page'])) }}" class="{{ request('status') ? '' : 'active' }}">{{ __('All') }}</a>
    <a href="{{ route('admin.tenants.index', ['status' => 'current'] + uid_except(['status', 'page'])) }}" class="{{ request('status') === 'current' ? 'active' : '' }}">{{ __('Current tenants') }}</a>
    <a href="{{ route('admin.tenants.index', ['status' => 'former'] + uid_except(['status', 'page'])) }}" class="{{ request('status') === 'former' ? 'active' : '' }}">{{ __('Former / not renting') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-8"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search tenant ID, name, mobile, NID...') }}"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{!! sort_link('name', __('Tenant')) !!}</th><th>{{ __('Mobile') }}</th><th>{{ __('NID') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Emergency contact') }}</th><th>{{ __('Due') }}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($tenants as $t)
                @php $due = (float) ($dues[$t->id] ?? 0); @endphp
                <tr class="{{ $t->is_active ? '' : 'row-inactive' }}">
                    <td class="td-main"><a href="{{ route('admin.tenants.show', $t) }}" class="fw-600">{{ $t->name }}</a><div class="cell-sub">{{ $t->code }} @if($t->occupation)· {{ $t->occupation }}@endif</div></td>
                    <td class="text-nowrap"><a href="tel:{{ $t->mobile }}">{{ $t->mobile }}</a> @if($t->whatsappLink())<a href="{{ $t->whatsappLink() }}" target="_blank" class="text-success ms-1"><i class="bi bi-whatsapp"></i></a>@endif</td>
                    <td>{{ $t->nid ?: '—' }}</td>
                    <td>@forelse($t->activeLeases as $l)<div><a href="{{ route('admin.leases.show', $l) }}">{{ optional($l->unit)->name }}</a> <span class="cell-sub">{{ optional(optional($l->unit)->building)->name }}</span></div>@empty<span class="text-muted">—</span>@endforelse</td>
                    <td class="small">@if($t->emergency_name){{ $t->emergency_name }}@if($t->emergency_relation) ({{ $t->emergency_relation }})@endif<div class="cell-sub">{{ $t->emergency_mobile }}</div>@else — @endif</td>
                    <td class="text-nowrap">@if($due > 0)<span class="fw-600 text-danger">{{ money($due) }}</span>@else<span class="text-muted">—</span>@endif</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.tenants.show', $t) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View') }}"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.tenants.edit', $t) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.tenants.destroy', $t)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-person-vcard', 'action' => route('admin.tenants.create')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $tenants])
</div>
@endsection
