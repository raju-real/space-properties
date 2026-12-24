@extends('layouts.admin')
@section('title', $tenant->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $tenant->name }} <span class="code-pill fs-6 align-middle">{{ $tenant->code }}</span> @unless($tenant->is_active)<span class="badge badge-soft-secondary">{{ __('Inactive') }}</span>@endunless</h1>
        <div class="crumbs"><a href="{{ route('admin.tenants.index') }}">{{ __('Tenants') }}</a> / {{ $tenant->name }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($tenant->whatsappLink())<a href="{{ $tenant->whatsappLink() }}" target="_blank" class="btn btn-whatsapp"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif
        <a href="{{ route('admin.leases.create', ['tenant_id' => $tenant->unique_id]) }}" class="btn btn-light"><i class="bi bi-key me-1"></i>{{ __('New agreement') }}</a>
        <a href="{{ route('admin.tenants.edit', $tenant) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.tenants.destroy', $tenant), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-door-open"></i></span><span><span class="value d-block">{{ $tenant->leases->where('status', 'active')->count() }}</span><span class="label">{{ __('Running agreements') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-cash"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($tenant->leases->where('status', 'active')->sum('total_rent')) }}</span><span class="label">{{ __('Rent / month') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($paidTotal) }}</span><span class="label">{{ __('Total paid') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-exclamation-diamond"></i></span><span><span class="value d-block {{ $due > 0 ? 'text-danger' : '' }}" style="font-size:1.1rem">{{ money($due) }}</span><span class="label">{{ __('Total due') }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-person-vcard"></i>{{ __('Tenant information') }}</span></div>
            <div class="card-body">
                <dl class="detail-list">
                    <dt>{{ __('Mobile') }}</dt><dd><a href="tel:{{ $tenant->mobile }}">{{ $tenant->mobile }}</a>@if($tenant->alt_mobile) · <a href="tel:{{ $tenant->alt_mobile }}">{{ $tenant->alt_mobile }}</a>@endif</dd>
                    <dt>{{ __('NID') }}</dt><dd>{{ $tenant->nid ?: '-' }}</dd>
                    <dt>{{ __('Email') }}</dt><dd>{{ $tenant->email ?: '-' }}</dd>
                    <dt>{{ __('Occupation') }}</dt><dd>{{ $tenant->occupation ?: '-' }}</dd>
                    <dt>{{ __('Family members') }}</dt><dd>{{ $tenant->family_members ?? '-' }}</dd>
                    <dt>{{ __('Present address') }}</dt><dd>{{ $tenant->present_address ?: '-' }}</dd>
                    <dt>{{ __('Permanent address') }}</dt><dd>{{ $tenant->permanent_address ?: '-' }}</dd>
                </dl>
                @if($tenant->notes)<div class="small text-muted mt-2" style="white-space:pre-line">{{ $tenant->notes }}</div>@endif
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-telephone-plus"></i>{{ __('Emergency contact') }}</span></div>
            <div class="card-body">
                @if($tenant->emergency_name || $tenant->emergency_mobile)
                    <div class="fw-600">{{ $tenant->emergency_name }} @if($tenant->emergency_relation)<span class="text-muted fw-normal">({{ $tenant->emergency_relation }})</span>@endif</div>
                    @if($tenant->emergency_mobile)<a href="tel:{{ $tenant->emergency_mobile }}"><i class="bi bi-telephone me-1"></i>{{ $tenant->emergency_mobile }}</a>@endif
                @else<span class="text-muted small">{{ __('Not given.') }}</span>@endif
            </div>
        </div>
        @include('partials.documents', ['documents' => $tenant->documents, 'owner' => $tenant, 'ownerType' => 'tenant'])
    </div>

    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-file-earmark-text"></i>{{ __('Rent agreements') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Agreement') }}</th><th>{{ __('Unit') }}</th><th>{{ __('Period') }}</th><th>{{ __('Rent') }}</th><th>{{ __('Status') }}</th></tr></thead>
                <tbody>
                @forelse($tenant->leases as $l)
                    <tr>
                        <td class="td-main"><a href="{{ route('admin.leases.show', $l) }}" class="code-pill">{{ $l->code }}</a></td>
                        <td>{{ optional($l->unit)->name }}<div class="cell-sub">{{ optional($l->building)->name ?? optional(optional($l->unit)->building)->name }}</div></td>
                        <td class="small text-nowrap">{{ dt($l->start_date) }} → {{ $l->status === 'ended' ? dt($l->ended_on) : ($l->end_date ? dt($l->end_date) : __('Open')) }}</td>
                        <td class="fw-600 text-nowrap">{{ money($l->total_rent) }}</td>
                        <td>{!! badge($l->status, $l->statusLabel()) !!}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted small py-4">{{ __('No agreement yet.') }} <a href="{{ route('admin.leases.create', ['tenant_id' => $tenant->unique_id]) }}">{{ __('Make one') }}</a></td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-receipt"></i>{{ __('Monthly bills') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Month') }}</th><th>{{ __('Unit') }}</th><th class="text-end">{{ __('Bill') }}</th><th class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($bills as $b)
                    <tr>
                        <td class="td-main fw-600 text-nowrap">{{ $b->monthLabel() }}</td>
                        <td>{{ optional($b->unit)->name }}</td>
                        <td class="text-end text-nowrap">{{ money($b->amount) }}</td>
                        <td class="text-end text-nowrap">{{ money($b->paid) }}</td>
                        <td class="text-end text-nowrap {{ $b->due() > 0 ? 'text-danger fw-600' : 'text-muted' }}">{{ money($b->due()) }}</td>
                        <td>{!! badge($b->status, $b->statusLabel()) !!}</td>
                        <td class="text-end"><a href="{{ route('admin.bills.print', $b) }}" target="_blank" class="btn btn-sm btn-icon btn-light" title="{{ __('Print bill') }}"><i class="bi bi-printer"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted small py-4">{{ __('No bills yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-cash-stack"></i>{{ __('Payments') }}</span></div>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Receipt') }}</th><th>{{ __('For month') }}</th><th>{{ __('Method') }}</th><th class="text-end">{{ __('Amount') }}</th></tr></thead>
                <tbody>
                @forelse($tenant->collections as $c)
                    <tr>
                        <td class="td-main text-nowrap">{{ dt($c->paid_at) }}</td>
                        <td><a href="{{ route('admin.collection.receipt', $c->receipt_no) }}" target="_blank" class="code-pill">{{ $c->receipt_no }}</a></td>
                        <td>{{ $c->bill ? $c->bill->monthLabel() : '' }}</td>
                        <td>{{ $c->methodLabel() }}</td>
                        <td class="text-end fw-600 text-nowrap">{{ money($c->amount) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted small py-4">{{ __('No payments yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endsection
