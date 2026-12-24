<a href="{{ route('site.property', $p->code) }}" class="property-card text-decoration-none">
    <div class="img">
        <img src="{{ $p->coverUrl() }}" alt="{{ $p->title }}" loading="lazy">
        <div class="tags">
            <span class="badge {{ $p->purpose === 'rent' ? 'bg-info' : 'bg-success' }}">{{ $p->purposeLabel() }}</span>
            <span class="badge bg-light text-dark">{{ $p->typeLabel() }}</span>
            @if($p->is_featured)<span class="badge badge-gold"><i class="bi bi-star-fill"></i></span>@endif
            @if($p->status === 'on_hold')<span class="badge bg-warning text-dark">{{ __('On Hold') }}</span>@endif
        </div>
        @if(($p->photos_count ?? 0) > 1 || ($p->videos_count ?? 0) > 0)
            <div class="media-count">
                @if(($p->photos_count ?? 0) > 1)<span title="{{ __('Photos') }}"><i class="bi bi-images"></i> {{ $p->photos_count }}</span>@endif
                @if(($p->videos_count ?? 0) > 0)<span title="{{ __('Videos') }}"><i class="bi bi-play-fill"></i> {{ $p->videos_count }}</span>@endif
            </div>
        @endif
        <span class="price-tag">{{ $p->price ? money($p->price) : __('Call for price') }}@if($p->purpose === 'rent' && $p->price)<small class="fw-normal">/{{ __('month') }}</small>@endif</span>
    </div>
    <div class="body">
        <div class="title">{{ $p->title }}</div>
        <div class="loc"><i class="bi bi-geo-alt"></i> {{ $p->location }}{{ $p->city ? ', ' . $p->city : '' }}</div>
        <div class="meta">
            @if($p->size)<span><i class="bi bi-arrows-angle-expand"></i> {{ $p->sizeLabel() }}</span>@endif
            @if($p->bedrooms)<span><i class="bi bi-door-closed"></i> {{ $p->bedrooms }} {{ __('Beds') }}</span>@endif
            @if($p->bathrooms)<span><i class="bi bi-droplet"></i> {{ $p->bathrooms }} {{ __('Baths') }}</span>@endif
            @if($p->road_width)<span><i class="bi bi-signpost-split"></i> {{ $p->road_width }}</span>@endif
            <span class="ms-auto text-muted">{{ $p->code }}</span>
        </div>
    </div>
</a>
