<?php

use App\Support\UniqueId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Property types get a short code (Flat F, Land L, Commercial C, House H).
 *    Property ids are built from it: F-00012 instead of PRP-00012.
 * 2. Leads get a priority, chosen from an admin-editable list (High, Medium, Low).
 */
return new class extends Migration
{
    private const TYPE_CODES = ['flat' => 'F', 'land' => 'L', 'commercial' => 'C', 'house' => 'H'];
    private const PRIORITIES = [
        ['high', 'High', 'উচ্চ', 'bi-fire'],
        ['medium', 'Medium', 'মাঝারি', 'bi-thermometer-half'],
        ['low', 'Low', 'নিম্ন', 'bi-snow'],
    ];

    public function up(): void
    {
        Schema::table('lookup_options', function (Blueprint $table) {
            $table->string('short_code', 5)->nullable()->after('key');
        });
        Schema::table('leads', function (Blueprint $table) {
            $table->string('priority', 50)->nullable()->after('stage')->index();
        });

        // short codes for the property types that exist now (admin-added types get a letter of their own)
        $used = [];
        foreach (DB::table('lookup_options')->where('list', 'property_types')->orderBy('sort')->orderBy('id')->get() as $t) {
            $code = self::TYPE_CODES[$t->key] ?? null;
            if (! $code || in_array($code, $used, true)) {
                $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', $t->label_en)) ?: 'P';
                $code = $letters[0];
                for ($n = 2; in_array($code, $used, true); $n++) {
                    $code = strlen($letters) >= $n ? substr($letters, 0, $n) : $letters[0] . $n;
                }
            }
            $used[] = $code;
            DB::table('lookup_options')->where('id', $t->id)->update(['short_code' => $code]);
        }

        if (! DB::table('lookup_options')->where('list', 'lead_priorities')->exists()) {
            foreach (self::PRIORITIES as $i => [$key, $en, $bn, $icon]) {
                DB::table('lookup_options')->insert([
                    'unique_id' => UniqueId::make('lookup_options'), 'list' => 'lead_priorities', 'key' => $key,
                    'label_en' => $en, 'label_bn' => $bn, 'icon' => $icon, 'sort' => $i + 1,
                    'is_active' => true, 'is_system' => false, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // PRP-00012 becomes <type code>-00012; ids the admin typed by hand are left alone
        $codes = DB::table('lookup_options')->where('list', 'property_types')->pluck('short_code', 'key');
        foreach (DB::table('properties')->where('code', 'like', 'PRP-%')->get(['id', 'type', 'code']) as $p) {
            if (! preg_match('/^PRP-\d+$/', $p->code)) continue;
            $base = ($codes[$p->type] ?? 'P') . '-' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT);
            $new = $base;
            for ($n = 2; DB::table('properties')->where('code', $new)->where('id', '!=', $p->id)->exists(); $n++) $new = $base . '-' . $n;
            DB::table('properties')->where('id', $p->id)->update(['code' => $new]);
        }

        $this->refreshCaches();
    }

    public function down(): void
    {
        foreach (DB::table('properties')->get(['id', 'code']) as $p) {
            if (preg_match('/^[A-Z0-9]{1,5}-\d{5}$/', (string) $p->code)) {
                DB::table('properties')->where('id', $p->id)->update(['code' => 'PRP-' . str_pad((string) $p->id, 5, '0', STR_PAD_LEFT)]);
            }
        }
        DB::table('lookup_options')->where('list', 'lead_priorities')->delete();
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('priority'));
        Schema::table('lookup_options', fn (Blueprint $table) => $table->dropColumn('short_code'));
        $this->refreshCaches();
    }

    private function refreshCaches(): void
    {
        if (class_exists(\App\Support\QueryCache::class) && method_exists(\App\Support\QueryCache::class, 'refreshAll')) {
            \App\Support\QueryCache::refreshAll();
        }
        Cache::flush();
    }
};
