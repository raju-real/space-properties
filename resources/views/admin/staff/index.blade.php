@extends('layouts.admin')
@section('title', __('Staff Management'))

@section('content')
@php $canManage = in_array(auth()->user()->role, ['super_admin', 'manager'], true); @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Staff Management') }}</h1>
        <div class="crumbs">{{ __('Separate login ID & password for every staff member') }}</div>
    </div>
    @if($canManage)<a href="{{ route('admin.staff.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>{{ __('Add Staff') }}</a>@endif
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search name, staff ID, username, mobile...') }}"></div>
        <div class="col-6 col-lg-3"><select name="role" class="form-select"><option value="">{{ __('All roles') }}</option>@foreach(opts('roles') as $k => $l)<option value="{{ $k }}" @selected(request('role') === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><select name="active" class="form-select"><option value="">{{ __('Active & inactive') }}</option><option value="1" @selected(request('active') === '1')>{{ __('Active') }}</option><option value="0" @selected(request('active') === '0')>{{ __('Inactive') }}</option></select></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{!! sort_link('name', __('Staff')) !!}</th><th>{!! sort_link('role', __('Role')) !!}</th><th>{{ __('Mobile') }}</th><th>{!! sort_link('joining_date', __('Joined')) !!}</th><th>{{ __('Assigned') }}</th><th>{!! sort_link('last_login_at', __('Last login')) !!}</th><th>{{ __('Active') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($users as $u)
                <tr class="{{ $u->is_active ? '' : 'opacity-75' }}">
                    <td class="td-main"><div class="d-flex gap-2 align-items-center">
                        @if($u->photoUrl())<img src="{{ $u->photoUrl() }}" class="avatar" alt="">@else<span class="avatar">{{ $u->initials() }}</span>@endif
                        <div><a href="{{ route('admin.staff.show', $u) }}" class="fw-600">{{ $u->name }}</a><div class="cell-sub"><span class="code-pill">{{ $u->staff_id }}</span> · {{ '@' . $u->username }}</div></div></div></td>
                    <td data-label="{{ __('Role') }}">{{ $u->roleLabel() }}@if($u->designation)<div class="cell-sub">{{ $u->designation }}</div>@endif</td>
                    <td data-label="{{ __('Mobile') }}">@if($u->phone)<a href="tel:{{ $u->phone }}">{{ $u->phone }}</a>@endif</td>
                    <td data-label="{{ __('Joined') }}">{{ $u->joining_date ? dt($u->joining_date) : '-' }}</td>
                    <td data-label="{{ __('Assigned') }}" class="small text-nowrap"><i class="bi bi-people"></i> {{ $u->assigned_clients_count }} · <i class="bi bi-house"></i> {{ $u->assigned_properties_count }} · <i class="bi bi-funnel"></i> {{ $u->assigned_leads_count }}</td>
                    <td data-label="{{ __('Last login') }}" class="small">{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : __('Never') }}</td>
                    <td data-label="{{ __('Active') }}">
                        @if($canManage && $u->id !== auth()->id() && (! $u->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                            <form method="POST" action="{{ route('admin.staff.toggle', $u) }}" data-confirm="{{ $u->is_active ? __('Deactivate this account? The staff member will be signed out and cannot log in.') : __('Activate this account?') }}">@csrf @method('PATCH')
                                <button class="btn btn-sm {{ $u->is_active ? 'btn-soft-success' : 'btn-outline-secondary' }}">{{ $u->is_active ? __('Active') : __('Inactive') }}</button></form>
                        @else
                            {!! $u->is_active ? '<span class="badge badge-soft-success">' . e(__('Active')) . '</span>' : '<span class="badge badge-soft-secondary">' . e(__('Inactive')) . '</span>' !!}
                        @endif
                    </td>
                    <td class="td-actions text-end text-nowrap">
                        <a href="{{ route('admin.staff.show', $u) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Performance') }}" data-bs-toggle="tooltip"><i class="bi bi-graph-up"></i></a>
                        @if($canManage && (! $u->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                            <a href="{{ route('admin.staff.edit', $u) }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" class="btn btn-sm btn-icon btn-light"><i class="bi bi-pencil"></i></a>
                            @if($u->id !== auth()->id())@include('partials.delete', ['action' => route('admin.staff.destroy', $u), 'confirm' => __('Disable this account and move it to the recycle bin?')])@endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">@include('partials.empty', ['icon' => 'bi-person-badge'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $users])
</div>
@endsection
