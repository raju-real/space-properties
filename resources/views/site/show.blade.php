@extends('layouts.site')
@section('title', $property->title . ' · ' . setting('company_name'))
@section('description', plain_text($property->description, 155))

@section('content')
@php
    $p = $property; $photos = $p->photos;
    // gallery slides: the thumbnail first (photo or video), then the photos
    $slides = collect($p->thumbnail ? [['video' => $p->thumbnailIsVideo(), 'url' => $p->thumbnailUrl(), 'caption' => null]] : [])
        ->concat($photos->map(fn ($ph) => ['video' => false, 'url' => $ph->url(), 'caption' => $ph->caption]))->values();
    $hasImages = $slides->contains('video', false);
@endphp
@php $wa = preg_replace('/\D+/', '', (string) setting('company_whatsapp')); @endphp
<div class="container py-4">
    <nav class="small mb-2"><a href="{{ route('site.home') }}">{{ __('Home') }}</a> / <a href="{{ route('site.properties', ['type' => $p->type]) }}">{{ $p->typeLabel() }}</a> / {{ $p->code }}</nav>
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 fw-bold mb-1" style="color:var(--spm-navy)">{{ $p->title }}</h1>
            <div class="text-muted"><i class="bi bi-geo-alt"></i> {{ $p->location }}{{ $p->city ? ', ' . $p->city : '' }} · <span class="code-pill">{{ $p->code }}</span></div>
        </div>
        <div class="text-end">
            <div class="fs-3 fw-bold" style="color:var(--spm-navy)">{{ $p->price ? money($p->price) : __('Call for price') }}@if($p->purpose === 'rent' && $p->price)<small class="fs-6 fw-normal">/{{ __('month') }}</small>@endif</div>
            <div class="small">@if($p->price_negotiable)<span class="badge badge-soft-success">{{ __('Negotiable') }}</span>@endif <span class="badge {{ $p->purpose === 'rent' ? 'bg-info' : 'bg-success' }}">{{ $p->purposeLabel() }}</span> @if($p->status === 'on_hold')<span class="badge bg-warning text-dark">{{ __('On Hold') }}</span>@endif</div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- photo gallery: arrows, swipe, thumbnails, full-screen view --}}
            <div class="pg" data-gallery>
                <div class="pg-stage">
                    @forelse($slides as $i => $sl)
                        <figure class="pg-slide {{ $i === 0 ? 'active' : '' }}" data-index="{{ $i }}">
                            @if($sl['video'])
                                <video src="{{ $sl['url'] }}" muted loop playsinline controls preload="{{ $i === 0 ? 'auto' : 'metadata' }}" @if($i === 0) autoplay @endif aria-label="{{ $p->title }}"></video>
                            @else
                                <img src="{{ $sl['url'] }}" alt="{{ $sl['caption'] ?: $p->title }}" @if($i > 0) loading="lazy" @endif>
                            @endif
                            @if($sl['caption'])<figcaption>{{ $sl['caption'] }}</figcaption>@endif
                        </figure>
                    @empty
                        <figure class="pg-slide active"><img src="{{ $p->coverUrl() }}" alt="{{ $p->title }}"></figure>
                    @endforelse
                    @if($slides->count() > 1)
                        <button type="button" class="pg-nav pg-prev" data-pg="prev" aria-label="{{ __('Previous photo') }}"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" class="pg-nav pg-next" data-pg="next" aria-label="{{ __('Next photo') }}"><i class="bi bi-chevron-right"></i></button>
                    @endif
                    <div class="pg-bar">
                        @if($slides->count())<span class="pg-count"><i class="bi bi-images me-1"></i><span data-pg-current>1</span> / {{ $slides->count() }}</span>@endif
                        @if($p->videos->count())<a href="#videos" class="pg-count text-decoration-none"><i class="bi bi-play-circle me-1"></i>{{ trans_choice(':count video|:count videos', $p->videos->count(), ['count' => $p->videos->count()]) }}</a>@endif
                        @if($hasImages)<button type="button" class="pg-full ms-auto" data-pg="full" aria-label="{{ __('Full screen') }}" title="{{ __('Full screen') }}"><i class="bi bi-arrows-fullscreen"></i></button>@endif
                    </div>
                </div>
                @if($slides->count() > 1)
                    <div class="thumbs pg-thumbs">@foreach($slides as $i => $sl)
                        @if($sl['video'])<span class="thumb-play"><video src="{{ $sl['url'] }}#t=0.1" muted preload="metadata" data-pg-go="{{ $i }}" class="thumb-video {{ $i === 0 ? 'active' : '' }}"></video></span>
                        @else<img src="{{ $sl['url'] }}" alt="" loading="lazy" data-pg-go="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}">@endif
                    @endforeach</div>
                @endif
            </div>

            <div class="card mt-4"><div class="card-body">
                <h2 class="h5 fw-bold mb-3">{{ __('Property details') }}</h2>
                <div class="row g-3 small">
                    @foreach(array_filter([
                        __('Type') => $p->typeLabel(), __('Purpose') => $p->purposeLabel(), __('Size') => $p->size ? $p->sizeLabel() : null,
                        __('Road width') => $p->road_width, __('Facing') => $p->facing ? opt_label('facings', $p->facing) : null,
                        __('Floor') => $p->floor_no, __('Bedrooms') => $p->bedrooms, __('Bathrooms') => $p->bathrooms, __('Property ID') => $p->code,
                    ]) as $label => $value)
                        <div class="col-6 col-md-4"><div class="p-2 rounded-3 h-100" style="background:var(--spm-bg)"><div class="text-muted">{{ $label }}</div><div class="fw-600">{{ $value }}</div></div></div>
                    @endforeach
                </div>
                @if($p->description)<h3 class="h6 fw-bold mt-4">{{ __('Description') }}</h3><div class="rich-text">{!! rich_text($p->description) !!}</div>@endif
            </div></div>

            @if($p->videos->count())
                <div class="card mt-4" id="videos"><div class="card-body">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-play-btn text-gold me-1"></i>{{ __('Videos') }} <span class="text-muted fw-normal fs-6">({{ $p->videos->count() }})</span></h2>
                    <div class="row g-3">
                        @foreach($p->videos as $v)
                            <div class="{{ $p->videos->count() > 1 ? 'col-md-6' : 'col-12' }}">
                                @if($v->embedUrl())
                                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden bg-dark"><iframe src="{{ $v->embedUrl() }}" title="{{ $v->caption ?: __('Video') }}" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen loading="lazy"></iframe></div>
                                @elseif($v->videoKind() === 'file' && $v->disk === 'uploads')
                                    <video src="{{ $v->url() }}" controls preload="metadata" class="w-100 rounded-3 bg-dark" style="aspect-ratio:16/9"></video>
                                @else
                                    <a href="{{ $v->url }}" target="_blank" rel="noopener nofollow" class="video-link-card"><i class="bi bi-play-circle"></i><span>{{ __('Watch video') }}</span></a>
                                @endif
                                @if($v->caption)<div class="small text-muted mt-1">{{ $v->caption }}</div>@endif
                            </div>
                        @endforeach
                    </div>
                </div></div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card sticky-lg-top" style="top:90px">
                <div class="card-body">
                    <h2 class="h5 fw-bold">{{ __('Interested? Contact us') }}</h2>
                    <div class="d-flex gap-2 mb-3">
                        @if(setting('company_phone'))<a href="tel:{{ setting('company_phone') }}" class="btn btn-primary flex-fill"><i class="bi bi-telephone me-1"></i>{{ __('Call') }}</a>@endif
                        @if($wa)<a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('I am interested in property :code - :title', ['code' => $p->code, 'title' => $p->title]) . ' ' . route('site.property', $p->code)) }}" target="_blank" rel="noopener" class="btn btn-success flex-fill"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>@endif
                    </div>
                    <div class="small text-muted mb-2">{{ __('Or leave your number — we will call you back.') }}</div>
                    @if($errors->any())<div class="alert alert-danger small py-2">{{ $errors->first() }}</div>@endif
                    <form method="POST" action="{{ route('site.inquiry', $p->code) }}" class="d-grid gap-2">
                        @csrf
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="{{ __('Your name') }}" required maxlength="255">
                        <input type="tel" name="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="{{ __('Mobile number') }}" required pattern="[0-9+\-\s]{8,20}">
                        <textarea name="message" rows="3" class="form-control" placeholder="{{ __('Message (optional)') }}" maxlength="2000">{{ old('message') }}</textarea>
                        <div style="position:absolute;left:-9999px" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                        <button class="btn btn-warning fw-bold">{{ __('Send inquiry') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if($similar->count())
        <h2 class="section-title h4 mt-5 mb-3"><small>{{ __('You may also like') }}</small>{{ __('Similar Properties') }}</h2>
        <div class="row g-3">@foreach($similar as $p)<div class="col-md-6 col-lg-4">@include('site._card')</div>@endforeach</div>
    @endif
</div>

@if($hasImages)
<div class="modal fade pg-lightbox" id="pgLightbox" tabindex="-1" aria-label="{{ __('Photos') }}" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen"><div class="modal-content">
        <div class="pg-lb-top"><span><span data-lb-current>1</span> / {{ $slides->count() }}</span><span class="pg-lb-caption" data-lb-caption></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
        <div class="pg-lb-stage"><img src="" alt="" data-lb-img>
            @if($slides->count() > 1)
                <button type="button" class="pg-nav pg-prev" data-lb="prev" aria-label="{{ __('Previous photo') }}"><i class="bi bi-chevron-left"></i></button>
                <button type="button" class="pg-nav pg-next" data-lb="next" aria-label="{{ __('Next photo') }}"><i class="bi bi-chevron-right"></i></button>
            @endif
        </div>
    </div></div>
</div>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const g = document.querySelector('[data-gallery]');
    if (!g) return;
    const slides = [...g.querySelectorAll('.pg-slide')], thumbs = [...g.querySelectorAll('[data-pg-go]')];
    const lbEl = document.getElementById('pgLightbox');
    let cur = 0;
    const show = i => {
        cur = (i + slides.length) % slides.length;
        slides.forEach((s, k) => s.classList.toggle('active', k === cur));
        thumbs.forEach((t, k) => t.classList.toggle('active', k === cur));
        thumbs[cur]?.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
        const c = g.querySelector('[data-pg-current]'); if (c) c.textContent = cur + 1;
        // only the active slide's video plays
        slides.forEach((s, k) => { const v = s.querySelector('video'); if (!v) return; if (k === cur) v.play().catch(() => {}); else v.pause(); });
        if (lbEl) {
            const img = slides[cur].querySelector('img');
            if (!img) { // a video slide: the full-screen viewer is for photos
                if (lbEl.classList.contains('show')) bootstrap.Modal.getInstance(lbEl)?.hide();
            } else {
                lbEl.querySelector('[data-lb-img]').src = img.src;
                lbEl.querySelector('[data-lb-img]').alt = img.alt;
                lbEl.querySelector('[data-lb-current]').textContent = cur + 1;
                lbEl.querySelector('[data-lb-caption]').textContent = slides[cur].querySelector('figcaption')?.textContent || '';
            }
        }
    };
    g.addEventListener('click', e => {
        const b = e.target.closest('[data-pg], [data-pg-go], .pg-slide img');
        if (!b) return;
        if (b.dataset.pgGo !== undefined) return show(+b.dataset.pgGo);
        if (b.dataset.pg === 'prev') return show(cur - 1);
        if (b.dataset.pg === 'next') return show(cur + 1);
        if (lbEl && slides[cur].querySelector('img')) { show(cur); bootstrap.Modal.getOrCreateInstance(lbEl).show(); }
    });
    lbEl?.addEventListener('click', e => { const b = e.target.closest('[data-lb]'); if (b) show(cur + (b.dataset.lb === 'next' ? 1 : -1)); });
    document.addEventListener('keydown', e => {
        if (slides.length < 2 || e.target.closest('input, textarea, select')) return;
        const open = lbEl?.classList.contains('show');
        const r = g.getBoundingClientRect();
        if (!open && (r.bottom < 0 || r.top > innerHeight)) return; // only when the gallery is on screen
        if (e.key === 'ArrowLeft') show(cur - 1);
        if (e.key === 'ArrowRight') show(cur + 1);
    });
    // swipe on phones
    [g.querySelector('.pg-stage'), lbEl?.querySelector('.pg-lb-stage')].forEach(el => {
        if (!el) return;
        let x0 = null;
        el.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
        el.addEventListener('touchend', e => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0; x0 = null;
            if (Math.abs(dx) > 40) show(cur + (dx < 0 ? 1 : -1));
        });
    });
    show(0);
})();
</script>
@endpush
