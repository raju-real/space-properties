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
            'due' => 'danger', 'partial' => 'warning', 'paid' => 'success',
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
        $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $newDir, 'page' => null]);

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
