<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesDocuments;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\UnitBill;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Tenants of building units: identity, emergency contact, documents, agreements, bills and payments */
class TenantController extends Controller
{
    use HandlesDocuments;

    public function index(Request $request)
    {
        $query = Tenant::query()->with(['activeLeases.unit.building'])
            ->search($request->q)
            ->when($request->status === 'current', fn ($q) => $q->whereHas('activeLeases'))
            ->when($request->status === 'former', fn ($q) => $q->whereDoesntHave('activeLeases'));
        $this->applySort($query, ['code', 'name', 'created_at'], 'id');
        $tenants = $query->paginate($this->perPage())->withQueryString();
        $dues = UnitBill::whereIn('tenant_id', $tenants->pluck('id'))->whereColumn('paid', '<', 'amount')
            ->selectRaw('tenant_id, SUM(amount - paid) due')->groupBy('tenant_id')->pluck('due', 'tenant_id');

        return view('admin.buildings.tenants.index', compact('tenants', 'dues'));
    }

    public function create()
    {
        return view('admin.buildings.tenants.form', ['tenant' => new Tenant(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $data['created_by'] = $request->user()->id;
        $tenant = Tenant::create($data);
        $docs = $this->saveDocuments($request, $tenant);

        // opened from the agreement form: go back there with this tenant selected
        if ($request->input('return') === 'lease') {
            return redirect()->route('admin.leases.create', array_filter(['tenant_id' => $tenant->unique_id, 'unit_id' => uid_input('unit_id')]))
                ->with('success', __('Tenant :name added.', ['name' => $tenant->name]));
        }

        return redirect()->route('admin.tenants.show', $tenant)->with('success', __('Tenant :name added.', ['name' => $tenant->name])
            . ($docs ? ' ' . __(':count document(s) uploaded.', ['count' => $docs]) : ''));
    }

    public function show(Tenant $tenant)
    {
        $tenant->load(['leases.unit.building', 'documents.uploader', 'collections' => fn ($q) => $q->with('bill')->limit(50)]);
        $bills = UnitBill::with('unit.building')->where('tenant_id', $tenant->id)->orderByDesc('month')->limit(24)->get();

        return view('admin.buildings.tenants.show', [
            'tenant' => $tenant, 'bills' => $bills,
            'due' => (float) UnitBill::where('tenant_id', $tenant->id)->whereColumn('paid', '<', 'amount')->selectRaw('COALESCE(SUM(amount - paid), 0) d')->value('d'),
            'paidTotal' => (float) $tenant->collections()->sum('amount'),
        ]);
    }

    public function edit(Tenant $tenant)
    {
        $tenant->load('documents');

        return view('admin.buildings.tenants.form', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $tenant->update($this->validated($request, $tenant));
        $docs = $this->saveDocuments($request, $tenant);

        return redirect()->route('admin.tenants.show', $tenant)->with('success', __('Tenant updated.')
            . ($docs ? ' ' . __(':count document(s) uploaded.', ['count' => $docs]) : ''));
    }

    public function destroy(Tenant $tenant)
    {
        if ($tenant->activeLeases()->exists()) {
            return back()->with('error', __('This tenant has a running agreement. End it first.'));
        }
        $tenant->delete();

        return redirect()->route('admin.tenants.index')->with('success', __('Moved to the recycle bin.'));
    }

    private function validated(Request $request, ?Tenant $tenant): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'required|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'alt_mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'email' => 'nullable|email|max:255',
            'nid' => ['nullable', 'string', 'max:30', Rule::unique('tenants', 'nid')->whereNull('deleted_at')->ignore($tenant?->id)],
            'occupation' => 'nullable|string|max:255',
            'family_members' => 'nullable|integer|min:0|max:50',
            'present_address' => 'nullable|string|max:500',
            'permanent_address' => 'nullable|string|max:500',
            'emergency_name' => 'nullable|string|max:255',
            'emergency_mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'emergency_relation' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:5000',
        ] + $this->documentRules(), [
            'nid.unique' => __('A tenant with this NID number already exists.'),
            'mobile.regex' => __('Enter a valid mobile number.'), 'alt_mobile.regex' => __('Enter a valid mobile number.'), 'emergency_mobile.regex' => __('Enter a valid mobile number.'),
        ] + $this->documentMessages());
        $data = $this->clean(collect($data)->except('documents')->all());
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
