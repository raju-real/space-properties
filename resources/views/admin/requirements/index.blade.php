@extends('layouts.admin')
@section('title', __('Client Requirements'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Client Requirements') }}</h1>
        <div class="crumbs">{{ __('Requirements received on WhatsApp, phone, Facebook etc. with next follow-up date') }}</div>
    </div>
    <a href="{{ route('admin.requirements.create') }}" class="btn btn-gold"><i class="bi bi-plus-lg me-1"></i>{{ __('New Requirement') }}</a>
</div>

<div class="status-tabs">
    @php $q = uid_except(['status', 'page']); @endphp
    <a href="{{ route('admin.requirements.index', $q) }}" class="{{ ! request('status') ? 'active' : '' }}">{{ __('All') }}<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(config('crm.requirement_statuses') as $key => $label)
        <a href="{{ route('admin.requirements.index', $q + ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ __($label) }}<span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search client, mobile, location, message...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="follow_up" class="form-select"><option value="">{{ __('Any follow-up date') }}</option>
                <option value="today" @selected(request('follow_up') === 'today')>{{ __('Follow-up today') }}</option>
                <option value="overdue" @selected(request('follow_up') === 'overdue')>{{ __('Follow-up overdue') }}</option>
                <option value="upcoming" @selected(request('follow_up') === 'upcoming')>{{ __('Follow-up upcoming') }}</option></select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="purpose" class="form-select"><option value="">{{ __('Buy / Rent') }}</option>
                @foreach(opts('requirement_purposes') as $k => $l)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="property_type" class="form-select"><option value="">{{ __('All types') }}</option>
                @foreach(opts('property_types') as $k => $l)<option value="{{ $k }}" @selected(request('property_type') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        <div class="col-6 col-md-3 col-lg">
            <select name="priority" class="form-select"><option value="">{{ __('Any priority') }}</option>
                @foreach(opts('priorities') as $k => $l)<option value="{{ $k }}" @selected(request('priority') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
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
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{!! sort_link('code', __('Requirement')) !!}</th>
                <th>{{ __('Client') }}</th>
                <th>{{ __('Looking for') }}</th>
                <th>{!! sort_link('budget_max', __('Budget')) !!}</th>
                <th>{!! sort_link('priority', __('Priority')) !!}</th>
                <th>{!! sort_link('next_follow_up_at', __('Next Follow-up')) !!}</th>
                <th>{!! sort_link('status', __('Status')) !!}</th>
                <th>{{ __('Staff') }}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($requirements as $r)
                @php $overdue = $r->next_follow_up_at && $r->next_follow_up_at->lt(today()) && in_array($r->status, ['open', 'in_progress', 'matched']); @endphp
                <tr class="{{ $overdue ? 'row-overdue' : '' }}">
                    <td class="td-main">
                        <a href="{{ route('admin.requirements.show', $r) }}" class="code-pill">{{ $r->code }}</a>
                        <span class="cell-sub ms-1"><i class="bi bi-{{ $r->source === 'whatsapp' ? 'whatsapp text-success' : ($r->source === 'facebook' ? 'facebook text-primary' : 'telephone') }}"></i> {{ dt($r->created_at) }}</span>
                        <div class="small text-muted text-truncate" style="max-width:260px" title="{{ $r->details }}">{{ $r->details }}</div>
                    </td>
                    <td data-label="{{ __('Client') }}">
                        @if(can_open($r->client))<a href="{{ route('admin.clients.show', $r->client) }}" class="fw-600">{{ optional($r->client)->name }}</a>@else<span class="fw-600">{{ optional($r->client)->name }}</span>@endif 
                        <div class="cell-sub">{{ optional($r->client)->mobile }}</div>
                    </td>
                    <td data-label="{{ __('Looking for') }}" class="small">
                        <span class="fw-600">{{ $r->purposeLabel() }} · {{ $r->typeLabel() }}</span>
                        <div class="text-muted">{{ $r->preferred_location ?: __('Any location') }}</div>
                    </td>
                    <td data-label="{{ __('Budget') }}" class="small text-nowrap">{{ $r->budgetLabel() }}</td>
                    <td data-label="{{ __('Priority') }}">{!! badge($r->priority, $r->priorityLabel()) !!}</td>
                    <td data-label="{{ __('Next Follow-up') }}" class="small text-nowrap {{ $overdue ? 'text-danger fw-600' : ($r->next_follow_up_at && $r->next_follow_up_at->isToday() ? 'text-warning fw-600' : '') }}">
                        {{ $r->next_follow_up_at ? dt($r->next_follow_up_at, true) : '-' }}
                        @if($overdue)<div class="small-xs">{{ __('Overdue') }}</div>@endif
                    </td>
                    <td data-label="{{ __('Status') }}">{!! badge($r->status, $r->statusLabel()) !!}</td>
                    <td data-label="{{ __('Staff') }}" class="small">{{ optional($r->assignee)->name }}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if(optional($r->client)->whatsappLink())<a href="{{ $r->client->whatsappLink() }}" target="_blank" class="btn btn-sm btn-icon btn-light text-success" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                        <a href="{{ route('admin.requirements.show', $r) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('View & matches') }}"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('admin.requirements.edit', $r) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.requirements.destroy', $r)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">@include('partials.empty', ['icon' => 'bi-whatsapp', 'action' => route('admin.requirements.create'), 'actionLabel' => __('New Requirement')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $requirements])
</div>
@endsection
