<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-editable dropdown lists (property types, purposes, expense categories).
 * Seeded from the defaults in config/crm.php; the stored key never changes once records use it.
 */
return new class extends Migration
{
    private const ICONS = ['land' => 'bi-map', 'flat' => 'bi-building', 'house' => 'bi-house-door', 'commercial' => 'bi-shop'];

    public function up(): void
    {
        Schema::create('lookup_options', function (Blueprint $table) {
            $table->id();
            $table->string('list', 50)->index();
            $table->string('key', 50);
            $table->string('label_en');
            $table->string('label_bn')->nullable();
            $table->string('icon', 50)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false); // used by program logic: label editable, cannot be deleted
            $table->timestamps();
            $table->unique(['list', 'key']);
        });

        $bn = json_decode((string) @file_get_contents(base_path('lang/bn.json')), true) ?: [];
        $system = ['property_purposes' => ['sale', 'rent']];
        foreach (['property_types', 'property_purposes', 'expense_categories'] as $list) {
            $sort = 0;
            foreach (config("crm.$list", []) as $key => $label) {
                DB::table('lookup_options')->insert([
                    'list' => $list, 'key' => $key, 'label_en' => $label, 'label_bn' => $bn[$label] ?? null,
                    'icon' => $list === 'property_types' ? (self::ICONS[$key] ?? 'bi-house') : null,
                    'sort' => ++$sort, 'is_active' => true, 'is_system' => in_array($key, $system[$list] ?? [], true),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lookup_options');
    }
};
