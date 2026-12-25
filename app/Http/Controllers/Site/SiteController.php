<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Public website: only ACTIVE properties that are Available / On Hold are shown. */
class SiteController extends Controller
{
    public function home()
    {
        $featured = Property::published()->with('coverPhoto')->withCount(['photos', 'videos'])->where('is_featured', true)->featuredOrder()->limit(\App\Http\Controllers\Admin\WebsiteOrderController::HOME_FEATURED)->get();
        $latest = Property::published()->with('coverPhoto')->withCount(['photos', 'videos'])->latest()->limit(9)->get();
        $typeCounts = Property::published()->selectRaw('type, COUNT(*) total')->groupBy('type')->pluck('total', 'type');
        $locations = Property::published()->select('location')->distinct()->orderBy('location')->limit(50)->pluck('location');
        $stats = $this->stats();

        return view('site.home', compact('featured', 'latest', 'typeCounts', 'locations', 'stats'));
    }

    public function about()
    {
        $team = site_text('show_team') === '1'
            ? User::where('is_active', true)->where('role', '!=', 'super_admin')->orderByRaw("FIELD(role, 'manager') desc")->orderBy('name')->limit(8)->get()
            : collect();
        $stats = $this->stats();

        return view('site.about', compact('team', 'stats'));
    }

    public function contact()
    {
        return view('site.contact');
    }

    /** Contact Us form -> a Website Message that staff can read and turn into a lead */
    public function sendMessage(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => 'nullable|email|max:150',
            'interest' => 'required|in:' . implode(',', array_keys(config('crm.contact_interests'))),
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|min:5|max:3000',
            'website' => 'nullable|max:0', // honeypot - must stay empty
        ], [
            'mobile.regex' => __('Please enter a valid mobile number.'),
        ]);
        unset($data['website']);

        ContactMessage::create($data + ['status' => 'new', 'ip' => $request->ip()]);

        return redirect()->route('site.contact')->with('success', __('Thank you! Your message has been sent. Our team will contact you shortly.'));
    }

    /** Numbers shown on the home and About pages */
    private function stats(): array
    {
        return [
            'years' => (int) site_text('stat_years'),
            'clients' => (int) site_text('stat_clients'),
            'deals' => (int) site_text('stat_deals'),
            'listings' => Property::published()->count(),
        ];
    }

    public function index(Request $request)
    {
        $query = Property::published()->with('coverPhoto')->withCount(['photos', 'videos'])
            ->search($request->q)
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->location, fn ($q, $v) => $q->where(fn ($w) => $w->where('location', 'like', "%$v%")->orWhere('city', 'like', "%$v%")))
            ->when($request->min_price, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($request->max_price, fn ($q, $v) => $q->where('price', '<=', $v))
            ->when($request->bedrooms, fn ($q, $v) => $q->where('bedrooms', '>=', $v));

        match ($request->sort) {
            'price_asc' => $query->orderByRaw('price IS NULL, price asc'),
            'price_desc' => $query->orderByDesc('price'),
            'size_desc' => $query->orderByDesc('size'),
            default => $query->websiteOrder(), // Properties -> Website Order
        };

        $properties = $query->paginate(12)->withQueryString();
        $locations = Property::published()->select('location')->distinct()->orderBy('location')->limit(50)->pluck('location');

        return view('site.index', compact('properties', 'locations'));
    }

    public function show(string $code)
    {
        $property = Property::published()->where('code', $code)->with(['photos', 'videos'])->first();
        if (! $property) {
            // links shared before property IDs used the type code (PRP-00012) move to the new ID (F-00012)
            $old = preg_match('/^PRP-(\d{5,})$/i', $code, $m) ? Property::published()->whereKey((int) $m[1])->value('code') : null;
            abort_unless($old, 404);

            return redirect()->route('site.property', $old, 301);
        }
        $similar = Property::published()->with('coverPhoto')->withCount(['photos', 'videos'])->where('id', '!=', $property->id)
            ->where('type', $property->type)->where('purpose', $property->purpose)
            ->orderByRaw('location = ? desc', [$property->location])->latest()->limit(3)->get();

        return view('site.show', compact('property', 'similar'));
    }

    /** Website inquiry form -> client (de-duplicated) + inquiry + lead + follow-up for staff */
    public function inquiry(Request $request, string $code)
    {
        $property = Property::published()->where('code', $code)->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'message' => 'nullable|string|max:2000',
            'website' => 'nullable|max:0', // honeypot - must stay empty
        ]);

        DB::transaction(function () use ($data, $property) {
            $assignee = $property->assigned_to;
            $client = Client::findDuplicates($data['mobile'])->first() ?? Client::create([
                'name' => $data['name'], 'mobile' => $data['mobile'], 'type' => $property->purpose === 'rent' ? 'tenant' : 'buyer',
                'source' => 'website', 'registered_at' => today(), 'assigned_to' => $assignee,
                'preferred_location' => $property->location, 'preferred_property_type' => $property->type,
            ]);

            $inquiry = Inquiry::create([
                'client_id' => $client->id, 'property_id' => $property->id, 'inquiry_at' => now(),
                'received_by' => $assignee, 'source' => 'website', 'interest_status' => 'interested',
                'notes' => trim(__('Website inquiry') . ': ' . ($data['message'] ?? '')),
            ]);

            if (! Lead::where('client_id', $client->id)->where('property_id', $property->id)->whereNotIn('stage', ['sold', 'lost'])->exists()) {
                Lead::create([
                    'client_id' => $client->id, 'property_id' => $property->id, 'stage' => 'new', 'source' => 'website',
                    'expected_value' => $property->price, 'notes' => $data['message'] ?? null, 'assigned_to' => $assignee,
                ]);
            }

            FollowUp::create([
                'client_id' => $client->id, 'property_id' => $property->id, 'follow_up_at' => now(),
                'method' => 'call', 'status' => 'pending', 'assigned_to' => $assignee,
                'note' => __('Call back website inquiry :code', ['code' => $inquiry->code]) . (! empty($data['message']) ? ': ' . $data['message'] : ''),
            ]);
        });

        return back()->with('success', __('Thank you! Our team will contact you shortly.'));
    }
}
