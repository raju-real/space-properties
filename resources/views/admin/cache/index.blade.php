@extends('layouts.admin')
@section('title', __('Data Cache'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Data Cache') }}</h1>
        <div class="crumbs">{{ __('Pages read saved copies of the data, refreshed automatically whenever a record changes.') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="POST" action="{{ route('admin.cache.refresh') }}">@csrf
            <button class="btn btn-primary" data-loading="..."><i class="bi bi-arrow-clockwise me-1"></i>{{ __('Refresh all data') }}</button></form>
        <form method="POST" action="{{ route('admin.cache.clear') }}" data-confirm="{{ __('Clear the whole cache? The next page loads will be a little slower while it rebuilds.') }}">@csrf
            <button class="btn btn-outline-danger" data-loading="..."><i class="bi bi-trash3 me-1"></i>{{ __('Clear whole cache') }}</button></form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">{{ __('Status') }}</div>
            <div class="fs-5 fw-bold {{ $enabled ? 'text-success' : 'text-danger' }}"><i class="bi bi-{{ $enabled ? 'lightning-charge-fill' : 'pause-circle' }} me-1"></i>{{ $enabled ? __('On') : __('Off') }}</div>
            <form method="POST" action="{{ route('admin.cache.toggle') }}" class="mt-2" data-confirm="{{ $enabled ? __('Switch the data cache off?') : __('Switch the data cache on?') }}">@csrf @method('PATCH')
                <button class="btn btn-sm {{ $enabled ? 'btn-outline-secondary' : 'btn-success' }}">{{ $enabled ? __('Switch off') : __('Switch on') }}</button></form>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">{{ __('Cache driver') }}</div>
            <div class="fs-5 fw-bold text-uppercase">{{ $driver }}</div>
            <div class="small text-muted mt-1">{{ __('Change CACHE_DRIVER in the .env file (file, database, redis, memcached). No code change is needed.') }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">{{ __('Keep entries for') }}</div>
            <div class="fs-5 fw-bold">{{ round($ttl / 3600, 1) }} {{ __('hours') }}</div>
            <div class="small text-muted mt-1">{{ __('Changed records are refreshed at once; this is only the maximum age.') }}</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card h-100"><div class="card-body">
            <div class="small text-muted">{{ __('Cache size') }}</div>
            @if($fileStats)
                <div class="fs-5 fw-bold">{{ human_size($fileStats['bytes']) }}</div>
                <div class="small text-muted">{{ number_format($fileStats['count']) }} {{ __('files') }}</div>
                <form method="POST" action="{{ route('admin.cache.prune') }}" class="mt-1">@csrf
                    <button class="btn btn-sm btn-light"><i class="bi bi-scissors me-1"></i>{{ __('Remove expired files') }}</button></form>
            @else
                <div class="fs-6 fw-bold">{{ __('Managed by the cache server') }}</div>
            @endif
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="title"><i class="bi bi-database"></i>{{ __('Cached data') }}</span>
        @if($lastAll)<span class="small text-muted">{{ __('Last full refresh') }}: {{ dt($lastAll, true) }}</span>@endif
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 table-mobile">
            <thead><tr><th>{{ __('Data') }}</th><th class="text-end">{{ __('Records') }}</th><th>{{ __('Last changed') }}</th><th class="text-end">{{ __('Action') }}</th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td data-label="{{ __('Data') }}"><div class="fw-600">{{ $r['label'] }}</div><div class="cell-sub"><code>{{ $r['table'] }}</code></div></td>
                    <td data-label="{{ __('Records') }}" class="text-end">{{ $r['records'] === null ? '-' : number_format($r['records']) }}</td>
                    <td data-label="{{ __('Last changed') }}" class="small">{{ $r['changed'] ? dt($r['changed'], true) : __('Not changed since the cache was cleared') }}</td>
                    <td data-label="{{ __('Action') }}" class="text-end">
                        <form method="POST" action="{{ route('admin.cache.refresh') }}">@csrf <input type="hidden" name="table" value="{{ $r['table'] }}">
                            <button class="btn btn-sm btn-light"><i class="bi bi-arrow-clockwise me-1"></i>{{ __('Refresh') }}</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-body small text-muted border-top">
        <i class="bi bi-info-circle me-1"></i>{{ __('Use Refresh only if data was changed directly in the database (for example with phpMyAdmin). Changes made inside the CRM refresh the cache automatically.') }}
    </div>
</div>
@endsection
