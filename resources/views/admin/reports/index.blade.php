@extends('layouts.admin')
@section('title', __('Reports'))

@section('content')
<div class="page-head">
    <div>
        <h1>{{ __('Reports') }}</h1>
        <div class="crumbs">{{ __('View on screen, print / save as PDF, or export to Excel') }}</div>
    </div>
</div>
<div class="row g-3">
    @foreach($reports as $key => [$label, $icon])
        <div class="col-6 col-md-4 col-xl-3">
            <a href="{{ route('admin.reports.show', $key) }}" class="card h-100 text-decoration-none report-tile">
                <div class="card-body d-flex flex-column gap-2">
                    <span class="icon ic-navy" style="width:44px;height:44px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem"><i class="bi {{ $icon }}"></i></span>
                    <span class="fw-600 text-body">{{ __($label) }}</span>
                    <span class="small text-muted mt-auto"><i class="bi bi-file-earmark-pdf"></i> PDF · <i class="bi bi-file-earmark-excel"></i> Excel</span>
                </div>
            </a>
        </div>
    @endforeach
</div>
@endsection
