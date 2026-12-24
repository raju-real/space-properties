<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\RentPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Accounts overview: company income, commissions, dues, advances and expenses for a period */
class AccountController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->to ? Carbon::parse($request->to)->endOfDay() : now()->endOfMonth();

        $income = Commission::whereIn('party', ['buyer', 'seller'])->whereBetween('date', [$from, $to]);
        $staff = Commission::where('party', 'staff')->whereBetween('date', [$from, $to]);

        $summary = [
            'buyer_commission' => (clone $income)->where('party', 'buyer')->sum('amount'),
            'seller_commission' => (clone $income)->where('party', 'seller')->sum('amount'),
            'commission_received' => (clone $income)->sum('paid_amount'),
            'staff_commission' => (clone $staff)->sum('amount'),
            'staff_commission_paid' => (clone $staff)->sum('paid_amount'),
            'expenses' => Expense::whereBetween('date', [$from, $to])->sum('amount'),
            'client_payments' => Payment::whereBetween('paid_at', [$from, $to])->sum('amount'),
            'advance_payments' => Payment::whereIn('purpose', ['advance', 'booking'])->whereBetween('paid_at', [$from, $to])->sum('amount'),
            'rent_collected' => RentPayment::whereBetween('paid_at', [$from, $to])->sum('amount'),
            // all-time outstanding
            'commission_due' => Commission::whereIn('party', ['buyer', 'seller'])->get()->sum(fn ($c) => $c->dueAmount()),
            'staff_commission_due' => Commission::where('party', 'staff')->get()->sum(fn ($c) => $c->dueAmount()),
        ];
        $summary['company_income'] = $summary['commission_received'];
        $summary['net_profit'] = $summary['commission_received'] - $summary['staff_commission_paid'] - $summary['expenses'];

        $bookingDues = Booking::with(['client', 'property'])->withSum('payments', 'amount')
            ->where('status', '!=', 'cancelled')->where('sale_status', '!=', 'cancelled')->get()
            ->filter(fn ($b) => $b->dueAmount() > 0)->sortByDesc(fn ($b) => $b->dueAmount())->take(15);

        $expenseByCategory = Expense::whereBetween('date', [$from, $to])
            ->selectRaw('category, SUM(amount) total')->groupBy('category')->orderByDesc('total')->get();

        $commissionDues = Commission::with(['property', 'staff'])->where('status', '!=', 'paid')->orderBy('date')->limit(15)->get();

        return view('admin.accounts.index', compact('summary', 'from', 'to', 'bookingDues', 'expenseByCategory', 'commissionDues'));
    }
}
