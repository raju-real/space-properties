<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Commission;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Requirement;
use App\Models\SiteVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $propertyCounts = Property::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $stats = [
            'properties'       => $propertyCounts->sum(),
            'available'        => $propertyCounts['available'] ?? 0,
            'sold'             => $propertyCounts['sold'] ?? 0,
            'rented'           => $propertyCounts['rented'] ?? 0,
            'on_hold'          => $propertyCounts['on_hold'] ?? 0,
            'inactive'         => Property::where('is_active', false)->count(),
            'clients'          => Client::count(),
            'new_leads'        => Lead::visibleTo($user)->where('stage', 'new')->count(),
            'open_requirements'=> Requirement::visibleTo($user)->open()->count(),
            'today_followups'  => FollowUp::visibleTo($user)->today()->count(),
            'overdue_followups'=> FollowUp::visibleTo($user)->overdue()->count(),
            'upcoming_visits'  => SiteVisit::visibleTo($user)->where('status', 'scheduled')->where('visit_at', '>=', now())->count(),
            'bookings'         => Booking::visibleTo($user)->where('status', '!=', 'cancelled')->count(),
            'inquiries_month'  => Inquiry::where('inquiry_at', '>=', now()->startOfMonth())->count(),
            'total_commission' => Commission::whereIn('party', ['buyer', 'seller'])->sum('amount'),
            'commission_received' => Commission::whereIn('party', ['buyer', 'seller'])->sum('paid_amount'),
        ];

        // Monthly sales (last 12 months): number of final sales and their value
        $start = now()->subMonths(11)->startOfMonth();
        $sales = Booking::where('sale_status', 'sold')->whereNotNull('sold_at')->where('sold_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(sold_at, '%Y-%m') as ym, COUNT(*) as cnt, SUM(agreed_price) as total")
            ->groupBy('ym')->get()->keyBy('ym');
        $bookingsByMonth = Booking::where('booking_date', '>=', $start)->where('status', '!=', 'cancelled')
            ->selectRaw("DATE_FORMAT(booking_date, '%Y-%m') as ym, COUNT(*) as cnt")
            ->groupBy('ym')->pluck('cnt', 'ym');

        $chart = ['labels' => [], 'sales' => [], 'value' => [], 'bookings' => []];
        for ($i = 0; $i < 12; $i++) {
            $m = $start->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $chart['labels'][] = $m->format('M y');
            $chart['sales'][] = (int) ($sales[$key]->cnt ?? 0);
            $chart['value'][] = (float) ($sales[$key]->total ?? 0);
            $chart['bookings'][] = (int) ($bookingsByMonth[$key] ?? 0);
        }

        $leadStages = Lead::visibleTo($user)->selectRaw('stage, COUNT(*) as total')->groupBy('stage')->pluck('total', 'stage');

        $todayFollowUps = FollowUp::visibleTo($user)->with(['client', 'property', 'assignee'])
            ->pending()->where('follow_up_at', '<=', now()->endOfDay())
            ->orderBy('follow_up_at')->limit(8)->get();

        $upcomingVisits = SiteVisit::visibleTo($user)->with(['client', 'property', 'assignee'])
            ->where('status', 'scheduled')->where('visit_at', '>=', now()->startOfDay())
            ->orderBy('visit_at')->limit(6)->get();

        $recentRequirements = Requirement::visibleTo($user)->with('client')->open()->latest()->limit(6)->get();

        $expiringRentals = $user->canAccess('rentals')
            ? Rental::with(['property', 'tenant'])->where('status', 'active')->whereNotNull('end_date')
                ->where('end_date', '<=', now()->addDays(30))->orderBy('end_date')->limit(5)->get()
            : collect();

        $activities = $user->canAccess('logs')
            ? ActivityLog::with('user')->whereNotIn('action', ['logout'])->latest('id')->limit(10)->get()
            : ActivityLog::with('user')->where('user_id', $user->id)->latest('id')->limit(10)->get();

        // Backup health warning for admins
        $backupWarning = null;
        if ($user->canAccess('backups')) {
            $last = Backup::where('status', 'success')->whereIn('type', ['database', 'full'])->latest()->first();
            $lastFailed = Backup::latest()->first();
            if (! $last || $last->created_at->lt(now()->subHours(36))) {
                $backupWarning = __('No successful backup in the last 36 hours. Please create a backup now.');
            } elseif ($lastFailed && $lastFailed->status === 'failed') {
                $backupWarning = __('The last backup attempt failed') . ': ' . $lastFailed->message;
            }
        }

        // Fallback when Windows Task Scheduler is not set up: run any due scheduled backup after the page is sent
        if (! app()->runningUnitTests() && Cache::add('crm-backup-check', 1, 900)) {
            app()->terminating(function () {
                $lock = Cache::lock('crm-backup-run', 3600);
                if (! $lock->get()) return;
                try {
                    app(\App\Services\BackupService::class)->runDueSchedules();
                } catch (\Throwable $e) {
                    report($e);
                } finally {
                    $lock->release();
                }
            });
        }

        // Activity calendar widget: this month (mini calendar) and the next 7 days (agenda)
        $calendar = null;
        if ($user->canAccess('calendar')) {
            $calStart = today()->startOfMonth()->startOfWeek(\Illuminate\Support\Carbon::SUNDAY);
            $calEnd = today()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SATURDAY)->startOfDay();
            if ($calEnd->lt(today()->addDays(6))) $calEnd = today()->addDays(6)->endOfWeek(\Illuminate\Support\Carbon::SATURDAY)->startOfDay();
            $calendar = [
                'start' => $calStart,
                'end' => $calEnd,
                'events' => app(\App\Services\ActivityCalendar::class)->events($user, $calStart, $calEnd),
                'kinds' => \App\Services\ActivityCalendar::kindsFor($user),
            ];
        }

        // Once a day: remove expired entries of the file cache (other cache drivers expire entries themselves)
        if (! app()->runningUnitTests() && Cache::add('crm-cache-prune', 1, 86400)) {
            app()->terminating(function () {
                try {
                    \App\Support\QueryCache::prune();
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        // Building Management: this month's rent at a glance
        $buildingStats = null;
        if ($user->canAccess('buildings') && \App\Models\Building::exists()) {
            $billing = app(\App\Services\BuildingBilling::class);
            $month = now()->format('Y-m');
            $units = \App\Models\BuildingUnit::where('is_active', true)->whereHas('building', fn ($b) => $b->where('is_active', true))
                ->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
            $buildingStats = $billing->summary($month, null) + [
                'month' => $month, 'missing' => $billing->missingCount($month, null),
                'units' => $units->sum(), 'occupied' => $units['occupied'] ?? 0, 'vacant' => $units['vacant'] ?? 0,
                'expiring' => \App\Models\Lease::where('status', 'active')->whereNotNull('end_date')->where('end_date', '<=', today()->addDays(30))->count(),
            ];
        }

        return view('admin.dashboard', compact(
            'stats', 'chart', 'leadStages', 'todayFollowUps', 'upcomingVisits', 'recentRequirements',
            'expiringRentals', 'activities', 'backupWarning', 'calendar', 'buildingStats'
        ));
    }

    /** Global search box in the header */
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q'));
        $user = $request->user();
        $results = ['properties' => collect(), 'clients' => collect(), 'requirements' => collect(), 'leads' => collect(), 'tenants' => collect(), 'buildings' => collect()];

        if (mb_strlen($q) >= 2) {
            if ($user->canAccess('properties')) {
                $results['properties'] = Property::search($q)->with('coverPhoto')->limit(10)->get();
            }
            if ($user->canAccess('clients')) {
                $results['clients'] = Client::visibleTo($user)->search($q)->limit(10)->get();
            }
            if ($user->canAccess('requirements')) {
                $results['requirements'] = Requirement::visibleTo($user)->with('client')
                    ->where(fn ($w) => $w->where('code', 'like', "%$q%")->orWhere('preferred_location', 'like', "%$q%")
                        ->orWhere('details', 'like', "%$q%")
                        ->orWhereHas('client', fn ($c) => $c->search($q)))
                    ->limit(10)->get();
            }
            if ($user->canAccess('leads')) {
                $results['leads'] = Lead::visibleTo($user)->with('client')
                    ->where(fn ($w) => $w->where('code', 'like', "%$q%")->orWhereHas('client', fn ($c) => $c->search($q)))
                    ->limit(10)->get();
            }
            if ($user->canAccess('buildings')) {
                $results['tenants'] = \App\Models\Tenant::search($q)->with(['activeLeases.unit', 'activeLeases.building'])->limit(10)->get();
                $results['buildings'] = \App\Models\Building::search($q)->withCount('units')->limit(10)->get();
            }
        }

        return view('admin.search', compact('q', 'results'));
    }
}
