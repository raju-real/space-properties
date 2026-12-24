<div class="text-center py-5 px-3">
    <div class="mb-2" style="font-size:2.4rem;color:#c3cbd8"><i class="bi {{ $icon ?? 'bi-inbox' }}"></i></div>
    <div class="fw-600 mb-1">{{ $title ?? __('Nothing found') }}</div>
    <div class="text-muted small mb-3">{{ $text ?? __('Try changing the search or filters.') }}</div>
    @if(! empty($action))<a href="{{ $action }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>{{ $actionLabel ?? __('Add new') }}</a>@endif
</div>
