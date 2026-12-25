@extends('layouts.admin')
@section('title', __('Dropdown Options'))

@section('content')
@php $meta = $lists[$list]; $e = $editing; $withCode = ! empty($meta['short_code']); @endphp
<div class="page-head">
    <div>
        @if(in_array(request('list'), ['property_types', 'property_purposes'], true))
            <h1>{{ __($meta['label']) }}</h1>
            <div class="crumbs"><a href="{{ route('admin.properties.index') }}">{{ __('Properties') }}</a> / {{ __($meta['label']) }}</div>
        @else
            <h1>{{ __('Dropdown Options') }}</h1>
            <div class="crumbs"><a href="{{ route('admin.settings.index') }}">{{ __('Settings') }}</a> / {{ __($meta['label']) }}</div>
        @endif
    </div>
</div>

<div class="status-tabs">
    @foreach($lists as $key => $l)
        <a href="{{ route('admin.options.index', ['list' => $key]) }}" class="{{ $list === $key ? 'active' : '' }}">{{ __($l['label']) }}<span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-{{ $e ? 'pencil' : 'plus-circle' }}"></i>{{ $e ? __('Edit option') : __('Add option') }}</span>
                @if($e)<a href="{{ route('admin.options.index', ['list' => $list]) }}" class="small">{{ __('Cancel edit') }}</a>@endif</div>
            <div class="card-body">
                <form method="POST" action="{{ $e ? route('admin.options.update', $e) : route('admin.options.store') }}" class="row g-3">
                    @csrf @if($e) @method('PUT') @endif
                    <input type="hidden" name="list" value="{{ $list }}">
                    @include('partials.field', ['name' => 'label_en', 'label' => __('Name (English)'), 'value' => $e->label_en ?? null, 'required' => true, 'col' => 'col-12', 'placeholder' => __('e.g. Duplex')])
                    @include('partials.field', ['name' => 'label_bn', 'label' => __('Name (Bengali)'), 'value' => $e->label_bn ?? null, 'col' => 'col-12', 'placeholder' => __('e.g. ডুপ্লেক্স')])
                    @if($withCode)
                        @include('partials.field', ['name' => 'short_code', 'label' => __('Short code'), 'value' => $e->short_code ?? null, 'col' => 'col-12', 'placeholder' => __('e.g. F'),
                            'attrs' => 'maxlength="5" pattern="[A-Za-z0-9]{1,5}" style="text-transform:uppercase" data-pattern-message="' . e(__('Short code: 1 to 5 letters or numbers, e.g. F.')) . '"',
                            'help' => __('Used in property IDs, e.g. F-00012. Leave blank to use the first letter. Changing it affects new properties only.')])
                    @endif
                    @if(! empty($meta['icon']))
                        <div class="col-8">
                            <label class="form-label">{{ __('Icon') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi {{ old('icon', $e->icon ?? 'bi-house') }}" id="iconPreview"></i></span>
                                <input type="text" name="icon" value="{{ old('icon', $e->icon ?? 'bi-house') }}" class="form-control @error('icon') is-invalid @enderror" placeholder="bi-house" oninput="document.getElementById('iconPreview').className='bi '+this.value">
                            </div>
                            <div class="form-text">{{ __('Any Bootstrap icon name, e.g. bi-building, bi-shop, bi-tree') }}</div>
                            @error('icon')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    @endif
                    @include('partials.field', ['name' => 'sort', 'label' => __('Order'), 'type' => 'number', 'value' => $e->sort ?? null, 'col' => empty($meta['icon']) ? 'col-12' : 'col-4', 'placeholder' => __('Auto')])
                    @if($e)<div class="col-12 small text-muted">{{ __('Stored key') }}: <code>{{ $e->key }}</code> — {{ __('the key never changes, so existing records keep their value.') }}</div>@endif
                    <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>{{ $e ? __('Update') : __('Add') }}</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card table-card">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>#</th>@if($withCode)<th>{{ __('Short code') }}</th>@endif<th>{{ __('Name (English)') }}</th><th>{{ __('Name (Bengali)') }}</th><th>{{ __('Used by') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @forelse($options as $o)
                        <tr class="{{ $o->is_active ? '' : 'row-inactive' }}">
                            <td class="td-main text-muted">{{ $o->sort }}</td>
                            @if($withCode)<td data-label="{{ __('Short code') }}"><span class="code-pill">{{ $o->short_code ?: '—' }}</span></td>@endif
                            <td data-label="{{ __('Name (English)') }}">@if($o->icon)<i class="bi {{ $o->icon }} me-1 text-gold"></i>@endif<span class="fw-600">{{ $o->label_en }}</span>
                                @if($o->is_system)<span class="badge badge-soft-secondary ms-1" title="{{ __('Used by the system: can be renamed, not deleted') }}" data-bs-toggle="tooltip">{{ __('System') }}</span>@endif
                                <div class="cell-sub"><code>{{ $o->key }}</code></div></td>
                            <td data-label="{{ __('Name (Bengali)') }}">{{ $o->label_bn ?: '—' }}</td>
                            <td data-label="{{ __('Used by') }}">{{ $o->usage }} {{ __('records') }}</td>
                            <td data-label="{{ __('Status') }}">
                                <form method="POST" action="{{ route('admin.options.toggle', $o) }}" class="m-0">@csrf @method('PATCH')
                                    <div class="form-check form-switch m-0" title="{{ __('Switch on / off') }}">
                                        <input class="form-check-input" type="checkbox" role="switch" id="opt{{ $o->unique_id }}" @checked($o->is_active) onchange="this.disabled=true;this.form.submit()">
                                        <label class="form-check-label small {{ $o->is_active ? 'text-success' : 'text-muted' }}" for="opt{{ $o->unique_id }}">{{ $o->is_active ? __('Active') : __('Inactive') }}</label>
                                    </div></form>
                            </td>
                            <td class="td-actions text-end text-nowrap">
                                <a href="{{ route('admin.options.index', ['list' => $list, 'edit' => $o->unique_id]) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Edit') }}"><i class="bi bi-pencil"></i></a>
                                @if(! $o->is_system && ! $o->usage)
                                    <form method="POST" action="{{ route('admin.options.destroy', $o) }}" class="d-inline" data-confirm="{{ __('Delete this option?') }}">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-icon btn-outline-danger" title="{{ __('Delete') }}"><i class="bi bi-trash"></i></button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $withCode ? 7 : 6 }}">@include('partials.empty', ['icon' => 'bi-list-ul'])</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3 small text-muted border-top"><i class="bi bi-info-circle me-1"></i>{{ __('Inactive options are hidden from forms and filters, but old records keep showing their value. Options in use cannot be deleted.') }}</div>
        </div>
    </div>
</div>
@endsection
