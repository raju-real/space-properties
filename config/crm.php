<?php

/*
|--------------------------------------------------------------------------
| Space Property Management CRM - central configuration
|--------------------------------------------------------------------------
| Roles, default permissions and all option lists used by the CRM live here.
| Labels are English source strings; Bengali translations are in lang/bn.json.
| Role permissions can be changed at runtime by the Super Admin
| (Admin > Roles & Permissions); these values are only the defaults.
*/

return [

    'per_page' => 15,
    'per_page_options' => [10, 15, 25, 50, 100],

    'currency' => '৳',

    // Backup & Restore (read from .env here, so the app also works with `php artisan config:cache`)
    'backup_path' => env('BACKUP_PATH'),
    'backup_encryption_key' => env('BACKUP_ENCRYPTION_KEY', ''),

    'roles' => [
        'super_admin'         => 'Super Admin',
        'manager'             => 'Manager',
        'sales_executive'     => 'Sales Executive',
        'marketing_executive' => 'Marketing Executive',
        'land_executive'      => 'Land Executive',
        'property_manager'    => 'Property Manager',
        'accountant'          => 'Accountant',
    ],

    // Model / query cache (App\Support\QueryCache). Uses the normal Laravel cache, so CACHE_DRIVER in .env
    // decides where it is stored (file, database, redis, memcached...). It can also be switched off in Admin -> System -> Cache.
    'cache' => [
        'enabled' => env('CRM_QUERY_CACHE', true),
        'ttl' => (int) env('CRM_QUERY_CACHE_TTL', 21600), // seconds; entries are also refreshed on every change
    ],

    // Roles that can see every record (others see only records assigned to / created by them)
    'see_all_roles' => ['super_admin', 'manager', 'accountant'],

    // Who can open, upload and delete private property documents (plus the staff member the property is assigned to)
    'document_roles' => ['super_admin', 'manager'],

    // Roles allowed to delete (soft delete -> recycle bin)
    'delete_roles' => ['super_admin', 'manager'],

    'modules' => [
        'dashboard'    => 'Dashboard',
        'properties'   => 'Properties',
        'clients'      => 'Clients',
        'requirements' => 'Requirements',
        'inquiries'    => 'Inquiries',
        'leads'        => 'Leads',
        'messages'     => 'Website Messages',
        'followups'    => 'Follow-ups',
        'calendar'     => 'Activity Calendar',
        'site_visits'  => 'Site Visits',
        'bookings'     => 'Bookings & Sales',
        'accounts'     => 'Commission & Accounts',
        'rentals'      => 'Rentals',
        'buildings'    => 'Building Management',
        'lands'        => 'Land Management',
        'staff'        => 'Staff',
        'reports'      => 'Reports',
        'backups'      => 'Backup & Restore',
        'logs'         => 'Activity & Login Logs',
        'recycle'      => 'Recycle Bin',
        'settings'     => 'Settings',
    ],

    // Default role => modules. super_admin always has everything.
    'permissions' => [
        'manager'             => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'messages', 'followups', 'site_visits', 'bookings', 'accounts', 'rentals', 'buildings', 'lands', 'staff', 'reports', 'logs', 'recycle'],
        'sales_executive'     => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'messages', 'followups', 'site_visits', 'bookings'],
        'marketing_executive' => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'messages', 'followups'],
        'land_executive'      => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'followups', 'site_visits', 'lands'],
        'property_manager'    => ['dashboard', 'calendar', 'properties', 'clients', 'inquiries', 'followups', 'site_visits', 'rentals', 'buildings', 'lands'],
        'accountant'          => ['dashboard', 'calendar', 'bookings', 'accounts', 'rentals', 'buildings', 'lands', 'reports'],
    ],

    /*
     * Dropdown lists the admin can edit in Settings -> Dropdown Options (stored in lookup_options).
     * The lists below are only the first-install defaults. "used_in" = [table, column] that store the key.
     */
    'dynamic_lists' => [
        'property_types' => [
            'label' => 'Property Types', 'item' => 'Property Type', 'icon' => true, 'short_code' => true, // short_code: F-00012 style property ids
            'used_in' => [['properties', 'type'], ['requirements', 'property_type'], ['clients', 'preferred_property_type']],
        ],
        'property_purposes' => [
            'label' => 'Property Purposes', 'item' => 'Purpose',
            'used_in' => [['properties', 'purpose']],
        ],
        'building_charges' => [
            'label' => 'Building Charges', 'item' => 'Charge Type',
            // charges are stored as JSON {key: amount}: the third value tells usageCount() to look inside the JSON
            'used_in' => [['building_units', 'charges', 'json'], ['leases', 'charges', 'json'], ['unit_bills', 'charges', 'json']],
        ],
        'land_uses' => [
            'label' => 'Land Uses', 'item' => 'Land Use',
            'used_in' => [['land_leases', 'land_use']],
        ],
        'lead_priorities' => [
            'label' => 'Lead Priorities', 'item' => 'Priority', 'icon' => true,
            'used_in' => [['leads', 'priority']],
        ],
        'expense_categories' => [
            'label' => 'Expense Categories', 'item' => 'Expense Category',
            'used_in' => [['expenses', 'category']],
        ],
    ],

    'property_types' => [
        'land'       => 'Land',
        'flat'       => 'Flat',
        'house'      => 'House',
        'commercial' => 'Commercial',
    ],

    /*
     * Website text the Admin edits in Settings -> Website content. These are the defaults shown until it is edited
     * (translated with lang/bn.json). Testimonials: one per line, "Name | Role | Words".
     */
    'site_content' => [
        'about_title'    => 'Your trusted partner in property',
        'about_subtitle' => 'We help families and businesses buy, sell and rent land, flats, houses and commercial space across Dhaka, with honest advice and clear documents.',
        'about_body'     => '<p>Space Property Management is a full-service real estate company. We list only properties whose documents we have checked, we take buyers on guided site visits, and we stay with our clients until registration and handover.</p><p>Our team of sales, land and legal specialists knows every neighbourhood we work in, so you get a fair price and a safe deal, whether you are buying your first flat, selling ancestral land or renting out an office floor.</p>',
        'about_mission'  => 'To make every property deal simple, transparent and safe for our clients.',
        'about_vision'   => 'To be the most trusted property partner in Bangladesh.',
        'stat_years'     => '12',
        'stat_clients'   => '2500',
        'stat_deals'     => '850',
        'why_1_icon' => 'bi-shield-check', 'why_1_title' => 'Verified documents', 'why_1_text' => 'Every property is checked by our legal team before it is listed.',
        'why_2_icon' => 'bi-geo-alt',      'why_2_title' => 'Prime locations',    'why_2_text' => 'Hand-picked properties in the best areas of Dhaka and beyond.',
        'why_3_icon' => 'bi-people',       'why_3_title' => 'Dedicated team',     'why_3_text' => 'Friendly experts guide you from the first visit to registration.',
        'why_4_icon' => 'bi-cash-coin',    'why_4_title' => 'Fair prices',        'why_4_text' => 'Honest valuation and a clear commission, with no hidden costs.',
        'testimonials'   => "Tahmina Rahman | Bought a flat in Dhanmondi | The team showed us six flats in one weekend and handled every document. We moved in within a month.\nMahmudul Hasan | Sold land in Purbachal | They found a genuine buyer at a fair price and stayed with me until the registration was done.\nSabrina Haque | Rented an office in Gulshan | Quick, polite and honest. The office was exactly as shown in the photos and video.",
        'contact_intro'  => 'Have a question or looking for a property? Send us a message and our team will call you back.',
        'office_hours'   => 'Saturday to Thursday, 10:00 AM to 7:00 PM',
        'show_team'      => '1',
    ],

    // Website Contact Us page
    'message_statuses' => [
        'new'       => 'New',
        'read'      => 'Read',
        'converted' => 'Converted to lead',
        'closed'    => 'Closed',
    ],
    'contact_interests' => [
        'buy'      => 'Buy a property',
        'rent'     => 'Rent a property',
        'sell'     => 'Sell my property',
        'rent_out' => 'Rent out my property',
        'other'    => 'Something else',
    ],

    'lead_priorities' => [
        'high'   => 'High',
        'medium' => 'Medium',
        'low'    => 'Low',
    ],

    'property_purposes' => [
        'sale' => 'For Sale',
        'rent' => 'For Rent',
    ],

    'property_statuses' => [
        'available' => 'Available',
        'on_hold'   => 'On Hold',
        'sold'      => 'Sold',
        'rented'    => 'Rented',
    ],

    'size_units' => [
        'katha'   => 'Katha',
        'sqft'    => 'Sq. Ft.',
        'decimal' => 'Decimal',
        'bigha'   => 'Bigha',
    ],

    'facings' => [
        'north' => 'North', 'south' => 'South', 'east' => 'East', 'west' => 'West',
        'north_east' => 'North-East', 'north_west' => 'North-West',
        'south_east' => 'South-East', 'south_west' => 'South-West',
    ],

    'commission_types' => [
        'percent' => 'Percent (%)',
        'fixed'   => 'Fixed Amount',
    ],

    'client_types' => [
        'buyer'    => 'Buyer',
        'seller'   => 'Seller',
        'landlord' => 'Landlord',
        'tenant'   => 'Tenant',
    ],

    'sources' => [
        'whatsapp' => 'WhatsApp',
        'facebook' => 'Facebook',
        'phone'    => 'Phone',
        'website'  => 'Website',
        'referral' => 'Referral',
        'walk_in'  => 'Walk-in',
        'other'    => 'Other',
    ],

    'interest_statuses' => [
        'interested'     => 'Interested',
        'undecided'      => 'Undecided',
        'not_interested' => 'Not Interested',
    ],

    'requirement_purposes' => [
        'buy'  => 'Buy',
        'rent' => 'Rent',
    ],

    'requirement_statuses' => [
        'open'        => 'Open',
        'in_progress' => 'In Progress',
        'matched'     => 'Matched',
        'closed'      => 'Closed (Done)',
        'cancelled'   => 'Cancelled',
    ],

    'priorities' => [
        'low'    => 'Low',
        'normal' => 'Normal',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ],

    'lead_stages' => [
        'new'         => 'New Lead',
        'contacted'   => 'Contacted',
        'interested'  => 'Interested',
        'follow_up'   => 'Follow-up',
        'site_visit'  => 'Site Visit',
        'negotiation' => 'Negotiation',
        'booked'      => 'Booked',
        'sold'        => 'Sold',
        'lost'        => 'Lost Lead',
    ],

    'followup_methods' => [
        'call'     => 'Phone Call',
        'whatsapp' => 'WhatsApp',
        'meeting'  => 'Meeting',
        'sms'      => 'SMS',
        'email'    => 'Email',
        'visit'    => 'Visit',
    ],

    'followup_statuses' => [
        'pending'   => 'Pending',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'visit_statuses' => [
        'scheduled'   => 'Scheduled',
        'completed'   => 'Completed',
        'rescheduled' => 'Rescheduled',
        'no_show'     => 'No Show',
        'cancelled'   => 'Cancelled',
    ],

    'booking_statuses' => [
        'pending'   => 'Pending',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'sale_statuses' => [
        'in_progress' => 'In Progress',
        'sold'        => 'Sold (Final)',
        'cancelled'   => 'Cancelled',
    ],

    'payment_methods' => [
        'cash'   => 'Cash',
        'bank'   => 'Bank Transfer',
        'cheque' => 'Cheque',
        'bkash'  => 'bKash',
        'nagad'  => 'Nagad',
        'rocket' => 'Rocket',
        'other'  => 'Other',
    ],

    'payment_purposes' => [
        'advance'     => 'Advance',
        'booking'     => 'Booking Money',
        'installment' => 'Installment',
        'final'       => 'Final Payment',
        'other'       => 'Other',
    ],

    'commission_parties' => [
        'buyer'  => 'Buyer Commission',
        'seller' => 'Seller Commission',
        'staff'  => 'Staff Commission',
    ],

    'commission_statuses' => [
        'due'     => 'Due',
        'partial' => 'Partially Paid',
        'paid'    => 'Paid / Received',
    ],

    'expense_categories' => [
        'office_rent' => 'Office Rent',
        'salary'      => 'Salary',
        'marketing'   => 'Marketing / Ads',
        'transport'   => 'Transport',
        'utility'     => 'Utility Bills',
        'mobile'      => 'Mobile & Internet',
        'stationery'  => 'Stationery',
        'entertain'   => 'Entertainment',
        'legal'       => 'Legal / Documentation',
        'other'       => 'Other',
    ],

    // ---- Building Management ----
    // Monthly charges of a unit (first-install defaults; edit in Dropdown Options -> Building Charges)
    'building_charges' => [
        'rent'           => 'House Rent',
        'service_charge' => 'Service Charge',
        'gas'            => 'Gas Bill',
        'electricity'    => 'Electricity Bill',
        'water'          => 'Water Bill',
    ],

    'unit_types' => [
        'flat'    => 'Flat / Apartment',
        'room'    => 'Room / Sublet',
        'shop'    => 'Shop',
        'office'  => 'Office',
        'floor'   => 'Full Floor',
        'garage'  => 'Garage / Parking',
        'other'   => 'Other',
    ],

    'unit_statuses' => [
        'vacant'      => 'Vacant',
        'occupied'    => 'Occupied',
        'maintenance' => 'Under Maintenance',
    ],

    // Land Management: how often a land lease is billed (months per bill; custom = the number typed on the lease)
    'land_billing_cycles' => [
        'monthly'     => 'Monthly',
        'quarterly'   => 'Quarterly (every 3 months)',
        'half_yearly' => 'Half-yearly (every 6 months)',
        'yearly'      => 'Yearly',
        'custom'      => 'Every N months (custom)',
        'one_time'    => 'One time (whole term at once)',
    ],
    'land_cycle_months' => ['monthly' => 1, 'quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12],

    // first-install defaults of Dropdown Options -> Land Uses
    'land_uses' => [
        'agriculture'  => 'Agriculture / Farming',
        'shops'        => 'Shops / Market',
        'warehouse'    => 'Warehouse / Godown',
        'parking'      => 'Parking / Open yard',
        'fish_farming' => 'Fish farming (pond)',
        'brick_field'  => 'Brick field',
        'construction' => 'Construction / Project site',
        'advertising'  => 'Billboard / Advertising',
        'other'        => 'Other',
    ],

    'lease_statuses' => [
        'active' => 'Active',
        'ended'  => 'Ended',
    ],

    'bill_statuses' => [
        'due'     => 'Due',
        'partial' => 'Partly paid',
        'paid'    => 'Paid',
    ],

    'rental_statuses' => [
        'active' => 'Active (Occupied)',
        'ended'  => 'Ended',
    ],

    'maintenance_statuses' => [
        'pending'     => 'Pending',
        'in_progress' => 'In Progress',
        'done'        => 'Done',
    ],

    'upload' => [
        'photo_max_kb'    => 5120,
        'video_max_kb'    => 38912, // keep below PHP post_max_size (40M in XAMPP)
        'document_max_kb' => 10240,
    ],
    /*
    |--------------------------------------------------------------------------
    | Unique ids (never a numeric id in a URL, link, form value or JSON)
    |--------------------------------------------------------------------------
    | Request fields that carry a record key. Forms and links send the record's unique_id;
    | App\Http\Middleware\ResolveUniqueIds turns it into the numeric id for the controller.
    | A new foreign-key field must be added here (and its <option value> must be the unique_id).
    */
    'uid_fields' => [
        'property_id' => \App\Models\Property::class,
        'client_id' => \App\Models\Client::class,
        'requirement_id' => \App\Models\Requirement::class,
        'lead_id' => \App\Models\Lead::class,
        'booking_id' => \App\Models\Booking::class,
        'rental_id' => \App\Models\Rental::class,
        'backup_id' => \App\Models\Backup::class,
        'building_id' => \App\Models\Building::class,
        'unit_id' => \App\Models\BuildingUnit::class,
        'tenant_id' => \App\Models\Tenant::class,
        'lease_id' => \App\Models\Lease::class,
        'land_lease_id' => \App\Models\LandLease::class,
        'user_id' => \App\Models\User::class,
        'assigned_to' => \App\Models\User::class,
        'received_by' => \App\Models\User::class,
        'collected_by' => \App\Models\User::class,
        'staff' => \App\Models\User::class,
    ],
    // the same field name meaning another table on some routes (route name pattern => fields)
    'uid_route_fields' => [
        'admin.rentals.*' => ['tenant_id' => \App\Models\Client::class],
    ],
];
