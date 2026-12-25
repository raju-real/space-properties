@extends('layouts.admin')
@section('title', $user->name)

@section('content')
@php $canManage = in_array(auth()->user()->role, ['super_admin', 'manager'], true) && (! $user->isSuperAdmin() || auth()->user()->isSuperAdmin()); $p = $performance; @endphp
<div class="page-head">
    <div class="d-flex gap-3 align-items-center">
        @if($user->photoUrl())<img src="{{ $user->photoUrl() }}" class="avatar avatar-lg" alt="">@else<span class="avatar avatar-lg avatar-gold">{{ $user->initials() }}</span>@endif
        <div>
            <h1 class="mb-1">{{ $user->name }} @if(! $user->is_active)<span class="badge badge-soft-secondary">{{ __('Inactive') }}</span>@endif</h1>
            <div class="crumbs"><span class="code-pill">{{ $user->staff_id }}</span> · {{ $user->roleLabel() }}@if($user->designation) · {{ $user->designation }}@endif</div>
        </div>
    </div>
    @if($canManage)<a href="{{ route('admin.staff.edit', $user) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>@endif
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-person-vcard"></i>{{ __('Profile') }}</span></div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>{{ __('Username') }}</dt><dd>{{ $user->username }}</dd>
                    <dt>{{ __('Mobile') }}</dt><dd>@if($user->phone)<a href="tel:{{ $user->phone }}">{{ $user->phone }}</a>@else - @endif</dd>
                    <dt>{{ __('Email') }}</dt><dd>{{ $user->email ?: '-' }}</dd>
                    <dt>{{ __('Joining Date') }}</dt><dd>{{ $user->joining_date ? dt($user->joining_date) : '-' }}</dd>
                    <dt>{{ __('Address') }}</dt><dd>{{ $user->address ?: '-' }}</dd>
                    <dt>{{ __('Last login') }}</dt><dd>{{ $user->last_login_at ? dt($user->last_login_at, true) : __('Never') }}</dd>
                    <dt>{{ __('Assigned clients') }}</dt><dd>{{ $user->assigned_clients_count }}</dd>
                    <dt>{{ __('Assigned properties') }}</dt><dd>{{ $user->assigned_properties_count }}</dd>
                    <dt>{{ __('Assigned leads') }}</dt><dd>{{ $user->assigned_leads_count }}</dd>
                </dl>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-box-arrow-in-right"></i>{{ __('Recent logins') }}</span></div>
            <ul class="list-group list-group-flush small">
                @forelse($logins as $l)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ dt($l->logged_in_at, true) }}</span><span class="text-muted">{{ $l->ip_address }}</span></li>
                @empty
                    <li class="list-group-item text-muted">{{ __('No logins yet.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header flex-wrap gap-2"><span class="title"><i class="bi bi-graph-up"></i>{{ __('Performance') }}</span>
                <form class="d-flex gap-2" method="GET">
                    <input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control form-control-sm">
                    <input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control form-control-sm">
                    <button title="{{ __('Filter') }}" aria-label="{{ __('Filter') }}" class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i></button>
                </form>
            </div>
            <div class="card-body">
                <div class="row g-2 text-center">
                    @foreach([
                        [__('Inquiries received'), $p['inquiries']], [__('New leads'), $p['leads']], [__('Leads won'), $p['leads_won']], [__('Leads lost'), $p['leads_lost']],
                        [__('Follow-ups done'), $p['followups_done']], [__('Pending follow-ups'), $p['followups_pending']], [__('Overdue follow-ups'), $p['followups_overdue']], [__('Site visits done'), $p['visits']],
                        [__('Bookings'), $p['bookings']], [__('Sales'), $p['sales']], [__('Sales value'), money($p['sales_value'])], [__('Commission earned'), money($p['commission'])],
                    ] as [$label, $value])
                        <div class="col-6 col-md-3"><div class="p-2 rounded-3 h-100" style="background:var(--spm-bg)"><div class="fw-bold fs-5">{{ $value }}</div><div class="small text-muted">{{ $label }}</div></div></div>
                    @endforeach
                </div>
                <div class="small text-muted mt-2">{{ __('Commission paid') }}: {{ money($p['commission_paid']) }} · {{ __('Due') }}: {{ money(max(0, $p['commission'] - $p['commission_paid'])) }}</div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-bookmark-check"></i>{{ __('Sales / bookings') }}</span>@if(auth()->user()->canAccess('reports'))<a href="{{ route('admin.reports.show', ['staff']) }}" class="small">{{ __('Staff report') }} →</a>@endif</div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Client') }}</th><th>{{ __('Property') }}</th><th>{{ __('Price') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse($sales as $b)
                    <tr><td class="td-main">@if(can_open($b))<a href="{{ route('admin.bookings.show', $b) }}" class="code-pill">{{ $b->code }}</a>@else<span class="code-pill">{{ $b->code }}</span>@endif <div class="cell-sub">{{ dt($b->booking_date) }}</div></td>
                        <td data-label="{{ __('Client') }}">{{ optional($b->client)->name }}</td><td data-label="{{ __('Property') }}">{{ optional($b->property)->code }}</td>
                        <td data-label="{{ __('Price') }}">{{ money($b->agreed_price) }}</td><td data-label="{{ __('Status') }}">{!! badge($b->sale_status === 'sold' ? 'sold' : $b->status, $b->sale_status === 'sold' ? $b->saleStatusLabel() : $b->statusLabel()) !!}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted small py-3">{{ __('No bookings yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><span class="title"><i class="bi bi-people"></i>{{ __('Assigned clients') }}</span><a href="{{ route('admin.clients.index', ['assigned_to' => $user->unique_id]) }}" class="small">{{ __('All') }} →</a></div>
                    <ul class="list-group list-group-flush small">
                        @forelse($clients as $c)<li class="list-group-item">@if(can_open($c))<a href="{{ route('admin.clients.show', $c) }}">{{ $c->name }}</a>@else<span>{{ $c->name }}</span>@endif  <span class="text-muted">· {{ $c->mobile }}</span></li>
                        @empty<li class="list-group-item text-muted">{{ __('None') }}</li>@endforelse
                    </ul>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header"><span class="title"><i class="bi bi-house"></i>{{ __('Assigned properties') }}</span><a href="{{ route('admin.properties.index', ['assigned_to' => $user->unique_id]) }}" class="small">{{ __('All') }} →</a></div>
                    <ul class="list-group list-group-flush small">
                        @forelse($properties as $pr)<li class="list-group-item">@if(can_open($pr))<a href="{{ route('admin.properties.show', $pr) }}">{{ $pr->code }}</a>@else<span>{{ $pr->code }}</span>@endif  <span class="text-muted">· {{ \Illuminate\Support\Str::limit($pr->title, 40) }}</span></li>
                        @empty<li class="list-group-item text-muted">{{ __('None') }}</li>@endforelse
                    </ul>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><span class="title"><i class="bi bi-percent"></i>{{ __('Staff commission') }}</span></div>
            <ul class="list-group list-group-flush small">
                @forelse($commissions as $c)
                    <li class="list-group-item d-flex justify-content-between"><span>{{ dt($c->date) }} · {{ optional($c->property)->code }}</span><span>{{ money($c->amount) }} {!! badge($c->status, $c->statusLabel()) !!}</span></li>
                @empty
                    <li class="list-group-item text-muted">{{ __('No staff commission recorded.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
