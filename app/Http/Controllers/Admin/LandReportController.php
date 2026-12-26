<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsReport;
use App\Http\Controllers\Controller;
use App\Models\LandBill;
use App\Models\LandCollection;
use App\Models\LandLease;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;

/** Land Management reports: who owes what (Land Due Report) and what was received (Land Collection Report) */
class LandReportController extends Controller
{
    use ExportsReport;

    /** Unpaid bills on a date, one line per lease */
    public function dues(Request $request)
    {
        $asOf = $this->filterDate($request, 'date', today());
        $propertyId = $request->integer('property_id') ?: null;
        $minDays = in_array((int) $request->overdue, [1, 30, 90, 180, 365], true) ? (int) $request->overdue : 0;

        $bills = LandBill::where('period_start', '<=', $asOf->toDateString())->whereColumn('paid', '<', 'amount')
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($request->cycle, fn ($q, $v) => $q->whereHas('lease', fn ($l) => $l->where('billing_cycle', $v)))
            ->orderBy('period_start')->get();
        $leases = LandLease::withTrashed()->with(['client', 'property'])->whereIn('id', $bills->pluck('land_lease_id')->unique())->get()->keyBy('id');

        $lines = $bills->groupBy('land_lease_id')->map(function ($group, $leaseId) use ($leases, $asOf) {
            $oldest = $group->min('due_date');

            return [
                'lease' => $leases[$leaseId] ?? null,
                'bills' => $group,
                'billed' => (float) $group->sum('amount'),
                'paid' => (float) $group->sum('paid'),
                'due' => (float) $group->sum(fn ($b) => $b->amount - $b->paid),
                'overdue_days' => $oldest && $oldest->lt($asOf) ? $oldest->diffInDays($asOf) : 0,
            ];
        })->filter(fn ($l) => $l['lease'])
            ->when($minDays > 0, fn ($c) => $c->filter(fn ($l) => $l['overdue_days'] >= $minDays))
            ->sortByDesc('due')->values();

        $report = [
            'title' => __('Land Due Report'),
            'period' => __('As of') . ' ' . dt($asOf) . ($propertyId ? ' · ' . Property::find($propertyId)?->code : ''),
            'columns' => [__('Lessee'), __('Mobile'), __('Property'), __('Lease'), __('Billing cycle'), __('Unpaid periods'), __('Overdue (days)'), __('Total due')],
            'rows' => $lines->map(fn ($l) => [
                optional($l['lease']->client)->name, optional($l['lease']->client)->mobile,
                optional($l['lease']->property)->code . ' ' . optional($l['lease']->property)->title,
                $l['lease']->code . ($l['lease']->status === 'ended' ? ' (' . __('Ended') . ')' : ''), $l['lease']->cycleLabel(),
                $l['bills']->map(fn ($b) => $b->periodLabel())->implode(', '), $l['overdue_days'], money($l['due']),
            ])->all(),
            'totals' => [__('Total'), '', $lines->count() . ' ' . __('leases'), '', '', $lines->sum(fn ($l) => $l['bills']->count()), '', money($lines->sum('due'))],
            'cards' => [
                __('Total due') => money($lines->sum('due')),
                __('Lessees with dues') => $lines->count(),
                __('Overdue 90+ days') => money($lines->filter(fn ($l) => $l['overdue_days'] >= 90)->sum('due')),
            ],
        ];
        if ($export = $this->exportReport($request, $report, 'land-due-report-' . $asOf->format('Ymd'))) return $export;

        return view('admin.lands.reports.dues', [
            'lines' => $lines, 'asOf' => $asOf, 'propertyId' => uid_input('property_id'), 'report' => $report, 'minDays' => $minDays,
            'properties' => $this->properties(),
        ]);
    }

    /** Money received in a date range */
    public function collections(Request $request)
    {
        $from = $this->filterDate($request, 'from', now()->startOfMonth());
        $to = $this->filterDate($request, 'to', now())->endOfDay();
        if ($to->lt($from)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        $method = array_key_exists((string) $request->query('method'), config('crm.payment_methods')) ? $request->query('method') : null;
        $propertyId = $request->integer('property_id') ?: null;

        $rows = LandCollection::with(['bill', 'lease', 'property', 'client', 'collector'])
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->when($propertyId, fn ($q) => $q->where('property_id', $propertyId))
            ->when($method, fn ($q, $v) => $q->where('method', $v))
            ->when($request->integer('collected_by'), fn ($q, $v) => $q->where('collected_by', $v))
            ->orderBy('paid_at')->orderBy('id')->get();

        $cards = [__('Total collected') => money($rows->sum('amount')), __('Money receipts') => $rows->pluck('receipt_no')->unique()->count()];
        foreach ($rows->groupBy('method') as $m => $group) {
            $cards[opt_label('payment_methods', $m)] = money($group->sum('amount'));
        }

        $report = [
            'title' => __('Land Collection Report'),
            'period' => dt($from) . ' - ' . dt($to) . ($propertyId ? ' · ' . Property::find($propertyId)?->code : ''),
            'columns' => [__('Date'), __('Receipt'), __('Property'), __('Lessee'), __('Lease'), __('For period'), __('Method'), __('Reference'), __('Collected by'), __('Amount')],
            'rows' => $rows->map(fn ($r) => [
                dt($r->paid_at), $r->receipt_no, optional($r->property)->code, optional($r->client)->name, optional($r->lease)->code,
                $r->bill ? $r->bill->periodLabel() : '', $r->methodLabel(), $r->reference, optional($r->collector)->name, money($r->amount),
            ])->all(),
            'totals' => [__('Total'), '', '', '', '', '', '', '', '', money($rows->sum('amount'))],
            'cards' => $cards,
        ];
        if ($export = $this->exportReport($request, $report, 'land-collection-report-' . $from->format('Ymd') . '-' . $to->format('Ymd'))) return $export;

        return view('admin.lands.reports.collections', [
            'rows' => $rows, 'from' => $from, 'to' => $to, 'propertyId' => uid_input('property_id'), 'report' => $report,
            'byProperty' => $rows->groupBy('property_id')->map(fn ($g) => ['uid' => uid($g->first()->property), 'name' => optional($g->first()->property)->code . ' · ' . optional($g->first()->property)->title, 'total' => $g->sum('amount'), 'count' => $g->pluck('receipt_no')->unique()->count()]),
            'properties' => $this->properties(),
            'staff' => User::whereIn('id', LandCollection::select('collected_by')->distinct())->orderBy('name')->pluck('name', 'unique_id'),
        ]);
    }

    private function properties()
    {
        return Property::whereIn('id', LandLease::withTrashed()->select('property_id'))->orderBy('code')->get(['unique_id', 'code', 'title'])
            ->mapWithKeys(fn ($p) => [$p->unique_id => $p->code . ' · ' . $p->title]);
    }
}
