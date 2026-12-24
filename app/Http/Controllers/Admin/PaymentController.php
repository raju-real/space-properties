<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::query()->with(['client', 'booking.property', 'receiver'])
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('payments.code', 'like', "%$term%")
                ->orWhere('reference', 'like', "%$term%")
                ->orWhereHas('client', fn ($c) => $c->search($term))
                ->orWhereHas('booking', fn ($b) => $b->where('code', 'like', "%$term%"))))
            ->when($request->method, fn ($q, $v) => $q->where('method', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('paid_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('paid_at', '<=', $v));

        $total = (clone $query)->sum('amount');
        $this->applySort($query, ['code', 'paid_at', 'amount', 'method'], 'paid_at');

        return view('admin.payments.index', [
            'payments' => $query->paginate($this->perPage())->withQueryString(),
            'total' => $total,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->clean($request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'amount' => 'required|numeric|min:1',
            'method' => ['required', Rule::in(array_keys(config('crm.payment_methods')))],
            'purpose' => ['required', Rule::in(array_keys(config('crm.payment_purposes')))],
            'paid_at' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:1000',
        ]));
        $booking = Booking::findOrFail($data['booking_id']);
        $data['client_id'] = $booking->client_id;
        $data['received_by'] = $request->user()->id;
        $data['created_by'] = $request->user()->id;
        $payment = Payment::create($data);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', __('Payment :code of :amount recorded.', ['code' => $payment->code, 'amount' => money($payment->amount)]))
            ->with('receipt', route('admin.payments.receipt', $payment));
    }

    /** Printable money receipt */
    public function receipt(Payment $payment)
    {
        $payment->load(['client', 'booking.property', 'booking.payments', 'receiver']);

        return view('admin.payments.receipt', compact('payment'));
    }

    public function destroy(Payment $payment)
    {
        $this->ensureCanDelete();
        $payment->delete();

        return back()->with('success', __('Payment moved to the recycle bin.'));
    }
}
