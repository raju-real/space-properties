<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Deleted data recovery: every delete is a soft delete and can be restored here */
class RecycleBinController extends Controller
{
    public const TYPES = [
        'properties' => [\App\Models\Property::class, 'Properties'],
        'clients' => [\App\Models\Client::class, 'Clients'],
        'requirements' => [\App\Models\Requirement::class, 'Requirements'],
        'inquiries' => [\App\Models\Inquiry::class, 'Inquiries'],
        'leads' => [\App\Models\Lead::class, 'Leads'],
        'contact_messages' => [\App\Models\ContactMessage::class, 'Website Messages'],
        'follow_ups' => [\App\Models\FollowUp::class, 'Follow-ups'],
        'site_visits' => [\App\Models\SiteVisit::class, 'Site Visits'],
        'bookings' => [\App\Models\Booking::class, 'Bookings'],
        'payments' => [\App\Models\Payment::class, 'Payments'],
        'commissions' => [\App\Models\Commission::class, 'Commissions'],
        'expenses' => [\App\Models\Expense::class, 'Expenses'],
        'rentals' => [\App\Models\Rental::class, 'Rentals'],
        'maintenance' => [\App\Models\MaintenanceRecord::class, 'Maintenance'],
        'buildings' => [\App\Models\Building::class, 'Buildings'],
        'building_units' => [\App\Models\BuildingUnit::class, 'Building Units'],
        'tenants' => [\App\Models\Tenant::class, 'Tenants'],
        'leases' => [\App\Models\Lease::class, 'Rent Agreements'],
        'land_leases' => [\App\Models\LandLease::class, 'Land Leases'],
        'staff' => [\App\Models\User::class, 'Staff'],
    ];

    public function index(Request $request)
    {
        $type = array_key_exists($request->type, self::TYPES) ? $request->type : 'properties';
        $class = self::TYPES[$type][0];

        $counts = collect(self::TYPES)->map(fn ($t) => $t[0]::onlyTrashed()->count());
        $items = $class::onlyTrashed()->latest('deleted_at')->paginate($this->perPage())->withQueryString();

        return view('admin.recycle.index', compact('type', 'items', 'counts'));
    }

    public function restore(string $type, string $id)
    {
        $model = $this->find($type, $id);
        if ($type === 'leases' && $model->status === 'active') {
            // a running agreement takes its unit back, unless someone else rents it now
            $taken = \App\Models\Lease::where('unit_id', $model->unit_id)->where('status', 'active')->exists();
            if ($taken || ! $model->unit) {
                return back()->with('error', __('This unit has another running agreement now, so this agreement cannot be restored.'));
            }
            $model->restore();
            $model->unit->update(['status' => 'occupied']);

            return back()->with('success', __('Record restored successfully.') . ' ' . __('Create its monthly bills again from Monthly Collection.'));
        }
        if ($type === 'land_leases') {
            // a running land lease marks its land as rented again; its bills were removed with it
            $model->restore();
            $model->property?->syncOccupancy();

            return back()->with('success', __('Record restored successfully.') . ' ' . __('Create its bills again from Land Rent Collection.'));
        }
        $model->restore();
        if ($type === 'staff') {
            $model->update(['is_active' => true]);
        }

        return back()->with('success', __('Record restored successfully.'));
    }

    /** Permanent delete: Super Admin only */
    public function destroy(Request $request, string $type, string $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('Only the Super Admin can permanently delete records.'));
        $this->find($type, $id)->forceDelete();

        return back()->with('success', __('Record permanently deleted.'));
    }

    /** $id is the record's unique_id */
    private function find(string $type, string $id)
    {
        abort_unless(array_key_exists($type, self::TYPES) && \App\Support\UniqueId::valid($id), 404);

        return self::TYPES[$type][0]::onlyTrashed()->where('unique_id', $id)->firstOrFail();
    }
}
