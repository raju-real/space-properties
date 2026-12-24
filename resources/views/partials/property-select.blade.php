{{-- Searchable property picker. Vars: $selected (Property|null), $name, $required, $col, $label, $priceTarget --}}
@php
    $name = $name ?? 'property_id';
    $sel = old($name) ? \App\Models\Property::withTrashed()->where('unique_id', old($name))->first() : ($selected ?? null);
@endphp
<div class="{{ $col ?? 'col-md-6' }}">
    <label class="form-label">{{ $label ?? __('Property') }} @if($required ?? true)<span class="req">*</span>@endif</label>
    <select name="{{ $name }}" class="form-select" data-remote="{{ route('admin.lookup.properties', ['all' => $all ?? 0]) }}" placeholder="{{ __('Search property ID / title / location') }}"
            @if(! empty($priceTarget)) data-price-target="{{ $priceTarget }}" @endif @if($required ?? true) required @endif>
        @if($sel)<option value="{{ $sel->unique_id }}" selected>{{ $sel->code }} - {{ $sel->title }} ({{ $sel->location }})</option>@endif
    </select>
    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
