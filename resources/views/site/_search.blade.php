<form action="{{ route('site.properties') }}" method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-lg-3"><input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-lg" placeholder="{{ __('Search by area, title or ID') }}"></div>
    <div class="col-6 col-lg-2"><select name="purpose" class="form-select form-select-lg"><option value="">{{ __('Buy or Rent') }}</option>@foreach(opts('property_purposes') as $k => $l)<option value="{{ $k }}" @selected(request('purpose') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-lg-2"><select name="type" class="form-select form-select-lg"><option value="">{{ __('Any type') }}</option>@foreach(opts('property_types') as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-12 col-lg-2"><input type="text" name="location" value="{{ request('location') }}" list="locList" class="form-control form-control-lg" placeholder="{{ __('Location') }}">
        <datalist id="locList">@foreach($locations as $loc)<option value="{{ $loc }}">@endforeach</datalist></div>
    <div class="col-6 col-lg-1"><input type="number" name="max_price" value="{{ request('max_price') }}" min="0" class="form-control form-control-lg" placeholder="{{ __('Max ৳') }}"></div>
    <div class="col-6 col-lg-2"><button class="btn btn-primary btn-lg w-100"><i class="bi bi-search me-1"></i>{{ __('Search') }}</button></div>
</form>
