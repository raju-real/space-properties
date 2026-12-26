<?php

use App\Support\UniqueId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Land Management: a land property (or part of it) leased to a client.
 *   land_leases      -> the lease agreement: rent per period + billing cycle (monthly, quarterly, half-yearly,
 *                       yearly, every N months or one time), optional yearly increase, deposit, terms
 *   land_bills       -> one bill per period of a lease (made by "Create due bills"), paid kept in step
 *   land_collections -> money received; rows of one payment share a money receipt number (LR-000001)
 * Documents of a lease use the shared `documents` table (owner type "land_lease").
 */
return new class extends Migration
{
    private const LAND_USES = [
        ['agriculture', 'Agriculture / Farming', 'কৃষি / চাষাবাদ'],
        ['shops', 'Shops / Market', 'দোকান / বাজার'],
        ['warehouse', 'Warehouse / Godown', 'গুদাম'],
        ['parking', 'Parking / Open yard', 'পার্কিং / খোলা ইয়ার্ড'],
        ['fish_farming', 'Fish farming (pond)', 'মাছ চাষ (পুকুর)'],
        ['brick_field', 'Brick field', 'ইটভাটা'],
        ['construction', 'Construction / Project site', 'নির্মাণ / প্রকল্প সাইট'],
        ['advertising', 'Billboard / Advertising', 'বিলবোর্ড / বিজ্ঞাপন'],
        ['other', 'Other', 'অন্যান্য'],
    ];

    public function up(): void
    {
        Schema::create('land_leases', function (Blueprint $table) {
            $table->id();
            $table->char('unique_id', 10)->unique();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();          // the lessee
            $table->string('portion', 150)->nullable();       // which part: "Whole land", "North side"...
            $table->string('land_area', 60)->nullable();      // free text: 5 katha, 2 bigha
            $table->string('land_use', 30)->nullable();       // Dropdown Options -> Land Uses
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('billing_cycle', 15)->default('monthly'); // monthly | quarterly | half_yearly | yearly | custom | one_time
            $table->unsignedSmallInteger('cycle_months')->nullable();  // months per bill (custom: the admin's number)
            $table->decimal('rent_amount', 15, 2)->default(0);         // rent for ONE period of the cycle
            $table->decimal('increment_percent', 5, 2)->default(0);   // rent rises by this % ...
            $table->unsignedTinyInteger('increment_years')->default(0); // ... every N years (0 = never)
            $table->decimal('security_deposit', 15, 2)->default(0);
            $table->decimal('advance_amount', 15, 2)->default(0);
            $table->unsignedSmallInteger('due_days')->default(15);     // pay within N days of the period start
            $table->unsignedTinyInteger('notice_months')->default(3);
            $table->longText('terms')->nullable();
            $table->string('status', 10)->default('active')->index(); // active | ended
            $table->date('ended_on')->nullable();
            $table->string('end_note')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('land_bills', function (Blueprint $table) {
            $table->id();
            $table->char('unique_id', 10)->unique();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('land_lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->date('period_start')->index();
            $table->date('period_end');
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('paid', 15, 2)->default(0);           // kept in step with land_collections
            $table->string('status', 10)->default('due')->index(); // due | partial | paid
            $table->date('due_date')->nullable()->index();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['land_lease_id', 'period_start']);
        });

        Schema::create('land_collections', function (Blueprint $table) {
            $table->id();
            $table->char('unique_id', 10)->unique();
            $table->string('receipt_no', 20)->index();             // LR-000001; one receipt can pay several periods
            $table->foreignId('bill_id')->constrained('land_bills')->cascadeOnDelete();
            $table->foreignId('land_lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('paid_at')->index();
            $table->string('method', 20)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Dropdown Options -> Land Uses
        if (! DB::table('lookup_options')->where('list', 'land_uses')->exists()) {
            foreach (self::LAND_USES as $i => [$key, $en, $bn]) {
                DB::table('lookup_options')->insert([
                    'unique_id' => UniqueId::make('lookup_options'), 'list' => 'land_uses', 'key' => $key,
                    'label_en' => $en, 'label_bn' => $bn, 'sort' => $i + 1, 'is_active' => true, 'is_system' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Role permissions saved by the admin: give the new module to the roles that manage rentals / buildings / land
        $row = DB::table('settings')->where('key', 'role_permissions')->first();
        $stored = $row ? json_decode((string) $row->value, true) : null;
        if (is_array($stored)) {
            foreach ($stored as $role => $modules) {
                if (! is_array($modules) || in_array('lands', $modules, true)) continue;
                if (array_intersect($modules, ['rentals', 'buildings']) || $role === 'land_executive') {
                    $stored[$role][] = 'lands';
                }
            }
            DB::table('settings')->where('key', 'role_permissions')->update(['value' => json_encode($stored), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('lookup_options')->where('list', 'land_uses')->delete();
        DB::table('documents')->where('documentable_type', 'land_lease')->delete();
        Schema::dropIfExists('land_collections');
        Schema::dropIfExists('land_bills');
        Schema::dropIfExists('land_leases');
    }
};
