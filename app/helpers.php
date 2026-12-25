<?php

/*
|--------------------------------------------------------------------------
| Global helper functions used across views and controllers
|--------------------------------------------------------------------------
*/

use App\Models\Setting;

if (! function_exists('money')) {
    /** Format an amount in Bangladeshi style grouping: ৳ 85,00,000 */
    function money($amount, bool $symbol = true): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        $amount = abs($amount);
        $decimals = fmod($amount, 1) > 0 ? 2 : 0;
        $parts = explode('.', number_format($amount, $decimals, '.', ''));
        $int = $parts[0];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest . ',' . $last3;
        }
        $out = $int . (isset($parts[1]) ? '.' . $parts[1] : '');

        return ($negative ? '-' : '') . ($symbol ? config('crm.currency') . ' ' : '') . $out;
    }
}

if (! function_exists('num')) {
    /** Number without useless trailing zeros: 5.50 -> 5.5, 3.00 -> 3 */
    function num($value): string
    {
        if ($value === null || $value === '') return '';

        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }
}

if (! function_exists('opts')) {
    /** Translated option list from config/crm.php, e.g. opts('property_types') */
    function opts(string $list): array
    {
        $out = [];
        foreach (array_keys(config("crm.$list", [])) as $key) {
            $out[$key] = opt_label($list, (string) $key);
        }

        return $out;
    }
}

if (! function_exists('opt_label')) {
    /** Label of one option in the current language (admin-entered Bengali label first, then lang/bn.json) */
    function opt_label(string $list, ?string $key): string
    {
        if ($key === null || $key === '') return '';
        $bn = config("crm.option_meta.$list.$key.bn");
        if ($bn && app()->getLocale() === 'bn') return $bn;
        $label = config("crm.{$list}_all.$key") ?? config("crm.$list.$key");

        return $label ? __($label) : ucfirst(str_replace('_', ' ', $key));
    }
}

if (! function_exists('site_text')) {
    /** Website text from Settings -> Website content, or its translated default (config crm.site_content) */
    function site_text(string $key): string
    {
        $value = setting($key);
        if ($value !== null && $value !== '') return (string) $value;

        return __((string) config("crm.site_content.$key", ''));
    }
}

if (! function_exists('site_testimonials')) {
    /** Testimonials: one per line, "Name | Role | Words" */
    function site_testimonials(): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', site_text('testimonials')) as $line) {
            $parts = array_map('trim', explode('|', $line));
            if (count($parts) >= 3 && $parts[0] !== '' && $parts[2] !== '') $out[] = ['name' => $parts[0], 'role' => $parts[1], 'text' => implode(' | ', array_slice($parts, 2))];
        }

        return $out;
    }
}

if (! function_exists('opt_code')) {
    /** Short code of an option, e.g. F for the Flat property type (used to build property ids) */
    function opt_code(string $list, ?string $key): ?string
    {
        return config("crm.option_meta.$list.$key.code") ?: null;
    }
}

if (! function_exists('opt_icon')) {
    /** Bootstrap icon of an option (property types) */
    function opt_icon(string $list, ?string $key, string $default = 'bi-house'): string
    {
        return config("crm.option_meta.$list.$key.icon") ?: $default;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('dt')) {
    /** Consistent date / datetime display */
    function dt($date, bool $withTime = false): string
    {
        if (! $date) return '-';
        $date = $date instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($date) : \Illuminate\Support\Carbon::parse($date);

        return $withTime ? $date->format('d M Y, h:i A') : $date->format('d M Y');
    }
}

if (! function_exists('status_color')) {
    /** Bootstrap colour for any status / stage key */
    function status_color(?string $status): string
    {
        return [
            'available' => 'success', 'on_hold' => 'warning', 'sold' => 'danger', 'rented' => 'info',
            'open' => 'primary', 'in_progress' => 'info', 'matched' => 'success', 'closed' => 'secondary', 'cancelled' => 'secondary',
            'new' => 'primary', 'contacted' => 'info', 'interested' => 'success', 'follow_up' => 'warning', 'site_visit' => 'purple',
            'negotiation' => 'orange', 'booked' => 'teal', 'lost' => 'danger',
            'pending' => 'warning', 'completed' => 'success', 'confirmed' => 'primary',
            'scheduled' => 'primary', 'rescheduled' => 'warning', 'no_show' => 'danger',
            'not_interested' => 'danger', 'undecided' => 'secondary',
            'due' => 'danger', 'partial' => 'warning', 'paid' => 'success', 'read' => 'info', 'converted' => 'success',
            'active' => 'success', 'ended' => 'secondary', 'done' => 'success', 'occupied' => 'danger', 'vacant' => 'success',
            'low' => 'secondary', 'normal' => 'info', 'high' => 'warning', 'urgent' => 'danger',
            'success' => 'success', 'failed' => 'danger', 'pass' => 'success', 'fail' => 'danger',
        ][$status] ?? 'secondary';
    }
}

if (! function_exists('badge')) {
    /** Rendered status badge HTML */
    function badge(?string $status, ?string $label = null): string
    {
        if (! $status) return '';

        return '<span class="badge badge-soft-' . status_color($status) . '">' . e($label ?? __(ucfirst(str_replace('_', ' ', $status)))) . '</span>';
    }
}

if (! function_exists('human_size')) {
    function human_size($bytes): string
    {
        $bytes = (float) $bytes;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1) . ' ' . $units[$i];
    }
}

if (! function_exists('sort_link')) {
    /** Sortable table header link that keeps current filters */
    function sort_link(string $column, string $label): string
    {
        $current = request('sort');
        $dir = request('dir', 'desc');
        $newDir = ($current === $column && $dir === 'asc') ? 'desc' : 'asc';
        $icon = $current === $column ? ($dir === 'asc' ? 'bi-sort-up' : 'bi-sort-down') : 'bi-arrow-down-up opacity-25';
        $url = uid_url_with(['sort' => $column, 'dir' => $newDir, 'page' => null]);

        return '<a href="' . e($url) . '" class="sort-link">' . e($label) . ' <i class="bi ' . $icon . '"></i></a>';
    }
}

if (! function_exists('map_embed_url')) {
    /**
     * Turns what the admin pasted (Google Maps "Embed a map" iframe code, an embed link, or a plain
     * address / "lat,lng") into a safe Google Maps embed URL. Returns null when empty.
     */
    function map_embed_url(?string $input): ?string
    {
        $input = trim((string) $input);
        if ($input === '') return null;
        if (preg_match('~src=["\']([^"\']+)["\']~i', $input, $m)) $input = html_entity_decode($m[1]);
        if (preg_match('~^https://(www\.)?google\.[a-z.]+/maps/embed\?~i', $input)) return $input;
        if (preg_match('~^https?://~i', $input)) {
            // a normal Google Maps link: use the place / coordinates in it when present
            if (preg_match('~@(-?\d+\.\d+),(-?\d+\.\d+)~', $input, $c)) $input = $c[1] . ',' . $c[2];
            elseif (preg_match('~/place/([^/@]+)~', $input, $p)) $input = urldecode(str_replace('+', ' ', $p[1]));
            elseif (preg_match('~[?&]q=([^&]+)~', $input, $q)) $input = urldecode($q[1]);
            else return null;
        }

        return 'https://maps.google.com/maps?q=' . rawurlencode(strip_tags($input)) . '&z=15&output=embed';
    }
}

if (! function_exists('rich_text')) {
    /**
     * Safe HTML for text written in the rich-text editor (CKEditor). Old plain-text values keep their line breaks.
     * Everything is filtered by HTMLPurifier: no scripts, no event handlers, only safe tags and links.
     */
    function rich_text(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') return '';
        if ($html === strip_tags($html)) return nl2br(e($html));

        static $purifier = null;
        if (! $purifier) {
            $config = \HTMLPurifier_Config::createDefault();
            $cache = storage_path('framework/cache/purifier');
            if (! is_dir($cache)) @mkdir($cache, 0775, true);
            $config->set('Cache.SerializerPath', $cache);
            $config->set('HTML.Allowed', 'p,br,strong,b,em,i,u,s,ul,ol,li,h2,h3,h4,blockquote,a[href|target|rel],table,thead,tbody,tr,th,td,hr,span');
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('HTML.TargetNoopener', true);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('AutoFormat.RemoveEmpty', true);
            $purifier = new \HTMLPurifier($config);
        }

        return $purifier->purify($html);
    }
}

if (! function_exists('plain_text')) {
    /** Rich text reduced to plain text (meta descriptions, WhatsApp messages, CSV) */
    function plain_text(?string $html, int $limit = 0): string
    {
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', (string) $html);
        $html = preg_replace('#<(br|/p|/li|/h[1-6]|/div|/tr|/td|/th|/blockquote)\b[^>]*>#i', ' ', $html);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $limit ? \Illuminate\Support\Str::limit($text, $limit) : $text;
    }
}

if (! function_exists('uid')) {
    /** Public key of a record: $model->unique_id (null-safe). Use it, never ->id, in links and form values. */
    function uid($model): ?string
    {
        return $model ? $model->unique_id : null;
    }
}

if (! function_exists('uid_of')) {
    /** unique_id for a numeric id of a model class (one cached lookup per class and request) */
    function uid_of(string $class, $id): ?string
    {
        static $maps = [];
        if (! $id) return null;
        if (! isset($maps[$class])) {
            $q = $class::query();
            if (method_exists($class, 'bootSoftDeletes')) $q->withTrashed();
            $maps[$class] = $q->pluck('unique_id', 'id')->all();
        }

        return $maps[$class][$id] ?? null;
    }
}

if (! function_exists('uid_input')) {
    /** A record-key field as the browser sent it (the unique id), e.g. to pre-select a filter dropdown */
    function uid_input(string $key, $default = null)
    {
        $orig = request()->attributes->get('uid_original', []);
        if (array_key_exists($key, $orig)) return $orig[$key];
        $v = request()->input($key);

        return \App\Support\UniqueId::valid($v) ? $v : $default;
    }
}

if (! function_exists('uid_original_input')) {
    /** The whole input with record keys as unique ids: use with ->withInput(uid_original_input()) */
    function uid_original_input(): array
    {
        return array_replace(request()->input(), request()->attributes->get('uid_original', []));
    }
}

if (! function_exists('uid_options')) {
    /** [unique_id => label] for a dropdown, from a query or collection of models */
    function uid_options($models, string|\Closure $label = 'name'): array
    {
        $models = $models instanceof \Illuminate\Support\Collection ? $models : $models->get();

        return $models->mapWithKeys(fn ($m) => [$m->unique_id => $label instanceof \Closure ? $label($m) : $m->{$label}])->all();
    }
}

if (! function_exists('uid_fields')) {
    /** Request fields that carry a record key on the current route => model class (config crm.uid_fields + route overrides) */
    function uid_fields(?string $routeName = null): array
    {
        $map = config('crm.uid_fields', []);
        $name = $routeName ?? (string) optional(request()->route())->getName();
        foreach (config('crm.uid_route_fields', []) as $pattern => $fields) {
            if (fnmatch($pattern, $name)) $map = $fields + $map;
        }

        return $map;
    }
}
if (! function_exists('uid_query')) {
    /**
     * The current query string as the browser sent it (record keys as unique ids). Use this, not
     * request()->query()/except()/fullUrlWithQuery(), to build links that keep the filters: those hold
     * the numeric ids the middleware turned them into.
     */
    function uid_query(): array
    {
        $q = request()->query();
        foreach (request()->attributes->get('uid_original', []) as $k => $v) {
            if (array_key_exists($k, $q)) $q[$k] = $v;
        }

        return $q;
    }
}

if (! function_exists('uid_except')) {
    /** uid_query() without some keys: route('x.index', ['status' => 'a'] + uid_except(['status', 'page'])) */
    function uid_except(array|string $keys): array
    {
        return \Illuminate\Support\Arr::except(uid_query(), (array) $keys);
    }
}

if (! function_exists('uid_url_with')) {
    /** The current URL with some query values changed (null removes one), keeping unique ids */
    function uid_url_with(array $params): string
    {
        $q = array_filter(array_merge(uid_query(), $params), fn ($v) => $v !== null);

        return request()->url() . ($q ? '?' . \Illuminate\Support\Arr::query($q) : '');
    }
}
if (! function_exists('can_open')) {
    /**
     * Can the logged-in user open this record's page? Same rules as the controllers: the role must have the module,
     * and for staff-owned records (clients, leads, bookings ...) a restricted user must be its assignee or creator.
     * Use it before linking from one module to another: <a> when true, plain text when false.
     */
    function can_open($model): bool
    {
        $user = auth()->user();
        if (! $model || ! $user) return false;
        $base = class_basename($model);
        $module = ['Client' => 'clients', 'Property' => 'properties', 'Lead' => 'leads', 'Booking' => 'bookings', 'Rental' => 'rentals',
            'Requirement' => 'requirements', 'Inquiry' => 'inquiries', 'FollowUp' => 'followups', 'SiteVisit' => 'site_visits',
            'Building' => 'buildings', 'Tenant' => 'buildings', 'Lease' => 'buildings', 'ContactMessage' => 'messages'][$base] ?? null;
        if ($module && ! $user->canAccess($module)) return false;
        if ($user->seesAllRecords()) return true;
        if ($base === 'Inquiry') return in_array($user->id, [(int) $model->received_by, (int) $model->created_by], true);

        return ! in_array($base, ['Client', 'Lead', 'Booking', 'Requirement', 'FollowUp', 'SiteVisit'], true) || $model->isVisibleTo($user);
    }
}
