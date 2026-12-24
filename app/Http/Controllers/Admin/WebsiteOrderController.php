<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Properties -> Website Order: drag & drop the order in which properties appear on the website.
 *   list=all       the website property list (default sort)      column website_sort
 *   list=featured  the featured section of the home page          column featured_sort
 * Only roles that see all records (Admin, Manager) arrange it: it affects the whole website.
 */
class WebsiteOrderController extends Controller
{
    /** How many featured properties the home page shows */
    public const HOME_FEATURED = 6;

    private const LISTS = ['all' => 'website_sort', 'featured' => 'featured_sort'];

    public function index(Request $request)
    {
        $this->authorizeOrder();
        $list = $this->list($request);
        $column = self::LISTS[$list];

        $query = Property::published()->with('coverPhoto')->withCount(['photos', 'videos']);
        $list === 'featured' ? $query->where('is_featured', true)->featuredOrder() : $query->websiteOrder();
        $properties = $query->get(['id', 'unique_id', 'code', 'title', 'type', 'purpose', 'status', 'location', 'city', 'price', 'is_featured', 'website_sort', 'featured_sort', 'created_at']);

        return view('admin.properties.website-order', [
            'list' => $list,
            'column' => $column,
            'properties' => $properties,
            'unarranged' => $properties->whereNull($column)->count(),
            'counts' => [
                'all' => Property::published()->count(),
                'featured' => Property::published()->where('is_featured', true)->count(),
            ],
        ]);
    }

    /** ids = every property shown on the page, in the new order */
    public function update(Request $request)
    {
        $this->authorizeOrder();
        $list = $this->list($request);
        // ids = unique_ids in the new order -> numeric ids in the same order
        $uids = array_values(array_unique($request->validate(['ids' => 'required|array|max:5000', 'ids.*' => ['string', 'regex:/^[a-z]{10}$/']])['ids']));
        $map = Property::whereIn('unique_id', $uids)->pluck('id', 'unique_id');
        $ids = array_values(array_filter(array_map(fn ($u) => $map[$u] ?? null, $uids)));

        $allowed = Property::published()->whereIn('id', $ids)->when($list === 'featured', fn ($q) => $q->where('is_featured', true))->pluck('id')->all();
        $ids = array_values(array_intersect($ids, $allowed)); // ignore anything unpublished / unfeatured meanwhile

        if ($ids) {
            // one statement: <column> = position in the list
            $case = 'CASE id ' . implode(' ', array_map(fn ($id, $i) => 'WHEN ' . (int) $id . ' THEN ' . ($i + 1), $ids, array_keys($ids))) . ' END';
            Property::withTrashed()->whereIn('id', $ids)->toBase()->update([self::LISTS[$list] => DB::raw($case)]);
        }
        ActivityLog::record('website_order', null, ($list === 'featured' ? 'Featured order' : 'Website order') . ' of ' . count($ids) . ' properties changed');

        return response()->json(['ok' => true, 'count' => count($ids),
            'message' => $list === 'featured' ? __('Featured order saved.') : __('Website order saved.')]);
    }

    /** Back to the automatic order */
    public function reset(Request $request)
    {
        $this->authorizeOrder();
        $list = $this->list($request);
        Property::withTrashed()->whereNotNull(self::LISTS[$list])->toBase()->update([self::LISTS[$list] => null]);
        ActivityLog::record('website_order', null, ($list === 'featured' ? 'Featured order' : 'Website order') . ' reset to automatic');

        return back()->with('success', $list === 'featured'
            ? __('The featured properties use the automatic order again: newest first.')
            : __('The website uses the automatic order again: featured first, then newest.'));
    }

    /** Star on / off from this page (new featured properties start at the top of the featured order) */
    public function featured(Property $property)
    {
        $this->authorizeOrder();
        $property->is_featured = ! $property->is_featured;
        $property->save();

        return back()->with('success', $property->is_featured
            ? __(':code is now featured on the home page.', ['code' => $property->code])
            : __(':code is no longer featured.', ['code' => $property->code]));
    }

    private function list(Request $request): string
    {
        return array_key_exists((string) $request->input('list'), self::LISTS) ? $request->input('list') : 'all';
    }

    private function authorizeOrder(): void
    {
        abort_unless(auth()->user()->seesAllRecords(), 403, __('Only Admin and Manager can arrange the website order.'));
    }
}
