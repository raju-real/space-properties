{{--
    Photo & video manager (property page and edit form). No <form> inside: it works by AJAX, so it can sit inside the edit form.
    The first photo is the cover (website, lists); visitors see photos and videos in this order.
    @include('admin.properties._media', ['property' => $property, 'only' => 'photo'|'video'|null])
--}}
@php $only = $only ?? null; @endphp
<div class="media-manager" data-media-manager data-order="{{ route('admin.properties.media.order', $property) }}" data-confirm-delete="{{ __('Delete this file?') }}">
    @if($only !== 'video')
        <div class="mm-section" data-mm-type="photo">
            <div class="mm-head"><span><i class="bi bi-images me-1"></i>{{ __('Photos') }} (<span data-mm-count>{{ $property->photos->count() }}</span>)</span>
                <span class="small text-muted">{{ __('Drag photos to change the order (or use the arrows). The first photo is the cover.') }}</span></div>
            <div class="mm-grid">
                @foreach($property->photos as $ph)
                    <div class="mm-item {{ $loop->first ? 'is-cover' : '' }}" data-id="{{ $ph->unique_id }}" data-update="{{ route('admin.media.update', $ph) }}" data-delete="{{ route('admin.media.destroy', $ph) }}">
                        <a href="{{ $ph->url() }}" target="_blank" class="mm-thumb"><img src="{{ $ph->url() }}" alt="" loading="lazy"></a>
                        <span class="mm-cover-badge"><i class="bi bi-star-fill me-1"></i>{{ __('Cover') }}</span>
                        <span class="mm-drag" data-drag-handle title="{{ __('Drag to move') }}"><i class="bi bi-arrows-move"></i></span>
                        <div class="mm-tools">
                            <button type="button" data-mm="first" class="mm-make-cover" title="{{ __('Make cover photo') }}"><i class="bi bi-star"></i></button>
                            <button type="button" data-mm="left" title="{{ __('Move left') }}"><i class="bi bi-arrow-left"></i></button>
                            <button type="button" data-mm="right" title="{{ __('Move right') }}"><i class="bi bi-arrow-right"></i></button>
                            <button type="button" data-mm="delete" class="text-danger" title="{{ __('Delete') }}"><i class="bi bi-trash"></i></button>
                        </div>
                        <input type="text" class="mm-caption" value="{{ $ph->caption }}" maxlength="150" placeholder="{{ __('Caption (optional)') }}" aria-label="{{ __('Caption') }}">
                    </div>
                @endforeach
            </div>
            <div class="mm-empty small text-muted" @if($property->photos->isNotEmpty()) hidden @endif>{{ __('No photos uploaded.') }}</div>
        </div>
    @endif

    @if($only !== 'photo')
        <div class="mm-section" data-mm-type="video">
            <div class="mm-head"><span><i class="bi bi-camera-video me-1"></i>{{ __('Videos') }} (<span data-mm-count>{{ $property->videos->count() }}</span>)</span></div>
            <div class="mm-grid mm-videos">
                @foreach($property->videos as $vd)
                    @php $kind = $vd->videoKind(); @endphp
                    <div class="mm-item" data-id="{{ $vd->unique_id }}" data-update="{{ route('admin.media.update', $vd) }}" data-delete="{{ route('admin.media.destroy', $vd) }}">
                        <div class="mm-thumb mm-video">
                            @if($kind === 'file')
                                <video src="{{ $vd->url() }}" controls preload="metadata"></video>
                            @else
                                <a href="{{ $vd->url }}" target="_blank" rel="noopener" class="mm-video-link" @if($vd->posterUrl()) style="background-image:url('{{ $vd->posterUrl() }}')" @endif>
                                    <i class="bi {{ ['youtube' => 'bi-youtube', 'facebook' => 'bi-facebook'][$kind] ?? 'bi-link-45deg' }}"></i>
                                    <span>{{ \Illuminate\Support\Str::limit(preg_replace('~^https?://(www\.)?~', '', $vd->url), 38) }}</span>
                                </a>
                            @endif
                        </div>
                        <span class="mm-drag" data-drag-handle title="{{ __('Drag to move') }}"><i class="bi bi-arrows-move"></i></span>
                        <div class="mm-tools">
                            <button type="button" data-mm="left" title="{{ __('Move left') }}"><i class="bi bi-arrow-left"></i></button>
                            <button type="button" data-mm="right" title="{{ __('Move right') }}"><i class="bi bi-arrow-right"></i></button>
                            <button type="button" data-mm="delete" class="text-danger" title="{{ __('Delete') }}"><i class="bi bi-trash"></i></button>
                        </div>
                        <input type="text" class="mm-caption" value="{{ $vd->caption }}" maxlength="150" placeholder="{{ __('Caption (optional)') }}" aria-label="{{ __('Caption') }}">
                    </div>
                @endforeach
            </div>
            <div class="mm-empty small text-muted" @if($property->videos->isNotEmpty()) hidden @endif>{{ __('No videos yet.') }}</div>
        </div>
    @endif
</div>
