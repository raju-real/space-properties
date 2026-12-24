@extends('layouts.admin')
@php $editing = $booking->exists; @endphp
@section('title', $editing ? __('Edit Booking') : __('New Booking'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $editing ? __('Edit Booking') . ' · ' . $booking->code : __('New Property Booking') }}</h1>
        <div class="crumbs"><a href="{{ route('admin.bookings.index') }}">{{ __('Bookings') }}</a> / {{ $editing ? $booking->code : __('New') }}</div>
    </div>
</div>

<form method="POST" action="{{ $editing ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}">
    @csrf
    @if($editing) @method('PUT') @endif
    <input type="hidden" name="lead_id" value="{{ old('lead_id', uid_of(\App\Models\Lead::class, $booking->lead_id)) }}">
    <div class="card" style="max-width:1100px">
        <div class="card-body">
            <div class="form-section">{{ __('Client & property') }}</div>
            <div class="row g-3">
                @include('partials.client-select', ['selected' => $booking->client_id ? \App\Models\Client::find($booking->client_id) : null, 'col' => 'col-md-6'])
                @include('partials.property-select', ['selected' => $booking->property_id ? \App\Models\Property::withTrashed()->find($booking->property_id) : null, 'col' => 'col-md-6', 'all' => 1, 'priceTarget' => '#f_agreed_price'])
            </div>
            <div class="form-section mt-4">{{ __('Booking') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'booking_date', 'label' => __('Booking Date'), 'type' => 'date', 'value' => $booking->booking_date, 'required' => true, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'agreed_price', 'label' => __('Agreed Price'), 'type' => 'money', 'value' => $booking->agreed_price, 'required' => true, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'booking_amount', 'label' => __('Booking Amount'), 'type' => 'money', 'value' => $booking->booking_amount, 'col' => 'col-md-3'])
                @include('partials.field', ['name' => 'status', 'label' => __('Booking Status'), 'type' => 'select', 'options' => opts('booking_statuses'), 'value' => $booking->status, 'required' => true, 'col' => 'col-md-3', 'empty' => false])
                @unless($editing)
                    <div class="col-md-6">
                        <div class="p-3 rounded-3" style="background:var(--spm-bg)">
                            <div class="form-check mb-2">
                                <input type="hidden" name="record_payment" value="0">
                                <input class="form-check-input" type="checkbox" name="record_payment" value="1" id="rp" checked>
                                <label class="form-check-label" for="rp">{{ __('Record booking amount as payment (receipt)') }}</label>
                            </div>
                            <select name="payment_method" class="form-select form-select-sm">@foreach(opts('payment_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 h-100" style="background:var(--spm-bg)">
                            <div class="form-check">
                                <input type="hidden" name="create_commission" value="0">
                                <input class="form-check-input" type="checkbox" name="create_commission" value="1" id="cc" checked>
                                <label class="form-check-label" for="cc">{{ __('Create expected commission from property commission info') }}</label>
                            </div>
                        </div>
                    </div>
                @endunless
            </div>
            <div class="form-section mt-4">{{ __('Sale agreement') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'agreement_no', 'label' => __('Agreement No.'), 'value' => $booking->agreement_no, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'agreement_date', 'label' => __('Agreement Date'), 'type' => 'date', 'value' => $booking->agreement_date, 'col' => 'col-md-4'])
                @include('partials.staff-select', ['value' => $booking->assigned_to, 'col' => 'col-md-4', 'label' => __('Sales Executive')])
                @include('partials.field', ['name' => 'agreement_notes', 'label' => __('Sale Agreement Information'), 'type' => 'textarea', 'value' => $booking->agreement_notes, 'col' => 'col-12', 'editor' => true, 'placeholder' => __('Payment schedule, registration date, conditions...')])
            </div>
            <div class="form-section mt-4">{{ __('Final sale') }}</div>
            <div class="row g-3">
                @include('partials.field', ['name' => 'sale_status', 'label' => __('Final Sale Status'), 'type' => 'select', 'options' => opts('sale_statuses'), 'value' => $booking->sale_status, 'required' => true, 'col' => 'col-md-4', 'empty' => false, 'help' => __('"Sold" marks the property as Sold automatically.')])
                @include('partials.field', ['name' => 'sold_at', 'label' => __('Sale / Registration Date'), 'type' => 'date', 'value' => $booking->sold_at, 'col' => 'col-md-4'])
                @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'value' => $booking->notes, 'col' => 'col-md-4'])
            </div>
        </div>
        <div class="sticky-actions d-flex gap-2">
            <button class="btn btn-primary" data-loading="{{ __('Saving...') }}"><i class="bi bi-check2 me-1"></i>{{ __('Save Booking') }}</button>
            <a href="{{ $editing ? route('admin.bookings.show', $booking) : route('admin.bookings.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
        </div>
    </div>
</form>
@endsection
