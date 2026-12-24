{{-- Delete button (only for roles allowed to delete). Vars: $action, $label (optional), $small --}}
@if(auth()->user()->canDelete())
    <form method="POST" action="{{ $action }}" class="d-inline" data-confirm="{{ $confirm ?? __('Move this record to the recycle bin?') }}">
        @csrf @method('DELETE')
        <button class="btn {{ ($small ?? true) ? 'btn-sm btn-icon' : '' }} btn-outline-danger" title="{{ __('Delete') }}" data-bs-toggle="tooltip">
            <i class="bi bi-trash"></i>@if(! ($small ?? true)) {{ $label ?? __('Delete') }}@endif
        </button>
    </form>
@endif
