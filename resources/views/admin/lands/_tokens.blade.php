<div class="small text-muted mt-2">
    <i class="bi bi-magic me-1"></i>{{ __('These words are filled in when the lease is printed:') }}
    @foreach(['[lessee_name]', '[lessee_mobile]', '[lessee_address]', '[owner_name]', '[property]', '[property_id]', '[address]', '[portion]', '[land_area]', '[land_use]', '[rent]', '[cycle]', '[per]', '[increment]', '[deposit]', '[advance]', '[start_date]', '[end_date]', '[due_days]', '[notice_months]', '[company]'] as $t)<code class="me-1">{{ $t }}</code>@endforeach
</div>
