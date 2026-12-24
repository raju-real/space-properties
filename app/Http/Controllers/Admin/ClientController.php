<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::query()->visibleTo($request->user())->with('assignee')
            ->withCount(['inquiries', 'requirements', 'bookings'])
            ->search($request->q)
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->source, fn ($q, $v) => $q->where('source', $v))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('registered_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('registered_at', '<=', $v));

        $this->applySort($query, ['code', 'name', 'type', 'budget_max', 'registered_at', 'created_at']);

        return view('admin.clients.index', [
            'clients' => $query->paginate($this->perPage())->withQueryString(),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.clients.form', [
            'client' => new Client([
                'type' => $request->get('type', 'buyer'), 'source' => 'phone', 'registered_at' => today(),
                'assigned_to' => auth()->id(), 'mobile' => $request->mobile, 'name' => $request->name,
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if (! $request->boolean('confirm_duplicate')) {
            $dupes = Client::findDuplicates($data['mobile'], $data['whatsapp'] ?? null);
            if ($dupes->isNotEmpty()) {
                return back()->withInput(uid_original_input())->with('duplicates', $dupes);
            }
        }

        $data['created_by'] = $request->user()->id;
        $client = Client::create($data);

        // Return to the form that asked for a new client (only same-site URLs are accepted)
        if ($request->filled('redirect_to') && str_starts_with($request->redirect_to, url('/'))) {
            return redirect($request->redirect_to . (str_contains($request->redirect_to, '?') ? '&' : '?') . 'client_id=' . $client->id)
                ->with('success', __('Client :code saved.', ['code' => $client->code]));
        }

        return redirect()->route('admin.clients.show', $client)->with('success', __('Client :code saved.', ['code' => $client->code]));
    }

    public function show(Client $client)
    {
        $this->ensureVisible($client);
        $client->load([
            'assignee', 'creator',
            'requirements.assignee',
            'inquiries' => fn ($q) => $q->with(['property', 'receiver']),
            'leads' => fn ($q) => $q->with(['property', 'assignee']),
            'followUps' => fn ($q) => $q->with(['assignee', 'completer', 'property']),
            'siteVisits' => fn ($q) => $q->with(['property', 'assignee']),
            'bookings' => fn ($q) => $q->with('property')->withSum('payments', 'amount'),
            'payments.booking',
            'rentals.property',
        ]);

        return view('admin.clients.show', compact('client'));
    }

    public function edit(Client $client)
    {
        $this->ensureVisible($client);

        return view('admin.clients.form', ['client' => $client, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Client $client)
    {
        $this->ensureVisible($client);
        $client->update($this->validated($request));

        return redirect()->route('admin.clients.show', $client)->with('success', __('Client updated successfully.'));
    }

    public function destroy(Client $client)
    {
        $this->ensureCanDelete();
        $client->delete();

        return redirect()->route('admin.clients.index')->with('success', __('Client moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'whatsapp' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'email' => 'nullable|email|max:255',
            'type' => ['required', Rule::in(array_keys(config('crm.client_types')))],
            'budget_min' => 'nullable|numeric|min:0',
            'budget_max' => 'nullable|numeric|min:0',
            'preferred_location' => 'nullable|string|max:255',
            'preferred_property_type' => ['nullable', Rule::in(array_keys(config('crm.property_types_all', config('crm.property_types'))))],
            'address' => 'nullable|string|max:1000',
            'source' => ['nullable', Rule::in(array_keys(config('crm.sources')))],
            'registered_at' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
    }
}
