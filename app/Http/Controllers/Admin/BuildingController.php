<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesDocuments;
use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Lease;
use App\Models\Property;
use App\Models\UnitBill;
use App\Services\BuildingBilling;
use Illuminate\Http\Request;

/** Building Management: buildings and their units */
class BuildingController extends Controller
{
    use HandlesDocuments;

    public function index(Request $request)
    {
        $month = now()->format('Y-m');
        $query = Building::query()->with('property')
            ->withCount([
                'units' => fn ($q) => $q->where('is_active', true),
                'units as occupied_count' => fn ($q) => $q->where('is_active', true)->where('status', 'occupied'),
                'units as vacant_count' => fn ($q) => $q->where('is_active', true)->where('status', 'vacant'),
            ])
            ->withSum(['leases as monthly_rent' => fn ($q) => $q->where('status', 'active')], 'total_rent')
            ->withSum(['bills as month_billed' => fn ($q) => $q->where('month', $month)], 'amount')
            ->withSum(['bills as month_paid' => fn ($q) => $q->where('month', $month)], 'paid')
            ->search($request->q)
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === '1'));
        $this->applySort($query, ['code', 'name', 'location'], 'name', 'asc');

        return view('admin.buildings.index', [
            'buildings' => $query->paginate($this->perPage())->withQueryString(),
            'month' => $month,
        ]);
    }

    public function create(Request $request)
    {
        $building = new Building(['rent_due_day' => 5, 'is_active' => true]);
        // "Manage as building" from a rental property: copy what the property already knows
        if ($request->property_id && ($p = Property::find($request->property_id))) {
            $building->fill(['property_id' => $p->id, 'name' => $p->title, 'location' => $p->location, 'address' => $p->address,
                'owner_name' => $p->owner_name, 'owner_mobile' => $p->owner_mobile]);
        }

        return view('admin.buildings.form', compact('building'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $building = Building::create($data);
        $this->saveDocuments($request, $building);

        return redirect()->route('admin.buildings.show', $building)
            ->with('success', __('Building :name added. Now add its units.', ['name' => $building->name]));
    }

    public function show(Request $request, Building $building, BuildingBilling $billing)
    {
        $month = now()->format('Y-m');
        $building->load(['property', 'documents.uploader']);
        $units = $building->units()->with('activeLease.tenant')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->get();
        // unpaid total per unit (all months)
        $dues = UnitBill::where('building_id', $building->id)->whereColumn('paid', '<', 'amount')
            ->selectRaw('unit_id, SUM(amount - paid) due')->groupBy('unit_id')->pluck('due', 'unit_id');
        $all = $building->units()->get(['id', 'status', 'is_active', 'total_rent']);

        return view('admin.buildings.show', [
            'building' => $building, 'units' => $units, 'dues' => $dues, 'month' => $month,
            'summary' => $billing->summary($month, $building->id),
            'stats' => [
                'units' => $all->where('is_active', true)->count(),
                'occupied' => $all->where('is_active', true)->where('status', 'occupied')->count(),
                'vacant' => $all->where('is_active', true)->where('status', 'vacant')->count(),
                'rent' => (float) Lease::where('building_id', $building->id)->where('status', 'active')->sum('total_rent'),
            ],
        ]);
    }

    public function edit(Building $building)
    {
        $building->load('documents');

        return view('admin.buildings.form', compact('building'));
    }

    public function update(Request $request, Building $building)
    {
        $building->update($this->validated($request));
        $this->saveDocuments($request, $building);

        return redirect()->route('admin.buildings.show', $building)->with('success', __('Building updated.'));
    }

    public function destroy(Building $building)
    {
        if ($building->leases()->where('status', 'active')->exists()) {
            return back()->with('error', __('This building has running agreements. End them first.'));
        }
        $building->delete();

        return redirect()->route('admin.buildings.index')->with('success', __('Moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'property_id' => 'nullable|exists:properties,id',
            'location' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'owner_name' => 'nullable|string|max:255',
            'owner_mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'caretaker_name' => 'nullable|string|max:255',
            'caretaker_mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'floors' => 'nullable|integer|min:0|max:200',
            'rent_due_day' => 'required|integer|min:1|max:28',
            'notes' => 'nullable|string|max:5000',
        ] + $this->documentRules(), $this->documentMessages());
        $data = $this->clean(collect($data)->except('documents')->all());
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
