<?php

namespace App\Http\Middleware;

use App\Support\UniqueId;
use Closure;
use Illuminate\Http\Request;

/**
 * Links and forms carry record keys as unique ids (?building_id=xlylydutbd). This turns them into the
 * numeric ids the controllers and validation rules (exists:buildings,id) work with.
 *
 *  - a valid unique id  -> its numeric id
 *  - an unknown unique id, or a raw number -> 0 (so "exists" validation fails and filters match nothing):
 *    numeric ids are never accepted from outside.
 *
 * The values as sent are kept in $request->attributes('uid_original') so a form that fails validation
 * shows the same selection again (see App\Exceptions\Handler::invalid and uid_input()).
 * The field list is config('crm.uid_fields'); per-route exceptions in config('crm.uid_route_fields').
 */
class ResolveUniqueIds
{
    public function handle(Request $request, Closure $next)
    {
        $map = uid_fields((string) optional($request->route())->getName());

        $originals = [];
        foreach (['query', 'request'] as $bag) {
            foreach ($request->{$bag}->all() as $key => $value) {
                if (! isset($map[$key]) || $value === null || $value === '' || $value === []) continue;
                $originals[$key] = $value;
                $request->{$bag}->set($key, is_array($value)
                    ? array_map(fn ($v) => $this->resolve($map[$key], $v), $value)
                    : $this->resolve($map[$key], $value));
            }
        }
        if ($originals) $request->attributes->set('uid_original', $originals);

        return $next($request);
    }

    private function resolve(string $class, mixed $value): int|string|null
    {
        if ($value === null || $value === '') return $value;
        if (! UniqueId::valid($value)) return 0;

        return $class::idFromUid($value) ?? 0;
    }
}
