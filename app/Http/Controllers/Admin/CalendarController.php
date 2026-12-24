<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Activity calendar page (month grid). The data comes from App\Services\ActivityCalendar. */
class CalendarController extends Controller
{
    public function index(Request $request, ActivityCalendar $calendar)
    {
        $user = $request->user();
        $month = $this->month($request->query('month'));
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        // Managers can look at one staff member's calendar; "mine" shows only my own work
        $staffId = $user->seesAllRecords() ? (int) $request->query('staff') : 0;
        $mine = $request->boolean('mine');
        $forUser = $mine ? $user : ($staffId ? User::find($staffId) : null);

        $events = $calendar->events($user, $start, $end, $forUser);

        $totals = [];
        foreach ($events as $date => $list) {
            if (substr($date, 0, 7) !== $month->format('Y-m')) continue;
            foreach ($list as $e) $totals[$e['kind']] = ($totals[$e['kind']] ?? 0) + 1;
        }

        return view('admin.calendar.index', [
            'month' => $month, 'start' => $start, 'end' => $end, 'events' => $events,
            'kinds' => ActivityCalendar::kindsFor($user), 'totals' => $totals,
            'staff' => $user->seesAllRecords() ? $this->staffOptions() : [], 'staffId' => $staffId, 'mine' => $mine,
        ]);
    }

    private function month(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfDay();
            } catch (\Throwable $e) {
            }
        }

        return today()->startOfMonth();
    }
}
