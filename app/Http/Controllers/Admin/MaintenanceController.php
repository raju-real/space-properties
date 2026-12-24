<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRecord;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceRecord::query()->with(['property', 'rental'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%$term%")
                ->orWhere('vendor', 'like', "%$term%")->orWhereHas('property', fn ($p) => $p->search($term))))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->property_id, fn ($q, $v) => $q->where('property_id', $v));

        $total = (clone $query)->sum('cost');
        $this->applySort($query, ['date', 'cost', 'status'], 'date');

        return view('admin.maintenance.index', [
            'records' => $query->paginate($this->perPage())->withQueryString(),
            'total' => $total,
            'editing' => $request->edit ? MaintenanceRecord::with('property')->where('unique_id', (string) $request->edit)->first() : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        MaintenanceRecord::create($data);

        return back()->with('success', __('Maintenance record saved.'));
    }

    public function edit(MaintenanceRecord $maintenance)
    {
        return redirect()->route('admin.maintenance.index', ['edit' => $maintenance->unique_id]);
    }

    public function update(Request $request, MaintenanceRecord $maintenance)
    {
        $maintenance->update($this->validated($request));

        return redirect()->route('admin.maintenance.index')->with('success', __('Maintenance record updated.'));
    }

    public function destroy(MaintenanceRecord $maintenance)
    {
        $this->ensureCanDelete();
        $maintenance->delete();

        return back()->with('success', __('Maintenance record moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        $data = $this->clean($request->validate([
            'property_id' => 'required|exists:properties,id',
            'rental_id' => 'nullable|exists:rentals,id',
            'date' => 'required|date',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'cost' => 'nullable|numeric|min:0',
            'vendor' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(config('crm.maintenance_statuses')))],
        ]));
        $data['cost'] = $data['cost'] ?? 0;

        return $data;
    }
}
