@extends('layouts.admin')
@section('title', __('Activity Log'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Activity Log') }}</h1>
        <div class="crumbs">{{ __('Who did what and when — every create, update, delete, restore and backup action') }}</div>
    </div>
    <a href="{{ route('admin.logs.logins') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-right me-1"></i>{{ __('Login History') }}</a>
</div>

<form class="filter-bar" method="GET" data-auto-filter>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('Search description...') }}"></div>
        <div class="col-6 col-md-3 col-lg"><select name="user_id" class="form-select"><option value="">{{ __('All staff') }}</option>@foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('user_id') === $s->unique_id)>{{ $s->name }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><select name="action" class="form-select"><option value="">{{ __('All actions') }}</option>@foreach($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ __(ucfirst(str_replace('_', ' ', $a))) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><select name="subject_type" class="form-select"><option value="">{{ __('All records') }}</option>@foreach($types as $t)<option value="{{ $t }}" @selected(request('subject_type') === $t)>{{ class_basename($t) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('From date') }}" type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
        <div class="col-6 col-md-3 col-lg"><input placeholder="{{ __('To date') }}" type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
        @include('partials.filter-actions')
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Action') }}</th><th>{{ __('Record') }}</th><th>{{ __('Description') }}</th><th>{{ __('IP') }}</th></tr></thead>
            <tbody>
            @forelse($logs as $log)
                @php $col = str_contains($log->action, 'delete') ? 'danger' : (str_contains($log->action, 'creat') ? 'success' : (str_contains($log->action, 'restor') ? 'purple' : (str_contains($log->action, 'backup') ? 'teal' : 'info'))); @endphp
                <tr>
                    <td class="td-main text-nowrap small">{{ dt($log->created_at, true) }}</td>
                    <td data-label="{{ __('Staff') }}">{{ optional($log->user)->name ?? __('System') }}</td>
                    <td data-label="{{ __('Action') }}"><span class="badge badge-soft-{{ $col }}">{{ __(ucfirst(str_replace('_', ' ', $log->action))) }}</span></td>
                    <td data-label="{{ __('Record') }}" class="small">{{ $log->subject_type ? class_basename($log->subject_type) : '-' }}</td>
                    <td data-label="{{ __('Description') }}">{{ $log->description }}
                        @if($log->changes)
                            <details class="small text-muted"><summary>{{ __('Changes') }}</summary>
                                @foreach(($log->changes['new'] ?? $log->changes) as $k => $v)
                                    @continue(is_array($v))
                                    <div><strong>{{ $k }}</strong>: @if(isset($log->changes['old'][$k]) && ! is_array($log->changes['old'][$k]))<del>{{ \Illuminate\Support\Str::limit((string) $log->changes['old'][$k], 60) }}</del> → @endif{{ \Illuminate\Support\Str::limit((string) $v, 80) }}</div>
                                @endforeach
                            </details>
                        @endif
                    </td>
                    <td data-label="{{ __('IP') }}" class="small text-muted">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6">@include('partials.empty', ['icon' => 'bi-journal-text'])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $logs])
</div>
@endsection
