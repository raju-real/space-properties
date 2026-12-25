@extends('layouts.admin')
@section('title', __('Dashboard'))

@section('content')
@php $u = auth()->user(); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Welcome') }}, {{ $u->name }} 👋</h1>
        <div class="crumbs">{{ now()->format('l, d F Y') }} · {{ $u->roleLabel() }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($u->canAccess('requirements'))
            <a href="{{ route('admin.requirements.create') }}" class="btn btn-gold"><i class="bi bi-whatsapp me-1"></i>{{ __('New Requirement') }}</a>
        @endif
        @if($u->canAccess('inquiries'))
            <a href="{{ route('admin.inquiries.create') }}" class="btn btn-outline-primary"><i class="bi bi-telephone-inbound me-1"></i>{{ __('Log Inquiry') }}</a>
        @endif
        @if($u->canAccess('properties'))
            <a href="{{ route('admin.properties.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('Add Property') }}</a>
        @endif
    </div>
</div>

@if($backupWarning)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-shield-exclamation fs-5"></i>
        <div class="flex-grow-1">{{ $backupWarning }}</div>
        <a href="{{ route('admin.backups.index') }}" class="btn btn-sm btn-warning">{{ __('Backup now') }}</a>
    </div>
@endif

@php
    $tiles = [
        ['properties', __('Total Properties'), $stats['properties'], 'bi-buildings', 'ic-navy', route('admin.properties.index')],
        ['properties', __('Available'), $stats['available'], 'bi-check2-circle', 'ic-green', route('admin.properties.index', ['status' => 'available'])],
        ['properties', __('Sold'), $stats['sold'], 'bi-bag-check', 'ic-red', route('admin.properties.index', ['status' => 'sold'])],
        ['properties', __('Rented'), $stats['rented'], 'bi-key', 'ic-blue', route('admin.properties.index', ['status' => 'rented'])],
        ['clients', __('Total Clients'), $stats['clients'], 'bi-people', 'ic-purple', route('admin.clients.index')],
        ['leads', __('New Leads'), $stats['new_leads'], 'bi-funnel', 'ic-orange', route('admin.leads.index', ['stage' => 'new'])],
        ['followups', __("Today's Follow-ups"), $stats['today_followups'], 'bi-alarm', 'ic-gold', route('admin.follow-ups.index', ['tab' => 'today'])],
        ['site_visits', __('Upcoming Site Visits'), $stats['upcoming_visits'], 'bi-geo-alt', 'ic-teal', route('admin.site-visits.index')],
        ['requirements', __('Open Requirements'), $stats['open_requirements'], 'bi-whatsapp', 'ic-green', route('admin.requirements.index', ['status' => 'open_all'])],
        ['bookings', __('Total Bookings'), $stats['bookings'], 'bi-journal-check', 'ic-navy', route('admin.bookings.index')],
        ['accounts', __('Total Commission'), money($stats['total_commission']), 'bi-percent', 'ic-gold', route('admin.commissions.index')],
        ['inquiries', __('Inquiries this month'), $stats['inquiries_month'], 'bi-telephone-inbound', 'ic-blue', route('admin.inquiries.index', ['from' => now()->startOfMonth()->toDateString()])],
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach($tiles as [$module, $label, $value, $icon, $color, $link])
        @if($u->canAccess($module))
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ $link }}" class="card stat-card">
                    <span class="icon {{ $color }}"><i class="bi {{ $icon }}"></i></span>
                    <span class="min-w-0">
                        <span class="value d-block text-truncate">{{ $value }}</span>
                        <span class="label">{{ $label }}</span>
                    </span>
                </a>
            </div>
        @endif
    @endforeach
</div>

@if($stats['overdue_followups'] > 0 && $u->canAccess('followups'))
    <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div class="flex-grow-1">{{ __(':count follow-ups are overdue!', ['count' => $stats['overdue_followups']]) }}</div>
        <a href="{{ route('admin.follow-ups.index', ['tab' => 'overdue']) }}" class="btn btn-sm btn-danger">{{ __('View') }}</a>
    </div>
@endif

@if($calendar)
    @include('admin.calendar._dashboard')
@endif

@if($buildingStats)
    @include('admin.buildings._dashboard')
@endif

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-graph-up"></i>{{ __('Monthly Sales Report') }}</span>
                <span class="small text-muted">{{ __('Last 12 months') }}</span></div>
            <div class="card-body"><canvas id="salesChart" height="110"></canvas></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-funnel"></i>{{ __('Lead Pipeline') }}</span>
                @if($u->canAccess('leads'))<a href="{{ route('admin.leads.board') }}" class="small">{{ __('Board') }} →</a>@endif</div>
            <div class="card-body">
                @php $maxStage = max(1, $leadStages->max() ?? 1); @endphp
                @foreach(config('crm.lead_stages') as $key => $label)
                    <a href="{{ $u->canAccess('leads') ? route('admin.leads.index', ['stage' => $key]) : '#' }}" class="d-block mb-2 text-reset">
                        <div class="d-flex justify-content-between small mb-1"><span>{{ __($label) }}</span><span class="fw-600">{{ $leadStages[$key] ?? 0 }}</span></div>
                        <div class="progress" style="height:7px"><div class="progress-bar bg-{{ status_color($key) === 'purple' || status_color($key) === 'orange' || status_color($key) === 'teal' ? 'primary' : status_color($key) }}" style="width:{{ (($leadStages[$key] ?? 0) / $maxStage) * 100 }}%"></div></div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    @if($u->canAccess('followups'))
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-alarm"></i>{{ __("Today's & Pending Follow-ups") }}</span>
                <a href="{{ route('admin.follow-ups.index') }}" class="small">{{ __('View all') }} →</a></div>
            <div class="list-group list-group-flush">
                @forelse($todayFollowUps as $f)
                    <div class="list-group-item d-flex gap-3 align-items-start">
                        <span class="icon ic-{{ $f->isOverdue() ? 'red' : 'gold' }} rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px"><i class="bi bi-{{ $f->method === 'whatsapp' ? 'whatsapp' : ($f->method === 'meeting' ? 'people' : 'telephone') }}"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between gap-2">
                                @if(can_open($f->client))<a href="{{ route('admin.clients.show', $f->client) }}" class="fw-600 text-truncate">{{ optional($f->client)->name }}</a>@else<span class="fw-600 text-truncate">{{ optional($f->client)->name }}</span>@endif 
                                <span class="small {{ $f->isOverdue() ? 'text-danger fw-600' : 'text-muted' }} text-nowrap">{{ $f->follow_up_at->format('d M, h:i A') }}</span>
                            </div>
                            <div class="small text-muted text-truncate">{{ $f->note }}</div>
                            <div class="small-xs text-muted"><i class="bi bi-telephone"></i> {{ optional($f->client)->mobile }} @if($f->property) · {{ $f->property->code }} @endif · {{ optional($f->assignee)->name }}</div>
                        </div>
                    </div>
                @empty
                    @include('partials.empty', ['icon' => 'bi-emoji-smile', 'title' => __('All caught up!'), 'text' => __('No pending follow-ups for today.')])
                @endforelse
            </div>
        </div>
    </div>
    @endif

    @if($u->canAccess('requirements'))
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-whatsapp"></i>{{ __('Latest Open Requirements') }}</span>
                <a href="{{ route('admin.requirements.index') }}" class="small">{{ __('View all') }} →</a></div>
            <div class="list-group list-group-flush">
                @forelse($recentRequirements as $r)
                    <a href="{{ route('admin.requirements.show', $r) }}" class="list-group-item list-group-item-action">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="fw-600">{{ optional($r->client)->name }} <span class="code-pill ms-1">{{ $r->code }}</span></span>
                            {!! badge($r->priority, $r->priorityLabel()) !!}
                        </div>
                        <div class="small text-muted text-truncate">{{ $r->purposeLabel() }} · {{ $r->typeLabel() }} · {{ $r->preferred_location ?: __('Any location') }} · {{ $r->budgetLabel() }}</div>
                        @if($r->next_follow_up_at)<div class="small-xs {{ $r->next_follow_up_at->isPast() ? 'text-danger' : 'text-muted' }}"><i class="bi bi-alarm"></i> {{ __('Next follow-up') }}: {{ dt($r->next_follow_up_at, true) }}</div>@endif
                    </a>
                @empty
                    @include('partials.empty', ['icon' => 'bi-whatsapp', 'title' => __('No open requirements'), 'action' => route('admin.requirements.create'), 'actionLabel' => __('New Requirement')])
                @endforelse
            </div>
        </div>
    </div>
    @endif

    @if($u->canAccess('site_visits'))
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-geo-alt"></i>{{ __('Upcoming Site Visits') }}</span>
                <a href="{{ route('admin.site-visits.index') }}" class="small">{{ __('View all') }} →</a></div>
            <div class="list-group list-group-flush">
                @forelse($upcomingVisits as $v)
                    <div class="list-group-item d-flex justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="fw-600">{{ optional($v->client)->name }}</div>
                            <div class="small text-muted text-truncate">{{ optional($v->property)->code }} · {{ optional($v->property)->title }}</div>
                        </div>
                        <div class="text-end small text-nowrap">
                            <div class="fw-600">{{ $v->visit_at->format('d M') }}</div>
                            <div class="text-muted">{{ $v->visit_at->format('h:i A') }}</div>
                        </div>
                    </div>
                @empty
                    @include('partials.empty', ['icon' => 'bi-geo', 'title' => __('No upcoming visits')])
                @endforelse
            </div>
        </div>
    </div>
    @endif

    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><span class="title"><i class="bi bi-activity"></i>{{ __('Recent Activities') }}</span>
                @if($u->canAccess('logs'))<a href="{{ route('admin.logs.activity') }}" class="small">{{ __('View all') }} →</a>@endif</div>
            <div class="card-body">
                <ul class="timeline">
                    @forelse($activities as $a)
                        <li>
                            <span class="dot {{ str_contains($a->action, 'delete') || str_contains($a->action, 'fail') ? 'late' : (str_contains($a->action, 'create') ? 'done' : '') }}"></span>
                            <div class="small"><span class="fw-600">{{ optional($a->user)->name ?? __('System') }}</span> · {{ $a->description }}</div>
                            <div class="small-xs text-muted">{{ $a->created_at->diffForHumans() }}</div>
                        </li>
                    @empty
                        <li class="text-muted small">{{ __('No activity yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @if($expiringRentals->isNotEmpty())
    <div class="col-12">
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-calendar-x"></i>{{ __('Rental agreements expiring within 30 days') }}</span></div>
            <div class="table-responsive">
                <table class="table table-mobile">
                    <tbody>
                    @foreach($expiringRentals as $r)
                        <tr>
                            <td class="td-main">@if(can_open($r))<a href="{{ route('admin.rentals.show', $r) }}" class="fw-600">{{ $r->code }}</a>@else<span class="fw-600">{{ $r->code }}</span>@endif  · {{ optional($r->property)->title }}</td>
                            <td data-label="{{ __('Tenant') }}">{{ optional($r->tenant)->name }}</td>
                            <td data-label="{{ __('Expiry') }}" class="{{ $r->isExpired() ? 'text-danger fw-600' : '' }}">{{ dt($r->end_date) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
    (function () {
        const data = @json($chart);
        new Chart(document.getElementById('salesChart'), {
            data: {
                labels: data.labels,
                datasets: [
                    { type: 'bar', label: {!! json_encode(__('Sales value (৳)')) !!}, data: data.value, backgroundColor: 'rgba(15,42,74,.85)', borderRadius: 6, yAxisID: 'y' },
                    { type: 'line', label: {!! json_encode(__('Bookings')) !!}, data: data.bookings, borderColor: '#c9a227', backgroundColor: '#c9a227', tension: .35, yAxisID: 'y1' },
                    { type: 'line', label: {!! json_encode(__('Properties sold')) !!}, data: data.sales, borderColor: '#12805c', backgroundColor: '#12805c', tension: .35, yAxisID: 'y1' },
                ]
            },
            options: {
                responsive: true, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#eef1f5' }, ticks: { callback: v => v >= 10000000 ? (v / 10000000) + ' Cr' : (v >= 100000 ? (v / 100000) + ' L' : v) } },
                    y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    })();
</script>
@endpush
