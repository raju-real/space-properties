{{--
    Dashboard widget: this month's mini calendar + the next 7 days' agenda.
    Vars: $calendar = ['start', 'end', 'events', 'kinds'] from DashboardController.
--}}
@php
    $loc = app()->getLocale();
    $evs = $calendar['events'];
    $kinds = $calendar['kinds'];
    $month = today()->startOfMonth();
    $todayKey = today()->format('Y-m-d');
    $bnDigits = fn ($n) => $loc === 'bn' ? strtr((string) $n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']) : $n;
    $weekdays = [__('Sun'), __('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat')];
    $gridEnd = $month->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SATURDAY);
    $weekTotal = 0;
    for ($i = 0; $i < 7; $i++) $weekTotal += count($evs[today()->addDays($i)->format('Y-m-d')] ?? []);
@endphp
<div class="row g-3 mb-3">
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header">
                <span class="title"><i class="bi bi-calendar3"></i>{{ $month->copy()->locale($loc)->translatedFormat('F Y') }}</span>
                <a href="{{ route('admin.calendar') }}" class="small">{{ __('Open calendar') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="card-body p-2">
                <div class="mini-cal">
                    @foreach($weekdays as $i => $w)<div class="mc-wd {{ $i === 5 ? 'weekend' : '' }}">{{ $w }}</div>@endforeach
                    @for($d = $calendar['start']->copy(); $d->lte($gridEnd); $d->addDay())
                        @php
                            $key = $d->format('Y-m-d');
                            $list = $evs[$key] ?? [];
                            $byKind = collect($list)->groupBy('kind');
                        @endphp
                        <div class="mc-day {{ $d->month !== $month->month ? 'other' : '' }} {{ $key === $todayKey ? 'today' : '' }} {{ $d->lt(today()) ? 'past' : '' }} {{ $list ? 'has' : '' }}"
                             data-cal-open="{{ $key }}" role="button" tabindex="0"
                             title="{{ $d->copy()->locale($loc)->translatedFormat('j F') }}{{ $list ? ': ' . $byKind->map(fn ($g, $k) => $kinds[$k]['label'] . ' ' . count($g))->implode(', ') : '' }}">
                            <span class="mc-num">{{ $bnDigits($d->day) }}</span>
                            @if($list)
                                <span class="mc-dots">@foreach($byKind->take(4) as $k => $g)<i style="background: {{ $kinds[$k]['color'] }}"></i>@endforeach</span>
                                <span class="mc-count">{{ $bnDigits(count($list)) }}</span>
                            @endif
                        </div>
                    @endfor
                </div>
                <div class="mc-legend">
                    @foreach($kinds as $k => $kind)<span><i style="background: {{ $kind['color'] }}"></i>{{ $kind['label'] }}</span>@endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header">
                <span class="title"><i class="bi bi-calendar-week"></i>{{ __('Next 7 days') }} <span class="badge badge-soft-primary ms-1">{{ $bnDigits($weekTotal) }}</span></span>
                <button type="button" class="btn btn-sm btn-gold" data-cal-open="{{ $todayKey }}"><i class="bi bi-calendar-day me-1"></i>{{ __("Today's agenda") }}</button>
            </div>
            <div class="agenda">
                @for($i = 0; $i < 7; $i++)
                    @php
                        $day = today()->addDays($i);
                        $key = $day->format('Y-m-d');
                        $list = $evs[$key] ?? [];
                    @endphp
                    <div class="agenda-day {{ $i === 0 ? 'is-today' : '' }} {{ $list ? '' : 'empty' }}">
                        <div class="agenda-date" data-cal-open="{{ $key }}" role="button" tabindex="0">
                            <span class="ad-day">{{ $bnDigits($day->day) }}</span>
                            <span class="ad-wd">{{ $i === 0 ? __('Today') : ($i === 1 ? __('Tomorrow') : $day->copy()->locale($loc)->translatedFormat('D')) }}</span>
                        </div>
                        <div class="agenda-items">
                            @forelse(array_slice($list, 0, 4) as $e)
                                <div class="agenda-item" style="--kind: {{ $kinds[$e['kind']]['color'] }}">
                                    <i class="bi {{ $kinds[$e['kind']]['icon'] }}"></i>
                                    <span class="ai-time">{{ $e['timeLabel'] ?? '' }}</span>
                                    <span class="ai-text">
                                        @if($e['url'])<a href="{{ $e['url'] }}">{{ $e['title'] }}</a>@else{{ $e['title'] }}@endif
                                        @if($e['sub'])<span class="ai-sub">{{ \Illuminate\Support\Str::limit($e['sub'], 70) }}</span>@endif
                                    </span>
                                    @if($e['status'])<span class="badge badge-soft-{{ $e['statusColor'] ?: 'secondary' }} d-none d-sm-inline-block">{{ $e['status'] }}</span>@endif
                                </div>
                            @empty
                                <div class="agenda-none">{{ __('Nothing scheduled') }}</div>
                            @endforelse
                            @if(count($list) > 4)
                                <button type="button" class="btn btn-link btn-sm p-0 agenda-more" data-cal-open="{{ $key }}">+{{ $bnDigits(count($list) - 4) }} {{ __('more') }}</button>
                            @endif
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
</div>

@include('admin.calendar._modal', ['events' => $evs, 'kinds' => $kinds])
