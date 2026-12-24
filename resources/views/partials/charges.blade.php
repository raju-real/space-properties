{{--
    Monthly charges of a unit / agreement / bill + the total, which adds itself up but can be typed over.
    Vars: $charges (array key => amount), $total, $totalName ('total_rent'), $totalLabel, $idPrefix
--}}
@php
    $charges = (array) old('charges', $charges ?? []);
    $types = opts('building_charges');
    foreach ($charges as $k => $v) {
        if (! array_key_exists($k, $types) && (float) $v != 0) $types[$k] = opt_label('building_charges', $k) . ' (' . __('Inactive') . ')';
    }
    $totalName = $totalName ?? 'total_rent';
    $totalVal = old($totalName, $total ?? null);
    $idPrefix = $idPrefix ?? 'ch';
@endphp
<div class="charges-box" data-charge-box>
    <div class="row g-2">
        @foreach($types as $key => $label)
            <div class="col-6 col-md-4 col-xl-3">
                <label class="form-label small mb-1" for="{{ $idPrefix }}_{{ $key }}">{{ $label }}</label>
                <div class="input-group">
                    <span class="input-group-text">{{ config('crm.currency') }}</span>
                    <input type="number" name="charges[{{ $key }}]" id="{{ $idPrefix }}_{{ $key }}" value="{{ isset($charges[$key]) && $charges[$key] !== '' ? num($charges[$key]) : '' }}"
                           class="form-control @error('charges.' . $key) is-invalid @enderror" step="any" min="0" placeholder="0" data-charge>
                </div>
            </div>
        @endforeach
    </div>
    <div class="charges-total mt-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label fw-600" for="{{ $idPrefix }}_total">{{ $totalLabel ?? __('Total monthly rent') }} <span class="req">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">{{ config('crm.currency') }}</span>
                    <input type="number" name="{{ $totalName }}" id="{{ $idPrefix }}_total" value="{{ $totalVal !== null && $totalVal !== '' ? num($totalVal) : '' }}" step="any" min="0" required
                           class="form-control fw-bold @error($totalName) is-invalid @enderror" placeholder="0" data-charge-total>
                    <button type="button" class="btn btn-outline-secondary" data-charge-recalc title="{{ __('Add up the charges again') }}" data-bs-toggle="tooltip"><i class="bi bi-calculator"></i></button>
                </div>
                @error($totalName)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-7 small text-muted" data-charge-hint>
                {{ __('Sum of the charges') }}: <b data-charge-sum>0</b>
                <span class="charge-manual badge badge-soft-warning ms-1" data-charge-manual hidden>{{ __('Changed by hand') }}</span>
                <div>{{ __('The total adds itself up from the charges. You can type a different total (for example a discount).') }}
                    @if(auth()->user()->canAccess('settings'))<a href="{{ route('admin.options.index', ['list' => 'building_charges']) }}" target="_blank" class="ms-1">{{ __('Charge types') }} <i class="bi bi-box-arrow-up-right"></i></a>@endif</div>
            </div>
        </div>
    </div>
</div>
