@extends('layouts.admin')
@section('title', $requirement->code)

@section('content')
@php $c = $requirement->client; $u = auth()->user(); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Requirement') }} <span class="code-pill fs-6 align-middle">{{ $requirement->code }}</span></h1>
        <div class="crumbs"><a href="{{ route('admin.requirements.index') }}">{{ __('Requirements') }}</a> / {{ $requirement->code }} · {{ __('received') }} {{ dt($requirement->created_at, true) }} {{ __('via') }} {{ $requirement->sourceLabel() }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="POST" action="{{ route('admin.requirements.status', $requirement) }}" class="d-flex gap-1">
            @csrf @method('PATCH')
            <select name="status" class="form-select" onchange="this.form.submit()">
                @foreach(opts('requirement_statuses') as $k => $l)<option value="{{ $k }}" @selected($requirement->status === $k)>{{ $l }}</option>@endforeach
            </select>
        </form>
        <a href="{{ route('admin.requirements.edit', $requirement) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.requirements.destroy', $requirement), 'small' => false])
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="d-flex gap-3 align-items-center">
                        <span class="avatar avatar-gold" style="width:48px;height:48px">{{ mb_substr(optional($c)->name ?? '?', 0, 1) }}</span>
                        <div>
                            @if(can_open($requirement->client))<a href="{{ route('admin.clients.show', $requirement->client) }}" class="fw-bold fs-5">{{ optional($c)->name }}</a>@else<span class="fw-bold fs-5">{{ optional($c)->name }}</span>@endif 
                            <div class="small text-muted">{{ optional($c)->code }} · {{ optional($c)->mobile }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <a href="tel:{{ optional($c)->mobile }}" class="btn btn-light btn-icon"><i class="bi bi-telephone"></i></a>
                        @if($c && $c->whatsappLink())<a href="{{ $c->whatsappLink() }}" target="_blank" class="btn btn-whatsapp btn-icon"><i class="bi bi-whatsapp"></i></a>@endif
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-3" style="background:#e9f9ef;border-left:4px solid #25d366">
                    <div class="small text-muted mb-1"><i class="bi bi-chat-quote"></i> {{ __('Client message / requirement') }}</div>
                    <div style="white-space:pre-line">{{ $requirement->details }}</div>
                </div>

                <dl class="detail-list" style="grid-template-columns:1fr 1fr">
                    <div><dt>{{ __('Wants to') }}</dt><dd>{{ $requirement->purposeLabel() }}</dd></div>
                    <div><dt>{{ __('Property Type') }}</dt><dd>{{ $requirement->typeLabel() }}</dd></div>
                    <div><dt>{{ __('Location') }}</dt><dd>{{ $requirement->preferred_location ?: __('Any') }}</dd></div>
                    <div><dt>{{ __('Budget') }}</dt><dd>{{ $requirement->budgetLabel() }}</dd></div>
                    <div><dt>{{ __('Size') }}</dt><dd>{{ $requirement->sizeLabel() }}</dd></div>
                    <div><dt>{{ __('Bedrooms') }}</dt><dd>{{ $requirement->bedrooms ? $requirement->bedrooms . '+' : __('Any') }}</dd></div>
                    <div><dt>{{ __('Priority') }}</dt><dd>{!! badge($requirement->priority, $requirement->priorityLabel()) !!}</dd></div>
                    <div><dt>{{ __('Status') }}</dt><dd>{!! badge($requirement->status, $requirement->statusLabel()) !!}</dd></div>
                    <div><dt>{{ __('Assigned To') }}</dt><dd>{{ optional($requirement->assignee)->name ?? '-' }}</dd></div>
                    <div><dt>{{ __('Entered By') }}</dt><dd>{{ optional($requirement->creator)->name ?? '-' }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-alarm"></i>{{ __('Follow-ups') }}</span>
                @if($requirement->next_follow_up_at)
                    <span class="small {{ $requirement->next_follow_up_at->isPast() ? 'text-danger fw-600' : 'text-muted' }}">{{ __('Next') }}: {{ dt($requirement->next_follow_up_at, true) }}</span>
                @endif
            </div>
            <div class="card-body">
                @php $pending = $requirement->followUps->where('status', 'pending')->sortBy('follow_up_at')->first(); @endphp
                @if($pending)
                    <div class="border rounded-3 p-3 mb-3 {{ $pending->isOverdue() ? 'border-danger' : '' }}">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fw-600"><i class="bi bi-clock"></i> {{ dt($pending->follow_up_at, true) }} · {{ $pending->methodLabel() }}</span>
                            @if($pending->isOverdue()){!! badge('due', __('Overdue')) !!}@endif
                        </div>
                        <form method="POST" action="{{ route('admin.follow-ups.complete', $pending) }}" class="row g-2">
                            @csrf @method('PATCH')
                            <div class="col-12"><textarea name="outcome" rows="2" class="form-control form-control-sm" required placeholder="{{ __('What did the client say? (call result)') }}"></textarea></div>
                            <div class="col-7"><label class="small text-muted">{{ __('Next follow-up') }}</label><input placeholder="{{ __('Next follow-up (optional)') }}" type="datetime-local" name="next_follow_up_at" class="form-control form-control-sm" value="{{ now()->addDays(2)->setTime(11, 0)->format('Y-m-d\TH:i') }}"></div>
                            <div class="col-5"><label class="small text-muted">{{ __('By') }}</label><select name="next_method" class="form-select form-select-sm">@foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}" @selected($pending->method === $k)>{{ $l }}</option>@endforeach</select></div>
                            <div class="col-12 d-flex gap-2">
                                <button class="btn btn-sm btn-success flex-grow-1"><i class="bi bi-check2-circle me-1"></i>{{ __('Done & schedule next') }}</button>
                                <button class="btn btn-sm btn-outline-success" onclick="this.form.next_follow_up_at.value=''">{{ __('Done, no next') }}</button>
                            </div>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.follow-ups.store') }}" class="row g-2 mb-3">
                        @csrf
                        <input type="hidden" name="client_id" value="{{ uid_of(\App\Models\Client::class, $requirement->client_id) }}">
                        <input type="hidden" name="requirement_id" value="{{ $requirement->unique_id }}">
                        <input type="hidden" name="assigned_to" value="{{ uid_of(\App\Models\User::class, $requirement->assigned_to) ?? $u->unique_id }}">
                        <input type="hidden" name="return_to" value="{{ url()->current() }}">
                        <input type="hidden" name="note" value="{{ __('Follow up on requirement :code', ['code' => $requirement->code]) }}">
                        <div class="col-7"><input placeholder="{{ __('Follow-up date') }}" type="datetime-local" name="follow_up_at" class="form-control form-control-sm" required value="{{ now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i') }}"></div>
                        <div class="col-5"><select name="method" class="form-select form-select-sm">@foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                        <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg"></i> {{ __('Schedule follow-up') }}</button></div>
                    </form>
                @endif

                <ul class="timeline">
                    @foreach($requirement->followUps as $f)
                        <li>
                            <span class="dot {{ $f->status === 'completed' ? 'done' : ($f->isOverdue() ? 'late' : '') }}"></span>
                            <div class="d-flex justify-content-between"><span class="small fw-600">{{ dt($f->follow_up_at, true) }} · {{ $f->methodLabel() }}</span>{!! badge($f->status, $f->statusLabel()) !!}</div>
                            @if($f->outcome)<div class="small">{{ $f->outcome }}</div>@endif
                            <div class="small-xs text-muted">{{ optional($f->completer ?? $f->assignee)->name }}</div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-header">
                <span class="title"><i class="bi bi-magic"></i>{{ __('Matching properties') }} ({{ $matches->count() }})</span>
                <span class="small text-muted">{{ __('Active & available, by type / location / budget / size') }}</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @forelse($matches as $p)
                        <div class="col-md-6">
                            <div class="property-card">
                                <a href="{{ route('admin.properties.show', $p) }}" class="img d-block" style="aspect-ratio:16/8">
                                    @include('partials.property-thumb', ['p' => $p, 'class' => ''])
                                    <span class="price-tag">{{ $p->price ? money($p->price) : __('Price on call') }}</span>
                                    @if(in_array($p->id, $suggestedIds))<span class="tags"><span class="badge badge-soft-success"><i class="bi bi-check2"></i> {{ __('Already shared') }}</span></span>@endif
                                </a>
                                <div class="body">
                                    <div class="d-flex justify-content-between gap-2">@if(can_open($p))<a href="{{ route('admin.properties.show', $p) }}" class="title">{{ $p->title }}</a>@else<span class="title">{{ $p->title }}</span>@endif <span class="code-pill">{{ $p->code }}</span></div>
                                    <div class="loc"><i class="bi bi-geo-alt"></i> {{ $p->location }} · {{ $p->sizeLabel() }}</div>
                                    <div class="d-flex gap-2 mt-2">
                                        @php
                                            $msg = __('Property suggestion') . ": {$p->title} ({$p->code})\n" . __('Location') . ": {$p->location}\n" . __('Size') . ': ' . $p->sizeLabel() . "\n" . __('Price') . ': ' . ($p->price ? money($p->price) : __('Price on call')) . "\n" . route('site.property', $p->code);
                                            $wa = $c && $c->whatsappLink() ? $c->whatsappLink() . '?text=' . rawurlencode($msg) : null;
                                        @endphp
                                        @if($wa)<a href="{{ $wa }}" target="_blank" class="btn btn-sm btn-whatsapp flex-grow-1"><i class="bi bi-whatsapp"></i> {{ __('Send') }}</a>@endif
                                        <form method="POST" action="{{ route('admin.requirements.suggest', $requirement) }}" class="flex-grow-1">
                                            @csrf <input type="hidden" name="property_id" value="{{ $p->unique_id }}">
                                            <button class="btn btn-sm btn-outline-primary w-100" title="{{ __('Record as suggested (creates an inquiry)') }}"><i class="bi bi-bookmark-check"></i> {{ __('Mark suggested') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">@include('partials.empty', ['icon' => 'bi-search', 'title' => __('No matching property right now'), 'text' => __('Keep following up. New properties will appear here when they match.')])</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
