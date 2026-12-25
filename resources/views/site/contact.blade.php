@extends('layouts.site')
@section('title', __('Contact Us') . ' · ' . setting('company_name'))
@section('description', site_text('contact_intro'))

@section('content')
@php $wa = preg_replace('/\D+/', '', (string) setting('company_whatsapp')); @endphp
@include('site._banner', ['title' => __('Contact Us'), 'subtitle' => site_text('contact_intro')])

<section class="section pb-4">
    <div class="container">
        <div class="row g-3 g-lg-4" data-reveal-group="0.1">
            @if(setting('company_phone'))<div class="col-sm-6 col-lg-3" data-reveal="up"><a class="contact-card" href="tel:{{ setting('company_phone') }}"><span class="ic"><i class="bi bi-telephone"></i></span><span><span class="h d-block">{{ __('Call us') }}</span><span class="v">{{ setting('company_phone') }}</span></span></a></div>@endif
            @if($wa)<div class="col-sm-6 col-lg-3" data-reveal="up"><a class="contact-card" href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"><span class="ic"><i class="bi bi-whatsapp"></i></span><span><span class="h d-block">WhatsApp</span><span class="v">{{ setting('company_whatsapp') }}</span></span></a></div>@endif
            @if(setting('company_email'))<div class="col-sm-6 col-lg-3" data-reveal="up"><a class="contact-card" href="mailto:{{ setting('company_email') }}"><span class="ic"><i class="bi bi-envelope"></i></span><span><span class="h d-block">{{ __('Email') }}</span><span class="v">{{ setting('company_email') }}</span></span></a></div>@endif
            @if(site_text('office_hours'))<div class="col-sm-6 col-lg-3" data-reveal="up"><div class="contact-card"><span class="ic"><i class="bi bi-clock"></i></span><span><span class="h d-block">{{ __('Office hours') }}</span><span class="v">{{ site_text('office_hours') }}</span></span></div></div>@endif
        </div>
    </div>
</section>

<section class="section pt-4">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7" data-reveal="left">
                <div class="form-panel" id="message-form">
                    @if(session('success'))
                        <div class="sent-box">
                            <span class="ic"><i class="bi bi-check-lg"></i></span>
                            <h2 class="h4 fw-bold mt-3 text-navy">{{ __('Message sent!') }}</h2>
                            <p class="text-secondary mb-4">{{ session('success') }}</p>
                            <a href="{{ route('site.contact') }}#message-form" class="btn btn-outline-primary btn-pill">{{ __('Send another message') }}</a>
                            <a href="{{ route('site.properties') }}" class="btn btn-primary btn-pill ms-1">{{ __('Browse properties') }}</a>
                        </div>
                    @else
                        <span class="kicker">{{ __('Write to us') }}</span>
                        <h2 class="h3 fw-bold text-navy mb-1">{{ __('Send us a message') }}</h2>
                        <p class="text-secondary mb-4">{{ __('Fill in the form and our team will call you back, usually within one working day.') }}</p>
                        <form method="POST" action="{{ route('site.contact.send') }}">
                            @csrf
                            <input type="text" name="website" value="" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">{{ __('I would like to') }}</label>
                                <div class="interest-pills">
                                    @foreach(config('crm.contact_interests') as $k => $l)
                                        <input type="radio" class="btn-check" name="interest" id="int_{{ $k }}" value="{{ $k }}" @checked(old('interest', 'buy') === $k) required>
                                        <label class="btn btn-outline-secondary btn-sm" for="int_{{ $k }}">{{ __($l) }}</label>
                                    @endforeach
                                </div>
                                @error('interest')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="c_name">{{ __('Your name') }} <span class="text-danger">*</span></label>
                                    <input placeholder="{{ __('Your full name') }}" type="text" id="c_name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" maxlength="120" required autocomplete="name">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="c_mobile">{{ __('Mobile number') }} <span class="text-danger">*</span></label>
                                    <input type="tel" id="c_mobile" name="mobile" value="{{ old('mobile') }}" class="form-control @error('mobile') is-invalid @enderror" maxlength="20" pattern="[0-9+\-\s]{8,20}" placeholder="01XXXXXXXXX" required autocomplete="tel">
                                    @error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="c_email">{{ __('Email') }} <span class="text-muted small">({{ __('optional') }})</span></label>
                                    <input placeholder="you@example.com" type="email" id="c_email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" maxlength="150" autocomplete="email">
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="c_subject">{{ __('Subject') }} <span class="text-muted small">({{ __('optional') }})</span></label>
                                    <input placeholder="{{ __('What is it about?') }}" type="text" id="c_subject" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" maxlength="150">
                                    @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="c_message">{{ __('Message') }} <span class="text-danger">*</span></label>
                                    <textarea id="c_message" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" minlength="5" maxlength="3000" required placeholder="{{ __('Tell us your budget, preferred area, size or any question') }}">{{ old('message') }}</textarea>
                                    @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <button class="btn btn-gold btn-lg btn-pill btn-arrow mt-4 px-4" data-wait="{{ __('Sending...') }}">{{ __('Send message') }} <i class="bi bi-send"></i></button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="col-lg-5" data-reveal="right">
                <span class="kicker">{{ __('Our office') }}</span>
                <h2 class="display-title h3 mb-3">{{ __('Visit us any working day') }}</h2>
                <ul class="list-unstyled contact-list mb-4">
                    @if(setting('company_address'))<li><i class="bi bi-geo-alt"></i>{{ setting('company_address') }}</li>@endif
                    @if(site_text('office_hours'))<li><i class="bi bi-clock"></i>{{ site_text('office_hours') }}</li>@endif
                    @if(setting('company_facebook'))<li><i class="bi bi-facebook"></i><a href="{{ setting('company_facebook') }}" target="_blank" rel="noopener">{{ __('Facebook Page') }}</a></li>@endif
                </ul>
                @if(setting('company_map'))
                    <div class="ratio ratio-4x3 rounded-4 overflow-hidden border map-frame"><iframe src="{{ setting('company_map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Office location') }}" allowfullscreen></iframe></div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
