<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Client;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Requirement;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;

/**
 * Demo / training data. Run:  php artisan db:seed --class=DemoSeeder
 * All demo staff passwords: Staff@123
 */
class DemoSeeder extends Seeder
{
    public function run()
    {
        $this->call(DatabaseSeeder::class);
        mt_srand(42);

        $staffData = [
            ['Rahim Uddin', 'manager', 'manager', 'Operations Manager'],
            ['Karim Hasan', 'karim', 'sales_executive', 'Senior Sales Executive'],
            ['Nusrat Jahan', 'nusrat', 'sales_executive', 'Sales Executive'],
            ['Tanvir Ahmed', 'tanvir', 'marketing_executive', 'Digital Marketing Executive'],
            ['Shafiqul Islam', 'shafiq', 'land_executive', 'Land Executive'],
            ['Farhana Akter', 'farhana', 'property_manager', 'Property Manager'],
            ['Jamal Hossain', 'jamal', 'accountant', 'Accountant'],
        ];
        $staff = collect($staffData)->map(fn ($s) => User::firstOrCreate(['username' => $s[1]], [
            'name' => $s[0], 'role' => $s[2], 'designation' => $s[3], 'phone' => '017' . mt_rand(10000000, 99999999),
            'joining_date' => now()->subMonths(mt_rand(2, 30)), 'is_active' => true, 'password' => Hash::make('Staff@123'),
        ]));
        $admin = User::where('username', 'admin')->first();
        $sales = $staff->whereIn('role', ['sales_executive', 'marketing_executive', 'land_executive'])->values();
        auth()->login($admin);

        $areas = ['Mirpur DOHS', 'Uttara Sector 7', 'Dhanmondi 27', 'Gulshan 2', 'Bashundhara R/A', 'Mohammadpur', 'Banani', 'Aftabnagar', 'Purbachal', 'Savar', 'Bashundhara Block D', 'Uttara Sector 13'];
        $titles = [
            'land' => ['{k} Katha Residential Plot', 'South Facing {k} Katha Land', 'Corner Plot {k} Katha'],
            'flat' => ['{b} Bed Luxury Apartment', 'Ready {b} Bed Flat', '{b} Bed Lake View Apartment'],
            'house' => ['Duplex House with Garden', '{b} Storied Family House', 'Independent House'],
            'commercial' => ['Office Space', 'Showroom Ground Floor', 'Commercial Floor'],
        ];
        $owners = ['Abdul Malek', 'Selina Begum', 'Mizanur Rahman', 'Kamal Uddin', 'Rokeya Khatun', 'Habibur Rahman', 'Anwar Hossain', 'Shirin Akter'];

        $properties = collect();
        for ($i = 0; $i < 36; $i++) {
            $type = Arr::random(['land', 'land', 'flat', 'flat', 'flat', 'house', 'commercial']);
            $purpose = in_array($type, ['flat', 'commercial']) && mt_rand(0, 3) === 0 ? 'rent' : 'sale';
            $k = mt_rand(3, 10);
            $b = mt_rand(2, 4);
            $size = $type === 'land' ? $k : mt_rand(900, 3200);
            $price = $purpose === 'rent' ? mt_rand(15, 120) * 1000 : ($type === 'land' ? $k * mt_rand(25, 90) * 100000 : mt_rand(55, 450) * 100000);
            $properties->push(Property::create([
                'title' => str_replace(['{k}', '{b}'], [$k, $b], Arr::random($titles[$type])),
                'type' => $type, 'purpose' => $purpose, 'location' => Arr::random($areas), 'city' => 'Dhaka',
                'address' => 'Road ' . mt_rand(1, 30) . ', House ' . mt_rand(1, 120),
                'size' => $size, 'size_unit' => $type === 'land' ? 'katha' : 'sqft', 'price' => $price, 'price_negotiable' => (bool) mt_rand(0, 1),
                'owner_name' => Arr::random($owners), 'owner_mobile' => '018' . mt_rand(10000000, 99999999),
                'road_width' => mt_rand(12, 40) . ' ft', 'facing' => Arr::random(array_keys(config('crm.facings'))),
                'floor_no' => $type === 'flat' ? (string) mt_rand(2, 12) : null, 'flat_no' => $type === 'flat' ? Arr::random(['A', 'B', 'C']) . mt_rand(1, 9) : null,
                'bedrooms' => in_array($type, ['flat', 'house']) ? $b : null, 'bathrooms' => in_array($type, ['flat', 'house']) ? $b : null,
                'description' => 'Well located property with easy access to main road, schools and markets. Clear documents, ready for registration.',
                'commission_type' => $purpose === 'rent' ? 'fixed' : 'percent', 'commission_value' => $purpose === 'rent' ? $price / 2 : Arr::random([1, 1.5, 2]),
                'status' => Arr::random(['available', 'available', 'available', 'available', 'on_hold']),
                'is_active' => mt_rand(0, 9) > 0, 'is_featured' => mt_rand(0, 4) === 0,
                'assigned_to' => $sales->random()->id, 'created_by' => $admin->id,
                'created_at' => now()->subDays(mt_rand(0, 300)),
            ]));
        }

        $names = ['Arif Chowdhury', 'Sumaiya Islam', 'Rafiqul Alam', 'Nasrin Sultana', 'Mahmudul Hasan', 'Tahmina Rahman', 'Imran Kabir', 'Sabrina Haque',
            'Fahim Reza', 'Lutfun Nahar', 'Shahidul Islam', 'Ayesha Siddiqa', 'Mehedi Hasan', 'Jannatul Ferdous', 'Sohel Rana', 'Moushumi Akter',
            'Zahid Hasan', 'Rumana Afroz', 'Belal Hossain', 'Taslima Begum', 'Nazmul Huda', 'Shapla Khatun', 'Ashraful Haque', 'Dilruba Yasmin'];
        $clients = collect($names)->map(function ($n, $i) use ($sales, $areas, $admin) {
            $mobile = '01' . Arr::random([3, 5, 6, 7, 8, 9]) . mt_rand(10000000, 99999999);

            return Client::create([
                'name' => $n, 'mobile' => $mobile, 'whatsapp' => mt_rand(0, 1) ? $mobile : null,
                'type' => Arr::random(['buyer', 'buyer', 'buyer', 'seller', 'tenant', 'landlord']),
                'budget_min' => mt_rand(30, 80) * 100000, 'budget_max' => mt_rand(81, 300) * 100000,
                'preferred_location' => Arr::random($areas), 'preferred_property_type' => Arr::random(['land', 'flat', 'house']),
                'source' => Arr::random(array_keys(config('crm.sources'))), 'registered_at' => now()->subDays(mt_rand(0, 200)),
                'assigned_to' => $sales->random()->id, 'created_by' => $admin->id,
            ]);
        });

        // Requirements (manual WhatsApp / phone requirements)
        $msgs = [
            'Assalamualaikum, I need a 3 bed flat in {loc}, budget around {b} lakh. Ready flat preferred.',
            'Looking for {k} katha land in {loc} for building a house. South facing preferred.',
            'Need a commercial space for office near {loc}, around 1500 sqft.',
            'Want to rent a family flat in {loc}, 2-3 bed, rent up to 35000.',
        ];
        foreach ($clients->random(14) as $c) {
            $purpose = mt_rand(0, 4) === 0 ? 'rent' : 'buy';
            $type = $purpose === 'rent' ? 'flat' : Arr::random(['land', 'flat', 'house']);
            Requirement::create([
                'client_id' => $c->id, 'purpose' => $purpose, 'property_type' => $type, 'preferred_location' => $c->preferred_location,
                'budget_min' => $purpose === 'rent' ? 20000 : $c->budget_min, 'budget_max' => $purpose === 'rent' ? 40000 : $c->budget_max,
                'size_unit' => $type === 'land' ? 'katha' : 'sqft', 'bedrooms' => $type === 'flat' ? 3 : null,
                'details' => str_replace(['{loc}', '{b}', '{k}'], [$c->preferred_location, (int) ($c->budget_max / 100000), mt_rand(3, 6)], Arr::random($msgs)),
                'source' => Arr::random(['whatsapp', 'whatsapp', 'facebook', 'phone']), 'priority' => Arr::random(['normal', 'normal', 'high', 'urgent', 'low']),
                'status' => Arr::random(['open', 'open', 'in_progress', 'matched', 'closed']),
                'next_follow_up_at' => now()->addDays(mt_rand(-3, 7))->setTime(mt_rand(10, 18), 0),
                'assigned_to' => $c->assigned_to, 'created_by' => $c->assigned_to, 'created_at' => now()->subDays(mt_rand(0, 40)),
            ]);
        }
        foreach (Requirement::all() as $r) {
            if (! in_array($r->status, ['closed', 'cancelled'])) {
                FollowUp::create(['client_id' => $r->client_id, 'requirement_id' => $r->id, 'follow_up_at' => $r->next_follow_up_at, 'method' => 'whatsapp',
                    'note' => 'Follow up on requirement ' . $r->code, 'status' => 'pending', 'assigned_to' => $r->assigned_to, 'created_by' => $r->created_by]);
            }
        }

        // Inquiries, leads, follow-ups, site visits
        $active = $properties->where('is_active', true)->values();
        for ($i = 0; $i < 70; $i++) {
            $c = $clients->random();
            $p = $active->random();
            $staffMember = $sales->random();
            $inq = Inquiry::create([
                'client_id' => $c->id, 'property_id' => $p->id, 'inquiry_at' => now()->subDays(mt_rand(0, 120))->setTime(mt_rand(9, 20), mt_rand(0, 59)),
                'received_by' => $staffMember->id, 'source' => Arr::random(['facebook', 'whatsapp', 'phone', 'phone', 'website', 'referral']),
                'interest_status' => Arr::random(['interested', 'interested', 'undecided', 'not_interested']),
                'notes' => Arr::random(['Asked about price & documents', 'Wants to visit this week', 'Asked for negotiation', 'Asked for photos on WhatsApp', null]),
                'created_by' => $staffMember->id,
            ]);
            if ($inq->interest_status !== 'not_interested' && mt_rand(0, 1)) {
                $lead = Lead::create([
                    'client_id' => $c->id, 'property_id' => $p->id, 'stage' => Arr::random(array_keys(config('crm.lead_stages'))),
                    'source' => $inq->source, 'expected_value' => $p->price, 'assigned_to' => $staffMember->id, 'created_by' => $staffMember->id,
                    'created_at' => $inq->inquiry_at,
                ]);
                $done = mt_rand(0, 1);
                FollowUp::create([
                    'client_id' => $c->id, 'lead_id' => $lead->id, 'property_id' => $p->id,
                    'follow_up_at' => $done ? now()->subDays(mt_rand(1, 20))->setTime(12, 0) : now()->addDays(mt_rand(-2, 6))->setTime(mt_rand(10, 18), 0),
                    'method' => Arr::random(['call', 'whatsapp', 'meeting']), 'note' => 'Discuss price and arrange visit',
                    'status' => $done ? 'completed' : 'pending', 'outcome' => $done ? 'Client will confirm after family discussion' : null,
                    'completed_at' => $done ? now()->subDays(mt_rand(0, 20)) : null, 'completed_by' => $done ? $staffMember->id : null,
                    'assigned_to' => $staffMember->id, 'created_by' => $staffMember->id,
                ]);
                if (mt_rand(0, 2) === 0) {
                    $past = mt_rand(0, 1);
                    SiteVisit::create([
                        'client_id' => $c->id, 'property_id' => $p->id, 'lead_id' => $lead->id,
                        'visit_at' => $past ? now()->subDays(mt_rand(1, 30))->setTime(11, 0) : now()->addDays(mt_rand(0, 10))->setTime(mt_rand(10, 17), 0),
                        'status' => $past ? Arr::random(['completed', 'completed', 'no_show']) : 'scheduled',
                        'feedback' => $past ? 'Liked the location, concerned about price' : null, 'next_action' => $past ? 'Send revised offer' : null,
                        'assigned_to' => $staffMember->id, 'created_by' => $staffMember->id,
                    ]);
                }
            }
        }

        // Bookings, payments, commissions
        foreach ($active->where('purpose', 'sale')->random(9) as $i => $p) {
            $c = $clients->where('type', 'buyer')->random();
            $date = now()->subDays(mt_rand(5, 330));
            $sold = mt_rand(0, 2) > 0;
            $b = Booking::create([
                'client_id' => $c->id, 'property_id' => $p->id, 'booking_date' => $date, 'agreed_price' => $p->price * 0.95,
                'booking_amount' => round($p->price * 0.1), 'status' => $sold ? 'completed' : 'confirmed', 'agreement_no' => 'AGR-' . (2400 + $i),
                'agreement_date' => $date, 'sale_status' => $sold ? 'sold' : 'in_progress', 'sold_at' => $sold ? $date->copy()->addDays(mt_rand(10, 40)) : null,
                'assigned_to' => $p->assigned_to, 'created_by' => $p->assigned_to,
            ]);
            Payment::create(['booking_id' => $b->id, 'client_id' => $c->id, 'amount' => $b->booking_amount, 'method' => 'bank', 'purpose' => 'booking', 'paid_at' => $date, 'received_by' => $p->assigned_to, 'created_by' => $p->assigned_to]);
            if ($sold) {
                Payment::create(['booking_id' => $b->id, 'client_id' => $c->id, 'amount' => $b->agreed_price - $b->booking_amount, 'method' => 'cheque', 'purpose' => 'final', 'paid_at' => $b->sold_at, 'received_by' => $p->assigned_to, 'created_by' => $p->assigned_to]);
            }
            $p->update(['status' => $sold ? 'sold' : 'on_hold']);
            $comm = round($b->agreed_price * 0.01);
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'seller', 'party_name' => $p->owner_name, 'amount' => $comm, 'paid_amount' => $sold ? $comm : 0, 'date' => $b->sold_at ?? $date]);
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'buyer', 'party_name' => $c->name, 'amount' => round($comm / 2), 'paid_amount' => $sold ? round($comm / 2) : 0, 'date' => $b->sold_at ?? $date]);
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'staff', 'user_id' => $p->assigned_to, 'amount' => round($comm * 0.2), 'paid_amount' => $sold ? round($comm * 0.2) : 0, 'date' => $b->sold_at ?? $date]);
        }

        // Expenses
        for ($m = 0; $m < 10; $m++) {
            foreach (['office_rent' => 45000, 'salary' => 210000, 'marketing' => 25000, 'utility' => 8000, 'transport' => 6000] as $cat => $amt) {
                Expense::create(['date' => now()->subMonths($m)->startOfMonth()->addDays(mt_rand(0, 25)), 'category' => $cat, 'amount' => $amt + mt_rand(-2000, 4000), 'description' => ucfirst(str_replace('_', ' ', $cat)), 'method' => 'cash', 'created_by' => $admin->id]);
            }
        }

        // Rentals
        $tenants = $clients->where('type', 'tenant')->values();
        foreach ($properties->where('purpose', 'rent')->take(4)->values() as $i => $p) {
            $tenant = $tenants[$i] ?? $clients->random();
            $start = now()->subMonths(mt_rand(3, 11))->startOfMonth();
            $r = Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'monthly_rent' => $p->price, 'security_deposit' => $p->price * 2,
                'start_date' => $start, 'end_date' => $start->copy()->addYear()->subDay(), 'rent_due_day' => 5, 'status' => 'active', 'created_by' => $admin->id]);
            for ($d = $start->copy(); $d->lt(now()->startOfMonth()); $d->addMonth()) {
                $r->payments()->create(['month' => $d->format('Y-m'), 'amount' => $p->price, 'paid_at' => $d->copy()->addDays(4), 'method' => 'bkash', 'created_by' => $admin->id]);
            }
            MaintenanceRecord::create(['property_id' => $p->id, 'rental_id' => $r->id, 'date' => now()->subDays(mt_rand(5, 60)), 'title' => Arr::random(['Plumbing repair', 'AC servicing', 'Wall painting']), 'cost' => mt_rand(2, 15) * 1000, 'vendor' => 'Local contractor', 'status' => 'done', 'created_by' => $admin->id]);
            $p->update(['status' => 'rented']);
        }

        auth()->logout();
        $this->command?->info('Demo data created. Demo staff password: Staff@123 (usernames: manager, karim, nusrat, tanvir, shafiq, farhana, jamal)');
    }
}
