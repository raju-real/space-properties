<?php

namespace Database\Seeders;

use App\Models\LandLease;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Adds only the Land Management demo data (lands for lease, leases, bills, money receipts) to a database that already has the demo data.
 * php artisan db:seed --class=DemoLandSeeder
 */
class DemoLandSeeder extends DemoDataSeeder
{
    public function run(): void
    {
        if (LandLease::withTrashed()->exists()) {
            $this->command?->warn('Land leases already exist; nothing added.');

            return;
        }
        $this->admin = User::where('username', 'admin')->firstOrFail();
        auth()->setUser($this->admin);
        $this->mobileSeq = 4000; // keep clear of the mobile numbers the main demo data used

        $this->lands();
        DB::statement("UPDATE activity_logs a JOIN land_leases t ON t.id = a.subject_id SET a.created_at = t.created_at WHERE a.subject_type = 'LandLease'");
        Cache::flush();
        $this->command?->info('Land demo data: ' . LandLease::count() . ' land leases, ' . \App\Models\LandBill::count() . ' bills, ' . \App\Models\LandCollection::count() . ' collections.');
    }
}
