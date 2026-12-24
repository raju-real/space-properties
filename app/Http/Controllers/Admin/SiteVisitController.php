<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\SiteVisit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiteVisitController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'upcoming');
        $query = SiteVisit::query()->visibleTo($request->user())->with(['client', 'property', 'assignee'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->whereHas('client', fn ($c) => $c->search($term))
                ->orWhereHas('property', fn ($p) => $p->search($term))))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('visit_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('visit_at', '<=', $v));

        match ($tab) {
            'today' => $query->whereDate('visit_at', today())->orderBy('visit_at'),
            'past' => $query->where('visit_at', '<', now()->startOfDay())->orderByDesc('visit_at'),
            'all' => $query->orderByDesc('visit_at'),
            default => $query->where('visit_at', '>=', now()->startOfDay())->where('status', 'scheduled')->orderBy('visit_at'),
        };

        return view('admin.site_visits.index', [
            'visits' => $query->paginate($this->perPage())->withQueryString(),
            'tab' => $tab, 'staff' => $this->staffOptions(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.site_visits.form', [
            'visit' => new SiteVisit([
                'client_id' => $request->client_id, 'property_id' => $request->property_id, 'lead_id' => $request->lead_id,
                'visit_at' => $this->dateParam($request), 'status' => 'scheduled', 'assigned_to' => auth()->id(),
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $visit = SiteVisit::create($data);

        // Move the related lead forward to "Site Visit"
        if ($visit->lead && in_array($visit->lead->stage, ['new', 'contacted', 'interested', 'follow_up'], true)) {
            $visit->lead->update(['stage' => 'site_visit']);
        }

        return redirect()->route('admin.site-visits.index')->with('success', __('Site visit booked for :date.', ['date' => dt($visit->visit_at, true)]));
    }

    public function edit(SiteVisit $siteVisit)
    {
        $this->ensureVisible($siteVisit);
        $siteVisit->load(['client', 'property']);

        return view('admin.site_visits.form', ['visit' => $siteVisit, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, SiteVisit $siteVisit)
    {
        $this->ensureVisible($siteVisit);
        $siteVisit->update($this->validated($request));

        if ($request->filled('next_follow_up_at')) {
            $request->validate(['next_follow_up_at' => 'date']);
            FollowUp::create([
                'client_id' => $siteVisit->client_id, 'property_id' => $siteVisit->property_id, 'lead_id' => $siteVisit->lead_id,
                'follow_up_at' => $request->next_follow_up_at, 'method' => 'call', 'status' => 'pending',
                'note' => __('After site visit') . ': ' . ($siteVisit->next_action ?: $siteVisit->feedback),
                'assigned_to' => $siteVisit->assigned_to, 'created_by' => $request->user()->id,
            ]);
        }

        return redirect()->route('admin.site-visits.index', ['tab' => 'all'])->with('success', __('Site visit updated successfully.'));
    }

    public function destroy(SiteVisit $siteVisit)
    {
        $this->ensureCanDelete();
        $siteVisit->delete();

        return back()->with('success', __('Site visit moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'client_id' => 'required|exists:clients,id',
            'property_id' => 'required|exists:properties,id',
            'lead_id' => 'nullable|exists:leads,id',
            'visit_at' => 'required|date',
            'status' => ['required', Rule::in(array_keys(config('crm.visit_statuses')))],
            'feedback' => 'nullable|string|max:5000',
            'next_action' => 'nullable|string|max:255',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
    }
}
