<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Money Receipt') }} {{ $payment->code }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
    <style>
        body { background: #eef1f5; }
        .receipt { max-width: 780px; margin: 2rem auto; background: #fff; padding: 2.2rem; border-radius: 14px; box-shadow: var(--spm-shadow); border-top: 6px solid var(--spm-gold); }
        .receipt h2 { color: var(--spm-navy); font-weight: 800; }
        .receipt table td { padding: .45rem .2rem; }
        .amount-box { background: var(--spm-navy); color: #fff; border-radius: 10px; padding: .8rem 1.2rem; }
        .sign { border-top: 1px solid #999; padding-top: .3rem; margin-top: 3.5rem; font-size: .85rem; }
        @media print { body { background: #fff; } .receipt { box-shadow: none; margin: 0; max-width: none; } .no-print { display: none !important; } }
    </style>
</head>
<body>
@php $b = $payment->booking; @endphp
<div class="text-center mt-3 no-print">
    <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> {{ __('Print / Save as PDF') }}</button>
    <button onclick="window.close()" class="btn btn-light">{{ __('Close') }}</button>
</div>
<div class="receipt">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div class="d-flex gap-3 align-items-center">
            @if(setting('company_logo'))<img src="{{ asset('uploads/' . setting('company_logo')) }}" style="height:60px" alt="">@else<span class="brand-mark" style="width:56px;height:56px;font-size:1.3rem">SP</span>@endif
            <div>
                <h2 class="mb-0 fs-4">{{ setting('company_name') }}</h2>
                <div class="small text-muted">{{ setting('company_address') }}</div>
                <div class="small text-muted">{{ setting('company_phone') }} {{ setting('company_email') ? '· ' . setting('company_email') : '' }}</div>
            </div>
        </div>
        <div class="text-end">
            <div class="badge badge-gold fs-6 mb-1">{{ __('MONEY RECEIPT') }}</div>
            <div class="small">{{ __('Receipt No') }}: <strong>{{ $payment->code }}</strong></div>
            <div class="small">{{ __('Date') }}: <strong>{{ dt($payment->paid_at) }}</strong></div>
        </div>
    </div>

    <table class="w-100 mb-3">
        <tr><td class="text-muted" style="width:38%">{{ __('Received with thanks from') }}</td><td class="fw-600">{{ optional($payment->client)->name }} ({{ optional($payment->client)->code }})</td></tr>
        <tr><td class="text-muted">{{ __('Mobile') }}</td><td>{{ optional($payment->client)->mobile }}</td></tr>
        @if($b)
            <tr><td class="text-muted">{{ __('Against booking') }}</td><td>{{ $b->code }} @if($b->agreement_no)· {{ __('Agreement') }} {{ $b->agreement_no }}@endif</td></tr>
            <tr><td class="text-muted">{{ __('Property') }}</td><td>{{ optional($b->property)->code }} – {{ optional($b->property)->title }}, {{ optional($b->property)->location }}</td></tr>
        @endif
        <tr><td class="text-muted">{{ __('Purpose') }}</td><td>{{ $payment->purposeLabel() }}</td></tr>
        <tr><td class="text-muted">{{ __('Payment Method') }}</td><td>{{ $payment->methodLabel() }} @if($payment->reference)· {{ __('Ref') }}: {{ $payment->reference }}@endif</td></tr>
        @if($payment->note)<tr><td class="text-muted">{{ __('Note') }}</td><td>{{ $payment->note }}</td></tr>@endif
    </table>

    <div class="amount-box d-flex justify-content-between align-items-center mb-3">
        <span>{{ __('Amount Received') }}</span>
        <span class="fs-3 fw-bold">{{ money($payment->amount) }}</span>
    </div>

    @if($b)
        <table class="table table-sm small">
            <tr><td>{{ __('Agreed Price') }}</td><td class="text-end">{{ money($b->agreed_price) }}</td></tr>
            <tr><td>{{ __('Total paid till date') }}</td><td class="text-end">{{ money($b->payments->where('paid_at', '<=', $payment->paid_at)->sum('amount')) }}</td></tr>
            <tr class="fw-bold"><td>{{ __('Remaining due') }}</td><td class="text-end">{{ money(max(0, $b->agreed_price - $b->payments->where('paid_at', '<=', $payment->paid_at)->sum('amount'))) }}</td></tr>
        </table>
    @endif

    <div class="row mt-4">
        <div class="col-6"><div class="sign">{{ __("Client's Signature") }}</div></div>
        <div class="col-6 text-end"><div class="sign">{{ __('Received by') }}: {{ optional($payment->receiver)->name }}</div></div>
    </div>
    <div class="text-center small text-muted mt-4">{{ __('This is a computer generated receipt.') }} · {{ now()->format('d M Y h:i A') }}</div>
</div>
</body>
</html>
