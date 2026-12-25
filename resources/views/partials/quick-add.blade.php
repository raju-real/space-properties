{{-- "+" beside a dynamic dropdown's label: adds a new value without leaving the form (layouts.admin holds the modal). Settings permission only. --}}
@if(auth()->user()?->canAccess('settings'))
    <button type="button" class="btn-quick-add" data-quick-add="{{ $list }}" data-target="{{ $target }}" data-icon="{{ config("crm.dynamic_lists.$list.icon") ? 1 : 0 }}" data-short="{{ config("crm.dynamic_lists.$list.short_code") ? 1 : 0 }}"
            data-title="{{ __('Add :name', ['name' => __(config("crm.dynamic_lists.$list.item"))]) }}" title="{{ __('Add new') }}" data-bs-toggle="tooltip" aria-label="{{ __('Add new') }}"><i class="bi bi-plus-lg"></i></button>
@endif
