@php $quotes = site_testimonials(); @endphp
@if($quotes)
<section class="section section-muted">
    <div class="container">
        <div class="section-head" data-reveal="up">
            <span class="kicker">{{ __('Testimonials') }}</span>
            <h2>{{ __('What our clients say') }}</h2>
        </div>
        <div class="row g-4 justify-content-center" data-reveal-group="0.15">
            @foreach($quotes as $q)
                <div class="col-md-6 col-lg-4" data-reveal="up">
                    <div class="quote-card">
                        <i class="bi bi-quote mark"></i>
                        <div class="stars">@for($s = 0; $s < 5; $s++)<i class="bi bi-star-fill"></i>@endfor</div>
                        <p class="mb-0">{{ $q['text'] }}</p>
                        <div class="who">
                            <span class="avatar avatar-gold">{{ mb_strtoupper(mb_substr($q['name'], 0, 1)) }}{{ mb_strtoupper(mb_substr(\Illuminate\Support\Str::afterLast($q['name'], ' '), 0, 1)) }}</span>
                            <div><div class="n">{{ $q['name'] }}</div><div class="r">{{ $q['role'] }}</div></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
