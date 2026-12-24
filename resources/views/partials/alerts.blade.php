@foreach(['success' => 'check-circle', 'error' => 'x-octagon', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'] as $type => $icon)
    @if(session($type))
        <div class="alert alert-{{ $type === 'error' ? 'danger' : $type }} alert-dismissible fade show d-flex gap-2" role="alert">
            <i class="bi bi-{{ $icon }} mt-1"></i>
            <div class="flex-grow-1">
                {{ session($type) }}
                @if($type === 'success' && session('receipt'))
                    <a href="{{ session('receipt') }}" target="_blank" class="fw-600 ms-2"><i class="bi bi-printer"></i> {{ __('Print receipt') }}</a>
                @endif
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
@endforeach

@if(session('duplicates'))
    <div class="alert alert-warning">
        <div class="fw-600 mb-1"><i class="bi bi-people me-1"></i>{{ __('Duplicate client detected! These clients already use this mobile / WhatsApp number:') }}</div>
        <ul class="mb-2">
            @foreach(session('duplicates') as $d)
                <li><a href="{{ route('admin.clients.show', $d->id) }}" target="_blank" class="fw-600">{{ $d->code }} – {{ $d->name }}</a> ({{ $d->mobile }})</li>
            @endforeach
        </ul>
        <div class="small">{{ __('Open the existing client instead, or tick "Save anyway" below to create a new client.') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <div class="fw-600 mb-1"><i class="bi bi-exclamation-octagon me-1"></i>{{ __('Please fix the following:') }}</div>
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
