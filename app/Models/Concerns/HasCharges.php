<?php

namespace App\Models\Concerns;

/**
 * Monthly charges stored as JSON {charge_key: amount} (keys from Dropdown Options -> Building Charges)
 * plus total_rent / amount, which is normally their sum but may be changed by hand.
 */
trait HasCharges
{
    public function initializeHasCharges(): void
    {
        $this->mergeCasts(['charges' => 'array']);
    }

    /** [key => ['label' => .., 'amount' => ..]] for the charges with an amount, in the list's order */
    public function chargeLines(bool $withZero = false): array
    {
        $charges = (array) ($this->charges ?? []);
        $order = array_keys(config('crm.building_charges_all', config('crm.building_charges', [])));
        uksort($charges, fn ($a, $b) => (array_search($a, $order, true) === false ? 999 : array_search($a, $order, true)) <=> (array_search($b, $order, true) === false ? 999 : array_search($b, $order, true)));
        $lines = [];
        foreach ($charges as $key => $amount) {
            if (! $withZero && (float) $amount == 0) continue;
            $lines[$key] = ['label' => opt_label('building_charges', $key), 'amount' => (float) $amount];
        }

        return $lines;
    }

    public function chargesSum(): float
    {
        return (float) array_sum(array_map('floatval', (array) ($this->charges ?? [])));
    }

    /** Clean {key: amount} from a form: numbers only, known keys only, empty dropped */
    public static function cleanCharges($input): array
    {
        $known = array_keys(config('crm.building_charges_all', config('crm.building_charges', [])));
        $out = [];
        foreach ((array) $input as $key => $amount) {
            if (! in_array((string) $key, $known, true) || $amount === null || $amount === '') continue;
            $out[(string) $key] = round(max(0, (float) $amount), 2);
        }

        return $out;
    }
}
