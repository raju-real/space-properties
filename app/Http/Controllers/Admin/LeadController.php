<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    private function filtered(Request $request)
    {
        return Lead::query()->visibleTo($request->user())->with(['client', 'property', 'assignee'])
            ->when($request->q, function ($q, $term) {
                $q->where(fn ($w) => $w->where('leads.code', 'like', "%$term%")
                    ->orWhereHas('client', fn ($c) => $c->search($term))
                    ->orWhereHas('property', fn ($p) => $p->search($term)));
            })
            ->when($request->stage, fn ($q, $v) => $q->where('stage', $v))
            ->when($request->source, fn ($q, $v) => $q->where('source', $v))
            ->when($request->priority, fn ($q, $v) => $q->where('priority', $v))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    public function index(Request $request)
    {
        $query = $this->filtered($request);
        $this->applySort($query, ['code', 'stage', 'expected_value', 'created_at', 'stage_changed_at']);

        $counts = Lead::visibleTo($request->user())->selectRaw('stage, COUNT(*) total')->groupBy('stage')->pluck('total', 'stage');

        return view('admin.leads.index', [
            'leads' => $query->paginate($this->perPage())->withQueryString(),
            'counts' => $counts,
            'staff' => $this->staffOptions(),
        ]);
    }

    /** Pipeline board: one column per stage */
    public function board(Request $request)
    {
        $leads = $this->filtered($request)->whereNotIn('stage', $request->boolean('all') ? [] : ['sold', 'lost'])
            ->latest('stage_changed_at')->limit(400)->get()->groupBy('stage');

        return view('admin.leads.board', ['leads' => $leads, 'staff' => $this->staffOptions()]);
    }

    public function create(Request $request)
    {
        return view('admin.leads.form', [
            'lead' => new Lead([
                'client_id' => $request->client_id, 'property_id' => $request->property_id, 'requirement_id' => $request->requirement_id,
                'stage' => 'new', 'source' => 'phone', 'assigned_to' => auth()->id(),
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $lead = Lead::create($data);

        return redirect()->route('admin.leads.show', $lead)->with('success', __('Lead :code created.', ['code' => $lead->code]));
    }

    public function show(Lead $lead)
    {
        $this->ensureVisible($lead);
        $lead->load(['client', 'property', 'requirement', 'assignee', 'followUps.assignee', 'followUps.completer', 'siteVisits.property']);

        return view('admin.leads.show', compact('lead'));
    }

    public function edit(Lead $lead)
    {
        $this->ensureVisible($lead);
        $lead->load(['client', 'property']);

        return view('admin.leads.form', ['lead' => $lead, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Lead $lead)
    {
        $this->ensureVisible($lead);
        $lead->update($this->validated($request));

        return redirect()->route('admin.leads.show', $lead)->with('success', __('Lead updated successfully.'));
    }

    public function updateStage(Request $request, Lead $lead)
    {
        $this->ensureVisible($lead);
        $request->validate([
            'stage' => ['required', Rule::in(array_keys(config('crm.lead_stages')))],
            'lost_reason' => 'nullable|string|max:255',
        ]);
        $lead->update(['stage' => $request->stage, 'lost_reason' => $request->stage === 'lost' ? $request->lost_reason : $lead->lost_reason]);
        $msg = __('Lead moved to :stage.', ['stage' => $lead->stageLabel()]);

        return $request->wantsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    public function destroy(Lead $lead)
    {
        $this->ensureCanDelete();
        $lead->delete();

        return redirect()->route('admin.leads.index')->with('success', __('Lead moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'client_id' => 'required|exists:clients,id',
            'property_id' => 'nullable|exists:properties,id',
            'requirement_id' => 'nullable|exists:requirements,id',
            'stage' => ['required', Rule::in(array_keys(config('crm.lead_stages')))],
            'source' => ['nullable', Rule::in(array_keys(config('crm.sources')))],
            'priority' => ['nullable', Rule::in(array_keys(config('crm.lead_priorities_all', config('crm.lead_priorities'))))],
            'expected_value' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:5000',
            'lost_reason' => 'nullable|string|max:255',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
    }
}
