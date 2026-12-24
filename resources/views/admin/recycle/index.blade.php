@extends('layouts.admin')
@section('title', __('Recycle Bin'))

@section('content')
@php $types = \App\Http\Controllers\Admin\RecycleBinController::TYPES; @endphp
<div class="page-head">
    <div>
        <h1>{{ __('Recycle Bin') }}</h1>
        <div class="crumbs">{{ __('Deleted data recovery — deleted records are kept here and can be restored') }}</div>
    </div>
</div>

<div class="status-tabs">
    @foreach($types as $key => [$class, $label])
        <a href="{{ route('admin.recycle.index', ['type' => $key]) }}" class="{{ $type === $key ? 'active' : '' }}">{{ __($label) }}<span class="count">{{ $counts[$key] }}</span></a>
    @endforeach
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-mobile">
            <thead><tr><th>{{ __('Record') }}</th><th>{{ __('Created') }}</th><th>{{ __('Deleted at') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="td-main"><span class="fw-600">{{ method_exists($item, 'logLabel') ? $item->logLabel() : '-' }}</span></td>
                    <td data-label="{{ __('Created') }}" class="small">{{ $item->created_at ? dt($item->created_at, true) : '-' }}</td>
                    <td data-label="{{ __('Deleted at') }}" class="small text-danger">{{ dt($item->deleted_at, true) }}</td>
                    <td class="td-actions text-end text-nowrap">
                        <form method="POST" action="{{ route('admin.recycle.restore', [$type, $item->unique_id]) }}" class="d-inline">@csrf
                            <button class="btn btn-sm btn-soft-success"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Restore') }}</button></form>
                        @if(auth()->user()->isSuperAdmin())
                            <form method="POST" action="{{ route('admin.recycle.destroy', [$type, $item->unique_id]) }}" class="d-inline" data-confirm="{{ __('Permanently delete this record? This cannot be undone.') }}">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-octagon me-1"></i>{{ __('Delete forever') }}</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4">@include('partials.empty', ['icon' => 'bi-trash3', 'title' => __('Recycle bin is empty'), 'text' => __('Nothing deleted in this section.')])</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $items])
</div>
@endsection
