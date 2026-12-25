<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** One value of an admin-editable dropdown list (see config crm.dynamic_lists) */
class LookupOption extends Model
{
    use \App\Models\Concerns\CachesQueries, \App\Models\Concerns\HasUniqueId;
    use LogsActivity;

    private const CACHE = 'crm_lookup_options';

    protected $fillable = ['list', 'key', 'short_code', 'label_en', 'label_bn', 'icon', 'sort', 'is_active', 'is_system'];

    protected $casts = ['is_active' => 'boolean', 'is_system' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(fn () => Cache::forget(self::CACHE));
    }

    public function logLabel(): string { return $this->list . ': ' . $this->label_en; }

    /**
     * Replaces the config/crm.php defaults with the stored lists, once per request:
     *   crm.<list>          active options  key => English label (used by forms & validation)
     *   crm.<list>_all      all options     key => English label (labels of old records)
     *   crm.option_meta     Bengali label, icon and short code per key
     */
    public static function applyToConfig(): void
    {
        $rows = Cache::rememberForever(self::CACHE, fn () => static::orderBy('sort')->orderBy('id')
            ->get(['list', 'key', 'short_code', 'label_en', 'label_bn', 'icon', 'is_active'])->toArray());

        foreach (collect($rows)->groupBy('list') as $list => $items) {
            config([
                "crm.$list" => $items->where('is_active', true)->pluck('label_en', 'key')->all(),
                "crm.{$list}_all" => $items->pluck('label_en', 'key')->all(),
                "crm.option_meta.$list" => $items->mapWithKeys(fn ($i) => [$i['key'] => ['bn' => $i['label_bn'], 'icon' => $i['icon'], 'code' => $i['short_code']]])->all(),
            ]);
        }
    }

    /** Number of records that store this option's key */
    public function usageCount(): int
    {
        $total = 0;
        foreach (config("crm.dynamic_lists.{$this->list}.used_in", []) as $use) {
            [$table, $column] = $use;
            $total += ($use[2] ?? null) === 'json'
                ? DB::table($table)->whereNotNull(DB::raw("JSON_EXTRACT(`$column`, " . DB::getPdo()->quote('$."' . $this->key . '"') . ')'))->count()
                : DB::table($table)->where($column, $this->key)->count();
        }

        return $total;
    }
}
