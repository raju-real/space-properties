<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Public record keys: 10 random lowercase letters (e.g. "xlylydutbd").
 * Every table has a `unique_id` column; URLs, links, form values and JSON use it, never the numeric id.
 */
class UniqueId
{
    public const LENGTH = 10;

    public const PATTERN = '/^[a-z]{10}$/';

    /** A new key that is not used in the table yet (checked straight in the database, not the cache) */
    public static function make(string $table): string
    {
        do {
            $uid = self::random();
        } while (DB::table($table)->where('unique_id', $uid)->exists());

        return $uid;
    }

    public static function random(): string
    {
        $s = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $s .= chr(97 + random_int(0, 25));
        }

        return $s;
    }

    public static function valid(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }
}
