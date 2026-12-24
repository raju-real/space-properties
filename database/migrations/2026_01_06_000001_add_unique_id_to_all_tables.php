<?php

use App\Support\UniqueId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every table gets `unique_id`: 10 random lowercase letters, unique. It is the public key of a record
 * (URLs, links, form values, JSON); the numeric id stays internal. Existing rows are filled in here.
 * Laravel's own housekeeping tables are left out.
 * New tables: add `$table->char('unique_id', 10)->unique();` and the HasUniqueId trait on the model.
 */
return new class extends Migration
{
    private const SKIP = ['migrations', 'password_resets', 'password_reset_tokens', 'failed_jobs', 'personal_access_tokens', 'jobs', 'job_batches', 'sessions', 'cache', 'cache_locks'];

    private function tables(): array
    {
        $out = [];
        foreach (DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
            $t = array_values((array) $row)[0];
            if (! in_array($t, self::SKIP, true) && Schema::hasColumn($t, 'id')) $out[] = $t;
        }

        return $out;
    }

    public function up(): void
    {
        foreach ($this->tables() as $table) {
            if (! Schema::hasColumn($table, 'unique_id')) {
                DB::statement("ALTER TABLE `$table` ADD `unique_id` CHAR(10) NULL AFTER `id`");
            }
            // fill existing rows; uniqueness is checked against what is already taken
            $taken = array_flip(DB::table($table)->whereNotNull('unique_id')->pluck('unique_id')->all());
            DB::table($table)->whereNull('unique_id')->orderBy('id')->select('id')->chunkById(500, function ($rows) use ($table, &$taken) {
                foreach ($rows as $row) {
                    do { $uid = UniqueId::random(); } while (isset($taken[$uid]));
                    $taken[$uid] = true;
                    DB::table($table)->where('id', $row->id)->update(['unique_id' => $uid]);
                }
            });
            DB::statement("ALTER TABLE `$table` MODIFY `unique_id` CHAR(10) NOT NULL");
            $indexes = collect(DB::select("SHOW INDEX FROM `$table` WHERE Key_name = '{$table}_unique_id_unique'"));
            if ($indexes->isEmpty()) {
                DB::statement("ALTER TABLE `$table` ADD UNIQUE `{$table}_unique_id_unique` (`unique_id`)");
            }
        }

        // cached query results and cached models were read without the new column
        \App\Support\QueryCache::refreshAll();
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function down(): void
    {
        foreach ($this->tables() as $table) {
            if (Schema::hasColumn($table, 'unique_id')) {
                DB::statement("ALTER TABLE `$table` DROP INDEX `{$table}_unique_id_unique`");
                DB::statement("ALTER TABLE `$table` DROP COLUMN `unique_id`");
            }
        }
        \Illuminate\Support\Facades\Cache::flush();
    }
};
