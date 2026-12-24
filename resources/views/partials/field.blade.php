{{--
    Generic form field.
    @include('partials.field', ['name' => 'title', 'label' => __('Title'), 'value' => $model->title, 'required' => true,
             'type' => 'text|number|money|date|datetime|time|email|tel|select|textarea|password', 'options' => [], 'col' => 'col-md-6'])
    Optional: 'list' => 'property_types' (dynamic dropdown; keeps a deactivated value), 'editor' => true|'full' (CKEditor), 'placeholder'
              'quick' => true  (with 'list': a + button beside the label adds a new value in a modal; settings permission only)
--}}
@php
    $type = $type ?? 'text';
    $id = $id ?? 'f_' . str_replace(['[', ']', '.'], '_', $name);
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $val = old($dotName, $value ?? null);
    if ($val instanceof \DateTimeInterface) {
        $val = $type === 'datetime' ? $val->format('Y-m-d\TH:i') : $val->format('Y-m-d');
    } elseif ($type === 'datetime' && $val) {
        $val = \Illuminate\Support\Carbon::parse($val)->format('Y-m-d\TH:i');
    }
    if (in_array($type, ['number', 'money']) && is_numeric($val)) $val = num($val);
    $required = $required ?? false;
    $invalid = $errors->has($dotName) ? ' is-invalid' : '';
    $plainLabel = trim(strip_tags((string) ($label ?? '')));
    if (! isset($placeholder)) {
        $placeholder = $plainLabel === '' ? '' : (in_array($type, ['number', 'money']) ? '0' : (in_array($type, ['date', 'datetime', 'time']) ? __('Select :label', ['label' => $plainLabel]) : __('Enter :label', ['label' => $plainLabel])));
    }
@endphp
<div class="{{ $col ?? 'col-md-6' }}">
    @if(! empty($label))
        <label for="{{ $id }}" class="form-label">{{ $label }} @if($required)<span class="req">*</span>@endif
            @if(! empty($quick) && ! empty($list))@include('partials.quick-add', ['list' => $list, 'target' => '#' . $id])@endif</label>
    @endif
    @if($type === 'select')
        <select name="{{ $name }}" id="{{ $id }}" class="form-select{{ $invalid }}" @if($required) required @endif {!! $attrs ?? '' !!}>
            @if(($empty ?? true) !== false)<option value="">{{ $empty ?? ($plainLabel !== '' ? __('Select :label', ['label' => $plainLabel]) : __('-- Select --')) }}</option>@endif
            @foreach($options ?? [] as $k => $optLabel)
                <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $optLabel }}</option>
            @endforeach
            {{-- a dynamic option that was deactivated later stays selectable on old records --}}
            @if(! empty($list) && (string) $val !== '' && ! array_key_exists((string) $val, $options ?? []))
                <option value="{{ $val }}" selected>{{ opt_label($list, $val) }} ({{ __('Inactive') }})</option>
            @endif
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows ?? 3 }}" class="form-control{{ $invalid }}" placeholder="{{ $placeholder }}" @if(! empty($editor)) data-editor="{{ $editor === true ? 'basic' : $editor }}" @endif @if($required) required @endif {!! $attrs ?? '' !!}>{{ $val }}</textarea>
    @else
        @if($type === 'money')<div class="input-group">
            <span class="input-group-text">{{ config('crm.currency') }}</span>@endif
        <input type="{{ ['money' => 'number', 'datetime' => 'datetime-local'][$type] ?? $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ $type === 'password' ? '' : $val }}"
               class="form-control{{ $invalid }}" placeholder="{{ $placeholder }}"
               @if(in_array($type, ['number', 'money'])) step="{{ $step ?? 'any' }}" min="{{ $min ?? 0 }}" @endif
               @if($required) required @endif {!! $attrs ?? '' !!}>
        @if($type === 'money')</div>@endif
    @endif
    @if(! empty($help))<div class="form-text">{{ $help }}</div>@endif
    @error($dotName)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
