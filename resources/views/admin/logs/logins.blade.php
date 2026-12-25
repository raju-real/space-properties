@extends('layouts.admin')
@section('title', __('Login History'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Login History') }}</h1>
        <div class="crumbs">{{ __('Successful and failed login attempts') }}</div>
    </div>
    <a href="{{ route('admin.logs.activity') }}" class="btn btn-outline-primary"><i class="bi bi-journal-text me-1"></i>{{ __('Activity Log') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search username or IP...') }}"></div>
        <div class="col-6 col-md-3 col-lg"><select name="user_id" class="form-select"><option value="">{{ __('All staff') }}</option>@foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('user_id') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><select name="success" class="form-select"><option value="">{{ __('All attempts') }}</option><option value="1" @selected(request('success') === '1')>{{ __('Successful') }}</option><option value="0" @selected(request('success') === '0')>{{ __('Failed') }}</option></select></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Login time') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Username') }}</th><th>{{ __('Result') }}</th><th>{{ __('Logout time') }}</th><th>{{ __('IP') }}</th><th>{{ __('Device / browser') }}</th></tr></thead>
            <tbody>
            @forelse($logins as $l)
                <tr>
                    <td class="td-main text-nowrap">{{ dt($l->logged_in_at, true) }}</td>
                    <td data-label="{{ __('Staff') }}">{{ optional($l->user)->name ?? '-' }}</td>
                    <td data-label="{{ __('Username') }}">{{ $l->username }}</td>
                    <td data-label="{{ __('Result') }}">{!! $l->success ? '<span class="badge badge-soft-success">' . e(__('Success')) . '</span>' : '<span class="badge badge-soft-danger">' . e(__('Failed')) . '</span>' !!}</td>
                    <td data-label="{{ __('Logout time') }}" class="small">{{ $l->logged_out_at ? dt($l->logged_out_at, true) : '-' }}</td>
                    <td data-label="{{ __('IP') }}" class="small">{{ $l->ip_address }}</td>
                    <td data-label="{{ __('Device / browser') }}" class="small text-muted" style="max-width:280px">{{ \Illuminate\Support\Str::limit($l->user_agent, 70) }}</td>
                </tr>
            @empty
                <tr><td colspan="7">@include('partials.empty', ['icon' => 'bi-box-arrow-in-right'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $logins])
</div>
@endsection
