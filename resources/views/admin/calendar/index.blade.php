@extends('layouts.admin')
@section('title', __('Activity Calendar'))

@section('content')
@php
    $u = auth()->user();
    $loc = app()->getLocale();
    $prev = $month->copy()->subMonth()->format('Y-m');
    $next = $month->copy()->addMonth()->format('Y-m');
    $keep = array_filter(['staff' => uid_input('staff'), 'mine' => $mine ? 1 : null]);
    $todayKey = today()->format('Y-m-d');
    $weekdays = [__('Sun'), __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat')];
@endphp
<div class="page-head">
    <div>
        <h1>{{ __('Activity Calendar') }}</h1>
        <div class="crumbs">{{ __('Follow-ups, site visits, sales, payments and rentals, date by date. Click a date to see everything on it.') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <button type="button" class="btn btn-gold" data-cal-open="{{ $todayKey }}"><i class="bi bi-calendar-day me-1"></i>{{ __("Today's agenda") }}</button>
        @if($u->canAccess('followups'))
            <a href="{{ route('admin.follow-ups.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('New Follow-up') }}</a>
        @endif
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" action="{{ route('admin.calendar') }}" class="row g-2 align-items-center" data-auto-filter>
            <div class="col-auto">
                <div class="btn-group">
                    <a href="{{ route('admin.calendar', ['month' => $prev] + $keep) }}" class="btn btn-light" title="{{ __('Previous month') }}"><i class="bi bi-chevron-left"></i></a>
                    <a href="{{ route('admin.calendar', $keep) }}" class="btn btn-light fw-600">{{ __('Today') }}</a>
                    <a href="{{ route('admin.calendar', ['month' => $next] + $keep) }}" class="btn btn-light" title="{{ __('Next month') }}"><i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
            <div class="col-auto"><h2 class="h5 fw-bold mb-0 cal-title">{{ $month->copy()->locale($loc)->translatedFormat('F Y') }}</h2></div>
            <div class="col-6 col-md-3 col-xl-2 ms-md-auto">
                <input placeholder="{{ __('Select month') }}" type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-control" onchange="this.form.submit()" aria-label="{{ __('Month') }}">
            </div>
            @if($staff && count($staff))
                <div class="col-6 col-md-3 col-xl-2">
                    <select name="staff" class="form-select">
                        <option value="">{{ __('All staff') }}</option>
                        @foreach($staff as $s)<option value="{{ $s->unique_id }}" @selected(uid_input('staff') === $s->unique_id)>{{ $s->name }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div class="col-auto">
                <div class="form-check form-switch mb-0">
                    <input type="hidden" name="mine" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="mine" value="1" id="calMine" @checked($mine) onchange="this.form.submit()">
                    <label class="form-check-label small" for="calMine">{{ __('Only mine') }}</label>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- legend: click a type to show / hide it --}}
<div class="cal-legend mb-3">
    @foreach($kinds as $k => $kind)
        <button type="button" class="cal-legend-item" data-kind-toggle="{{ $k }}" style="--kind: {{ $kind['color'] }}">
            <i class="bi {{ $kind['icon'] }}"></i>{{ $kind['label'] }}<span class="count">{{ $totals[$k] ?? 0 }}</span>
        </button>
    @endforeach
</div>

<div class="card cal-card">
    <div class="cal-grid cal-head">
        @foreach($weekdays as $i => $w)<div class="cal-wd {{ $i === 5 ? 'weekend' : '' }}">{{ $w }}</div>@endforeach
    </div>
    <div class="cal-grid">
        @for($d = $start->copy(); $d->lte($end); $d->addDay())
            @php
                $key = $d->format('Y-m-d');
                $list = $events[$key] ?? [];
                $other = $d->month !== $month->month;
            @endphp
            <div class="cal-day {{ $other ? 'other' : '' }} {{ $key === $todayKey ? 'today' : '' }} {{ $d->dayOfWeek === 5 ? 'weekend' : '' }} {{ $list ? 'has' : '' }}"
                 data-cal-open="{{ $key }}" role="button" tabindex="0" aria-label="{{ $d->copy()->locale($loc)->translatedFormat('j F') }}: {{ count($list) }}">
                <div class="cal-num">{{ $loc === 'bn' ? strtr($d->day, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $d->day }}</div>
                <div class="cal-items">
                    @foreach($list as $i => $e)
                        <div class="cal-chip" data-kind="{{ $e['kind'] }}" style="--kind: {{ $kinds[$e['kind']]['color'] }}" title="{{ $kinds[$e['kind']]['label'] }}: {{ $e['title'] }}">
                            <i class="bi {{ $kinds[$e['kind']]['icon'] }}"></i>@if($e['time'])<b>{{ $e['time'] }}</b>@endif<span>{{ $e['title'] }}</span>
                        </div>
                    @endforeach
                    <div class="cal-more" hidden></div>
                </div>
                <div class="cal-dots">
                    @foreach(collect($list)->groupBy('kind') as $k => $g)<span class="dot" data-kind="{{ $k }}" style="--kind: {{ $kinds[$k]['color'] }}">{{ count($g) }}</span>@endforeach
                </div>
            </div>
        @endfor
    </div>
</div>

@include('admin.calendar._modal')
@endsection

@push('scripts')
<script>
(function () {
    // legend: click a type to show / hide it (remembered, shared with the day pop-up and the dashboard)
    const cal = window.spmCalendar;
    function layout() {
        document.querySelectorAll('[data-kind-toggle]').forEach(b => b.classList.toggle('off', cal.hidden.has(b.dataset.kindToggle)));
        document.querySelectorAll('.cal-day').forEach(day => {
            let shown = 0, extra = 0;
            day.querySelectorAll('.cal-chip').forEach(chip => {
                const visible = !cal.hidden.has(chip.dataset.kind);
                if (visible && shown < 3) { chip.hidden = false; shown++; } else { chip.hidden = true; if (visible) extra++; }
            });
            const more = day.querySelector('.cal-more');
            more.hidden = !extra; more.textContent = '+' + extra + ' ' + cal.more;
            day.querySelectorAll('.cal-dots .dot').forEach(d => d.hidden = cal.hidden.has(d.dataset.kind));
        });
    }
    document.querySelectorAll('[data-kind-toggle]').forEach(btn => btn.addEventListener('click', () => {
        const k = btn.dataset.kindToggle;
        cal.hidden.has(k) ? cal.hidden.delete(k) : cal.hidden.add(k);
        cal.store();
        layout();
    }));
    layout();
})();
</script>
@endpush
