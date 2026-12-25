@extends('layouts.admin')
@section('title', $client->name)

@section('content')
@php $u = auth()->user(); @endphp
<div class="page-head">
    <div>
        <h1>{{ $client->name }} <span class="code-pill fs-6 align-middle">{{ $client->code }}</span></h1>
        <div class="crumbs"><a href="{{ route('admin.clients.index') }}">{{ __('Clients') }}</a> / {{ $client->code }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="tel:{{ $client->mobile }}" class="btn btn-light"><i class="bi bi-telephone me-1"></i>{{ __('Call') }}</a>
        @if($client->whatsappLink())<a href="{{ $client->whatsappLink() }}" target="_blank" class="btn btn-whatsapp"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif
        <a href="{{ route('admin.clients.edit', $client) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.clients.destroy', $client), 'small' => false])
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="avatar avatar-lg avatar-gold">{{ mb_substr($client->name, 0, 1) }}</span>
                    <div>
                        <div class="fw-bold fs-5">{{ $client->name }}</div>
                        {!! badge('confirmed', $client->typeLabel()) !!}
                        @if($client->source)<span class="badge badge-soft-secondary">{{ $client->sourceLabel() }}</span>@endif
                    </div>
                </div>
                <dl class="detail-list" style="grid-template-columns:1fr 1fr">
                    <div><dt>{{ __('Mobile') }}</dt><dd><a href="tel:{{ $client->mobile }}">{{ $client->mobile }}</a></dd></div>
                    <div><dt>WhatsApp</dt><dd>{{ $client->whatsapp ?: '-' }}</dd></div>
                    <div><dt>{{ __('Email') }}</dt><dd>{{ $client->email ?: '-' }}</dd></div>
                    <div><dt>{{ __('Registered') }}</dt><dd>{{ dt($client->registered_at) }}</dd></div>
                    <div><dt>{{ __('Budget') }}</dt><dd>{{ $client->budgetLabel() }}</dd></div>
                    <div><dt>{{ __('Preferred') }}</dt><dd>{{ $client->preferred_property_type ? opt_label('property_types', $client->preferred_property_type) : __('Any') }}<br><span class="small text-muted">{{ $client->preferred_location }}</span></dd></div>
                    <div><dt>{{ __('Assigned To') }}</dt><dd>{{ optional($client->assignee)->name ?? '-' }}</dd></div>
                    <div><dt>{{ __('Added By') }}</dt><dd>{{ optional($client->creator)->name ?? __('Website') }}</dd></div>
                </dl>
                @if($client->address)<div class="mt-3 small"><i class="bi bi-geo-alt text-muted"></i> {{ $client->address }}</div>@endif
                @if($client->notes)<div class="mt-3 p-2 rounded-3 small" style="background:var(--spm-gold-soft)">{{ $client->notes }}</div>@endif
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-lightning"></i>{{ __('Quick actions') }}</span></div>
            <div class="card-body d-grid gap-2">
                @if($u->canAccess('requirements'))<a href="{{ route('admin.requirements.create', ['client_id' => $client->unique_id]) }}" class="btn btn-gold"><i class="bi bi-whatsapp me-1"></i>{{ __('Add Requirement') }}</a>@endif
                @if($u->canAccess('inquiries'))<a href="{{ route('admin.inquiries.create', ['client_id' => $client->unique_id]) }}" class="btn btn-outline-primary"><i class="bi bi-telephone-inbound me-1"></i>{{ __('Log property inquiry') }}</a>@endif
                @if($u->canAccess('site_visits'))<a href="{{ route('admin.site-visits.create', ['client_id' => $client->unique_id]) }}" class="btn btn-outline-primary"><i class="bi bi-geo-alt me-1"></i>{{ __('Book site visit') }}</a>@endif
                @if($u->canAccess('bookings'))<a href="{{ route('admin.bookings.create', ['client_id' => $client->unique_id]) }}" class="btn btn-outline-primary"><i class="bi bi-journal-check me-1"></i>{{ __('New booking') }}</a>@endif
            </div>
        </div>

        @if($u->canAccess('followups'))
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-alarm"></i>{{ __('Schedule follow-up') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.follow-ups.store') }}" class="row g-2">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $client->unique_id }}">
                    <input type="hidden" name="assigned_to" value="{{ uid_of(\App\Models\User::class, $client->assigned_to) ?? $u->unique_id }}">
                    <input type="hidden" name="return_to" value="{{ url()->current() }}#t-fu">
                    <div class="col-7"><input placeholder="{{ __('Follow-up date') }}" type="datetime-local" name="follow_up_at" class="form-control form-control-sm" value="{{ now()->addDay()->setTime(11, 0)->format('Y-m-d\TH:i') }}" required></div>
                    <div class="col-5"><select name="method" class="form-select form-select-sm">@foreach(opts('followup_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div class="col-12"><textarea name="note" rows="2" class="form-control form-control-sm" placeholder="{{ __('What to discuss?') }}"></textarea></div>
                    <div class="col-12"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>{{ __('Add follow-up') }}</button></div>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="col-xl-8">
        <div class="row g-3 mb-3">
            @foreach([[__('Requirements'), $client->requirements->count(), 'bi-whatsapp', 'ic-green'], [__('Inquiries'), $client->inquiries->count(), 'bi-telephone-inbound', 'ic-blue'], [__('Site Visits'), $client->siteVisits->count(), 'bi-geo-alt', 'ic-teal'], [__('Total Paid'), money($client->payments->sum('amount')), 'bi-cash', 'ic-gold']] as [$l, $v, $i, $c])
                <div class="col-6 col-md-3"><div class="card stat-card"><span class="icon {{ $c }}"><i class="bi {{ $i }}"></i></span><span><span class="value d-block" style="font-size:1.15rem">{{ $v }}</span><span class="label">{{ $l }}</span></span></div></div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header p-0 px-2">
                <ul class="nav nav-tabs-line" data-remember-tab>
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#t-req" type="button">{{ __('Requirements') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-inq" type="button">{{ __('Interested Properties') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-fu" type="button">{{ __('Call / Follow-up History') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-visit" type="button">{{ __('Site Visits') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-buy" type="button">{{ __('Purchase History') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-leads" type="button">{{ __('Leads') }}</button></li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="t-req">
                    <div class="list-group list-group-flush">
                        @forelse($client->requirements as $r)
                            <a href="{{ route('admin.requirements.show', $r) }}" class="list-group-item list-group-item-action">
                                <div class="d-flex justify-content-between"><span><span class="code-pill">{{ $r->code }}</span> <span class="fw-600 ms-1">{{ $r->purposeLabel() }} · {{ $r->typeLabel() }}</span></span>{!! badge($r->status, $r->statusLabel()) !!}</div>
                                <div class="small text-muted">{{ $r->preferred_location ?: __('Any location') }} · {{ $r->budgetLabel() }} · {{ dt($r->created_at) }}</div>
                                <div class="small mt-1">{{ \Illuminate\Support\Str::limit($r->details, 180) }}</div>
                            </a>
                        @empty
                            <div class="text-center text-muted py-4 small">{{ __('No requirements recorded.') }}</div>
                        @endforelse
                    </div>
                </div>
                <div class="tab-pane fade" id="t-inq">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Property') }}</th><th>{{ __('Date & Time') }}</th><th>{{ __('Source') }}</th><th>{{ __('Received By') }}</th><th>{{ __('Interest') }}</th></tr></thead>
                        <tbody>
                        @forelse($client->inquiries as $i)
                            <tr>
                                <td class="td-main">@if(can_open($i->property))<a href="{{ route('admin.properties.show', $i->property) }}" class="fw-600">{{ optional($i->property)->title }}</a>@else<span class="fw-600">{{ optional($i->property)->title }}</span>@endif<div class="cell-sub">{{ optional($i->property)->code }} · {{ optional($i->property)->location }}</div></td>
                                <td data-label="{{ __('Date') }}" class="text-nowrap">{{ dt($i->inquiry_at, true) }}</td>
                                <td data-label="{{ __('Source') }}">{{ $i->sourceLabel() }}</td>
                                <td data-label="{{ __('Received By') }}">{{ optional($i->receiver)->name }}</td>
                                <td data-label="{{ __('Interest') }}">{!! badge($i->interest_status, $i->interestLabel()) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4 small">{{ __('No inquiries recorded.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade p-3" id="t-fu">
                    <ul class="timeline">
                        @forelse($client->followUps as $f)
                            <li>
                                <span class="dot {{ $f->status === 'completed' ? 'done' : ($f->isOverdue() ? 'late' : '') }}"></span>
                                <div class="d-flex justify-content-between gap-2">
                                    <span class="fw-600 small">{{ $f->methodLabel() }} · {{ dt($f->follow_up_at, true) }}</span>
                                    {!! badge($f->isOverdue() ? 'due' : $f->status, $f->isOverdue() ? __('Overdue') : $f->statusLabel()) !!}
                                </div>
                                @if($f->note)<div class="small">{{ $f->note }}</div>@endif
                                @if($f->outcome)<div class="small p-2 mt-1 rounded-2" style="background:#e5f6ee"><i class="bi bi-chat-left-text me-1"></i>{{ $f->outcome }}</div>@endif
                                <div class="small-xs text-muted">{{ optional($f->assignee)->name }} @if($f->completed_at) · {{ __('done') }} {{ dt($f->completed_at, true) }} {{ __('by') }} {{ optional($f->completer)->name }} @endif</div>
                            </li>
                        @empty
                            <li class="text-muted small">{{ __('No follow-ups yet.') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div class="tab-pane fade" id="t-visit">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Property') }}</th><th>{{ __('Visit Date') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Status') }}</th><th>{{ __('Feedback') }}</th></tr></thead>
                        <tbody>
                        @forelse($client->siteVisits as $v)
                            <tr>
                                <td class="td-main">{{ optional($v->property)->code }} · {{ optional($v->property)->title }}</td>
                                <td data-label="{{ __('Date') }}">{{ dt($v->visit_at, true) }}</td>
                                <td data-label="{{ __('Staff') }}">{{ optional($v->assignee)->name }}</td>
                                <td data-label="{{ __('Status') }}">{!! badge($v->status, $v->statusLabel()) !!}</td>
                                <td data-label="{{ __('Feedback') }}" class="small">{{ $v->feedback }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4 small">{{ __('No site visits.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-buy">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Property') }}</th><th>{{ __('Date') }}</th><th>{{ __('Agreed Price') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Due') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse($client->bookings as $b)
                            <tr>
                                <td class="td-main">@if(can_open($b))<a href="{{ route('admin.bookings.show', $b) }}" class="code-pill">{{ $b->code }}</a>@else<span class="code-pill">{{ $b->code }}</span>@endif</td>
                                <td data-label="{{ __('Property') }}">{{ optional($b->property)->title }}</td>
                                <td data-label="{{ __('Date') }}">{{ dt($b->booking_date) }}</td>
                                <td data-label="{{ __('Agreed Price') }}">{{ money($b->agreed_price) }}</td>
                                <td data-label="{{ __('Paid') }}">{{ money($b->paidTotal()) }}</td>
                                <td data-label="{{ __('Due') }}" class="{{ $b->dueAmount() > 0 ? 'text-danger fw-600' : '' }}">{{ money($b->dueAmount()) }}</td>
                                <td data-label="{{ __('Status') }}">{!! badge($b->sale_status === 'sold' ? 'sold' : $b->status, $b->sale_status === 'sold' ? $b->saleStatusLabel() : $b->statusLabel()) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4 small">{{ __('No purchases yet.') }}</td></tr>
                        @endforelse
                        @foreach($client->rentals as $r)
                            <tr><td class="td-main">@if(can_open($r))<a href="{{ route('admin.rentals.show', $r) }}" class="code-pill">{{ $r->code }}</a>@else<span class="code-pill">{{ $r->code }}</span>@endif</td><td colspan="2">{{ __('Rental') }}: {{ optional($r->property)->title }}</td><td colspan="3">{{ money($r->monthly_rent) }} / {{ __('month') }}</td><td>{!! badge($r->status, $r->statusLabel()) !!}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-leads">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Lead') }}</th><th>{{ __('Property') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Staff') }}</th></tr></thead>
                        <tbody>
                        @forelse($client->leads as $l)
                            <tr>
                                <td class="td-main">@if(can_open($l))<a href="{{ route('admin.leads.show', $l) }}" class="code-pill">{{ $l->code }}</a>@else<span class="code-pill">{{ $l->code }}</span>@endif</td>
                                <td data-label="{{ __('Property') }}">{{ optional($l->property)->title ?? '-' }}</td>
                                <td data-label="{{ __('Stage') }}">{!! badge($l->stage, $l->stageLabel()) !!}</td>
                                <td data-label="{{ __('Staff') }}">{{ optional($l->assignee)->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4 small">{{ __('No leads.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
