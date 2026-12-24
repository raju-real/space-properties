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
        'follow_ups' => [\App\Models\FollowUp::class, 'Follow-ups'],
        'site_visits' => [\App\Models\SiteVisit::class, 'Site Visits'],
        'bookings' => [\App\Models\Booking::class, 'Bookings'],
        'payments' => [\App\Models\Payment::class, 'Payments'],
        'commissions' => [\App\Models\Commission::class, 'Commissions'],
        'expenses' => [\App\Models\Expense::class, 'Expenses'],
        'rentals' => [\App\Models\Rental::class, 'Rentals'],
        'maintenance' => [\App\Models\MaintenanceRecord::class, 'Maintenance'],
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

    public function restore(string $type, int $id)
    {
        $model = $this->find($type, $id);
        $model->restore();
        if ($type === 'staff') {
            $model->update(['is_active' => true]);
        }

        return back()->with('success', __('Record restored successfully.'));
    }

    /** Permanent delete: Super Admin only */
    public function destroy(Request $request, string $type, int $id)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, __('Only the Super Admin can permanently delete records.'));
        $this->find($type, $id)->forceDelete();

        return back()->with('success', __('Record permanently deleted.'));
    }

    private function find(string $type, int $id)
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);

        return self::TYPES[$type][0]::onlyTrashed()->findOrFail($id);
    }
}
