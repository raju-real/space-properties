@extends('layouts.admin')
@section('title', __('Backup & Restore'))

@section('content')
@php
    $isSuper = auth()->user()->isSuperAdmin();
    $healthy = $last && $last->created_at->gt(now()->subHours(26));
    $uploadMax = ini_get('upload_max_filesize');
@endphp
<div class="page-head">
    <div>
        <h1>{{ __('Backup & Data Recovery') }}</h1>
        <div class="crumbs">{{ __('Company-owned backups of database, photos, documents, settings and source code') }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="d-flex gap-2" data-confirm="{{ __('Create a backup now? This can take a minute for a full backup.') }}">
            @csrf
            <select name="type" class="form-select">
                <option value="database">{{ __('Database backup') }}</option>
                <option value="full">{{ __('Full backup (DB + files + source)') }}</option>
                <option value="csv">{{ __('CSV export (Excel)') }}</option>
            </select>
            <button class="btn btn-primary text-nowrap"><i class="bi bi-cloud-arrow-down me-1"></i>{{ __('Backup Now') }}</button>
        </form>
        @if($isSuper)<a href="{{ route('admin.backups.export') }}" class="btn btn-outline-primary text-nowrap" title="{{ __('Plain .sql file for phpMyAdmin / another developer') }}" data-bs-toggle="tooltip"><i class="bi bi-database-down me-1"></i>{{ __('Export SQL') }}</a>@endif
    </div>
</div>

@unless($keySet)
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('BACKUP_ENCRYPTION_KEY is not set in the .env file — backups are NOT encrypted. Set a key and keep a copy of it in a safe place.') }}</div>
@endunless

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="card stat-card"><span class="icon {{ $healthy ? 'ic-green' : 'ic-red' }}"><i class="bi bi-{{ $healthy ? 'shield-check' : 'shield-exclamation' }}"></i></span>
        <span class="min-w-0"><span class="value d-block" style="font-size:1rem">{{ $last ? $last->created_at->diffForHumans() : __('Never') }}</span><span class="label">{{ __('Last successful backup') }}</span></span></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card"><span class="icon ic-navy"><i class="bi bi-archive"></i></span>
        <span class="min-w-0"><span class="value d-block" style="font-size:1rem">{{ $lastFull ? dt($lastFull->created_at) : __('Never') }}</span><span class="label">{{ __('Last full backup') }}</span></span></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card"><span class="icon ic-gold"><i class="bi bi-device-hdd"></i></span>
        <span class="min-w-0"><span class="value d-block" style="font-size:1rem">{{ $lastOffsite ? dt($lastOffsite->updated_at) : __('Never') }}</span><span class="label">{{ __('Last off-site / external copy') }}</span></span></div></div>
    <div class="col-6 col-xl-3"><div class="card stat-card"><span class="icon {{ $lastTest && $lastTest->tested_at->gt(now()->subDays(35)) ? 'ic-green' : 'ic-orange' }}"><i class="bi bi-clipboard-check"></i></span>
        <span class="min-w-0"><span class="value d-block" style="font-size:1rem">{{ $lastTest ? dt($lastTest->tested_at) . ' · ' . strtoupper($lastTest->result) : __('Never') }}</span><span class="label">{{ __('Last restore test') }}</span></span></div></div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card table-card mb-3">
            <div class="card-header flex-wrap gap-2"><span class="title"><i class="bi bi-clock-history"></i>{{ __('Backup history') }}</span>
                <form method="GET" class="d-flex gap-2" data-auto-filter>
                    <select name="type" class="form-select form-select-sm"><option value="">{{ __('All types') }}</option>@foreach(['database' => __('Database'), 'full' => __('Full'), 'csv' => 'CSV', 'safety' => __('Safety (pre-restore)'), 'uploaded' => __('Uploaded')] as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
                    <select name="status" class="form-select form-select-sm"><option value="">{{ __('All statuses') }}</option><option value="success" @selected(request('status') === 'success')>{{ __('Success') }}</option><option value="failed" @selected(request('status') === 'failed')>{{ __('Failed') }}</option></select>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-mobile">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Backup file') }}</th><th>{{ __('Type') }}</th><th>{{ __('Size') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
                    <tbody>
                    @forelse($backups as $b)
                        <tr>
                            <td class="td-main text-nowrap">{{ dt($b->created_at, true) }}<div class="cell-sub">{{ optional($b->creator)->name ?? __('Automatic') }}</div></td>
                            <td data-label="{{ __('Backup file') }}" class="small" style="word-break:break-all">{{ $b->filename ?: '-' }}
                                @if($b->encrypted)<i class="bi bi-lock-fill text-success" title="{{ __('Encrypted') }}"></i>@endif
                                @if($b->offsite_path)<div class="cell-sub"><i class="bi bi-device-hdd"></i> {{ $b->offsite_path }}</div>@endif
                                @if($b->status !== 'success' && $b->message)<div class="text-danger small">{{ \Illuminate\Support\Str::limit($b->message, 160) }}</div>@endif
                                @if($b->status === 'success' && ! $b->fileExists())<div class="text-warning small">{{ __('File missing on disk') }}</div>@endif</td>
                            <td data-label="{{ __('Type') }}"><span class="badge badge-soft-{{ ['full' => 'primary', 'database' => 'info', 'csv' => 'teal', 'safety' => 'purple'][$b->type] ?? 'secondary' }}">{{ ucfirst($b->type) }}</span><div class="cell-sub">{{ ucfirst($b->schedule) }}</div></td>
                            <td data-label="{{ __('Size') }}" class="text-nowrap">{{ human_size($b->size) }}</td>
                            <td data-label="{{ __('Status') }}">{!! badge($b->status, $b->status === 'success' ? __('Success') : __('Failed')) !!}</td>
                            <td class="td-actions text-end text-nowrap">
                                @if($b->status === 'success' && $b->fileExists())
                                    <a href="{{ route('admin.backups.download', $b) }}" class="btn btn-sm btn-icon btn-light" title="{{ __('Download') }}" data-bs-toggle="tooltip"><i class="bi bi-download"></i></a>
                                    <form method="POST" action="{{ route('admin.backups.verify', $b) }}" class="d-inline">@csrf<button class="btn btn-sm btn-icon btn-light" title="{{ __('Verify (test the file)') }}" data-bs-toggle="tooltip"><i class="bi bi-patch-check"></i></button></form>
                                    <form method="POST" action="{{ route('admin.backups.offsite', $b) }}" class="d-inline">@csrf<button class="btn btn-sm btn-icon btn-light" title="{{ __('Copy to external / off-site folder') }}" data-bs-toggle="tooltip"><i class="bi bi-device-hdd"></i></button></form>
                                    @if($isSuper && in_array($b->type, ['database', 'full', 'safety', 'uploaded']))
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#restoreModal" data-backup-id="{{ $b->unique_id }}" data-backup-name="{{ $b->filename }}" data-backup-date="{{ dt($b->created_at, true) }}" data-backup-type="{{ $b->type }}"><i class="bi bi-arrow-counterclockwise"></i> {{ __('Restore') }}</button>
                                    @endif
                                @endif
                                @if($isSuper)
                                    <form method="POST" action="{{ route('admin.backups.destroy', $b) }}" class="d-inline" data-confirm="{{ __('Delete this backup file permanently?') }}">@csrf @method('DELETE')<button title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}" class="btn btn-sm btn-icon btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">@include('partials.empty', ['icon' => 'bi-cloud-arrow-down', 'title' => __('No backups yet'), 'text' => __('Click "Backup Now" to create the first backup.')])</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $backups])
        </div>

        <div class="card">
            <div class="card-header"><span class="title"><i class="bi bi-clipboard-check"></i>{{ __('Monthly restore tests') }}</span></div>
            <div class="card-body border-bottom">
                <p class="small text-muted mb-2">{{ __('Once a month, restore a recent backup on a separate/test computer and record the result here.') }}</p>
                <form method="POST" action="{{ route('admin.backups.tests.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-4"><label class="form-label">{{ __('Backup tested') }}</label>
                        <select name="backup_id" class="form-select"><option value="">-</option>@foreach($restorable as $rb)<option value="{{ $rb->unique_id }}">{{ dt($rb->created_at) }} · {{ $rb->type }} · {{ human_size($rb->size) }}</option>@endforeach</select></div>
                    @include('partials.field', ['name' => 'tested_at', 'label' => __('Test date'), 'type' => 'date', 'value' => today(), 'required' => true, 'col' => 'col-6 col-md-2'])
                    @include('partials.field', ['name' => 'computer', 'label' => __('Test computer'), 'col' => 'col-6 col-md-3', 'placeholder' => __('e.g. Office PC-2')])
                    @include('partials.field', ['name' => 'result', 'label' => __('Result'), 'type' => 'select', 'options' => ['pass' => __('Pass'), 'fail' => __('Fail')], 'value' => 'pass', 'empty' => false, 'required' => true, 'col' => 'col-md-3'])
                    <div class="col-12 small">
                        @foreach(['login' => __('Login works'), 'properties' => __('Properties & photos OK'), 'clients' => __('Clients & leads OK'), 'documents' => __('Documents open'), 'accounts' => __('Accounts / payments OK')] as $ck => $cl)
                            <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="checks[]" value="{{ $ck }}" id="ck_{{ $ck }}" checked><label class="form-check-label" for="ck_{{ $ck }}">{{ $cl }}</label></div>
                        @endforeach
                    </div>
                    @include('partials.field', ['name' => 'notes', 'label' => __('Notes'), 'col' => 'col-md-9'])
                    <div class="col-md-3"><button class="btn btn-primary w-100">{{ __('Record test') }}</button></div>
                </form>
            </div>
            <div class="table-responsive"><table class="table table-mobile mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Backup') }}</th><th>{{ __('Computer') }}</th><th>{{ __('Checks') }}</th><th>{{ __('Result') }}</th><th>{{ __('Tested by') }}</th></tr></thead>
                <tbody>
                @forelse($tests as $t)
                    <tr>
                        <td class="td-main">{{ dt($t->tested_at) }}</td>
                        <td data-label="{{ __('Backup') }}" class="small">{{ $t->backup ? dt($t->backup->created_at) . ' · ' . $t->backup->type : '-' }}</td>
                        <td data-label="{{ __('Computer') }}">{{ $t->computer }}</td>
                        <td data-label="{{ __('Checks') }}" class="small">{{ implode(', ', (array) $t->checks) }}@if($t->notes)<div class="cell-sub">{{ $t->notes }}</div>@endif</td>
                        <td data-label="{{ __('Result') }}">{!! badge($t->result, strtoupper($t->result)) !!}</td>
                        <td data-label="{{ __('Tested by') }}">{{ optional($t->tester)->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted small py-3">{{ __('No restore tests recorded yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-info-circle"></i>{{ __('Backup status') }}</span></div>
            <div class="card-body small">
                <dl class="detail-list">
                    <dt>{{ __('Backup folder') }}</dt><dd style="word-break:break-all">{{ $dir }}</dd>
                    <dt>{{ __('Free disk space') }}</dt><dd>{{ $diskFree ? human_size($diskFree) : '-' }}</dd>
                    <dt>{{ __('Encryption') }}</dt><dd>{!! $keySet && setting('backup_encrypt', '1') === '1' ? '<span class="badge badge-soft-success">AES-256 ' . e(__('ON')) . '</span>' : '<span class="badge badge-soft-danger">' . e(__('OFF')) . '</span>' !!}</dd>
                    <dt>{{ __('Schedule') }}</dt><dd>{{ __('Daily database at :time · Weekly full + CSV (every 7 days) · Monthly full + off-site copy', ['time' => setting('backup_time', '02:00')]) }}</dd>
                    <dt>{{ __('Retention') }}</dt><dd>{{ __(':d daily · :m monthly (old ones are removed only after a newer backup is verified)', ['d' => setting('backup_daily_keep', 30), 'm' => setting('backup_monthly_keep', 12)]) }}</dd>
                </dl>
            </div>
        </div>

        @if($isSuper)
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-gear"></i>{{ __('Backup settings') }}</span></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.backups.settings') }}" class="row g-2">
                    @csrf @method('PUT')
                    @include('partials.field', ['name' => 'backup_time', 'label' => __('Daily backup time'), 'type' => 'time', 'value' => setting('backup_time', '02:00'), 'required' => true, 'col' => 'col-12'])
                    @include('partials.field', ['name' => 'backup_daily_keep', 'label' => __('Keep daily backups'), 'type' => 'number', 'value' => setting('backup_daily_keep', 30), 'min' => 30, 'required' => true, 'col' => 'col-6'])
                    @include('partials.field', ['name' => 'backup_monthly_keep', 'label' => __('Keep monthly backups'), 'type' => 'number', 'value' => setting('backup_monthly_keep', 12), 'min' => 12, 'required' => true, 'col' => 'col-6'])
                    @include('partials.field', ['name' => 'backup_offsite_path', 'label' => __('External HDD / USB / off-site folder'), 'value' => setting('backup_offsite_path'), 'col' => 'col-12', 'placeholder' => 'E:\\SPM-Backups', 'help' => __('A second drive or network folder. Cloud storage only with Admin approval.')])
                    <div class="col-12"><div class="form-check form-switch"><input type="hidden" name="backup_encrypt" value="0"><input class="form-check-input" type="checkbox" name="backup_encrypt" value="1" id="bEnc" @checked(setting('backup_encrypt', '1') === '1')><label class="form-check-label" for="bEnc">{{ __('Encrypt backup files (recommended)') }}</label></div></div>
                    <div class="col-12"><button class="btn btn-primary w-100">{{ __('Save settings') }}</button></div>
                </form>
            </div>
        </div>
        @endif

        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-upload"></i>{{ __('Upload a backup file') }}</span></div>
            <div class="card-body">
                <p class="small text-muted">{{ __('Bring a backup from an external drive, USB or another computer, then restore it from the list.') }}</p>
                <form method="POST" action="{{ route('admin.backups.upload') }}" enctype="multipart/form-data" class="d-grid gap-2">
                    @csrf
                    <input type="file" name="backup_file" accept=".zip,.enc" class="form-control" required>
                    <div class="form-text">{{ __('Maximum upload size on this server') }}: {{ $uploadMax }}. {{ __('For bigger files copy them into the backup folder and use the command line restore (see docs).') }}</div>
                    <button class="btn btn-outline-primary">{{ __('Upload & verify') }}</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body small">
                <div class="fw-600 mb-1"><i class="bi bi-book me-1"></i>{{ __('Recovery guide') }}</div>
                {{ __('A step-by-step written recovery guide (new computer, external drive, emergency plan) is in the docs/BACKUP_AND_RECOVERY.md file of the software folder.') }}
            </div>
        </div>
    </div>
</div>

@if($isSuper)
<div class="modal fade" id="restoreModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="" class="modal-content" id="restoreForm">
            @csrf
            <div class="modal-header bg-danger text-white"><h5 class="modal-title"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Restore backup') }}</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-warning small mb-3">
                    {{ __('All current data will be replaced with the data from this backup:') }}
                    <div class="fw-bold mt-1" id="restoreInfo"></div>
                    <div class="mt-1">{{ __('A safety backup of the current data is created automatically first, so this can be undone.') }}</div>
                </div>
                <div class="form-check mb-3" id="restoreFilesWrap">
                    <input type="hidden" name="restore_files" value="0">
                    <input class="form-check-input" type="checkbox" name="restore_files" value="1" id="restoreFiles" checked>
                    <label class="form-check-label" for="restoreFiles">{{ __('Also restore photos, documents and uploaded files (full backups)') }}</label>
                </div>
                <div class="mb-3"><label class="form-label">{{ __('Type RESTORE to confirm') }} <span class="req">*</span></label><input type="text" name="confirm_text" class="form-control" placeholder="RESTORE" required pattern="RESTORE" autocomplete="off"></div>
                <div><label class="form-label">{{ __('Your password') }} <span class="req">*</span></label><input type="password" name="password" class="form-control" placeholder="{{ __('Enter your password') }}" required autocomplete="current-password"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Restore now') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.getElementById('restoreModal')?.addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('restoreForm').action = '{{ url('admin/backups') }}/' + btn.dataset.backupId + '/restore';
    document.getElementById('restoreInfo').textContent = btn.dataset.backupDate + ' · ' + btn.dataset.backupName;
    document.getElementById('restoreFilesWrap').style.display = btn.dataset.backupType === 'database' ? 'none' : '';
});
</script>
@endpush
