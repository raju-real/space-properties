@extends('layouts.admin')
@section('title', __('Settings'))

@section('content')
@php
    $isSuper = auth()->user()->isSuperAdmin();
    $heroType = old('hero_bg_type', setting('hero_bg_type', 'default'));
@endphp
<div class="page-head">
    <div>
        <h1>{{ __('Settings') }}</h1>
        <div class="crumbs">{{ __('Site information, website header, dropdown options and role permissions') }}</div>
    </div>
    <a href="{{ route('site.home') }}" target="_blank" class="btn btn-outline-primary"><i class="bi bi-globe2 me-1"></i>{{ __('View Website') }}</a>
</div>

<ul class="nav nav-tabs mb-3" data-remember-tab role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#site" type="button"><i class="bi bi-building me-1"></i>{{ __('Site information') }}</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#website" type="button"><i class="bi bi-image me-1"></i>{{ __('Website header') }}</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#content" type="button"><i class="bi bi-file-richtext me-1"></i>{{ __('Website content') }}</button></li>
    <li class="nav-item"><a class="nav-link" href="{{ route('admin.options.index') }}"><i class="bi bi-list-ul me-1"></i>{{ __('Dropdown Options') }}</a></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#permissions" type="button"><i class="bi bi-shield-lock me-1"></i>{{ __('Role permissions') }}</button></li>
</ul>

<div class="tab-content">
    {{-- ---------------- Site information ---------------- --}}
    <div class="tab-pane fade show active" id="site">
        <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-xl-7">
                    <div class="card h-100"><div class="card-body">
                        <div class="form-section">{{ __('Company & contact') }}</div>
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'company_name', 'label' => __('Site / Company Name'), 'value' => setting('company_name'), 'required' => true, 'col' => 'col-md-7', 'placeholder' => __('e.g. Space Property Management')])
                            @include('partials.field', ['name' => 'company_tagline', 'label' => __('Tagline'), 'value' => setting('company_tagline'), 'col' => 'col-md-5', 'placeholder' => __('e.g. Trusted property partner')])
                            @include('partials.field', ['name' => 'company_email', 'label' => __('Email'), 'type' => 'email', 'value' => setting('company_email'), 'col' => 'col-md-6', 'placeholder' => 'info@example.com'])
                            @include('partials.field', ['name' => 'company_phone', 'label' => __('Mobile / Phone'), 'type' => 'tel', 'pattern' => false, 'value' => setting('company_phone'), 'col' => 'col-md-6', 'placeholder' => '01XXXXXXXXX'])
                            @include('partials.field', ['name' => 'company_whatsapp', 'label' => __('WhatsApp Number'), 'type' => 'tel', 'pattern' => false, 'value' => setting('company_whatsapp'), 'col' => 'col-md-6', 'placeholder' => '8801XXXXXXXXX', 'help' => __('With country code, used for the WhatsApp buttons on the website.')])
                            @include('partials.field', ['name' => 'company_facebook', 'label' => __('Facebook Page Link'), 'type' => 'url', 'value' => setting('company_facebook'), 'col' => 'col-md-6', 'placeholder' => 'https://facebook.com/yourpage'])
                            @include('partials.field', ['name' => 'company_address', 'label' => __('Office Address'), 'type' => 'textarea', 'rows' => 2, 'value' => setting('company_address'), 'col' => 'col-12', 'placeholder' => __('House, road, area, city')])
                        </div>
                    </div></div>
                </div>
                <div class="col-xl-5">
                    <div class="card mb-3"><div class="card-body">
                        <div class="form-section">{{ __('Google Map location') }}</div>
                        @include('partials.field', ['name' => 'company_map', 'label' => __('Map'), 'type' => 'textarea', 'rows' => 3, 'value' => setting('company_map'), 'col' => 'col-12', 'placeholder' => __('Paste the Google Maps "Embed a map" code, a Google Maps link, an address or latitude,longitude'), 'help' => __('Google Maps → Share → Embed a map → Copy HTML. Leave empty to hide the map.')])
                        @if(setting('company_map'))
                            <div class="ratio ratio-16x9 mt-2 rounded-3 overflow-hidden border"><iframe src="{{ setting('company_map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="map"></iframe></div>
                        @endif
                    </div></div>
                    <div class="card"><div class="card-body">
                        <div class="form-section">{{ __('Company Logo') }}</div>
                        <div class="d-flex gap-3 align-items-center">
                            @if(setting('company_logo'))<img src="{{ asset('uploads/' . setting('company_logo')) }}" alt="" style="height:56px;max-width:160px;object-fit:contain" class="border rounded p-1">@endif
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control">
                        </div>
                        @if(setting('company_logo'))<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="rmLogo"><label class="form-check-label small" for="rmLogo">{{ __('Remove logo') }}</label></div>@endif
                        @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-text">{{ __('Shown on the admin panel, website, receipts and reports. PNG/JPG/WEBP, max 2 MB.') }}</div>
                    </div></div>
                </div>
            </div>
            <div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save site information') }}</button></div>
        </form>
    </div>

    {{-- ---------------- Website header ---------------- --}}
    <div class="tab-pane fade" id="website">
        <form method="POST" action="{{ route('admin.settings.website') }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-xl-6">
                    <div class="card h-100"><div class="card-body">
                        <div class="form-section">{{ __('Background') }}</div>
                        <div class="choice-cards mb-3">
                            @foreach(['default' => ['bi-palette', __('Default')], 'image' => ['bi-image', __('Image')], 'video' => ['bi-camera-video', __('Video')]] as $k => [$ic, $lb])
                                <input type="radio" class="btn-check" name="hero_bg_type" id="hb_{{ $k }}" value="{{ $k }}" @checked($heroType === $k)>
                                <label class="btn px-3" for="hb_{{ $k }}"><i class="bi {{ $ic }} me-1"></i>{{ $lb }}</label>
                            @endforeach
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Header image') }}</label>
                                @if(setting('hero_image'))<img src="{{ asset('uploads/' . setting('hero_image')) }}" class="w-100 rounded-3 mb-2" style="height:110px;object-fit:cover" alt="">@endif
                                <input type="file" name="hero_image" accept="image/jpeg,image/png,image/webp" class="form-control @error('hero_image') is-invalid @enderror">
                                <div class="form-text">{{ __('JPG / PNG / WEBP, wide image (e.g. 1920×800), max :mb MB.', ['mb' => round(config('crm.upload.photo_max_kb') / 1024)]) }}</div>
                                @error('hero_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @if(setting('hero_image'))<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_hero_image" value="1" id="rmHi"><label class="form-check-label small" for="rmHi">{{ __('Remove image') }}</label></div>@endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Header video') }}</label>
                                @if(setting('hero_video'))<video src="{{ asset('uploads/' . setting('hero_video')) }}" class="w-100 rounded-3 mb-2" style="height:110px;object-fit:cover" muted loop autoplay playsinline></video>@endif
                                <input type="file" name="hero_video" accept="video/mp4,video/webm" class="form-control @error('hero_video') is-invalid @enderror">
                                <div class="form-text">{{ __('MP4 / WEBM, short muted loop, max :mb MB. The image is shown while it loads.', ['mb' => round(config('crm.upload.video_max_kb') / 1024)]) }}</div>
                                @error('hero_video')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                @if(setting('hero_video'))<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_hero_video" value="1" id="rmHv"><label class="form-check-label small" for="rmHv">{{ __('Remove video') }}</label></div>@endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Overlay colour') }}</label>
                                <input type="color" name="hero_overlay_color" value="{{ old('hero_overlay_color', setting('hero_overlay_color', '#0f2a4a')) }}" class="form-control form-control-color w-100" data-hero="overlay">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">{{ __('Overlay darkness') }}: <span id="ovVal">{{ old('hero_overlay', setting('hero_overlay', 65)) }}</span>%</label>
                                <input type="range" name="hero_overlay" min="0" max="90" step="5" value="{{ old('hero_overlay', setting('hero_overlay', 65)) }}" class="form-range" data-hero="opacity" oninput="document.getElementById('ovVal').textContent=this.value">
                            </div>
                        </div>
                    </div></div>
                </div>
                <div class="col-xl-6">
                    <div class="card h-100"><div class="card-body">
                        <div class="form-section">{{ __('Header text') }}</div>
                        <div class="row g-3">
                            @include('partials.field', ['name' => 'hero_title', 'label' => __('Header title'), 'value' => setting('hero_title'), 'col' => 'col-12', 'placeholder' => __('Leave empty for the default title'), 'attrs' => 'data-hero="title"'])
                            @include('partials.field', ['name' => 'hero_subtitle', 'label' => __('Header subtitle'), 'type' => 'textarea', 'rows' => 2, 'value' => setting('hero_subtitle'), 'col' => 'col-12', 'placeholder' => __('Leave empty to show the tagline'), 'attrs' => 'data-hero="subtitle"'])
                            <div class="col-6">
                                <label class="form-label">{{ __('Title colour') }}</label>
                                <input type="color" name="hero_title_color" value="{{ old('hero_title_color', setting('hero_title_color', '#ffffff')) }}" class="form-control form-control-color w-100" data-hero="titleColor">
                            </div>
                            <div class="col-6">
                                <label class="form-label">{{ __('Text colour') }}</label>
                                <input type="color" name="hero_text_color" value="{{ old('hero_text_color', setting('hero_text_color', '#e6ebf2')) }}" class="form-control form-control-color w-100" data-hero="textColor">
                            </div>
                        </div>
                        <div class="form-section mt-4">{{ __('Preview') }}</div>
                        <div id="heroPreview" class="rounded-3 p-4 position-relative overflow-hidden" style="min-height:150px;background:#0f2a4a center/cover {{ setting('hero_image') ? "url('" . asset('uploads/' . setting('hero_image')) . "')" : '' }}">
                            <div class="position-absolute top-0 start-0 w-100 h-100" id="heroPreviewOverlay"></div>
                            <div class="position-relative">
                                <div class="fw-bold fs-4" id="heroPreviewTitle">{{ setting('hero_title') ?: __('Find your perfect property') }}</div>
                                <div id="heroPreviewText">{{ setting('hero_subtitle') ?: setting('company_tagline') }}</div>
                            </div>
                        </div>
                    </div></div>
                </div>
            </div>
            <div class="mt-3"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save website header') }}</button></div>
        </form>
    </div>

    @include('admin.settings._content')

    {{-- ---------------- Role permissions ---------------- --}}
    <div class="tab-pane fade" id="permissions">
        <div class="card">
            <div class="card-body">
                <p class="small text-muted">{{ __('Super Admin always has full access. Sales / Marketing / Land executives and Property Managers only see records assigned to or created by them; Manager and Accountant see all records. Only Super Admin and Manager can delete.') }}</p>
                <form method="POST" action="{{ route('admin.settings.permissions') }}">
                    @csrf @method('PUT')
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle text-center small mb-3">
                            <thead><tr><th class="text-start">{{ __('Module') }}</th>@foreach(config('crm.roles') as $rk => $rl)@continue($rk === 'super_admin')<th style="min-width:80px">{{ __($rl) }}</th>@endforeach</tr></thead>
                            <tbody>
                            @foreach(config('crm.modules') as $mk => $ml)
                                <tr>
                                    <td class="text-start fw-600">{{ __($ml) }}</td>
                                    @foreach(config('crm.roles') as $rk => $rl)
                                        @continue($rk === 'super_admin')
                                        <td><input type="checkbox" class="form-check-input" name="perm[{{ $rk }}][]" value="{{ $mk }}" @checked(in_array($mk, $permissions[$rk] ?? [], true)) @disabled(! $isSuper)></td>
                                    @endforeach
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($isSuper)<button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save permissions') }}</button>
                    @else<div class="small text-muted">{{ __('Only the Super Admin can change permissions.') }}</div>@endif
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const q = s => document.querySelector(`[data-hero="${s}"]`);
    function hex2rgba(hex, a) { const n = parseInt(hex.slice(1), 16); return `rgba(${n >> 16},${(n >> 8) & 255},${n & 255},${a})`; }
    function render() {
        document.getElementById('heroPreviewOverlay').style.background = hex2rgba(q('overlay').value, q('opacity').value / 100);
        document.getElementById('heroPreviewTitle').style.color = q('titleColor').value;
        document.getElementById('heroPreviewText').style.color = q('textColor').value;
        if (q('title').value) document.getElementById('heroPreviewTitle').textContent = q('title').value;
        if (q('subtitle').value) document.getElementById('heroPreviewText').textContent = q('subtitle').value;
    }
    document.querySelectorAll('[data-hero]').forEach(el => el.addEventListener('input', render));
    render();
})();
</script>
@endpush
