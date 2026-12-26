@extends('admin.buildings._print')
@section('print-title', __('Money Receipt') . ' ' . $receipt)
@section('head-right')<div class="fw-bold">{{ __('Receipt no.') }} {{ $receipt }}</div><div>{{ __('Date') }}: {{ dt($first->paid_at) }}</div>@endsection

@section('sheet')
<div class="doc-title">{{ __('Money Receipt') }} · {{ __('Land Rent') }}</div>
<dl class="kv mb-3">
    <dt>{{ __('Received from') }}</dt><dd>{{ optional($first->client)->name }} ({{ optional($first->client)->mobile }})</dd>
    <dt>{{ __('Land') }}</dt><dd>{{ optional($first->property)->code }} · {{ optional($first->property)->title }}@if(optional($first->lease)->portion) · {{ $first->lease->portion }}@endif</dd>
    <dt>{{ __('Lease') }}</dt><dd>{{ optional($first->lease)->code }} · {{ optional($first->lease)->cycleLabel() }}</dd>
    <dt>{{ __('Payment method') }}</dt><dd>{{ $first->methodLabel() }}@if($first->reference) · {{ $first->reference }}@endif</dd>
    @if($first->note)<dt>{{ __('Note') }}</dt><dd>{{ $first->note }}</dd>@endif
</dl>
<table class="lines mb-3">
    <thead><tr><th>{{ __('For period') }}</th><th>{{ __('Bill no.') }}</th><th class="text-end">{{ __('Bill') }}</th><th class="text-end">{{ __('Received now') }}</th></tr></thead>
    <tbody>
        @foreach($rows as $r)
            <tr><td>{{ $r->bill ? $r->bill->periodLabel() : '' }}</td><td>{{ optional($r->bill)->code }}</td><td class="text-end">{{ money(optional($r->bill)->amount) }}</td><td class="text-end">{{ money($r->amount) }}</td></tr>
        @endforeach
    </tbody>
    <tfoot><tr><td colspan="3">{{ __('Total received') }}</td><td class="text-end" style="font-size:1.05rem">{{ money($rows->sum('amount')) }}</td></tr></tfoot>
</table>
<div class="d-flex justify-content-between align-items-center">
    <div>{{ __('Remaining due after this payment') }}: <b class="{{ $dueAfter > 0 ? 'text-danger' : 'text-success' }}">{{ money($dueAfter) }}</b></div>
    <span class="stamp text-success border-success">{{ __('RECEIVED') }}</span>
</div>
<div class="sign"><div>{{ __('Lessee') }}</div><div>{{ __('Received by') }}: {{ optional($first->collector)->name }}</div></div>
@endsection
