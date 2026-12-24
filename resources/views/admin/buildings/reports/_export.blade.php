<div class="d-flex gap-2">
    <a href="{{ uid_url_with(['export' => 'print']) }}" target="_blank" class="btn btn-light"><i class="bi bi-printer me-1"></i>{{ __('Print / PDF') }}</a>
    <a href="{{ uid_url_with(['export' => 'csv']) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet me-1"></i>{{ __('Excel (CSV)') }}</a>
</div>
