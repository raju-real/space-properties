{{-- Searchable client picker. Vars: $selected (Client|null), $name (default client_id), $required, $col, $label --}}
@php
    $name = $name ?? 'client_id';
    $sel = $selected ?? (old($name) ? \App\Models\Client::find(old($name)) : null);
@endphp
<div class="{{ $col ?? 'col-md-6' }}">
    <label class="form-label d-flex justify-content-between">
        <span>{{ $label ?? __('Client') }} @if($required ?? true)<span class="req">*</span>@endif</span>
        @if(auth()->user()->canAccess('clients') && ($allowNew ?? true))
            <a href="{{ route('admin.clients.create', ['redirect_to' => url()->full()]) }}" class="small fw-normal"><i class="bi bi-plus"></i> {{ __('New client') }}</a>
        @endif
    </label>
    <select name="{{ $name }}" class="form-select" data-remote="{{ route('admin.lookup.clients') }}" placeholder="{{ __('Search name / mobile / ID') }}" @if($required ?? true) required @endif>
        @if($sel)<option value="{{ $sel->id }}" selected>{{ $sel->selectLabel() }}</option>@endif
    </select>
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
