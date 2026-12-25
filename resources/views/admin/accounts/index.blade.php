@extends('layouts.admin')
@section('title', __('Accounts Overview'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Commission & Accounts') }}</h1>
        <div class="crumbs">{{ dt($from) }} – {{ dt($to) }}</div>
    </div>
    <form class="d-flex gap-2 flex-wrap" method="GET">
        <input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control">
        <input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control">
        <button title="{{ __('Filter') }}" aria-label="{{ __('Filter') }}" class="btn btn-primary"><i class="bi bi-funnel"></i></button>
    </form>
</div>

<div class="row g-3 mb-3">
    @foreach([
        [__('Company Income (commission received)'), $summary['company_income'], 'bi-graph-up-arrow', 'ic-green'],
        [__('Buyer Commission'), $summary['buyer_commission'], 'bi-person', 'ic-blue'],
        [__('Seller Commission'), $summary['seller_commission'], 'bi-person-check', 'ic-navy'],
        [__('Staff Commission'), $summary['staff_commission'], 'bi-person-badge', 'ic-purple'],
        [__('Expenses'), $summary['expenses'], 'bi-wallet2', 'ic-red'],
        [__('Net Profit'), $summary['net_profit'], 'bi-trophy', $summary['net_profit'] >= 0 ? 'ic-gold' : 'ic-red'],
        [__('Client Payments Received'), $summary['client_payments'], 'bi-cash-stack', 'ic-teal'],
        [__('Advance / Booking Payments'), $summary['advance_payments'], 'bi-bookmark-check', 'ic-orange'],
    ] as [$label, $value, $icon, $color])
        <div class="col-6 col-xl-3">
            <div class="card stat-card"><span class="icon {{ $color }}"><i class="bi {{ $icon }}"></i></span>
                <span class="min-w-0"><span class="value d-block text-truncate" style="font-size:1.15rem">{{ money($value) }}</span><span class="label">{{ $label }}</span></span></div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-hourglass-split"></i>{{ __('Outstanding / Due Payments from clients') }}</span></div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Client') }}</th><th>{{ __('Agreed') }}</th><th>{{ __('Paid') }}</th><th class="text-end">{{ __('Due') }}</th></tr></thead>
                <tbody>
                @forelse($bookingDues as $b)
                    <tr>
                        <td class="td-main">@if(can_open($b))<a href="{{ route('admin.bookings.show', $b) }}" class="code-pill">{{ $b->code }}</a>@else<span class="code-pill">{{ $b->code }}</span>@endif <div class="cell-sub">{{ optional($b->property)->title }}</div></td>
                        <td data-label="{{ __('Client') }}">{{ optional($b->client)->name }}<div class="cell-sub">{{ optional($b->client)->mobile }}</div></td>
                        <td data-label="{{ __('Agreed') }}">{{ money($b->agreed_price) }}</td>
                        <td data-label="{{ __('Paid') }}" class="text-success">{{ money($b->paidTotal()) }}</td>
                        <td data-label="{{ __('Due') }}" class="text-end text-danger fw-600">{{ money($b->dueAmount()) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4 small">{{ __('No dues. 🎉') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-percent"></i>{{ __('Unpaid commissions') }}</span>
                <span class="small">{{ __('Due from clients') }}: <strong class="text-danger">{{ money($summary['commission_due']) }}</strong> · {{ __('Due to staff') }}: <strong>{{ money($summary['staff_commission_due']) }}</strong></span></div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Party') }}</th><th>{{ __('Property') }}</th><th class="text-end">{{ __('Due') }}</th></tr></thead>
                <tbody>
                @forelse($commissionDues as $c)
                    <tr>
                        <td class="td-main">{{ dt($c->date) }}</td>
                        <td data-label="{{ __('Type') }}">{{ $c->partyLabel() }}</td>
                        <td data-label="{{ __('Party') }}">{{ $c->partyName() }}</td>
                        <td data-label="{{ __('Property') }}">{{ optional($c->property)->code }}</td>
                        <td data-label="{{ __('Due') }}" class="text-end fw-600">{{ money($c->dueAmount()) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4 small">{{ __('All commissions settled.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-pie-chart"></i>{{ __('Expenses by category') }}</span><a href="{{ route('admin.expenses.index') }}" class="small">{{ __('Add / view') }} →</a></div>
            <div class="card-body">
                @php $maxE = max(1, $expenseByCategory->max('total') ?? 1); @endphp
                @forelse($expenseByCategory as $e)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small"><span>{{ opt_label('expense_categories', $e->category) }}</span><span class="fw-600">{{ money($e->total) }}</span></div>
                        <div class="progress" style="height:6px"><div class="progress-bar bg-danger" style="width:{{ $e->total / $maxE * 100 }}%"></div></div>
                    </div>
                @empty
                    <div class="text-muted small">{{ __('No expenses in this period.') }}</div>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-body d-grid gap-2">
                <a href="{{ route('admin.commissions.index') }}" class="btn btn-outline-primary"><i class="bi bi-percent me-1"></i>{{ __('Commission entries') }}</a>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-outline-primary"><i class="bi bi-wallet2 me-1"></i>{{ __('Expense entry') }}</a>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-primary"><i class="bi bi-receipt me-1"></i>{{ __('Payment history') }}</a>
                @if(auth()->user()->canAccess('reports'))<a href="{{ route('admin.reports.show', 'income-expense') }}" class="btn btn-primary"><i class="bi bi-bar-chart me-1"></i>{{ __('Monthly Income & Expense Report') }}</a>@endif
            </div>
        </div>
    </div>
</div>
@endsection
