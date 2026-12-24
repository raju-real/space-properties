<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }} · {{ $report['period'] }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
    <style>
        body { background: #fff; font-size: 12px; }
        .sheet { padding: 1.5rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccd3dd; padding: 4px 6px; }
        th { background: #0f2a4a !important; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        tfoot td { font-weight: 700; background: #f1f3f6; }
        @page { size: A4 landscape; margin: 10mm; }
        @media print { .no-print { display: none !important; } .sheet { padding: 0; } }
    </style>
</head>
<body>
<div class="text-center my-3 no-print">
    <button onclick="window.print()" class="btn btn-primary">{{ __('Print / Save as PDF') }}</button>
    <button onclick="window.close()" class="btn btn-light">{{ __('Close') }}</button>
</div>
<div class="sheet">
    <div class="d-flex justify-content-between align-items-center mb-3 pb-2" style="border-bottom:3px solid #c9a227">
        <div class="d-flex align-items-center gap-2">
            @if(setting('company_logo'))<img src="{{ asset('uploads/' . setting('company_logo')) }}" style="height:46px" alt="">@endif
            <div><div class="fw-bold fs-5" style="color:#0f2a4a">{{ setting('company_name') }}</div><div class="text-muted">{{ setting('company_address') }} {{ setting('company_phone') }}</div></div>
        </div>
        <div class="text-end"><div class="fw-bold fs-6">{{ $report['title'] }}</div><div>{{ __('Period') }}: {{ $report['period'] }}</div><div class="text-muted">{{ __('Printed') }}: {{ dt(now(), true) }} · {{ auth()->user()->name }}</div></div>
    </div>
    @if(! empty($report['cards']))
        <div class="d-flex flex-wrap gap-2 mb-3">@foreach($report['cards'] as $label => $value)<div class="border rounded px-2 py-1"><strong>{{ $value }}</strong> <span class="text-muted">{{ $label }}</span></div>@endforeach</div>
    @endif
    <table>
        <thead><tr>@foreach($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($report['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
        @empty<tr><td colspan="{{ count($report['columns']) }}" class="text-center">{{ __('No data for this period.') }}</td></tr>@endforelse
        </tbody>
        @if(! empty($report['totals']) && count($report['rows']))<tfoot><tr>@foreach($report['totals'] as $cell)<td>{{ $cell }}</td>@endforeach</tr></tfoot>@endif
    </table>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
