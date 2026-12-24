@extends('layouts.admin')
@section('title', __('Search'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Search results') }}</h1>
        <div class="crumbs">{{ $q !== '' ? __('for') . ' "' . $q . '"' : __('Type at least 2 characters') }}</div>
    </div>
</div>
<form method="GET" class="filter-bar"><div class="input-group"><input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Search property, client name, mobile, ID...') }}" autofocus><button class="btn btn-primary"><i class="bi bi-search"></i></button></div></form>

@php $total = collect($results)->sum(fn ($r) => $r->count()); @endphp
@if($q !== '' && $total === 0)
    <div class="card">@include('partials.empty', ['icon' => 'bi-search', 'title' => __('Nothing found'), 'text' => __('Try a mobile number, property ID (PRP-...), client name or location.')])</div>
@endif

<div class="row g-3">
    @if($results['properties']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-house"></i>{{ __('Properties') }}</span><a href="{{ route('admin.properties.index', ['q' => $q]) }}" class="small">{{ __('All') }} →</a></div>
        <ul class="list-group list-group-flush">
            @foreach($results['properties'] as $p)
                <li class="list-group-item d-flex gap-2 align-items-center"><img src="{{ $p->coverUrl() }}" class="thumb" alt="">
                    <div class="min-w-0 flex-grow-1"><a href="{{ route('admin.properties.show', $p) }}" class="fw-600">{{ $p->title }}</a><div class="cell-sub">{{ $p->code }} · {{ $p->location }} · {{ money($p->price) }}</div></div>{!! badge($p->status, $p->statusLabel()) !!}</li>
            @endforeach
        </ul>
    </div></div>
    @endif
    @if($results['clients']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-people"></i>{{ __('Clients') }}</span><a href="{{ route('admin.clients.index', ['q' => $q]) }}" class="small">{{ __('All') }} →</a></div>
        <ul class="list-group list-group-flush">
            @foreach($results['clients'] as $c)
                <li class="list-group-item d-flex justify-content-between"><div><a href="{{ route('admin.clients.show', $c) }}" class="fw-600">{{ $c->name }}</a><div class="cell-sub">{{ $c->code }} · {{ $c->mobile }}</div></div><span class="small text-muted">{{ $c->typeLabel() }}</span></li>
            @endforeach
        </ul>
    </div></div>
    @endif
    @if($results['requirements']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-clipboard-check"></i>{{ __('Requirements') }}</span></div>
        <ul class="list-group list-group-flush">
            @foreach($results['requirements'] as $r)
                <li class="list-group-item d-flex justify-content-between"><div><a href="{{ route('admin.requirements.show', $r) }}" class="fw-600">{{ $r->code }}</a> · {{ optional($r->client)->name }}<div class="cell-sub">{{ $r->typeLabel() }} · {{ $r->preferred_location }} · {{ $r->budgetLabel() }}</div></div>{!! badge($r->status, $r->statusLabel()) !!}</li>
            @endforeach
        </ul>
    </div></div>
    @endif
    @if($results['leads']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-funnel"></i>{{ __('Leads') }}</span></div>
        <ul class="list-group list-group-flush">
            @foreach($results['leads'] as $l)
                <li class="list-group-item d-flex justify-content-between"><div><a href="{{ route('admin.leads.show', $l) }}" class="fw-600">{{ $l->code }}</a> · {{ optional($l->client)->name }}<div class="cell-sub">{{ optional($l->client)->mobile }}</div></div>{!! badge($l->stage, $l->stageLabel()) !!}</li>
            @endforeach
        </ul>
    </div></div>
    @endif
    @if($results['tenants']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-person-vcard"></i>{{ __('Tenants') }}</span><a href="{{ route('admin.tenants.index', ['q' => $q]) }}" class="small">{{ __('All') }} →</a></div>
        <ul class="list-group list-group-flush">
            @foreach($results['tenants'] as $t)
                <li class="list-group-item d-flex justify-content-between gap-2"><div><a href="{{ route('admin.tenants.show', $t) }}" class="fw-600">{{ $t->name }}</a><div class="cell-sub">{{ $t->code }} · {{ $t->mobile }}</div></div>
                    <span class="small text-muted text-end">@foreach($t->activeLeases as $l){{ optional($l->unit)->name }}, {{ optional($l->building)->name }}<br>@endforeach</span></li>
            @endforeach
        </ul>
    </div></div>
    @endif
    @if($results['buildings']->count())
    <div class="col-lg-6"><div class="card h-100">
        <div class="card-header"><span class="title"><i class="bi bi-building"></i>{{ __('Buildings') }}</span><a href="{{ route('admin.buildings.index', ['q' => $q]) }}" class="small">{{ __('All') }} →</a></div>
        <ul class="list-group list-group-flush">
            @foreach($results['buildings'] as $b)
                <li class="list-group-item d-flex justify-content-between"><div><a href="{{ route('admin.buildings.show', $b) }}" class="fw-600">{{ $b->name }}</a><div class="cell-sub">{{ $b->code }} · {{ $b->location }}</div></div><span class="small text-muted">{{ $b->units_count }} {{ __('units') }}</span></li>
            @endforeach
        </ul>
    </div></div>
    @endif
</div>
@endsection
