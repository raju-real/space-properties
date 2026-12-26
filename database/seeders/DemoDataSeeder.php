<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Building;
use App\Models\BuildingUnit;
use App\Models\Client;
use App\Models\Commission;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Expense;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\LandLease;
use App\Models\Lead;
use App\Models\Lease;
use App\Models\MaintenanceRecord;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Requirement;
use App\Models\Setting;
use App\Models\SiteVisit;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BuildingBilling;
use App\Services\LandBilling;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Rich demo / training data with real photos and video tours.
 *
 *   php artisan crm:demo-reset            -> backup, wipe everything, then run this seeder (recommended)
 *   php artisan db:seed --class=DemoDataSeeder   -> add the demo data to an EMPTY database
 *
 * Photos and videos come from database/seeders/demo-media (see the README there for their licence).
 * Logins: admin / Admin@123, every demo staff member: Staff@123
 */
class DemoDataSeeder extends Seeder
{
    protected const MEDIA = 'database/seeders/demo-media';

    protected User $admin;
    protected Collection $staff;
    protected Collection $sales;
    protected Collection $properties;
    protected Collection $clients;
    protected array $pools = [];
    protected int $mobileSeq = 0;

    protected array $areas = [
        ['Gulshan 2', 'Dhaka'], ['Banani', 'Dhaka'], ['Baridhara', 'Dhaka'], ['Dhanmondi', 'Dhaka'], ['Lalmatia', 'Dhaka'],
        ['Uttara Sector 4', 'Dhaka'], ['Uttara Sector 7', 'Dhaka'], ['Uttara Sector 13', 'Dhaka'], ['Bashundhara R/A', 'Dhaka'],
        ['Mirpur DOHS', 'Dhaka'], ['Mohammadpur', 'Dhaka'], ['Niketan', 'Dhaka'], ['Aftabnagar', 'Dhaka'], ['Purbachal', 'Dhaka'],
        ['Tejgaon', 'Dhaka'], ['Motijheel', 'Dhaka'], ['Savar', 'Dhaka'], ['Gazipur Sadar', 'Gazipur'], ['Narayanganj Sadar', 'Narayanganj'],
    ];

    protected array $firstNames = ['Arif', 'Sumaiya', 'Rafiqul', 'Nasrin', 'Mahmudul', 'Tahmina', 'Imran', 'Sabrina', 'Fahim', 'Lutfun', 'Shahidul', 'Ayesha',
        'Mehedi', 'Jannatul', 'Sohel', 'Moushumi', 'Zahid', 'Rumana', 'Belal', 'Taslima', 'Nazmul', 'Shapla', 'Ashraful', 'Dilruba', 'Tanzim', 'Farzana',
        'Rezaul', 'Nusrat', 'Kamrul', 'Sharmin', 'Habib', 'Afroza', 'Saiful', 'Marium', 'Jubayer', 'Rokshana', 'Ehsan', 'Sadia', 'Monir', 'Laila'];
    protected array $lastNames = ['Chowdhury', 'Islam', 'Alam', 'Sultana', 'Hasan', 'Rahman', 'Kabir', 'Haque', 'Reza', 'Nahar', 'Ahmed', 'Siddiqa',
        'Hossain', 'Ferdous', 'Rana', 'Akter', 'Begum', 'Huda', 'Khatun', 'Yasmin', 'Talukder', 'Mollah', 'Sarker', 'Bhuiyan', 'Mia', 'Uddin'];

    public function run(): void
    {
        if (Property::withTrashed()->exists() || Client::withTrashed()->exists()) {
            $this->command?->error('The database already has data. Use "php artisan crm:demo-reset" to back up, wipe and re-seed.');

            return;
        }
        @set_time_limit(0);
        mt_srand(2026);
        Carbon::setTestNow(); // real "now"

        $this->call(DatabaseSeeder::class);
        $this->admin = User::where('username', 'admin')->firstOrFail();
        auth()->setUser($this->admin);

        $this->settings();
        $this->staff();
        $this->properties();
        $this->clients();
        $this->requirements();
        $this->pipeline();
        $this->bookings();
        $this->rentals();
        $this->expenses();
        $this->buildings();
        $this->lands();
        $this->messages();
        $this->websiteOrder();
        $this->backdateActivity();

        Cache::flush();
        auth()->logout();

        $this->command?->info('Demo data created: ' . Property::count() . ' properties, ' . Client::count() . ' clients, ' . Lead::count() . ' leads, '
            . Building::count() . ' buildings, ' . ContactMessage::count() . ' website messages.');
        $this->command?->info('Logins -> admin / Admin@123 ; staff (manager, karim, nusrat, tanvir, shafiq, farhana, jamal, sadia, rakib) / Staff@123');
    }

    // ------------------------------------------------------------------ settings & website content
    protected function settings(): void
    {
        $values = [
            'company_name' => 'Space Property Management',
            'company_tagline' => 'Trusted property sales, purchase and rental service in Dhaka.',
            'company_phone' => '+880 1711-000000',
            'company_whatsapp' => '+8801711000000',
            'company_email' => 'info@spacepm.local',
            'company_address' => 'House 42, Road 11, Gulshan 2, Dhaka 1212',
            'company_facebook' => 'https://www.facebook.com/',
            'company_map' => map_embed_url('Gulshan 2, Dhaka'),
            'hero_bg_type' => 'video',
            'hero_title' => 'Find your dream home in Dhaka',
            'hero_subtitle' => 'Verified flats, houses, land and office space for sale and rent, with photo and video tours of every property.',
            'hero_title_color' => '#ffffff', 'hero_text_color' => '#e6ebf2', 'hero_overlay_color' => '#0a1e36', 'hero_overlay' => '55',
            'stat_years' => '12', 'stat_clients' => '2500', 'stat_deals' => '850',
            'show_team' => '1',
        ];
        foreach ($values as $k => $v) Setting::put($k, $v);

        Setting::put('hero_video', $this->copy('videos/hero-city.webm', 'branding/hero-city.webm'));
        Setting::put('hero_image', $this->copy('images/site/city-skyline.jpg', 'branding/hero-poster.jpg'));
        Setting::put('about_image', $this->copy('images/site/about.jpg', 'branding/about.jpg'));
        // The About text, "why choose us" cards and testimonials use the defaults from config/crm.php (site_content):
        // edit them in Settings -> Website Content.
    }

    // ------------------------------------------------------------------ staff
    protected function staff(): void
    {
        $rows = [
            ['Rahim Uddin', 'manager', 'manager', 'Operations Manager', 40],
            ['Karim Hasan', 'karim', 'sales_executive', 'Senior Sales Executive', 30],
            ['Nusrat Jahan', 'nusrat', 'sales_executive', 'Sales Executive', 22],
            ['Sadia Rahman', 'sadia', 'sales_executive', 'Sales Executive', 9],
            ['Tanvir Ahmed', 'tanvir', 'marketing_executive', 'Digital Marketing Executive', 26],
            ['Rakibul Hasan', 'rakib', 'marketing_executive', 'Marketing Executive', 7],
            ['Shafiqul Islam', 'shafiq', 'land_executive', 'Land Executive', 34],
            ['Farhana Akter', 'farhana', 'property_manager', 'Property Manager', 18],
            ['Jamal Hossain', 'jamal', 'accountant', 'Accountant', 28],
        ];
        $this->staff = collect($rows)->map(fn ($s) => User::create([
            'name' => $s[0], 'username' => $s[1], 'email' => $s[1] . '@spacepm.local', 'role' => $s[2], 'designation' => $s[3],
            'phone' => $this->mobile('017'), 'joining_date' => now()->subMonths($s[4])->startOfMonth()->addDays(mt_rand(0, 20)),
            'address' => 'Dhaka', 'is_active' => true, 'password' => Hash::make('Staff@123'),
        ]));
        $this->sales = $this->staff->whereIn('role', ['sales_executive', 'marketing_executive', 'land_executive'])->values();
    }

    // ------------------------------------------------------------------ properties with photos, videos and documents
    protected function properties(): void
    {
        // [type, purpose, title, area index, extra]  extra: video thumbnail / tour video / sizes
        $defs = [
            // houses
            ['house', 'sale', 'Modern Duplex Villa with Swimming Pool', 2, ['thumb_video' => 'tour-villa', 'beds' => 5, 'size' => 5200, 'price' => 95000000]],
            ['house', 'sale', 'Contemporary 5 Bed Villa', 8, ['thumb_video' => 'tour-modern-house', 'beds' => 5, 'size' => 4600, 'price' => 72000000]],
            ['house', 'sale', 'Three-storied Family House', 6, ['thumb_video' => 'tour-family-home', 'beds' => 6, 'size' => 4200, 'price' => 48000000]],
            ['house', 'sale', 'Independent House with Garden', 10, ['beds' => 4, 'size' => 3200, 'price' => 38000000]],
            ['house', 'sale', 'Colonial Style Bungalow', 3, ['beds' => 4, 'size' => 3600, 'price' => 65000000, 'tour' => 'tour-family-home']],
            ['house', 'sale', 'Two-storied Corner House', 13, ['beds' => 4, 'size' => 2800, 'price' => 26000000]],
            ['house', 'sale', 'Lake-side Duplex House', 11, ['beds' => 5, 'size' => 4000, 'price' => 58000000]],
            ['house', 'sale', 'Brick House with Rooftop Garden', 9, ['beds' => 4, 'size' => 3000, 'price' => 31000000]],
            ['house', 'sale', 'Luxury Villa in a Gated Community', 16, ['beds' => 5, 'size' => 4800, 'price' => 42000000, 'tour' => 'tour-villa']],
            ['house', 'rent', 'Ready Family House for Rent', 5, ['beds' => 4, 'size' => 3000, 'price' => 120000]],
            ['house', 'sale', 'Townhouse with Car Parking', 7, ['beds' => 3, 'size' => 2400, 'price' => 22000000]],
            ['house', 'sale', 'Weekend Country House', 17, ['beds' => 3, 'size' => 2200, 'price' => 16500000]],
            // flats
            ['flat', 'sale', 'Lake View 3 Bed Apartment', 0, ['thumb_video' => 'tour-apartment', 'beds' => 3, 'size' => 2150, 'price' => 32000000]],
            ['flat', 'sale', 'Ready 4 Bed Luxury Apartment', 1, ['beds' => 4, 'size' => 2850, 'price' => 41000000, 'tour' => 'tour-apartment']],
            ['flat', 'sale', 'Cozy 2 Bed Family Flat', 10, ['beds' => 2, 'size' => 1050, 'price' => 7800000]],
            ['flat', 'sale', 'Duplex Penthouse with Rooftop', 0, ['beds' => 4, 'size' => 3600, 'price' => 68000000]],
            ['flat', 'sale', 'South Facing 3 Bed Flat', 3, ['beds' => 3, 'size' => 1650, 'price' => 17500000]],
            ['flat', 'rent', 'Furnished 3 Bed Apartment', 1, ['beds' => 3, 'size' => 1900, 'price' => 95000]],
            ['flat', 'sale', 'Brand New 3 Bed Flat', 8, ['beds' => 3, 'size' => 1450, 'price' => 12500000]],
            ['flat', 'sale', 'Corner 4 Bed Apartment with Balcony', 4, ['beds' => 4, 'size' => 2300, 'price' => 26000000]],
            ['flat', 'rent', 'Semi-furnished 2 Bed Flat', 6, ['beds' => 2, 'size' => 1100, 'price' => 28000]],
            ['flat', 'sale', 'Garden View 3 Bed Flat', 9, ['beds' => 3, 'size' => 1550, 'price' => 14800000]],
            ['flat', 'sale', 'Budget 2 Bed Apartment', 12, ['beds' => 2, 'size' => 950, 'price' => 5900000]],
            ['flat', 'sale', 'Premium 4 Bed Condominium', 2, ['beds' => 4, 'size' => 3100, 'price' => 52000000]],
            ['flat', 'rent', 'Family Flat near School', 3, ['beds' => 3, 'size' => 1500, 'price' => 45000]],
            ['flat', 'rent', 'Studio Apartment for Professionals', 1, ['beds' => 1, 'size' => 650, 'price' => 32000]],
            ['flat', 'rent', 'Executive 3 Bed Apartment', 0, ['beds' => 3, 'size' => 2000, 'price' => 110000, 'tour' => 'tour-apartment']],
            ['flat', 'sale', 'Handover-ready 3 Bed Flat', 7, ['beds' => 3, 'size' => 1400, 'price' => 11500000]],
            ['flat', 'sale', 'Spacious 5 Bed Apartment', 11, ['beds' => 5, 'size' => 3400, 'price' => 39000000]],
            ['flat', 'rent', '3 Bed Flat with Lift and Generator', 12, ['beds' => 3, 'size' => 1350, 'price' => 30000]],
            // land
            ['land', 'sale', '5 Katha Residential Plot', 13, ['thumb_video' => 'tour-land', 'size' => 5, 'unit' => 'katha', 'price' => 22500000]],
            ['land', 'sale', 'South Facing 3 Katha Plot', 8, ['size' => 3, 'unit' => 'katha', 'price' => 19500000]],
            ['land', 'sale', 'Corner Plot 10 Katha', 13, ['size' => 10, 'unit' => 'katha', 'price' => 42000000, 'tour' => 'tour-land']],
            ['land', 'sale', 'Lake-side 4 Katha Plot', 7, ['size' => 4, 'unit' => 'katha', 'price' => 30000000]],
            ['land', 'sale', '20 Decimal Land for a Resort', 17, ['size' => 20, 'unit' => 'decimal', 'price' => 9000000]],
            ['land', 'sale', 'Commercial Plot on the Main Road', 16, ['size' => 8, 'unit' => 'katha', 'price' => 28000000]],
            ['land', 'sale', '7 Katha Plot in a Planned Sector', 7, ['size' => 7, 'unit' => 'katha', 'price' => 49000000]],
            ['land', 'sale', 'Ready Plot with Boundary Wall', 12, ['size' => 3, 'unit' => 'katha', 'price' => 10500000]],
            ['land', 'sale', '1 Bigha Agricultural Land', 18, ['size' => 1, 'unit' => 'bigha', 'price' => 12000000]],
            ['land', 'sale', '6 Katha Plot near the Highway', 17, ['size' => 6, 'unit' => 'katha', 'price' => 15000000]],
            // commercial
            ['commercial', 'rent', 'Glass Office Floor, 3,500 sqft', 0, ['thumb_video' => 'tour-office', 'size' => 3500, 'price' => 350000, 'img' => 'office-02']],
            ['commercial', 'rent', 'Ground Floor Showroom', 3, ['size' => 1800, 'price' => 180000, 'img' => 'office-01']],
            ['commercial', 'rent', 'Co-working Ready Office Space', 1, ['size' => 2200, 'price' => 165000, 'img' => 'office-03', 'tour' => 'tour-office']],
            ['commercial', 'sale', 'Corporate Office Floor', 14, ['size' => 4200, 'price' => 84000000, 'img' => 'office-04']],
            ['commercial', 'sale', 'Shop in a Shopping Mall', 15, ['size' => 420, 'price' => 9500000, 'img' => 'office-01']],
            ['commercial', 'rent', 'Office Suite with Meeting Room', 2, ['size' => 1600, 'price' => 140000, 'img' => 'office-05']],
            ['commercial', 'sale', 'Full Commercial Building', 14, ['size' => 18000, 'price' => 320000000, 'img' => 'office-03']],
            ['commercial', 'rent', 'Restaurant Space with Terrace', 4, ['size' => 2600, 'price' => 210000, 'img' => 'office-05']],
        ];

        $owners = ['Abdul Malek', 'Selina Begum', 'Mizanur Rahman', 'Kamal Uddin', 'Rokeya Khatun', 'Habibur Rahman', 'Anwar Hossain', 'Shirin Akter',
            'Golam Mostafa', 'Rehana Parvin', 'Aminul Islam', 'Nurjahan Begum', 'Delwar Hossain', 'Firoza Khatun'];
        $facings = array_keys(config('crm.facings'));
        $this->properties = collect();

        foreach ($defs as $i => [$type, $purpose, $title, $areaIdx, $x]) {
            [$area, $city] = $this->areas[$areaIdx];
            $beds = $x['beds'] ?? null;
            $assignee = $type === 'land' ? $this->staffBy('shafiq') : $this->sales->random();
            $created = now()->subDays(mt_rand(20, 360))->setTime(mt_rand(9, 18), mt_rand(0, 59));
            auth()->setUser($assignee);

            $p = Property::create([
                'title' => $title, 'type' => $type, 'purpose' => $purpose, 'location' => $area, 'city' => $city,
                'address' => 'Road ' . mt_rand(1, 30) . ', ' . ($type === 'land' ? 'Plot ' : 'House ') . mt_rand(1, 120) . ', ' . $area,
                'size' => $x['size'] ?? null, 'size_unit' => $x['unit'] ?? 'sqft', 'price' => $x['price'], 'price_negotiable' => mt_rand(0, 2) > 0,
                'owner_name' => $owners[$i % count($owners)], 'owner_mobile' => $this->mobile('018'),
                'road_width' => in_array($type, ['land', 'house', 'commercial']) ? mt_rand(16, 60) . ' ft' : null,
                'facing' => $facings[mt_rand(0, count($facings) - 1)],
                'floor_no' => $type === 'flat' ? (string) mt_rand(2, 14) : ($type === 'commercial' && $x['size'] < 5000 ? (string) mt_rand(0, 9) : null),
                'flat_no' => $type === 'flat' ? chr(65 + mt_rand(0, 3)) . mt_rand(2, 14) : null,
                'bedrooms' => $beds, 'bathrooms' => $beds ? max(1, $beds - mt_rand(0, 1)) : null,
                'description' => $this->description($type, $purpose, $title, $area, $x),
                'commission_type' => $purpose === 'rent' ? 'fixed' : 'percent',
                'commission_value' => $purpose === 'rent' ? round($x['price'] / 2) : [1, 1.5, 2][mt_rand(0, 2)],
                'commission_note' => $purpose === 'rent' ? 'Half a month rent from each side' : null,
                'status' => 'available', 'is_active' => true, 'is_featured' => false,
                'assigned_to' => $assignee->id, 'created_by' => $assignee->id,
            ]);
            $this->stamp($p, $created);
            $this->media($p, $type, $x);
            $this->propertyDocuments($p, $type, $assignee);
            $this->properties->push($p);
        }
        // two drafts that are not on the website yet
        $this->properties->slice(-3, 2)->each(fn ($p) => $p->update(['is_active' => false]));
        auth()->setUser($this->admin);
    }

    protected function description(string $type, string $purpose, string $title, string $area, array $x): string
    {
        $intro = [
            'house' => "A beautiful, well-built home in a quiet residential part of <strong>$area</strong>. Bright rooms, cross ventilation and a generous outdoor space make it ideal for a family that wants space and privacy.",
            'flat' => "A bright and airy apartment in a well-maintained building in <strong>$area</strong>. The layout makes the most of natural light, and the building has 24-hour security, a lift and a standby generator.",
            'land' => "A clean, ready-to-build plot in <strong>$area</strong> with clear documents and mutation done. The plot is on a wide road with all utility lines nearby, perfect for your dream home or an investment.",
            'commercial' => "A prime commercial space in <strong>$area</strong>, one of the busiest business districts of the city. Excellent visibility, easy access for customers and staff, and full power backup.",
        ][$type];
        $features = [
            'house' => ['Spacious living and dining area', 'Modern kitchen with cabinets', 'Master bedroom with attached bath and balcony', 'Private garden and car parking', 'Rooftop with city view', 'Deep tube-well and water reservoir'],
            'flat' => ['Large living and dining space', 'Fitted kitchen with gas line', 'Tiled floors and wooden doors', 'Two lifts and full generator backup', 'Covered car parking', 'CCTV and 24-hour guard'],
            'land' => ['Clear title with mutation (namjari)', 'Land development tax paid up to date', 'Wide approach road', 'Electricity, gas and water lines nearby', 'Flood-free, raised land', 'Ready for building plan approval'],
            'commercial' => ['Open floor plan, easy to customise', 'Central air-conditioning ready', 'High-speed internet and fibre ready', 'Passenger and service lifts', 'Dedicated parking', 'Fire safety and 24-hour security'],
        ][$type];
        shuffle($features);
        $list = '<ul>' . implode('', array_map(fn ($f) => "<li>$f</li>", array_slice($features, 0, 5))) . '</ul>';
        $deal = $purpose === 'rent'
            ? '<p>Available for rent from next month. Two months advance and a one-year agreement. Call us to arrange a visit at a time that suits you.</p>'
            : '<p>All documents have been checked by our legal team. Bank loan support is available. Book a free site visit with our team today.</p>';

        return "<p>$intro</p><h4>Highlights</h4>$list<p>Schools, hospitals, shopping and main roads are all within a few minutes. " . e($title) . " is one of our most popular listings in $area.</p>$deal";
    }

    protected function media(Property $p, string $type, array $x): void
    {
        $dir = 'properties/' . $p->id;
        // thumbnail: a video tour or a photo
        if (! empty($x['thumb_video'])) {
            $path = $this->copy('videos/' . $x['thumb_video'] . '.webm', $dir . '/thumb-' . Str::random(16) . '.webm');
            $p->forceFill(['thumbnail' => $path, 'thumbnail_type' => 'video'])->saveQuietly();
        } else {
            $img = $x['img'] ?? $this->next($type === 'flat' && mt_rand(0, 2) ? 'interior' : $type);
            $path = $this->copy('images/' . $this->folderOf($img) . "/$img.jpg", $dir . '/thumb-' . Str::random(16) . '.jpg');
            $p->forceFill(['thumbnail' => $path, 'thumbnail_type' => 'image'])->saveQuietly();
        }

        // gallery photos
        $photos = match ($type) {
            'house' => [$this->next('house'), $this->next('interior'), $this->next('interior'), $this->next('interior')],
            'flat' => [$this->next('flat'), $this->next('interior'), $this->next('interior'), $this->next('interior')],
            'land' => [$this->next('land'), $this->next('land'), $this->next('land')],
            'commercial' => [$this->next('office'), $this->next('office'), $this->next('interior')],
        };
        $captions = ['Front view', 'Living room', 'Bedroom', 'Kitchen', 'View from the road', 'Inside', 'Surroundings'];
        $sort = 0;
        foreach (array_unique($photos) as $k => $img) {
            $path = $this->copy('images/' . $this->folderOf($img) . "/$img.jpg", $dir . '/' . Str::random(20) . '.jpg');
            $p->media()->create(['type' => 'photo', 'disk' => 'uploads', 'path' => $path, 'original_name' => "$img.jpg", 'mime' => 'image/jpeg',
                'size' => Storage::disk('uploads')->size($path), 'caption' => $k === 0 ? $captions[0] : $captions[mt_rand(1, 6)], 'sort' => ++$sort, 'uploaded_by' => $p->assigned_to]);
        }
        if (! empty($x['tour'])) {
            $path = $this->copy('videos/' . $x['tour'] . '.webm', $dir . '/' . Str::random(20) . '.webm');
            $p->media()->create(['type' => 'video', 'disk' => 'uploads', 'path' => $path, 'original_name' => $x['tour'] . '.webm', 'mime' => 'video/webm',
                'size' => Storage::disk('uploads')->size($path), 'caption' => 'Video tour', 'sort' => ++$sort, 'uploaded_by' => $p->assigned_to]);
        }
    }

    protected function propertyDocuments(Property $p, string $type, User $by): void
    {
        $titles = match ($type) {
            'land' => ['Deed (Dolil)', 'Khatian', 'Mutation (Namjari)', 'Land development tax receipt'],
            'house' => ['Deed (Dolil)', 'Approved building plan', 'Holding tax receipt'],
            'flat' => ['Allotment letter', 'Sale agreement', 'Utility bill'],
            default => ['Deed (Dolil)', 'Holding tax receipt'],
        };
        foreach (array_slice($titles, 0, mt_rand(2, count($titles))) as $title) {
            $this->document('property', $p, $title, [
                'Property: ' . $p->code . ' - ' . $p->title,
                'Location: ' . $p->address,
                'Owner: ' . $p->owner_name,
                'Size: ' . $p->size . ' ' . $p->size_unit,
            ], $by);
        }
    }

    // ------------------------------------------------------------------ clients and requirements
    protected function clients(): void
    {
        $types = ['buyer', 'buyer', 'buyer', 'buyer', 'buyer', 'seller', 'seller', 'tenant', 'tenant', 'tenant', 'landlord'];
        $sources = array_keys(config('crm.sources'));
        $ptypes = ['land', 'flat', 'flat', 'house', 'commercial'];
        $used = [];
        $this->clients = collect();

        for ($i = 0; $i < 90; $i++) {
            do {
                $name = $this->firstNames[mt_rand(0, count($this->firstNames) - 1)] . ' ' . $this->lastNames[mt_rand(0, count($this->lastNames) - 1)];
            } while (isset($used[$name]));
            $used[$name] = true;
            $type = $types[mt_rand(0, count($types) - 1)];
            $mobile = $this->mobile();
            $budget = $type === 'tenant' ? mt_rand(2, 15) * 10000 : mt_rand(5, 120) * 1000000;
            $owner = $this->sales->random();
            auth()->setUser($owner);
            $c = Client::create([
                'name' => $name, 'mobile' => $mobile, 'whatsapp' => mt_rand(0, 2) ? $mobile : null,
                'email' => mt_rand(0, 2) ? Str::slug($name, '.') . mt_rand(1, 99) . '@example.com' : null,
                'type' => $type, 'budget_min' => in_array($type, ['buyer', 'tenant']) ? round($budget * 0.7) : null,
                'budget_max' => in_array($type, ['buyer', 'tenant']) ? $budget : null,
                'preferred_location' => $this->areas[mt_rand(0, 15)][0], 'preferred_property_type' => $ptypes[mt_rand(0, 4)],
                'address' => $this->areas[mt_rand(0, 18)][0] . ', Dhaka', 'source' => $sources[mt_rand(0, count($sources) - 1)],
                'registered_at' => now()->subDays(mt_rand(1, 360)), 'notes' => mt_rand(0, 3) ? null : 'Prefers WhatsApp messages after 6 PM.',
                'assigned_to' => $owner->id, 'created_by' => $owner->id,
            ]);
            $this->stamp($c, Carbon::parse($c->registered_at)->setTime(mt_rand(9, 19), mt_rand(0, 59)));
            $this->clients->push($c);
        }
        auth()->setUser($this->admin);
    }

    protected function requirements(): void
    {
        $texts = [
            'buy' => [
                'Assalamualaikum, I need a ready 3 bed flat in {loc}, budget around {b}. South facing preferred.',
                'Looking for {k} katha land in {loc} to build our own house. Clear documents are a must.',
                'Want to buy an independent house in {loc} with car parking. Budget {b}.',
                'Need a commercial floor near {loc} for our company office, around 2,000 sqft.',
                'Interested in a plot near Purbachal or {loc} as an investment, 3-5 katha.',
            ],
            'rent' => [
                'Want to rent a family flat in {loc}, 2-3 bed, rent up to {b}.',
                'Need a furnished studio or 1 bed near {loc} for 1 year.',
                'Looking for a showroom space on the main road in {loc}, rent up to {b}.',
            ],
        ];
        $priorities = ['low', 'normal', 'normal', 'high', 'urgent'];
        $statuses = ['open', 'open', 'open', 'in_progress', 'in_progress', 'matched', 'closed', 'cancelled'];
        foreach ($this->clients->whereIn('type', ['buyer', 'tenant'])->shuffle()->take(36) as $c) {
            $purpose = $c->type === 'tenant' ? 'rent' : 'buy';
            $type = $purpose === 'rent' ? (mt_rand(0, 4) ? 'flat' : 'commercial') : $c->preferred_property_type;
            $status = $statuses[mt_rand(0, count($statuses) - 1)];
            $t = $texts[$purpose][mt_rand(0, count($texts[$purpose]) - 1)];
            $created = now()->subDays(mt_rand(0, 90))->setTime(mt_rand(9, 20), mt_rand(0, 59))->min(now());
            auth()->setUser(User::find($c->assigned_to));
            $r = Requirement::create([
                'client_id' => $c->id, 'purpose' => $purpose, 'property_type' => $type, 'preferred_location' => $c->preferred_location,
                'budget_min' => $c->budget_min, 'budget_max' => $c->budget_max,
                'size_min' => $type === 'land' ? 3 : ($type === 'flat' ? 1200 : null), 'size_max' => $type === 'land' ? 6 : ($type === 'flat' ? 2000 : null),
                'size_unit' => $type === 'land' ? 'katha' : 'sqft', 'bedrooms' => $type === 'flat' ? mt_rand(2, 4) : null,
                'details' => str_replace(['{loc}', '{b}', '{k}'], [$c->preferred_location, money($c->budget_max), mt_rand(3, 6)], $t),
                'source' => ['whatsapp', 'whatsapp', 'facebook', 'phone', 'website'][mt_rand(0, 4)], 'priority' => $priorities[mt_rand(0, 4)],
                'status' => $status, 'next_follow_up_at' => in_array($status, ['closed', 'cancelled']) ? null : now()->addDays(mt_rand(-4, 10))->setTime(mt_rand(10, 18), 0),
                'assigned_to' => $c->assigned_to, 'created_by' => $c->assigned_to,
            ]);
            $this->stamp($r, $created);
            if ($r->next_follow_up_at) {
                FollowUp::create(['client_id' => $c->id, 'requirement_id' => $r->id, 'follow_up_at' => $r->next_follow_up_at, 'method' => 'whatsapp',
                    'note' => 'Send matching properties for requirement ' . $r->code, 'status' => 'pending', 'assigned_to' => $r->assigned_to, 'created_by' => $r->created_by]);
            }
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ inquiries, leads, follow-ups, site visits
    protected function pipeline(): void
    {
        $stages = ['new', 'new', 'contacted', 'contacted', 'interested', 'interested', 'follow_up', 'follow_up', 'site_visit', 'negotiation', 'lost'];
        $priorities = array_keys(config('crm.lead_priorities'));
        $notes = ['Asked about price and documents', 'Wants to visit this week', 'Asked for a better price', 'Asked for more photos on WhatsApp',
            'Will discuss with family', 'Needs bank loan information', 'Compared with another project', null];
        $outcomes = ['Client will confirm after family discussion', 'Sent photos and video on WhatsApp', 'Price negotiation in progress',
            'Visit fixed for the weekend', 'Client asked to call next week'];
        $lost = ['Budget too low', 'Bought elsewhere', 'Location not suitable', 'Not responding'];
        $published = $this->properties->where('is_active', true)->values();
        $leadCount = 0;

        for ($i = 0; $i < 185; $i++) {
            $c = $this->clients->random();
            $p = $published->random();
            $user = User::find($c->assigned_to); // the client's own staff member handles the inquiry
            auth()->setUser($user);
            $at = now()->subDays((int) floor(pow(mt_rand(0, 1000) / 1000, 1.6) * 360))->setTime(mt_rand(9, 21), mt_rand(0, 59))->min(now());
            $source = ['facebook', 'facebook', 'whatsapp', 'whatsapp', 'phone', 'phone', 'website', 'referral', 'walk_in'][mt_rand(0, 8)];
            $interest = ['interested', 'interested', 'interested', 'undecided', 'not_interested'][mt_rand(0, 4)];
            $inq = Inquiry::create([
                'client_id' => $c->id, 'property_id' => $p->id, 'inquiry_at' => $at, 'received_by' => $user->id, 'source' => $source,
                'interest_status' => $interest, 'notes' => $notes[mt_rand(0, count($notes) - 1)], 'created_by' => $user->id,
            ]);
            $this->stamp($inq, $at);

            if ($interest === 'not_interested' || $leadCount >= 92 || mt_rand(0, 9) < 4) continue;
            if (Lead::where('client_id', $c->id)->where('property_id', $p->id)->exists()) continue;
            $stage = $at->diffInDays() < 20 ? ['new', 'contacted', 'interested'][mt_rand(0, 2)] : $stages[mt_rand(0, count($stages) - 1)];
            $lead = Lead::create([
                'client_id' => $c->id, 'property_id' => $p->id, 'stage' => $stage, 'priority' => $priorities[mt_rand(0, count($priorities) - 1)],
                'source' => $source, 'expected_value' => $p->price, 'notes' => $inq->notes,
                'lost_reason' => $stage === 'lost' ? $lost[mt_rand(0, 3)] : null,
                'stage_changed_at' => $at->copy()->addDays(mt_rand(0, 10)), 'assigned_to' => $user->id, 'created_by' => $user->id,
            ]);
            $this->stamp($lead, $at);
            $leadCount++;

            // a done follow-up and (for open leads) the next one
            $doneAt = $at->copy()->addDays(mt_rand(1, 4))->setTime(mt_rand(10, 18), 0);
            if ($doneAt->isPast()) {
                FollowUp::create(['client_id' => $c->id, 'lead_id' => $lead->id, 'property_id' => $p->id, 'follow_up_at' => $doneAt,
                    'method' => ['call', 'whatsapp', 'meeting'][mt_rand(0, 2)], 'note' => 'Discuss price and arrange a visit', 'status' => 'completed',
                    'outcome' => $outcomes[mt_rand(0, 4)], 'completed_at' => $doneAt, 'completed_by' => $user->id, 'assigned_to' => $user->id, 'created_by' => $user->id]);
            }
            if (! in_array($stage, ['lost'])) {
                FollowUp::create(['client_id' => $c->id, 'lead_id' => $lead->id, 'property_id' => $p->id,
                    'follow_up_at' => now()->addDays(mt_rand(-3, 8))->setTime(mt_rand(10, 18), [0, 30][mt_rand(0, 1)]),
                    'method' => ['call', 'whatsapp', 'call', 'meeting', 'sms'][mt_rand(0, 4)], 'note' => ['Call back about the price', 'Send the video tour', 'Confirm the site visit', 'Share the documents list'][mt_rand(0, 3)],
                    'status' => 'pending', 'assigned_to' => $user->id, 'created_by' => $user->id]);
            }
            if (in_array($stage, ['site_visit', 'negotiation', 'follow_up']) || mt_rand(0, 5) === 0) {
                $past = mt_rand(0, 2) > 0;
                SiteVisit::create([
                    'client_id' => $c->id, 'property_id' => $p->id, 'lead_id' => $lead->id,
                    'visit_at' => $past ? $at->copy()->addDays(mt_rand(2, 12))->min(now()->subDay())->setTime(mt_rand(10, 17), 0) : now()->addDays(mt_rand(0, 12))->setTime(mt_rand(10, 17), 0),
                    'status' => $past ? ['completed', 'completed', 'completed', 'no_show'][mt_rand(0, 3)] : 'scheduled',
                    'feedback' => $past ? ['Liked the location, wants a lower price', 'Very happy with the layout', 'Family liked it, will decide soon', 'Wants a higher floor'][mt_rand(0, 3)] : null,
                    'next_action' => $past ? ['Send revised offer', 'Arrange owner meeting', 'Share bank loan details'][mt_rand(0, 2)] : null,
                    'assigned_to' => $user->id, 'created_by' => $user->id,
                ]);
            }
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ bookings, payments, commissions
    protected function bookings(): void
    {
        $forSale = $this->properties->where('purpose', 'sale')->where('is_active', true)->where('thumbnail_type', 'image')->shuffle()->take(14)->values();
        $buyers = $this->clients->where('type', 'buyer')->shuffle()->values();
        foreach ($forSale as $i => $p) {
            $c = $buyers[$i % $buyers->count()];
            $user = User::find($c->assigned_to);
            auth()->setUser($user);
            $sold = $i < 8;
            $date = now()->subDays($sold ? mt_rand(40, 330) : mt_rand(3, 40));
            $agreed = round($p->price * (mt_rand(92, 99) / 100), -4);
            $lead = Lead::create(['client_id' => $c->id, 'property_id' => $p->id, 'stage' => $sold ? 'sold' : 'booked', 'priority' => 'high',
                'source' => 'referral', 'expected_value' => $agreed, 'stage_changed_at' => $date, 'assigned_to' => $user->id, 'created_by' => $user->id]);
            $this->stamp($lead, $date->copy()->subDays(mt_rand(10, 30)));
            $b = Booking::create([
                'client_id' => $c->id, 'property_id' => $p->id, 'lead_id' => $lead->id, 'booking_date' => $date, 'agreed_price' => $agreed,
                'booking_amount' => round($agreed * 0.1, -3), 'status' => $sold ? 'completed' : 'confirmed', 'agreement_no' => 'AGR-' . (2600 + $i),
                'agreement_date' => $date, 'agreement_notes' => 'Balance to be paid before registration.', 'sale_status' => $sold ? 'sold' : 'in_progress',
                'sold_at' => $sold ? $date->copy()->addDays(mt_rand(15, 35)) : null, 'assigned_to' => $user->id, 'created_by' => $user->id,
            ]);
            $this->stamp($b, $date);
            $pay = fn ($amount, $purpose, $when, $method) => Payment::create(['booking_id' => $b->id, 'client_id' => $c->id, 'amount' => $amount,
                'method' => $method, 'purpose' => $purpose, 'paid_at' => $when, 'reference' => $method === 'cash' ? null : strtoupper(Str::random(8)),
                'received_by' => $user->id, 'created_by' => $user->id]);
            $pay($b->booking_amount, 'booking', $date, 'bank');
            if ($sold) {
                $pay(round(($agreed - $b->booking_amount) / 2, -3), 'installment', $date->copy()->addDays(10), 'cheque');
                $pay($agreed - $b->booking_amount - round(($agreed - $b->booking_amount) / 2, -3), 'final', $b->sold_at, 'bank');
            } elseif (mt_rand(0, 1)) {
                $pay(round($agreed * 0.2, -3), 'installment', $date->copy()->addDays(2)->min(now()), 'cheque');
            }
            $p->update(['status' => $sold ? 'sold' : 'on_hold']);
            $comm = round($agreed * 0.01, -2);
            $when = $b->sold_at ?? $date;
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'seller', 'party_name' => $p->owner_name, 'amount' => $comm, 'paid_amount' => $sold ? $comm : 0, 'date' => $when, 'created_by' => $user->id]);
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'buyer', 'party_name' => $c->name, 'amount' => round($comm / 2, -2), 'paid_amount' => $sold ? round($comm / 4, -2) : 0, 'date' => $when, 'created_by' => $user->id]);
            Commission::create(['property_id' => $p->id, 'booking_id' => $b->id, 'party' => 'staff', 'user_id' => $user->id, 'amount' => round($comm * 0.2, -2), 'paid_amount' => $sold && mt_rand(0, 1) ? round($comm * 0.2, -2) : 0, 'date' => $when, 'created_by' => $user->id]);
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ rentals of listed properties
    protected function rentals(): void
    {
        $farhana = $this->staffBy('farhana');
        auth()->setUser($farhana);
        $names = ['Mostafizur Rahman', 'Salma Khanam', 'Nexus IT Solutions Ltd.', 'Tasnim Ferdousi', 'Aziz Corporation', 'Rubel Hossain'];
        foreach ($this->properties->where('purpose', 'rent')->where('is_active', true)->where('thumbnail_type', 'image')->shuffle()->take(6)->values() as $i => $p) {
            $start = now()->subMonths(mt_rand(3, 11))->startOfMonth();
            // the tenant is a client looked after by the property manager
            $tenant = Client::create(['name' => $names[$i], 'mobile' => $this->mobile(), 'type' => 'tenant', 'source' => ['referral', 'facebook', 'phone'][$i % 3],
                'budget_max' => $p->price, 'preferred_location' => $p->location, 'preferred_property_type' => $p->type,
                'registered_at' => $start->copy()->subDays(20), 'assigned_to' => $farhana->id, 'created_by' => $farhana->id]);
            $this->stamp($tenant, $start->copy()->subDays(20));
            $r = Rental::create(['property_id' => $p->id, 'tenant_id' => $tenant->id, 'monthly_rent' => $p->price, 'security_deposit' => $p->price * 2,
                'start_date' => $start, 'end_date' => $start->copy()->addYear()->subDay(), 'rent_due_day' => 5, 'status' => 'active',
                'notes' => 'One-year agreement, renewable.', 'created_by' => $farhana->id]);
            $this->stamp($r, $start->copy()->subDays(7));
            $lastPaid = now()->startOfMonth()->subMonths($i === 0 ? 2 : ($i === 1 ? 1 : 0));
            for ($d = $start->copy(); $d->lt($lastPaid); $d->addMonth()) {
                $r->payments()->create(['month' => $d->format('Y-m'), 'amount' => $p->price, 'paid_at' => $d->copy()->addDays(mt_rand(2, 8)),
                    'method' => ['bkash', 'bank', 'cash', 'nagad'][mt_rand(0, 3)], 'created_by' => $farhana->id]);
            }
            MaintenanceRecord::create(['property_id' => $p->id, 'rental_id' => $r->id, 'date' => now()->subDays(mt_rand(5, 80)),
                'title' => ['Plumbing repair', 'AC servicing', 'Wall painting', 'Electrical wiring check', 'Lift maintenance'][mt_rand(0, 4)],
                'description' => 'Requested by the tenant, done by our regular vendor.', 'cost' => mt_rand(3, 25) * 1000,
                'vendor' => ['Rahman Electric', 'City Plumbing Works', 'Cool Air Service'][mt_rand(0, 2)], 'status' => ['done', 'done', 'in_progress', 'pending'][mt_rand(0, 3)],
                'created_by' => $farhana->id]);
            $p->update(['status' => 'rented']);
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ office expenses (12 months)
    protected function expenses(): void
    {
        $jamal = $this->staffBy('jamal');
        auth()->setUser($jamal);
        $monthly = ['office_rent' => [85000, 0], 'salary' => [420000, 15000], 'marketing' => [45000, 20000], 'utility' => [14000, 4000],
            'transport' => [12000, 5000], 'mobile' => [6000, 1500], 'stationery' => [3500, 2000], 'entertain' => [5000, 3000]];
        $desc = ['office_rent' => 'Office rent - Gulshan', 'salary' => 'Staff salaries', 'marketing' => 'Facebook ads and boosted posts',
            'utility' => 'Electricity, internet and water', 'transport' => 'Site visit transport', 'mobile' => 'Mobile bills',
            'stationery' => 'Printing and stationery', 'entertain' => 'Client tea and snacks'];
        for ($m = 11; $m >= 0; $m--) {
            $base = now()->subMonths($m)->startOfMonth();
            foreach ($monthly as $cat => [$amount, $spread]) {
                $date = $base->copy()->addDays(mt_rand(0, $m === 0 ? max(0, now()->day - 1) : 26));
                $e = Expense::create(['date' => $date, 'category' => $cat, 'amount' => $amount + ($spread ? mt_rand(-$spread, $spread) : 0),
                    'description' => $desc[$cat], 'method' => in_array($cat, ['office_rent', 'salary']) ? 'bank' : 'cash',
                    'reference' => $cat === 'office_rent' ? 'Rent ' . $date->format('M Y') : null, 'created_by' => $jamal->id]);
                $this->stamp($e, $date->copy()->setTime(16, 0));
            }
            if ($m % 4 === 1) {
                Expense::create(['date' => $base->copy()->addDays(12), 'category' => 'legal', 'amount' => mt_rand(8, 25) * 1000,
                    'description' => 'Document verification fees', 'method' => 'cash', 'created_by' => $jamal->id]);
            }
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ Building Management
    protected function buildings(): void
    {
        $farhana = $this->staffBy('farhana');
        auth()->setUser($farhana);
        $billing = app(BuildingBilling::class);

        $defs = [
            ['Space Tower', 'Dhanmondi', 'House 18, Road 7/A, Dhanmondi, Dhaka', 8, 'flat', 2, [28000, 35000], ['service_charge' => 4000, 'gas' => 1080, 'water' => 800]],
            ['Green Valley Residence', 'Uttara Sector 7', 'Plot 22, Road 14, Uttara Sector 7, Dhaka', 6, 'flat', 2, [22000, 26000], ['service_charge' => 3000, 'gas' => 1080, 'water' => 600]],
            ['Gulshan Trade Centre', 'Gulshan 2', '57 Gulshan Avenue, Gulshan 2, Dhaka', 5, 'mixed', 2, [60000, 150000], ['service_charge' => 12000, 'electricity' => 5000]],
        ];
        $occupations = ['Banker', 'Software Engineer', 'Doctor', 'Teacher', 'Business', 'Government Service', 'NGO Officer', 'Pharmacist', 'Architect', 'Garments Merchandiser'];
        $relations = ['Brother', 'Father', 'Spouse', 'Sister', 'Uncle'];
        $tenantNo = 0;

        foreach ($defs as $bi => [$name, $area, $address, $floors, $kind, $perFloor, [$minRent, $maxRent], $extra]) {
            $building = Building::create([
                'name' => $name, 'address' => $address, 'location' => $area,
                'owner_name' => ['Abdul Mannan', 'Shahnaz Parvin', 'Kazi Anwarul Haque'][$bi], 'owner_mobile' => $this->mobile('017'),
                'caretaker_name' => ['Monir (Caretaker)', 'Jalal (Caretaker)', 'Babul (Supervisor)'][$bi], 'caretaker_mobile' => $this->mobile('019'),
                'floors' => $floors, 'rent_due_day' => [5, 7, 10][$bi], 'notes' => 'Managed by Space Property Management since ' . now()->subYears(2 + $bi)->year . '.',
                'is_active' => true, 'created_by' => $farhana->id,
            ]);
            $this->stamp($building, now()->subMonths(14 - $bi * 2));
            $this->document('building', $building, 'Holding tax receipt', ['Building: ' . $name, 'Address: ' . $address, 'Holding tax paid for ' . now()->year], $farhana);

            $sort = 0;
            for ($f = 1; $f <= $floors; $f++) {
                for ($u = 0; $u < $perFloor; $u++) {
                    $unitType = $kind === 'mixed' ? ($f === 1 ? 'shop' : ($f === $floors ? 'floor' : 'office')) : 'flat';
                    if ($unitType === 'floor' && $u > 0) continue;
                    $rent = round(mt_rand($minRent, $maxRent) * ($f > 4 ? 1.08 : 1), -3);
                    $charges = ['rent' => $rent] + $extra;
                    $unit = BuildingUnit::create([
                        'building_id' => $building->id, 'name' => $f . chr(65 + $u), 'floor' => (string) $f, 'unit_type' => $unitType,
                        'size' => $unitType === 'flat' ? [1250, 1450, 1650][mt_rand(0, 2)] : ($unitType === 'shop' ? 450 : ($unitType === 'floor' ? 4200 : 1800)),
                        'bedrooms' => $unitType === 'flat' ? 3 : null, 'bathrooms' => $unitType === 'flat' ? mt_rand(2, 3) : null,
                        'charges' => $charges, 'total_rent' => array_sum($charges), 'status' => 'vacant', 'is_active' => true, 'sort' => ++$sort,
                    ]);

                    // about 80% of the units are rented
                    $roll = mt_rand(1, 10);
                    if ($roll === 10) { $unit->update(['status' => 'maintenance', 'notes' => 'Painting and repairs before the next tenant']); continue; }
                    if ($roll === 9) continue;

                    $tenantNo++;
                    $tName = $this->firstNames[($tenantNo * 7) % count($this->firstNames)] . ' ' . $this->lastNames[($tenantNo * 5) % count($this->lastNames)];
                    $tenant = Tenant::create([
                        'name' => $unitType === 'flat' ? $tName : ['Aarong Style Ltd.', 'Cafe Aroma', 'Nexus IT Solutions', 'Brightway Consultants', 'City Pharma', 'Bengal Traders'][$tenantNo % 6],
                        'mobile' => $this->mobile(), 'alt_mobile' => mt_rand(0, 1) ? $this->mobile() : null,
                        'email' => mt_rand(0, 1) ? 'tenant' . $tenantNo . '@example.com' : null, 'nid' => (string) mt_rand(1000000000, 9999999999),
                        'occupation' => $unitType === 'flat' ? $occupations[mt_rand(0, 9)] : 'Business', 'family_members' => $unitType === 'flat' ? mt_rand(2, 6) : null,
                        'present_address' => $address . ', Unit ' . $unit->name, 'permanent_address' => ['Cumilla', 'Sylhet', 'Rajshahi', 'Khulna', 'Barishal', 'Chattogram', 'Mymensingh'][mt_rand(0, 6)],
                        'emergency_name' => $this->firstNames[mt_rand(0, 39)] . ' ' . $this->lastNames[mt_rand(0, 25)], 'emergency_mobile' => $this->mobile(),
                        'emergency_relation' => $relations[mt_rand(0, 4)], 'is_active' => true, 'created_by' => $farhana->id,
                    ]);
                    $start = now()->subMonths(mt_rand(4, 20))->startOfMonth();
                    $lease = Lease::create([
                        'building_id' => $building->id, 'unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'start_date' => $start,
                        'end_date' => $start->copy()->addYears(2)->subDay(), 'charges' => $charges, 'total_rent' => array_sum($charges),
                        'security_deposit' => $rent * 2, 'advance_amount' => $rent, 'rent_due_day' => $building->rent_due_day, 'notice_months' => 2,
                        'terms' => 'Rent is due by the ' . $building->rent_due_day . 'th of every month. Two months notice before leaving. No sub-letting.',
                        'status' => 'active', 'created_by' => $farhana->id,
                    ]);
                    $this->stamp($tenant, $start->copy()->subDays(10));
                    $this->stamp($lease, $start->copy()->subDays(5));
                    $unit->update(['status' => 'occupied']);
                    if ($tenantNo % 3 === 0) $this->document('tenant', $tenant, 'NID card copy', ['Tenant: ' . $tenant->name, 'NID: ' . $tenant->nid], $farhana);
                    if ($tenantNo % 4 === 0) $this->document('lease', $lease, 'Signed rent agreement', ['Tenant: ' . $tenant->name, 'Unit: ' . $name . ' ' . $unit->name, 'From ' . $start->format('d M Y')], $farhana);

                    // bills for the last 4 months (incl. this month) and collections: most pay, some owe
                    $pattern = $tenantNo % 7; // 0: owes 2 months, 1: part paid this month, else: paid all but this month (2-3: paid this month too)
                    for ($m = 3; $m >= 0; $m--) {
                        $month = now()->startOfMonth()->subMonths($m);
                        if ($month->lt($start)) continue;
                        $billing->createBill($lease, $month->format('Y-m'), $farhana);
                    }
                    $lease->refresh();
                    $upto = match (true) {
                        $pattern === 0 => now()->startOfMonth()->subMonths(2)->format('Y-m'),
                        in_array($pattern, [2, 3]) => now()->format('Y-m'),
                        default => now()->startOfMonth()->subMonth()->format('Y-m'),
                    };
                    foreach ($billing->unpaidBills($lease, $upto) as $bill) {
                        $paidAt = Carbon::parse($bill->due_date)->addDays(mt_rand(-3, 6))->min(now());
                        $billing->collect($lease, (float) $bill->due(), ['paid_at' => $paidAt->toDateString(),
                            'method' => ['cash', 'bkash', 'bank', 'nagad'][mt_rand(0, 3)], 'reference' => null, 'note' => null], $farhana, $bill->month);
                    }
                    if ($pattern === 1) {
                        $current = $billing->unpaidBills($lease, now()->format('Y-m'))->last();
                        if ($current) $billing->collect($lease, round($current->due() / 2), ['paid_at' => now()->toDateString(), 'method' => 'cash', 'note' => 'Part payment'], $farhana, $current->month);
                    }
                }
            }
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ Land Management: lands leased out, billed by cycle
    protected function lands(): void
    {
        $shafiq = User::where('username', 'shafiq')->first() ?? $this->admin;
        $jamal = User::where('username', 'jamal')->first() ?? $shafiq;
        auth()->setUser($shafiq);
        $billing = app(LandBilling::class);
        $methods = ['cash', 'bank', 'bkash', 'cheque'];

        // [title, area index, size, unit, rent asked, owner, [leases]]
        // lease: [lessee, type, portion, area, use, cycle, months, rent, deposit, started months ago, years, increment %, every years, unpaid bills left, ended?]
        $defs = [
            ['2 Bigha Farm Land for Lease', 17, 2, 'bigha', 180000, 'Abdul Jalil Mia', [
                ['Rahim Agro Farm', 'tenant', 'Whole land', '2 Bigha', 'agriculture', 'yearly', null, 180000, 50000, 26, 5, 5, 2, 1, false],
            ]],
            ['Highway-side 30 Decimal Land', 16, 30, 'decimal', 45000, 'Monowara Begum', [
                ['Savar Auto Garage', 'tenant', 'North side', '15 Decimal', 'parking', 'quarterly', null, 45000, 30000, 14, 3, 10, 1, 1, false],
                ['Green Leaf Nursery', 'tenant', 'South side', '15 Decimal', 'agriculture', 'monthly', null, 12000, 24000, 8, 2, 0, 0, 2, false],
                ['City Billboard Ltd.', 'tenant', 'Road-side corner', '1 Decimal', 'advertising', 'yearly', null, 60000, 0, 30, 2, 0, 0, 0, true],
            ]],
            ['Commercial Plot on the Main Road for Rent', 16, 8, 'katha', 240000, 'Kazi Nurul Islam', [
                ['Bismillah Traders', 'tenant', 'Whole plot', '8 Katha', 'shops', 'half_yearly', null, 240000, 100000, 20, 5, 8, 2, 1, false],
            ]],
            ['Riverside Land for Warehouse', 18, 25, 'decimal', 30000, 'Haji Mokbul Hossain', [
                ['Meghna Logistics', 'tenant', 'Whole land', '25 Decimal', 'warehouse', 'custom', 2, 30000, 60000, 11, 3, 0, 0, 1, false],
            ]],
        ];

        foreach ($defs as $i => [$title, $areaIdx, $size, $unit, $price, $owner, $leases]) {
            [$area, $city] = $this->areas[$areaIdx];
            $p = Property::create([
                'title' => $title, 'type' => 'land', 'purpose' => 'rent', 'location' => $area, 'city' => $city,
                'address' => 'Mouza ' . ['Bhakurta', 'Hemayetpur', 'Ashulia', 'Kanchpur'][$i] . ', Dag ' . (120 + $i * 37) . ', ' . $area,
                'size' => $size, 'size_unit' => $unit, 'price' => $price, 'price_negotiable' => true,
                'owner_name' => $owner, 'owner_mobile' => $this->mobile('018'), 'road_width' => mt_rand(16, 40) . ' ft', 'facing' => 'south',
                'description' => '<p>' . e($title) . ' in ' . e($area) . ', ready to lease. Rent is paid by the agreed cycle (monthly, quarterly, half-yearly or yearly). Mutation and land tax papers are up to date.</p>',
                'commission_type' => 'fixed', 'commission_value' => round($price / 2), 'status' => 'available', 'is_active' => true, 'is_featured' => false,
                'assigned_to' => $shafiq->id, 'created_by' => $shafiq->id,
            ]);
            $this->stamp($p, now()->subMonths(32 - $i)->setTime(11, 0));
            $this->media($p, 'land', []);
            $this->propertyDocuments($p, 'land', $shafiq);

            foreach ($leases as $j => [$lessee, $ctype, $portion, $landArea, $use, $cycle, $months, $rent, $deposit, $ago, $years, $inc, $incYears, $leaveUnpaid, $ended]) {
                $mobile = $this->mobile('017');
                $client = Client::create([
                    'name' => $lessee, 'mobile' => $mobile, 'whatsapp' => $mobile, 'type' => $ctype, 'preferred_location' => $area, 'preferred_property_type' => 'land',
                    'address' => $area . ', ' . $city, 'source' => 'referral', 'registered_at' => now()->subMonths($ago)->subDays(12),
                    'notes' => 'Land lessee (' . $portion . ').', 'assigned_to' => $shafiq->id, 'created_by' => $shafiq->id,
                ]);
                $this->stamp($client, now()->subMonths($ago)->subDays(12));
                $start = now()->subMonths($ago)->startOfMonth();
                $lease = LandLease::create([
                    'property_id' => $p->id, 'client_id' => $client->id, 'portion' => $portion, 'land_area' => $landArea, 'land_use' => $use,
                    'start_date' => $start, 'end_date' => $start->copy()->addYears($years)->subDay(), 'billing_cycle' => $cycle, 'cycle_months' => $months,
                    'rent_amount' => $rent, 'increment_percent' => $inc, 'increment_years' => $incYears, 'security_deposit' => $deposit, 'advance_amount' => 0,
                    'due_days' => $cycle === 'monthly' ? 10 : 15, 'notice_months' => 3, 'status' => 'active', 'assigned_to' => $shafiq->id, 'created_by' => $shafiq->id,
                    'terms' => '<p>The Lessee will use the land only for the agreed purpose and will not build any permanent structure without written permission. Rent is paid by the agreed billing cycle within the due days.</p>',
                ]);
                $this->stamp($lease, $start->copy()->subDays(5));
                if ($j === 0) $this->document('land_lease', $lease, 'Signed land lease deed', ['Lessee: ' . $lessee, 'Land: ' . $title . ' (' . $portion . ')', 'From ' . $start->format('d M Y')], $shafiq);

                // an old lease that ended: billed until it ended, all paid
                $endedOn = $ended ? now()->subMonths(6)->startOfMonth()->subDay() : null;
                if ($ended) $lease->update(['status' => 'ended', 'ended_on' => $endedOn, 'end_note' => 'Billboard removed; deposit adjusted with the last rent.']);

                $billing->generateFor($lease->fresh(), $shafiq);
                $bills = $lease->bills()->get()->sortBy('period_start')->values();
                $payable = $bills->slice(0, max(0, $bills->count() - $leaveUnpaid));
                foreach ($payable as $k => $bill) {
                    $paidAt = $bill->due_date->copy()->addDays(mt_rand(-8, 5))->min(now());
                    $by = $k % 3 === 2 ? $jamal : $shafiq;
                    // a few periods were paid in two parts
                    if ($k % 4 === 1 && $bill->due() > 20000) {
                        $half = round($bill->due() / 2, -2);
                        $billing->collect($lease, $half, ['paid_at' => $paidAt->toDateString(), 'method' => 'cash', 'note' => 'First part'], $by, $bill->period_start->toDateString());
                        $paidAt = $paidAt->copy()->addDays(12)->min(now());
                    }
                    $billing->collect($lease, $bill->fresh()->due(), ['paid_at' => $paidAt->toDateString(), 'method' => $methods[($i + $k) % 4],
                        'reference' => in_array($methods[($i + $k) % 4], ['bank', 'cheque', 'bkash']) ? strtoupper(Str::random(8)) : null, 'note' => null], $by, $bill->period_start->toDateString());
                }
                // one lessee paid part of the latest bill
                if ($leaveUnpaid === 1 && $cycle === 'half_yearly' && ($last = $bills->last())) {
                    $billing->collect($lease, round($last->fresh()->due() * 0.4, -3), ['paid_at' => now()->subDays(3)->toDateString(), 'method' => 'bank', 'reference' => 'TRX' . mt_rand(100000, 999999), 'note' => 'Part payment'], $jamal, $last->period_start->toDateString());
                }
            }
            $p->syncOccupancy();
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ website Contact Us messages
    protected function messages(): void
    {
        $rows = [
            ['buy', 'Looking for a 3 bed flat in Dhanmondi', 'Hello, we are a family of four looking for a ready 3 bed flat in Dhanmondi or Lalmatia. Our budget is around 1.8 crore. Please call me in the evening.'],
            ['rent', 'Office space needed', 'We need about 2,500 sqft of office space in Gulshan or Banani for our software company, from next month. Please share options.'],
            ['sell', 'Want to sell my land in Purbachal', 'I have a 5 katha plot in Purbachal sector 11 with all documents ready. I would like to know the market price and sell it.'],
            ['rent_out', 'Rent out my apartment', 'My 3 bed apartment in Uttara sector 7 will be vacant next month. Can your team find a good family tenant and manage the rent?'],
            ['buy', 'Duplex house in Bashundhara', 'Do you have any duplex houses in Bashundhara R/A? Budget up to 5 crore. We would like to visit this Friday.'],
            ['other', 'Building management service', 'We own a 6-storey building in Mirpur. What are your charges for managing tenants, rent collection and maintenance?'],
            ['buy', 'Plot for investment', 'I live abroad and want to invest in a 3-4 katha plot near Dhaka. Can you send me details on WhatsApp?'],
            ['rent', 'Family flat near a school', 'Need a 3 bed flat near Scholastica school in Uttara. Rent up to 45,000. Lift and generator required.'],
            ['sell', 'Selling a flat in Mohammadpur', 'I want to sell my 1,250 sqft flat in Mohammadpur (5th floor). How does your process work?'],
            ['buy', 'Is the lake view apartment still available?', 'I saw the Lake View 3 Bed Apartment on your website. Is it still available and is the price negotiable?'],
            ['rent', 'Showroom on the main road', 'Looking for a ground floor showroom on Mirpur road or Dhanmondi for a clothing brand.'],
            ['other', 'Home loan help', 'Do you help buyers with bank loans? I need guidance for my first home.'],
            ['rent_out', 'Commercial floor for rent', 'I have a full commercial floor in Tejgaon available for rent. Please contact me to list it.'],
            ['buy', 'Ready flat under 1 crore', 'Any ready 2-3 bed flat under 1 crore in Mirpur or Mohammadpur? Need it within 3 months.'],
            ['rent', 'Furnished studio for 6 months', 'I am coming to Dhaka for a 6 month project. Need a furnished studio or 1 bed near Banani.'],
            ['sell', 'Ancestral house in Savar', 'Our family wants to sell an old 2-storied house in Savar with 8 katha land. Please advise.'],
            ['buy', 'Commercial space for a clinic', 'We want to buy about 3,000 sqft of commercial space for a diagnostic clinic in Uttara or Banani.'],
            ['other', 'Partnership enquiry', 'We are a developer and would like to list our new project with your company. Who should we talk to?'],
        ];
        $statuses = ['new', 'new', 'new', 'new', 'new', 'new', 'new', 'read', 'read', 'read', 'read', 'converted', 'converted', 'converted', 'converted', 'converted', 'closed', 'closed'];
        $handlers = $this->staff->whereIn('role', ['manager', 'sales_executive'])->values();

        foreach ($rows as $i => [$interest, $subject, $text]) {
            $status = $statuses[$i];
            $name = $this->firstNames[($i * 3 + 5) % count($this->firstNames)] . ' ' . $this->lastNames[($i * 7 + 3) % count($this->lastNames)];
            $at = now()->subDays($status === 'new' ? mt_rand(0, 4) : mt_rand(3, 30))->setTime(mt_rand(8, 23), mt_rand(0, 59))->min(now());
            $handler = $handlers[$i % $handlers->count()];
            $m = ContactMessage::create([
                'name' => $name, 'mobile' => $this->mobile(), 'email' => $i % 3 ? Str::slug($name, '.') . '@example.com' : null,
                'interest' => $interest, 'subject' => $subject, 'message' => $text, 'status' => 'new', 'ip' => '103.' . mt_rand(10, 250) . '.' . mt_rand(1, 250) . '.' . mt_rand(1, 250),
                'created_at' => $at,
            ]);
            $this->stamp($m, $at);
            if ($status === 'new') continue;

            $read = $at->copy()->addHours(mt_rand(1, 20))->min(now());
            $update = ['status' => $status, 'read_at' => $read, 'handled_by' => $handler->id,
                'admin_note' => $status === 'closed' ? 'Answered on the phone, no further action needed.' : ($status === 'read' ? 'Called once, will call again tomorrow.' : null)];
            if ($status === 'converted') {
                auth()->setUser($handler);
                $client = Client::create(['name' => $m->name, 'mobile' => $m->mobile, 'email' => $m->email, 'type' => $m->clientType(), 'source' => 'website',
                    'registered_at' => $read, 'notes' => 'From website message ' . $m->code, 'assigned_to' => $handler->id, 'created_by' => $handler->id]);
                $lead = Lead::create(['client_id' => $client->id, 'stage' => 'contacted', 'priority' => ['high', 'medium'][$i % 2], 'source' => 'website',
                    'notes' => $subject . "\n" . $text, 'assigned_to' => $handler->id, 'created_by' => $handler->id]);
                FollowUp::create(['client_id' => $client->id, 'lead_id' => $lead->id, 'follow_up_at' => now()->addDays(mt_rand(0, 4))->setTime(11, 0),
                    'method' => 'call', 'note' => 'Call back website message ' . $m->code, 'status' => 'pending', 'assigned_to' => $handler->id, 'created_by' => $handler->id]);
                $this->stamp($client, $read);
                $this->stamp($lead, $read);
                $update += ['client_id' => $client->id, 'lead_id' => $lead->id, 'converted_at' => $read];
            }
            $m->forceFill($update)->saveQuietly();
        }
        auth()->setUser($this->admin);
    }

    // ------------------------------------------------------------------ website order + featured list
    protected function websiteOrder(): void
    {
        $published = Property::published()->orderByDesc('created_at')->get();
        $featured = $published->filter(fn ($p) => $p->thumbnail_type === 'video')
            ->concat($published->where('thumbnail_type', 'image')->whereIn('type', ['house', 'flat', 'commercial'])->shuffle()->take(5))
            ->unique('id')->take(9)->values();
        foreach ($featured as $i => $p) {
            DB::table('properties')->where('id', $p->id)->update(['is_featured' => true, 'featured_sort' => $i + 1]);
        }
        foreach ($published->sortByDesc(fn ($p) => ($p->thumbnail_type === 'video' ? 2 : 0) + ($p->is_featured ? 1 : 0))->values() as $i => $p) {
            DB::table('properties')->where('id', $p->id)->update(['website_sort' => $i + 1]);
        }
    }

    /** The audit trail entries created while seeding get the same date as the record they describe */
    protected function backdateActivity(): void
    {
        $models = ['Property', 'Client', 'Requirement', 'Inquiry', 'Lead', 'Booking', 'Rental', 'Expense', 'Building', 'Tenant', 'Lease', 'LandLease', 'ContactMessage'];
        foreach ($models as $base) {
            $table = (new ('App\\Models\\' . $base))->getTable();
            DB::statement("UPDATE activity_logs a JOIN `$table` t ON t.id = a.subject_id SET a.created_at = t.created_at WHERE a.subject_type = ?", [$base]);
        }
        foreach (['FollowUp' => 'follow_up_at', 'SiteVisit' => 'visit_at', 'Payment' => 'paid_at', 'Commission' => 'date', 'MaintenanceRecord' => 'date'] as $base => $col) {
            $table = (new ('App\\Models\\' . $base))->getTable();
            DB::statement("UPDATE activity_logs a JOIN `$table` t ON t.id = a.subject_id SET a.created_at = LEAST(t.`$col`, NOW()) WHERE a.subject_type = ?", [$base]);
            DB::statement("UPDATE `$table` SET created_at = LEAST(`$col`, NOW()), updated_at = LEAST(`$col`, NOW())");
        }
    }

    // ------------------------------------------------------------------ helpers
    protected function staffBy(string $username): User
    {
        return $this->staff->firstWhere('username', $username);
    }

    protected function mobile(?string $prefix = null): string
    {
        $prefix ??= ['013', '014', '015', '016', '017', '018', '019'][mt_rand(0, 6)];

        return $prefix . str_pad((string) (12345678 + (++$this->mobileSeq) * 7919 % 87000000), 8, '0', STR_PAD_LEFT);
    }

    /** Set created_at / updated_at without touching anything else */
    protected function stamp($model, $date): void
    {
        DB::table($model->getTable())->where('id', $model->id)->update(['created_at' => $date, 'updated_at' => $date]);
    }

    /** Copy a demo file to the public uploads disk; returns the stored path */
    protected function copy(string $from, string $to): string
    {
        $src = base_path(self::MEDIA . '/' . $from);
        if (! is_file($src)) throw new \RuntimeException("Demo media missing: $src");
        Storage::disk('uploads')->put($to, file_get_contents($src));

        return $to;
    }

    /** Round-robin through the demo photos of one folder so neighbouring properties look different */
    protected function next(string $set): string
    {
        if (empty($this->pools[$set])) {
            $files = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), glob(base_path(self::MEDIA . "/images/$set/*.jpg")));
            if ($set === 'office') $files = array_values(array_diff($files, ['office-06'])); // a team photo, not a property
            mt_srand(crc32($set) + count($this->pools));
            shuffle($files);
            $this->pools[$set] = $files;
        }

        return array_shift($this->pools[$set]);
    }

    protected function folderOf(string $img): string
    {
        return Str::before($img, '-');
    }

    /** A small generated PDF stored on the private disk, like an uploaded scan */
    protected function document(string $alias, $owner, string $title, array $lines, User $by): void
    {
        $path = "documents/$alias/{$owner->id}/" . Str::random(24) . '.pdf';
        $pdf = $this->pdf($title, array_merge($lines, ['', 'DEMO DOCUMENT - generated sample, not a real record.', 'Space Property Management']));
        Storage::disk('private')->put($path, $pdf);
        Document::create(['documentable_type' => $alias, 'documentable_id' => $owner->id, 'title' => $title, 'disk' => 'private', 'path' => $path,
            'original_name' => Str::slug($title) . '.pdf', 'mime' => 'application/pdf', 'size' => strlen($pdf), 'uploaded_by' => $by->id]);
    }

    protected function pdf(string $title, array $lines): string
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', '', $s));
        $stream = "BT /F1 20 Tf 60 770 Td (" . $esc($title) . ") Tj ET\n0.79 0.64 0.15 RG 2 w 60 755 m 535 755 l S\nBT /F1 12 Tf 60 725 Td 20 TL\n";
        foreach ($lines as $line) $stream .= '(' . $esc($line) . ") Tj T*\n";
        $stream .= "ET\n";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n$obj\nendobj\n";
        }
        $xref = strlen($out);
        $out .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) $out .= str_pad((string) $o, 10, '0', STR_PAD_LEFT) . " 00000 n \n";

        return $out . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
