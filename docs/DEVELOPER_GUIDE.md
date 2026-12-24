# Developer Guide

This guide is for any developer who maintains or extends the CRM. The stack is **Laravel 9.52, PHP 8.1, MySQL/MariaDB, Blade, Bootstrap 5.3, jQuery 3.7, Select2 4.1, Bootstrap Datepicker 1.10, CKEditor 5 (classic build 41, GPL), HTMLPurifier 4 and Chart.js 4**. There is no Node build step: all CSS and JS are plain files in `assets/`, and all vendor libraries are stored locally in `assets/vendor/`.

## Layout

The **project root is the web root**. There is no `public/` folder: `index.php` sits at the root, `path.public` is bound to `base_path()` in `AppServiceProvider`, and `.htaccess` denies access to every private folder.

| Path | Purpose |
|---|---|
| `config/crm.php` | **All business option lists**: roles, modules, default permissions, property types and statuses, lead stages, sources, payment methods, expense categories and so on. To add a new option, add it here and add its Bengali label to `lang/bn.json`. |
| `app/helpers.php` | `money()` (Bangladeshi lakh grouping, ৳), `opts()`, `setting()`, `dt()`, `badge()`, `status_color()`, `human_size()`, `sort_link()` |
| `app/Models/Concerns/` | `HasCode` (auto IDs such as PRP-00001), `LogsActivity` (activity log on create/update/delete/restore), `VisibleToUser` (record-level visibility), `Labels` |
| `app/Http/Middleware/` | `CheckModule` (`module:xyz` route middleware), `EnsureUserIsActive`, `SetLocale` |
| `app/Http/Controllers/Admin/` | One controller per module. The base `Controller` provides `perPage()`, `applySort()`, `ensureCanDelete()`, `ensureVisible()` and `staffOptions()`. |
| `app/Http/Controllers/Site/SiteController.php` | Public website and website inquiries |
| `app/Services/BackupService.php` | Backup engine in pure PHP: PDO SQL dump, ZipArchive, AES-256-CBC + HMAC streaming encryption, verify, restore, retention, schedules, off-site copy |
| `app/Console/Commands/` | `crm:backup`, `crm:restore` |
| `resources/views/layouts/{admin,site}.blade.php` | The two layouts. The admin sidebar menu is filtered by `canAccess()`. |
| `resources/views/partials/` | Reusable `field`, `client-select`, `property-select`, `pagination`, `delete`, `empty` and `filter-actions` partials |
| `lang/bn.json` | Bengali translations. Source strings are English and used as keys. |
| `uploads/` | Public property photos and videos (PHP execution is blocked) |
| `storage/app/private/` | Private property documents, served only through an authenticated route |
| `backups/` | Backup files (web access denied) |
| `tools/decrypt-backup.php` | Standalone emergency decryptor |

## Access control

1. **Module access:** `User::canAccess($module)` uses the role→modules matrix. The defaults are in `config/crm.php`; the Super Admin's overrides are stored in `settings.role_permissions`.
2. **Record visibility:** roles listed in `crm.see_all_roles` see every record. All other roles see only records where `assigned_to` or `created_by` is their user ID. This uses the `VisibleToUser` scope and `ensureVisible()`.
3. **Property documents:** only the roles in `crm.document_roles` (Super Admin, Manager) and the staff member in the property's `assigned_to` can list, download, upload or delete them (`Property::canViewDocuments()`). Documents are stored on the private disk and served only through `PropertyController::downloadMedia`.
4. **Deleting:** only the roles in `crm.delete_roles` can delete. All deletes are soft deletes and go to the recycle bin; permanent delete is for the Super Admin only.

## Conventions

- Every list page uses `->paginate($this->perPage())->withQueryString()`, has a search box and filters with `data-auto-filter`, and sorts with `sort_link()`.
- Tables use the `table-mobile` class, and each `<td>` has a `data-label`, so tables turn into cards on phones.
- Wrap UI strings in `__('English text')`. Do not use translation keys that match a file in `lang/en/` (such as `Pagination`, `Validation`, `Auth` or `Passwords`), because those return arrays.
- New models with business data should use `SoftDeletes`, `LogsActivity` and, if they need an ID, `HasCode`. Add them to `RecycleBinController::TYPES`.

## Dynamic dropdowns, forms and rich text

- **Dropdown options** (System → Dropdown Options) are stored in the `lookup_options` table. They cover property types, property purposes and expense categories. `LookupOption::applyToConfig()` runs at boot and fills `config('crm.<list>')` (active options) and `config('crm.<list>_all')` (all options). Use `opts('property_types')` for dropdowns and `opt_label($list, $key)` to display a stored key. Validate with the `_all` list so old records keep a deactivated value. To make another list dynamic, add it to `crm.dynamic_lists` and seed it in a migration.
- **Select2** is applied automatically to every `select.form-select`. Add `data-no-select2` to opt out. `data-remote="url"` gives an AJAX search that expects `[{id, text}]` from the URL. `data-icons` with `data-icon` on each option shows an icon. Selects inside tables are skipped.
- **Datepicker:** every `input[type=date|datetime-local|month]` is turned into a Bootstrap Datepicker automatically. A hidden input keeps the ISO value, so controllers need no changes. Add `data-native` to keep the browser picker.
- **Placeholders:** `partials/field` writes `Enter :label` or `Select :label` when no placeholder is given. Number fields show `0`.
- **Rich text:** add `'editor' => true` (basic) or `'editor' => 'full'` to a textarea in `partials/field` to load CKEditor 5. It is loaded only on pages that need it. Clean the value with `rich_text()` before storing it, and print it with `{!! rich_text($value) !!}`. HTMLPurifier removes scripts, event handlers and unsafe links. Use `plain_text()` for meta tags, CSV and WhatsApp text.
- **Quick add:** `'quick' => true` (together with `'list'`) on a `partials/field` select, or `@include('partials.quick-add', ['list' => ..., 'target' => '#id'])` beside a custom label, shows a **+** to users with the `settings` module. It opens `#quickAddModal` (layout), which posts to `admin.options.store`. With `Accept: application/json`, that route returns `{id, key, label, icon}`, or the existing option when the same English name already exists. The JS adds the option to every select with the same name and selects it in the clicked one.
- **Tables:** there are no card-style mobile tables. `assets/js/app.js` (`rtInit`/`rtLayout`) hides the right-most columns that do not fit and adds a **+** toggle that shows them in a child row below. The first column and the action column always stay. Use `data-rt-keep` (never hide), `data-rt-priority="n"` (a higher number is hidden later) on a `<th>`, or `data-rt-off` on the table. Call `spmTables(root)` after inserting a table by AJAX.
- **Sidebar collapse:** `users.sidebar_collapsed` (PATCH `admin.profile.sidebar`) adds `body.sidebar-collapsed`. At 992px and wider, the bar is 76px wide. Groups (`[data-flyout]`) show their submenu as a fixed fly-out on hover or focus, and single links show their `data-tip` label.
- **Menu:** the two-level sidebar is defined in `resources/views/layouts/admin.blade.php` (`$menu`). Each child has a `module`, so it appears only for roles that can open it. The Back button is automatic for `*.create`, `*.edit`, `*.show` and `*.receipt` routes, and returns to the last list URL, with its filters.

## Data cache (model / query cache)

Every model except `Setting` uses the `CachesQueries` trait (`app/Models/Concerns/CachesQueries.php`). The trait swaps in `App\Support\CachedQueryBuilder`, so **every SELECT made through a model** is served from Laravel's `Cache` facade. That includes lists, pagination counts, `withCount`, eager loads, `pluck` and the dashboard figures.

- **Driver independent:** the cache only uses `Cache::get/put/forever`. To move the cache to Redis, Memcached or the database, change `CACHE_DRIVER` in `.env`. For the database driver, run `php artisan cache:table && php artisan migrate` once. No code changes are needed.
- **Correctness:** each table has a version token (`qc:v:<table>`). A cached result's key contains its SQL, its bindings and the versions of every table it reads. `App\Observers\ModelCacheObserver` (registered in `AppServiceProvider` for every model with the trait) gives a table a new version on saved, deleted, restored and force-deleted. The builder does the same for bulk `insert/update/delete/upsert/truncate`, which do not fire model events.
- **Not cached:** reads inside a DB transaction, `lockForUpdate()`, `inRandomOrder()`, queries bound to "right now" timestamps, and `exists()`. Raw `DB::table()` queries are also not cached; uniqueness validation uses these, so it is always fresh.
- **Settings:** `config/crm.php` → `cache.enabled` (`CRM_QUERY_CACHE`) and `cache.ttl` (`CRM_QUERY_CACHE_TTL`, default 6 hours). The Admin can switch the cache off, refresh one table, refresh everything or clear the whole store in **System → Data Cache**. Use Refresh after editing data directly in phpMyAdmin.
- **File driver housekeeping:** expired cache files are removed once a day (dashboard visit) or with **Remove expired files**. A restore runs `Cache::flush()`.
- **New code:** a new model gets caching by adding `use \App\Models\Concerns\CachesQueries;`. If you write to a table with `DB::table()`, call `\App\Support\QueryCache::bump('table_name')` afterwards.

## Property photos and videos

`property_media` holds photos and videos (public `uploads` disk) and documents (private disk). `sort` sets the order, and the first photo is the cover (`Property::coverPhoto`). The manager partial `admin/properties/_media.blade.php` has no `<form>`, so it also works inside the edit form. Tiles can be dragged: `PATCH admin/properties/{property}/media-order` (`type`, `ids` = all of that type, in order). It also calls `PATCH admin/media/{media}` (`move=first|left|right`, `caption`) and `DELETE admin/media/{media}` with JSON. `video_url` accepts several links, one per line. `PropertyMedia::videoKind()` returns `file`, `youtube`, `facebook` or `link`. `embedUrl()` gives a youtube-nocookie or Facebook plugin player URL. The website page (`site/show`) has the slideshow, the full-screen viewer (`#pgLightbox`, keyboard and swipe) and the video section. Cards use `withCount(['photos','videos'])`.

## Drag & drop ordering

`window.spmSortable(list, {item, grid, onEnd(ids, el)})` in `assets/js/app.js` is a small pointer-events sorter: no library, and it works with mouse, pen and touch. With a mouse, the whole item drags (not its inputs or buttons). With touch, only `[data-drag-handle]` drags, so the page still scrolls. It is used by the photo/video manager and by **Properties → Website Order** (`Admin\WebsiteOrderController`, routes `admin.website-order.*`, Admin/Manager only).

That page saves `properties.website_sort` (1..n) with one `CASE` update. `Property::scopeWebsiteOrder()` puts unarranged (NULL) rows first, ordered featured first and then newest, and arranged rows after them by `website_sort`. The site list (default sort) uses it. The **Featured** tab (`?list=featured`) saves `properties.featured_sort` in the same way. `scopeFeaturedOrder()` puts unarranged rows first (newest first), then the arranged order. The home page shows the first `WebsiteOrderController::HOME_FEATURED` (6). Un-featuring a property clears its `featured_sort` (`Property::booted`). `PATCH website-order/{property}/featured` toggles the star. Reset sets all values back to NULL.

## Activity calendar

`Admin\CalendarController` builds one month (Sunday to Saturday grid) from follow-ups, site visits, bookings, sales, payments, rentals (start and expiry), rent received, maintenance, expenses and inquiries. Each kind is shown only if the role can open its module (`kinds()`), and the page itself needs the `calendar` module in the role permission matrix. Staff who do not see all records only see their own items. Managers can filter by staff member or "Only mine". Clicking a day opens a modal grouped by kind. `?date=Y-m-d` pre-fills new follow-ups and site visits.

## Common commands

```
php artisan migrate                       # apply schema changes
php artisan db:seed --class=DemoSeeder    # demo data (training only)
php artisan crm:backup [database|full|csv] [--offsite]
php artisan crm:restore --list | <file> [--no-files]
php artisan optimize:clear                # after config/route changes
```

On this XAMPP machine, run PHP 8.1 explicitly with `W:\xampp_8_1_10\php\php.exe`, because the `php` on PATH may be an older version.

## Database

There are 25 tables, created by the migrations in `database/migrations/2026_01_01_*`:
- `properties`, `property_media`
- `clients`, `requirements`, `inquiries`, `leads`, `follow_ups`, `site_visits`
- `bookings`, `payments`, `commissions`, `expenses`
- `rentals`, `rent_payments`, `maintenance_records`
- `users`, `login_histories`, `activity_logs`, `settings`
- `backups`, `backup_tests`
- Laravel's own tables

Use **Export SQL** on the Backup page for a full `.sql` dump.

## Security status and the pending framework upgrade

`composer audit` reports **39 advisories in `laravel/framework` (37) and `nesbot/carbon` (2)**. They are fixed only in Laravel 12.77+ (or 13.46+) and Carbon 3.15.2+. Laravel 12 needs **PHP 8.2 or newer**, but this server runs PHP 8.1.10. Laravel 9.52.24 is the last Laravel 9 release, and Laravel 10 (the newest version for PHP 8.1) is still affected. The upgrade was postponed on purpose. Until it is done, these measures are in place:

- **Uploads cannot run code:** `uploads/.htaccess` turns off PHP and denies script and HTML files. `PropertyController::storeMedia()` also writes only whitelisted extensions, even if validation were bypassed.
- **`App\Http\Middleware\RejectHostileInput`** (global) refuses numbers with huge exponents (numeric/decimal rule DoS), input nested deeper than 5 levels, more than 2,000 fields, and empty, over-long or invalid-UTF-8 array keys (distinct/wildcard rule bypasses).
- **Trusted proxies:** none are trusted (`TrustProxies::$proxies` is empty), so `X-Forwarded-*` header attacks do not apply. Keep it that way unless the CRM is put behind a known proxy.
- **Not used by the CRM:** broadcasting (JSONP), Sanctum/API tokens (removed, together with the abandoned `fruitcake/laravel-cors`; Laravel's own `HandleCors` is used), Blade components, signed URLs, `Rule::exists`/`Rule::unique` with `where()`, `isoFormat()` and `CarbonInterval::fromString()` with user input. Avoid adding these before the upgrade.
- **`APP_DEBUG=false`:** errors show the friendly error page and are written to `storage/logs/laravel.log`. Set it to `true` only temporarily while debugging.

**Upgrade path when ready:**
1. Install XAMPP with PHP 8.3 (or 8.2) next to the current one.
2. Copy the project and database.
3. Raise `composer.json` to `"php": "^8.2"`, `laravel/framework: ^12.0`, `laravel/tinker: ^2.10`, `nunomaduro/collision: ^8.1`, `phpunit/phpunit: ^11.0`, `spatie/laravel-ignition: ^2.4`.
4. Follow the official 10, 11 and 12 upgrade guides. The main items are model `$dates` → `$casts`, `DB::raw()` values via `->getValue()`, and `Illuminate\Http\Middleware\HandleCors`, which is already in use.
5. Run `composer update`, `php artisan migrate` and `composer audit`.
6. Test every page.
7. Remove `RejectHostileInput` once the audit is clean.

## Handover checklist

- [ ] Source code folder, including `.env`, handed to the company
- [ ] Super Admin password changed by the company
- [ ] `BACKUP_ENCRYPTION_KEY` stored safely by the company
- [ ] Automatic backup task installed; first backup verified
- [ ] External/off-site backup folder configured and tested
- [ ] First restore test done and recorded
- [ ] Staff accounts created and staff trained with USER_GUIDE.md
- [ ] No paid services or subscriptions activated without Admin approval
