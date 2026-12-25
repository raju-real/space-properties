<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f2a4a">
    <title>{{ __('Login') }} · {{ setting('company_name') }}</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('assets/img/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=4">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-hero">
        <div class="d-flex align-items-center gap-2">
            @if(setting('company_logo'))
                <img src="{{ asset('uploads/' . setting('company_logo')) }}" alt="" style="height:44px;background:#fff;border-radius:10px;padding:3px">
            @else
                <span class="brand-mark">SP</span>
            @endif
            <span class="fw-bold fs-5">{{ setting('company_name') }}</span>
        </div>
        <div>
            <div class="text-gold small fw-bold text-uppercase mb-2" style="letter-spacing:.12em">{{ __('Real Estate CRM') }}</div>
            <h2>{{ __('Manage properties, clients, follow-ups and sales — all in one place.') }}</h2>
            <ul class="list-unstyled mt-4 text-white-50">
                <li class="mb-2"><i class="bi bi-check2-circle text-gold me-2"></i>{{ __('Track every inquiry by client and property') }}</li>
                <li class="mb-2"><i class="bi bi-check2-circle text-gold me-2"></i>{{ __('Never miss a follow-up or site visit') }}</li>
                <li class="mb-2"><i class="bi bi-check2-circle text-gold me-2"></i>{{ __('Bookings, payments, commissions & reports') }}</li>
                <li><i class="bi bi-check2-circle text-gold me-2"></i>{{ __('Encrypted automatic backups') }}</li>
            </ul>
        </div>
        <div class="small text-white-50">© {{ date('Y') }} {{ setting('company_name') }}</div>
    </div>
    <div class="auth-form">
        <div class="inner">
            <div class="d-lg-none text-center mb-4">
                <span class="brand-mark mb-2" style="width:56px;height:56px;font-size:1.4rem">SP</span>
                <div class="fw-bold text-primary">{{ setting('company_name') }}</div>
            </div>
            <h3 class="fw-bold mb-1" style="color:var(--spm-navy)">{{ __('Welcome back') }}</h3>
            <p class="text-muted mb-4">{{ __('Sign in with your staff account') }}</p>

            @if(session('warning'))
                <div class="alert alert-warning py-2 small"><i class="bi bi-clock-history me-1"></i>{{ session('warning') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">{{ __('Username, email or Staff ID') }}</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                        <input placeholder="{{ __('Username, email or Staff ID') }}" type="text" name="username" value="{{ old('username') }}" class="form-control form-control-lg" required autofocus autocomplete="username">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Password') }}</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                        <input placeholder="{{ __('Enter your password') }}" type="password" name="password" id="pw" class="form-control form-control-lg" required autocomplete="current-password">
                        <button title="{{ __('Show / hide password') }}" aria-label="{{ __('Show / hide password') }}" type="button" class="btn btn-light border" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password'"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">{{ __('Remember me') }}</label>
                    </div>
                    <div class="small">
                        <a href="{{ route('lang.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'fw-bold' : 'text-muted' }}">English</a> |
                        <a href="{{ route('lang.switch', 'bn') }}" class="{{ app()->getLocale() === 'bn' ? 'fw-bold' : 'text-muted' }}">বাংলা</a>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i>{{ __('Sign in') }}</button>
            </form>
            <p class="text-center text-muted small mt-4 mb-0">{{ __('Forgot your password? Ask the administrator to reset it.') }}</p>
            <p class="text-center small mt-2"><a href="{{ route('site.home') }}"><i class="bi bi-globe2"></i> {{ __('Visit website') }}</a></p>
        </div>
    </div>
</div>
@include('partials.form-scripts')
</body>
</html>
