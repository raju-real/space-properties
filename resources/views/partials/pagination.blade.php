{{-- Pagination footer: "Showing x–y of z", rows-per-page selector and page links --}}
<div class="pagination-wrap">
    <div class="d-flex align-items-center gap-2 small text-muted">
        @if($paginator->total())
            {{ __('Showing') }} <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> {{ __('of') }} <strong>{{ $paginator->total() }}</strong>
        @else
            {{ __('No records') }}
        @endif
        <select class="form-select form-select-sm w-auto ms-2" data-per-page aria-label="{{ __('Rows per page') }}">
            @foreach(config('crm.per_page_options') as $n)
                <option value="{{ $n }}" @selected($paginator->perPage() == $n)>{{ $n }} / {{ __('page') }}</option>
            @endforeach
        </select>
    </div>
    {{ $paginator->onEachSide(1)->links('vendor.pagination.spm') }}
</div>
