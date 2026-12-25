{{--
    Titled private documents of a tenant / agreement / building, with an "add more" upload form.
    Vars: $documents, $owner (model), $ownerType (tenant|lease|building|property), $title (card title)
    Optional: $note (who may open them), $suggestions and $placeholder (passed to partials.doc-rows)
--}}
<div class="card mb-3" id="documents">
    <div class="card-header"><span class="title"><i class="bi bi-folder2-open"></i>{{ $title ?? __('Documents') }} ({{ $documents->count() }})</span></div>
    <div class="list-group list-group-flush">
        @forelse($documents as $d)
            <div class="list-group-item d-flex align-items-center gap-2">
                <i class="bi {{ $d->icon() }} fs-4"></i>
                <div class="flex-grow-1 min-w-0">
                    <a href="{{ route('admin.documents.download', $d) }}" target="_blank" class="fw-600 text-truncate d-block">{{ $d->title }}</a>
                    <div class="cell-sub text-truncate">{{ $d->original_name }} · {{ human_size($d->size) }} · {{ dt($d->created_at) }}@if($d->uploader) · {{ $d->uploader->name }}@endif</div>
                </div>
                <a href="{{ route('admin.documents.download', [$d, 'download' => 1]) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Download') }}"><i class="bi bi-download"></i></a>
                <form method="POST" action="{{ route('admin.documents.destroy', $d) }}" data-confirm="{{ __('Delete this file?') }}" class="m-0">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-icon btn-outline-danger" title="{{ __('Delete') }}"><i class="bi bi-trash"></i></button></form>
            </div>
        @empty
            <div class="list-group-item small text-muted text-center py-3">{{ __('No documents yet.') }}</div>
        @endforelse
    </div>
    <div class="card-body border-top">
        <form method="POST" action="{{ route('admin.documents.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="owner_type" value="{{ $ownerType }}"><input type="hidden" name="owner_id" value="{{ $owner->unique_id }}">
            @include('partials.doc-rows', array_filter(['suggestions' => $suggestions ?? null, 'placeholder' => $placeholder ?? null]))
            <button class="btn btn-primary btn-sm mt-2" data-loading="..."><i class="bi bi-upload me-1"></i>{{ __('Upload') }}</button>
        </form>
        <div class="form-text"><i class="bi bi-lock me-1"></i>{{ $note ?? __('Documents are private: only staff with Building Management access can open them.') }}</div>
    </div>
</div>
