<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesDocuments;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Building;
use App\Models\BuildingUnit;
use App\Models\Lease;
use App\Models\Setting;
use App\Models\Tenant;
use App\Services\BuildingBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Rent agreements: tenant + unit + rent/charges, deposit, term, printable agreement, end of tenancy */
class LeaseController extends Controller
{
    use HandlesDocuments;

    public const TEMPLATE_KEY = 'lease_terms_template';

    public function index(Request $request)
    {
        $query = Lease::query()->with(['building', 'unit', 'tenant'])
            ->when($request->building_id, fn ($q, $v) => $q->where('building_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->expiring, fn ($q) => $q->where('status', 'active')->whereNotNull('end_date')->where('end_date', '<=', now()->addDays(30)))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('leases.code', 'like', "%$term%")
                ->orWhereHas('tenant', fn ($t) => $t->search($term))
                ->orWhereHas('unit', fn ($u) => $u->where('name', 'like', "%$term%"))
                ->orWhereHas('building', fn ($b) => $b->search($term))));
        $this->applySort($query, ['code', 'start_date', 'end_date', 'total_rent', 'status'], 'id');

        return view('admin.buildings.leases.index', [
            'leases' => $query->paginate($this->perPage())->withQueryString(),
            'buildings' => Building::orderBy('name')->pluck('name', 'unique_id'),
        ]);
    }

    public function create(Request $request)
    {
        $unit = $request->unit_id ? BuildingUnit::with('building')->find($request->unit_id) : null;
        $lease = new Lease([
            'unit_id' => $unit?->id, 'building_id' => $unit?->building_id, 'tenant_id' => $request->tenant_id,
            'start_date' => today(), 'end_date' => today()->addYear()->subDay(),
            'charges' => $unit->charges ?? [], 'total_rent' => $unit->total_rent ?? 0,
            'rent_due_day' => $unit->building->rent_due_day ?? 5, 'notice_months' => 2, 'status' => 'active',
            'terms' => Setting::get(self::TEMPLATE_KEY) ?: $this->defaultTerms(),
        ]);

        return view('admin.buildings.leases.form', $this->formData($lease));
    }

    public function store(Request $request, BuildingBilling $billing)
    {
        $data = $this->validated($request);
        $unit = BuildingUnit::with('activeLease')->findOrFail($data['unit_id']);
        if ($unit->activeLease) {
            throw ValidationException::withMessages(['unit_id' => __('This unit already has a running agreement (:code). End it first.', ['code' => $unit->activeLease->code])]);
        }

        $lease = DB::transaction(function () use ($data, $unit, $request) {
            $lease = Lease::create($data + ['building_id' => $unit->building_id, 'status' => 'active', 'created_by' => $request->user()->id]);
            $unit->update(['status' => 'occupied']);

            return $lease;
        });
        $this->saveDocuments($request, $lease);

        // bill for the current month straight away (if the agreement has started)
        $created = 0;
        if ($request->boolean('bill_now') && $lease->start_date->lte(today()->endOfMonth()) && ! $lease->bills()->where('month', now()->format('Y-m'))->exists()) {
            $billing->createBill($lease, now()->format('Y-m'), $request->user());
            $created = 1;
        }

        return redirect()->route('admin.leases.show', $lease)->with('success', __('Agreement :code created. The unit is now occupied.', ['code' => $lease->code])
            . ($created ? ' ' . __('This month\'s bill was created.') : ''));
    }

    public function show(Lease $lease, BuildingBilling $billing)
    {
        $lease->load(['building', 'unit', 'tenant', 'documents.uploader', 'bills', 'collections.collector']);

        return view('admin.buildings.leases.show', [
            'lease' => $lease,
            'unpaid' => $billing->unpaidBills($lease),
            'receipts' => $lease->collections->groupBy('receipt_no'),
        ]);
    }

    public function edit(Lease $lease)
    {
        $lease->load(['unit.building', 'tenant', 'documents']);

        return view('admin.buildings.leases.form', $this->formData($lease));
    }

    public function update(Request $request, Lease $lease)
    {
        $data = $this->validated($request, $lease);
        unset($data['unit_id']); // moving a tenant = end this agreement and make a new one
        $lease->update($data);
        $this->saveDocuments($request, $lease);

        return redirect()->route('admin.leases.show', $lease)
            ->with('success', __('Agreement updated. New rent and charges apply to bills created from now on; existing bills can be edited in Monthly Collection.'));
    }

    /** Tenant leaves: agreement ended, unit vacant. Unpaid bills stay as dues. */
    public function end(Request $request, Lease $lease)
    {
        $data = $request->validate(['ended_on' => 'required|date|after_or_equal:' . $lease->start_date->toDateString(), 'end_note' => 'nullable|string|max:255']);
        DB::transaction(function () use ($lease, $data) {
            $lease->update(['status' => 'ended', 'ended_on' => $data['ended_on'], 'end_note' => $data['end_note'] ?? null]);
            if ($lease->unit && ! $lease->unit->leases()->where('status', 'active')->where('id', '!=', $lease->id)->exists()) {
                $lease->unit->update(['status' => 'vacant']);
            }
        });
        ActivityLog::record('lease_ended', $lease, 'Agreement ended on ' . $data['ended_on']);

        return back()->with('success', __('Agreement ended. The unit is vacant now.'));
    }

    public function print(Lease $lease)
    {
        $lease->load(['building', 'unit', 'tenant']);

        return view('admin.buildings.leases.print', compact('lease'));
    }

    public function destroy(Lease $lease)
    {
        if ($lease->collections()->exists()) {
            return back()->with('error', __('Rent has been collected under this agreement, so it cannot be deleted. End it instead.'));
        }
        DB::transaction(function () use ($lease) {
            $lease->bills()->delete();
            if ($lease->status === 'active' && $lease->unit) $lease->unit->update(['status' => 'vacant']);
            $lease->delete();
        });

        return redirect()->route('admin.leases.index')->with('success', __('Moved to the recycle bin.'));
    }

    /** Default agreement text used for new agreements (Admin / Manager) */
    public function template()
    {
        abort_unless(auth()->user()->seesAllRecords(), 403);

        return view('admin.buildings.leases.template', ['terms' => Setting::get(self::TEMPLATE_KEY) ?: $this->defaultTerms()]);
    }

    public function saveTemplate(Request $request)
    {
        abort_unless($request->user()->seesAllRecords(), 403);
        $terms = $request->validate(['terms' => 'required|string|max:50000'])['terms'];
        Setting::put(self::TEMPLATE_KEY, rich_text($terms));
        ActivityLog::record('settings_updated', null, 'Agreement template updated');

        return back()->with('success', __('Agreement template saved. It is used for new agreements.'));
    }

    // ---------------------------------------------------------------------

    private function formData(Lease $lease): array
    {
        // units grouped by building; vacant ones (and this agreement's own unit) can be chosen
        $units = BuildingUnit::with('building')->whereHas('building', fn ($b) => $b->where('is_active', true))
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('status', '!=', 'occupied')->orWhere('id', $lease->unit_id))
            ->orderBy('building_id')->orderBy('sort')->orderBy('name')->get();

        return [
            'lease' => $lease,
            'unitGroups' => $units->groupBy(fn ($u) => $u->building->name ?? ''),
            'tenants' => Tenant::where('is_active', true)->orWhere('id', $lease->tenant_id)->orderBy('name')->get(['id', 'unique_id', 'code', 'name', 'mobile']),
        ];
    }

    private function validated(Request $request, ?Lease $lease = null): array
    {
        $data = $request->validate([
            'unit_id' => ($lease ? 'nullable' : 'required') . '|exists:building_units,id',
            'tenant_id' => 'required|exists:tenants,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'charges' => 'nullable|array',
            'charges.*' => 'nullable|numeric|min:0|max:99999999',
            'total_rent' => 'required|numeric|min:0|max:999999999',
            'security_deposit' => 'nullable|numeric|min:0|max:999999999',
            'advance_amount' => 'nullable|numeric|min:0|max:999999999',
            'rent_due_day' => 'required|integer|min:1|max:28',
            'notice_months' => 'nullable|integer|min:0|max:24',
            'terms' => 'nullable|string|max:50000',
            'notes' => 'nullable|string|max:5000',
        ] + $this->documentRules(), ['end_date.after' => __('The expiry date must be after the start date.')] + $this->documentMessages(),
            ['total_rent' => __('Total monthly rent')]);
        $data = $this->clean(collect($data)->except('documents')->all());
        $data['charges'] = Lease::cleanCharges($request->input('charges'));
        $data['security_deposit'] = $data['security_deposit'] ?? 0;
        $data['advance_amount'] = $data['advance_amount'] ?? 0;
        $data['notice_months'] = $data['notice_months'] ?? 0;
        if (! empty($data['terms'])) $data['terms'] = rich_text($data['terms']);

        return $data;
    }

    private function defaultTerms(): string
    {
        return '<p>' . __('This agreement is made on [start_date] between [owner_name] (the Landlord) and [tenant_name], NID [tenant_nid] (the Tenant), for unit [unit] on floor [floor] of [building], [address].') . '</p>'
            . '<ol>'
            . '<li>' . __('The tenancy starts on [start_date] and runs until [end_date].') . '</li>'
            . '<li>' . __('The monthly rent including the charges listed above is [total_rent], payable by the [due_day] day of each month.') . '</li>'
            . '<li>' . __('The Tenant has paid a security deposit of [deposit]. It will be returned at the end of the tenancy after deducting any unpaid rent, bills or damage.') . '</li>'
            . '<li>' . __('Gas, electricity and water bills are paid as shown in the monthly bill.') . '</li>'
            . '<li>' . __('Either party must give [notice_months] month(s) written notice before leaving or ending the tenancy.') . '</li>'
            . '<li>' . __('The Tenant will not sublet the unit, change its structure or use it for any unlawful purpose.') . '</li>'
            . '<li>' . __('The Tenant will keep the unit clean and return it in the same condition, except normal wear and tear.') . '</li>'
            . '</ol>';
    }
}
