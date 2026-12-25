{{-- Inner-page header: title, optional subtitle and breadcrumb --}}
<section class="page-banner">
    <div class="container hero-in">
        <nav aria-label="breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('site.home') }}">{{ __('Home') }}</a></li>
            @foreach($crumbs ?? [] as $label => $url)<li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>@endforeach
            <li class="breadcrumb-item active" aria-current="page">{{ $current ?? $title }}</li>
        </ol></nav>
        <h1>{{ $title }}</h1>
        @if(! empty($subtitle))<p>{{ $subtitle }}</p>@endif
    </div>
</section>
