<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Model / query cache built only on Laravel's Cache facade, so it works with any cache driver
 * (file, database, redis, memcached...). Change CACHE_DRIVER in .env and nothing else.
 *
 * How it stays correct:
 *  - Every table has a "version" token in the cache (qc:v:<table>).
 *  - A cached SELECT is stored under a key made of its SQL, its bindings and the versions of
 *    every table the SQL reads (FROM, JOIN, sub-queries, counts).
 *  - Any write to a table (model observer + insert/update/delete on the query builder) gives the
 *    table a new version, so every cached result that used it is ignored from that moment on.
 *  - Admin -> System -> Cache can refresh one table, all data, or clear the whole cache.
 */
class QueryCache
{
    public const PREFIX = 'qc:';

    /** versions already read in this request */
    private static array $versions = [];

    private static ?bool $enabled = null;

    /** tables changed in this request (shown in the debug footer / tests) */
    public static array $bumped = [];

    public static int $hits = 0;

    public static int $misses = 0;

    // ------------------------------------------------------------------ on / off

    public static function enabled(): bool
    {
        if (self::$enabled !== null) return self::$enabled;
        if (! config('crm.cache.enabled', true)) return self::$enabled = false;

        try {
            // read straight from the table (not through a cached model) to avoid recursion
            $value = Cache::rememberForever(self::PREFIX . 'enabled', function () {
                $v = DB::table('settings')->where('key', 'query_cache_enabled')->value('value');
                return $v === null ? '1' : (string) $v;
            });
        } catch (\Throwable $e) {
            $value = '1';
        }

        return self::$enabled = $value !== '0';
    }

    public static function setEnabled(bool $on): void
    {
        $row = DB::table('settings')->where('key', 'query_cache_enabled');
        if ($row->exists()) {
            $row->update(['value' => $on ? '1' : '0', 'updated_at' => now()]);
        } else {
            DB::table('settings')->insert(['key' => 'query_cache_enabled', 'value' => $on ? '1' : '0', 'unique_id' => UniqueId::make('settings'), 'updated_at' => now(), 'created_at' => now()]);
        }
        Cache::forever(self::PREFIX . 'enabled', $on ? '1' : '0');
        self::$enabled = $on;
        self::refreshAll();
    }

    public static function ttl(): int
    {
        return (int) config('crm.cache.ttl', 21600);
    }

    // ------------------------------------------------------------------ versions

    public static function version(string $table): string
    {
        if (isset(self::$versions[$table])) return self::$versions[$table];

        $key = self::PREFIX . 'v:' . $table;
        $v = Cache::get($key);
        if (! $v) {
            // never reuse an old token: if the version was evicted, start a new one
            $v = self::newToken();
            Cache::forever($key, $v);
        }

        return self::$versions[$table] = $v;
    }

    /** Give tables a new version: every cached result that read them is discarded */
    public static function bump(string|array $tables): void
    {
        foreach ((array) $tables as $table) {
            $table = self::cleanTable($table);
            if ($table === '') continue;
            $v = self::newToken();
            try {
                Cache::forever(self::PREFIX . 'v:' . $table, $v);
                Cache::forever(self::PREFIX . 'changed:' . $table, now()->toDateTimeString());
            } catch (\Throwable $e) {
                // cache store unavailable: reads will simply miss
            }
            self::$versions[$table] = $v;
            self::$bumped[$table] = true;
        }
    }

    /** Refresh every cached query (all tables) */
    public static function refreshAll(): void
    {
        self::bump('*global*');
        Cache::forget('crm_settings');
        Cache::forget('crm_lookup_options');
        Cache::forget(self::PREFIX . 'enabled');
        self::$enabled = null;
    }

    public static function lastChanged(string $table): ?string
    {
        return Cache::get(self::PREFIX . 'changed:' . $table);
    }

    private static function newToken(): string
    {
        return base_convert((string) (int) (microtime(true) * 1000), 10, 36) . Str::random(6);
    }

    public static function cleanTable($table): string
    {
        if (! is_string($table)) return '';
        $table = trim(preg_split('/\s+as\s+/i', trim($table, '` '))[0], '` ');

        return strtolower($table);
    }

    // ------------------------------------------------------------------ reading

    /** Tables a SQL statement reads: FROM / JOIN targets, including sub-queries */
    public static function tablesIn(string $sql): array
    {
        preg_match_all('/\b(?:from|join)\s+`?([a-z0-9_]+)`?/i', $sql, $m);

        return array_values(array_unique(array_map('strtolower', $m[1])));
    }

    public static function cacheable(Builder $query, string $sql): bool
    {
        if (! self::enabled()) return false;
        if ($query->lock) return false;                                   // SELECT ... FOR UPDATE
        if ($query->getConnection()->transactionLevel() > 0) return false; // must see own uncommitted rows
        if (stripos($sql, 'rand(') !== false) return false;               // random order must stay random

        // a "right now" timestamp makes every key unique; caching it would only fill the disk
        $now = time();
        foreach ($query->getBindings() as $b) {
            if ($b instanceof DateTimeInterface && abs($b->getTimestamp() - $now) < 5) return false;
            if (is_string($b) && strlen($b) === 19 && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $b) && abs(strtotime($b) - $now) < 5) return false;
        }

        return true;
    }

    /** Cached result of a SELECT */
    public static function select(Builder $query, string $sql, array $bindings, \Closure $run): array
    {
        $tables = self::tablesIn($sql);
        $parts = [$query->getConnection()->getName(), $sql, serialize(self::normaliseBindings($bindings)), self::version('*global*')];
        foreach ($tables as $t) $parts[] = $t . '=' . self::version($t);

        $key = self::PREFIX . 'q:' . ($tables[0] ?? 'raw') . ':' . sha1(implode('|', $parts));

        try {
            $hit = Cache::get($key);
        } catch (\Throwable $e) {
            return $run();
        }
        if (is_array($hit)) {
            self::$hits++;
            return $hit;
        }

        self::$misses++;
        $rows = $run();
        try {
            Cache::put($key, $rows, self::ttl());
        } catch (\Throwable $e) {
        }

        return $rows;
    }

    private static function normaliseBindings(array $bindings): array
    {
        return array_map(fn ($b) => $b instanceof DateTimeInterface ? $b->format('Y-m-d H:i:s.uP') : ($b instanceof \BackedEnum ? $b->value : $b), $bindings);
    }

    // ------------------------------------------------------------------ house-keeping

    /**
     * Remove expired entries of the file cache (the file driver never deletes them by itself).
     * Other drivers expire entries on their own. Returns [files removed, bytes freed].
     */
    public static function prune(): array
    {
        if (config('cache.default') !== 'file') return [0, 0];
        $dir = config('cache.stores.file.path');
        if (! is_dir($dir)) return [0, 0];

        $removed = 0; $bytes = 0; $now = time();
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile() || $file->getFilename() === '.gitignore') continue;
            $h = @fopen($file->getPathname(), 'r');
            if (! $h) continue;
            $expire = (int) fread($h, 10);
            fclose($h);
            if ($expire > 0 && $expire < $now) {
                $size = $file->getSize();
                if (@unlink($file->getPathname())) { $removed++; $bytes += $size; }
            }
        }

        return [$removed, $bytes];
    }

    /** Number of entries and size of the file cache (null for other drivers) */
    public static function fileStats(): ?array
    {
        if (config('cache.default') !== 'file') return null;
        $dir = config('cache.stores.file.path');
        $count = 0; $bytes = 0;
        if (is_dir($dir)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile() && $file->getFilename() !== '.gitignore') { $count++; $bytes += $file->getSize(); }
            }
        }

        return ['count' => $count, 'bytes' => $bytes];
    }
}
