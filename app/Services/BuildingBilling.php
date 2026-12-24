<?php

namespace App\Services;

use App\Models\Lease;
use App\Models\RentCollection;
use App\Models\UnitBill;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Monthly bills and rent collection for Building Management.
 *  - generate(): one bill per agreement per month, copied from the agreement's charges (editable afterwards)
 *  - collect():  one payment pays the oldest unpaid bills of an agreement first, under one money receipt number
 */
class BuildingBilling
{
    /** Bills for every agreement running in $month that has none yet. Returns the number created. */
    public function generate(string $month, ?int $buildingId, User $user): int
    {
        $leases = Lease::activeIn($month)->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->whereDoesntHave('bills', fn ($q) => $q->where('month', $month))->get();

        foreach ($leases as $lease) {
            $this->createBill($lease, $month, $user);
        }

        return $leases->count();
    }

    public function createBill(Lease $lease, string $month, ?User $user = null): UnitBill
    {
        $first = Carbon::createFromFormat('Y-m-d', $month . '-01');
        $day = min(max(1, (int) $lease->rent_due_day), $first->daysInMonth);

        return UnitBill::create([
            'lease_id' => $lease->id, 'building_id' => $lease->building_id, 'unit_id' => $lease->unit_id, 'tenant_id' => $lease->tenant_id,
            'month' => $month, 'charges' => $lease->charges, 'amount' => $lease->total_rent, 'paid' => 0,
            'status' => $lease->total_rent > 0 ? 'due' : 'paid',
            'due_date' => $first->copy()->day($day)->toDateString(), 'created_by' => $user?->id,
        ]);
    }

    /** Agreements running in $month without a bill yet */
    public function missingCount(string $month, ?int $buildingId): int
    {
        return Lease::activeIn($month)->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->whereDoesntHave('bills', fn ($q) => $q->where('month', $month))->count();
    }

    /** Unpaid bills of an agreement up to (and including) $uptoMonth, oldest first */
    public function unpaidBills(Lease $lease, ?string $uptoMonth = null): Collection
    {
        return UnitBill::where('lease_id', $lease->id)->whereColumn('paid', '<', 'amount')
            ->when($uptoMonth, fn ($q) => $q->where('month', '<=', $uptoMonth))
            ->orderBy('month')->get();
    }

    /**
     * Record a payment. $amount goes to the oldest unpaid bills first (up to $uptoMonth).
     * Returns the money receipt number.
     */
    public function collect(Lease $lease, float $amount, array $data, User $user, ?string $uptoMonth = null): string
    {
        return DB::transaction(function () use ($lease, $amount, $data, $user, $uptoMonth) {
            $bills = UnitBill::where('lease_id', $lease->id)->whereColumn('paid', '<', 'amount')
                ->when($uptoMonth, fn ($q) => $q->where('month', '<=', $uptoMonth))
                ->orderBy('month')->lockForUpdate()->get();
            $due = round($bills->sum(fn ($b) => $b->due()), 2);
            if ($amount <= 0 || $amount > $due + 0.009) {
                throw ValidationException::withMessages(['amount' => __('The amount must be between 1 and the total due (:due).', ['due' => money($due)])]);
            }

            // next money receipt number: MR-000001, MR-000002 ... (locked so two cashiers never get the same one)
            $last = RentCollection::where('receipt_no', 'like', 'MR-%')->orderByDesc('receipt_no')->lockForUpdate()->value('receipt_no');
            $receipt = 'MR-' . str_pad((string) ((int) substr((string) $last, 3) + 1), 6, '0', STR_PAD_LEFT);
            $left = round($amount, 2);
            foreach ($bills as $bill) {
                if ($left <= 0) break;
                $pay = min($left, $bill->due());
                RentCollection::create([
                    'receipt_no' => $receipt, 'bill_id' => $bill->id, 'lease_id' => $lease->id, 'building_id' => $lease->building_id,
                    'tenant_id' => $lease->tenant_id, 'amount' => $pay, 'paid_at' => $data['paid_at'], 'method' => $data['method'],
                    'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null, 'collected_by' => $user->id,
                ]);
                $bill->refreshPaid();
                $left = round($left - $pay, 2);
            }
            \App\Support\QueryCache::bump('rent_collections');

            return $receipt;
        });
    }

    /** Delete a whole money receipt and put its amounts back on the bills */
    public function deleteReceipt(string $receiptNo): int
    {
        return DB::transaction(function () use ($receiptNo) {
            $rows = RentCollection::where('receipt_no', $receiptNo)->get();
            $bills = $rows->pluck('bill_id')->unique();
            $rows->each->delete();
            UnitBill::whereIn('id', $bills)->get()->each->refreshPaid();

            return $rows->count();
        });
    }

    /**
     * Month summary: billed, collected (against this month's bills), due of this month, older dues still open.
     */
    public function summary(string $month, ?int $buildingId): array
    {
        $bills = UnitBill::where('month', $month)->when($buildingId, fn ($q) => $q->where('building_id', $buildingId));
        $billed = (float) (clone $bills)->sum('amount');
        $paid = (float) (clone $bills)->sum('paid');
        $older = (float) UnitBill::where('month', '<', $month)->whereColumn('paid', '<', 'amount')
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');
        $receivedInMonth = (float) RentCollection::whereBetween('paid_at', [$month . '-01', Carbon::createFromFormat('Y-m-d', $month . '-01')->endOfMonth()->toDateString()])
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))->sum('amount');

        return [
            'billed' => $billed, 'paid' => $paid, 'due' => max(0, $billed - $paid), 'older_due' => $older,
            'received' => $receivedInMonth, 'rate' => $billed > 0 ? round($paid / $billed * 100) : 0,
        ];
    }
}
