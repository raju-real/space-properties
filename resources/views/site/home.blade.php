@extends('layouts.site')

@section('content')
@php
    $heroType = setting('hero_bg_type', 'default');
    $heroImg = setting('hero_image') ? asset('uploads/' . setting('hero_image')) : null;
    $heroVid = setting('hero_video') ? asset('uploads/' . setting('hero_video')) : null;
    [$or, $og, $ob] = sscanf(setting('hero_overlay_color', '#0f2a4a'), '#%02x%02x%02x');
    $ovA = ((int) setting('hero_overlay', 65)) / 100;
@endphp
<section class="site-hero hero-{{ $heroType }}"
         style="--hero-title: {{ setting('hero_title_color', '#ffffff') }}; --hero-text: {{ setting('hero_text_color', '#e6ebf2') }}; --hero-overlay: rgba({{ (int) $or }},{{ (int) $og }},{{ (int) $ob }},{{ $ovA }});{!! $heroType === 'image' && $heroImg ? ' background-image: url(' . e($heroImg) . ');' : '' !!}">
    @if($heroType === 'video' && $heroVid)
        <video class="hero-video" src="{{ $heroVid }}" @if($heroImg) poster="{{ $heroImg }}" @endif autoplay muted loop playsinline preload="auto" aria-hidden="true"></video>
    @endif
    @if($heroType !== 'default')<div class="hero-overlay"></div>@endif
    <div class="container position-relative">
        <div class="row"><div class="col-lg-8">
            <div class="text-uppercase small fw-bold mb-2" style="color:var(--spm-gold);letter-spacing:.14em">{{ setting('company_name') }}</div>
            @if(setting('hero_title'))
                <h1>{{ setting('hero_title') }}</h1>
            @else
                <h1>{!! __('Find your <span>perfect property</span> — land, flats, houses & commercial space') !!}</h1>
            @endif
            <p class="lead mt-3">{{ setting('hero_subtitle') ?: setting('company_tagline', __('Trusted property sales, purchase and rental service.')) }}</p>
        </div></div>
    </div>
</section>
<div class="container">
    <div class="hero-search">@include('site._search')</div>

    <div class="row g-3 mt-4">
        @foreach(opts('property_types') as $t => $typeLabel)
            @php $icon = opt_icon('property_types', $t); @endphp
            <div class="col-6 col-lg-3">
                <a href="{{ route('site.properties', ['type' => $t]) }}" class="type-tile text-decoration-none">
                    <span class="brand-mark" style="width:48px;height:48px;font-size:1.3rem"><i class="bi {{ $icon }}"></i></span>
                    <span><span class="d-block fw-bold">{{ $typeLabel }}</span><span class="small text-muted">{{ $typeCounts[$t] ?? 0 }} {{ __('listings') }}</span></span>
                </a>
            </div>
        @endforeach
    </div>

    @if($featured->count())
    <div class="d-flex justify-content-between align-items-end mt-5 mb-3">
        <h2 class="section-title mb-0"><small>{{ __('Hand-picked') }}</small>{{ __('Featured Properties') }}</h2>
    </div>
    <div class="row g-3">
        @foreach($featured as $p)<div class="col-md-6 col-lg-4">@include('site._card')</div>@endforeach
    </div>
    @endif

    <div class="d-flex justify-content-between align-items-end mt-5 mb-3">
        <h2 class="section-title mb-0"><small>{{ __('Just added') }}</small>{{ __('Latest Properties') }}</h2>
        <a href="{{ route('site.properties') }}" class="btn btn-outline-primary">{{ __('View all') }} <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        @forelse($latest as $p)<div class="col-md-6 col-lg-4">@include('site._card')</div>
        @empty<div class="col-12 text-center text-muted py-5">{{ __('No properties listed yet.') }}</div>@endforelse
    </div>

    <div class="card mt-5 border-0" style="background:var(--spm-navy);color:#fff">
        <div class="card-body p-4 d-md-flex justify-content-between align-items-center gap-3">
            <div><h3 class="fw-bold mb-1">{{ __("Can't find what you need?") }}</h3><div class="opacity-75">{{ __('Tell us your requirement — budget, location, size — and we will find it for you.') }}</div></div>
            <div class="d-flex gap-2 mt-3 mt-md-0">
                @if(setting('company_whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D+/', '', setting('company_whatsapp')) }}?text={{ rawurlencode(__('Hello, I am looking for a property.')) }}" target="_blank" rel="noopener" class="btn btn-success"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif
                @if(setting('company_phone'))<a href="tel:{{ setting('company_phone') }}" class="btn btn-light"><i class="bi bi-telephone me-1"></i>{{ __('Call us') }}</a>@endif
            </div>
        </div>
    </div>

    @if(setting('company_map'))
    <div class="row g-4 mt-4 align-items-stretch">
        <div class="col-lg-4">
            <h2 class="section-title mb-3"><small>{{ __('Contact') }}</small>{{ __('Visit our office') }}</h2>
            <ul class="list-unstyled contact-list">
                @if(setting('company_address'))<li><i class="bi bi-geo-alt"></i>{{ setting('company_address') }}</li>@endif
                @if(setting('company_phone'))<li><i class="bi bi-telephone"></i><a href="tel:{{ setting('company_phone') }}">{{ setting('company_phone') }}</a></li>@endif
                @if(setting('company_whatsapp'))<li><i class="bi bi-whatsapp"></i><a href="https://wa.me/{{ preg_replace('/\D+/', '', setting('company_whatsapp')) }}" target="_blank" rel="noopener">{{ setting('company_whatsapp') }}</a></li>@endif
                @if(setting('company_email'))<li><i class="bi bi-envelope"></i><a href="mailto:{{ setting('company_email') }}">{{ setting('company_email') }}</a></li>@endif
                @if(setting('company_facebook'))<li><i class="bi bi-facebook"></i><a href="{{ setting('company_facebook') }}" target="_blank" rel="noopener">{{ __('Facebook Page') }}</a></li>@endif
            </ul>
        </div>
        <div class="col-lg-8">
            <div class="ratio ratio-21x9 rounded-4 overflow-hidden border map-frame"><iframe src="{{ setting('company_map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Office location') }}" allowfullscreen></iframe></div>
        </div>
    </div>
    @endif
</div>
@endsection
