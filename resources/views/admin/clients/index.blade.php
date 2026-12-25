@extends('layouts.admin')
@section('title', __('Clients'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Clients & Buyers') }}</h1>
        <div class="crumbs">{{ __('Buyers, sellers, landlords and tenants') }}</div>
    </div>
    <a href="{{ route('admin.clients.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>{{ __('Add Client') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search name, mobile, WhatsApp, ID...') }}"></div>
        <div class="col-6 col-md-3 col-lg">
            <select name="type" class="form-select"><option value="">{{ __('All types') }}</option>
                @foreach(opts('client_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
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
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control" title="{{ __('Registered from') }}"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control" title="{{ __('Registered to') }}"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr>
                <th>{!! sort_link('name', __('Client')) !!}</th>
                <th>{{ __('Mobile / WhatsApp') }}</th>
                <th>{!! sort_link('type', __('Type')) !!}</th>
                <th>{!! sort_link('budget_max', __('Budget')) !!}</th>
                <th>{{ __('Preferred') }}</th>
                <th>{{ __('Activity') }}</th>
                <th>{{ __('Assigned') }}</th>
                <th>{!! sort_link('registered_at', __('Registered')) !!}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($clients as $c)
                <tr>
                    <td class="td-main">
                        <a href="{{ route('admin.clients.show', $c) }}" class="cell-title">{{ $c->name }}</a>
                        <div><span class="code-pill">{{ $c->code }}</span> @if($c->source)<span class="cell-sub">{{ $c->sourceLabel() }}</span>@endif</div>
                    </td>
                    <td data-label="{{ __('Mobile') }}" class="text-nowrap">
                        <a href="tel:{{ $c->mobile }}"><i class="bi bi-telephone"></i> {{ $c->mobile }}</a>
                        @if($c->whatsappLink())<a href="{{ $c->whatsappLink() }}" target="_blank" class="text-success ms-1" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                    </td>
                    <td data-label="{{ __('Type') }}">{!! badge($c->type === 'buyer' ? 'confirmed' : ($c->type === 'seller' ? 'pending' : 'in_progress'), $c->typeLabel()) !!}</td>
                    <td data-label="{{ __('Budget') }}" class="small text-nowrap">{{ $c->budgetLabel() }}</td>
                    <td data-label="{{ __('Preferred') }}" class="small">{{ $c->preferred_property_type ? opt_label('property_types', $c->preferred_property_type) : '' }} {{ $c->preferred_location }}</td>
                    <td data-label="{{ __('Activity') }}" class="small text-nowrap">
                        <span title="{{ __('Inquiries') }}"><i class="bi bi-telephone-inbound"></i> {{ $c->inquiries_count }}</span>
                        <span class="ms-2" title="{{ __('Requirements') }}"><i class="bi bi-whatsapp"></i> {{ $c->requirements_count }}</span>
                        <span class="ms-2" title="{{ __('Bookings') }}"><i class="bi bi-journal-check"></i> {{ $c->bookings_count }}</span>
                    </td>
                    <td data-label="{{ __('Assigned') }}" class="small">{{ optional($c->assignee)->name }}</td>
                    <td data-label="{{ __('Registered') }}" class="small text-nowrap">{{ dt($c->registered_at) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        @if(auth()->user()->canAccess('requirements'))<a href="{{ route('admin.requirements.create', ['client_id' => $c->unique_id]) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Add requirement') }}" data-bs-toggle="tooltip"><i class="bi bi-plus-square"></i></a>@endif
                        <a href="{{ route('admin.clients.edit', $c) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.clients.destroy', $c)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">@include('partials.empty', ['icon' => 'bi-people', 'action' => route('admin.clients.create'), 'actionLabel' => __('Add Client')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $clients])
</div>
@endsection
