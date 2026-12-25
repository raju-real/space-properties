@extends('layouts.admin')
@section('title', $lead->code)

@section('content')
@php $u = auth()->user(); $stages = array_keys(config('crm.lead_stages')); $pos = array_search($lead->stage, $stages); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Lead') }} <span class="code-pill fs-6 align-middle">{{ $lead->code }}</span> {!! badge($lead->stage, $lead->stageLabel()) !!} @include('partials.priority', ['key' => $lead->priority, 'class' => 'fs-6 align-middle'])</h1>
        <div class="crumbs"><a href="{{ route('admin.leads.index') }}">{{ __('Leads') }}</a> / {{ $lead->code }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($u->canAccess('site_visits'))<a href="{{ route('admin.site-visits.create', ['client_id' => uid_of(\App\Models\Client::class, $lead->client_id), 'property_id' => uid_of(\App\Models\Property::class, $lead->property_id), 'lead_id' => $lead->unique_id]) }}" class="btn btn-light"><i class="bi bi-geo-alt me-1"></i>{{ __('Book visit') }}</a>@endif
        @if($u->canAccess('bookings') && $lead->property_id)<a href="{{ route('admin.bookings.create', ['client_id' => uid_of(\App\Models\Client::class, $lead->client_id), 'property_id' => uid_of(\App\Models\Property::class, $lead->property_id), 'lead_id' => $lead->unique_id]) }}" class="btn btn-light"><i class="bi bi-journal-check me-1"></i>{{ __('Create booking') }}</a>@endif
        <a href="{{ route('admin.leads.edit', $lead) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
    </div>
</div>

{{-- Stage progress --}}
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2">
            @foreach(config('crm.lead_stages') as $k => $label)
                @php $i = array_search($k, $stages); @endphp
                <form method="POST" action="{{ route('admin.leads.stage', $lead) }}" class="flex-fill">
                    @csrf @method('PATCH')
                    <input type="hidden" name="stage" value="{{ $k }}">
                    <button class="btn btn-sm w-100 {{ $k === $lead->stage ? ($k === 'lost' ? 'btn-danger' : 'btn-primary') : ($i < $pos && $lead->stage !== 'lost' && $k !== 'lost' ? 'btn-outline-primary' : 'btn-light') }}"
                        @if($k === 'lost') onclick="const r=prompt('{{ __('Reason for losing this lead?') }}'); if(r===null) return false; this.form.insertAdjacentHTML('beforeend','<input type=hidden name=lost_reason>'); this.form.lost_reason.value=r;" @endif>
                        {{ __($label) }}
                    </button>
                </form>
            @endforeach
        </div>
        @if($lead->stage === 'lost' && $lead->lost_reason)<div class="small text-danger mt-2"><i class="bi bi-x-circle"></i> {{ __('Lost reason') }}: {{ $lead->lost_reason }}</div>@endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="detail-list" style="grid-template-columns:1fr 1fr">
                    <div><dt>{{ __('Client') }}</dt><dd>@if(can_open($lead->client))<a href="{{ route('admin.clients.show', $lead->client) }}">{{ optional($lead->client)->name }}</a>@else<span>{{ optional($lead->client)->name }}</span>@endif <div class="small text-muted">{{ optional($lead->client)->mobile }}</div></dd></div>
                    <div><dt>{{ __('Property') }}</dt><dd>@if($lead->property)@if(can_open($lead->property))<a href="{{ route('admin.properties.show', $lead->property) }}">{{ $lead->property->code }}</a>@else<span>{{ $lead->property->code }}</span>@endif <div class="small text-muted">{{ $lead->property->title }}</div>@else - @endif</dd></div>
                    <div><dt>{{ __('Expected Value') }}</dt><dd>{{ $lead->expected_value ? money($lead->expected_value) : '-' }}</dd></div>
                    <div><dt>{{ __('Priority') }}</dt><dd>{{ $lead->priorityLabel() ?: '-' }}</dd></div>
                    <div><dt>{{ __('Source') }}</dt><dd>{{ $lead->sourceLabel() ?: '-' }}</dd></div>
                    <div><dt>{{ __('Assigned To') }}</dt><dd>{{ optional($lead->assignee)->name ?? '-' }}</dd></div>
                    <div><dt>{{ __('Created') }}</dt><dd>{{ dt($lead->created_at) }}</dd></div>
                    @if($lead->requirement)<div><dt>{{ __('Requirement') }}</dt><dd>@if(can_open($lead->requirement))<a href="{{ route('admin.requirements.show', $lead->requirement) }}">{{ $lead->requirement->code }}</a>@else<span>{{ $lead->requirement->code }}</span>@endif </dd></div>@endif
                </dl>
                @if($lead->notes)<div class="mt-3 small p-2 rounded-3" style="background:var(--spm-bg);white-space:pre-line">{{ $lead->notes }}</div>@endif
            </div>
        </div>
        @if($u->canAccess('followups'))
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-alarm"></i>{{ __('Schedule follow-up') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.follow-ups.store') }}" class="row g-2">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ uid_of(\App\Models\Client::class, $lead->client_id) }}">
                    <input type="hidden" name="lead_id" value="{{ $lead->unique_id }}">
                    <input type="hidden" name="property_id" value="{{ uid_of(\App\Models\Property::class, $lead->property_id) }}">
                    <input type="hidden" name="assigned_to" value="{{ uid_of(\App\Models\User::class, $lead->assigned_to) ?? $u->unique_id }}">
                    <input type="hidden" name="return_to" value="{{ url()->current() }}">
                    <div class="col-7"><input placeholder="{{ __('Follow-up date') }}" type="datetime-local" name="follow_up_at" class="form-control form-control-sm" required value="{{ now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i') }}"></div>
                    <div class="col-5"><select name="method" class="form-select form-select-sm">@foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12"><textarea name="note" rows="2" class="form-control form-control-sm" placeholder="{{ __('What to discuss?') }}"></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100">{{ __('Add follow-up') }}</button></div>
                </form>
            </div>
        </div>
        @endif
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-clock-history"></i>{{ __('Follow-up history') }}</span></div>
            <div class="card-body">
                <ul class="timeline">
                    @forelse($lead->followUps as $f)
                        <li>
                            <span class="dot {{ $f->status === 'completed' ? 'done' : ($f->isOverdue() ? 'late' : '') }}"></span>
                            <div class="d-flex justify-content-between"><span class="small fw-600">{{ dt($f->follow_up_at, true) }} · {{ $f->methodLabel() }}</span>{!! badge($f->status, $f->statusLabel()) !!}</div>
                            @if($f->note)<div class="small text-muted">{{ $f->note }}</div>@endif
                            @if($f->outcome)<div class="small">{{ $f->outcome }}</div>@endif
                            @if($f->status === 'pending')
                                <form method="POST" action="{{ route('admin.follow-ups.complete', $f) }}" class="d-flex gap-2 mt-1">
                                    @csrf @method('PATCH')
                                    <input name="outcome" class="form-control form-control-sm" placeholder="{{ __('Call result...') }}" required>
                                    <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-check2"></i> {{ __('Done') }}</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted small">{{ __('No follow-ups yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-geo-alt"></i>{{ __('Site visits') }}</span></div>
            <div class="list-group list-group-flush">
                @forelse($lead->siteVisits as $v)
                    <div class="list-group-item d-flex justify-content-between">
                        <div><div class="fw-600 small">{{ dt($v->visit_at, true) }}</div><div class="small text-muted">{{ optional($v->property)->title }} · {{ $v->feedback }}</div></div>
                        {!! badge($v->status, $v->statusLabel()) !!}
                    </div>
                @empty
                    <div class="list-group-item text-muted small">{{ __('No site visits.') }}</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
