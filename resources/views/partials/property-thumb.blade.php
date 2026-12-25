{{--
    A property's thumbnail: its image, or its video (muted). Falls back to the first photo, then a placeholder.
    @include('partials.property-thumb', ['p' => $property, 'class' => 'thumb'])
    Optional: 'play' => true    video plays by itself, muted and looping (website)
              'controls' => true video shows its controls (detail pages)
              'attrs' => '...'   extra attributes, e.g. draggable="false"
--}}
@if($p->thumbnailIsVideo())
    {{-- #t=0.1 makes browsers paint the first frame when the video is not playing --}}
    <video src="{{ $p->thumbnailUrl() }}{{ empty($play) && empty($controls) ? '#t=0.1' : '' }}" class="{{ $class ?? '' }} thumb-video" muted playsinline
           preload="{{ empty($play) ? 'metadata' : 'auto' }}" @if(! empty($play)) autoplay loop @endif @if(! empty($controls)) controls @endif
           aria-label="{{ $p->title }}" {!! $attrs ?? '' !!}></video>
@else
    <img src="{{ $p->coverUrl() }}" class="{{ $class ?? '' }}" alt="{{ $alt ?? $p->title }}" @if(empty($eager)) loading="lazy" @endif {!! $attrs ?? '' !!}>
@endif
