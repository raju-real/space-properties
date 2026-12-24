<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Requirement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Manual client requirements, e.g. received on WhatsApp / phone / Facebook.
 * Staff record the requirement and the next follow-up date; the CRM creates the
 * follow-up reminder and suggests matching properties.
 */
class RequirementController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Requirement::query()->visibleTo($user)->with(['client', 'assignee'])
            ->when($request->q, function ($q, $term) {
                $q->where(fn ($w) => $w->where('requirements.code', 'like', "%$term%")
                    ->orWhere('preferred_location', 'like', "%$term%")
                    ->orWhere('details', 'like', "%$term%")
                    ->orWhereHas('client', fn ($c) => $c->search($term)));
            })
            ->when($request->status, fn ($q, $v) => $v === 'open_all' ? $q->open() : $q->where('status', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->property_type, fn ($q, $v) => $q->where('property_type', $v))
            ->when($request->priority, fn ($q, $v) => $q->where('priority', $v))
            ->when($request->source, fn ($q, $v) => $q->where('source', $v))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->follow_up === 'today', fn ($q) => $q->whereDate('next_follow_up_at', today()))
            ->when($request->follow_up === 'overdue', fn ($q) => $q->where('next_follow_up_at', '<', today())->open())
            ->when($request->follow_up === 'upcoming', fn ($q) => $q->whereDate('next_follow_up_at', '>', today()));

        $this->applySort($query, ['code', 'budget_max', 'priority', 'status', 'next_follow_up_at', 'created_at']);

        $counts = Requirement::visibleTo($user)->selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status');

        return view('admin.requirements.index', [
            'requirements' => $query->paginate($this->perPage())->withQueryString(),
            'counts' => $counts,
            'staff' => $this->staffOptions(),
        ]);
    }

    public function create(Request $request)
    {
        $client = $request->client_id ? Client::find($request->client_id) : null;

        return view('admin.requirements.form', [
            'requirement' => new Requirement([
                'client_id' => $client?->id, 'purpose' => 'buy', 'source' => 'whatsapp', 'priority' => 'normal',
                'status' => 'open', 'assigned_to' => auth()->id(), 'size_unit' => 'katha',
                'next_follow_up_at' => now()->addDay()->setTime(11, 0),
                'property_type' => $client?->preferred_property_type, 'preferred_location' => $client?->preferred_location,
                'budget_min' => $client?->budget_min, 'budget_max' => $client?->budget_max,
            ]),
            'client' => $client,
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();

        $requirement = DB::transaction(function () use ($request, $data, $user) {
            // Existing client, or create one from the quick client fields
            if ($request->client_mode === 'new') {
                $request->validate([
                    'new_client_name' => 'required|string|max:255',
                    'new_client_mobile' => 'required|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
                    'new_client_whatsapp' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
                ]);
                $existing = Client::findDuplicates($request->new_client_mobile, $request->new_client_whatsapp)->first();
                $client = $existing ?: Client::create([
                    'name' => $request->new_client_name,
                    'mobile' => $request->new_client_mobile,
                    'whatsapp' => $request->new_client_whatsapp ?: ($data['source'] === 'whatsapp' ? $request->new_client_mobile : null),
                    'type' => $data['purpose'] === 'rent' ? 'tenant' : 'buyer',
                    'source' => $data['source'],
                    'budget_min' => $data['budget_min'] ?? null,
                    'budget_max' => $data['budget_max'] ?? null,
                    'preferred_location' => $data['preferred_location'] ?? null,
                    'preferred_property_type' => $data['property_type'] ?? null,
                    'registered_at' => today(),
                    'assigned_to' => $data['assigned_to'] ?? $user->id,
                    'created_by' => $user->id,
                ]);
                if ($existing) {
                    session()->flash('info', __('This mobile number already belongs to client :name (:code). The requirement was linked to that client.', ['name' => $existing->name, 'code' => $existing->code]));
                }
                $data['client_id'] = $client->id;
            } else {
                $request->validate(['client_id' => 'required|exists:clients,id']);
            }

            $data['created_by'] = $user->id;
            $requirement = Requirement::create($data);

            $this->syncFollowUp($requirement, $request->input('follow_up_method', 'call'));

            if ($request->boolean('create_lead')) {
                Lead::create([
                    'client_id' => $requirement->client_id, 'requirement_id' => $requirement->id, 'stage' => 'new',
                    'source' => $requirement->source, 'expected_value' => $requirement->budget_max,
                    'notes' => $requirement->details, 'assigned_to' => $requirement->assigned_to, 'created_by' => $user->id,
                ]);
            }

            return $requirement;
        });

        return redirect()->route('admin.requirements.show', $requirement)
            ->with('success', __('Requirement :code saved.', ['code' => $requirement->code]));
    }

    public function show(Requirement $requirement)
    {
        $this->ensureVisible($requirement);
        $requirement->load(['client', 'assignee', 'creator', 'followUps.assignee', 'followUps.completer', 'leads.property']);
        $matches = $requirement->matchingProperties(12);
        $suggestedIds = Inquiry::where('client_id', $requirement->client_id)->pluck('property_id')->all();

        return view('admin.requirements.show', compact('requirement', 'matches', 'suggestedIds'));
    }

    public function edit(Requirement $requirement)
    {
        $this->ensureVisible($requirement);
        $requirement->load('client');

        return view('admin.requirements.form', ['requirement' => $requirement, 'client' => $requirement->client, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Requirement $requirement)
    {
        $this->ensureVisible($requirement);
        $data = $this->validated($request);
        $request->validate(['client_id' => 'required|exists:clients,id']);
        $requirement->update($data);
        $this->syncFollowUp($requirement, $request->input('follow_up_method', 'call'));

        return redirect()->route('admin.requirements.show', $requirement)->with('success', __('Requirement updated successfully.'));
    }

    public function destroy(Requirement $requirement)
    {
        $this->ensureCanDelete();
        $requirement->delete();

        return redirect()->route('admin.requirements.index')->with('success', __('Requirement moved to the recycle bin.'));
    }

    public function updateStatus(Request $request, Requirement $requirement)
    {
        $this->ensureVisible($requirement);
        $request->validate(['status' => ['required', Rule::in(array_keys(config('crm.requirement_statuses')))]]);
        $requirement->update(['status' => $request->status]);

        // Closing a requirement cancels its pending follow-ups
        if (in_array($request->status, ['closed', 'cancelled'], true)) {
            $requirement->followUps()->pending()->update(['status' => 'cancelled']);
        }

        return back()->with('success', __('Status changed to :status.', ['status' => $requirement->statusLabel()]));
    }

    /** Record that a matching property was suggested to the client (creates a linked inquiry) */
    public function suggest(Request $request, Requirement $requirement)
    {
        $this->ensureVisible($requirement);
        $request->validate(['property_id' => 'required|exists:properties,id']);
        $property = Property::findOrFail($request->property_id);

        Inquiry::create([
            'client_id' => $requirement->client_id,
            'property_id' => $property->id,
            'inquiry_at' => now(),
            'received_by' => $request->user()->id,
            'source' => $requirement->source,
            'interest_status' => 'undecided',
            'notes' => __('Suggested to client for requirement :code', ['code' => $requirement->code]),
            'created_by' => $request->user()->id,
        ]);
        if ($requirement->status === 'open') {
            $requirement->update(['status' => 'matched']);
        }

        return back()->with('success', __('Property :code suggested to the client and recorded as an inquiry.', ['code' => $property->code]));
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'purpose' => ['required', Rule::in(array_keys(config('crm.requirement_purposes')))],
            'property_type' => ['nullable', Rule::in(array_keys(config('crm.property_types_all', config('crm.property_types'))))],
            'preferred_location' => 'nullable|string|max:255',
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'size_min' => 'nullable|numeric|min:0',
            'size_max' => 'nullable|numeric|min:0',
            'size_unit' => ['nullable', Rule::in(array_keys(config('crm.size_units')))],
            'bedrooms' => 'nullable|integer|min:0|max:20',
            'details' => 'required|string|max:5000',
            'source' => ['required', Rule::in(array_keys(config('crm.sources')))],
            'priority' => ['required', Rule::in(array_keys(config('crm.priorities')))],
            'status' => ['required', Rule::in(array_keys(config('crm.requirement_statuses')))],
            'next_follow_up_at' => 'nullable|date',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
    }

    /** Keep exactly one pending follow-up in step with the requirement's "next follow-up" date */
    private function syncFollowUp(Requirement $requirement, string $method): void
    {
        $pending = $requirement->followUps()->pending()->orderBy('follow_up_at')->first();

        if (! $requirement->next_follow_up_at || in_array($requirement->status, ['closed', 'cancelled'], true)) {
            return;
        }
        $method = array_key_exists($method, config('crm.followup_methods')) ? $method : 'call';

        if ($pending) {
            $pending->update(['follow_up_at' => $requirement->next_follow_up_at, 'method' => $method, 'assigned_to' => $requirement->assigned_to]);
        } else {
            FollowUp::create([
                'client_id' => $requirement->client_id,
                'requirement_id' => $requirement->id,
                'follow_up_at' => $requirement->next_follow_up_at,
                'method' => $method,
                'note' => __('Follow up on requirement :code', ['code' => $requirement->code]) . ': ' . \Illuminate\Support\Str::limit((string) $requirement->details, 200),
                'status' => 'pending',
                'assigned_to' => $requirement->assigned_to ?? auth()->id(),
                'created_by' => auth()->id(),
            ]);
        }
    }
}
