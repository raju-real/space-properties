@extends('layouts.admin')
@section('title', __('Inquiries per Property'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Total Inquiries per Property') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.inquiries.index') }}">{{ __('Inquiries') }}</a> / {{ __('Per property') }}</div>
    </div>
    <a href="{{ route('admin.inquiries.index') }}" class="btn btn-light"><i class="bi bi-list-ul me-1"></i>{{ __('All inquiries') }}</a>
</div>

<form class="filter-bar" method="GET">
    <input type="hidden" name="view" value="by_property">
    <div class="row g-2">
        <div class="col"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search property ID, title, location...') }}"></div>
        @include('partials.filter-actions', ['reset' => route('admin.inquiries.index', ['view' => 'by_property'])])
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Property') }}</th><th>{{ __('Status') }}</th><th class="text-center">{{ __('Total Inquiries') }}</th><th class="text-center">{{ __('Interested') }}</th><th class="text-center">{{ __('Not Interested') }}</th><th>{{ __('Last Inquiry') }}</th><th></th></tr></thead>
            <tbody>
            @forelse($properties as $p)
                <tr>
                    <td class="td-main">
                        <div class="d-flex gap-2 align-items-center">
                            @include('partials.property-thumb', ['p' => $p, 'class' => 'thumb'])
                            <div>@if(can_open($p))<a href="{{ route('admin.properties.show', $p) }}" class="cell-title">{{ $p->title }}</a>@else<span class="cell-title">{{ $p->title }}</span>@endif <div class="cell-sub"><span class="code-pill">{{ $p->code }}</span> {{ $p->location }}</div></div>
                        </div>
                    </td>
                    <td data-label="{{ __('Status') }}">{!! badge($p->status, $p->statusLabel()) !!}</td>
                    <td data-label="{{ __('Total') }}" class="text-center"><span class="fs-5 fw-bold" style="color:var(--spm-navy)">{{ $p->inquiries_count }}</span></td>
                    <td data-label="{{ __('Interested') }}" class="text-center text-success fw-600">{{ $p->interested_count }}</td>
                    <td data-label="{{ __('Not Interested') }}" class="text-center text-danger">{{ $p->not_interested_count }}</td>
                    <td data-label="{{ __('Last Inquiry') }}" class="small">{{ $p->inquiries_max_inquiry_at ? dt($p->inquiries_max_inquiry_at, true) : '-' }}</td>
                    <td class="td-actions text-end"><a href="{{ route('admin.inquiries.index', ['property_id' => $p->unique_id]) }}" class="btn btn-sm btn-light">{{ __('View clients') }} →</a></td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $properties])
</div>
@endsection
