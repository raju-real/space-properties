{{-- "Why choose us" cards, text edited in Settings -> Website Content --}}
<section class="section {{ $muted ?? false ? 'section-muted' : '' }}">
    <div class="container">
        <div class="section-head" data-reveal="up">
            <span class="kicker">{{ __('Why choose us') }}</span>
            <h2>{{ __('Buying, selling or renting, made simple') }}</h2>
            <p>{{ __('We take care of the search, the paperwork and the negotiation, so you can make your decision with confidence.') }}</p>
        </div>
        <div class="row g-4" data-reveal-group="0.12">
            @foreach([1, 2, 3, 4] as $i)
                @if(site_text("why_{$i}_title"))
                <div class="col-sm-6 col-lg-3" data-reveal="up">
                    <div class="why-card">
                        <div class="ic"><i class="bi {{ site_text("why_{$i}_icon") ?: 'bi-check2-circle' }}"></i></div>
                        <h3>{{ site_text("why_{$i}_title") }}</h3>
                        <p>{{ site_text("why_{$i}_text") }}</p>
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
