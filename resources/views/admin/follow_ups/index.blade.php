@extends('layouts.admin')
@section('title', __('Follow-ups'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Follow-up Management') }}</h1>
        <div class="crumbs">{{ __('Today, overdue and upcoming calls / WhatsApp / meetings') }}</div>
    </div>
    <a href="{{ route('admin.follow-ups.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Follow-up') }}</a>
</div>

<div class="status-tabs">
    @php $q = uid_except(['tab', 'page']); @endphp
    <a href="{{ route('admin.follow-ups.index', $q + ['tab' => 'today']) }}" class="{{ $tab === 'today' ? 'active' : '' }}"><i class="bi bi-calendar-day me-1"></i>{{ __('Today') }}<span class="count">{{ $counts['today'] }}</span></a>
    <a href="{{ route('admin.follow-ups.index', $q + ['tab' => 'overdue']) }}" class="{{ $tab === 'overdue' ? 'active' : '' }}"><i class="bi bi-exclamation-triangle me-1 text-danger"></i>{{ __('Overdue / Pending') }}<span class="count">{{ $counts['overdue'] }}</span></a>
    <a href="{{ route('admin.follow-ups.index', $q + ['tab' => 'upcoming']) }}" class="{{ $tab === 'upcoming' ? 'active' : '' }}"><i class="bi bi-calendar-week me-1"></i>{{ __('Upcoming') }}<span class="count">{{ $counts['upcoming'] }}</span></a>
    <a href="{{ route('admin.follow-ups.index', $q + ['tab' => 'completed']) }}" class="{{ $tab === 'completed' ? 'active' : '' }}"><i class="bi bi-check2-circle me-1"></i>{{ __('Completed') }}<span class="count">{{ $counts['completed'] }}</span></a>
    <a href="{{ route('admin.follow-ups.index', $q + ['tab' => 'all']) }}" class="{{ $tab === 'all' ? 'active' : '' }}">{{ __('All') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search client, mobile, note...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="method" class="form-select"><option value="">{{ __('All methods') }}</option>
                @foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        @if(auth()->user()->seesAllRecords())
        <div class="col-6 col-md-3 col-lg">
            <select name="assigned_to" class="form-select"><option value="">{{ __('All staff') }}</option>
                @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('assigned_to') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select>
        </div>
        @endif
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions', ['reset' => route('admin.follow-ups.index', ['tab' => $tab])])
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{{ __('Date & Time') }}</th><th>{{ __('Client') }}</th><th>{{ __('About') }}</th><th>{{ __('Note / Outcome') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($followUps as $f)
                <tr class="{{ $f->isOverdue() ? 'row-overdue' : '' }}">
                    <td class="td-main text-nowrap">
                        <span class="fw-600 {{ $f->isOverdue() ? 'text-danger' : '' }}">{{ $f->follow_up_at->format('d M Y') }}</span>
                        <span class="cell-sub">{{ $f->follow_up_at->format('h:i A') }}</span>
                        <div class="small"><i class="bi bi-{{ ['call' => 'telephone', 'whatsapp' => 'whatsapp text-success', 'meeting' => 'people', 'sms' => 'chat-dots', 'email' => 'envelope', 'visit' => 'geo-alt'][$f->method] ?? 'telephone' }}"></i> {{ $f->methodLabel() }}</div>
                    </td>
                    <td data-label="{{ __('Client') }}">
                        @if(can_open($f->client))<a href="{{ route('admin.clients.show', $f->client) }}" class="fw-600">{{ optional($f->client)->name }}</a>@else<span class="fw-600">{{ optional($f->client)->name }}</span>@endif 
                        <div class="cell-sub">
                            <a href="tel:{{ optional($f->client)->mobile }}">{{ optional($f->client)->mobile }}</a>
                            @if(optional($f->client)->whatsappLink())<a href="{{ $f->client->whatsappLink() }}" target="_blank" class="text-success ms-1"><i class="bi bi-whatsapp"></i></a>@endif
                        </div>
                    </td>
                    <td data-label="{{ __('About') }}" class="small">
                        @if($f->requirement)@if(can_open($f->requirement))<a href="{{ route('admin.requirements.show', $f->requirement) }}" class="code-pill">{{ $f->requirement->code }}</a>@else<span class="code-pill">{{ $f->requirement->code }}</span>@endif @endif
                        @if($f->lead)@if(auth()->user()->canAccess('leads') && $f->lead->isVisibleTo(auth()->user()))@if(can_open($f->lead))<a href="{{ route('admin.leads.show', $f->lead) }}" class="code-pill">{{ $f->lead->code }}</a>@else<span class="code-pill">{{ $f->lead->code }}</span>@endif @else<span class="code-pill">{{ $f->lead->code }}</span>@endif @endif
                        @if($f->property)<div class="text-muted">{{ $f->property->code }} · {{ \Illuminate\Support\Str::limit($f->property->title, 25) }}</div>@endif
                    </td>
                    <td data-label="{{ __('Note') }}" class="small" style="max-width:280px">
                        {{ $f->note }}
                        @if($f->outcome)<div class="mt-1 p-1 px-2 rounded-2" style="background:#e5f6ee"><i class="bi bi-chat-left-text"></i> {{ $f->outcome }}</div>@endif
                    </td>
                    <td data-label="{{ __('Staff') }}" class="small">{{ optional($f->assignee)->name }}@if($f->completer)<div class="text-muted small-xs">{{ __('done by') }} {{ $f->completer->name }}</div>@endif</td>
                    <td data-label="{{ __('Status') }}">{!! badge($f->isOverdue() ? 'due' : $f->status, $f->isOverdue() ? __('Overdue') : $f->statusLabel()) !!}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if($f->status === 'pending')
                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#done{{ $f->unique_id }}"><i class="bi bi-check2"></i> {{ __('Done') }}</button>
                        @endif
                        <a href="{{ route('admin.follow-ups.edit', $f) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.follow-ups.destroy', $f)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-alarm', 'title' => __('No follow-ups here'), 'text' => $tab === 'today' ? __('Nothing scheduled for today.') : __('Try another tab or filter.')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $followUps])
</div>

{{-- Complete follow-up modals --}}
@foreach($followUps->where('status', 'pending') as $f)
    <div class="modal fade" id="done{{ $f->unique_id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.follow-ups.complete', $f) }}" class="modal-content">
                @csrf @method('PATCH')
                <div class="modal-header"><h5 class="modal-title">{{ __('Complete follow-up') }} · {{ optional($f->client)->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    @if($f->note)<div class="small text-muted mb-2">{{ $f->note }}</div>@endif
                    <label class="form-label">{{ __('Outcome / what the client said') }} <span class="req">*</span></label>
                    <textarea name="outcome" rows="3" class="form-control mb-3" placeholder="{{ __('What happened on this follow-up? e.g. Client will visit on Friday') }}" required></textarea>
                    @if($f->lead)
                        <label class="form-label">{{ __('Update lead stage') }}</label>
                        <select name="lead_stage" class="form-select mb-3">
                            @foreach(opts('lead_stages') as $k => $l)<option value="{{ $k }}" @selected($f->lead->stage === $k)>{{ $l }}</option>@endforeach
                        </select>
                    @endif
                    <div class="p-3 rounded-3" style="background:var(--spm-bg)">
                        <div class="fw-600 small mb-2"><i class="bi bi-arrow-repeat"></i> {{ __('Schedule next follow-up (optional)') }}</div>
                        <div class="row g-2">
                            <div class="col-7"><input placeholder="{{ __('Next follow-up (optional)') }}" type="datetime-local" name="next_follow_up_at" class="form-control form-control-sm"></div>
                            <div class="col-5"><select name="next_method" class="form-select form-select-sm">@foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}" @selected($f->method === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="col-12"><input name="next_note" class="form-control form-control-sm" placeholder="{{ __('Next follow-up note') }}"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>{{ __('Mark as Completed') }}</button></div>
            </form>
        </div>
    </div>
@endforeach
@endsection
