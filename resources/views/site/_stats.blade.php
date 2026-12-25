{{-- Animated numbers band (home + About). Numbers are edited in Settings -> Website Content; listings are counted live. --}}
<section class="stats-band section-sm">
    <div class="container">
        <div class="row g-4" data-reveal-group="0.12">
            <div class="col-6 col-lg-3" data-reveal="up"><div class="stat-item"><div class="ic"><i class="bi bi-award"></i></div><div class="n" data-count="{{ $stats['years'] }}" data-suffix="+">{{ $stats['years'] }}+</div><div class="t">{{ __('Years of experience') }}</div></div></div>
            <div class="col-6 col-lg-3" data-reveal="up"><div class="stat-item"><div class="ic"><i class="bi bi-emoji-smile"></i></div><div class="n" data-count="{{ $stats['clients'] }}" data-suffix="+">{{ $stats['clients'] }}+</div><div class="t">{{ __('Happy clients') }}</div></div></div>
            <div class="col-6 col-lg-3" data-reveal="up"><div class="stat-item"><div class="ic"><i class="bi bi-key"></i></div><div class="n" data-count="{{ $stats['deals'] }}" data-suffix="+">{{ $stats['deals'] }}+</div><div class="t">{{ __('Deals closed') }}</div></div></div>
            <div class="col-6 col-lg-3" data-reveal="up"><div class="stat-item"><div class="ic"><i class="bi bi-buildings"></i></div><div class="n" data-count="{{ $stats['listings'] }}">{{ $stats['listings'] }}</div><div class="t">{{ __('Properties listed now') }}</div></div></div>
        </div>
    </div>
</section>
