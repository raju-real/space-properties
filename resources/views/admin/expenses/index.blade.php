@extends('layouts.admin')
@section('title', __('Expenses'))

@section('content')
@php $e = $editing; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Expense Entry') }}</h1>
        <div class="crumbs">{{ __('Office rent, salary, marketing, transport and other costs') }}</div>
    </div>
    <div class="card px-3 py-2"><span class="small text-muted">{{ __('Total (filtered)') }}</span><span class="fw-bold fs-5 text-danger">{{ money($total) }}</span></div>
</div>

<div class="card mb-3">
    <div class="card-header"><span class="title"><i class="bi bi-{{ $e ? 'pencil' : 'plus-circle' }}"></i>{{ $e ? __('Edit expense') : __('Add expense') }}</span>
        @if($e)<a href="{{ route('admin.expenses.index') }}" class="small">{{ __('Cancel edit') }}</a>@endif</div>
    <div class="card-body">
        <form method="POST" action="{{ $e ? route('admin.expenses.update', $e) : route('admin.expenses.store') }}" class="row g-2 align-items-end">
            @csrf @if($e) @method('PUT') @endif
            @include('partials.field', ['name' => 'date', 'label' => __('Date'), 'type' => 'date', 'value' => $e->date ?? today(), 'required' => true, 'col' => 'col-6 col-md-2'])
            @include('partials.field', ['name' => 'category', 'label' => __('Category'), 'type' => 'select', 'options' => opts('expense_categories'), 'list' => 'expense_categories', 'quick' => true, 'value' => $e->category ?? null, 'required' => true, 'col' => 'col-6 col-md-2'])
            @include('partials.field', ['name' => 'amount', 'label' => __('Amount'), 'type' => 'money', 'value' => $e->amount ?? null, 'required' => true, 'col' => 'col-6 col-md-2'])
            @include('partials.field', ['name' => 'method', 'label' => __('Paid by'), 'type' => 'select', 'options' => opts('payment_methods'), 'value' => $e->method ?? 'cash', 'col' => 'col-6 col-md-2', 'empty' => false])
            @include('partials.field', ['name' => 'description', 'label' => __('Description'), 'value' => $e->description ?? null, 'col' => 'col-md-2'])
            @include('partials.field', ['name' => 'reference', 'label' => __('Reference'), 'value' => $e->reference ?? null, 'col' => 'col-md-1'])
            <div class="col-md-1"><button class="btn btn-primary w-100">{{ $e ? __('Update') : __('Add') }}</button></div>
        </form>
    </div>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search description, reference...') }}"></div>
        <div class="col-6 col-md-4 col-lg"><select name="category" class="form-select"><option value="">{{ __('All categories') }}</option>@foreach(opts('expense_categories') as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-md-4 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-4 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('date', __('Date')) !!}</th><th>{!! sort_link('category', __('Category')) !!}</th><th>{{ __('Description') }}</th><th>{{ __('Paid by') }}</th><th>{{ __('Entered by') }}</th><th class="text-end">{!! sort_link('amount', __('Amount')) !!}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($expenses as $x)
                <tr>
                    <td class="td-main">{{ dt($x->date) }}</td>
                    <td data-label="{{ __('Category') }}">{{ $x->categoryLabel() }}</td>
                    <td data-label="{{ __('Description') }}">{{ $x->description }}@if($x->reference)<div class="cell-sub">{{ $x->reference }}</div>@endif</td>
                    <td data-label="{{ __('Paid by') }}">{{ $x->methodLabel() }}</td>
                    <td data-label="{{ __('Entered by') }}" class="small">{{ optional($x->creator)->name }}</td>
                    <td data-label="{{ __('Amount') }}" class="text-end fw-600 text-nowrap">{{ money($x->amount) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.expenses.index', ['edit' => $x->unique_id]) }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                        @include('partials.delete', ['action' => route('admin.expenses.destroy', $x)])
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-wallet2'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $expenses])
</div>
@endsection
