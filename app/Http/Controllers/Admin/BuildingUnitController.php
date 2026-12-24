<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\BuildingUnit;
use App\Models\UnitBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Units of a building: rent + monthly charges. "Occupied" is set by agreements, not by hand. */
class BuildingUnitController extends Controller
{
    public function index(Request $request)
    {
        $query = BuildingUnit::query()->with(['building', 'activeLease.tenant'])
            ->whereHas('building')
            ->when($request->building_id, fn ($q, $v) => $q->where('building_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->unit_type, fn ($q, $v) => $q->where('unit_type', $v))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('floor', 'like', "%$term%")
                ->orWhereHas('building', fn ($b) => $b->search($term))
                ->orWhereHas('activeLease.tenant', fn ($t) => $t->search($term))));
        $this->applySort($query, ['name', 'floor', 'total_rent', 'status'], 'building_id', 'asc');
        $query->orderBy('sort')->orderBy('name');
        $units = $query->paginate($this->perPage())->withQueryString();
        $dues = UnitBill::whereIn('unit_id', $units->pluck('id'))->whereColumn('paid', '<', 'amount')
            ->selectRaw('unit_id, SUM(amount - paid) due')->groupBy('unit_id')->pluck('due', 'unit_id');

        return view('admin.buildings.units.index', [
            'units' => $units, 'dues' => $dues,
            'buildings' => Building::orderBy('name')->pluck('name', 'unique_id'),
            'counts' => BuildingUnit::whereHas('building')->where('is_active', true)->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        $building = Building::find($request->building_id);
        if (! $building) {
            return redirect()->route('admin.buildings.index')->with('info', __('Open a building first, then add its units.'));
        }
        $last = $building->units()->latest('id')->first();
        // a new unit starts with the charges of the last one added (most flats of a building cost the same)
        $unit = new BuildingUnit([
            'building_id' => $building->id, 'unit_type' => $last->unit_type ?? 'flat', 'status' => 'vacant', 'is_active' => true,
            'charges' => $last->charges ?? [], 'total_rent' => $last->total_rent ?? 0,
        ]);

        return view('admin.buildings.units.form', compact('unit', 'building'));
    }

    public function store(Request $request)
    {
        $building = Building::findOrFail($request->input('building_id'));
        $data = $this->validated($request, null);
        // several units with the same charges: "2A, 2B, 3A"
        $names = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) $request->input('name'))))));
        if (! $names) throw ValidationException::withMessages(['name' => __('Enter the unit name.')]);
        $existing = $building->units()->whereIn('name', $names)->pluck('name')->all();
        if ($existing) {
            throw ValidationException::withMessages(['name' => __('These units already exist in this building: :names', ['names' => implode(', ', $existing)])]);
        }

        $sort = (int) $building->units()->max('sort');
        DB::transaction(function () use ($names, $data, $building, &$sort) {
            foreach ($names as $name) {
                BuildingUnit::create($data + ['building_id' => $building->id, 'name' => mb_substr($name, 0, 50), 'sort' => ++$sort]);
            }
        });

        return redirect()->route('admin.buildings.show', $building)
            ->with('success', trans_choice(':count unit added.|:count units added.', count($names), ['count' => count($names)]));
    }

    public function edit(BuildingUnit $unit)
    {
        $unit->load('building', 'activeLease.tenant');

        return view('admin.buildings.units.form', ['unit' => $unit, 'building' => $unit->building]);
    }

    public function update(Request $request, BuildingUnit $unit)
    {
        $data = $this->validated($request, $unit);
        $data['name'] = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('building_units', 'name')->where('building_id', $unit->building_id)->whereNull('deleted_at')->ignore($unit->id)],
        ], ['name.unique' => __('This building already has a unit with this name.')])['name'];
        $unit->update($data);

        return redirect()->route('admin.buildings.show', $unit->building_id)->with('success', __('Unit :name updated.', ['name' => $unit->name]));
    }

    public function destroy(BuildingUnit $unit)
    {
        if ($unit->activeLease) {
            return back()->with('error', __('This unit has a running agreement. End it first.'));
        }
        $unit->delete();

        return back()->with('success', __('Moved to the recycle bin.'));
    }

    private function validated(Request $request, ?BuildingUnit $unit): array
    {
        $data = $request->validate([
            'floor' => 'nullable|string|max:30',
            'unit_type' => ['required', Rule::in(array_keys(config('crm.unit_types')))],
            'size' => 'nullable|string|max:50',
            'bedrooms' => 'nullable|integer|min:0|max:50',
            'bathrooms' => 'nullable|integer|min:0|max:50',
            'charges' => 'nullable|array',
            'charges.*' => 'nullable|numeric|min:0|max:99999999',
            'total_rent' => 'required|numeric|min:0|max:999999999',
            'status' => ['nullable', Rule::in(['vacant', 'maintenance'])],
            'notes' => 'nullable|string|max:2000',
        ], [], ['total_rent' => __('Total monthly rent')]);
        $data = $this->clean($data);
        $data['charges'] = BuildingUnit::cleanCharges($request->input('charges'));
        $data['is_active'] = $request->boolean('is_active');
        // occupied is owned by the agreement; vacant / maintenance can be chosen by hand
        if ($unit && $unit->status === 'occupied') {
            unset($data['status']);
        } else {
            $data['status'] = $data['status'] ?? 'vacant';
        }

        return $data;
    }
}
