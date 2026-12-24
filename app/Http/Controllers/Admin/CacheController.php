<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\QueryCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Admin -> System -> Cache: see the data cache, refresh it, clear it or switch it off */
class CacheController extends Controller
{
    /** Cached tables with a readable name (table => label) */
    public static function tables(): array
    {
        return [
            'properties' => __('Properties'), 'property_media' => __('Property photos & documents'),
            'clients' => __('Clients'), 'requirements' => __('Client Requirements'), 'inquiries' => __('Inquiries'),
            'leads' => __('Leads'), 'follow_ups' => __('Follow-ups'), 'site_visits' => __('Site Visits'),
            'bookings' => __('Bookings & Sales'), 'payments' => __('Payments'), 'commissions' => __('Commissions'),
            'expenses' => __('Expenses'), 'rentals' => __('Rentals'), 'rent_payments' => __('Rent Payments'),
            'maintenance_records' => __('Maintenance'), 'users' => __('Staff'), 'lookup_options' => __('Dropdown Options'),
            'activity_logs' => __('Activity Log'), 'login_histories' => __('Login History'),
            'backups' => __('Backups'), 'backup_tests' => __('Restore tests'),
        ];
    }

    public function index()
    {
        $rows = [];
        foreach (self::tables() as $table => $label) {
            $rows[] = [
                'table' => $table,
                'label' => $label,
                'records' => rescue(fn () => DB::table($table)->count(), null, false),
                'changed' => QueryCache::lastChanged($table),
            ];
        }

        return view('admin.cache.index', [
            'rows' => $rows,
            'enabled' => QueryCache::enabled(),
            'driver' => config('cache.default'),
            'ttl' => QueryCache::ttl(),
            'fileStats' => QueryCache::fileStats(),
            'lastAll' => QueryCache::lastChanged('*global*'),
        ]);
    }

    /** Refresh one table, or all data */
    public function refresh(Request $request)
    {
        $table = (string) $request->input('table', '');
        if ($table !== '' && array_key_exists($table, self::tables())) {
            QueryCache::bump($table);
            ActivityLog::record('cache_refreshed', null, 'Cache refreshed: ' . $table);

            return back()->with('success', __(':name cache refreshed.', ['name' => self::tables()[$table]]));
        }

        QueryCache::refreshAll();
        ActivityLog::record('cache_refreshed', null, 'All data cache refreshed');

        return back()->with('success', __('All data cache refreshed. Pages now load fresh data from the database.'));
    }

    /** Empty the whole cache store (data, settings, dropdown lists) and compiled views */
    public function clear()
    {
        Cache::flush();
        Artisan::call('view:clear');
        ActivityLog::record('cache_cleared', null, 'Whole cache cleared');

        return back()->with('success', __('The whole cache was cleared.'));
    }

    public function prune()
    {
        [$files, $bytes] = QueryCache::prune();

        return back()->with('success', __(':count expired cache file(s) removed (:size).', ['count' => $files, 'size' => human_size($bytes)]));
    }

    public function toggle()
    {
        $on = ! QueryCache::enabled();
        QueryCache::setEnabled($on);
        ActivityLog::record('cache_toggled', null, 'Data cache ' . ($on ? 'enabled' : 'disabled'));

        return back()->with('success', $on ? __('Data cache switched on.') : __('Data cache switched off. Every page now reads the database directly.'));
    }
}
