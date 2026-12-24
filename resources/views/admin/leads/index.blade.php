@extends('layouts.admin')
@section('title', __('Leads'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Lead Management') }}</h1>
        <div class="crumbs">{{ __('New → Contacted → Interested → Follow-up → Site Visit → Negotiation → Booked → Sold') }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.leads.board', \Illuminate\Support\Arr::only(uid_query(), ['q', 'assigned_to', 'source'])) }}" class="btn btn-light"><i class="bi bi-kanban me-1"></i>{{ __('Board') }}</a>
        <a href="{{ route('admin.leads.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Lead') }}</a>
    </div>
</div>

<div class="status-tabs">
    @php $q = uid_except(['stage', 'page']); @endphp
    <a href="{{ route('admin.leads.index', $q) }}" class="{{ ! request('stage') ? 'active' : '' }}">{{ __('All') }}<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(config('crm.lead_stages') as $key => $label)
        <a href="{{ route('admin.leads.index', $q + ['stage' => $key]) }}" class="{{ request('stage') === $key ? 'active' : '' }}">{{ __($label) }}<span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('stage'))<input type="hidden" name="stage" value="{{ request('stage') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search lead ID, client, property...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="source" class="form-select"><option value="">{{ __('All sources') }}</option>
                @foreach(opts('sources') as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        @if(auth()->user()->seesAllRecords())
        <div class="col-6 col-md-3 col-lg">
            <select name="assigned_to" class="form-select"><option value="">{{ __('All staff') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('assigned_to') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        @endif
        <div class="col-6 col-md-3 col-lg"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{!! sort_link('code', __('Lead')) !!}</th>
                <th>{{ __('Client') }}</th>
                <th>{{ __('Property') }}</th>
                <th>{!! sort_link('expected_value', __('Value')) !!}</th>
                <th style="min-width:150px">{!! sort_link('stage', __('Stage')) !!}</th>
                <th>{{ __('Assigned') }}</th>
                <th>{!! sort_link('stage_changed_at', __('Updated')) !!}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($leads as $l)
                <tr>
                    <td class="td-main"><a href="{{ route('admin.leads.show', $l) }}" class="code-pill">{{ $l->code }}</a> <span class="cell-sub">{{ $l->sourceLabel() }}</span></td>
                    <td data-label="{{ __('Client') }}"><a href="{{ route('admin.clients.show', $l->client) }}" class="fw-600">{{ optional($l->client)->name }}</a><div class="cell-sub">{{ optional($l->client)->mobile }}</div></td>
                    <td data-label="{{ __('Property') }}" class="small">{{ optional($l->property)->code }} <span class="text-muted">{{ \Illuminate\Support\Str::limit(optional($l->property)->title, 30) }}</span></td>
                    <td data-label="{{ __('Value') }}" class="small text-nowrap">{{ $l->expected_value ? money($l->expected_value) : '-' }}</td>
                    <td data-label="{{ __('Stage') }}">
                        <select class="form-select form-select-sm" data-quick-status="{{ route('admin.leads.stage', $l) }}" data-field="stage">
                            @foreach(opts('lead_stages') as $k => $lbl)<option value="{{ $k }}" @selected($l->stage === $k)>{{ $lbl }}</option>@endforeach
                        </select>
                    </td>
                    <td data-label="{{ __('Assigned') }}" class="small">{{ optional($l->assignee)->name }}</td>
                    <td data-label="{{ __('Updated') }}" class="small text-nowrap">{{ $l->stage_changed_at ? $l->stage_changed_at->diffForHumans() : '-' }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.leads.show', $l) }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.leads.edit', $l) }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.leads.destroy', $l)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-funnel', 'action' => route('admin.leads.create'), 'actionLabel' => __('New Lead')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $leads])
</div>
@endsection
