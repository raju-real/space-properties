<div class="small text-muted mt-2">
    <i class="bi bi-magic me-1"></i>{{ __('These words are filled in when the agreement is printed:') }}
    @foreach(['[tenant_name]', '[tenant_nid]', '[tenant_mobile]', '[owner_name]', '[building]', '[address]', '[unit]', '[floor]', '[total_rent]', '[deposit]', '[advance]', '[start_date]', '[end_date]', '[due_day]', '[notice_months]', '[company]'] as $t)<code class="me-1">{{ $t }}</code>@endforeach
</div>
