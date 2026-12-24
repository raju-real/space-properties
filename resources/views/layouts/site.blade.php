<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f2a4a">
    <title>@yield('title', setting('company_name'))</title>
    <meta name="description" content="@yield('description', setting('company_tagline', __('Land, flats, houses and commercial space for sale and rent.')))">
    <link rel="icon" href="{{ asset('assets/img/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=4">
</head>
<body class="site">
@php $logo = setting('company_logo'); $wa = preg_replace('/\D+/', '', (string) setting('company_whatsapp')); @endphp
<nav class="navbar navbar-expand-lg site-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="{{ route('site.home') }}">
            @if($logo)<img src="{{ asset('uploads/' . $logo) }}" alt="{{ setting('company_name') }}">@else<span class="brand-mark">SP</span>@endif
            <span>{{ setting('company_name') }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('site.home') }}">{{ __('Home') }}</a></li>
                @foreach(opts('property_purposes') as $pk => $pl)
                    <li class="nav-item"><a class="nav-link {{ request('purpose') === $pk ? 'active' : '' }}" href="{{ route('site.properties', ['purpose' => $pk]) }}">{{ $pl }}</a></li>
                @endforeach
                <li class="nav-item"><a class="nav-link" href="{{ route('site.properties') }}">{{ __('All Properties') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('lang.switch', app()->getLocale() === 'bn' ? 'en' : 'bn') }}">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</a></li>
                @if(setting('company_phone'))<li class="nav-item"><a class="btn btn-primary btn-sm px-3" href="tel:{{ setting('company_phone') }}"><i class="bi bi-telephone me-1"></i>{{ setting('company_phone') }}</a></li>@endif
            </ul>
        </div>
    </div>
</nav>

@if(session('success'))<div class="container mt-3"><div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div></div>@endif

@yield('content')

<footer class="site-footer mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="fw-bold text-white fs-5 mb-2">{{ setting('company_name') }}</div>
                <p class="small mb-0">{{ setting('company_tagline') }}</p>
            </div>
            <div class="col-md-4 small">
                <div class="text-white fw-600 mb-2">{{ __('Contact') }}</div>
                @if(setting('company_address'))<div><i class="bi bi-geo-alt me-1"></i>{{ setting('company_address') }}</div>@endif
                @if(setting('company_phone'))<div><i class="bi bi-telephone me-1"></i><a href="tel:{{ setting('company_phone') }}">{{ setting('company_phone') }}</a></div>@endif
                @if(setting('company_email'))<div><i class="bi bi-envelope me-1"></i><a href="mailto:{{ setting('company_email') }}">{{ setting('company_email') }}</a></div>@endif
                @if($wa)<div><i class="bi bi-whatsapp me-1"></i><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">{{ setting('company_whatsapp') }}</a></div>@endif
                <div class="d-flex gap-2 mt-3 footer-social">
                    @if(setting('company_facebook'))<a href="{{ setting('company_facebook') }}" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>@endif
                    @if($wa)<a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
                    @if(setting('company_email'))<a href="mailto:{{ setting('company_email') }}" aria-label="Email"><i class="bi bi-envelope"></i></a>@endif
                    @if(setting('company_map'))<a href="{{ str_replace('&output=embed', '', setting('company_map')) }}" target="_blank" rel="noopener" aria-label="Map"><i class="bi bi-geo-alt"></i></a>@endif
                </div>
            </div>
            <div class="col-md-3 small">
                <div class="text-white fw-600 mb-2">{{ __('Browse') }}</div>
                @foreach(opts('property_types') as $k => $l)<div><a href="{{ route('site.properties', ['type' => $k]) }}">{{ $l }}</a></div>@endforeach
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex justify-content-between small flex-wrap gap-2"><span>© {{ date('Y') }} {{ setting('company_name') }}</span><a href="{{ route('login') }}">{{ __('Staff Login') }}</a></div>
    </div>
</footer>

@if($wa)<a href="https://wa.me/{{ $wa }}" class="float-whatsapp" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>@endif
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@include('partials.form-scripts')
@stack('scripts')
</body>
</html>
