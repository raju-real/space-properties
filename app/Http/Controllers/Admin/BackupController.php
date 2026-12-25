<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\BackupTest;
use App\Models\Setting;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Backup & Restore. Only roles with the "backups" module (Super Admin by default) can reach this. */
class BackupController extends Controller
{
    public function __construct(private BackupService $service)
    {
    }

    public function index(Request $request)
    {
        $backups = Backup::with('creator')
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->schedule, fn ($q, $v) => $q->where('schedule', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate($this->perPage())->withQueryString();

        $last = Backup::where('status', 'success')->whereIn('type', ['database', 'full'])->latest()->first();
        $lastFull = Backup::where('status', 'success')->where('type', 'full')->latest()->first();
        $lastOffsite = Backup::whereNotNull('offsite_path')->latest()->first();
        $lastTest = BackupTest::latest('tested_at')->first();

        return view('admin.backups.index', [
            'backups' => $backups,
            'last' => $last, 'lastFull' => $lastFull, 'lastOffsite' => $lastOffsite, 'lastTest' => $lastTest,
            'tests' => BackupTest::with(['backup', 'tester'])->latest('tested_at')->limit(12)->get(),
            'restorable' => Backup::where('status', 'success')->whereIn('type', ['database', 'full'])->latest()->limit(50)->get(),
            'dir' => $this->service->dir(),
            'keySet' => (bool) config('crm.backup_encryption_key'),
            'diskFree' => @disk_free_space($this->service->dir()),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['type' => ['required', Rule::in(['database', 'full', 'csv'])]]);
        $backup = $this->service->create($request->type, 'manual', $request->user()->id);

        if ($backup->status !== 'success') {
            return back()->with('error', __('Backup FAILED') . ': ' . $backup->message);
        }
        if ($request->boolean('download')) {
            return redirect()->route('admin.backups.download', $backup);
        }

        return back()->with('success', __('Backup created successfully') . ': ' . $backup->filename . ' (' . human_size($backup->size) . ')');
    }

    public function download(Backup $backup)
    {
        abort_unless($backup->fileExists(), 404, __('Backup file not found on disk.'));
        ActivityLog::record('backup_downloaded', $backup, 'Backup downloaded: ' . $backup->filename);

        return response()->download($backup->fullPath(), $backup->filename);
    }

    public function verify(Backup $backup)
    {
        [$ok, $messages] = $this->service->verify($backup);
        ActivityLog::record('backup_verified', $backup, ($ok ? 'Backup verified OK: ' : 'Backup verification FAILED: ') . $backup->filename);

        return back()->with($ok ? 'success' : 'error', ($ok ? __('Backup is valid.') : __('Backup is NOT valid.')) . ' ' . implode(' · ', $messages));
    }

    public function restore(Request $request, Backup $backup)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('Only the Super Admin can restore backups.'));
        $request->validate([
            'confirm_text' => ['required', Rule::in(['RESTORE'])],
            'password' => 'required|current_password',
        ], ['confirm_text.in' => __('Type RESTORE in capital letters to confirm.')]);

        try {
            $done = $this->service->restore($backup, $request->user()->id, $request->boolean('restore_files', true));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('Restore failed. Your current data was not changed.') . ' ' . $e->getMessage());
        }

        return redirect()->route('admin.backups.index')->with('success', __('Restore completed.') . ' ' . implode(' · ', $done));
    }

    /** Upload a backup file from an external drive / USB / off-site copy so it can be restored */
    public function upload(Request $request)
    {
        $request->validate(['backup_file' => 'required|file|max:2097152']);
        $file = $request->file('backup_file');
        $name = $file->getClientOriginalName();
        abort_unless(preg_match('/\.(zip|enc)$/i', $name), 422, __('Please choose a .zip or .zip.enc backup file created by this CRM.'));

        $backup = $this->service->registerUploaded($file->getRealPath(), $name, $request->user()->id);
        [$ok, $messages] = $this->service->verify($backup);

        return back()->with($ok ? 'success' : 'error', ($ok ? __('Backup uploaded and verified. You can restore it from the list.') : __('Backup uploaded but verification FAILED.')) . ' ' . implode(' · ', $messages));
    }

    public function offsite(Backup $backup)
    {
        try {
            $path = $this->service->copyOffsite($backup);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Backup copied to') . ' ' . $path);
    }

    public function destroy(Request $request, Backup $backup)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('Only the Super Admin can delete backups.'));
        if ($backup->fileExists()) @unlink($backup->fullPath());
        ActivityLog::record('backup_deleted', $backup, 'Backup deleted: ' . $backup->filename);
        $backup->delete();

        return back()->with('success', __('Backup deleted.'));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'backup_time' => 'required|date_format:H:i',
            'backup_daily_keep' => 'required|integer|min:30|max:365',
            'backup_monthly_keep' => 'required|integer|min:12|max:120',
            'backup_offsite_path' => 'nullable|string|max:500',
        ]);
        foreach ($data as $k => $v) Setting::put($k, $v);
        Setting::put('backup_encrypt', $request->boolean('backup_encrypt') ? '1' : '0');
        ActivityLog::record('backup_settings', null, 'Backup settings updated');

        return back()->with('success', __('Backup settings saved.'));
    }

    /** Record a monthly restore test (done on a separate computer) */
    public function storeTest(Request $request)
    {
        $data = $request->validate([
            'backup_id' => 'nullable|exists:backups,id',
            'tested_at' => 'required|date',
            'computer' => 'nullable|string|max:255',
            'result' => ['required', Rule::in(['pass', 'fail'])],
            'checks' => 'nullable|array',
            'notes' => 'nullable|string|max:5000',
        ]);
        $data['tested_by'] = $request->user()->id;
        BackupTest::create($data);
        ActivityLog::record('backup_test', null, 'Restore test recorded: ' . strtoupper($data['result']));

        return back()->with('success', __('Restore test recorded.'));
    }

    /** Full database export as a plain .sql file (for phpMyAdmin / another developer) */
    public function exportSql(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $file = storage_path('app/database-export-' . now()->format('Ymd-His') . '.sql');
        $this->service->dumpDatabase($file);
        ActivityLog::record('database_exported', null, 'Full database exported (.sql)');

        return response()->download($file, 'space-properties-database-' . now()->format('Y-m-d') . '.sql')->deleteFileAfterSend();
    }
}
