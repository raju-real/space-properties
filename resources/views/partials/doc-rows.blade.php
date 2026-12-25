{{-- "Add more" document rows: documents[i][title] + documents[i][file] (inside a multipart form). Optional: $suggestions (title list), $placeholder --}}
@php($suggestions = $suggestions ?? [__('NID card'), __('Photo'), __('Passport'), __('Birth certificate'), __('Signed rent agreement'), __('Police verification form'), __('Trade licence'), __('Employer ID card'), __('Ownership deed'), __('Holding tax receipt'), __('Utility bill')])
<div class="doc-rows" data-doc-rows>
    <div class="row g-2 align-items-end doc-row" data-doc-row>
        <div class="col-md-5">
            <label class="form-label small mb-1">{{ __('Document title') }}</label>
            <input type="text" name="documents[0][title]" class="form-control" maxlength="150" list="docTitleList" placeholder="{{ $placeholder ?? __('e.g. NID card') }}">
        </div>
        <div class="col">
            <label class="form-label small mb-1">{{ __('File') }}</label>
            <input type="file" name="documents[0][file]" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx">
        </div>
        <div class="col-auto"><button type="button" class="btn btn-outline-danger btn-icon" data-doc-remove title="{{ __('Remove row') }}"><i class="bi bi-x-lg"></i></button></div>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
        <button type="button" class="btn btn-sm btn-outline-primary" data-doc-add><i class="bi bi-plus-lg me-1"></i>{{ __('Add more') }}</button>
        <span class="small text-muted">{{ __('PDF, Word, Excel or a photo, up to :mb MB each. A row without a title is named after its file.', ['mb' => round(config('crm.upload.document_max_kb') / 1024)]) }}</span>
    </div>
    @foreach($errors->get('documents.*') as $msgs)<div class="invalid-feedback d-block">{{ $msgs[0] }}</div>@break @endforeach
    <datalist id="docTitleList">
        @foreach($suggestions as $t)<option value="{{ $t }}">@endforeach
    </datalist>
</div>
