<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LoginHistory;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function activity(Request $request)
    {
        $logs = ActivityLog::query()->with('user')
            ->when($request->q, fn ($q, $t) => $q->where('description', 'like', "%$t%"))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->action, fn ($q, $v) => $q->where('action', $v))
            ->when($request->subject_type, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->latest('id')->paginate($this->perPage())->withQueryString();

        return view('admin.logs.activity', [
            'logs' => $logs,
            'staff' => $this->staffOptions(),
            'actions' => ActivityLog::distinct()->orderBy('action')->pluck('action'),
            'types' => ActivityLog::distinct()->whereNotNull('subject_type')->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }

    public function logins(Request $request)
    {
        $logins = LoginHistory::query()->with('user')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('username', 'like', "%$t%")->orWhere('ip_address', 'like', "%$t%")))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->filled('success'), fn ($q) => $q->where('success', $request->success === '1'))
            ->when($request->from, fn ($q, $v) => $q->whereDate('logged_in_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('logged_in_at', '<=', $v))
            ->latest('logged_in_at')->paginate($this->perPage())->withQueryString();

        return view('admin.logs.logins', ['logins' => $logins, 'staff' => $this->staffOptions()]);
    }
}
