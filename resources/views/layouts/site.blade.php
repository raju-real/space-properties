<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f2a4a">
    <title>@yield('title', setting('company_name'))</title>
    <meta name="description" content="@yield('description', setting('company_tagline', __('Land, flats, houses and commercial space for sale and rent.')))">
    <link rel="icon" href="{{ asset('assets/img/icon-192.png') }}">
    <script>document.documentElement.classList.add('js');</script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=8">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}?v=3">
</head>
<body class="site">
@php
    $logo = setting('company_logo');
    $wa = preg_replace('/\D+/', '', (string) setting('company_whatsapp'));
    $phone = setting('company_phone');
    $email = setting('company_email');
    $facebook = setting('company_facebook');
    $map = setting('company_map');
    $lang = app()->getLocale() === 'bn' ? 'en' : 'bn';
@endphp
<div class="site-topbar d-none d-md-block">
    <div class="container">
        @if($phone)<a href="tel:{{ $phone }}"><i class="bi bi-telephone"></i>{{ $phone }}</a>@endif
        @if($email)<a href="mailto:{{ $email }}"><i class="bi bi-envelope"></i>{{ $email }}</a>@endif
        @if(site_text('office_hours'))<span class="d-none d-lg-inline"><i class="bi bi-clock"></i>{{ site_text('office_hours') }}</span>@endif
        <span class="ms-auto social d-flex align-items-center gap-1">
            @if($facebook)<a href="{{ $facebook }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
            @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
            <a href="{{ route('lang.switch', $lang) }}" class="lang ms-2"><i class="bi bi-translate"></i>{{ $lang === 'en' ? 'English' : 'বাংলা' }}</a>
        </span>
    </div>
</div>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('site.home') }}">
            @if($logo)<img src="{{ asset('uploads/' . $logo) }}" alt="{{ setting('company_name') }}">@else<span class="brand-mark">SP</span>@endif
            <span>{{ setting('company_name') }}@if(! $logo)<span class="brand-sub">{{ __('Real Estate') }}</span>@endif</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-label="{{ __('Menu') }}"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.home') ? 'active' : '' }}" href="{{ route('site.home') }}">{{ __('Home') }}</a></li>
                @foreach(opts('property_purposes') as $pk => $pl)
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.properties') && request('purpose') === $pk ? 'active' : '' }}" href="{{ route('site.properties', ['purpose' => $pk]) }}">{{ $pl }}</a></li>
                @endforeach
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.properties') && ! request('purpose') ? 'active' : '' }}" href="{{ route('site.properties') }}">{{ __('All Properties') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.about') ? 'active' : '' }}" href="{{ route('site.about') }}">{{ __('About Us') }}</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('site.contact') ? 'active' : '' }}" href="{{ route('site.contact') }}">{{ __('Contact') }}</a></li>
                <li class="nav-item d-md-none"><a class="nav-link" href="{{ route('lang.switch', $lang) }}">{{ $lang === 'en' ? 'English' : 'বাংলা' }}</a></li>
                <li class="nav-item ms-lg-2 mt-2 mt-lg-0"><a class="btn btn-gold btn-cta btn-arrow" href="{{ route('site.contact') }}">{{ __('Get in touch') }} <i class="bi bi-arrow-right"></i></a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
@if(session('warning'))<div class="container mt-3"><div class="alert alert-warning"><i class="bi bi-clock-history me-1"></i>{{ session('warning') }}</div></div>@endif
@if(session('success') && ! request()->routeIs('site.contact'))<div class="container mt-3"><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div></div>@endif

@yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="brand-mark">SP</span><span class="fw-bold text-white fs-5">{{ setting('company_name') }}</span>
                </div>
                <p class="small mb-3">{{ \Illuminate\Support\Str::limit(site_text('about_subtitle'), 190) }}</p>
                <div class="d-flex gap-2 footer-social">
                    @if($facebook)<a href="{{ $facebook }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
                    @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                    @if($email)<a href="mailto:{{ $email }}" aria-label="{{ __('Email') }}"><i class="bi bi-envelope"></i></a>@endif
                    @if($map)<a href="{{ str_replace('&output=embed', '', $map) }}" target="_blank" rel="noopener" aria-label="{{ __('Map') }}"><i class="bi bi-geo-alt"></i></a>@endif
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>{{ __('Quick Links') }}</h6>
                <ul class="footer-links">
                    <li><a href="{{ route('site.home') }}"><i class="bi bi-chevron-right"></i>{{ __('Home') }}</a></li>
                    <li><a href="{{ route('site.properties') }}"><i class="bi bi-chevron-right"></i>{{ __('All Properties') }}</a></li>
                    <li><a href="{{ route('site.about') }}"><i class="bi bi-chevron-right"></i>{{ __('About Us') }}</a></li>
                    <li><a href="{{ route('site.contact') }}"><i class="bi bi-chevron-right"></i>{{ __('Contact') }}</a></li>
                    <li><a href="{{ route('login') }}"><i class="bi bi-chevron-right"></i>{{ __('Staff Login') }}</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>{{ __('Property Types') }}</h6>
                <ul class="footer-links">
                    @foreach(opts('property_types') as $k => $l)<li><a href="{{ route('site.properties', ['type' => $k]) }}"><i class="bi bi-chevron-right"></i>{{ $l }}</a></li>@endforeach
                </ul>
            </div>
            <div class="col-lg-4">
                <h6>{{ __('Contact') }}</h6>
                <ul class="footer-contact">
                    @if(setting('company_address'))<li><i class="bi bi-geo-alt"></i><span>{{ setting('company_address') }}</span></li>@endif
                    @if($phone)<li><i class="bi bi-telephone"></i><a href="tel:{{ $phone }}">{{ $phone }}</a></li>@endif
                    @if($email)<li><i class="bi bi-envelope"></i><a href="mailto:{{ $email }}">{{ $email }}</a></li>@endif
                    @if(site_text('office_hours'))<li><i class="bi bi-clock"></i><span>{{ site_text('office_hours') }}</span></li>@endif
                </ul>
            </div>
        </div>
        <div class="footer-bottom d-flex justify-content-between flex-wrap gap-2">
            <span>© {{ date('Y') }} {{ setting('company_name') }}. {{ __('All rights reserved.') }}</span>
            <a href="{{ route('lang.switch', $lang) }}"><i class="bi bi-translate me-1"></i>{{ $lang === 'en' ? 'English' : 'বাংলা' }}</a>
        </div>
    </div>
</footer>

<button type="button" class="to-top" aria-label="{{ __('Back to top') }}"><i class="bi bi-arrow-up"></i></button>
@if($wa)<a href="https://wa.me/{{ $wa }}" class="float-whatsapp" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@include('partials.form-scripts')
<script src="{{ asset('assets/js/site.js') }}?v=2"></script>
@stack('scripts')
</body>
</html>
