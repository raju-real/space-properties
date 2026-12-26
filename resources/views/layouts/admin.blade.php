<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="session-ping" content="{{ route('admin.session.ping') }}" data-lifetime="{{ (int) config('session.lifetime') }}">
    <meta name="dup-url" content="{{ route('admin.lookup.duplicate') }}">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    <meta name="theme-color" content="#0f2a4a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>@yield('title', __('Dashboard')) · {{ setting('company_name') }}</title>
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" href="{{ asset('assets/img/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/icon-192.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/select2/select2-bootstrap-5-theme.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-datepicker/bootstrap-datepicker3.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=23">
    @stack('styles')
</head>
<body class="{{ optional(auth()->user())->sidebar_collapsed ? 'sidebar-collapsed' : '' }}">
@php
    $u = auth()->user();
    $fu = $alertFollowUpCount ?? 0;
    /*
     * Two-level menu: a group (first level) opens its related pages (second level).
     * Child keys: route, params, label, icon, module (string|array), match (route patterns), query (request values that must match).
     */
    $menu = [
        ['label' => __('Dashboard'), 'icon' => 'bi-grid-1x2', 'route' => 'admin.dashboard', 'module' => 'dashboard', 'match' => 'admin.dashboard'],
        ['label' => __('Activity Calendar'), 'icon' => 'bi-calendar3', 'route' => 'admin.calendar', 'module' => 'calendar', 'match' => 'admin.calendar'],
        ['label' => __('Properties'), 'icon' => 'bi-buildings', 'children' => [
            ['route' => 'admin.properties.index', 'label' => __('All Properties'), 'icon' => 'bi-list-ul', 'module' => 'properties', 'match' => ['admin.properties.index', 'admin.properties.show', 'admin.properties.edit']],
            ['route' => 'admin.properties.create', 'label' => __('Add Property'), 'icon' => 'bi-plus-circle', 'module' => 'properties', 'match' => 'admin.properties.create'],
            ['route' => 'admin.properties.index', 'params' => ['status' => 'available'], 'label' => __('Available'), 'icon' => 'bi-check2-circle', 'module' => 'properties', 'match' => '-'],
            ['route' => 'admin.website-order.index', 'label' => __('Website Order'), 'icon' => 'bi-sort-numeric-down', 'module' => 'properties', 'match' => 'admin.website-order.*', 'if' => $u->seesAllRecords()],
            ['route' => 'admin.options.index', 'params' => ['list' => 'property_types'], 'label' => __('Property Types'), 'icon' => 'bi-tags', 'module' => 'settings', 'match' => 'admin.options.*', 'query' => ['list' => ['property_types']]],
            ['route' => 'admin.options.index', 'params' => ['list' => 'property_purposes'], 'label' => __('Purposes'), 'icon' => 'bi-signpost-split', 'module' => 'settings', 'match' => 'admin.options.*', 'query' => ['list' => ['property_purposes']]],
            // Land Management: land leases, rent by billing cycle, collection and reports
            ['route' => 'admin.land-leases.index', 'label' => __('Land Leases'), 'icon' => 'bi-map', 'module' => 'lands', 'match' => 'admin.land-leases.*', 'section' => __('Land Management')],
            ['route' => 'admin.land-rent.index', 'label' => __('Land Rent Collection'), 'icon' => 'bi-cash-coin', 'module' => 'lands', 'match' => ['admin.land-rent.*', 'admin.land-bills.*', 'admin.land-receipts.*']],
            ['route' => 'admin.land-reports.dues', 'label' => __('Land Due Report'), 'icon' => 'bi-exclamation-diamond', 'module' => 'lands', 'match' => 'admin.land-reports.dues'],
            ['route' => 'admin.land-reports.collections', 'label' => __('Land Collection Report'), 'icon' => 'bi-journal-check', 'module' => 'lands', 'match' => 'admin.land-reports.collections'],
        ]],
        ['label' => __('Clients & Requirements'), 'icon' => 'bi-people', 'children' => [
            ['route' => 'admin.requirements.index', 'label' => __('Client Requirements'), 'icon' => 'bi-whatsapp', 'module' => 'requirements', 'match' => ['admin.requirements.index', 'admin.requirements.show', 'admin.requirements.edit']],
            ['route' => 'admin.requirements.create', 'label' => __('Add Requirement'), 'icon' => 'bi-plus-circle', 'module' => 'requirements', 'match' => 'admin.requirements.create'],
            ['route' => 'admin.clients.index', 'label' => __('Clients'), 'icon' => 'bi-person-lines-fill', 'module' => 'clients', 'match' => 'admin.clients.*'],
        ]],
        ['label' => __('Sales Pipeline'), 'icon' => 'bi-funnel', 'children' => [
            ['route' => 'admin.inquiries.index', 'label' => __('Inquiries'), 'icon' => 'bi-telephone-inbound', 'module' => 'inquiries', 'match' => 'admin.inquiries.*'],
            ['route' => 'admin.messages.index', 'label' => __('Website Messages'), 'icon' => 'bi-envelope', 'module' => 'messages', 'match' => 'admin.messages.*', 'badge' => $newMessageCount ?? 0],
            ['route' => 'admin.leads.index', 'label' => __('Leads'), 'icon' => 'bi-funnel', 'module' => 'leads', 'match' => ['admin.leads.index', 'admin.leads.create', 'admin.leads.show', 'admin.leads.edit']],
            ['route' => 'admin.leads.board', 'label' => __('Lead Board'), 'icon' => 'bi-kanban', 'module' => 'leads', 'match' => 'admin.leads.board'],
            ['route' => 'admin.follow-ups.index', 'label' => __('Follow-ups'), 'icon' => 'bi-alarm', 'module' => 'followups', 'match' => 'admin.follow-ups.*', 'badge' => $fu],
            ['route' => 'admin.site-visits.index', 'label' => __('Site Visits'), 'icon' => 'bi-geo-alt', 'module' => 'site_visits', 'match' => 'admin.site-visits.*'],
        ]],
        ['label' => __('Sales & Accounts'), 'icon' => 'bi-bank', 'children' => [
            ['route' => 'admin.bookings.index', 'label' => __('Bookings & Sales'), 'icon' => 'bi-journal-check', 'module' => ['bookings', 'accounts'], 'match' => 'admin.bookings.*'],
            ['route' => 'admin.payments.index', 'label' => __('Payments'), 'icon' => 'bi-receipt', 'module' => ['bookings', 'accounts'], 'match' => 'admin.payments.*'],
            ['route' => 'admin.commissions.index', 'label' => __('Commissions'), 'icon' => 'bi-percent', 'module' => 'accounts', 'match' => 'admin.commissions.*'],
            ['route' => 'admin.expenses.index', 'label' => __('Expenses'), 'icon' => 'bi-wallet2', 'module' => 'accounts', 'match' => 'admin.expenses.*'],
            ['route' => 'admin.accounts.index', 'label' => __('Accounts Overview'), 'icon' => 'bi-graph-up-arrow', 'module' => 'accounts', 'match' => 'admin.accounts.*'],
        ]],
        ['label' => __('Rentals'), 'icon' => 'bi-house-door', 'children' => [
            ['route' => 'admin.rentals.index', 'label' => __('Rental Agreements'), 'icon' => 'bi-file-earmark-text', 'module' => 'rentals', 'match' => 'admin.rentals.*', 'query' => ['tab' => [null, 'rentals']]],
            ['route' => 'admin.rentals.index', 'params' => ['tab' => 'properties'], 'label' => __('Rental Properties'), 'icon' => 'bi-house-check', 'module' => 'rentals', 'match' => 'admin.rentals.index', 'query' => ['tab' => ['properties']]],
            ['route' => 'admin.maintenance.index', 'label' => __('Maintenance'), 'icon' => 'bi-tools', 'module' => 'rentals', 'match' => 'admin.maintenance.*'],
        ]],
        ['label' => __('Building Management'), 'icon' => 'bi-building', 'children' => [
            ['route' => 'admin.buildings.index', 'label' => __('Buildings'), 'icon' => 'bi-buildings', 'module' => 'buildings', 'match' => ['admin.buildings.*']],
            ['route' => 'admin.units.index', 'label' => __('Units'), 'icon' => 'bi-door-open', 'module' => 'buildings', 'match' => 'admin.units.*'],
            ['route' => 'admin.tenants.index', 'label' => __('Tenants'), 'icon' => 'bi-person-vcard', 'module' => 'buildings', 'match' => 'admin.tenants.*'],
            ['route' => 'admin.leases.index', 'label' => __('Rent Agreements'), 'icon' => 'bi-file-earmark-text', 'module' => 'buildings', 'match' => 'admin.leases.*'],
            ['route' => 'admin.collection.index', 'label' => __('Monthly Collection'), 'icon' => 'bi-cash-coin', 'module' => 'buildings', 'match' => ['admin.collection.*', 'admin.bills.*']],
            ['route' => 'admin.building-reports.dues', 'label' => __('Due Report'), 'icon' => 'bi-exclamation-diamond', 'module' => 'buildings', 'match' => 'admin.building-reports.dues'],
            ['route' => 'admin.building-reports.collections', 'label' => __('Collection Report'), 'icon' => 'bi-journal-check', 'module' => 'buildings', 'match' => 'admin.building-reports.collections'],
            ['route' => 'admin.options.index', 'params' => ['list' => 'building_charges'], 'label' => __('Charge Types'), 'icon' => 'bi-list-check', 'module' => 'settings', 'match' => 'admin.options.*', 'query' => ['list' => ['building_charges']]],
        ]],
        ['label' => __('Reports'), 'icon' => 'bi-bar-chart-line', 'route' => 'admin.reports.index', 'module' => 'reports', 'match' => 'admin.reports.*'],
        ['label' => __('Staff & Security'), 'icon' => 'bi-person-badge', 'children' => [
            ['route' => 'admin.staff.index', 'label' => __('Staff'), 'icon' => 'bi-people', 'module' => 'staff', 'match' => 'admin.staff.*'],
            ['route' => 'admin.logs.logins', 'label' => __('Login History'), 'icon' => 'bi-box-arrow-in-right', 'module' => 'logs', 'match' => 'admin.logs.logins'],
            ['route' => 'admin.logs.activity', 'label' => __('Activity Log'), 'icon' => 'bi-activity', 'module' => 'logs', 'match' => 'admin.logs.activity'],
        ]],
        ['label' => __('System'), 'icon' => 'bi-gear', 'children' => [
            ['route' => 'admin.settings.index', 'label' => __('Site Information'), 'icon' => 'bi-info-circle', 'module' => 'settings', 'match' => 'admin.settings.*'],
            ['route' => 'admin.settings.index', 'hash' => '#website', 'label' => __('Website Header'), 'icon' => 'bi-image', 'module' => 'settings', 'match' => '-'],
            ['route' => 'admin.options.index', 'params' => ['list' => 'expense_categories'], 'label' => __('Dropdown Options'), 'icon' => 'bi-ui-checks', 'module' => 'settings', 'match' => 'admin.options.*', 'query' => ['list' => [null, 'expense_categories']]],
            ['route' => 'admin.settings.index', 'hash' => '#permissions', 'label' => __('Role Permissions'), 'icon' => 'bi-shield-lock', 'module' => 'settings', 'match' => '-'],
            ['route' => 'admin.cache.index', 'label' => __('Data Cache'), 'icon' => 'bi-lightning-charge', 'module' => 'settings', 'match' => 'admin.cache.*'],
            ['route' => 'admin.backups.index', 'label' => __('Backup & Restore'), 'icon' => 'bi-shield-check', 'module' => 'backups', 'match' => 'admin.backups.*'],
            ['route' => 'admin.recycle.index', 'label' => __('Recycle Bin'), 'icon' => 'bi-recycle', 'module' => 'recycle', 'match' => 'admin.recycle.*'],
        ]],
    ];
    $can = fn ($m) => collect((array) $m)->contains(fn ($x) => $u->canAccess($x));
    $isActive = function ($item) {
        if (! request()->routeIs(...(array) $item['match'])) return false;
        foreach ($item['query'] ?? [] as $k => $allowed) {
            if (! in_array(request()->query($k), $allowed, true)) return false;
        }
        return true;
    };
    // keep only what this role may open; drop empty groups
    $visible = [];
    foreach ($menu as $item) {
        if (isset($item['children'])) {
            $item['children'] = array_values(array_filter($item['children'], fn ($c) => $can($c['module']) && ($c['if'] ?? true)));
            if (! $item['children']) continue;
            foreach ($item['children'] as &$c) $c['active'] = $isActive($c);
            unset($c);
            $item['active'] = collect($item['children'])->contains('active', true);
            $item['badge'] = collect($item['children'])->sum(fn ($c) => $c['badge'] ?? 0);
        } else {
            if (! $can($item['module'])) continue;
            $item['active'] = $isActive($item);
        }
        $visible[] = $item;
    }
    $logo = setting('company_logo');

    // ---- "Back" button for add / edit / detail pages -------------------------------------
    // List pages remember their URL (filters, page no.) so Back returns to the same list.
    $routeName = (string) optional(request()->route())->getName();
    if (request()->isMethod('GET') && str_ends_with($routeName, '.index')) {
        session()->put('list_url.' . $routeName, request()->fullUrl());
    }
    $backUrl = null;
    if (preg_match('/^(admin\.[\w.-]+)\.(create|edit|show|receipt)$/', $routeName, $m)) {
        $base = $m[1];
        $param = request()->route()->parameters() ? collect(request()->route()->parameters())->first() : null;
        if ($m[2] === 'edit' && $param && \Illuminate\Support\Facades\Route::has($base . '.show')) {
            $backUrl = route($base . '.show', $param);
        } elseif (\Illuminate\Support\Facades\Route::has($base . '.index')) {
            $backUrl = session('list_url.' . $base . '.index', route($base . '.index'));
        }
    } elseif ($routeName === 'admin.options.index') {
        $backUrl = in_array(request()->query('list'), ['property_types', 'property_purposes'], true)
            ? session('list_url.admin.properties.index', route('admin.properties.index'))
            : route('admin.settings.index');
    }
    $backUrl = request()->query('back') && str_starts_with((string) request()->query('back'), url('/')) ? request()->query('back') : $backUrl;
@endphp

<aside class="app-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="brand">
        @if($logo)
            <img src="{{ asset('uploads/' . $logo) }}" alt="logo">
        @else
            <span class="brand-mark">SP</span>
        @endif
        <span>
            <span class="name d-block">{{ setting('company_name') }}</span>
            <span class="tag">CRM · {{ __('Property Management') }}</span>
        </span>
    </a>
    <nav class="side-nav">
        @foreach($visible as $gi => $item)
            @if(isset($item['children']))
                <div class="nav-group {{ $item['active'] ? 'open' : '' }}" data-flyout>
                    <button type="button" class="nav-link nav-group-toggle {{ $item['active'] ? 'active-parent' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#navg{{ $gi }}" aria-expanded="{{ $item['active'] ? 'true' : 'false' }}">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                        @if($item['badge'] > 0)<span class="badge bg-danger rounded-pill group-badge">{{ $item['badge'] }}</span>@endif
                        <i class="bi bi-chevron-down caret"></i>
                    </button>
                    <div class="collapse submenu {{ $item['active'] ? 'show' : '' }}" id="navg{{ $gi }}" data-bs-parent=".side-nav">
                        <div class="flyout-title">{{ $item['label'] }}</div>
                        @foreach($item['children'] as $c)
                            @if(! empty($c['section']))<div class="submenu-section">{{ $c['section'] }}</div>@endif
                            <a href="{{ route($c['route'], $c['params'] ?? []) }}{{ $c['hash'] ?? '' }}" class="nav-link {{ $c['active'] ? 'active' : '' }}">
                                <i class="bi {{ $c['icon'] }}"></i><span>{{ $c['label'] }}</span>
                                @if(! empty($c['badge']))<span class="badge bg-danger rounded-pill">{{ $c['badge'] }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @else
                <a href="{{ route($item['route']) }}" class="nav-link {{ $item['active'] ? 'active' : '' }}" data-tip="{{ $item['label'] }}">
                    <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>
</aside>
<div class="sidebar-backdrop"></div>

<div class="app-main">
    <header class="app-header">
        <button class="btn btn-light btn-icon d-lg-none" data-toggle-sidebar aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
        <button type="button" class="btn btn-light btn-icon d-none d-lg-inline-flex sidebar-collapse-btn" data-collapse-sidebar="{{ route('admin.profile.sidebar') }}" title="{{ __('Collapse / expand menu') }}" aria-label="{{ __('Collapse / expand menu') }}"><i class="bi bi-layout-sidebar-inset fs-5"></i></button>
        <form class="search d-none d-md-block" action="{{ route('admin.search') }}">
            <i class="bi bi-search"></i>
            <input type="search" name="q" class="form-control" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="{{ __('Search property ID, client name, mobile...') }}">
        </form>
        {{-- Quick options: the daily essentials, one click away --}}
        @php
            $quickAdd = array_filter([
                $u->canAccess('requirements') ? ['admin.requirements.create', 'bi-whatsapp', __('Client Requirement')] : null,
                $u->canAccess('followups') ? ['admin.follow-ups.create', 'bi-alarm', __('New Follow-up')] : null,
                $u->canAccess('site_visits') ? ['admin.site-visits.create', 'bi-geo-alt', __('Book Site Visit')] : null,
                $u->canAccess('inquiries') ? ['admin.inquiries.create', 'bi-telephone-inbound', __('Log Inquiry')] : null,
                $u->canAccess('properties') ? ['admin.properties.create', 'bi-buildings', __('Add Property')] : null,
                $u->canAccess('clients') ? ['admin.clients.create', 'bi-person-plus', __('Add Client')] : null,
                $u->canAccess('bookings') ? ['admin.bookings.create', 'bi-journal-check', __('New Booking')] : null,
            ]);
        @endphp
        <div class="quick-actions d-none d-lg-flex">
            @if($u->canAccess('followups'))
                <a href="{{ route('admin.follow-ups.index', ['tab' => 'today']) }}" class="btn btn-qa {{ request()->routeIs('admin.follow-ups.index') ? 'active' : '' }}" title="{{ __("Today's follow-ups") }}" data-bs-toggle="tooltip" data-bs-placement="bottom">
                    <i class="bi bi-alarm"></i><span class="qa-label">{{ __('Follow-ups') }}</span>
                    @if(($alertFollowUpCount ?? 0) > 0)<span class="badge rounded-pill bg-danger qa-badge">{{ $alertFollowUpCount }}</span>@endif
                </a>
            @endif
            @if($u->canAccess('calendar'))
                <a href="{{ route('admin.calendar') }}" class="btn btn-qa" title="{{ __('Activity Calendar') }}" data-bs-toggle="tooltip" data-bs-placement="bottom">
                    <i class="bi bi-calendar3"></i><span class="qa-label">{{ __('Calendar') }}</span></a>
            @endif
            @if($u->canAccess('requirements'))
                <a href="{{ route('admin.requirements.create') }}" class="btn btn-qa" title="{{ __('Add a requirement received on WhatsApp') }}" data-bs-toggle="tooltip" data-bs-placement="bottom">
                    <i class="bi bi-whatsapp"></i><span class="qa-label">{{ __('Requirement') }}</span></a>
            @endif
            @if($u->canAccess('messages'))
                <div class="dropdown hover-dropdown profile-dropdown notif-dropdown msg-dropdown">
                    <button type="button" class="btn btn-qa {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Contact Messages') }}" data-no-tip>
                        <i class="bi {{ ($newMessageCount ?? 0) > 0 ? 'bi-envelope-paper' : 'bi-envelope' }}"></i><span class="qa-label">{{ __('Contact Messages') }}</span>
                        @if(($newMessageCount ?? 0) > 0)<span class="badge rounded-pill bg-danger qa-badge">{{ $newMessageCount }}</span>@endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <div class="dropdown-header d-flex align-items-center justify-content-between">
                            <span>{{ __('Contact Messages') }}</span>
                            @if(($newMessageCount ?? 0) > 0)<span class="notif-count">{{ __(':count unread', ['count' => $newMessageCount]) }}</span>@endif
                        </div>
                        <div class="notif-sub">{{ __('Latest unread messages from the website') }}</div>
                        <div class="notif-list">
                            @forelse($alertMessages ?? [] as $m)
                                <a href="{{ route('admin.messages.show', $m) }}" class="dropdown-item notif-item">
                                    <span class="notif-icon msg-avatar">{{ mb_strtoupper(mb_substr(trim($m->name), 0, 1)) }}</span>
                                    <span class="notif-body">
                                        <span class="d-flex justify-content-between gap-2">
                                            <span class="fw-600 text-truncate">{{ $m->name }}</span>
                                            <span class="notif-time">{{ $m->created_at->diffForHumans(null, true) }}</span>
                                        </span>
                                        <span class="notif-note">@if($m->interest)<span class="msg-interest">{{ $m->interestLabel() }}</span>@endif{{ $m->subject ?: \Illuminate\Support\Str::limit($m->message, 60) }}</span>
                                    </span>
                                </a>
                            @empty
                                <div class="notif-empty"><i class="bi bi-envelope-check"></i>{{ __('No unread messages.') }}</div>
                            @endforelse
                        </div>
                        <a href="{{ route('admin.messages.index') }}" class="dropdown-item notif-all">{{ __('View all messages') }}<i class="bi bi-arrow-right ms-1"></i></a>
                    </div>
                </div>
            @endif
            <a href="{{ route('site.home') }}" target="_blank" rel="noopener" class="btn btn-qa" title="{{ __('View Website') }}" data-bs-toggle="tooltip" data-bs-placement="bottom">
                <i class="bi bi-globe2"></i><span class="qa-label">{{ __('Website') }}</span></a>
            @if($quickAdd)
                <div class="dropdown hover-dropdown">
                    <button class="btn btn-primary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Quick add') }}" data-no-tip><i class="bi bi-plus-lg"></i><span class="qa-label">{{ __('Quick add') }}</span><i class="bi bi-chevron-down qa-caret"></i></button>
                    <ul class="dropdown-menu">
                        <li><h6 class="dropdown-header">{{ __('Quick add') }}</h6></li>
                        @foreach($quickAdd as [$r, $icon, $label])
                            <li><a class="dropdown-item" href="{{ route($r) }}"><i class="bi {{ $icon }} me-2 text-gold"></i>{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a href="{{ route('admin.search') }}" title="{{ __('Search') }}" aria-label="{{ __('Search') }}" class="btn btn-light btn-icon d-md-none search-icon-btn"><i class="bi bi-search"></i></a>
            @if($u->canAccess('calendar'))<a href="{{ route('admin.calendar') }}" class="btn btn-light btn-icon d-lg-none" title="{{ __('Activity Calendar') }}"><i class="bi bi-calendar3"></i></a>@endif
            <a href="{{ route('site.home') }}" target="_blank" rel="noopener" class="btn btn-light btn-icon d-lg-none" title="{{ __('View Website') }}"><i class="bi bi-globe2"></i></a>
            @if($u->canAccess('messages'))
                <a href="{{ route('admin.messages.index') }}" class="btn btn-light btn-icon position-relative d-lg-none" title="{{ __('Contact Messages') }}"><i class="bi bi-envelope"></i>
                    @if(($newMessageCount ?? 0) > 0)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">{{ $newMessageCount }}</span>@endif
                </a>
            @endif
            <div class="dropdown hover-dropdown profile-dropdown lang-dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 py-1 px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}" data-no-tip>
                    <span class="lang-mark"><i class="bi bi-translate"></i></span>
                    <span class="d-none d-xxl-block small fw-600">{{ app()->getLocale() === 'bn' ? 'বাংলা' : 'English' }}</span>
                    <i class="bi bi-chevron-down qa-caret d-none d-sm-inline"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">{{ __('Language') }}</h6></li>
                    @foreach(['en' => ['English', 'EN'], 'bn' => ['বাংলা', 'বাং']] as $code => [$name, $short])
                        <li><a class="dropdown-item d-flex align-items-center {{ app()->getLocale() === $code ? 'active' : '' }}" href="{{ route('lang.switch', $code) }}">
                            <span class="lang-code me-2">{{ $short }}</span>{{ $name }}
                            @if(app()->getLocale() === $code)<i class="bi bi-check-lg ms-auto text-gold"></i>@endif
                        </a></li>
                    @endforeach
                </ul>
            </div>
            @if($u->canAccess('followups'))
            <div class="dropdown hover-dropdown profile-dropdown notif-dropdown">
                <button class="btn btn-light btn-icon position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Follow-up alerts') }}" data-no-tip>
                    <i class="bi bi-bell"></i>
                    @if(($alertFollowUpCount ?? 0) > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:.6rem">{{ $alertFollowUpCount }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <div class="dropdown-header d-flex align-items-center justify-content-between">
                        <span>{{ __('Follow-up alerts') }}</span>
                        @if(($alertFollowUpCount ?? 0) > 0)<span class="notif-count">{{ $alertFollowUpCount }}</span>@endif
                    </div>
                    <div class="notif-sub">{{ __('Pending follow-ups (today & overdue)') }}</div>
                    <div class="notif-list">
                        @forelse($alertFollowUps ?? [] as $f)
                            <a href="{{ route('admin.follow-ups.index', ['tab' => $f->isOverdue() ? 'overdue' : 'today']) }}" class="dropdown-item notif-item">
                                <span class="notif-icon {{ $f->isOverdue() ? 'late' : '' }}"><i class="bi {{ $f->isOverdue() ? 'bi-exclamation-circle' : 'bi-alarm' }}"></i></span>
                                <span class="notif-body">
                                    <span class="d-flex justify-content-between gap-2">
                                        <span class="fw-600 text-truncate">{{ optional($f->client)->name }}</span>
                                        <span class="notif-time {{ $f->isOverdue() ? 'text-danger' : '' }}">{{ $f->follow_up_at->format('d M, h:i A') }}</span>
                                    </span>
                                    <span class="notif-note">{{ $f->note }}</span>
                                </span>
                            </a>
                        @empty
                            <div class="notif-empty"><i class="bi bi-check2-circle"></i>{{ __('No pending follow-ups. Great job!') }}</div>
                        @endforelse
                    </div>
                    <a href="{{ route('admin.follow-ups.index') }}" class="dropdown-item notif-all">{{ __('View all') }}<i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
            @endif
            <div class="dropdown hover-dropdown profile-dropdown">
                <button class="btn btn-light d-flex align-items-center gap-2 py-1 px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('My Profile') }}" data-no-tip>
                    @if($u->photoUrl())<img src="{{ $u->photoUrl() }}" class="avatar" style="width:30px;height:30px" alt="">@else<span class="avatar" style="width:30px;height:30px;font-size:.75rem">{{ $u->initials() }}</span>@endif
                    <span class="d-none d-sm-block text-start lh-1">
                        <span class="d-block small fw-600">{{ $u->name }}</span>
                        <span class="small-xs text-muted">{{ $u->roleLabel() }}</span>
                    </span>
                    <i class="bi bi-chevron-down qa-caret d-none d-sm-inline"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">{{ __('My Account') }}</h6></li>
                    <li><a class="dropdown-item {{ request()->routeIs('admin.profile') ? 'active' : '' }}" href="{{ route('admin.profile') }}"><i class="bi bi-person-circle me-2 text-gold"></i>{{ __('My Profile') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="dropdown-item item-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Logout') }}</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <main class="app-content">
        @if($backUrl)
            <div class="back-bar"><a href="{{ $backUrl }}" class="btn btn-sm btn-back"><i class="bi bi-arrow-left me-1"></i>{{ __('Back') }}</a></div>
        @endif
        @include('partials.alerts')
        @yield('content')
    </main>
    <footer class="app-footer d-flex justify-content-between">
        <span>© {{ date('Y') }} {{ setting('company_name') }}</span>
        <span>{{ __('Logged in as') }} {{ $u->username }} · {{ now()->format('d M Y, h:i A') }}</span>
    </footer>
</div>

{{-- App-like bottom navigation for phones --}}
<nav class="bottom-nav">
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-grid-1x2"></i>{{ __('Home') }}</a>
    @if($u->canAccess('properties'))
        <a href="{{ route('admin.properties.index') }}" class="{{ request()->routeIs('admin.properties.*') ? 'active' : '' }}"><i class="bi bi-buildings"></i>{{ __('Properties') }}</a>
    @endif
    @if($u->canAccess('requirements'))
        <a href="{{ route('admin.requirements.create') }}" class="fab"><i class="bi bi-plus-lg"></i>{{ __('Requirement') }}</a>
    @endif
    @if($u->canAccess('followups'))
        <a href="{{ route('admin.follow-ups.index') }}" class="{{ request()->routeIs('admin.follow-ups.*') ? 'active' : '' }}"><i class="bi bi-alarm"></i>{{ __('Follow-ups') }}@if(($alertFollowUpCount ?? 0) > 0)<span class="dot">{{ $alertFollowUpCount }}</span>@endif</a>
    @endif
    <a href="#" data-toggle-sidebar><i class="bi bi-list"></i>{{ __('Menu') }}</a>
</nav>

@if($u->canAccess('settings'))
{{-- quick add for dynamic dropdowns (partials.quick-add opens it) --}}
<div class="modal fade" id="quickAddModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="quickAddForm" action="{{ route('admin.options.store') }}" novalidate>
            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-plus-circle text-gold me-2"></i><span data-qa-title>{{ __('Add new') }}</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button></div>
            <div class="modal-body row g-3">
                <input type="hidden" name="list">
                <div class="col-12"><label class="form-label" for="qa_en">{{ __('Name (English)') }} <span class="req">*</span></label>
                    <input type="text" name="label_en" id="qa_en" class="form-control" maxlength="100" required placeholder="{{ __('e.g. Duplex') }}"><div class="invalid-feedback"></div></div>
                <div class="col-12"><label class="form-label" for="qa_bn">{{ __('Name (Bengali)') }}</label>
                    <input type="text" name="label_bn" id="qa_bn" class="form-control" maxlength="100" placeholder="{{ __('e.g. ডুপ্লেক্স') }}"><div class="invalid-feedback"></div></div>
                <div class="col-12" data-qa-short><label class="form-label" for="qa_short">{{ __('Short code') }}</label>
                    <input type="text" name="short_code" id="qa_short" class="form-control" maxlength="5" style="text-transform:uppercase" placeholder="{{ __('e.g. F') }}">
                    <div class="form-text">{{ __('Used in property IDs, e.g. F-00012. Leave blank to use the first letter.') }}</div><div class="invalid-feedback"></div></div>
                <div class="col-12" data-qa-icon><label class="form-label" for="qa_icon">{{ __('Icon') }}</label>
                    <div class="input-group"><span class="input-group-text"><i class="bi bi-house" data-qa-preview></i></span>
                        <input type="text" name="icon" id="qa_icon" class="form-control" value="bi-house" placeholder="bi-house" maxlength="50"></div>
                    <div class="form-text">{{ __('Any Bootstrap icon name, e.g. bi-building, bi-shop, bi-tree') }}</div><div class="invalid-feedback"></div></div>
                <div class="col-12 small text-muted"><i class="bi bi-info-circle me-1"></i>{{ __('The new value is selected in the form and is available everywhere at once.') }}</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('Add') }}</button>
            </div>
        </form>
    </div>
</div>
@endif
<script>
    window.SPM_LANG = {!! json_encode([
        'active' => __('Active'), 'inactive' => __('Inactive'), 'search' => __('Type to search...'),
        'dupFound' => __('Possible duplicate client:'), 'lostReason' => __('Reason for losing this lead?'),
        'locale' => app()->getLocale(), 'select' => __('-- Select --'), 'more' => __('Show more'), 'saving' => __('Saving...'), 'currency' => config('crm.currency'), 'required' => __('This field is required.'), 'qaAdded' => __('Added and selected.'), 'qaExisting' => __('This option already exists; it has been selected.'), 'pickDate' => __('Select date'), 'pickMonth' => __('Select month'), 'time' => __('Time'), 'paragraph' => __('Paragraph'), 'heading' => __('Heading'), 'subHeading' => __('Sub heading'),
        'editorUrl' => asset('assets/vendor/ckeditor5/ckeditor.js'), 'editorLangUrl' => asset('assets/vendor/ckeditor5/translations/bn.js'),
    ]) !!};
</script>
<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('assets/vendor/select2/select2.min.js') }}"></script>
<script src="{{ asset('assets/vendor/bootstrap-datepicker/bootstrap-datepicker.min.js') }}"></script>
@if(app()->getLocale() === 'bn')
<script src="{{ asset('assets/vendor/select2/bn.js') }}"></script>
<script src="{{ asset('assets/vendor/bootstrap-datepicker/locales/bootstrap-datepicker.bn.min.js') }}"></script>
@endif
@stack('scripts-before')
<script src="{{ asset('assets/js/app.js') }}?v=17"></script>
@include('partials.form-scripts')
@stack('scripts')
</body>
</html>
