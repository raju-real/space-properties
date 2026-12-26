@extends('layouts.admin')
@section('title', __('Lease template'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Land lease template') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.land-leases.index') }}">{{ __('Land Leases') }}</a> / {{ __('Lease template') }}</div>
    </div>
</div>
<form method="POST" action="{{ route('admin.land-leases.template.save') }}">
    @csrf @method('PUT')
    <div class="card" style="max-width:1000px">
        <div class="card-body">
            <p class="small text-muted">{{ __('New land leases start with this text. Each lease can still be changed on its own.') }}</p>
            @include('partials.field', ['name' => 'terms', 'label' => null, 'type' => 'textarea', 'rows' => 16, 'value' => $terms, 'col' => 'col-12', 'editor' => 'full', 'placeholder' => __('Write the lease terms and conditions here...')])
            @include('admin.lands._tokens')
        </div>
        <div class="card-footer bg-white text-end"><button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Save') }}</button></div>
    </div>
</form>
@endsection
