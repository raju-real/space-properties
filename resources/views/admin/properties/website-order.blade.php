@extends('layouts.admin')
@section('title', __('Website Order'))

@php
    $featuredTab = $list === 'featured';
    $homeLimit = \App\Http\Controllers\Admin\WebsiteOrderController::HOME_FEATURED;
@endphp

@if($featuredTab)
    @push('styles')
    <style>
        /* rows past the home page limit: listed, but not shown on the home page (updates live while dragging) */
        .wo-featured > .wo-row:nth-child(n+{{ $homeLimit + 1 }}) { background: #f7f8fa; }
        .wo-featured > .wo-row:nth-child(n+{{ $homeLimit + 1 }}) .wo-thumb { opacity: .55; }
        .wo-featured > .wo-row:nth-child(n+{{ $homeLimit + 1 }}) .wo-off-home { display: inline-block; }
        .wo-featured > .wo-row:nth-child({{ $homeLimit }}) { margin-bottom: 1.6rem; position: relative; }
        .wo-featured > .wo-row:nth-child({{ $homeLimit }})::after {
            content: attr(data-cutoff); position: absolute; left: 0; right: 0; top: calc(100% + .45rem); text-align: center; font-size: .72rem; font-weight: 600;
            color: #a6740a; border-top: 2px dashed rgba(201,162,39,.55); padding-top: .15rem; pointer-events: none;
        }
    </style>
    @endpush
@endif

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Website Order') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.properties.index') }}">{{ __('Properties') }}</a> / {{ __('Website Order') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ $featuredTab ? route('site.home') : route('site.properties') }}" target="_blank" class="btn btn-light"><i class="bi bi-globe2 me-1"></i>{{ __('View website') }}</a>
        @if($properties->whereNotNull($column)->isNotEmpty())
            <form method="POST" action="{{ route('admin.website-order.reset', ['list' => $list]) }}"
                  data-confirm="{{ $featuredTab ? __('Forget the arranged featured order and show the newest featured properties first?') : __('Forget the arranged order and go back to the automatic order (featured first, then newest)?') }}">@csrf @method('DELETE')
                <button class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Reset to automatic order') }}</button></form>
        @endif
    </div>
</div>

<div class="status-tabs">
    <a href="{{ route('admin.website-order.index') }}" class="{{ $featuredTab ? '' : 'active' }}"><i class="bi bi-list-ol me-1"></i>{{ __('Property list') }}<span class="count">{{ $counts['all'] }}</span></a>
    <a href="{{ route('admin.website-order.index', ['list' => 'featured']) }}" class="{{ $featuredTab ? 'active' : '' }}"><i class="bi bi-star me-1"></i>{{ __('Featured (home page)') }}<span class="count">{{ $counts['featured'] }}</span></a>
</div>

<div class="card">
    <div class="card-header flex-wrap gap-2">
        <span class="title"><i class="bi bi-arrows-move"></i>{{ $featuredTab ? __('Drag the featured properties into the order the home page should show them') : __('Drag the rows into the order visitors should see them') }}</span>
        <span class="wo-status small text-muted" data-wo-status><i class="bi bi-cloud-check me-1"></i>{{ __('Changes are saved automatically.') }}</span>
    </div>
    <div class="card-body pb-2 small text-muted">
        <i class="bi bi-info-circle me-1"></i>
        @if($featuredTab)
            {{ __('The home page shows the first :count featured properties in this order. Use the star to add a property to, or remove it from, the featured list (on the Property list tab).', ['count' => $homeLimit]) }}
        @else
            {{ __('This order is used on the website property list. Only active properties that are Available or On Hold are shown on the website, so only they are listed here. The star marks a property as featured; arrange the featured ones on the Featured tab.') }}
        @endif
        @if($unarranged && $unarranged < $properties->count())
            <div class="mt-1 text-warning-emphasis"><i class="bi bi-stars me-1"></i>{{ __(':count new propert(ies) not arranged yet are shown at the top. Drag them to their place.', ['count' => $unarranged]) }}</div>
        @endif
    </div>
    @if($properties->isEmpty())
        <div class="card-body">
            @include('partials.empty', ['icon' => $featuredTab ? 'bi-star' : 'bi-buildings'])
            @if($featuredTab)<div class="text-center small text-muted mt-n2">{{ __('No featured properties yet. Click the star of a property on the Property list tab.') }}</div>@endif
        </div>
    @else
        <ol class="wo-list {{ $featuredTab ? 'wo-featured' : '' }}" data-website-order="{{ route('admin.website-order.update', ['list' => $list]) }}">
            @foreach($properties as $p)
                <li class="wo-row" data-sort-id="{{ $p->unique_id }}" @if($featuredTab) data-cutoff="{{ __('Below this line: not shown on the home page') }}" @endif>
                    <span class="wo-handle" data-drag-handle title="{{ __('Drag to move') }}" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
                    <span class="wo-pos" data-wo-pos>{{ $loop->iteration }}</span>
                    @include('partials.property-thumb', ['p' => $p, 'class' => 'wo-thumb', 'attrs' => 'draggable="false"'])
                    <div class="wo-main">
                        <div class="fw-600 text-truncate">{{ $p->title }}
                            @if($p->{$column} === null && $unarranged < $properties->count())<span class="badge badge-soft-warning ms-1">{{ __('New') }}</span>@endif
                            @if($featuredTab)<span class="badge badge-soft-secondary ms-1 wo-off-home">{{ __('Not on home page') }}</span>@endif</div>
                        <div class="small text-muted text-truncate"><span class="code-pill">{{ $p->code }}</span> {{ $p->typeLabel() }} · {{ $p->location }}
                            @if($p->photos_count)<span class="ms-1"><i class="bi bi-images"></i> {{ $p->photos_count }}</span>@endif
                            @if($p->videos_count)<span class="ms-1"><i class="bi bi-play-btn"></i> {{ $p->videos_count }}</span>@endif</div>
                    </div>
                    <div class="wo-meta d-none d-md-block text-end">
                        <span class="badge {{ $p->purpose === 'rent' ? 'bg-info' : 'bg-success' }}">{{ $p->purposeLabel() }}</span>
                        <div class="small fw-600 mt-1">{{ $p->price ? money($p->price) : '—' }}</div>
                    </div>
                    <div class="wo-actions">
                        <form method="POST" action="{{ route('admin.website-order.featured', $p) }}" class="m-0"
                              @if($featuredTab) data-confirm="{{ __('Remove :code from the featured properties?', ['code' => $p->code]) }}" @endif>@csrf @method('PATCH')
                            <button class="btn btn-sm btn-icon {{ $p->is_featured ? 'btn-soft-warning wo-star-on' : 'btn-light' }}"
                                    title="{{ $p->is_featured ? __('Remove from featured') : __('Feature on the home page') }}"><i class="bi bi-star{{ $p->is_featured ? '-fill' : '' }}"></i></button>
                        </form>
                        <button type="button" class="btn btn-sm btn-icon btn-light" data-wo-move="top" title="{{ __('Move to top') }}"><i class="bi bi-chevron-bar-up"></i></button>
                        <button type="button" class="btn btn-sm btn-icon btn-light" data-wo-move="bottom" title="{{ __('Move to bottom') }}"><i class="bi bi-chevron-bar-down"></i></button>
                        <a href="{{ route('site.property', $p->code) }}" target="_blank" class="btn btn-sm btn-icon btn-light d-none d-sm-inline-flex" title="{{ __('View on website') }}"><i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
@endsection
