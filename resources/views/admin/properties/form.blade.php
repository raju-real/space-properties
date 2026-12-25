@extends('layouts.admin')
@php $editing = $property->exists; @endphp
@section('title', $editing ? __('Edit Property') : __('Add Property'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Property') . ' · ' . $property->code : __('Add New Property') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.properties.index') }}">{{ __('Properties') }}</a> / {{ $editing ? $property->title : __('New') }}</div>
    </div>
    @if($editing)<a href="{{ route('admin.properties.show', $property) }}" class="btn btn-light"><i class="bi bi-eye me-1"></i>{{ __('View') }}</a>@endif
</div>

<form method="POST" action="{{ $editing ? route('admin.properties.update', $property) : route('admin.properties.store') }}" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section">{{ __('Basic information') }}</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="f_type" class="form-label">{{ __('Property Type') }} <span class="req">*</span>
                                @include('partials.quick-add', ['list' => 'property_types', 'target' => '#f_type'])</label>
                            @php($curType = old('type', $property->type))
                            <select name="type" id="f_type" class="form-select @error('type') is-invalid @enderror" required data-icons>
                                <option value="">{{ __('Select :label', ['label' => __('Property Type')]) }}</option>
                                @foreach(opts('property_types') as $k => $typeLabel)
                                    <option value="{{ $k }}" data-icon="{{ opt_icon('property_types', $k) }}" data-code="{{ opt_code('property_types', $k) }}" @selected((string) $curType === (string) $k)>{{ $typeLabel }}</option>
                                @endforeach
                                @if($curType && ! array_key_exists($curType, opts('property_types')))
                                    <option value="{{ $curType }}" data-code="{{ opt_code('property_types', $curType) }}" selected>{{ opt_label('property_types', $curType) }} ({{ __('Inactive') }})</option>
                                @endif
                            </select>
                            @error('type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        {{-- choosing a type fills in the ID (short code + number); the admin may change it. A new property shows the expected number:
                             left as suggested (code_auto), the server builds it from the real record number. --}}
                        @php($codeNo = str_pad((string) ($property->exists ? $property->id : \App\Models\Property::nextId()), 5, '0', STR_PAD_LEFT))
                        @php($lastAuto = old('code_auto', $property->exists && $property->hasAutoCode() ? $property->code : ''))
                        @if(! $property->exists)<input type="hidden" name="code_auto" id="f_code_auto" value="{{ old('code_auto') }}">@endif
                        @include('partials.field', ['name' => 'code', 'label' => __('Property ID'), 'value' => $property->code, 'col' => 'col-md-3',
                            'placeholder' => $property->exists ? $property->code : __('Select a type first'),
                            'attrs' => 'maxlength="20" pattern="[A-Za-z0-9]+(-[A-Za-z0-9]+)*" style="text-transform:uppercase" data-pattern-message="' . e(__('Use letters, numbers and dashes only, e.g. F-00012.')) . '" data-code-from="#f_type" data-code-number="' . $codeNo . '" data-code-fallback="P" data-last-auto="' . e($lastAuto) . '"',
                            'help' => __('Filled in from the property type. You may change it; two properties cannot share an ID.')])
                        @include('partials.field', ['name' => 'title', 'label' => __('Property Title'), 'value' => $property->title, 'required' => true, 'col' => 'col-md-5', 'placeholder' => __('e.g. 5 Katha South Facing Plot')])
                        @include('partials.field', ['name' => 'purpose', 'label' => __('Purpose'), 'type' => 'select', 'options' => opts('property_purposes'), 'list' => 'property_purposes', 'quick' => true, 'value' => $property->purpose, 'required' => true, 'col' => 'col-md-4', 'empty' => false])
                        @include('partials.field', ['name' => 'location', 'label' => __('Location / Area'), 'value' => $property->location, 'required' => true, 'col' => 'col-md-5', 'placeholder' => __('e.g. Bashundhara R/A'), 'attrs' => 'list="locs"'])
                        @include('partials.field', ['name' => 'city', 'label' => __('City / District'), 'value' => $property->city ?? 'Dhaka', 'col' => 'col-md-3'])
                        @include('partials.field', ['name' => 'address', 'label' => __('Full Address'), 'value' => $property->address, 'col' => 'col-md-4'])
                    </div>

                    <div class="form-section mt-4">{{ __('Size & price') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'size', 'label' => __('Property Size'), 'type' => 'number', 'value' => $property->size, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'size_unit', 'label' => __('Size unit'), 'type' => 'select', 'options' => opts('size_units'), 'value' => $property->size_unit, 'col' => 'col-6 col-md-3', 'empty' => false])
                        @include('partials.field', ['name' => 'price', 'label' => __('Asking Price'), 'type' => 'money', 'value' => $property->price, 'col' => 'col-md-4', 'help' => __('For rent: monthly rent')])
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input type="hidden" name="price_negotiable" value="0">
                                <input class="form-check-input" type="checkbox" name="price_negotiable" value="1" id="neg" @checked(old('price_negotiable', $property->price_negotiable))>
                                <label class="form-check-label small" for="neg">{{ __('Negotiable') }}</label>
                            </div>
                        </div>
                        @include('partials.field', ['name' => 'road_width', 'label' => __('Road Width'), 'value' => $property->road_width, 'col' => 'col-6 col-md-3', 'placeholder' => __('e.g. 25 ft')])
                        @include('partials.field', ['name' => 'facing', 'label' => __('Facing'), 'type' => 'select', 'options' => opts('facings'), 'value' => $property->facing, 'col' => 'col-6 col-md-3'])
                        @include('partials.field', ['name' => 'floor_no', 'label' => __('Floor No.'), 'value' => $property->floor_no, 'col' => 'col-6 col-md-2', 'help' => __('Flat / commercial')])
                        @include('partials.field', ['name' => 'flat_no', 'label' => __('Flat / Unit No.'), 'value' => $property->flat_no, 'col' => 'col-6 col-md-2'])
                        @include('partials.field', ['name' => 'bedrooms', 'label' => __('Bedrooms'), 'type' => 'number', 'value' => $property->bedrooms, 'col' => 'col-6 col-md-1'])
                        @include('partials.field', ['name' => 'bathrooms', 'label' => __('Baths'), 'type' => 'number', 'value' => $property->bathrooms, 'col' => 'col-6 col-md-1'])
                        @include('partials.field', ['name' => 'description', 'label' => __('Property Description'), 'type' => 'textarea', 'rows' => 6, 'value' => $property->description, 'col' => 'col-12', 'editor' => 'full', 'placeholder' => __('Describe the property: features, nearby facilities, documents status...')])
                    </div>

                    <div class="form-section mt-4">{{ __('Owner information') }} <span class="badge badge-soft-secondary fw-normal text-none">{{ __('Never shown on website') }}</span></div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'owner_name', 'label' => __('Owner Name'), 'value' => $property->owner_name, 'col' => 'col-md-6'])
                        @include('partials.field', ['name' => 'owner_mobile', 'label' => __('Owner Mobile Number'), 'type' => 'tel', 'value' => $property->owner_mobile, 'col' => 'col-md-6'])
                    </div>

                    <div class="form-section mt-4">{{ __('Commission information') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'commission_type', 'label' => __('Commission Type'), 'type' => 'select', 'options' => opts('commission_types'), 'value' => $property->commission_type, 'col' => 'col-md-4'])
                        @include('partials.field', ['name' => 'commission_value', 'label' => __('Commission (% or amount)'), 'type' => 'number', 'value' => $property->commission_value, 'col' => 'col-md-3'])
                        @include('partials.field', ['name' => 'commission_note', 'label' => __('Commission Note'), 'value' => $property->commission_note, 'col' => 'col-md-5', 'placeholder' => __('e.g. 1% from seller, 1% from buyer')])
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="form-section">{{ __('Thumbnail, photos, videos & documents') }}</div>
                    <div class="row g-3">
                        {{-- thumbnail: required; a photo or a video; the website shows it first --}}
                        <div class="col-12">
                            <div class="row g-3 align-items-start">
                                <div class="col-md-7">
                                    <label for="f_thumbnail" class="form-label"><i class="bi bi-file-earmark-play me-1"></i>{{ __('Thumbnail (photo or video)') }} @if(! $property->thumbnail)<span class="req">*</span>@endif</label>
                                    <input type="file" name="thumbnail" id="f_thumbnail" class="form-control @error('thumbnail') is-invalid @enderror" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" data-thumb-input="#thumbPreview" @if(! $property->thumbnail) required @endif>
                                    @error('thumbnail')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                    <div class="form-text">{{ __('Shown first on the website: in the property list and at the top of the property page. A photo (JPG / PNG / WEBP, up to :p MB) or a short video (MP4 / WEBM / MOV, up to :v MB).', ['p' => round(config('crm.upload.photo_max_kb') / 1024), 'v' => round(config('crm.upload.video_max_kb') / 1024)]) }}
                                        @if($property->thumbnail) {{ __('Choose a file only to replace the current thumbnail.') }}@endif</div>
                                </div>
                                <div class="col-md-5">
                                    <div class="thumb-preview" id="thumbPreview">
                                        @if($property->thumbnail)@include('partials.property-thumb', ['p' => $property, 'controls' => true, 'eager' => true])@else<i class="bi bi-image fs-1"></i>@endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-image me-1"></i>{{ __('Property Photos') }}</label>
                            <input type="file" name="photos[]" class="form-control" accept="image/*" multiple data-preview="#photoPreview">
                            <div class="form-text">{{ __('JPG / PNG / WEBP, up to :mb MB each. First photo is the cover.', ['mb' => round(config('crm.upload.photo_max_kb') / 1024)]) }}</div>
                            <div id="photoPreview" class="mt-2"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><i class="bi bi-camera-video me-1"></i>{{ __('Property Videos (files)') }}</label>
                            <input type="file" name="videos[]" class="form-control" accept="video/mp4,video/webm,video/quicktime" multiple>
                            <div class="form-text">{{ __('MP4 / WEBM / MOV up to :mb MB each. You can pick several.', ['mb' => round(config('crm.upload.video_max_kb') / 1024)]) }}</div>
                        </div>
                        @include('partials.field', ['name' => 'video_url', 'label' => __('Video Links (YouTube / Facebook)'), 'type' => 'textarea', 'rows' => 2, 'value' => null, 'col' => 'col-md-6', 'placeholder' => __('One link per line, e.g. https://youtube.com/watch?v=...'), 'help' => __('Several links: put each on its own line.')])
                        @if(! $property->exists || $property->canViewDocuments(auth()->user()))
                        <div class="col-12">
                            <label class="form-label mb-1"><i class="bi bi-file-earmark-lock me-1"></i>{{ __('Property Documents') }}</label>
                            <div class="form-text mt-0 mb-2">{{ __('Deeds, khatian, agreements (private - Admin, Manager and assigned staff only)') }}@if($editing && $property->documents()->exists()) · {{ __('Saved documents are listed on the property page.') }}@endif</div>
                            @include('partials.doc-rows', ['suggestions' => \App\Models\Property::documentTitles(), 'placeholder' => __('e.g. Deed (Dolil)')])
                        </div>
                        @endif
                    </div>
                    @if($editing && ($property->photos->isNotEmpty() || $property->videos->isNotEmpty()))
                        <div class="form-section mt-4">{{ __('Current photos & videos') }}</div>
                        @include('admin.properties._media', ['property' => $property])
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card mb-3 position-sticky" style="top:80px">
                <div class="card-body">
                    <div class="form-section">{{ __('Status & visibility') }}</div>
                    <div class="row g-3">
                        @include('partials.field', ['name' => 'status', 'label' => __('Property Status'), 'type' => 'select', 'options' => opts('property_statuses'), 'value' => $property->status, 'required' => true, 'col' => 'col-12', 'empty' => false])
                        <div class="col-12">
                            <div class="p-3 rounded-3" style="background:var(--spm-bg)">
                                <div class="form-check form-switch form-switch-lg mb-2">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="act" @checked(old('is_active', $property->is_active))>
                                    <label class="form-check-label fw-600 ms-1" for="act">{{ __('Active') }}</label>
                                </div>
                                <div class="small text-muted mb-3">{{ __('Inactive properties are hidden from the website and from pickers, but stay in the CRM.') }}</div>
                                <div class="form-check form-switch">
                                    <input type="hidden" name="is_featured" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" name="is_featured" value="1" id="feat" @checked(old('is_featured', $property->is_featured))>
                                    <label class="form-check-label" for="feat"><i class="bi bi-star-fill text-gold"></i> {{ __('Featured on website') }}</label>
                                </div>
                            </div>
                        </div>
                        @include('partials.staff-select', ['value' => $property->assigned_to, 'col' => 'col-12', 'label' => __('Responsible Staff')])
                    </div>
                </div>
                <div class="sticky-actions d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ $editing ? __('Update Property') : __('Save Property') }}</button>
                    <a href="{{ $editing ? route('admin.properties.show', $property) : route('admin.properties.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
    <datalist id="locs">
        @foreach(\App\Models\Property::select('location')->distinct()->orderBy('location')->limit(100)->pluck('location') as $l)<option value="{{ $l }}">@endforeach
    </datalist>
</form>
@endsection
