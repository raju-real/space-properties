<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Payment;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::query()->visibleTo($request->user())->with(['client', 'property', 'assignee'])->withSum('payments', 'amount')
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('bookings.code', 'like', "%$term%")
                ->orWhere('agreement_no', 'like', "%$term%")
                ->orWhereHas('client', fn ($c) => $c->search($term))
                ->orWhereHas('property', fn ($p) => $p->search($term))))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->sale_status, fn ($q, $v) => $q->where('sale_status', $v))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('booking_date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('booking_date', '<=', $v));

        $this->applySort($query, ['code', 'booking_date', 'agreed_price', 'booking_amount', 'status', 'sale_status'], 'booking_date');

        return view('admin.bookings.index', [
            'bookings' => $query->paginate($this->perPage())->withQueryString(),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function create(Request $request)
    {
        $property = $request->property_id ? Property::find($request->property_id) : null;

        return view('admin.bookings.form', [
            'booking' => new Booking([
                'client_id' => $request->client_id, 'property_id' => $property?->id, 'lead_id' => $request->lead_id,
                'booking_date' => today(), 'agreed_price' => $property?->price, 'status' => 'confirmed',
                'sale_status' => 'in_progress', 'assigned_to' => auth()->id(),
            ]),
            'staff' => $this->staffOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        $booking = DB::transaction(function () use ($data, $request) {
            $booking = Booking::create($data);

            // Record the booking money as the first payment (receipt)
            if ($booking->booking_amount > 0 && $request->boolean('record_payment', true)) {
                Payment::create([
                    'booking_id' => $booking->id, 'client_id' => $booking->client_id, 'amount' => $booking->booking_amount,
                    'method' => $request->input('payment_method', 'cash'), 'purpose' => 'booking', 'paid_at' => $booking->booking_date,
                    'received_by' => $request->user()->id, 'created_by' => $request->user()->id,
                ]);
            }

            // Create expected commission entries from the property's commission info
            if ($request->boolean('create_commission') && $booking->property && $booking->property->commission_value) {
                $amount = $booking->property->commission_type === 'percent'
                    ? round($booking->agreed_price * $booking->property->commission_value / 100, 2)
                    : $booking->property->commission_value;
                Commission::create([
                    'property_id' => $booking->property_id, 'booking_id' => $booking->id, 'party' => 'seller',
                    'party_name' => $booking->property->owner_name, 'amount' => $amount, 'date' => $booking->booking_date,
                    'note' => __('Auto-created from booking :code', ['code' => $booking->code]), 'created_by' => $request->user()->id,
                ]);
            }

            $this->syncPropertyAndLead($booking);

            return $booking;
        });

        return redirect()->route('admin.bookings.show', $booking)->with('success', __('Booking :code created.', ['code' => $booking->code]));
    }

    public function show(Booking $booking)
    {
        $this->ensureVisible($booking);
        $booking->load(['client', 'property', 'lead', 'assignee', 'payments.receiver', 'commissions.staff']);

        return view('admin.bookings.show', ['booking' => $booking, 'staff' => $this->staffOptions()]);
    }

    public function edit(Booking $booking)
    {
        $this->ensureVisible($booking);
        $booking->load(['client', 'property']);

        return view('admin.bookings.form', ['booking' => $booking, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Booking $booking)
    {
        $this->ensureVisible($booking);
        $booking->update($this->validated($request));
        $this->syncPropertyAndLead($booking);

        return redirect()->route('admin.bookings.show', $booking)->with('success', __('Booking updated successfully.'));
    }

    public function destroy(Booking $booking)
    {
        $this->ensureCanDelete();
        $booking->delete();

        return redirect()->route('admin.bookings.index')->with('success', __('Booking moved to the recycle bin.'));
    }

    private function validated(Request $request): array
    {
        $data = $this->clean($request->validate([
            'client_id' => 'required|exists:clients,id',
            'property_id' => 'required|exists:properties,id',
            'lead_id' => 'nullable|exists:leads,id',
            'booking_date' => 'required|date',
            'agreed_price' => 'required|numeric|min:0',
            'booking_amount' => 'nullable|numeric|min:0',
            'status' => ['required', Rule::in(array_keys(config('crm.booking_statuses')))],
            'agreement_no' => 'nullable|string|max:100',
            'agreement_date' => 'nullable|date',
            'agreement_notes' => 'nullable|string|max:20000',
            'sale_status' => ['required', Rule::in(array_keys(config('crm.sale_statuses')))],
            'sold_at' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
            'assigned_to' => 'nullable|exists:users,id',
        ]));
        $data['booking_amount'] = $data['booking_amount'] ?? 0;
        if ($data['sale_status'] === 'sold' && empty($data['sold_at'])) {
            $data['sold_at'] = today()->toDateString();
        }

        if (! empty($data['agreement_notes']) && $data['agreement_notes'] !== strip_tags($data['agreement_notes'])) $data['agreement_notes'] = rich_text($data['agreement_notes']);

        return $data;
    }

    /** Keep property status and lead stage consistent with the booking */
    private function syncPropertyAndLead(Booking $booking): void
    {
        $property = $booking->property;
        if ($property) {
            if ($booking->sale_status === 'sold') {
                $property->update(['status' => $property->purpose === 'rent' ? 'rented' : 'sold']);
            } elseif ($booking->status === 'cancelled' || $booking->sale_status === 'cancelled') {
                if ($property->status === 'on_hold') $property->update(['status' => 'available']);
            } elseif ($property->status === 'available') {
                $property->update(['status' => 'on_hold']);
            }
        }

        if ($booking->lead) {
            $stage = $booking->sale_status === 'sold' ? 'sold' : ($booking->status === 'cancelled' ? null : 'booked');
            if ($stage && $booking->lead->stage !== $stage) $booking->lead->update(['stage' => $stage]);
        }
    }
}
