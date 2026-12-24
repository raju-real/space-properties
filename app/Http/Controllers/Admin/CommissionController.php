<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommissionController extends Controller
{
    public function index(Request $request)
    {
        $query = Commission::query()->with(['property', 'booking', 'staff'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('party_name', 'like', "%$term%")
                ->orWhere('note', 'like', "%$term%")
                ->orWhereHas('property', fn ($p) => $p->search($term))
                ->orWhereHas('staff', fn ($s) => $s->where('name', 'like', "%$term%"))))
            ->when($request->party, fn ($q, $v) => $q->where('party', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->property_id, fn ($q, $v) => $q->where('property_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v));

        $totals = ['amount' => (clone $query)->sum('amount'), 'paid' => (clone $query)->sum('paid_amount')];
        $this->applySort($query, ['date', 'amount', 'paid_amount', 'party', 'status'], 'date');

        return view('admin.commissions.index', [
            'commissions' => $query->paginate($this->perPage())->withQueryString(),
            'totals' => $totals,
            'staff' => $this->staffOptions(),
            'editing' => $request->edit ? Commission::with(['property', 'booking'])->where('unique_id', (string) $request->edit)->first() : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        Commission::create($data);

        return back()->with('success', __('Commission saved.'));
    }

    public function edit(Commission $commission)
    {
        return redirect()->route('admin.commissions.index', ['edit' => $commission->unique_id]);
    }

    public function update(Request $request, Commission $commission)
    {
        $commission->update($this->validated($request));

        return redirect()->route('admin.commissions.index')->with('success', __('Commission updated.'));
    }

    public function destroy(Commission $commission)
    {
        $this->ensureCanDelete();
        $commission->delete();

        return back()->with('success', __('Commission moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        $data = $this->clean($request->validate([
            'party' => ['required', Rule::in(array_keys(config('crm.commission_parties')))],
            'property_id' => 'nullable|exists:properties,id',
            'booking_id' => 'nullable|exists:bookings,id',
            'user_id' => 'nullable|required_if:party,staff|exists:users,id',
            'party_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'date' => 'required|date',
            'note' => 'nullable|string|max:255',
        ]));
        $data['paid_amount'] = $data['paid_amount'] ?? 0;

        return $data;
    }
}
