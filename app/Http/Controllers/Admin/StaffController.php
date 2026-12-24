<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Commission;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()
            ->withCount(['assignedClients', 'assignedProperties', 'assignedLeads'])
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")
                ->orWhere('staff_id', 'like', "%$t%")->orWhere('username', 'like', "%$t%")
                ->orWhere('phone', 'like', "%$t%")->orWhere('email', 'like', "%$t%")))
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === '1'));

        $this->applySort($query, ['staff_id', 'name', 'role', 'joining_date', 'last_login_at'], 'id', 'asc');

        return view('admin.staff.index', ['users' => $query->paginate($this->perPage())->withQueryString()]);
    }

    public function create()
    {
        $this->ensureCanManage();

        return view('admin.staff.form', ['user' => new User(['role' => 'sales_executive', 'is_active' => true, 'joining_date' => today()])]);
    }

    public function store(Request $request)
    {
        $this->ensureCanManage();
        $data = $this->validated($request);
        $data['password'] = Hash::make($request->password);
        $data['is_active'] = $request->boolean('is_active');
        $user = User::create($data);

        return redirect()->route('admin.staff.show', $user)->with('success', __('Staff account :id created. Username: :username', ['id' => $user->staff_id, 'username' => $user->username]));
    }

    public function show(Request $request, User $staff)
    {
        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->to ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $id = $staff->id;

        $performance = [
            'inquiries' => Inquiry::where('received_by', $id)->whereBetween('inquiry_at', [$from, $to])->count(),
            'leads' => Lead::where('assigned_to', $id)->whereBetween('created_at', [$from, $to])->count(),
            'leads_won' => Lead::where('assigned_to', $id)->where('stage', 'sold')->whereBetween('stage_changed_at', [$from, $to])->count(),
            'leads_lost' => Lead::where('assigned_to', $id)->where('stage', 'lost')->whereBetween('stage_changed_at', [$from, $to])->count(),
            'followups_done' => FollowUp::where('completed_by', $id)->whereBetween('completed_at', [$from, $to])->count(),
            'followups_pending' => FollowUp::where('assigned_to', $id)->pending()->count(),
            'followups_overdue' => FollowUp::where('assigned_to', $id)->overdue()->count(),
            'visits' => SiteVisit::where('assigned_to', $id)->where('status', 'completed')->whereBetween('visit_at', [$from, $to])->count(),
            'bookings' => Booking::where('assigned_to', $id)->whereBetween('booking_date', [$from, $to])->where('status', '!=', 'cancelled')->count(),
            'sales' => Booking::where('assigned_to', $id)->where('sale_status', 'sold')->whereBetween('sold_at', [$from, $to])->count(),
            'sales_value' => Booking::where('assigned_to', $id)->where('sale_status', 'sold')->whereBetween('sold_at', [$from, $to])->sum('agreed_price'),
            'commission' => Commission::where('party', 'staff')->where('user_id', $id)->whereBetween('date', [$from, $to])->sum('amount'),
            'commission_paid' => Commission::where('party', 'staff')->where('user_id', $id)->whereBetween('date', [$from, $to])->sum('paid_amount'),
        ];

        $staff->loadCount(['assignedClients', 'assignedProperties', 'assignedLeads']);

        return view('admin.staff.show', [
            'user' => $staff, 'performance' => $performance, 'from' => $from, 'to' => $to,
            'clients' => Client::where('assigned_to', $id)->latest()->limit(10)->get(),
            'properties' => Property::where('assigned_to', $id)->latest()->limit(10)->get(),
            'sales' => Booking::with(['client', 'property'])->where('assigned_to', $id)->latest('booking_date')->limit(10)->get(),
            'commissions' => Commission::with('property')->where('party', 'staff')->where('user_id', $id)->latest('date')->limit(10)->get(),
            'logins' => $staff->loginHistories()->latest('logged_in_at')->limit(10)->get(),
        ]);
    }

    public function edit(User $staff)
    {
        $this->ensureCanManage($staff);

        return view('admin.staff.form', ['user' => $staff]);
    }

    public function update(Request $request, User $staff)
    {
        $this->ensureCanManage($staff);
        $data = $this->validated($request, $staff);
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }
        // An admin cannot lock themselves out
        $data['is_active'] = $staff->id === $request->user()->id ? true : $request->boolean('is_active');
        if ($staff->id === $request->user()->id) {
            $data['role'] = $staff->role;
        }
        $staff->update($data);

        return redirect()->route('admin.staff.show', $staff)->with('success', __('Staff updated successfully.'));
    }

    /** Activate / deactivate an account (deactivated staff are signed out immediately) */
    public function toggle(Request $request, User $staff)
    {
        $this->ensureCanManage($staff);
        abort_if($staff->id === $request->user()->id, 422, __('You cannot deactivate your own account.'));
        $staff->update(['is_active' => ! $staff->is_active]);

        return back()->with('success', $staff->is_active ? __('Account activated.') : __('Account deactivated.'));
    }

    public function destroy(Request $request, User $staff)
    {
        $this->ensureCanManage($staff);
        abort_if($staff->id === $request->user()->id, 422, __('You cannot delete your own account.'));
        $staff->update(['is_active' => false]);
        $staff->delete();

        return redirect()->route('admin.staff.index')->with('success', __('Staff account disabled and moved to the recycle bin.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $this->clean($request->validate([
            'name' => 'required|string|max:255',
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'staff_id' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user)],
            'phone' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'role' => ['required', Rule::in(array_keys(config('crm.roles')))],
            'designation' => 'nullable|string|max:255',
            'joining_date' => 'nullable|date',
            'address' => 'nullable|string|max:1000',
            'photo' => 'nullable|image|max:2048',
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(6)],
        ]));
        unset($data['password'], $data['photo']);
        $data['username'] = Str::lower($data['username']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('staff', 'uploads');
        }

        // Only a Super Admin may create or promote Super Admins
        if ($data['role'] === 'super_admin' && ! $request->user()->isSuperAdmin()) {
            abort(403, __('Only a Super Admin can assign the Super Admin role.'));
        }

        return $data;
    }

    private function ensureCanManage(?User $target = null): void
    {
        $me = auth()->user();
        abort_unless(in_array($me->role, ['super_admin', 'manager'], true), 403, __('Only Admin / Manager can manage staff accounts.'));
        if ($target && $target->isSuperAdmin() && ! $me->isSuperAdmin()) {
            abort(403, __('Only a Super Admin can change a Super Admin account.'));
        }
    }
}
