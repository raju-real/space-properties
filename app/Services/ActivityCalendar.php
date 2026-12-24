<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Expense;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentPayment;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Activity calendar data: follow-ups, site visits, bookings, sales, payments, rentals, rent, maintenance,
 * expenses and inquiries, grouped by date. Used by the calendar page and the dashboard.
 * Each kind is shown only to roles that can open its module, and staff who see only their own records
 * see only their own activities.
 */
class ActivityCalendar
{
    /** kind => [label, icon, colour, module(s)] */
    public static function kinds(): array
    {
        return [
            'followup'    => ['label' => __('Follow-ups'), 'icon' => 'bi-alarm', 'color' => '#c9a227', 'module' => ['followups']],
            'visit'       => ['label' => __('Site Visits'), 'icon' => 'bi-geo-alt', 'color' => '#0d6efd', 'module' => ['site_visits']],
            'booking'     => ['label' => __('Bookings'), 'icon' => 'bi-journal-check', 'color' => '#6f42c1', 'module' => ['bookings', 'accounts']],
            'sale'        => ['label' => __('Sales'), 'icon' => 'bi-trophy', 'color' => '#198754', 'module' => ['bookings', 'accounts']],
            'payment'     => ['label' => __('Payments'), 'icon' => 'bi-cash-coin', 'color' => '#20c997', 'module' => ['bookings', 'accounts']],
            'rental'      => ['label' => __('Rentals'), 'icon' => 'bi-house-door', 'color' => '#fd7e14', 'module' => ['rentals']],
            'rent'        => ['label' => __('Rent received'), 'icon' => 'bi-wallet2', 'color' => '#0f2a4a', 'module' => ['rentals']],
            'maintenance' => ['label' => __('Maintenance'), 'icon' => 'bi-tools', 'color' => '#6c757d', 'module' => ['rentals']],
            'expense'     => ['label' => __('Expenses'), 'icon' => 'bi-receipt-cutoff', 'color' => '#dc3545', 'module' => ['accounts']],
            'inquiry'     => ['label' => __('Inquiries'), 'icon' => 'bi-telephone-inbound', 'color' => '#0dcaf0', 'module' => ['inquiries']],
        ];
    }

    /** Kinds this user may see */
    public static function kindsFor(User $user): array
    {
        return array_filter(self::kinds(), fn ($k) => collect($k['module'])->contains(fn ($m) => $user->canAccess($m)));
    }

    /**
     * Activities between two dates, grouped by date (Y-m-d) and sorted by time.
     * $forUser limits the list to one staff member's work.
     */
    public function events(User $user, Carbon $start, Carbon $end, ?User $forUser = null): array
    {
        $events = [];
        foreach (array_keys(self::kindsFor($user)) as $kind) {
            foreach ($this->{'load' . ucfirst($kind)}($start, $end, $user, $forUser) as $e) {
                $e['kind'] = $kind;
                $events[$e['date']][] = $e;
            }
        }
        foreach ($events as &$list) {
            usort($list, fn ($a, $b) => [$a['time'] ?? '99:99', $a['kind']] <=> [$b['time'] ?? '99:99', $b['kind']]);
        }
        unset($list);
        ksort($events);

        return $events;
    }

    /** Limit to the chosen staff member (or to what the user may see) */
    private function scopeOwner($query, User $user, ?User $forUser, string $assigned = 'assigned_to', string $created = 'created_by')
    {
        $who = $forUser ?: ($user->seesAllRecords() ? null : $user);
        if (! $who) return $query;
        $table = $query->getModel()->getTable();

        return $query->where(function ($q) use ($who, $table, $assigned, $created) {
            if ($assigned) $q->where("$table.$assigned", $who->id);
            if ($created) $q->orWhere("$table.$created", $who->id);
        });
    }

    private function item(Carbon $at, bool $withTime, string $title, ?string $sub, ?string $status, ?string $statusColor, ?string $url, ?string $amount = null, ?string $who = null): array
    {
        return [
            'date' => $at->format('Y-m-d'),
            'time' => $withTime ? $at->format('H:i') : null,
            'timeLabel' => $withTime ? $at->format('h:i A') : null,
            'title' => $title,
            'sub' => $sub,
            'status' => $status,
            'statusColor' => $statusColor,
            'url' => $url,
            'amount' => $amount,
            'who' => $who,
        ];
    }

    // ---------------------------------------------------------------- sources

    private function loadFollowup($start, $end, User $user, ?User $for): array
    {
        $q = FollowUp::with(['client:id,unique_id,name,mobile', 'property:id,unique_id,code,title', 'assignee:id,unique_id,name'])
            ->whereBetween('follow_up_at', [$start, $end->copy()->endOfDay()]);
        $this->scopeOwner($q, $user, $for);

        return $q->get()->map(fn ($f) => $this->item(
            $f->follow_up_at, true,
            optional($f->client)->name ?: __('Follow-up'),
            trim($f->methodLabel() . ($f->property ? ' · ' . $f->property->code : '') . ($f->note ? ' · ' . \Illuminate\Support\Str::limit($f->note, 80) : '')),
            $f->isOverdue() ? __('Overdue') : $f->statusLabel(),
            $f->isOverdue() ? 'danger' : status_color($f->status),
            route('admin.follow-ups.edit', $f), null, optional($f->assignee)->name
        ))->all();
    }

    private function loadVisit($start, $end, User $user, ?User $for): array
    {
        $q = SiteVisit::with(['client:id,unique_id,name', 'property:id,unique_id,code,title,location', 'assignee:id,unique_id,name'])
            ->whereBetween('visit_at', [$start, $end->copy()->endOfDay()]);
        $this->scopeOwner($q, $user, $for);

        return $q->get()->map(fn ($v) => $this->item(
            $v->visit_at, true,
            optional($v->client)->name ?: __('Site Visit'),
            $v->property ? $v->property->code . ' · ' . $v->property->title . ' (' . $v->property->location . ')' : null,
            $v->statusLabel(), status_color($v->status), route('admin.site-visits.edit', $v), null, optional($v->assignee)->name
        ))->all();
    }

    private function loadBooking($start, $end, User $user, ?User $for): array
    {
        $q = Booking::with(['client:id,unique_id,name', 'property:id,unique_id,code,title', 'assignee:id,unique_id,name'])
            ->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);
        $this->scopeOwner($q, $user, $for);

        return $q->get()->map(fn ($b) => $this->item(
            $b->booking_date, false,
            $b->code . ' · ' . optional($b->client)->name,
            optional($b->property)->code . ' · ' . optional($b->property)->title,
            $b->statusLabel(), status_color($b->status), route('admin.bookings.show', $b), money($b->booking_amount), optional($b->assignee)->name
        ))->all();
    }

    private function loadSale($start, $end, User $user, ?User $for): array
    {
        $q = Booking::with(['client:id,unique_id,name', 'property:id,unique_id,code,title', 'assignee:id,unique_id,name'])
            ->where('sale_status', 'sold')->whereBetween('sold_at', [$start->toDateString(), $end->toDateString()]);
        $this->scopeOwner($q, $user, $for);

        return $q->get()->map(fn ($b) => $this->item(
            $b->sold_at, false,
            __('Sold') . ': ' . optional($b->property)->title,
            $b->code . ' · ' . optional($b->client)->name,
            __('Sold'), 'success', route('admin.bookings.show', $b), money($b->agreed_price), optional($b->assignee)->name
        ))->all();
    }

    private function loadPayment($start, $end, User $user, ?User $for): array
    {
        $q = Payment::with(['client:id,unique_id,name', 'booking:id,unique_id,code,assigned_to,created_by', 'receiver:id,unique_id,name'])
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()]);
        $who = $for ?: ($user->seesAllRecords() ? null : $user);
        if ($who) {
            $q->where(fn ($w) => $w->where('received_by', $who->id)->orWhere('created_by', $who->id)
                ->orWhereHas('booking', fn ($b) => $b->where('assigned_to', $who->id)->orWhere('created_by', $who->id)));
        }

        return $q->get()->map(fn ($p) => $this->item(
            $p->paid_at, false,
            $p->code . ' · ' . optional($p->client)->name,
            $p->purposeLabel() . ' · ' . $p->methodLabel() . ($p->booking ? ' · ' . $p->booking->code : ''),
            __('Received'), 'success', route('admin.payments.receipt', $p), money($p->amount), optional($p->receiver)->name
        ))->all();
    }

    private function loadRental($start, $end, User $user, ?User $for): array
    {
        $q = Rental::with(['tenant:id,unique_id,name', 'property:id,unique_id,code,title'])
            ->where(fn ($w) => $w->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
                ->orWhereBetween('end_date', [$start->toDateString(), $end->toDateString()]));
        if ($for) $q->where('created_by', $for->id);

        $out = [];
        foreach ($q->get() as $r) {
            $sub = optional($r->property)->code . ' · ' . optional($r->property)->title;
            if ($r->start_date && $r->start_date->between($start, $end)) {
                $out[] = $this->item($r->start_date, false, __('Rent starts') . ': ' . optional($r->tenant)->name, $sub, $r->statusLabel(), status_color($r->status), route('admin.rentals.show', $r), money($r->monthly_rent));
            }
            if ($r->end_date && $r->end_date->between($start, $end)) {
                $out[] = $this->item($r->end_date, false, __('Agreement expires') . ': ' . optional($r->tenant)->name, $sub, $r->status === 'active' ? __('Renew or end') : $r->statusLabel(), $r->status === 'active' ? 'warning' : status_color($r->status), route('admin.rentals.show', $r));
            }
        }

        return $out;
    }

    private function loadRent($start, $end, User $user, ?User $for): array
    {
        $q = RentPayment::with(['rental:id,unique_id,code,tenant_id,property_id', 'rental.tenant:id,unique_id,name', 'rental.property:id,unique_id,code'])
            ->whereBetween('paid_at', [$start->toDateString(), $end->toDateString()]);
        if ($for) $q->where('created_by', $for->id);

        return $q->get()->map(fn ($p) => $this->item(
            $p->paid_at, false,
            __('Rent') . ': ' . optional(optional($p->rental)->tenant)->name,
            optional($p->rental)->code . ' · ' . optional(optional($p->rental)->property)->code . ' · ' . $p->month,
            __('Received'), 'success', $p->rental ? route('admin.rentals.show', $p->rental) : null, money($p->amount)
        ))->all();
    }

    private function loadMaintenance($start, $end, User $user, ?User $for): array
    {
        $q = MaintenanceRecord::with('property:id,unique_id,code,title')->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        if ($for) $q->where('created_by', $for->id);

        return $q->get()->map(fn ($m) => $this->item(
            $m->date, false, $m->title, optional($m->property)->code . ' · ' . optional($m->property)->title,
            $m->statusLabel(), status_color($m->status), route('admin.maintenance.edit', $m), $m->cost ? money($m->cost) : null
        ))->all();
    }

    private function loadExpense($start, $end, User $user, ?User $for): array
    {
        $q = Expense::with('creator:id,unique_id,name')->whereBetween('date', [$start->toDateString(), $end->toDateString()]);
        if ($for) $q->where('created_by', $for->id);

        return $q->get()->map(fn ($x) => $this->item(
            $x->date, false, $x->categoryLabel(), \Illuminate\Support\Str::limit((string) $x->description, 90),
            $x->methodLabel(), 'secondary', route('admin.expenses.edit', $x), money($x->amount), optional($x->creator)->name
        ))->all();
    }

    private function loadInquiry($start, $end, User $user, ?User $for): array
    {
        $q = Inquiry::with(['client:id,unique_id,name', 'property:id,unique_id,code,title', 'receiver:id,unique_id,name'])
            ->whereBetween('inquiry_at', [$start, $end->copy()->endOfDay()]);
        $who = $for ?: ($user->seesAllRecords() ? null : $user);
        if ($who) $q->where(fn ($w) => $w->where('received_by', $who->id)->orWhere('created_by', $who->id));

        return $q->get()->map(fn ($i) => $this->item(
            $i->inquiry_at, true, optional($i->client)->name ?: $i->code,
            trim(optional($i->property)->code . ' · ' . optional($i->property)->title, ' ·'),
            $i->code, 'info', route('admin.inquiries.show', $i), null, optional($i->receiver)->name
        ))->all();
    }
}
