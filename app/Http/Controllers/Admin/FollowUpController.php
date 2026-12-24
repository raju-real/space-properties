<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\Requirement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->get('tab', 'today');

        $query = FollowUp::query()->visibleTo($user)->with(['client', 'property', 'requirement', 'lead', 'assignee', 'completer'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('note', 'like', "%$term%")
                ->orWhere('outcome', 'like', "%$term%")->orWhereHas('client', fn ($c) => $c->search($term))))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->method, fn ($q, $v) => $q->where('method', $v))
            ->when($request->client_id, fn ($q, $v) => $q->where('client_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('follow_up_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('follow_up_at', '<=', $v));

        match ($tab) {
            'overdue' => $query->overdue()->orderBy('follow_up_at'),
            'upcoming' => $query->upcoming()->orderBy('follow_up_at'),
            'completed' => $query->where('status', 'completed')->orderByDesc('completed_at'),
            'all' => $query->orderByDesc('follow_up_at'),
            default => $query->today()->orderBy('follow_up_at'),
        };

        $base = FollowUp::visibleTo($user);
        $counts = [
            'today' => (clone $base)->today()->count(),
            'overdue' => (clone $base)->overdue()->count(),
            'upcoming' => (clone $base)->upcoming()->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
        ];

        return view('admin.follow_ups.index', [
            'followUps' => $query->paginate($this->perPage())->withQueryString(),
            'tab' => $tab, 'counts' => $counts, 'staff' => $this->staffOptions(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.follow_ups.form', [
            'followUp' => new FollowUp([
                'client_id' => $request->client_id, 'property_id' => $request->property_id, 'lead_id' => $request->lead_id,
                'requirement_id' => $request->requirement_id, 'follow_up_at' => $this->dateParam($request),
                'method' => 'call', 'status' => 'pending', 'assigned_to' => auth()->id(),
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'pending';
        $followUp = FollowUp::create($data);
        $this->syncRequirement($followUp->requirement_id);

        return $this->back($request, __('Follow-up scheduled for :date.', ['date' => dt($followUp->follow_up_at, true)]));
    }

    public function edit(FollowUp $followUp)
    {
        $this->ensureVisible($followUp);
        $followUp->load(['client', 'property']);

        return view('admin.follow_ups.form', ['followUp' => $followUp, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, FollowUp $followUp)
    {
        $this->ensureVisible($followUp);
        $data = $this->validated($request);
        $data['status'] = $request->validate(['status' => ['required', Rule::in(array_keys(config('crm.followup_statuses')))]])['status'];
        $followUp->update($data);
        $this->syncRequirement($followUp->requirement_id);

        return redirect()->route('admin.follow-ups.index')->with('success', __('Follow-up updated successfully.'));
    }

    /** Mark as done, record the call outcome and (optionally) schedule the next follow-up */
    public function complete(Request $request, FollowUp $followUp)
    {
        $this->ensureVisible($followUp);
        $request->validate([
            'outcome' => 'required|string|max:5000',
            'next_follow_up_at' => 'nullable|date|after:now',
            'next_method' => ['nullable', Rule::in(array_keys(config('crm.followup_methods')))],
            'lead_stage' => ['nullable', Rule::in(array_keys(config('crm.lead_stages')))],
        ]);

        $followUp->update([
            'status' => 'completed', 'outcome' => $request->outcome,
            'completed_at' => now(), 'completed_by' => $request->user()->id,
        ]);

        if ($request->lead_stage && $followUp->lead) {
            $followUp->lead->update(['stage' => $request->lead_stage]);
        }

        $msg = __('Follow-up marked as completed.');
        if ($request->filled('next_follow_up_at')) {
            FollowUp::create([
                'client_id' => $followUp->client_id, 'lead_id' => $followUp->lead_id,
                'requirement_id' => $followUp->requirement_id, 'property_id' => $followUp->property_id,
                'follow_up_at' => $request->next_follow_up_at, 'method' => $request->next_method ?: $followUp->method,
                'note' => $request->next_note ?: $followUp->note, 'status' => 'pending',
                'assigned_to' => $followUp->assigned_to, 'created_by' => $request->user()->id,
            ]);
            $msg .= ' ' . __('Next follow-up scheduled for :date.', ['date' => dt($request->next_follow_up_at, true)]);
        }
        $this->syncRequirement($followUp->requirement_id);

        return back()->with('success', $msg);
    }

    public function destroy(FollowUp $followUp)
    {
        $this->ensureCanDelete();
        $followUp->delete();
        $this->syncRequirement($followUp->requirement_id);

        return back()->with('success', __('Follow-up moved to the recycle bin.'));
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'client_id' => 'required|exists:clients,id',
            'property_id' => 'nullable|exists:properties,id',
            'lead_id' => 'nullable|exists:leads,id',
            'requirement_id' => 'nullable|exists:requirements,id',
            'follow_up_at' => 'required|date',
            'method' => ['required', Rule::in(array_keys(config('crm.followup_methods')))],
            'note' => 'nullable|string|max:5000',
            'outcome' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
    }

    /** Keep the requirement's "next follow-up" column equal to its earliest pending follow-up */
    private function syncRequirement(?int $requirementId): void
    {
        if (! $requirementId) return;
        $req = Requirement::find($requirementId);
        if (! $req) return;
        $next = $req->followUps()->pending()->min('follow_up_at');
        $req->forceFill(['next_follow_up_at' => $next])->saveQuietly();
    }

    private function back(Request $request, string $msg)
    {
        if ($request->filled('return_to') && str_starts_with($request->return_to, url('/'))) {
            return redirect($request->return_to)->with('success', $msg);
        }

        return redirect()->route('admin.follow-ups.index', ['tab' => 'upcoming'])->with('success', $msg);
    }
}
