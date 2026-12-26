@extends('layouts.admin')
@section('title', __('Land Leases'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Land Leases') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.properties.index') }}">{{ __('Properties') }}</a> / {{ __('Land Management') }} / {{ __('Land Leases') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.land-rent.index') }}" class="btn btn-light"><i class="bi bi-cash-coin me-1"></i>{{ __('Land Rent Collection') }}</a>
        @if(auth()->user()->seesAllRecords())<a href="{{ route('admin.land-leases.template') }}" class="btn btn-light"><i class="bi bi-file-earmark-richtext me-1"></i>{{ __('Lease template') }}</a>@endif
        <a href="{{ route('admin.land-leases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Land Lease') }}</a>
    </div>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.land-leases.index', uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') || request('expiring') ? '' : 'active' }}">{{ __('All') }}<span class="count">{{ $counts->sum() }}</span></a>
    <a href="{{ route('admin.land-leases.index', ['status' => 'active'] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') === 'active' ? 'active' : '' }}">{{ __('Active') }}<span class="count">{{ $counts['active'] ?? 0 }}</span></a>
    <a href="{{ route('admin.land-leases.index', ['expiring' => 1] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('expiring') ? 'active' : '' }}">{{ __('Expiring / expired') }}</a>
    <a href="{{ route('admin.land-leases.index', ['status' => 'ended'] + uid_except(['status', 'expiring', 'page'])) }}" class="{{ request('status') === 'ended' ? 'active' : '' }}">{{ __('Ended') }}<span class="count">{{ $counts['ended'] ?? 0 }}</span></a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @foreach(['status', 'expiring'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search lease ID, lessee, property...') }}"></div>
        <div class="col-6 col-lg-3"><select name="property_id" class="form-select"><option value="">{{ __('All properties') }}</option>@foreach($properties as $id => $n)<option value="{{ $id }}" @selected(uid_input('property_id') === $id)>{{ $n }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><select name="cycle" class="form-select"><option value="">{{ __('Any billing cycle') }}</option>@foreach(opts('land_billing_cycles') as $k => $l)<option value="{{ $k }}" @selected(request('cycle') === $k)>{{ $l }}</option>@endforeach</select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>{!! sort_link('code', __('Lease')) !!}</th><th>{{ __('Lessee') }}</th><th>{{ __('Land') }}</th><th>{!! sort_link('rent_amount', __('Rent')) !!}</th><th>{!! sort_link('end_date', __('Period')) !!}</th><th class="text-end">{{ __('Due') }}</th><th>{!! sort_link('status', __('Status')) !!}</th><th class="text-end"></th></tr></thead>
            <tbody>
            @forelse($leases as $l)
                <tr>
                    <td class="td-main"><a href="{{ route('admin.land-leases.show', $l) }}" class="code-pill">{{ $l->code }}</a></td>
                    <td>@if($l->client)<a href="{{ route('admin.clients.show', $l->client) }}" class="fw-600">{{ $l->client->name }}</a><div class="cell-sub">{{ $l->client->mobile }}</div>@endif</td>
                    <td>@if($l->property)<a href="{{ route('admin.properties.show', $l->property) }}">{{ $l->property->code }}</a> · {{ \Illuminate\Support\Str::limit($l->property->title, 30) }}@endif
                        <div class="cell-sub">{{ $l->portion ?: __('Whole land') }}@if($l->land_area) · {{ $l->land_area }}@endif @if($l->land_use)· {{ $l->landUseLabel() }}@endif</div></td>
                    <td class="fw-600 text-nowrap">{{ money($l->rent_amount) }}<div class="cell-sub">{{ $l->cycleLabel() }}</div></td>
                    <td class="small text-nowrap">{{ dt($l->start_date) }} → {{ $l->status === 'ended' ? dt($l->ended_on) : ($l->end_date ? dt($l->end_date) : __('Open')) }}
                        @if($l->isExpired())<div><span class="badge badge-soft-danger">{{ __('Expired') }}</span></div>@elseif($l->isExpiringSoon())<div><span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span></div>@endif</td>
                    <td class="text-end text-nowrap {{ $l->due_sum > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($l->due_sum ?? 0) }}</td>
                    <td>{!! badge($l->status, $l->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.land-leases.print', $l) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print lease') }}"><i class="bi bi-printer"></i></a>
                        <a href="{{ route('admin.land-leases.show', $l) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View / collect rent') }}"><i class="bi bi-cash-coin"></i></a>
                        <a href="{{ route('admin.land-leases.edit', $l) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-map', 'title' => __('No land leases yet'), 'text' => __('Lease out a land property to a client and its rent bills are created by the billing cycle.'), 'action' => route('admin.land-leases.create')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $leases])
</div>
@endsection
