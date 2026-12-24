<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
</head>
<body style="background:var(--spm-bg)">
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card text-center p-4" style="max-width:460px">
        <div style="font-size:3rem;color:var(--spm-gold)"><i class="bi @yield('icon', 'bi-exclamation-circle')"></i></div>
        <div class="display-6 fw-bold" style="color:var(--spm-navy)">@yield('code')</div>
        <p class="text-muted mt-2">@yield('message')</p>
        <div class="d-flex gap-2 justify-content-center">
            <a href="javascript:history.back()" class="btn btn-light">{{ __('Back') }}</a>
            <a href="{{ auth()->check() ? url('admin') : url('/') }}" class="btn btn-primary">{{ __('Home') }}</a>
        </div>
    </div>
</div>
</body>
</html>
