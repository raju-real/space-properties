<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LandBill;
use App\Models\LandCollection;
use App\Models\LandLease;
use App\Services\LandBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Land Rent Collection: dues of every land lease, create due bills, collect rent, money receipts and bills */
class LandCollectionController extends Controller
{
    public function index(Request $request, LandBilling $billing)
    {
        $propertyId = $request->integer('property_id') ?: null;
        $show = in_array($request->show, ['due', 'overdue', 'all'], true) ? $request->show : 'due';
        $today = today()->toDateString();

        // one line per lease: what is open now, the oldest unpaid period and the next period to bill
        $query = LandLease::query()->with(['property:id,unique_id,code,title,location', 'client:id,unique_id,code,name,mobile,whatsapp'])
            ->withDues(true)
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($request->cycle, fn ($q, $v) => $q->where('billing_cycle', $v))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('land_leases.code', 'like', "%$term%")
                ->orWhereHas('client', fn ($c) => $c->search($term))->orWhereHas('property', fn ($p) => $p->search($term))))
            ->when($show === 'all', fn ($q) => $q->where(fn ($w) => $w->where('status', 'active')->orWhereHas('bills', fn ($b) => $b->whereColumn('paid', '<', 'amount'))))
            ->when($show === 'due', fn ($q) => $q->whereHas('bills', fn ($b) => $b->whereColumn('paid', '<', 'amount')))
            ->when($show === 'overdue', fn ($q) => $q->whereHas('bills', fn ($b) => $b->whereColumn('paid', '<', 'amount')->where('due_date', '<', $today)))
            ->orderByDesc('overdue_sum')->orderByDesc('due_sum')->orderBy('code');

        $leases = $query->get();
        $unpaid = LandBill::whereIn('land_lease_id', $leases->pluck('id'))->whereColumn('paid', '<', 'amount')->orderBy('period_start')->get()->groupBy('land_lease_id');

        return view('admin.lands.collection', [
            'leases' => $leases, 'unpaid' => $unpaid, 'show' => $show,
            'summary' => $billing->summary($propertyId),
            'missing' => $billing->missingCount($propertyId),
            'propertyId' => uid_input('property_id'),
            'properties' => \App\Models\Property::whereIn('id', LandLease::select('property_id'))->orderBy('code')->get(['unique_id', 'code', 'title'])
                ->mapWithKeys(fn ($p) => [$p->unique_id => $p->code . ' · ' . $p->title]),
        ]);
    }

    /** Create the bills of every period that has started and has none yet */
    public function generate(Request $request, LandBilling $billing)
    {
        $data = $request->validate(['property_id' => 'nullable|exists:properties,id']);
        $count = $billing->generate($data['property_id'] ?? null, $request->user());
        ActivityLog::record('land_bills_generated', null, "Generated $count land bill(s)");

        return back()->with($count ? 'success' : 'info', $count
            ? trans_choice(':count land rent bill created.|:count land rent bills created.', $count, ['count' => $count])
            : __('Every lease already has a bill for each period that has started.'));
    }

    /** Take a payment for a lease; it clears the oldest unpaid periods first */
    public function collect(Request $request, LandBilling $billing)
    {
        $data = $request->validate([
            'land_lease_id' => 'required|exists:land_leases,id',
            'upto' => 'nullable|date',
            'amount' => 'required|numeric|min:1|max:9999999999',
            'paid_at' => 'required|date|before_or_equal:today',
            'method' => ['required', Rule::in(array_keys(config('crm.payment_methods')))],
            'reference' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
        ], ['paid_at.before_or_equal' => __('The payment date cannot be in the future.')]);
        $lease = LandLease::findOrFail($data['land_lease_id']);
        $receipt = $billing->collect($lease, (float) $data['amount'], $data, $request->user(), $data['upto'] ?? null);
        ActivityLog::record('land_rent_collected', $lease, "Collected {$data['amount']} ($receipt)");

        return back()->with('success', __(':amount collected from :name. Money receipt :receipt.', ['amount' => money($data['amount']), 'name' => optional($lease->client)->name, 'receipt' => $receipt]))
            ->with('land_receipt', $receipt);
    }

    /** Edit one period's bill: amount (e.g. a discount), pay-by date, note */
    public function updateBill(Request $request, LandBill $bill)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0|max:9999999999',
            'due_date' => 'nullable|date', 'note' => 'nullable|string|max:255',
        ], [], ['amount' => __('Bill total')]);
        if ((float) $data['amount'] + 0.009 < $bill->paid) {
            throw ValidationException::withMessages(['amount' => __(':paid has already been collected for this bill, so the total cannot be less than that.', ['paid' => money($bill->paid)])]);
        }
        $bill->update(['amount' => $data['amount'], 'due_date' => $data['due_date'] ?? $bill->due_date, 'note' => $data['note'] ?? null]);
        $bill->refreshPaid();
        ActivityLog::record('land_bill_updated', $bill->lease, "Bill {$bill->code} set to {$bill->amount}");

        return back()->with('success', __('Bill :code updated.', ['code' => $bill->code]));
    }

    public function destroyBill(LandBill $bill)
    {
        if ($bill->collections()->exists()) {
            return back()->with('error', __('Rent has been collected against this bill. Delete its money receipt first.'));
        }
        ActivityLog::record('land_bill_deleted', $bill->lease, "Deleted bill {$bill->code} ({$bill->amount})");
        $bill->delete();

        return back()->with('success', __('Bill deleted.'));
    }

    /** Money receipt (one payment, may cover several periods) */
    public function receipt(string $receipt)
    {
        $rows = LandCollection::with(['bill', 'lease', 'property', 'client', 'collector'])->where('receipt_no', $receipt)->orderBy('id')->get();
        abort_if($rows->isEmpty(), 404);
        $first = $rows->first();
        $dueAfter = (float) LandBill::where('land_lease_id', $first->land_lease_id)->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d');

        return view('admin.lands.receipt', compact('rows', 'first', 'receipt', 'dueAfter'));
    }

    public function destroyReceipt(string $receipt, LandBilling $billing)
    {
        abort_unless(auth()->user()->canDelete(), 403);
        $first = LandCollection::where('receipt_no', $receipt)->firstOrFail();
        $total = LandCollection::where('receipt_no', $receipt)->sum('amount');
        $billing->deleteReceipt($receipt);
        ActivityLog::record('land_receipt_deleted', $first->lease, "Deleted money receipt $receipt (" . money($total) . ')');

        return back()->with('success', __('Money receipt :receipt deleted. The bills show the amount as due again.', ['receipt' => $receipt]));
    }

    /** Printable bill with the earlier dues */
    public function printBill(LandBill $bill)
    {
        $bill->load(['property', 'client', 'lease', 'collections']);
        $older = LandBill::where('land_lease_id', $bill->land_lease_id)->where('period_start', '<', $bill->period_start)->whereColumn('paid', '<', 'amount')->orderBy('period_start')->get();

        return view('admin.lands.bill', compact('bill', 'older'));
    }
}
