<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Arr;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    /** Rows per page from ?per_page= (limited to allowed values) */
    protected function perPage(): int
    {
        $pp = (int) request('per_page', config('crm.per_page'));

        return in_array($pp, config('crm.per_page_options'), true) ? $pp : config('crm.per_page');
    }

    /**
     * A date from a GET filter (?from=2026-12-01). A wrong value is ignored with a message instead of
     * validate()'s redirect back, because "back" can be the same bad URL and loop.
     */
    protected function filterDate(\Illuminate\Http\Request $request, string $key, ?\Illuminate\Support\Carbon $default = null): ?\Illuminate\Support\Carbon
    {
        $value = $request->query($key);
        if ($value === null || $value === '') return $default;
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            } catch (\Throwable $e) {
            }
        }
        session()->now('error', __('":value" is not a valid date, so it was ignored.', ['value' => \Illuminate\Support\Str::limit(is_string($value) ? $value : '?', 30)]));

        return $default;
    }

    /** Default date-time for new follow-ups / visits: ?date=Y-m-d (from the calendar) at 11:00, else tomorrow 11:00 */
    protected function dateParam(\Illuminate\Http\Request $request): \Illuminate\Support\Carbon
    {
        $date = $request->query('date');
        if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            try {
                return \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $date)->setTime(11, 0);
            } catch (\Throwable $e) {
            }
        }

        return now()->addDay()->setTime(11, 0);
    }

    /** Apply ?sort=&dir= ordering, only for whitelisted columns */
    protected function applySort(Builder $query, array $allowed, string $default = 'id', string $defaultDir = 'desc'): Builder
    {
        $sort = request('sort');
        $dir = request('dir') === 'asc' ? 'asc' : 'desc';
        if ($sort && in_array($sort, $allowed, true)) {
            return $query->orderBy($query->getModel()->getTable() . '.' . $sort, $dir);
        }

        return $query->orderBy($query->getModel()->getTable() . '.' . $default, $defaultDir);
    }

    /** Active staff for "assigned to" dropdowns */
    protected function staffOptions()
    {
        return User::active()->orderBy('name')->get(['id', 'unique_id', 'name', 'role']);
    }

    protected function ensureCanDelete(): void
    {
        abort_unless(auth()->user()->canDelete(), 403, __('Only Admin / Manager can delete records.'));
    }

    /** Non-admin users must not see records that are not theirs */
    protected function ensureVisible($model, array $ownerColumns = ['assigned_to', 'created_by']): void
    {
        $user = auth()->user();
        if ($user->seesAllRecords()) return;
        foreach ($ownerColumns as $col) {
            if ((int) $model->{$col} === (int) $user->id) return;
        }
        abort(403, __('This record is not assigned to you.'));
    }

    /** Converts empty strings to null for nullable inputs */
    protected function clean(array $data): array
    {
        return Arr::map($data, fn ($v) => $v === '' ? null : $v);
    }
}
