<div class="col-auto d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-funnel"></i><span class="d-none d-xl-inline ms-1">{{ __('Filter') }}</span></button>
    <a href="{{ $reset ?? url()->current() }}" class="btn btn-light" title="{{ __('Reset') }}" data-bs-toggle="tooltip"><i class="bi bi-arrow-counterclockwise"></i></a>
</div>
