<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/listings', [SiteController::class, 'index'])->name('site.properties');
Route::get('/listings/{code}', [SiteController::class, 'show'])->name('site.property');
Route::post('/listings/{code}/inquiry', [SiteController::class, 'inquiry'])->middleware('throttle:10,1')->name('site.inquiry');
Route::get('/about-us', [SiteController::class, 'about'])->name('site.about');
Route::get('/contact-us', [SiteController::class, 'contact'])->name('site.contact');
Route::post('/contact-us', [SiteController::class, 'sendMessage'])->middleware('throttle:5,1')->name('site.contact.send');
Route::get('/language/{locale}', LanguageController::class)->name('lang.switch');

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Admin panel (CRM)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {

    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [Admin\DashboardController::class, 'search'])->name('search');
    Route::get('/calendar', [Admin\CalendarController::class, 'index'])->middleware('module:calendar')->name('calendar');

    // My profile / password
    Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/sidebar', [Admin\ProfileController::class, 'sidebar'])->name('profile.sidebar');
    // keeps the session alive while someone is working on a page and hands the page a fresh form token (app.js)
    Route::get('/session/ping', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))->name('session.ping');

    // Quick lookups used by select boxes (clients / properties)
    Route::get('/lookup/clients', [Admin\LookupController::class, 'clients'])->name('lookup.clients');
    Route::get('/lookup/properties', [Admin\LookupController::class, 'properties'])->name('lookup.properties');
    Route::get('/lookup/duplicate-client', [Admin\LookupController::class, 'duplicateClient'])->name('lookup.duplicate');

    // Properties
    Route::middleware('module:properties')->group(function () {
        Route::patch('properties/{property}/toggle', [Admin\PropertyController::class, 'toggleActive'])->name('properties.toggle');
        Route::patch('properties/{property}/status', [Admin\PropertyController::class, 'updateStatus'])->name('properties.status');
        Route::post('properties/{property}/media', [Admin\PropertyController::class, 'uploadMedia'])->name('properties.media.store');
        Route::patch('properties/{property}/media-order', [Admin\PropertyController::class, 'orderMedia'])->name('properties.media.order');
        Route::get('website-order', [Admin\WebsiteOrderController::class, 'index'])->name('website-order.index');
        Route::patch('website-order', [Admin\WebsiteOrderController::class, 'update'])->name('website-order.update');
        Route::delete('website-order', [Admin\WebsiteOrderController::class, 'reset'])->name('website-order.reset');
        Route::patch('website-order/{property}/featured', [Admin\WebsiteOrderController::class, 'featured'])->name('website-order.featured');
        Route::delete('media/{media}', [Admin\PropertyController::class, 'deleteMedia'])->name('media.destroy');
        Route::patch('media/{media}', [Admin\PropertyController::class, 'updateMedia'])->name('media.update');
        Route::get('media/{media}/download', [Admin\PropertyController::class, 'downloadMedia'])->name('media.download');
        Route::resource('properties', Admin\PropertyController::class);
    });

    // Clients
    Route::resource('clients', Admin\ClientController::class)->middleware('module:clients');

    // Requirements (manual WhatsApp / phone requirements)
    Route::middleware('module:requirements')->group(function () {
        Route::patch('requirements/{requirement}/status', [Admin\RequirementController::class, 'updateStatus'])->name('requirements.status');
        Route::post('requirements/{requirement}/suggest', [Admin\RequirementController::class, 'suggest'])->name('requirements.suggest');
        Route::resource('requirements', Admin\RequirementController::class);
    });

    // Inquiries
    Route::resource('inquiries', Admin\InquiryController::class)->middleware('module:inquiries');

    // Leads
    // Website Contact Us messages
    Route::middleware('module:messages')->group(function () {
        Route::post('messages/{message}/convert', [Admin\ContactMessageController::class, 'convert'])->name('messages.convert');
        Route::resource('messages', Admin\ContactMessageController::class)->only(['index', 'show', 'update', 'destroy']);
    });
    Route::middleware('module:leads')->group(function () {
        Route::get('leads-board', [Admin\LeadController::class, 'board'])->name('leads.board');
        Route::patch('leads/{lead}/stage', [Admin\LeadController::class, 'updateStage'])->name('leads.stage');
        Route::resource('leads', Admin\LeadController::class);
    });

    // Follow-ups
    Route::middleware('module:followups')->group(function () {
        Route::patch('follow-ups/{follow_up}/complete', [Admin\FollowUpController::class, 'complete'])->name('follow-ups.complete');
        Route::resource('follow-ups', Admin\FollowUpController::class)->except(['show']);
    });

    // Site visits
    Route::resource('site-visits', Admin\SiteVisitController::class)->except(['show'])->middleware('module:site_visits');

    // Bookings, payments & receipts
    Route::middleware('module:bookings,accounts')->group(function () {
        Route::resource('bookings', Admin\BookingController::class);
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments', [Admin\PaymentController::class, 'store'])->name('payments.store');
        Route::get('payments/{payment}/receipt', [Admin\PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::delete('payments/{payment}', [Admin\PaymentController::class, 'destroy'])->name('payments.destroy');
    });

    // Commission & accounts
    Route::middleware('module:accounts')->group(function () {
        Route::get('accounts', [Admin\AccountController::class, 'index'])->name('accounts.index');
        Route::resource('commissions', Admin\CommissionController::class)->except(['show', 'create']);
        Route::resource('expenses', Admin\ExpenseController::class)->except(['show', 'create']);
    });

    // Rentals
    Route::middleware('module:rentals')->group(function () {
        Route::post('rentals/{rental}/payments', [Admin\RentalController::class, 'storePayment'])->name('rentals.payments.store');
        Route::delete('rent-payments/{rentPayment}', [Admin\RentalController::class, 'destroyPayment'])->name('rentals.payments.destroy');
        Route::patch('rentals/{rental}/end', [Admin\RentalController::class, 'end'])->name('rentals.end');
        Route::resource('rentals', Admin\RentalController::class);
        Route::resource('maintenance', Admin\MaintenanceController::class)->except(['show', 'create'])
            ->parameters(['maintenance' => 'maintenance']);
    });

    // Staff
    // Building Management: buildings, units, tenants, agreements, monthly collection, reports
    Route::middleware('module:buildings')->group(function () {
        Route::get('building-units', [Admin\BuildingUnitController::class, 'index'])->name('units.index');
        Route::get('building-units/create', [Admin\BuildingUnitController::class, 'create'])->name('units.create');
        Route::post('building-units', [Admin\BuildingUnitController::class, 'store'])->name('units.store');
        Route::get('building-units/{unit}/edit', [Admin\BuildingUnitController::class, 'edit'])->name('units.edit');
        Route::put('building-units/{unit}', [Admin\BuildingUnitController::class, 'update'])->name('units.update');
        Route::delete('building-units/{unit}', [Admin\BuildingUnitController::class, 'destroy'])->name('units.destroy');
        Route::resource('buildings', Admin\BuildingController::class);
        Route::resource('tenants', Admin\TenantController::class);
        Route::get('agreements/template', [Admin\LeaseController::class, 'template'])->name('leases.template');
        Route::put('agreements/template', [Admin\LeaseController::class, 'saveTemplate'])->name('leases.template.save');
        Route::patch('agreements/{lease}/end', [Admin\LeaseController::class, 'end'])->name('leases.end');
        Route::get('agreements/{lease}/print', [Admin\LeaseController::class, 'print'])->name('leases.print');
        Route::resource('agreements', Admin\LeaseController::class)->names('leases')->parameters(['agreements' => 'lease']);
        Route::get('rent-collection', [Admin\RentCollectionController::class, 'index'])->name('collection.index');
        Route::post('rent-collection/generate', [Admin\RentCollectionController::class, 'generate'])->name('collection.generate');
        Route::post('rent-collection/collect', [Admin\RentCollectionController::class, 'collect'])->name('collection.collect');
        Route::get('money-receipts/{receipt}', [Admin\RentCollectionController::class, 'receipt'])->name('collection.receipt');
        Route::delete('money-receipts/{receipt}', [Admin\RentCollectionController::class, 'destroyReceipt'])->name('collection.receipt.destroy');
        Route::put('unit-bills/{bill}', [Admin\RentCollectionController::class, 'updateBill'])->name('bills.update');
        Route::delete('unit-bills/{bill}', [Admin\RentCollectionController::class, 'destroyBill'])->name('bills.destroy');
        Route::get('unit-bills/{bill}/print', [Admin\RentCollectionController::class, 'printBill'])->name('bills.print');
        Route::get('building-reports/dues', [Admin\BuildingReportController::class, 'dues'])->name('building-reports.dues');
        Route::get('building-reports/collections', [Admin\BuildingReportController::class, 'collections'])->name('building-reports.collections');
    });
    // Land Management: land leases (monthly / quarterly / half-yearly / yearly / N months / one time), rent collection, reports
    Route::middleware('module:lands')->group(function () {
        Route::get('land-leases/template', [Admin\LandLeaseController::class, 'template'])->name('land-leases.template');
        Route::put('land-leases/template', [Admin\LandLeaseController::class, 'saveTemplate'])->name('land-leases.template.save');
        Route::patch('land-leases/{land_lease}/end', [Admin\LandLeaseController::class, 'end'])->name('land-leases.end');
        Route::get('land-leases/{land_lease}/print', [Admin\LandLeaseController::class, 'print'])->name('land-leases.print');
        Route::resource('land-leases', Admin\LandLeaseController::class);
        Route::get('land-rent', [Admin\LandCollectionController::class, 'index'])->name('land-rent.index');
        Route::post('land-rent/generate', [Admin\LandCollectionController::class, 'generate'])->name('land-rent.generate');
        Route::post('land-rent/collect', [Admin\LandCollectionController::class, 'collect'])->name('land-rent.collect');
        Route::get('land-receipts/{receipt}', [Admin\LandCollectionController::class, 'receipt'])->name('land-receipts.show');
        Route::delete('land-receipts/{receipt}', [Admin\LandCollectionController::class, 'destroyReceipt'])->name('land-receipts.destroy');
        Route::put('land-bills/{bill}', [Admin\LandCollectionController::class, 'updateBill'])->name('land-bills.update');
        Route::delete('land-bills/{bill}', [Admin\LandCollectionController::class, 'destroyBill'])->name('land-bills.destroy');
        Route::get('land-bills/{bill}/print', [Admin\LandCollectionController::class, 'printBill'])->name('land-bills.print');
        Route::get('land-reports/dues', [Admin\LandReportController::class, 'dues'])->name('land-reports.dues');
        Route::get('land-reports/collections', [Admin\LandReportController::class, 'collections'])->name('land-reports.collections');
    });
    // Titled documents of tenants, agreements, buildings and properties: DocumentController checks access per owner
    Route::post('documents', [Admin\DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}', [Admin\DocumentController::class, 'download'])->name('documents.download');
    Route::patch('documents/{document}', [Admin\DocumentController::class, 'update'])->name('documents.update');
    Route::delete('documents/{document}', [Admin\DocumentController::class, 'destroy'])->name('documents.destroy');
    Route::middleware('module:staff')->group(function () {
        Route::patch('staff/{staff}/toggle', [Admin\StaffController::class, 'toggle'])->name('staff.toggle');
        Route::resource('staff', Admin\StaffController::class)->parameters(['staff' => 'staff']);
    });

    // Reports
    Route::middleware('module:reports')->group(function () {
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/{type}', [Admin\ReportController::class, 'show'])->name('reports.show');
    });

    // Logs
    Route::middleware('module:logs')->group(function () {
        Route::get('activity-logs', [Admin\LogController::class, 'activity'])->name('logs.activity');
        Route::get('login-history', [Admin\LogController::class, 'logins'])->name('logs.logins');
    });

    // Recycle bin (deleted data recovery)
    Route::middleware('module:recycle')->group(function () {
        Route::get('recycle-bin', [Admin\RecycleBinController::class, 'index'])->name('recycle.index');
        Route::post('recycle-bin/{type}/{id}/restore', [Admin\RecycleBinController::class, 'restore'])->name('recycle.restore');
        Route::delete('recycle-bin/{type}/{id}', [Admin\RecycleBinController::class, 'destroy'])->name('recycle.destroy');
    });

    // Backup & restore
    Route::middleware('module:backups')->group(function () {
        Route::get('backups', [Admin\BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [Admin\BackupController::class, 'store'])->name('backups.store');
        Route::post('backups/upload', [Admin\BackupController::class, 'upload'])->name('backups.upload');
        Route::get('backups/{backup}/download', [Admin\BackupController::class, 'download'])->name('backups.download');
        Route::post('backups/{backup}/restore', [Admin\BackupController::class, 'restore'])->name('backups.restore');
        Route::post('backups/{backup}/verify', [Admin\BackupController::class, 'verify'])->name('backups.verify');
        Route::post('backups/{backup}/offsite', [Admin\BackupController::class, 'offsite'])->name('backups.offsite');
        Route::delete('backups/{backup}', [Admin\BackupController::class, 'destroy'])->name('backups.destroy');
        Route::put('backup-settings', [Admin\BackupController::class, 'settings'])->name('backups.settings');
        Route::post('backup-tests', [Admin\BackupController::class, 'storeTest'])->name('backups.tests.store');
        Route::get('database-export', [Admin\BackupController::class, 'exportSql'])->name('backups.export');
    });

    // Settings & role permissions
    Route::middleware('module:settings')->group(function () {
        Route::get('settings', [Admin\SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::put('settings/permissions', [Admin\SettingController::class, 'permissions'])->name('settings.permissions');
        Route::put('settings/website', [Admin\SettingController::class, 'website'])->name('settings.website');
        Route::put('settings/content', [Admin\SettingController::class, 'content'])->name('settings.content');

        // Admin-editable dropdown lists
        Route::get('dropdown-options', [Admin\LookupOptionController::class, 'index'])->name('options.index');
        Route::post('dropdown-options', [Admin\LookupOptionController::class, 'store'])->name('options.store');
        Route::put('dropdown-options/{option}', [Admin\LookupOptionController::class, 'update'])->name('options.update');
        Route::patch('dropdown-options/{option}/toggle', [Admin\LookupOptionController::class, 'toggle'])->name('options.toggle');
        Route::delete('dropdown-options/{option}', [Admin\LookupOptionController::class, 'destroy'])->name('options.destroy');

        // Data cache: status, refresh one table / everything, clear, on-off
        Route::get('system-cache', [Admin\CacheController::class, 'index'])->name('cache.index');
        Route::post('system-cache/refresh', [Admin\CacheController::class, 'refresh'])->name('cache.refresh');
        Route::post('system-cache/clear', [Admin\CacheController::class, 'clear'])->name('cache.clear');
        Route::post('system-cache/prune', [Admin\CacheController::class, 'prune'])->name('cache.prune');
        Route::patch('system-cache/toggle', [Admin\CacheController::class, 'toggle'])->name('cache.toggle');
    });
});
