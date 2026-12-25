@extends('layouts.admin')
@section('title', $rental->code)

@section('content')
@php $p = $rental->property; $t = $rental->tenant; $collected = $rental->payments->sum('amount'); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Rental') }} <span class="code-pill fs-6 align-middle">{{ $rental->code }}</span> {!! badge($rental->status, $rental->statusLabel()) !!}
            @if($rental->isExpired())<span class="badge badge-soft-danger">{{ __('Agreement expired') }}</span>@elseif($rental->isExpiringSoon())<span class="badge badge-soft-warning">{{ __('Expiring soon') }}</span>@endif</h1>
        <div class="crumbs"><a href="{{ route('admin.rentals.index') }}">{{ __('Rentals') }}</a> / {{ $rental->code }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.rentals.edit', $rental) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @if($rental->status === 'active')
            <form method="POST" action="{{ route('admin.rentals.end', $rental) }}" data-confirm="{{ __('End this rental? The property will become vacant.') }}">@csrf @method('PATCH')
                <button class="btn btn-outline-secondary"><i class="bi bi-box-arrow-right me-1"></i>{{ __('End rental') }}</button></form>
        @endif
        @include('partials.delete', ['action' => route('admin.rentals.destroy', $rental), 'small' => false])
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-cash"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($rental->monthly_rent) }}</span><span class="label">{{ __('Monthly Rent') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-safe"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($rental->security_deposit) }}</span><span class="label">{{ __('Security Deposit') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-green"><i class="bi bi-cash-stack"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ money($collected) }}</span><span class="label">{{ __('Total Rent Collected') }}</span></span></div></div>
    <div class="col-6 col-lg-3"><div class="card stat-card"><span class="icon ic-red"><i class="bi bi-calendar-x"></i></span><span><span class="value d-block" style="font-size:1.1rem">{{ $rental->end_date ? dt($rental->end_date) : __('Open') }}</span><span class="label">{{ __('Agreement Expiry') }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-house"></i>{{ __('Property & Owner') }}</span></div>
            <div class="card-body">
                @if($p)
                <div class="d-flex gap-2 mb-2">@include('partials.property-thumb', ['p' => $p, 'class' => 'thumb'])<div>@if(can_open($p))<a href="{{ route('admin.properties.show', $p) }}" class="fw-600">{{ $p->title }}</a>@else<span class="fw-600">{{ $p->title }}</span>@endif <div class="cell-sub">{{ $p->code }} · {{ $p->location }}</div></div></div>
                <dl class="detail-list">
                    <dt>{{ __('Owner') }}</dt><dd>{{ $p->owner_name ?: '-' }}</dd>
                    <dt>{{ __('Owner Mobile') }}</dt><dd>@if($p->owner_mobile)<a href="tel:{{ $p->owner_mobile }}">{{ $p->owner_mobile }}</a>@else - @endif</dd>
                </dl>
                @endif
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-person"></i>{{ __('Tenant') }}</span></div>
            <div class="card-body">
                @if($t)
                <dl class="detail-list">
                    <dt>{{ __('Name') }}</dt><dd>@if(can_open($t))<a href="{{ route('admin.clients.show', $t) }}">{{ $t->name }}</a>@else<span>{{ $t->name }}</span>@endif  <span class="cell-sub">{{ $t->code }}</span></dd>
                    <dt>{{ __('Mobile') }}</dt><dd><a href="tel:{{ $t->mobile }}">{{ $t->mobile }}</a> @if($t->whatsappLink())<a href="{{ $t->whatsappLink() }}" target="_blank" class="text-success ms-1"><i class="bi bi-whatsapp"></i></a>@endif</dd>
                    <dt>{{ __('Agreement') }}</dt><dd>{{ dt($rental->start_date) }} → {{ $rental->end_date ? dt($rental->end_date) : __('Open') }}</dd>
                    <dt>{{ __('Rent due day') }}</dt><dd>{{ $rental->rent_due_day }}</dd>
                </dl>
                @endif
                @if($rental->notes)<div class="small text-muted mt-2" style="white-space:pre-line">{{ $rental->notes }}</div>@endif
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-calendar3"></i>{{ __('Last 12 months') }}</span></div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($months as $m)
                        @php $cls = ! $m['active'] ? 'secondary' : ($m['paid'] >= $rental->monthly_rent ? 'success' : ($m['paid'] > 0 ? 'warning' : 'danger')); @endphp
                        <div class="col-4 col-md-3"><div class="rounded-3 p-2 text-center badge-soft-{{ $cls }}" style="font-size:.78rem">
                            <div class="fw-600">{{ $m['label'] }}</div><div>{{ $m['active'] ? ($m['paid'] > 0 ? money($m['paid']) : __('Unpaid')) : '—' }}</div></div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-cash-coin"></i>{{ __('Collect rent') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.rentals.payments.store', $rental) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-6 col-md-3"><label class="form-label">{{ __('Month') }} <span class="req">*</span></label><input placeholder="{{ __('Select month') }}" type="month" name="month" value="{{ old('month', now()->format('Y-m')) }}" class="form-control" required></div>
                    @include('partials.field', ['name' => 'amount', 'label' => __('Amount'), 'type' => 'number', 'value' => $rental->monthly_rent, 'required' => true, 'col' => 'col-6 col-md-3'])
                    @include('partials.field', ['name' => 'paid_at', 'label' => __('Paid on'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-6 col-md-3'])
                    @include('partials.field', ['name' => 'method', 'label' => __('Method'), 'type' => 'select', 'options' => opts('payment_methods'), 'value' => 'cash', 'empty' => false, 'col' => 'col-6 col-md-3'])
                    @include('partials.field', ['name' => 'note', 'label' => __('Note'), 'col' => 'col-md-9'])
                    <div class="col-md-3"><button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button></div>
                </form>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-list-check"></i>{{ __('Rent payment history') }}</span></div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Month') }}</th><th>{{ __('Paid on') }}</th><th>{{ __('Method') }}</th><th>{{ __('Note') }}</th><th class="text-end">{{ __('Amount') }}</th><th></th></tr></thead>
                <tbody>
                @forelse($rental->payments as $rp)
                    <tr>
                        <td class="td-main">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $rp->month)->format('M Y') }}</td>
                        <td data-label="{{ __('Paid on') }}">{{ dt($rp->paid_at) }}</td>
                        <td data-label="{{ __('Method') }}">{{ $rp->methodLabel() }}</td>
                        <td data-label="{{ __('Note') }}" class="small">{{ $rp->note }}</td>
                        <td data-label="{{ __('Amount') }}" class="text-end fw-600">{{ money($rp->amount) }}</td>
                        <td class="td-actions text-end">@include('partials.delete', ['action' => route('admin.rentals.payments.destroy', $rp), 'confirm' => __('Delete this rent payment?')])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted small py-4">{{ __('No rent collected yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-tools"></i>{{ __('Maintenance') }}</span><a href="{{ route('admin.maintenance.index', ['property_id' => uid($rental->property)]) }}" class="small">{{ __('All for this property') }} →</a></div>
            <div class="card-body border-bottom">
                <form method="POST" action="{{ route('admin.maintenance.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ uid($rental->property) }}"><input type="hidden" name="rental_id" value="{{ $rental->unique_id }}">
                    @include('partials.field', ['name' => 'title', 'label' => __('Work / issue'), 'required' => true, 'col' => 'col-md-4', 'id' => 'm_title'])
                    @include('partials.field', ['name' => 'date', 'label' => __('Date'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-6 col-md-3', 'id' => 'm_date'])
                    @include('partials.field', ['name' => 'cost', 'label' => __('Cost'), 'type' => 'number', 'col' => 'col-6 col-md-2', 'id' => 'm_cost'])
                    @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => opts('maintenance_statuses'), 'value' => 'pending', 'empty' => false, 'col' => 'col-6 col-md-3', 'id' => 'm_status'])
                    @include('partials.field', ['name' => 'vendor', 'label' => __('Vendor / mistri'), 'col' => 'col-6 col-md-9', 'id' => 'm_vendor'])
                    <div class="col-md-3"><button class="btn btn-outline-primary w-100">{{ __('Add') }}</button></div>
                </form>
            </div>
            <ul class="list-group list-group-flush">
                @forelse($rental->maintenance as $m)
                    <li class="list-group-item d-flex justify-content-between gap-2"><div><span class="fw-600">{{ $m->title }}</span> {!! badge($m->status, $m->statusLabel()) !!}<div class="cell-sub">{{ dt($m->date) }} @if($m->vendor)· {{ $m->vendor }}@endif</div></div><span class="fw-600 text-nowrap">{{ money($m->cost) }}</span></li>
                @empty
                    <li class="list-group-item text-muted small text-center py-3">{{ __('No maintenance records.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
