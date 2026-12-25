@extends('layouts.admin')
@section('title', $message->code . ' · ' . $message->name)

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $message->name }} <span class="code-pill fs-6 align-middle">{{ $message->code }}</span> {!! badge($message->status, $message->statusLabel()) !!}</h1>
        <div class="crumbs"><a href="{{ route('admin.messages.index') }}">{{ __('Website Messages') }}</a> / {{ $message->code }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="tel:{{ $message->mobile }}" class="btn btn-light"><i class="bi bi-telephone me-1"></i>{{ __('Call') }}</a>
        @php $wa = preg_replace('/\D+/', '', $message->mobile); if (str_starts_with($wa, '01')) $wa = '88' . $wa; @endphp
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode(__('Hello :name, thank you for contacting :company.', ['name' => $message->name, 'company' => setting('company_name')])) }}" target="_blank" rel="noopener" class="btn btn-success"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
        @if($message->email)<a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: ' . ($message->subject ?: setting('company_name'))) }}" class="btn btn-light"><i class="bi bi-envelope me-1"></i>{{ __('Email') }}</a>@endif
        @if(auth()->user()->canDelete())@include('partials.delete', ['action' => route('admin.messages.destroy', $message), 'small' => false])@endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body">
                <dl class="detail-list" style="grid-template-columns:1fr 1fr">
                    <div><dt>{{ __('Mobile') }}</dt><dd><a href="tel:{{ $message->mobile }}">{{ $message->mobile }}</a></dd></div>
                    <div><dt>{{ __('Email') }}</dt><dd>@if($message->email)<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>@else - @endif</dd></div>
                    <div><dt>{{ __('Interested in') }}</dt><dd>{{ $message->interestLabel() ?: '-' }}</dd></div>
                    <div><dt>{{ __('Received') }}</dt><dd>{{ dt($message->created_at, true) }}</dd></div>
                    @if($message->handler)<div><dt>{{ __('Handled by') }}</dt><dd>{{ $message->handler->name }}</dd></div>@endif
                    @if($message->read_at)<div><dt>{{ __('Read') }}</dt><dd>{{ dt($message->read_at, true) }}</dd></div>@endif
                </dl>
                @if($message->subject)<h2 class="h6 fw-bold mt-3 mb-1">{{ $message->subject }}</h2>@endif
                <div class="message-body mt-2">{{ $message->message }}</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-sticky"></i>{{ __('Status & note') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="row g-2">
                    @csrf @method('PUT')
                    @if($message->status !== 'converted')
                        @include('partials.field', ['name' => 'status', 'label' => __('Status'), 'type' => 'select', 'options' => \Illuminate\Support\Arr::except(opts('message_statuses'), ['converted']), 'value' => $message->status, 'empty' => false, 'col' => 'col-md-4'])
                    @else
                        <input type="hidden" name="status" value="read">
                    @endif
                    @include('partials.field', ['name' => 'admin_note', 'label' => __('Internal note'), 'value' => $message->admin_note, 'col' => $message->status !== 'converted' ? 'col-md-8' : 'col-12', 'placeholder' => __('e.g. Called, will visit on Friday')])
                    <div class="col-12"><button class="btn btn-primary btn-sm"><i class="bi bi-check2 me-1"></i>{{ __('Save') }}</button></div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-funnel"></i>{{ __('Lead') }}</span></div>
            <div class="card-body">
                @if($message->lead)
                    <div class="d-flex align-items-center gap-2 mb-2"><i class="bi bi-check-circle-fill text-success fs-4"></i>
                        <div>{{ __('Converted to lead') }} @if($message->lead->isVisibleTo(auth()->user()))@if(can_open($message->lead))<a href="{{ route('admin.leads.show', $message->lead) }}" class="code-pill">{{ $message->lead->code }}</a>@else<span class="code-pill">{{ $message->lead->code }}</span>@endif @else<span class="code-pill">{{ $message->lead->code }}</span>@endif
                            <div class="small text-muted">{{ dt($message->converted_at, true) }}</div></div></div>
                    @if($message->client && $message->client->isVisibleTo(auth()->user()))@if(can_open($message->client))<a href="{{ route('admin.clients.show', $message->client) }}" class="btn btn-light btn-sm"><i class="bi bi-person me-1"></i>{{ $message->client->name }}</a>@else<span class="btn btn-light btn-sm"><i class="bi bi-person me-1"></i>{{ $message->client->name }}</span>@endif @endif
                @elseif(auth()->user()->canAccess('leads'))
                    <p class="small text-muted mb-3">{{ __('Creates a lead in the sales pipeline with this message as its note. The sender is added as a client, or linked to the existing client with the same mobile number.') }}</p>
                    @if($existing)
                        <div class="alert alert-info small py-2"><i class="bi bi-person-check me-1"></i>{{ __('Existing client found') }}: @if($existing->isVisibleTo(auth()->user()))@if(can_open($existing))<a href="{{ route('admin.clients.show', $existing) }}" class="fw-600">{{ $existing->name }}</a>@else<span class="fw-600">{{ $existing->name }}</span>@endif @else<span class="fw-600">{{ $existing->name }}</span>@endif ({{ $existing->code }})</div>
                    @endif
                    <form method="POST" action="{{ route('admin.messages.convert', $message) }}" class="row g-2">
                        @csrf
                        @include('partials.staff-select', ['value' => auth()->id(), 'col' => 'col-12', 'label' => __('Assign Lead to Staff')])
                        @include('partials.field', ['name' => 'priority', 'label' => __('Priority'), 'type' => 'select', 'options' => opts('lead_priorities'), 'value' => null, 'col' => 'col-12'])
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="follow_up" value="1" id="cvFu" checked>
                            <label class="form-check-label small" for="cvFu">{{ __('Also add a call-back follow-up') }}</label></div></div>
                        <div class="col-12"><button class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>{{ __('Convert to lead') }}</button></div>
                    </form>
                @else
                    <p class="small text-muted mb-0">{{ __('You do not have access to Leads.') }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
