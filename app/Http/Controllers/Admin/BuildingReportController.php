<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ExportsReport;
use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Lease;
use App\Models\RentCollection;
use App\Models\UnitBill;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Building Management reports: who owes what (Due Report) and what was received (Collection Report) */
class BuildingReportController extends Controller
{
    use ExportsReport;

    /** Unpaid bills up to a month, one line per agreement */
    public function dues(Request $request)
    {
        $asOf = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->month) ? $request->month : now()->format('Y-m');
        $buildingId = $request->integer('building_id') ?: null;

        $bills = UnitBill::where('month', '<=', $asOf)->whereColumn('paid', '<', 'amount')
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->orderBy('month')->get(['id', 'lease_id', 'month', 'amount', 'paid']);
        $leases = Lease::withTrashed()->with(['tenant', 'unit', 'building'])->whereIn('id', $bills->pluck('lease_id')->unique())->get()->keyBy('id');

        $lines = $bills->groupBy('lease_id')->map(function ($group, $leaseId) use ($leases) {
            $lease = $leases[$leaseId] ?? null;

            return [
                'lease' => $lease,
                'months' => $group->pluck('month')->all(),
                'billed' => (float) $group->sum('amount'),
                'paid' => (float) $group->sum('paid'),
                'due' => (float) $group->sum(fn ($b) => $b->amount - $b->paid),
            ];
        })->filter(fn ($l) => $l['lease'])
            ->when($request->integer('min_months') > 0, fn ($c) => $c->filter(fn ($l) => count($l['months']) >= $request->integer('min_months')))
            ->sortByDesc('due')->values();

        $report = [
            'title' => __('Due Report'),
            'period' => __('Up to') . ' ' . UnitBill::labelForMonth($asOf) . ($buildingId ? ' · ' . Building::find($buildingId)?->name : ''),
            'columns' => [__('Building'), __('Unit'), __('Tenant'), __('Mobile'), __('Agreement'), __('Months due'), __('Unpaid months'), __('Total due')],
            'rows' => $lines->map(fn ($l) => [
                optional($l['lease']->building)->name, optional($l['lease']->unit)->name, optional($l['lease']->tenant)->name, optional($l['lease']->tenant)->mobile,
                $l['lease']->code . ($l['lease']->status === 'ended' ? ' (' . __('Ended') . ')' : ''),
                count($l['months']), implode(', ', array_map(fn ($m) => Carbon::createFromFormat('Y-m-d', $m . '-01')->format('M y'), $l['months'])), money($l['due']),
            ])->all(),
            'totals' => [__('Total'), '', $lines->count() . ' ' . __('tenants'), '', '', $lines->sum(fn ($l) => count($l['months'])), '', money($lines->sum('due'))],
            'cards' => [
                __('Total due') => money($lines->sum('due')),
                __('Tenants with dues') => $lines->count(),
                __('Of them, agreement ended') => $lines->filter(fn ($l) => $l['lease']->status === 'ended')->count(),
            ],
        ];
        if ($export = $this->exportReport($request, $report, 'due-report-' . $asOf)) return $export;

        return view('admin.buildings.reports.dues', [
            'lines' => $lines, 'asOf' => $asOf, 'buildingId' => uid_input('building_id'), 'report' => $report,
            'buildings' => Building::orderBy('name')->pluck('name', 'unique_id'),
        ]);
    }

    /** Money received in a date range */
    public function collections(Request $request)
    {
        $from = $this->filterDate($request, 'from', now()->startOfMonth());
        $to = $this->filterDate($request, 'to', now())->endOfDay();
        if ($to->lt($from)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        $method = array_key_exists((string) $request->query('method'), config('crm.payment_methods')) ? $request->query('method') : null;
        $buildingId = $request->integer('building_id') ?: null;

        $rows = RentCollection::with(['bill', 'lease.unit', 'building', 'tenant', 'collector'])
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])
            ->when($buildingId, fn ($q) => $q->where('building_id', $buildingId))
            ->when($method, fn ($q, $v) => $q->where('method', $v))
            ->when($request->integer('collected_by'), fn ($q, $v) => $q->where('collected_by', $v))
            ->orderBy('paid_at')->orderBy('id')->get();

        $cards = [__('Total collected') => money($rows->sum('amount')), __('Money receipts') => $rows->pluck('receipt_no')->unique()->count()];
        foreach ($rows->groupBy('method') as $method => $group) {
            $cards[opt_label('payment_methods', $method)] = money($group->sum('amount'));
        }

        $report = [
            'title' => __('Collection Report'),
            'period' => dt($from) . ' - ' . dt($to) . ($buildingId ? ' · ' . Building::find($buildingId)?->name : ''),
            'columns' => [__('Date'), __('Receipt'), __('Building'), __('Unit'), __('Tenant'), __('Bill month'), __('Method'), __('Reference'), __('Collected by'), __('Amount')],
            'rows' => $rows->map(fn ($r) => [
                dt($r->paid_at), $r->receipt_no, optional($r->building)->name, optional(optional($r->lease)->unit)->name, optional($r->tenant)->name,
                $r->bill ? Carbon::createFromFormat('Y-m-d', $r->bill->month . '-01')->format('M Y') : '', $r->methodLabel(), $r->reference, optional($r->collector)->name, money($r->amount),
            ])->all(),
            'totals' => [__('Total'), '', '', '', '', '', '', '', '', money($rows->sum('amount'))],
            'cards' => $cards,
        ];
        if ($export = $this->exportReport($request, $report, 'collection-report-' . $from->format('Ymd') . '-' . $to->format('Ymd'))) return $export;

        return view('admin.buildings.reports.collections', [
            'rows' => $rows, 'from' => $from, 'to' => $to, 'buildingId' => uid_input('building_id'), 'report' => $report,
            'byBuilding' => $rows->groupBy('building_id')->map(fn ($g) => ['uid' => uid($g->first()->building), 'name' => optional($g->first()->building)->name, 'total' => $g->sum('amount'), 'count' => $g->pluck('receipt_no')->unique()->count()]),
            'buildings' => Building::orderBy('name')->pluck('name', 'unique_id'),
            'staff' => User::whereIn('id', RentCollection::select('collected_by')->distinct())->orderBy('name')->pluck('name', 'unique_id'),
        ]);
    }
}
