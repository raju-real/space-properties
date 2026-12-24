<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Hardening for known Laravel 9 validation advisories that are only fixed in Laravel 12+
 * (which needs PHP 8.2+). Remove when the framework is upgraded.
 *
 *  - Numbers with huge exponents (e.g. "1e999999999") can exhaust CPU in the numeric / decimal rules.
 *  - Very deep or very large input arrays, and array keys that are empty or not valid UTF-8, are used
 *    to bypass or overload the "distinct" and wildcard validation rules.
 *
 * No form in this CRM needs any of these, so such requests are refused with 422.
 */
class RejectHostileInput
{
    private const MAX_DEPTH = 5;
    private const MAX_ITEMS = 2000;
    private const MAX_KEY_LENGTH = 100;

    public function handle(Request $request, Closure $next)
    {
        $count = 0;
        if (! $this->clean($request->query->all(), 0, $count) || ! $this->clean($request->request->all(), 0, $count)) {
            abort(422, __('The request contains invalid data.'));
        }

        return $next($request);
    }

    private function clean(array $data, int $depth, int &$count): bool
    {
        if ($depth > self::MAX_DEPTH) return false;

        foreach ($data as $key => $value) {
            if (++$count > self::MAX_ITEMS) return false;

            if (is_string($key)) {
                if ($key === '' || strlen($key) > self::MAX_KEY_LENGTH || ! mb_check_encoding($key, 'UTF-8')) return false;
            }

            if (is_array($value)) {
                if (! $this->clean($value, $depth + 1, $count)) return false;
            } elseif (is_string($value) && strlen($value) < 64 && preg_match('/^\s*[+-]?(\d+\.?\d*|\.\d+)\s*e\s*[+-]?\d{3,}\s*$/i', $value)) {
                // scientific notation with an exponent of 100 or more: never a real price, size or amount
                return false;
            }
        }

        return true;
    }
}
