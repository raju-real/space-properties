<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Building Management: buildings -> units (rent + charges) -> tenants -> agreements (leases)
 * -> monthly bills -> rent collections (money receipts). Documents are shared by tenants, agreements and buildings.
 * Charges are stored as JSON {charge_key: amount}; the charge keys are the admin-editable list "building_charges".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete(); // optional link to a CRM property
            $table->string('address', 500)->nullable();
            $table->string('location')->nullable();
            $table->string('owner_name')->nullable();
            $table->string('owner_mobile', 20)->nullable();
            $table->string('caretaker_name')->nullable();
            $table->string('caretaker_mobile', 20)->nullable();
            $table->unsignedSmallInteger('floors')->nullable();
            $table->unsignedTinyInteger('rent_due_day')->default(5);   // default for new agreements
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('building_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);                     // A-1, 3B, Shop 2 ...
            $table->string('floor', 30)->nullable();
            $table->string('unit_type', 20)->default('flat');
            $table->string('size', 50)->nullable();          // free text: 1250 sft
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->json('charges')->nullable();              // {"rent":15000,"service_charge":2000,...}
            $table->decimal('total_rent', 15, 2)->default(0); // normally the sum of the charges; can be changed by hand
            $table->string('status', 20)->default('vacant')->index(); // vacant | occupied | maintenance
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['building_id', 'sort']);
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->string('mobile', 20)->index();
            $table->string('alt_mobile', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('nid', 30)->nullable()->index();
            $table->string('occupation')->nullable();
            $table->unsignedTinyInteger('family_members')->nullable();
            $table->string('present_address', 500)->nullable();
            $table->string('permanent_address', 500)->nullable();
            $table->string('emergency_name')->nullable();
            $table->string('emergency_mobile', 20)->nullable();
            $table->string('emergency_relation', 50)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('building_units')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();               // agreement expiry
            $table->json('charges')->nullable();
            $table->decimal('total_rent', 15, 2)->default(0);
            $table->decimal('security_deposit', 15, 2)->default(0);
            $table->decimal('advance_amount', 15, 2)->default(0);
            $table->unsignedTinyInteger('rent_due_day')->default(5);
            $table->unsignedTinyInteger('notice_months')->default(2);
            $table->longText('terms')->nullable();               // rich text; [tokens] filled in when printed
            $table->string('status', 10)->default('active')->index(); // active | ended
            $table->date('ended_on')->nullable();
            $table->string('end_note')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('unit_bills', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('building_units')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7)->index();                 // YYYY-MM
            $table->json('charges')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->decimal('paid', 15, 2)->default(0);           // kept in step with rent_collections
            $table->string('status', 10)->default('due')->index(); // due | partial | paid
            $table->date('due_date')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['lease_id', 'month']);
        });

        Schema::create('rent_collections', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 20)->index();          // one money receipt can pay several months
            $table->foreignId('bill_id')->constrained('unit_bills')->cascadeOnDelete();
            $table->foreignId('lease_id')->constrained()->cascadeOnDelete();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('paid_at')->index();
            $table->string('method', 20)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->string('note')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Documents with a title (NID, photo, signed agreement, deed ...) for tenants, agreements and buildings
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('documentable_type', 30);
            $table->unsignedBigInteger('documentable_id');
            $table->string('title');
            $table->string('disk', 20)->default('private');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['documentable_type', 'documentable_id']);
        });

        // Charge types (Dropdown Options -> Building Charges). "rent" is used by the program: it can be renamed, not deleted.
        $bn = json_decode((string) @file_get_contents(base_path('lang/bn.json')), true) ?: [];
        $sort = 0;
        foreach (config('crm.building_charges', []) as $key => $label) {
            DB::table('lookup_options')->insertOrIgnore([
                'list' => 'building_charges', 'key' => $key, 'label_en' => $label, 'label_bn' => $bn[$label] ?? null,
                'sort' => ++$sort, 'is_active' => true, 'is_system' => $key === 'rent', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('lookup_options')->where('list', 'building_charges')->delete();
        Schema::dropIfExists('documents');
        Schema::dropIfExists('rent_collections');
        Schema::dropIfExists('unit_bills');
        Schema::dropIfExists('leases');
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('building_units');
        Schema::dropIfExists('buildings');
    }
};
