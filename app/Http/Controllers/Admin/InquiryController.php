<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Property inquiry tracking: which client contacted about which property, when, how and who received it */
class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // "Total inquiries per property" summary
        if ($request->get('view') === 'by_property') {
            $query = Property::query()->with('coverPhoto')
                ->withCount([
                    'inquiries',
                    'inquiries as interested_count' => fn ($q) => $q->where('interest_status', 'interested'),
                    'inquiries as not_interested_count' => fn ($q) => $q->where('interest_status', 'not_interested'),
                ])
                ->withMax('inquiries', 'inquiry_at')
                ->search($request->q)
                ->has('inquiries')
                ->orderByDesc('inquiries_count');

            return view('admin.inquiries.by_property', [
                'properties' => $query->paginate($this->perPage())->withQueryString(),
            ]);
        }

        $query = Inquiry::query()->visibleTo($user)->with(['client', 'property', 'receiver'])
            ->when($request->q, function ($q, $term) {
                $q->where(fn ($w) => $w->where('inquiries.code', 'like', "%$term%")
                    ->orWhereHas('client', fn ($c) => $c->search($term))
                    ->orWhereHas('property', fn ($p) => $p->search($term)));
            })
            ->when($request->property_id, fn ($q, $v) => $q->where('property_id', $v))
            ->when($request->client_id, fn ($q, $v) => $q->where('client_id', $v))
            ->when($request->source, fn ($q, $v) => $q->where('source', $v))
            ->when($request->interest_status, fn ($q, $v) => $q->where('interest_status', $v))
            ->when($request->received_by, fn ($q, $v) => $q->where('received_by', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('inquiry_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('inquiry_at', '<=', $v));

        $this->applySort($query, ['code', 'inquiry_at', 'source', 'interest_status'], 'inquiry_at');

        return view('admin.inquiries.index', [
            'inquiries' => $query->paginate($this->perPage())->withQueryString(),
            'staff' => $this->staffOptions(),
            'filterProperty' => $request->property_id ? Property::withTrashed()->find($request->property_id) : null,
            'filterClient' => $request->client_id ? Client::withTrashed()->find($request->client_id) : null,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.inquiries.form', [
            'inquiry' => new Inquiry([
                'client_id' => $request->client_id, 'property_id' => $request->property_id,
                'inquiry_at' => now(), 'received_by' => auth()->id(), 'source' => 'phone', 'interest_status' => 'interested',
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = $request->user();

        $inquiry = DB::transaction(function () use ($request, $data, $user) {
            if ($request->client_mode === 'new') {
                $request->validate([
                    'new_client_name' => 'required|string|max:255',
                    'new_client_mobile' => 'required|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
                    'new_client_whatsapp' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
                ]);
                $existing = Client::findDuplicates($request->new_client_mobile, $request->new_client_whatsapp)->first();
                $client = $existing ?: Client::create([
                    'name' => $request->new_client_name, 'mobile' => $request->new_client_mobile,
                    'whatsapp' => $request->new_client_whatsapp, 'type' => 'buyer', 'source' => $data['source'],
                    'registered_at' => today(), 'assigned_to' => $data['received_by'] ?? $user->id, 'created_by' => $user->id,
                ]);
                if ($existing) {
                    session()->flash('info', __('This mobile number already belongs to client :name (:code). The inquiry was linked to that client.', ['name' => $existing->name, 'code' => $existing->code]));
                }
                $data['client_id'] = $client->id;
            } else {
                $request->validate(['client_id' => 'required|exists:clients,id']);
            }

            $data['created_by'] = $user->id;
            $inquiry = Inquiry::create($data);

            // Optional: open a lead and schedule a follow-up straight from the call
            if ($request->boolean('create_lead') && $inquiry->interest_status !== 'not_interested') {
                $hasLead = Lead::where('client_id', $inquiry->client_id)->where('property_id', $inquiry->property_id)
                    ->whereNotIn('stage', ['sold', 'lost'])->exists();
                if (! $hasLead) {
                    Lead::create([
                        'client_id' => $inquiry->client_id, 'property_id' => $inquiry->property_id, 'stage' => 'new',
                        'source' => $inquiry->source, 'expected_value' => optional($inquiry->property)->price,
                        'notes' => $inquiry->notes, 'assigned_to' => $inquiry->received_by, 'created_by' => $user->id,
                    ]);
                }
            }
            if ($request->filled('follow_up_at')) {
                $request->validate(['follow_up_at' => 'date']);
                FollowUp::create([
                    'client_id' => $inquiry->client_id, 'property_id' => $inquiry->property_id,
                    'follow_up_at' => $request->follow_up_at, 'method' => 'call', 'status' => 'pending',
                    'note' => __('Follow up on inquiry :code', ['code' => $inquiry->code]),
                    'assigned_to' => $inquiry->received_by ?? $user->id, 'created_by' => $user->id,
                ]);
            }

            return $inquiry;
        });

        return redirect()->route('admin.inquiries.index')->with('success', __('Inquiry :code recorded.', ['code' => $inquiry->code]));
    }

    public function show(Inquiry $inquiry)
    {
        return redirect()->route('admin.inquiries.edit', $inquiry);
    }

    public function edit(Inquiry $inquiry)
    {
        $this->ensureVisible($inquiry, ['received_by', 'created_by']);
        $inquiry->load(['client', 'property']);

        return view('admin.inquiries.form', ['inquiry' => $inquiry, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $this->ensureVisible($inquiry, ['received_by', 'created_by']);
        $data = $this->validated($request);
        $request->validate(['client_id' => 'required|exists:clients,id']);
        $inquiry->update($data);

        return redirect()->route('admin.inquiries.index')->with('success', __('Inquiry updated successfully.'));
    }

    public function destroy(Inquiry $inquiry)
    {
        $this->ensureCanDelete();
        $inquiry->delete();

        return back()->with('success', __('Inquiry moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        return $this->clean($request->validate([
            'client_id' => 'nullable|exists:clients,id',
            'property_id' => 'required|exists:properties,id',
            'inquiry_at' => 'required|date',
            'received_by' => 'nullable|exists:users,id',
            'source' => ['required', Rule::in(array_keys(config('crm.sources')))],
            'interest_status' => ['required', Rule::in(array_keys(config('crm.interest_statuses')))],
            'notes' => 'nullable|string|max:5000',
        ]));
    }
}
