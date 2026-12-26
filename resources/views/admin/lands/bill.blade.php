@extends('admin.buildings._print')
@php $c = $bill->client; $olderDue = $older->sum(fn ($b) => $b->due()); @endphp
@section('print-title', __('Land Rent Bill') . ' ' . $bill->code)
@section('head-right')<div class="fw-bold">{{ __('Bill no.') }} {{ $bill->code }}</div><div>{{ __('Period') }}: {{ $bill->periodLabel() }}</div>@if($bill->due_date)<div>{{ __('Pay by') }}: {{ dt($bill->due_date) }}</div>@endif @endsection

@section('sheet')
<div class="doc-title">{{ __('Land Rent Bill') }} · {{ $bill->periodLabel() }}</div>
<div class="row mb-3">
    <div class="col-7"><dl class="kv">
        <dt>{{ __('Lessee') }}</dt><dd>{{ optional($c)->name }}</dd>
        <dt>{{ __('Mobile') }}</dt><dd>{{ optional($c)->mobile }}</dd>
        <dt>{{ __('Land') }}</dt><dd>{{ optional($bill->property)->code }} · {{ optional($bill->property)->title }}@if(optional($bill->lease)->portion) · {{ $bill->lease->portion }}@endif</dd>
        <dt>{{ __('Lease') }}</dt><dd>{{ optional($bill->lease)->code }} · {{ optional($bill->lease)->cycleLabel() }}</dd>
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
        <tr><td>{{ __('Land rent') }} · {{ dt($bill->period_start) }} – {{ dt($bill->period_end) }}</td><td class="text-end">{{ money($bill->amount) }}</td></tr>
        @if($bill->note)<tr><td colspan="2" class="small text-muted">{{ $bill->note }}</td></tr>@endif
    </tbody>
    <tfoot>
        <tr><td>{{ __('This period\'s bill') }}</td><td class="text-end">{{ money($bill->amount) }}</td></tr>
        @if($bill->paid > 0)<tr><td>{{ __('Paid') }}</td><td class="text-end">- {{ money($bill->paid) }}</td></tr>@endif
        @if($olderDue > 0)<tr><td>{{ __('Previous dues') }} ({{ $older->map(fn ($b) => $b->periodLabel())->implode(', ') }})</td><td class="text-end">{{ money($olderDue) }}</td></tr>@endif
        <tr><td style="font-size:1.05rem">{{ __('Total payable') }}</td><td class="text-end" style="font-size:1.05rem">{{ money($bill->due() + $olderDue) }}</td></tr>
    </tfoot>
</table>
@if($bill->collections->isNotEmpty())
    <div class="small"><span class="fw-bold">{{ __('Payments received') }}:</span> @foreach($bill->collections as $col){{ dt($col->paid_at) }} {{ money($col->amount) }} ({{ $col->receipt_no }})@if(! $loop->last), @endif @endforeach</div>
@endif
<div class="sign"><div>{{ __('Received by') }}</div><div>{{ __('Authorised signature') }}</div></div>
@endsection
