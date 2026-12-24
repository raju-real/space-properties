<?php

namespace App\Models\Concerns;

/**
 * Translate a stored option key (e.g. "on_hold") into its label via config/crm.php
 */
trait Labels
{
    public static function optionLabel(string $list, ?string $key): string
    {
        return opt_label($list, $key);
    }
}
