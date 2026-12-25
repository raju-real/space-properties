@extends('layouts.admin')
@section('title', $report['title'])

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $report['title'] }}</h1>
        <div class="crumbs"><a href="{{ route('admin.reports.index') }}">{{ __('Reports') }}</a> / {{ $report['period'] }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ uid_url_with(['export' => 'print']) }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-file-earmark-pdf me-1"></i>{{ __('Print / PDF') }}</a>
        <a href="{{ uid_url_with(['export' => 'csv']) }}" class="btn btn-success"><i class="bi bi-file-earmark-excel me-1"></i>{{ __('Excel (CSV)') }}</a>
    </div>
</div>

<div class="status-tabs">
    @foreach($reports as $key => [$label, $icon])
        <a href="{{ route('admin.reports.show', $key) }}" class="{{ $type === $key ? 'active' : '' }}"><i class="bi {{ $icon }} me-1"></i>{{ __($label) }}</a>
    @endforeach
</div>

<form class="filter-bar" method="GET">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3"><label class="form-label small">{{ __('From') }}</label><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
        <div class="col-6 col-md-3"><label class="form-label small">{{ __('To') }}</label><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
        @foreach($report['filters'] ?? [] as $fname => $foptions)
            <div class="col-6 col-md"><label class="form-label small">{{ __(ucfirst(str_replace(['_', 'ptype'], [' ', 'type'], $fname))) }}</label>
                <select name="{{ $fname }}" class="form-select"><option value="">{{ __('All') }}</option>@foreach($foptions as $k => $l)<option value="{{ $k }}" @selected(request($fname) === (string) $k)>{{ $l }}</option>@endforeach</select></div>
        @endforeach
        @include('partials.filter-actions')
    </div>
</form>

@if(! empty($report['cards']))
<div class="row g-2 mb-3">
    @foreach($report['cards'] as $label => $value)
        <div class="col-6 col-md-4 col-xl-2"><div class="card p-2 h-100"><div class="fw-bold">{{ $value }}</div><div class="small text-muted">{{ $label }}</div></div></div>
    @endforeach
</div>
@endif

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 report-table">
            <thead><tr>@foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($report['rows'] as $row)
                <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}">@include('partials.empty', ['icon' => 'bi-bar-chart', 'text' => __('No data for this period.')])</td></tr>
            @endforelse
            </tbody>
            @if(! empty($report['totals']) && count($report['rows']))
                <tfoot><tr class="fw-bold" style="background:#f8f9fb">@foreach($report['totals'] as $cell)<td>{{ $cell }}</td>@endforeach</tr></tfoot>
            @endif
        </table>
    </div>
    <div class="p-2 small text-muted border-top">{{ count($report['rows']) }} {{ __('rows') }}</div>
</div>
@endsection
