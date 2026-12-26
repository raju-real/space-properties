<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesDocuments;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use App\Models\LandLease;
use App\Models\Property;
use App\Models\Setting;
use App\Models\User;
use App\Services\LandBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Land leases: a land property (or part of it) let to a client, billed monthly / quarterly / half-yearly / yearly / every N months / once */
class LandLeaseController extends Controller
{
    use HandlesDocuments;

    public const TEMPLATE_KEY = 'land_terms_template';

    public function index(Request $request)
    {
        $query = LandLease::query()->with(['property:id,unique_id,code,title,location,size,size_unit', 'client:id,unique_id,code,name,mobile'])
            ->withDues()
            ->when($request->property_id, fn ($q, $v) => $q->where('property_id', $v))
            ->when($request->client_id, fn ($q, $v) => $q->where('client_id', $v))
            ->when($request->cycle, fn ($q, $v) => $q->where('billing_cycle', $v))
            ->when($request->land_use, fn ($q, $v) => $q->where('land_use', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->expiring, fn ($q) => $q->where('status', 'active')->whereNotNull('end_date')->where('end_date', '<=', now()->addDays(60)))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('land_leases.code', 'like', "%$term%")->orWhere('portion', 'like', "%$term%")
                ->orWhereHas('client', fn ($c) => $c->search($term))
                ->orWhereHas('property', fn ($p) => $p->search($term))));
        $this->applySort($query, ['code', 'start_date', 'end_date', 'rent_amount', 'status'], 'id');

        return view('admin.lands.index', [
            'leases' => $query->paginate($this->perPage())->withQueryString(),
            'counts' => LandLease::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
            'properties' => $this->landProperties()->pluck('label', 'unique_id'),
        ]);
    }

    public function create(Request $request)
    {
        $property = $request->property_id ? Property::find($request->property_id) : null;
        $lease = new LandLease([
            'property_id' => $property?->id, 'client_id' => $request->client_id,
            'land_area' => $property ? $property->sizeLabel() : null, 'portion' => null,
            'start_date' => today()->startOfMonth(), 'end_date' => today()->startOfMonth()->addYears(3)->subDay(),
            'billing_cycle' => 'yearly', 'cycle_months' => 2, 'rent_amount' => $property && $property->purpose === 'rent' ? $property->price : 0,
            'increment_percent' => 0, 'increment_years' => 1, 'due_days' => 15, 'notice_months' => 3, 'status' => 'active',
            'assigned_to' => $property->assigned_to ?? $request->user()->id,
            'terms' => Setting::get(self::TEMPLATE_KEY) ?: $this->defaultTerms(),
        ]);

        return view('admin.lands.form', $this->formData($lease));
    }

    public function store(Request $request, LandBilling $billing)
    {
        $data = $this->validated($request);
        $lease = DB::transaction(function () use ($data, $request) {
            $lease = LandLease::create($data + ['status' => 'active', 'created_by' => $request->user()->id]);
            $lease->property?->syncOccupancy();

            return $lease;
        });
        $this->saveDocuments($request, $lease);

        // bills for every period that has already started (a lease entered late gets its back periods too)
        $created = $request->boolean('bill_now') ? $billing->generateFor($lease, $request->user()) : 0;

        return redirect()->route('admin.land-leases.show', $lease)->with('success', __('Land lease :code created. The property is now marked as rented.', ['code' => $lease->code])
            . ($created ? ' ' . trans_choice(':count bill was created.|:count bills were created.', $created, ['count' => $created]) : ''));
    }

    public function show(LandLease $landLease, LandBilling $billing)
    {
        $landLease->load(['property', 'client', 'assignee', 'documents.uploader', 'bills', 'collections.collector', 'collections.bill']);

        return view('admin.lands.show', [
            'lease' => $landLease,
            'unpaid' => $billing->unpaidBills($landLease),
            'receipts' => $landLease->collections->groupBy('receipt_no'),
            'missing' => count($billing->missing(null)[$landLease->id] ?? []),
        ]);
    }

    public function edit(LandLease $landLease)
    {
        $landLease->load(['property', 'client', 'documents']);

        return view('admin.lands.form', $this->formData($landLease));
    }

    public function update(Request $request, LandLease $landLease)
    {
        $data = $this->validated($request, $landLease);
        unset($data['property_id']); // another property = end this lease and make a new one
        $landLease->update($data);
        $this->saveDocuments($request, $landLease);

        return redirect()->route('admin.land-leases.show', $landLease)
            ->with('success', __('Land lease updated. The new rent applies to bills created from now on; existing bills can be edited on this page.'));
    }

    /** The lessee leaves: lease ended; the property is free again (unless another lease / rental runs). Unpaid bills stay as dues. */
    public function end(Request $request, LandLease $landLease)
    {
        $data = $request->validate(['ended_on' => 'required|date|after_or_equal:' . $landLease->start_date->toDateString(), 'end_note' => 'nullable|string|max:255']);
        DB::transaction(function () use ($landLease, $data) {
            $landLease->update(['status' => 'ended', 'ended_on' => $data['ended_on'], 'end_note' => $data['end_note'] ?? null]);
            $landLease->property?->syncOccupancy();
        });
        ActivityLog::record('land_lease_ended', $landLease, 'Land lease ended on ' . $data['ended_on']);

        return back()->with('success', __('Land lease ended. Unpaid bills stay in the Land Due Report until they are collected.'));
    }

    public function print(LandLease $landLease)
    {
        $landLease->load(['property', 'client']);

        return view('admin.lands.print', ['lease' => $landLease]);
    }

    public function destroy(LandLease $landLease)
    {
        if ($landLease->collections()->exists()) {
            return back()->with('error', __('Rent has been collected under this lease, so it cannot be deleted. End it instead.'));
        }
        DB::transaction(function () use ($landLease) {
            $landLease->bills()->delete();
            $landLease->delete();
            $landLease->property?->syncOccupancy();
        });

        return redirect()->route('admin.land-leases.index')->with('success', __('Moved to the recycle bin.'));
    }

    /** Default lease text used for new land leases (Admin / Manager) */
    public function template()
    {
        abort_unless(auth()->user()->seesAllRecords(), 403);

        return view('admin.lands.template', ['terms' => Setting::get(self::TEMPLATE_KEY) ?: $this->defaultTerms()]);
    }

    public function saveTemplate(Request $request)
    {
        abort_unless($request->user()->seesAllRecords(), 403);
        $terms = $request->validate(['terms' => 'required|string|max:50000'])['terms'];
        Setting::put(self::TEMPLATE_KEY, rich_text($terms));
        ActivityLog::record('settings_updated', null, 'Land lease template updated');

        return back()->with('success', __('Lease template saved. It is used for new land leases.'));
    }

    // ---------------------------------------------------------------------

    /** Properties a land lease can be made on: land first, then the rest; inactive ones are still listed for old leases */
    private function landProperties()
    {
        return Property::query()->orderByRaw("type = 'land' desc")->orderBy('code')
            ->get(['id', 'unique_id', 'code', 'title', 'type', 'purpose', 'price', 'location', 'size', 'size_unit', 'status', 'is_active'])
            ->map(function ($p) {
                $p->label = $p->code . ' · ' . $p->title . ($p->location ? ' (' . $p->location . ')' : '');

                return $p;
            });
    }

    private function formData(LandLease $lease): array
    {
        $properties = $this->landProperties();

        return [
            'lease' => $lease,
            'propertyGroups' => $properties->groupBy(fn ($p) => $p->type === 'land' ? __('Land') : __('Other properties')),
            'staff' => $this->staffOptions(),
            'client' => $lease->client_id ? Client::withTrashed()->find($lease->client_id) : null,
        ];
    }

    private function validated(Request $request, ?LandLease $lease = null): array
    {
        $data = $request->validate([
            'property_id' => ($lease ? 'nullable' : 'required') . '|exists:properties,id',
            'client_id' => 'required|exists:clients,id',
            'portion' => 'nullable|string|max:150',
            'land_area' => 'nullable|string|max:60',
            'land_use' => ['nullable', Rule::in(array_keys(config('crm.land_uses_all', config('crm.land_uses', []))))],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date|required_if:billing_cycle,one_time',
            'billing_cycle' => ['required', Rule::in(array_keys(config('crm.land_billing_cycles')))],
            'cycle_months' => 'nullable|required_if:billing_cycle,custom|integer|min:1|max:120',
            'rent_amount' => 'required|numeric|min:0|max:9999999999',
            'increment_percent' => 'nullable|numeric|min:0|max:100',
            'increment_years' => 'nullable|integer|min:0|max:20',
            'security_deposit' => 'nullable|numeric|min:0|max:9999999999',
            'advance_amount' => 'nullable|numeric|min:0|max:9999999999',
            'due_days' => 'required|integer|min:0|max:365',
            'notice_months' => 'nullable|integer|min:0|max:24',
            'assigned_to' => 'nullable|exists:users,id',
            'terms' => 'nullable|string|max:50000',
            'notes' => 'nullable|string|max:5000',
        ] + $this->documentRules(), [
            'end_date.after' => __('The expiry date must be after the start date.'),
            'end_date.required_if' => __('A one-time lease needs an expiry date: the bill covers the whole term.'),
            'cycle_months.required_if' => __('Type how many months each bill covers.'),
        ] + $this->documentMessages(), ['rent_amount' => __('Rent per period'), 'cycle_months' => __('Months per bill'), 'due_days' => __('Pay within (days)')]);
        $data = $this->clean(collect($data)->except('documents')->all());
        if ($data['billing_cycle'] !== 'custom') $data['cycle_months'] = null;
        foreach (['security_deposit', 'advance_amount', 'increment_percent', 'increment_years', 'notice_months'] as $k) $data[$k] = $data[$k] ?? 0;
        if (! empty($data['terms'])) $data['terms'] = rich_text($data['terms']);

        return $data;
    }

    private function defaultTerms(): string
    {
        return '<p>' . __('This land lease agreement is made on [start_date] between [owner_name] (the Lessor) and [lessee_name], mobile [lessee_mobile] (the Lessee), for [portion] ([land_area]) of [property] ([property_id]), [address].') . '</p>'
            . '<ol>'
            . '<li>' . __('The lease starts on [start_date] and runs until [end_date]. The land will be used for: [land_use].') . '</li>'
            . '<li>' . __('The rent is [rent] [per] ([cycle]), payable within [due_days] days from the start of each period.') . '</li>'
            . '<li>' . __('Rent increase: [increment].') . '</li>'
            . '<li>' . __('The Lessee has paid a security deposit of [deposit]. It will be returned at the end of the lease after deducting any unpaid rent or damage.') . '</li>'
            . '<li>' . __('The Lessee will not build any permanent structure, sub-lease the land or use it for any unlawful purpose without written permission from the Lessor.') . '</li>'
            . '<li>' . __('Either party must give [notice_months] month(s) written notice before ending the lease.') . '</li>'
            . '<li>' . __('At the end of the lease the Lessee will hand the land back clean and in the same condition.') . '</li>'
            . '</ol>';
    }
}
