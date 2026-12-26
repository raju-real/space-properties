# Developer Guide

This guide is for any developer who maintains or extends the CRM. The stack is **Laravel 9.52, PHP 8.1, MySQL/MariaDB, Blade, Bootstrap 5.3, jQuery 3.7, Select2 4.1, Bootstrap Datepicker 1.10, CKEditor 5 (classic build 41, GPL), HTMLPurifier 4 and Chart.js 4**. There is no Node build step: all CSS and JS are plain files in `assets/`, and all vendor libraries are stored locally in `assets/vendor/`.

## Layout

The **project root is the web root**. There is no `public/` folder: `index.php` sits at the root, `path.public` is bound to `base_path()` in `AppServiceProvider`, and `.htaccess` denies access to every private folder.

| Path | Purpose |
|---|---|
| `config/crm.php` | **All business option lists**: roles, modules, default permissions, property types and statuses, lead stages, sources, payment methods, expense categories and so on. To add a new option, add it here and add its Bengali label to `lang/bn.json`. |
| `app/helpers.php` | `money()` (Bangladeshi lakh grouping, ৳), `opts()`, `setting()`, `dt()`, `badge()`, `status_color()`, `human_size()`, `sort_link()` |
| `app/Models/Concerns/` | `HasCode` (auto IDs such as CLT-00001; a model may define `autoCode()`, as Property does for F-00001), `LogsActivity` (activity log on create/update/delete/restore), `VisibleToUser` (record-level visibility), `Labels` |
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

### Property thumbnail and documents

- **Thumbnail:** `properties.thumbnail` (a path on the public `uploads` disk) and `thumbnail_type` (`image` or `video`).
  - It is required on create, and on update while the property has none (`PropertyController::thumbnailRules`). It is saved by `saveThumbnail()`, which deletes the old file.
  - Show it with `@include('partials.property-thumb', ['p' => $p, 'class' => 'thumb'])`. Pass `'play' => true` to autoplay muted (website cards) or `'controls' => true`.
  - `coverUrl()` is the image fallback: the image thumbnail, else the first photo, else a placeholder. Use it only where a picture is required. Never write `<img src="{{ $p->coverUrl() }}">` for a property, because a video thumbnail would be lost.
  - The website gallery (`site/show`) builds `$slides` with the thumbnail first. The full-screen viewer is for image slides only.
- **Documents:** property documents are titled `Document` rows (`documents` table, `documentable_type = 'property'`, files under `storage/app/private/documents/property/{id}`).
  - They are uploaded through the "add more" rows (`partials.doc-rows`, `HandlesDocuments`) in the property form, or through `partials.documents` on the property page.
  - `DocumentController` checks access per owner: property documents need `Property::canViewDocuments()`; tenant, agreement and building documents need the `buildings` module. Its routes are outside the buildings module group for that reason.
  - Title suggestions: `Property::documentTitles()`.
- **Permanent delete:** a property's `forceDeleting` hook removes the thumbnail, photos, videos and documents with their files.
- **Blade note:** do not mix the inline `@php(...)` form with a later `@php ... @endphp` block in the same view. Blade then treats everything between them as PHP.

### Property IDs and lead priority

- **Property ID (`properties.code`):** built by `Property::autoCode()` from the short code of the property type (`lookup_options.short_code`, read with `opt_code('property_types', $key)`) and the record number. The Admin may type another value: it is uppercased, `[A-Z0-9-]`, and unique across all properties including archived ones. A blank value is rebuilt. A type change rebuilds it when it was still automatic (`hasAutoCode()`).
  - **In the form:** each type option carries `data-code`. The ID input has `data-code-from="#f_type"`, `data-code-number` (the property id, or `Property::nextId()` on create) and `data-last-auto`. `app.js` fills `<code>-<number>` on type change unless the admin typed their own value.
  - On create, the filled value is also sent as `code_auto`. If `code` still equals it, the server treats it as blank, so the `created` hook uses the real id and a wrong guess cannot clash.
  - The quick-add JSON returns `short_code`, so a type added on the spot fills the ID too. Lists with `'short_code' => true` in `crm.dynamic_lists` show a short-code field; a blank one gets a free code (`freeShortCode()`). `/listings/PRP-n` redirects (301) to the new ID.
- **Lead priority (`leads.priority`):** a dynamic list, `lead_priorities`. Filter with `?priority=key`. Badge: `@include('partials.priority', ['key' => $lead->priority])`; colour follows the option's position.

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

## Building Management

Module key `buildings` (role permission matrix; by default Super Admin, Manager, Property Manager and Accountant). Migration `2026_01_05_000001_create_building_management_tables.php`.

- **Tables:**
  - `buildings` (BLD-, optional `property_id` link to a CRM property)
  - `building_units` (unique name per building; `status` is vacant / occupied / maintenance, and occupied is set only by agreements)
  - `tenants` (TNT-; separate from CRM clients; NID is unique)
  - `leases` (AGR-, "Rent Agreements"; `terms` is HTML with `[tokens]`)
  - `unit_bills` (INV-; one row per agreement per month, `month` = `Y-m`, unique `(lease_id, month)`)
  - `rent_collections` (one row per bill paid; the rows of one payment share `receipt_no` MR-000001)
  - `documents` (polymorphic, morph map `Document::OWNERS` = tenant / lease / building, stored on the private disk under `documents/{type}/{id}`)
- **Charges:** units, agreements and bills keep `charges` as JSON `{key: amount}` plus a stored total (`total_rent` or `amount`), which can differ from the sum because the user can type over it. The keys come from the dynamic list `building_charges`; `rent` is a system option. The usage count reads the JSON with `JSON_EXTRACT` (`crm.dynamic_lists.*.used_in` with a third element `'json'`). Shared code: the `Models\Concerns\HasCharges` trait, the `partials/charges.blade.php` view, and `window.spmCharges(box)` in app.js, which auto-totals, detects a hand-typed total and provides `.fill(charges, total)`.
- **Billing (`App\Services\BuildingBilling`):**
  - `generate()` creates the missing bills of a month. It is allowed up to next month only.
  - `collect()` runs inside a transaction with `lockForUpdate`. It spreads the payment over the oldest unpaid bills first and never above the total due. The receipt number is the last one plus 1, read under the lock.
  - `deleteReceipt()` reverses a receipt.
  - `summary()` returns the month cards.
  - `UnitBill::refreshPaid()` recomputes `paid` and `status` from the collections.
  - Advance payment for future months is not supported. Create next month's bill first; it can be made up to one month ahead.
- **Controllers:** `BuildingController`, `BuildingUnitController`, `TenantController`, `LeaseController` (also end, print and template; the default template is the setting `lease_terms_template`), `RentCollectionController` (month page, bills, collect, receipts, bill print), `BuildingReportController` (dues and collections, with `?export=print|csv` through the `Concerns\ExportsReport` trait), and `DocumentController` (upload, inline view or `?download=1`, rename, delete). The "add more" upload rows use the `Concerns\HandlesDocuments` trait and `partials/doc-rows.blade.php`.
- **Integrations:**
  - The recycle bin has buildings, building_units, tenants and leases. Restoring a running agreement re-occupies its unit, or refuses if the unit is taken. A permanent delete cascades in the database, and `forceDeleting` hooks remove the document files.
  - The dashboard has a card (`admin/buildings/_dashboard.blade.php`).
  - Global search covers tenants and buildings.
  - The property page shows linked buildings.

## Land Management

Module key `lands` (by default Super Admin, Manager, Land Executive, Property Manager and Accountant). Menu: a "Land Management" section inside the Properties group (`'section'` key of a menu child, rendered as `.submenu-section`). Migration `2026_01_10_000001_create_land_management_tables.php`.

- **Tables:**
  - `land_leases` (LL-): `property_id`, `client_id` (the lessee is a CRM client), `portion`, `land_area`, `land_use` (dynamic list `land_uses`), `billing_cycle` (monthly / quarterly / half_yearly / yearly / custom / one_time), `cycle_months` (custom only), `rent_amount` (per period), `increment_percent` + `increment_years`, deposit, advance, `due_days`, `notice_months`, `terms` (HTML with `[tokens]`), status / `ended_on`.
  - `land_bills` (LB-): one row per lease per period, `period_start` / `period_end`, unique `(land_lease_id, period_start)`, `due_date = period_start + due_days`.
  - `land_collections`: one row per bill paid; the rows of one payment share `receipt_no` LR-000001.
- **Period maths (`LandLease`):** `monthsPerPeriod()` (null = one time), `periodStarts($upto)`, `periodRange($start)` (a period is cut at the expiry / end date), `amountFor($start)` (rent with the increase steps, pro-rated when the last period is short), `currentRent()`, `nextPeriodStart()`. `scopeWithDues($all)` adds `due_sum` (and `overdue_sum`, `open_count`, `oldest_due`) as sub-selects, because Laravel 9's `withSum` cannot sum `amount - paid`.
- **Billing (`App\Services\LandBilling`):** `missing()` / `missingCount()` list periods that have started without a bill; `generate()` / `generateFor()` create them (back periods included); `collect()` works like the building version (transaction, `lockForUpdate`, oldest first, never above the due, optional `upto` period); `deleteReceipt()`; `summary()`.
- **Controllers:** `LandLeaseController` (CRUD, end, print, template in setting `land_terms_template`), `LandCollectionController` (collection page, generate, collect, bill edit / delete / print, receipts), `LandReportController` (dues, collections; `?export=print|csv`).
- **Integrations:** `Property::syncOccupancy()` marks a property rented while an active rental or land lease exists (also used by `RentalController`); the property page has a "Land Leases" card and the quick action "Lease out land"; documents use the morph alias `land_lease`; the recycle bin has `land_leases` (restore re-syncs the property; its bills were removed on delete and are re-created from Land Rent Collection).
- **Demo data:** `DemoDataSeeder::lands()` (4 lands for lease, 6 leases in every cycle, bills and receipts). On an existing database run `php artisan db:seed --class=DemoLandSeeder` (it skips when land leases exist).
## Form validation and "Please wait" buttons

`assets/js/forms.js` runs on every layout (admin, login and website) through `partials/form-scripts.blade.php`, which also passes the translated messages.

- **Bootstrap validation:**
  - Forms get `novalidate`, so the browser's own bubbles never show. On submit, the HTML rules on the fields (`required`, `type=email`, `min`/`max`, `minlength`/`maxlength`, `pattern`) are checked. A failing field gets `.is-invalid` and a message under it. This also works for Select2, the datepicker and CKEditor (`textarea[data-required]`).
  - Fields in hidden panes are left to the server.
  - Messages update while the user types.
- **Please wait:** after a valid submit, every submit button of the form is disabled. They all get the common class `.is-waiting`, and the clicked one shows a spinner and "Please wait...". This stops double submits.
  - A button's `name=value` is still sent.
  - The buttons come back after 4 s for GET, `target` and `data-download` forms, and when the page is restored with the browser's Back button.
  - For AJAX buttons, use `spmWait(button, true|false)`.
- **Options:**
  - On a form: `data-no-validate`, `data-no-wait`, `data-confirm="..."` (asked after the checks pass).
  - On a button: `formnovalidate`, `data-no-wait`, `data-wait="Uploading..."`.
  - On an input: `data-pattern-message="..."`.
- **`partials.field`:** `tel` fields get `pattern="[0-9+\-\s]{6,20}"` unless `'pattern' => false`. Text and email fields get `maxlength="255"`. Number fields can take `'max' => n`.
- **The server is the real check.** Every store or update action validates with `$request->validate()`. Front-end rules must match the server rules, for example the phone regex `/^[0-9+\-\s]{6,20}$/`.
- **GET filter pages must not call `validate()`.** Its redirect back can return to the same bad URL and loop. Use `$this->filterDate($request, 'from', $default)` (it ignores a bad date and shows a message), `$request->integer()`, or an allow-list instead.

## Unique ids (no numeric ids outside the database)

**Rule:** a numeric `id` never appears in a URL, query string, form field, `data-` attribute, JSON response or on screen. Every table has a `unique_id` column: 10 random lowercase letters (for example `xlylydutbd`), unique per table. The numeric `id` stays inside the database for foreign keys and joins only.

- **Models:** each model uses `\App\Models\Concerns\HasUniqueId`. The trait:
  - fills `unique_id` when a record is created;
  - hides `id` from arrays and JSON;
  - makes route binding use `unique_id`, so `route('admin.clients.show', $client)` gives `/admin/clients/xlylydutbd`;
  - adds `Model::findByUid($uid)` and `Model::idFromUid($uid)`.

  A numeric id in a URL gives a 404. Generator: `App\Support\UniqueId` (`make($table)`, `valid($uid)`).
- **New table:** add `$table->char('unique_id', 10)->unique()->after('id');` and use the trait in its model.
  - Model inserts, `insert()`, `insertGetId()`, `insertOrIgnore()` and `upsert()` through a model query (`Model::query()->insert(...)`) fill `unique_id` themselves. `upsert` never changes the `unique_id` of an existing row.
  - A bare `DB::table('x')->insert()` does **not** fill it. The column is NOT NULL, so the insert fails instead of saving a row without one. Pass `'unique_id' => UniqueId::make('x')`.
- **Forms and filters that point at another record** (`client_id`, `property_id`, `assigned_to`, ...):
  - The browser sends the other record's `unique_id`.
  - Middleware `ResolveUniqueIds` turns it into the numeric id before the controller runs, so `exists:clients,id` rules and the controllers work unchanged. A raw number becomes 0, so it fails validation or matches nothing.
  - The field names are listed in `config('crm.uid_fields')`, field => model. Add every new foreign-key field there. Route-specific meanings go in `uid_route_fields`; for example `tenant_id` on rentals is a Client.
  - The original uids are kept, so a failed validation re-selects the right option (`Handler::invalid`, `uid_original_input()`).
- **Views:**
  - Use `route('x', $model)`, never `$model->id`.
  - Option values and hidden inputs use `$m->unique_id`. When you only have a foreign key, use `uid_of(\App\Models\Client::class, $x->client_id)`.
  - For the selected filter value, use `uid_input('client_id')`, not `request('client_id')`.
  - For links that keep the current filters, use `uid_query()`, `uid_except([...])` and `uid_url_with([...])`. Pagination and `sort_link` already do this.
  - `partials.field` converts select options automatically for fields listed in `uid_fields`.
  - In eager loads with a column list, include `unique_id`: `'client:id,unique_id,name'`.
- **JSON / AJAX:** return `unique_id` as the `id`. Select2 lookups and drag-and-drop order lists send uids, and the controllers map them back to ids within the parent record.
- **Business codes** such as F-00001, AGR-00001 and MR-000001 are separate from ids. They are shown and used as labels. Labels in the activity log use the code, or `unique_id` when the record has no code.
- **Cache:** lookups by `unique_id` go through the query cache like any other query. Any write bumps the table's cache version, so new records show up at once.
- **Restore:** after importing a database backup, `BackupService::restore` runs `migrate --force`, so a backup taken before this change gets its `unique_id` columns back.
- **Excluded tables:** framework tables (migrations, password_resets, failed_jobs, personal_access_tokens, ...) have no `unique_id`. The app never shows them.
## Public website, content and contact messages

- Layout `resources/views/layouts/site.blade.php`; pages `site/home`, `site/index` (listings), `site/show`, `site/about`, `site/contact`; shared sections `site/_banner`, `_stats`, `_why`, `_testimonials`, `_cta`, `_card`, `_search`.
- Styles: `assets/css/site.css` (website only, loaded after `app.css`). Effects: `assets/js/site.js`. Add `data-reveal="up|left|right|zoom"` to fade an element in when it scrolls into view; put `data-reveal-group="0.1"` on the parent to stagger its children. `data-count="850" data-suffix="+"` counts a number up. Everything is shown at once when the visitor prefers reduced motion or JS is off (the `js` class on `<html>` switches the hidden start state on). Bump `?v=` on the CSS/JS links after changes.
- Editable text: `config('crm.site_content')` holds the defaults; `site_text('key')` returns the saved setting or the translated default; `site_testimonials()` parses the `Name | Role | Words` lines. Saved by `SettingController::content()` (Settings → Website Content tab, `admin/settings/_content.blade.php`); `about_image` is stored in `uploads/branding`.
- Contact form: `SiteController::sendMessage()` (honeypot field `website`, `throttle:5,1`) stores a `ContactMessage` (code `MSG-00001`, statuses in `crm.message_statuses`, interests in `crm.contact_interests`). Admin: `Admin\ContactMessageController` (module `messages`), `convert()` creates or links the `Client`, creates a `Lead` (and optional `FollowUp`) in one transaction. Menu badge: `$newMessageCount` from `AppServiceProvider`.
- Cross-module links: use `can_open($record)` before linking to another module's page (checks the role's module and, for staff-owned records, `isVisibleTo()`), and show plain text otherwise, so restricted roles never get a link that ends in 403.

## Demo data

`database/seeders/DemoDataSeeder.php` builds a complete, realistic data set: settings and website content, 9 staff, 48 properties (photos, video thumbnails and tours from `database/seeders/demo-media`, generated PDF documents), ~100 clients, requirements, ~185 inquiries over 12 months, leads with priorities, follow-ups, site visits, bookings with payments and commissions, rentals, 12 months of expenses, 3 buildings with units, tenants, leases, 4 months of bills and collections, 4 leased lands with 6 land leases (every billing cycle) and their bills and receipts, and 18 website messages. Dates are spread over the past year and the audit log entries get the dates of their records. It refuses to run on a database that already has properties or clients: use `php artisan crm:demo-reset`, which takes a full backup first and stops if the backup fails. `DemoSeeder` is kept as an alias. Media licences: `database/seeders/demo-media/README.md`.

## Common commands

```
php artisan migrate                       # apply schema changes
php artisan crm:demo-reset [--force] [--empty]   # FULL backup, wipe all data + uploads, load DemoDataSeeder (or only the admin)
php artisan crm:backup [database|full|csv] [--offsite]
php artisan crm:restore --list | <file> [--no-files]
php artisan config:cache                  # AFTER EVERY .env OR config/ CHANGE (see below)
php artisan optimize:clear                # clears all caches, config included: run config:cache again afterwards
```

**The configuration is cached (`bootstrap/cache/config.php`).** On Windows, threaded Apache sometimes fails to read `.env` when several requests arrive at the same moment. With an uncached config, that request then has no `APP_KEY` (an error page) or no `APP_NAME`, so it looks for the wrong session cookie, and the user gets "419 Page expired" or is logged out. With `config:cache`, `.env` is not read at request time, so this cannot happen. The consequence is that edits to `.env` take effect only after `php artisan config:cache`. Code must never call `env()` outside `config/*.php`; use `config()` instead. The backup settings are `config('crm.backup_path')` and `config('crm.backup_encryption_key')`.

**"Page expired" (419) handling.**
- `app/Exceptions/Handler::render()` turns a form-token mismatch into a friendly redirect:
  - Back to the form, with the typed input (never passwords) and a "submit it again" warning.
  - To the login page, and back to the same page after signing in, if the session itself ended.
  - A real logout, if the Logout button was pressed on a stale page.
  - JSON 419 for AJAX calls.
- In `app.js`, while someone is actively typing or clicking, the page pings `admin/session/ping` about every 10 minutes. That keeps the session alive and puts the fresh token into the meta tag and every `_token` field. Idle pages are not pinged, so the normal idle log-out (`SESSION_LIFETIME`, 120 minutes) still works.
- Returning to a tab after 5 minutes or more, or using the Back button, refreshes the token immediately.
- `fetch` calls read the token through `csrf()` each time, never a copy saved when the page loaded.

On this XAMPP machine, run PHP 8.1 explicitly with `W:\xampp_8_1_10\php\php.exe`, because the `php` on PATH may be an older version.

## Database

There are 33 tables, created by the migrations in `database/migrations/2026_01_*`:
- `properties`, `property_media`
- `clients`, `requirements`, `inquiries`, `leads`, `follow_ups`, `site_visits`
- `bookings`, `payments`, `commissions`, `expenses`
- `rentals`, `rent_payments`, `maintenance_records`
- `buildings`, `building_units`, `tenants`, `leases`, `unit_bills`, `rent_collections`, `documents` (Building Management)
- `contact_messages` (website Contact Us form)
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

## Bangla user manual

`docs/manual-bn/index.html` (open in a browser) and `docs/manual-bn/user-manual-bn.pdf` are the step-by-step Bangla manual for office staff, with screenshots in `docs/manual-bn/img/`. After a UI change, refresh them with headless Chrome (Node 18+, the CRM running on localhost with the demo data and the `admin` demo login):

```
cd tools/manual-bn
node cdp.mjs screenshots.mjs        # all screenshots; add a prefix such as 64 to redo only those pages
node cdp.mjs pdf.mjs                # rebuilds the PDF from index.html
```

The screenshot list (URLs, red numbered markers) is in `screenshots.mjs`; the marker numbers are explained under each picture in `index.html`, so keep the two in step.
