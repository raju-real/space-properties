{{-- Lead priority badge: @include('partials.priority', ['key' => $lead->priority]). Colour follows the option's place in the list (first = most urgent). --}}
@if(! empty($key))
    @php
        $order = array_keys(config('crm.lead_priorities_all', config('crm.lead_priorities', [])));
        $pos = array_search($key, $order, true);
        $colors = ['danger', 'warning', 'info', 'secondary'];
        $color = $colors[$pos === false ? 3 : min($pos, 3)];
    @endphp
    <span class="badge badge-soft-{{ $color }} {{ $class ?? '' }}"><i class="bi {{ opt_icon('lead_priorities', $key, 'bi-flag') }} me-1"></i>{{ opt_label('lead_priorities', $key) }}</span>
@endif
