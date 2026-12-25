@extends('layouts.admin')
@section('title', __('Website Messages'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Website Messages') }}</h1>
        <div class="crumbs">{{ __('Messages sent from the Contact Us page of the website. Open one to reply, or turn it into a lead.') }}</div>
    </div>
    <a href="{{ route('site.contact') }}" target="_blank" class="btn btn-light"><i class="bi bi-box-arrow-up-right me-1"></i>{{ __('Contact page') }}</a>
</div>

<div class="status-tabs">
    @php $q = uid_except(['status', 'page']); @endphp
    <a href="{{ route('admin.messages.index', $q) }}" class="{{ ! request('status') ? 'active' : '' }}">{{ __('All') }}<span class="count">{{ $counts->sum() }}</span></a>
    @foreach(opts('message_statuses') as $key => $label)
        <a href="{{ route('admin.messages.index', $q + ['status' => $key]) }}" class="{{ request('status') === $key ? 'active' : '' }}">{{ $label }}<span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search name, mobile, email, message...') }}"></div>
        <div class="col-6 col-lg-3">
            <select name="interest" class="form-select"><option value="">{{ __('Any interest') }}</option>
                @foreach(opts('contact_interests') as $k => $l)<option value="{{ $k }}" @selected(request('interest') === $k)>{{ $l }}</option>@endforeach</select>
        </div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>{!! sort_link('name', __('From')) !!}</th>
                <th>{{ __('Message') }}</th>
                <th>{{ __('Interest') }}</th>
                <th>{!! sort_link('status', __('Status')) !!}</th>
                <th>{!! sort_link('created_at', __('Received')) !!}</th>
                <th class="text-end">{{ __('Actions') }}</th>
            </tr></thead>
            <tbody>
            @forelse($messages as $m)
                <tr class="{{ $m->status === 'new' ? 'row-unread' : '' }}">
                    <td class="td-main"><a href="{{ route('admin.messages.show', $m) }}" class="fw-600">{{ $m->name }}</a>
                        <div class="cell-sub">{{ $m->mobile }}@if($m->email) · {{ $m->email }}@endif</div></td>
                    <td data-label="{{ __('Message') }}" style="max-width:380px">
                        <a href="{{ route('admin.messages.show', $m) }}" class="text-reset text-decoration-none">
                            @if($m->subject)<div class="fw-600 small text-truncate">{{ $m->subject }}</div>@endif
                            <div class="small text-muted text-truncate">{{ \Illuminate\Support\Str::limit($m->message, 110) }}</div></a></td>
                    <td data-label="{{ __('Interest') }}" class="small">{{ $m->interestLabel() ?: '-' }}</td>
                    <td data-label="{{ __('Status') }}">{!! badge($m->status, $m->statusLabel()) !!}
                        @if($m->lead)@if($m->lead->isVisibleTo(auth()->user()))@if(can_open($m->lead))<a href="{{ route('admin.leads.show', $m->lead) }}" class="code-pill ms-1">{{ $m->lead->code }}</a>@else<span class="code-pill ms-1">{{ $m->lead->code }}</span>@endif @else<span class="code-pill ms-1">{{ $m->lead->code }}</span>@endif @endif</td>
                    <td data-label="{{ __('Received') }}" class="small text-nowrap">{{ dt($m->created_at, true) }}<div class="cell-sub">{{ $m->created_at->diffForHumans() }}</div></td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.messages.show', $m) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Open') }}"><i class="bi bi-envelope-open"></i></a>
                        @if(auth()->user()->canDelete())@include('partials.delete', ['action' => route('admin.messages.destroy', $m)])@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">@include('partials.empty', ['icon' => 'bi-envelope', 'title' => __('No messages'), 'text' => __('Messages sent from the website Contact Us page appear here.')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $messages])
</div>
@endsection
