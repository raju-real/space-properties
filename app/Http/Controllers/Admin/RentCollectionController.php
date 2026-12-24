<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Building;
use App\Models\BuildingUnit;
use App\Models\Lease;
use App\Models\RentCollection;
use App\Models\UnitBill;
use App\Services\BuildingBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Monthly Collection: bills of a month, collect rent, edit a bill, money receipts and invoices */
class RentCollectionController extends Controller
{
    public function index(Request $request, BuildingBilling $billing)
    {
        $month = $this->month($request->month);
        $buildingId = $request->integer('building_id') ?: null;

        $bills = UnitBill::with(['unit', 'building', 'tenant', 'lease'])
            ->where('unit_bills.month', $month)
            ->when($buildingId, fn ($q) => $q->where('unit_bills.building_id', $buildingId))
            ->when($request->status, fn ($q, $v) => $q->where('unit_bills.status', $v))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->whereHas('tenant', fn ($t) => $t->search($term))
                ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%$term%"))))
            ->join('building_units', 'building_units.id', '=', 'unit_bills.unit_id')
            ->orderBy('unit_bills.building_id')->orderBy('building_units.sort')->orderBy('building_units.name')
            ->select('unit_bills.*')->get();

        // dues of earlier months, per agreement
        $older = UnitBill::whereIn('lease_id', $bills->pluck('lease_id'))->where('month', '<', $month)->whereColumn('paid', '<', 'amount')
            ->selectRaw('lease_id, SUM(amount - paid) due, COUNT(*) months')->groupBy('lease_id')->get()->keyBy('lease_id');

        return view('admin.buildings.collection.index', [
            'month' => $month, 'buildingId' => uid_input('building_id'), 'bills' => $bills, 'older' => $older,
            'summary' => $billing->summary($month, $buildingId),
            'missing' => $billing->missingCount($month, $buildingId),
            'counts' => UnitBill::where('month', $month)->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
                ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'vacant' => BuildingUnit::where('status', 'vacant')->where('is_active', true)->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))->whereHas('building')->count(),
            'buildings' => Building::orderBy('name')->pluck('name', 'unique_id'),
        ]);
    }

    /** Create the month's bills for every running agreement that has none yet */
    public function generate(Request $request, BuildingBilling $billing)
    {
        $data = $request->validate(['month' => 'required|date_format:Y-m', 'building_id' => 'nullable|exists:buildings,id']);
        if ($data['month'] > now()->addMonth()->format('Y-m')) {
            return back()->with('error', __('Bills can be created up to next month only.'));
        }
        $count = $billing->generate($data['month'], $data['building_id'] ?? null, $request->user());
        ActivityLog::record('bills_generated', null, "Generated $count bill(s) for {$data['month']}");

        return back()->with($count ? 'success' : 'info', $count
            ? trans_choice(':count bill created for :month.|:count bills created for :month.', $count, ['count' => $count, 'month' => UnitBill::labelForMonth($data['month'])])
            : __('All running agreements already have a bill for this month.'));
    }

    /** Edit one month's bill: e.g. the electricity or gas amount of that month */
    public function updateBill(Request $request, UnitBill $bill)
    {
        $data = $request->validate([
            'charges' => 'nullable|array', 'charges.*' => 'nullable|numeric|min:0|max:99999999',
            'amount' => 'required|numeric|min:0|max:999999999',
            'due_date' => 'nullable|date', 'note' => 'nullable|string|max:255',
        ], [], ['amount' => __('Bill total')]);
        if ((float) $data['amount'] + 0.009 < $bill->paid) {
            throw ValidationException::withMessages(['amount' => __(':paid has already been collected for this bill, so the total cannot be less than that.', ['paid' => money($bill->paid)])]);
        }
        $bill->update(['charges' => UnitBill::cleanCharges($request->input('charges')), 'amount' => $data['amount'],
            'due_date' => $data['due_date'] ?? $bill->due_date, 'note' => $data['note'] ?? null]);
        $bill->refreshPaid();
        ActivityLog::record('bill_updated', $bill->lease, "Bill {$bill->code} ({$bill->month}) set to {$bill->amount}");

        return back()->with('success', __('Bill :code updated.', ['code' => $bill->code]));
    }

    public function destroyBill(UnitBill $bill)
    {
        if ($bill->collections()->exists()) {
            return back()->with('error', __('Rent has been collected against this bill. Delete its money receipt first.'));
        }
        ActivityLog::record('bill_deleted', $bill->lease, "Deleted bill {$bill->code} ({$bill->month}, {$bill->amount})");
        $bill->delete();

        return back()->with('success', __('Bill deleted.'));
    }

    /** Take a payment for an agreement; it clears the oldest unpaid months first */
    public function collect(Request $request, BuildingBilling $billing)
    {
        $data = $request->validate([
            'lease_id' => 'required|exists:leases,id',
            'upto_month' => 'nullable|date_format:Y-m',
            'amount' => 'required|numeric|min:1|max:999999999',
            'paid_at' => 'required|date|before_or_equal:today',
            'method' => ['required', Rule::in(array_keys(config('crm.payment_methods')))],
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
        ], ['paid_at.before_or_equal' => __('The payment date cannot be in the future.')]);
        $lease = Lease::findOrFail($data['lease_id']);
        $receipt = $billing->collect($lease, (float) $data['amount'], $data, $request->user(), $data['upto_month'] ?? null);
        ActivityLog::record('rent_collected', $lease, "Collected {$data['amount']} ($receipt)");

        return back()->with('success', __(':amount collected from :name. Money receipt :receipt.', ['amount' => money($data['amount']), 'name' => optional($lease->tenant)->name, 'receipt' => $receipt]))
            ->with('money_receipt', $receipt);
    }

    /** Money receipt (one payment, may cover several months) */
    public function receipt(string $receipt)
    {
        $rows = RentCollection::with(['bill', 'lease.unit', 'building', 'tenant', 'collector'])->where('receipt_no', $receipt)->orderBy('id')->get();
        abort_if($rows->isEmpty(), 404);
        $first = $rows->first();
        $dueAfter = (float) UnitBill::where('lease_id', $first->lease_id)->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');

        return view('admin.buildings.collection.receipt', compact('rows', 'first', 'receipt', 'dueAfter'));
    }

    public function destroyReceipt(string $receipt, BuildingBilling $billing)
    {
        abort_unless(auth()->user()->canDelete(), 403);
        $first = RentCollection::where('receipt_no', $receipt)->firstOrFail();
        $total = RentCollection::where('receipt_no', $receipt)->sum('amount');
        $billing->deleteReceipt($receipt);
        ActivityLog::record('receipt_deleted', $first->lease, "Deleted money receipt $receipt (" . money($total) . ')');

        return back()->with('success', __('Money receipt :receipt deleted. The bills show the amount as due again.', ['receipt' => $receipt]));
    }

    /** Printable bill / invoice with the earlier dues */
    public function printBill(UnitBill $bill)
    {
        $bill->load(['unit', 'building', 'tenant', 'lease', 'collections']);
        $older = UnitBill::where('lease_id', $bill->lease_id)->where('month', '<', $bill->month)->whereColumn('paid', '<', 'amount')->orderBy('month')->get();

        return view('admin.buildings.collection.bill', compact('bill', 'older'));
    }

    private function month(?string $month): string
    {
        return $month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) ? $month : now()->format('Y-m');
    }
}
