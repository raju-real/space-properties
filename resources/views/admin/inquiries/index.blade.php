@extends('layouts.admin')
@section('title', __('Property Inquiries'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Property Inquiries') }}</h1>
        <div class="crumbs">{{ __('Which client contacted about which property, when, how and who received it') }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.inquiries.index', ['view' => 'by_property']) }}" class="btn btn-light"><i class="bi bi-bar-chart me-1"></i>{{ __('Per property') }}</a>
        <a href="{{ route('admin.inquiries.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Log Inquiry') }}</a>
    </div>
</div>

@if($filterProperty || $filterClient)
    <div class="alert alert-info d-flex justify-content-between align-items-center py-2">
        <span>
            @if($filterProperty)<i class="bi bi-building"></i> {{ __('Property') }}: <strong>{{ $filterProperty->code }} – {{ $filterProperty->title }}</strong> ({{ $inquiries->total() }} {{ __('inquiries') }})@endif
            @if($filterClient)<i class="bi bi-person"></i> {{ __('Client') }}: <strong>{{ $filterClient->name }}</strong>@endif
        </span>
        <a href="{{ route('admin.inquiries.index') }}" class="btn btn-sm btn-light">{{ __('Clear') }}</a>
    </div>
@endif

<form class="filter-bar" method="GET" data-auto-filter>
    @foreach(['property_id', 'client_id'] as $h)@if(uid_input($h))<input type="hidden" name="{{ $h }}" value="{{ uid_input($h) }}">@endif @endforeach
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search client, mobile, property...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="source" class="form-select"><option value="">{{ __('All sources') }}</option>
                @foreach(opts('sources') as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="interest_status" class="form-select"><option value="">{{ __('Any interest') }}</option>
                @foreach(opts('interest_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('interest_status') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="received_by" class="form-select"><option value="">{{ __('Received by (all)') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('received_by') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{!! sort_link('inquiry_at', __('Date & Time')) !!}</th>
                <th>{{ __('Client') }}</th>
                <th>{{ __('Property') }}</th>
                <th>{!! sort_link('source', __('Source')) !!}</th>
                <th>{{ __('Received By') }}</th>
                <th>{!! sort_link('interest_status', __('Interest')) !!}</th>
                <th>{{ __('Notes') }}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($inquiries as $i)
                <tr>
                    <td class="td-main text-nowrap"><span class="fw-600">{{ $i->inquiry_at->format('d M Y') }}</span> <span class="cell-sub">{{ $i->inquiry_at->format('h:i A') }}</span><div><span class="code-pill">{{ $i->code }}</span></div></td>
                    <td data-label="{{ __('Client') }}">@if(can_open($i->client))<a href="{{ route('admin.clients.show', $i->client) }}" class="fw-600">{{ optional($i->client)->name }}</a>@else<span class="fw-600">{{ optional($i->client)->name }}</span>@endif <div class="cell-sub">{{ optional($i->client)->code }} · {{ optional($i->client)->mobile }}</div></td>
                    <td data-label="{{ __('Property') }}">@if(can_open($i->property))<a href="{{ route('admin.properties.show', $i->property) }}">{{ optional($i->property)->code }}</a>@else<span>{{ optional($i->property)->code }}</span>@endif <div class="cell-sub text-truncate" style="max-width:200px">{{ optional($i->property)->title }}</div></td>
                    <td data-label="{{ __('Source') }}">{{ $i->sourceLabel() }}</td>
                    <td data-label="{{ __('Received By') }}" class="small">{{ optional($i->receiver)->name ?? __('Website') }}</td>
                    <td data-label="{{ __('Interest') }}">{!! badge($i->interest_status, $i->interestLabel()) !!}</td>
                    <td data-label="{{ __('Notes') }}" class="small text-muted" style="max-width:220px">{{ \Illuminate\Support\Str::limit($i->notes, 80) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.inquiries.edit', $i) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.inquiries.destroy', $i)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-telephone-inbound', 'action' => route('admin.inquiries.create'), 'actionLabel' => __('Log Inquiry')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $inquiries])
</div>
@endsection
