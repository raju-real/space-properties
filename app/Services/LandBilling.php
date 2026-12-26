<?php

namespace App\Services;

use App\Models\LandBill;
use App\Models\LandCollection;
use App\Models\LandLease;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bills and rent collection for Land Management.
 *  - generate(): one bill for every period (month / quarter / half year / year / N months / whole term) that has started
 *                and has no bill yet, for every lease, up to a date
 *  - collect():  one payment pays the oldest unpaid bills of a lease first, under one money receipt number (LR-000001)
 */
class LandBilling
{
    /** Leases that can still get bills: running ones, and ended ones for the periods before they ended */
    private function leases(?int $propertyId)
    {
        return LandLease::query()->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->where(fn ($q) => $q->where('status', 'active')->orWhereNotNull('ended_on'));
    }

    /** Periods that have started on or before $upto and have no bill yet: [lease_id => [Carbon start, ...]] */
    public function missing(?int $propertyId = null, ?Carbon $upto = null): array
    {
        $upto ??= today();
        $out = [];
        foreach ($this->leases($propertyId)->with('bills:id,land_lease_id,period_start')->get() as $lease) {
            $have = $lease->bills->map(fn ($b) => $b->period_start->toDateString())->all();
            $starts = array_values(array_filter($lease->periodStarts($upto), fn ($s) => ! in_array($s->toDateString(), $have, true)));
            if ($starts) $out[$lease->id] = $starts;
        }

        return $out;
    }

    public function missingCount(?int $propertyId = null, ?Carbon $upto = null): int
    {
        return array_sum(array_map('count', $this->missing($propertyId, $upto)));
    }

    /** Create every missing bill up to $upto. Returns how many were created. */
    public function generate(?int $propertyId, ?User $user, ?Carbon $upto = null): int
    {
        $count = 0;
        foreach ($this->missing($propertyId, $upto) as $leaseId => $starts) {
            $lease = LandLease::find($leaseId);
            foreach ($starts as $start) {
                $this->createBill($lease, $start, $user);
                $count++;
            }
        }

        return $count;
    }

    /** Bills of one lease up to $upto (used when a lease is saved) */
    public function generateFor(LandLease $lease, ?User $user, ?Carbon $upto = null): int
    {
        $have = $lease->bills()->pluck('period_start')->map(fn ($d) => Carbon::parse($d)->toDateString())->all();
        $count = 0;
        foreach ($lease->periodStarts($upto ?? today()) as $start) {
            if (in_array($start->toDateString(), $have, true)) continue;
            $this->createBill($lease, $start, $user);
            $count++;
        }

        return $count;
    }

    public function createBill(LandLease $lease, Carbon $start, ?User $user = null): LandBill
    {
        [$s, $e] = $lease->periodRange($start);
        $amount = $lease->amountFor($start);

        return LandBill::create([
            'land_lease_id' => $lease->id, 'property_id' => $lease->property_id, 'client_id' => $lease->client_id,
            'period_start' => $s->toDateString(), 'period_end' => $e->toDateString(), 'amount' => $amount, 'paid' => 0,
            'status' => $amount > 0 ? 'due' : 'paid', 'due_date' => $s->copy()->addDays(max(0, (int) $lease->due_days))->toDateString(),
            'created_by' => $user?->id,
        ]);
    }

    /** Unpaid bills of a lease, oldest first (optionally only up to the bill starting on $uptoStart) */
    public function unpaidBills(LandLease $lease, ?string $uptoStart = null): Collection
    {
        return LandBill::where('land_lease_id', $lease->id)->whereColumn('paid', '<', 'amount')
            ->when($uptoStart, fn ($q) => $q->where('period_start', '<=', $uptoStart))
            ->orderBy('period_start')->get();
    }

    /**
     * Record a payment. $amount goes to the oldest unpaid bills first (up to the bill starting on $uptoStart).
     * Returns the money receipt number.
     */
    public function collect(LandLease $lease, float $amount, array $data, User $user, ?string $uptoStart = null): string
    {
        return DB::transaction(function () use ($lease, $amount, $data, $user, $uptoStart) {
            $bills = LandBill::where('land_lease_id', $lease->id)->whereColumn('paid', '<', 'amount')
                ->when($uptoStart, fn ($q) => $q->where('period_start', '<=', $uptoStart))
                ->orderBy('period_start')->lockForUpdate()->get();
            $due = round($bills->sum(fn ($b) => $b->due()), 2);
            if ($amount <= 0 || $amount > $due + 0.009) {
                throw ValidationException::withMessages(['amount' => __('The amount must be between 1 and the total due (:due).', ['due' => money($due)])]);
            }

            // next money receipt number: LR-000001, LR-000002 ... (locked so two cashiers never get the same one)
            $last = LandCollection::where('receipt_no', 'like', 'LR-%')->orderByDesc('receipt_no')->lockForUpdate()->value('receipt_no');
            $receipt = 'LR-' . str_pad((string) ((int) substr((string) $last, 3) + 1), 6, '0', STR_PAD_LEFT);
            $left = round($amount, 2);
            foreach ($bills as $bill) {
                if ($left <= 0) break;
                $pay = min($left, $bill->due());
                LandCollection::create([
                    'receipt_no' => $receipt, 'bill_id' => $bill->id, 'land_lease_id' => $lease->id, 'property_id' => $lease->property_id,
                    'client_id' => $lease->client_id, 'amount' => $pay, 'paid_at' => $data['paid_at'], 'method' => $data['method'],
                    'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null, 'collected_by' => $user->id,
                ]);
                $bill->refreshPaid();
                $left = round($left - $pay, 2);
            }
            \App\Support\QueryCache::bump('land_collections');

            return $receipt;
        });
    }

    /** Delete a whole money receipt and put its amounts back on the bills */
    public function deleteReceipt(string $receiptNo): int
    {
        return DB::transaction(function () use ($receiptNo) {
            $rows = LandCollection::where('receipt_no', $receiptNo)->get();
            $bills = $rows->pluck('bill_id')->unique();
            $rows->each->delete();
            LandBill::whereIn('id', $bills)->get()->each->refreshPaid();

            return $rows->count();
        });
    }

    /** Figures for the collection page */
    public function summary(?int $propertyId = null): array
    {
        $open = LandBill::whereColumn('paid', '<', 'amount')->when($propertyId, fn ($q) => $q->where('property_id', $propertyId));
        $monthStart = now()->startOfMonth()->toDateString();

        return [
            'due' => (float) (clone $open)->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d'),
            'overdue' => (float) (clone $open)->where('due_date', '<', today()->toDateString())->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d'),
            'received_month' => (float) LandCollection::where('paid_at', '>=', $monthStart)->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))->sum('amount'),
            'received_year' => (float) LandCollection::where('paid_at', '>=', now()->startOfYear()->toDateString())->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))->sum('amount'),
            'running' => LandLease::where('status', 'active')->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))->count(),
        ];
    }
}
