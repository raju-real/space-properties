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
        'followups'    => 'Follow-ups',
        'calendar'     => 'Activity Calendar',
        'site_visits'  => 'Site Visits',
        'bookings'     => 'Bookings & Sales',
        'accounts'     => 'Commission & Accounts',
        'rentals'      => 'Rentals',
        'staff'        => 'Staff',
        'reports'      => 'Reports',
        'backups'      => 'Backup & Restore',
        'logs'         => 'Activity & Login Logs',
        'recycle'      => 'Recycle Bin',
        'settings'     => 'Settings',
    ],

    // Default role => modules. super_admin always has everything.
    'permissions' => [
        'manager'             => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'followups', 'site_visits', 'bookings', 'accounts', 'rentals', 'staff', 'reports', 'logs', 'recycle'],
        'sales_executive'     => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'followups', 'site_visits', 'bookings'],
        'marketing_executive' => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'leads', 'followups'],
        'land_executive'      => ['dashboard', 'calendar', 'properties', 'clients', 'requirements', 'inquiries', 'followups', 'site_visits'],
        'property_manager'    => ['dashboard', 'calendar', 'properties', 'clients', 'inquiries', 'followups', 'site_visits', 'rentals'],
        'accountant'          => ['dashboard', 'calendar', 'bookings', 'accounts', 'rentals', 'reports'],
    ],

    /*
     * Dropdown lists the admin can edit in Settings -> Dropdown Options (stored in lookup_options).
     * The lists below are only the first-install defaults. "used_in" = [table, column] that store the key.
     */
    'dynamic_lists' => [
        'property_types' => [
            'label' => 'Property Types', 'item' => 'Property Type', 'icon' => true,
            'used_in' => [['properties', 'type'], ['requirements', 'property_type'], ['clients', 'preferred_property_type']],
        ],
        'property_purposes' => [
            'label' => 'Property Purposes', 'item' => 'Purpose',
            'used_in' => [['properties', 'purpose']],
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
];
