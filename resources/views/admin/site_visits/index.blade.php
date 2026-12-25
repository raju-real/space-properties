@extends('layouts.admin')
@section('title', __('Site Visits'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Site Visit Management') }}</h1>
        <div class="crumbs">{{ __('Booked visits, feedback and next action') }}</div>
    </div>
    <a href="{{ route('admin.site-visits.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Book Site Visit') }}</a>
</div>

<div class="status-tabs">
    @php $q = uid_except(['tab', 'page']); @endphp
    @foreach(['upcoming' => __('Upcoming'), 'today' => __('Today'), 'past' => __('Past'), 'all' => __('All')] as $k => $l)
        <a href="{{ route('admin.site-visits.index', $q + ['tab' => $k]) }}" class="{{ $tab === $k ? 'active' : '' }}">{{ $l }}</a>
    @endforeach
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search client or property...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="status" class="form-select"><option value="">{{ __('All statuses') }}</option>
                @foreach(opts('visit_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        @if(auth()->user()->seesAllRecords())
        <div class="col-6 col-md-3 col-lg">
            <select name="assigned_to" class="form-select"><option value="">{{ __('All staff') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('assigned_to') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        @endif
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions', ['reset' => route('admin.site-visits.index', ['tab' => $tab])])
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Visit Date & Time') }}</th><th>{{ __('Client') }}</th><th>{{ __('Property') }}</th><th>{{ __('Assigned Staff') }}</th><th>{{ __('Status') }}</th><th>{{ __('Feedback / Next Action') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($visits as $v)
                <tr>
                    <td class="td-main text-nowrap"><span class="fw-600">{{ $v->visit_at->format('d M Y') }}</span> <span class="cell-sub">{{ $v->visit_at->format('h:i A') }}</span></td>
                    <td data-label="{{ __('Client') }}">@if(can_open($v->client))<a href="{{ route('admin.clients.show', $v->client) }}" class="fw-600">{{ optional($v->client)->name }}</a>@else<span class="fw-600">{{ optional($v->client)->name }}</span>@endif <div class="cell-sub">{{ optional($v->client)->mobile }}</div></td>
                    <td data-label="{{ __('Property') }}">@if(can_open($v->property))<a href="{{ route('admin.properties.show', $v->property) }}">{{ optional($v->property)->code }}</a>@else<span>{{ optional($v->property)->code }}</span>@endif <div class="cell-sub">{{ \Illuminate\Support\Str::limit(optional($v->property)->title, 30) }} · {{ optional($v->property)->location }}</div></td>
                    <td data-label="{{ __('Staff') }}" class="small">{{ optional($v->assignee)->name }}</td>
                    <td data-label="{{ __('Status') }}">{!! badge($v->status, $v->statusLabel()) !!}</td>
                    <td data-label="{{ __('Feedback') }}" class="small" style="max-width:260px">{{ $v->feedback }}@if($v->next_action)<div class="text-primary"><i class="bi bi-arrow-right-circle"></i> {{ $v->next_action }}</div>@endif</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.site-visits.edit', $v) }}" class="btn btn-sm {{ $v->status === 'scheduled' && $v->visit_at->isPast() ? 'btn-warning' : 'btn-light' }}" title="{{ __('Update result') }}"><i class="bi bi-pencil-square"></i> <span class="d-none d-xl-inline">{{ __('Update') }}</span></a>
                        @include('partials.delete', ['action' => route('admin.site-visits.destroy', $v)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-geo-alt', 'action' => route('admin.site-visits.create'), 'actionLabel' => __('Book Site Visit')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $visits])
</div>
@endsection
