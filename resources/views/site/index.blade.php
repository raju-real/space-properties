@extends('layouts.site')
@section('title', __('Properties') . ' · ' . setting('company_name'))

@section('content')
<div class="container py-4">
    <h1 class="section-title h3 mb-3"><small>{{ __('Browse') }}</small>{{ request('purpose') === 'rent' ? __('Properties for Rent') : (request('purpose') === 'sale' ? __('Properties for Sale') : (request('purpose') ? __('Properties') . ' · ' . opt_label('property_purposes', request('purpose')) : (request('type') ? opt_label('property_types', request('type')) : __('All Properties')))) }}</h1>
    <div class="card mb-3"><div class="card-body">
        @include('site._search')
        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center small">
            <form method="GET" class="d-flex gap-2 align-items-center">
                @foreach(request()->except(['sort', 'page']) as $k => $v)@if(is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <span class="text-muted">{{ __('Sort') }}:</span>
                <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
                    <option value="">{{ __('Newest') }}</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('Price: low to high') }}</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('Price: high to low') }}</option>
                    <option value="size_desc" @selected(request('sort') === 'size_desc')>{{ __('Largest size') }}</option>
                </select>
                <span class="text-muted">{{ __('Min. bedrooms') }}:</span>
                <select name="bedrooms" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto"><option value="">{{ __('Any') }}</option>@foreach([1, 2, 3, 4, 5] as $n)<option value="{{ $n }}" @selected(request('bedrooms') == $n)>{{ $n }}+</option>@endforeach</select>
            </form>
            <span class="ms-auto text-muted">{{ $properties->total() }} {{ __('properties found') }}</span>
            @if(request()->query())<a href="{{ route('site.properties') }}" class="btn btn-sm btn-light">{{ __('Clear filters') }}</a>@endif
        </div>
    </div></div>

    <div class="row g-3">
        @forelse($properties as $p)
            <div class="col-md-6 col-lg-4">@include('site._card')</div>
        @empty
            <div class="col-12"><div class="card">@include('partials.empty', ['icon' => 'bi-house-x', 'title' => __('No matching properties'), 'text' => __('Try a different area, type or budget — or contact us with your requirement.')])</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $properties->links('vendor.pagination.spm') }}</div>
</div>
@endsection
