@extends('admin.buildings._print')
@php $t = $bill->tenant; $u = $bill->unit; $olderDue = $older->sum(fn ($b) => $b->due()); @endphp
@section('print-title', __('Rent Bill') . ' ' . $bill->code)
@section('head-right')<div class="fw-bold">{{ __('Bill no.') }} {{ $bill->code }}</div><div>{{ __('Month') }}: {{ $bill->monthLabel() }}</div>@if($bill->due_date)<div>{{ __('Pay by') }}: {{ dt($bill->due_date) }}</div>@endif @endsection

@section('sheet')
<div class="doc-title">{{ __('Rent Bill') }} · {{ $bill->monthLabel() }}</div>
<div class="row mb-3">
    <div class="col-7"><dl class="kv">
        <dt>{{ __('Tenant') }}</dt><dd>{{ optional($t)->name }}</dd>
        <dt>{{ __('Mobile') }}</dt><dd>{{ optional($t)->mobile }}</dd>
        <dt>{{ __('Unit') }}</dt><dd>{{ optional($u)->name }} · {{ optional($bill->building)->name }}</dd>
        <dt>{{ __('Agreement') }}</dt><dd>{{ optional($bill->lease)->code }}</dd>
    </dl></div>
    <div class="col-5 text-end">
        @if($bill->status === 'paid')<span class="stamp text-success border-success">{{ __('PAID') }}</span>
        @elseif($bill->status === 'partial')<span class="stamp text-warning border-warning">{{ __('PART PAID') }}</span>
        @else<span class="stamp text-danger border-danger">{{ __('DUE') }}</span>@endif
    </div>
</div>
<table class="lines mb-3">
    <thead><tr><th>{{ __('Description') }}</th><th class="text-end" style="width:30%">{{ __('Amount') }}</th></tr></thead>
    <tbody>
        @foreach($bill->chargeLines() as $line)<tr><td>{{ $line['label'] }}</td><td class="text-end">{{ money($line['amount']) }}</td></tr>@endforeach
        @if(abs($bill->chargesSum() - $bill->amount) > 0.009 && $bill->chargesSum() > 0)<tr><td>{{ __('Adjustment') }}</td><td class="text-end">{{ money($bill->amount - $bill->chargesSum()) }}</td></tr>@endif
        @if($bill->note)<tr><td colspan="2" class="small text-muted">{{ $bill->note }}</td></tr>@endif
    </tbody>
    <tfoot>
        <tr><td>{{ __('This month\'s bill') }}</td><td class="text-end">{{ money($bill->amount) }}</td></tr>
        @if($bill->paid > 0)<tr><td>{{ __('Paid') }}</td><td class="text-end">- {{ money($bill->paid) }}</td></tr>@endif
        @if($olderDue > 0)<tr><td>{{ __('Previous dues') }} ({{ $older->map(fn ($b) => $b->monthLabel())->implode(', ') }})</td><td class="text-end">{{ money($olderDue) }}</td></tr>@endif
        <tr><td style="font-size:1.05rem">{{ __('Total payable') }}</td><td class="text-end" style="font-size:1.05rem">{{ money($bill->due() + $olderDue) }}</td></tr>
    </tfoot>
</table>
@if($bill->collections->isNotEmpty())
    <div class="small"><span class="fw-bold">{{ __('Payments received') }}:</span> @foreach($bill->collections as $c){{ dt($c->paid_at) }} {{ money($c->amount) }} ({{ $c->receipt_no }})@if(! $loop->last), @endif @endforeach</div>
@endif
<div class="sign"><div>{{ __('Received by') }}</div><div>{{ __('Authorised signature') }}</div></div>
@endsection
