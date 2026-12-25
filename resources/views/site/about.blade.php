@extends('layouts.site')
@section('title', __('About Us') . ' · ' . setting('company_name'))
@section('description', site_text('about_subtitle'))

@section('content')
@php $aboutImg = setting('about_image') ? asset('uploads/' . setting('about_image')) : asset('assets/img/about-default.jpg'); @endphp
@include('site._banner', ['title' => __('About Us'), 'subtitle' => site_text('about_subtitle')])

<section class="section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6" data-reveal="left">
                <div class="about-media">
                    <img src="{{ $aboutImg }}" alt="{{ site_text('about_title') }}">
                    @if($stats['years'])<div class="exp-badge"><span class="n">{{ $stats['years'] }}+</span><span class="t">{!! __('Years of<br>experience') !!}</span></div>@endif
                </div>
            </div>
            <div class="col-lg-6" data-reveal="right">
                <span class="kicker">{{ __('Who we are') }}</span>
                <h2 class="display-title mb-3">{{ site_text('about_title') }}</h2>
                <div class="rich-text text-secondary">{!! rich_text(site_text('about_body')) !!}</div>
                <div class="row g-3 mt-2">
                    @if(site_text('about_mission'))<div class="col-sm-6"><div class="mv-card"><div class="h"><i class="bi bi-bullseye text-gold me-1"></i>{{ __('Our mission') }}</div><div class="small text-secondary">{{ site_text('about_mission') }}</div></div></div>@endif
                    @if(site_text('about_vision'))<div class="col-sm-6"><div class="mv-card"><div class="h"><i class="bi bi-eye text-gold me-1"></i>{{ __('Our vision') }}</div><div class="small text-secondary">{{ site_text('about_vision') }}</div></div></div>@endif
                </div>
            </div>
        </div>
    </div>
</section>

@include('site._stats')
@include('site._why')

@if($team->count())
<section class="section section-muted">
    <div class="container">
        <div class="section-head" data-reveal="up">
            <span class="kicker">{{ __('Our team') }}</span>
            <h2>{{ __('The people who will help you') }}</h2>
            <p>{{ __('Experienced, friendly and local — our team knows every area we work in.') }}</p>
        </div>
        <div class="row g-4 justify-content-center" data-reveal-group="0.08">
            @foreach($team as $member)
                <div class="col-6 col-md-4 col-lg-3" data-reveal="up">
                    <div class="team-card">
                        @if($member->photoUrl())<img class="photo" src="{{ $member->photoUrl() }}" alt="{{ $member->name }}" loading="lazy">@else<div class="photo">{{ $member->initials() }}</div>@endif
                        <div class="n">{{ $member->name }}</div>
                        <div class="r">{{ $member->designation ?: $member->roleLabel() }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('site._testimonials')
@include('site._cta')
@endsection
