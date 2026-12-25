@extends('layouts.site')
@section('title', __('Properties') . ' · ' . setting('company_name'))

@section('content')
@php $listTitle = request('purpose') === 'rent' ? __('Properties for Rent') : (request('purpose') === 'sale' ? __('Properties for Sale') : (request('purpose') ? __('Properties') . ' · ' . opt_label('property_purposes', request('purpose')) : (request('type') ? opt_label('property_types', request('type')) : __('All Properties')))); @endphp
@include('site._banner', ['title' => $listTitle, 'subtitle' => __('Every listing is checked by our team. Use the filters to find the right property for you.')])
<div class="container py-5">
    <div class="card mb-4 border-0 shadow-sm rounded-4" data-reveal="up"><div class="card-body p-3 p-lg-4">
        @include('site._search')
        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center small">
            <form method="GET" class="d-flex gap-2 align-items-center">
                @foreach(uid_except(['sort', 'page']) as $k => $v)@if(is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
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
            @if(uid_query())<a href="{{ route('site.properties') }}" class="btn btn-sm btn-light">{{ __('Clear filters') }}</a>@endif
        </div>
    </div></div>

    <div class="row g-4" data-reveal-group="0.06">
        @forelse($properties as $p)
            <div class="col-md-6 col-lg-4" data-reveal="up">@include('site._card')</div>
        @empty
            <div class="col-12"><div class="card">@include('partials.empty', ['icon' => 'bi-house-x', 'title' => __('No matching properties'), 'text' => __('Try a different area, type or budget — or contact us with your requirement.')])</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $properties->links('vendor.pagination.spm') }}</div>
</div>
@endsection
