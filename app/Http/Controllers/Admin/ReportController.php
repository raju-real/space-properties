<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Property;
use App\Models\RentPayment;
use App\Models\Requirement;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * All reports share one structure: title, columns, rows, totals.
 * Each can be viewed on screen, printed / saved as PDF, or exported to Excel (CSV).
 */
class ReportController extends Controller
{
    public const REPORTS = [
        'daily' => ['Daily Report', 'bi-calendar-day'],
        'weekly' => ['Weekly Report', 'bi-calendar-week'],
        'monthly' => ['Monthly Report', 'bi-calendar-month'],
        'property-inquiries' => ['Property-wise Inquiry Report', 'bi-building'],
        'clients' => ['Client-wise Report', 'bi-people'],
        'staff' => ['Staff-wise Performance', 'bi-person-badge'],
        'sales' => ['Sales Report', 'bi-graph-up-arrow'],
        'commission' => ['Commission Report', 'bi-percent'],
        'income-expense' => ['Income & Expense Report', 'bi-cash-stack'],
        'properties' => ['Property List Report', 'bi-houses'],
    ];

    public function index()
    {
        return view('admin.reports.index', ['reports' => self::REPORTS]);
    }

    public function show(Request $request, string $type)
    {
        abort_unless(array_key_exists($type, self::REPORTS), 404);
        [$from, $to] = $this->period($request, $type);

        $method = 'report' . str_replace(' ', '', ucwords(str_replace('-', ' ', $type)));
        $report = $this->{$method}($from, $to, $request);
        $report['title'] = __(self::REPORTS[$type][0]);
        $report['type'] = $type;
        $report['period'] = dt($from) . ' - ' . dt($to);

        if ($request->export === 'csv') {
            ActivityLog::record('report_exported', null, 'Exported ' . self::REPORTS[$type][0] . ' (Excel/CSV) ' . $report['period']);

            return $this->csv($report, $type . '-report-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv');
        }

        return view($request->export === 'print' ? 'admin.reports.print' : 'admin.reports.show', [
            'report' => $report, 'from' => $from, 'to' => $to, 'reports' => self::REPORTS, 'type' => $type,
        ]);
    }

    private function period(Request $request, string $type): array
    {
        $from = $this->filterDate($request, 'from');
        $to = $this->filterDate($request, 'to');
        if ($from || $to) {
            $from = ($from ?: now()->startOfMonth())->startOfDay();
            $to = ($to ?: now())->copy()->endOfDay();

            return $to->lt($from) ? [$to->copy()->startOfDay(), $from->copy()->endOfDay()] : [$from, $to];
        }

        return match ($type) {
            'daily' => [now()->startOfDay(), now()->endOfDay()],
            'weekly' => [now()->startOfWeek(Carbon::SATURDAY), now()->endOfWeek(Carbon::FRIDAY)],
            'income-expense' => [now()->startOfYear(), now()->endOfYear()],
            'properties' => [Carbon::create(2000), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    // ---------------------------------------------------------------- reports

    /** Daily / weekly / monthly activity summary, one row per day */
    private function summary(Carbon $from, Carbon $to): array
    {
        $count = fn ($model, $col) => $model::whereBetween($col, [$from, $to])
            ->selectRaw("DATE($col) d, COUNT(*) c")->groupBy('d')->pluck('c', 'd');
        $sum = fn ($model, $col, $field, $where = null) => $model::whereBetween($col, [$from, $to])
            ->when($where, $where)->selectRaw("DATE($col) d, SUM($field) s")->groupBy('d')->pluck('s', 'd');

        $data = [
            'properties' => $count(Property::class, 'created_at'),
            'clients' => $count(Client::class, 'created_at'),
            'requirements' => $count(Requirement::class, 'created_at'),
            'inquiries' => $count(Inquiry::class, 'inquiry_at'),
            'leads' => $count(Lead::class, 'created_at'),
            'followups' => FollowUp::where('status', 'completed')->whereBetween('completed_at', [$from, $to])
                ->selectRaw('DATE(completed_at) d, COUNT(*) c')->groupBy('d')->pluck('c', 'd'),
            'visits' => $count(SiteVisit::class, 'visit_at'),
            'bookings' => $count(Booking::class, 'booking_date'),
            'payments' => $sum(Payment::class, 'paid_at', 'amount'),
            'commission' => $sum(Commission::class, 'date', 'amount', fn ($q) => $q->whereIn('party', ['buyer', 'seller'])),
            'expenses' => $sum(Expense::class, 'date', 'amount'),
        ];

        $rows = [];
        $totals = array_fill_keys(array_keys($data), 0);
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $k = $d->toDateString();
            $row = [dt($d)];
            foreach ($data as $key => $series) {
                $v = (float) ($series[$k] ?? 0);
                $totals[$key] += $v;
                $row[] = in_array($key, ['payments', 'commission', 'expenses']) ? money($v) : (int) $v;
            }
            $rows[] = $row;
        }

        $totalsRow = [__('Total')];
        foreach ($totals as $key => $v) {
            $totalsRow[] = in_array($key, ['payments', 'commission', 'expenses']) ? money($v) : (int) $v;
        }

        $cards = [
            __('New Properties') => $totals['properties'], __('New Clients') => $totals['clients'],
            __('Requirements') => $totals['requirements'], __('Inquiries') => $totals['inquiries'],
            __('Bookings') => $totals['bookings'], __('Payments Received') => money($totals['payments']),
            __('Commission') => money($totals['commission']), __('Expenses') => money($totals['expenses']),
        ];

        return [
            'columns' => [__('Date'), __('Properties'), __('Clients'), __('Requirements'), __('Inquiries'), __('Leads'),
                __('Follow-ups Done'), __('Site Visits'), __('Bookings'), __('Payments'), __('Commission'), __('Expenses')],
            'rows' => array_reverse($rows), 'totals' => $totalsRow, 'cards' => $cards,
        ];
    }

    private function reportDaily($f, $t) { return $this->summary($f, $t); }
    private function reportWeekly($f, $t) { return $this->summary($f, $t); }
    private function reportMonthly($f, $t) { return $this->summary($f, $t); }

    private function reportPropertyInquiries(Carbon $from, Carbon $to): array
    {
        $range = fn ($q) => $q->whereBetween('inquiry_at', [$from, $to]);
        $properties = Property::withTrashed()
            ->withCount([
                'inquiries' => $range,
                'inquiries as interested' => fn ($q) => $range($q)->where('interest_status', 'interested'),
                'inquiries as not_interested' => fn ($q) => $range($q)->where('interest_status', 'not_interested'),
                'inquiries as by_phone' => fn ($q) => $range($q)->where('source', 'phone'),
                'inquiries as by_whatsapp' => fn ($q) => $range($q)->where('source', 'whatsapp'),
                'inquiries as by_facebook' => fn ($q) => $range($q)->where('source', 'facebook'),
                'inquiries as by_website' => fn ($q) => $range($q)->where('source', 'website'),
            ])
            ->whereHas('inquiries', $range)->orderByDesc('inquiries_count')->get();

        return [
            'columns' => [__('Property ID'), __('Title'), __('Location'), __('Status'), __('Total'), __('Interested'), __('Not Interested'), 'Phone', 'WhatsApp', 'Facebook', __('Website')],
            'rows' => $properties->map(fn ($p) => [$p->code, $p->title, $p->location, $p->statusLabel(), $p->inquiries_count, $p->interested, $p->not_interested, $p->by_phone, $p->by_whatsapp, $p->by_facebook, $p->by_website])->all(),
            'totals' => [__('Total'), '', '', '', $properties->sum('inquiries_count'), $properties->sum('interested'), $properties->sum('not_interested'), $properties->sum('by_phone'), $properties->sum('by_whatsapp'), $properties->sum('by_facebook'), $properties->sum('by_website')],
        ];
    }

    private function reportClients(Carbon $from, Carbon $to): array
    {
        $clients = Client::with('assignee')
            ->withCount([
                'inquiries' => fn ($q) => $q->whereBetween('inquiry_at', [$from, $to]),
                'requirements' => fn ($q) => $q->whereBetween('created_at', [$from, $to]),
                'siteVisits' => fn ($q) => $q->whereBetween('visit_at', [$from, $to]),
                'bookings' => fn ($q) => $q->whereBetween('booking_date', [$from, $to]),
            ])
            ->withSum(['payments' => fn ($q) => $q->whereBetween('paid_at', [$from, $to])], 'amount')
            ->where(fn ($q) => $q->whereBetween('created_at', [$from, $to])
                ->orWhereHas('inquiries', fn ($i) => $i->whereBetween('inquiry_at', [$from, $to]))
                ->orWhereHas('requirements', fn ($i) => $i->whereBetween('created_at', [$from, $to]))
                ->orWhereHas('bookings', fn ($i) => $i->whereBetween('booking_date', [$from, $to])))
            ->orderBy('name')->get();

        return [
            'columns' => [__('Client ID'), __('Name'), __('Mobile'), __('Type'), __('Assigned To'), __('Inquiries'), __('Requirements'), __('Site Visits'), __('Bookings'), __('Paid')],
            'rows' => $clients->map(fn ($c) => [$c->code, $c->name, $c->mobile, $c->typeLabel(), optional($c->assignee)->name, $c->inquiries_count, $c->requirements_count, $c->site_visits_count, $c->bookings_count, money($c->payments_sum_amount)])->all(),
            'totals' => [__('Total'), $clients->count() . ' ' . __('clients'), '', '', '', $clients->sum('inquiries_count'), $clients->sum('requirements_count'), $clients->sum('site_visits_count'), $clients->sum('bookings_count'), money($clients->sum('payments_sum_amount'))],
        ];
    }

    private function reportStaff(Carbon $from, Carbon $to): array
    {
        $users = User::orderBy('name')->get();
        $rows = [];
        $tot = array_fill(0, 9, 0);
        foreach ($users as $u) {
            $vals = [
                Inquiry::where('received_by', $u->id)->whereBetween('inquiry_at', [$from, $to])->count(),
                Requirement::where('created_by', $u->id)->whereBetween('created_at', [$from, $to])->count(),
                Lead::where('assigned_to', $u->id)->whereBetween('created_at', [$from, $to])->count(),
                FollowUp::where('completed_by', $u->id)->whereBetween('completed_at', [$from, $to])->count(),
                FollowUp::where('assigned_to', $u->id)->overdue()->count(),
                SiteVisit::where('assigned_to', $u->id)->where('status', 'completed')->whereBetween('visit_at', [$from, $to])->count(),
                Booking::where('assigned_to', $u->id)->where('status', '!=', 'cancelled')->whereBetween('booking_date', [$from, $to])->count(),
                (float) Booking::where('assigned_to', $u->id)->where('sale_status', 'sold')->whereBetween('sold_at', [$from, $to])->sum('agreed_price'),
                (float) Commission::where('party', 'staff')->where('user_id', $u->id)->whereBetween('date', [$from, $to])->sum('amount'),
            ];
            foreach ($vals as $i => $v) $tot[$i] += $v;
            $rows[] = array_merge([$u->staff_id, $u->name, $u->roleLabel()], array_slice($vals, 0, 7), [money($vals[7]), money($vals[8])]);
        }

        return [
            'columns' => [__('Staff ID'), __('Name'), __('Role'), __('Inquiries'), __('Requirements'), __('Leads'), __('Follow-ups Done'), __('Overdue'), __('Site Visits'), __('Bookings'), __('Sales Value'), __('Commission')],
            'rows' => $rows,
            'totals' => array_merge([__('Total'), '', ''], array_slice($tot, 0, 7), [money($tot[7]), money($tot[8])]),
        ];
    }

    private function reportSales(Carbon $from, Carbon $to, Request $request): array
    {
        $bookings = Booking::with(['client', 'property', 'assignee'])->withSum('payments', 'amount')
            ->whereBetween('booking_date', [$from, $to])
            ->when($request->sale_status, fn ($q, $v) => $q->where('sale_status', $v))
            ->orderBy('booking_date')->get();

        return [
            'columns' => [__('Booking ID'), __('Date'), __('Client'), __('Property'), __('Staff'), __('Agreed Price'), __('Paid'), __('Due'), __('Booking Status'), __('Sale Status')],
            'rows' => $bookings->map(fn ($b) => [$b->code, dt($b->booking_date), optional($b->client)->name, optional($b->property)->code . ' ' . optional($b->property)->title, optional($b->assignee)->name, money($b->agreed_price), money($b->paidTotal()), money($b->dueAmount()), $b->statusLabel(), $b->saleStatusLabel()])->all(),
            'totals' => [__('Total'), $bookings->count(), '', '', '', money($bookings->sum('agreed_price')), money($bookings->sum(fn ($b) => $b->paidTotal())), money($bookings->sum(fn ($b) => $b->dueAmount())), '', $bookings->where('sale_status', 'sold')->count() . ' ' . __('sold')],
            'filters' => ['sale_status' => opts('sale_statuses')],
        ];
    }

    private function reportCommission(Carbon $from, Carbon $to, Request $request): array
    {
        $items = Commission::with(['property', 'staff', 'booking'])->whereBetween('date', [$from, $to])
            ->when($request->party, fn ($q, $v) => $q->where('party', $v))->orderBy('date')->get();

        $cards = [];
        foreach (config('crm.commission_parties') as $key => $label) {
            $cards[__($label)] = money($items->where('party', $key)->sum('amount'));
        }
        $cards[__('Received / Paid')] = money($items->sum('paid_amount'));
        $cards[__('Due')] = money($items->sum(fn ($c) => $c->dueAmount()));

        return [
            'columns' => [__('Date'), __('Type'), __('Party'), __('Property'), __('Booking'), __('Amount'), __('Paid / Received'), __('Due'), __('Status')],
            'rows' => $items->map(fn ($c) => [dt($c->date), $c->partyLabel(), $c->partyName(), optional($c->property)->code, optional($c->booking)->code, money($c->amount), money($c->paid_amount), money($c->dueAmount()), $c->statusLabel()])->all(),
            'totals' => [__('Total'), '', '', '', '', money($items->sum('amount')), money($items->sum('paid_amount')), money($items->sum(fn ($c) => $c->dueAmount())), ''],
            'cards' => $cards,
            'filters' => ['party' => opts('commission_parties')],
        ];
    }

    /** Month by month income vs expense */
    private function reportIncomeExpense(Carbon $from, Carbon $to): array
    {
        $ym = fn ($model, $col, $field, $where = null) => $model::whereBetween($col, [$from, $to])->when($where, $where)
            ->selectRaw("DATE_FORMAT($col, '%Y-%m') ym, SUM($field) s")->groupBy('ym')->pluck('s', 'ym');

        $commission = $ym(Commission::class, 'date', 'paid_amount', fn ($q) => $q->whereIn('party', ['buyer', 'seller']));
        $rent = $ym(RentPayment::class, 'paid_at', 'amount');
        $staff = $ym(Commission::class, 'date', 'paid_amount', fn ($q) => $q->where('party', 'staff'));
        $expense = $ym(Expense::class, 'date', 'amount');

        $rows = [];
        $t = [0, 0, 0, 0];
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) {
            $k = $m->format('Y-m');
            $v = [(float) ($commission[$k] ?? 0), (float) ($rent[$k] ?? 0), (float) ($staff[$k] ?? 0), (float) ($expense[$k] ?? 0)];
            foreach ($v as $i => $x) $t[$i] += $x;
            $net = $v[0] - $v[2] - $v[3];
            $rows[] = [$m->format('M Y'), money($v[0]), money($v[1]), money($v[2]), money($v[3]), money($net)];
        }

        $byCategory = Expense::whereBetween('date', [$from, $to])->selectRaw('category, SUM(amount) s')->groupBy('category')->pluck('s', 'category');
        $cards = [__('Commission Income') => money($t[0]), __('Rent Collected (for owners)') => money($t[1]), __('Staff Commission Paid') => money($t[2]), __('Expenses') => money($t[3]), __('Net Profit') => money($t[0] - $t[2] - $t[3])];
        foreach ($byCategory as $cat => $s) {
            $cards[__('Expense') . ': ' . opt_label('expense_categories', $cat)] = money($s);
        }

        return [
            'columns' => [__('Month'), __('Commission Income'), __('Rent Collected'), __('Staff Commission Paid'), __('Expenses'), __('Net Profit')],
            'rows' => $rows,
            'totals' => [__('Total'), money($t[0]), money($t[1]), money($t[2]), money($t[3]), money($t[0] - $t[2] - $t[3])],
            'cards' => $cards,
        ];
    }

    private function reportProperties(Carbon $from, Carbon $to, Request $request): array
    {
        $items = Property::with('assignee')->withCount('inquiries')
            ->whereBetween('created_at', [$from, $to])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->ptype, fn ($q, $v) => $q->where('type', $v))
            ->orderBy('code')->get();

        return [
            'columns' => [__('Property ID'), __('Title'), __('Type'), __('Purpose'), __('Location'), __('Size'), __('Price'), __('Owner'), __('Owner Mobile'), __('Status'), __('Active'), __('Inquiries')],
            'rows' => $items->map(fn ($p) => [$p->code, $p->title, $p->typeLabel(), $p->purposeLabel(), $p->location, $p->sizeLabel(), money($p->price), $p->owner_name, $p->owner_mobile, $p->statusLabel(), $p->is_active ? __('Active') : __('Inactive'), $p->inquiries_count])->all(),
            'totals' => [__('Total'), $items->count(), '', '', '', '', money($items->sum('price')), '', '', '', '', $items->sum('inquiries_count')],
            'filters' => ['status' => opts('property_statuses'), 'ptype' => opts('property_types')],
        ];
    }

    // ---------------------------------------------------------------- export

    private function csv(array $report, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bengali text correctly
            fputcsv($out, [setting('company_name') . ' - ' . $report['title']]);
            fputcsv($out, [__('Period') . ': ' . $report['period']]);
            fputcsv($out, []);
            fputcsv($out, $report['columns']);
            foreach ($report['rows'] as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) ? str_replace(config('crm.currency') . ' ', '', $v) : $v, $row));
            }
            if (! empty($report['totals'])) {
                fputcsv($out, array_map(fn ($v) => is_string($v) ? str_replace(config('crm.currency') . ' ', '', $v) : $v, $report['totals']));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
