@extends('layouts.site')

@section('content')
@php
    $heroType = setting('hero_bg_type', 'default');
    $heroImg = setting('hero_image') ? asset('uploads/' . setting('hero_image')) : null;
    $heroVid = setting('hero_video') ? asset('uploads/' . setting('hero_video')) : null;
    [$or, $og, $ob] = sscanf(setting('hero_overlay_color', '#0f2a4a'), '#%02x%02x%02x');
    $ovA = ((int) setting('hero_overlay', 65)) / 100;
    $aboutImg = setting('about_image') ? asset('uploads/' . setting('about_image')) : asset('assets/img/about-default.jpg');
@endphp
<section class="site-hero hero-{{ $heroType }}"
         style="--hero-title: {{ setting('hero_title_color', '#ffffff') }}; --hero-text: {{ setting('hero_text_color', '#e6ebf2') }}; --hero-overlay: rgba({{ (int) $or }},{{ (int) $og }},{{ (int) $ob }},{{ $ovA }});{!! $heroType === 'image' && $heroImg ? ' background-image: url(' . e($heroImg) . ');' : '' !!}">
    @if($heroType === 'video' && $heroVid)
        <video class="hero-video" src="{{ $heroVid }}" @if($heroImg) poster="{{ $heroImg }}" @endif autoplay muted loop playsinline preload="auto" aria-hidden="true"></video>
    @endif
    @if($heroType !== 'default')<div class="hero-overlay"></div>@endif
    <div class="container position-relative">
        <div class="row"><div class="col-lg-9 col-xl-8 hero-in">
            <div><span class="eyebrow"><i class="bi bi-stars"></i>{{ setting('company_name') }}</span></div>
            @if(setting('hero_title'))
                <h1 class="mt-3">{{ setting('hero_title') }}</h1>
            @else
                <h1 class="mt-3">{!! __('Find your <span>perfect property</span> — land, flats, houses & commercial space') !!}</h1>
            @endif
            <p class="lead mt-3">{{ setting('hero_subtitle') ?: setting('company_tagline', __('Trusted property sales, purchase and rental service.')) }}</p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('site.properties') }}" class="btn btn-gold btn-lg btn-pill btn-arrow">{{ __('Explore properties') }} <i class="bi bi-arrow-right"></i></a>
                <a href="{{ route('site.contact') }}" class="btn btn-outline-light btn-lg btn-pill">{{ __('Talk to an expert') }}</a>
            </div>
            <div class="hero-points">
                <span><i class="bi bi-patch-check-fill"></i>{{ __('Verified documents') }}</span>
                <span><i class="bi bi-camera-video-fill"></i>{{ __('Photo & video tours') }}</span>
                <span><i class="bi bi-headset"></i>{{ __('Free site visits') }}</span>
            </div>
        </div></div>
    </div>
    <span class="hero-scroll" aria-hidden="true"></span>
</section>

<div class="container">
    <div class="hero-search bg-white" data-reveal="up">
        <div class="search-tabs">
            <button type="button" class="btn btn-sm btn-primary" data-search-tab="">{{ __('All') }}</button>
            @foreach(opts('property_purposes') as $pk => $pl)<button type="button" class="btn btn-sm btn-light" data-search-tab="{{ $pk }}">{{ $pl }}</button>@endforeach
        </div>
        @include('site._search')
    </div>
</div>

{{-- property types --}}
<section class="section pb-0">
    <div class="container">
        <div class="section-head" data-reveal="up">
            <span class="kicker">{{ __('Browse by type') }}</span>
            <h2>{{ __('What are you looking for?') }}</h2>
            <p>{{ __('From ready flats to land plots and office floors — pick a category to see every available property.') }}</p>
        </div>
        <div class="row g-3 g-lg-4 justify-content-center" data-reveal-group="0.1">
            @foreach(opts('property_types') as $t => $typeLabel)
                <div class="col-6 col-md-4 col-lg-3" data-reveal="up">
                    <a href="{{ route('site.properties', ['type' => $t]) }}" class="type-card">
                        <span class="ic"><i class="bi {{ opt_icon('property_types', $t) }}"></i></span>
                        <div class="name">{{ $typeLabel }}</div>
                        <div class="count">{{ num($typeCounts[$t] ?? 0) }} {{ __('listings') }}</div>
                        <span class="go"><i class="bi bi-arrow-right"></i></span>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- featured --}}
@if($featured->count())
<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4" data-reveal="up">
            <div class="section-head text-start mb-0">
                <span class="kicker">{{ __('Hand-picked') }}</span>
                <h2 class="mb-0">{{ __('Featured Properties') }}</h2>
            </div>
            <a href="{{ route('site.properties') }}" class="btn btn-outline-primary btn-pill btn-arrow">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4" data-reveal-group="0.1">
            @foreach($featured as $p)<div class="col-md-6 col-lg-4" data-reveal="up">@include('site._card')</div>@endforeach
        </div>
    </div>
</section>
@endif

{{-- about --}}
<section class="section section-muted">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" data-reveal="left">
                <div class="about-media">
                    <img src="{{ $aboutImg }}" alt="{{ site_text('about_title') }}" loading="lazy">
                    @if($stats['years'])<div class="exp-badge"><span class="n">{{ $stats['years'] }}+</span><span class="t">{!! __('Years of<br>experience') !!}</span></div>@endif
                </div>
            </div>
            <div class="col-lg-6" data-reveal="right">
                <span class="kicker">{{ __('About us') }}</span>
                <h2 class="display-title">{{ site_text('about_title') }}</h2>
                <p class="text-secondary fs-6 mt-3">{{ site_text('about_subtitle') }}</p>
                <ul class="check-list">
                    @foreach([1, 2, 3] as $i)@if(site_text("why_{$i}_title"))<li><i class="bi bi-check-lg"></i><span><strong>{{ site_text("why_{$i}_title") }}</strong> — {{ site_text("why_{$i}_text") }}</span></li>@endif @endforeach
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('site.about') }}" class="btn btn-primary btn-lg btn-pill btn-arrow">{{ __('More about us') }} <i class="bi bi-arrow-right"></i></a>
                    @if(setting('company_phone'))<a href="tel:{{ setting('company_phone') }}" class="btn btn-link text-decoration-none fw-semibold"><i class="bi bi-telephone-fill text-gold me-1"></i>{{ setting('company_phone') }}</a>@endif
                </div>
            </div>
        </div>
    </div>
</section>

@include('site._stats')

{{-- latest --}}
<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4" data-reveal="up">
            <div class="section-head text-start mb-0">
                <span class="kicker">{{ __('Just added') }}</span>
                <h2 class="mb-0">{{ __('Latest Properties') }}</h2>
            </div>
            <a href="{{ route('site.properties') }}" class="btn btn-outline-primary btn-pill btn-arrow">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4" data-reveal-group="0.08">
            @forelse($latest as $p)<div class="col-md-6 col-lg-4" data-reveal="up">@include('site._card')</div>
            @empty<div class="col-12 text-center text-muted py-5">{{ __('No properties listed yet.') }}</div>@endforelse
        </div>
    </div>
</section>

@include('site._why', ['muted' => true])

{{-- how it works --}}
<section class="section">
    <div class="container">
        <div class="section-head" data-reveal="up">
            <span class="kicker">{{ __('How it works') }}</span>
            <h2>{{ __('Your new property in four easy steps') }}</h2>
        </div>
        <div class="row g-4 steps" data-reveal-group="0.15">
            @foreach([
                ['bi-search', __('Tell us what you need'), __('Search our listings or send us your budget, area and size.')],
                ['bi-car-front', __('Visit with our team'), __('We arrange free guided visits at a time that suits you.')],
                ['bi-file-earmark-check', __('Check and agree'), __('Our legal team checks every document before you pay anything.')],
                ['bi-house-heart', __('Move in or hand over'), __('We stay with you until registration, keys and handover.')],
            ] as [$icon, $h, $t])
                <div class="col-sm-6 col-lg-3 step" data-reveal="up">
                    <div class="num"><i class="bi {{ $icon }}"></i></div>
                    <h3>{{ $h }}</h3>
                    <p class="mb-0">{{ $t }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@include('site._testimonials')
@include('site._cta')

@if(setting('company_map'))
<section class="section pt-4">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-4" data-reveal="left">
                <span class="kicker">{{ __('Contact') }}</span>
                <h2 class="display-title mb-3">{{ __('Visit our office') }}</h2>
                <ul class="list-unstyled contact-list">
                    @if(setting('company_address'))<li><i class="bi bi-geo-alt"></i>{{ setting('company_address') }}</li>@endif
                    @if(setting('company_phone'))<li><i class="bi bi-telephone"></i><a href="tel:{{ setting('company_phone') }}">{{ setting('company_phone') }}</a></li>@endif
                    @if(setting('company_whatsapp'))<li><i class="bi bi-whatsapp"></i><a href="https://wa.me/{{ preg_replace('/\D+/', '', setting('company_whatsapp')) }}" target="_blank" rel="noopener">{{ setting('company_whatsapp') }}</a></li>@endif
                    @if(setting('company_email'))<li><i class="bi bi-envelope"></i><a href="mailto:{{ setting('company_email') }}">{{ setting('company_email') }}</a></li>@endif
                    @if(site_text('office_hours'))<li><i class="bi bi-clock"></i>{{ site_text('office_hours') }}</li>@endif
                </ul>
                <a href="{{ route('site.contact') }}" class="btn btn-primary btn-pill btn-arrow mt-2">{{ __('Send a message') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="col-lg-8" data-reveal="right">
                <div class="ratio ratio-21x9 rounded-4 overflow-hidden border map-frame h-100" style="min-height:320px"><iframe src="{{ setting('company_map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Office location') }}" allowfullscreen></iframe></div>
            </div>
        </div>
    </div>
</section>
@endif
@endsection
