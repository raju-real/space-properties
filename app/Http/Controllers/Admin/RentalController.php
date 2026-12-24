<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Rental;
use App\Models\RentPayment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Rental management: owner, tenant, rent, deposit, rent payments, maintenance, agreement expiry, vacant/occupied */
class RentalController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'rentals');

        // Rental property list with vacant / occupied status
        if ($tab === 'properties') {
            $properties = Property::query()->with(['activeRental.tenant', 'coverPhoto'])
                ->where(fn ($q) => $q->where('purpose', 'rent')->orWhere('status', 'rented')->orWhereHas('rentals'))
                ->search($request->q)
                ->when($request->occupancy === 'occupied', fn ($q) => $q->whereHas('rentals', fn ($r) => $r->where('status', 'active')))
                ->when($request->occupancy === 'vacant', fn ($q) => $q->whereDoesntHave('rentals', fn ($r) => $r->where('status', 'active')))
                ->orderBy('title')->paginate($this->perPage())->withQueryString();

            return view('admin.rentals.properties', compact('properties', 'tab'));
        }

        $month = now()->format('Y-m');
        $query = Rental::query()->with(['property', 'tenant', 'payments'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('rentals.code', 'like', "%$term%")
                ->orWhereHas('tenant', fn ($c) => $c->search($term))
                ->orWhereHas('property', fn ($p) => $p->search($term))))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->expiring, fn ($q) => $q->where('status', 'active')->whereNotNull('end_date')->where('end_date', '<=', now()->addDays(30)));

        $this->applySort($query, ['code', 'monthly_rent', 'start_date', 'end_date', 'status'], 'id');

        return view('admin.rentals.index', [
            'rentals' => $query->paginate($this->perPage())->withQueryString(),
            'month' => $month, 'tab' => $tab,
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.rentals.form', ['rental' => new Rental([
            'property_id' => $request->property_id, 'tenant_id' => $request->client_id,
            'start_date' => today(), 'end_date' => today()->addYear()->subDay(), 'rent_due_day' => 5, 'status' => 'active',
        ])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $rental = Rental::create($data);
        $this->syncProperty($rental);

        return redirect()->route('admin.rentals.show', $rental)->with('success', __('Rental :code created.', ['code' => $rental->code]));
    }

    public function show(Rental $rental)
    {
        $rental->load(['property', 'tenant', 'payments', 'maintenance']);

        // Last 12 months rent status
        $months = collect(range(0, 11))->map(function ($i) use ($rental) {
            $m = now()->subMonths($i);
            $key = $m->format('Y-m');
            $active = $m->copy()->endOfMonth()->gte($rental->start_date) && (! $rental->end_date || $m->copy()->startOfMonth()->lte($rental->end_date));

            return ['key' => $key, 'label' => $m->format('M Y'), 'paid' => $rental->paidForMonth($key), 'active' => $active];
        });

        return view('admin.rentals.show', compact('rental', 'months'));
    }

    public function edit(Rental $rental)
    {
        $rental->load(['property', 'tenant']);

        return view('admin.rentals.form', compact('rental'));
    }

    public function update(Request $request, Rental $rental)
    {
        $rental->update($this->validated($request));
        $this->syncProperty($rental);

        return redirect()->route('admin.rentals.show', $rental)->with('success', __('Rental updated successfully.'));
    }

    public function end(Rental $rental)
    {
        $rental->update(['status' => 'ended', 'end_date' => $rental->end_date && $rental->end_date->lt(today()) ? $rental->end_date : today()]);
        $this->syncProperty($rental);

        return back()->with('success', __('Rental ended. Property is now vacant.'));
    }

    public function destroy(Rental $rental)
    {
        $this->ensureCanDelete();
        $rental->delete();
        $this->syncProperty($rental);

        return redirect()->route('admin.rentals.index')->with('success', __('Rental moved to the recycle bin.'));
    }

    public function storePayment(Request $request, Rental $rental)
    {
        $data = $this->clean($request->validate([
            'month' => 'required|date_format:Y-m',
            'amount' => 'required|numeric|min:1',
            'paid_at' => 'required|date',
            'method' => ['required', Rule::in(array_keys(config('crm.payment_methods')))],
            'note' => 'nullable|string|max:255',
        ]));
        $data['created_by'] = $request->user()->id;
        $rental->payments()->create($data);

        return back()->with('success', __('Rent payment recorded.'));
    }

    public function destroyPayment(RentPayment $rentPayment)
    {
        $this->ensureCanDelete();
        $rentPayment->delete();

        return back()->with('success', __('Rent payment deleted.'));
    }

    private function validated(Request $request): array
    {
        $data = $this->clean($request->validate([
            'property_id' => 'required|exists:properties,id',
            'tenant_id' => 'required|exists:clients,id',
            'monthly_rent' => 'required|numeric|min:0',
            'security_deposit' => 'nullable|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'rent_due_day' => 'required|integer|min:1|max:28',
            'status' => ['required', Rule::in(array_keys(config('crm.rental_statuses')))],
            'notes' => 'nullable|string|max:5000',
        ]));
        $data['security_deposit'] = $data['security_deposit'] ?? 0;

        return $data;
    }

    /** Occupied property => status "rented"; vacant => back to "available" */
    private function syncProperty(Rental $rental): void
    {
        $property = Property::find($rental->property_id);
        if (! $property) return;
        $occupied = $property->rentals()->where('status', 'active')->exists();
        if ($occupied && $property->status !== 'rented') {
            $property->update(['status' => 'rented']);
        } elseif (! $occupied && $property->status === 'rented') {
            $property->update(['status' => 'available']);
        }
    }
}
