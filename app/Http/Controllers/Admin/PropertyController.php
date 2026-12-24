<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Property;
use App\Models\PropertyMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $query = Property::query()->with(['coverPhoto', 'assignee'])->withCount('inquiries')
            ->search($request->q)
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->purpose, fn ($q, $v) => $q->where('purpose', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === '1'))
            ->when($request->location, fn ($q, $v) => $q->where('location', 'like', "%$v%"))
            ->when($request->assigned_to, fn ($q, $v) => $q->where('assigned_to', $v))
            ->when($request->price_min, fn ($q, $v) => $q->where('price', '>=', $v))
            ->when($request->price_max, fn ($q, $v) => $q->where('price', '<=', $v));

        $this->applySort($query, ['code', 'title', 'type', 'location', 'size', 'price', 'status', 'created_at', 'inquiries_count'] , 'id');
        if ($request->sort === 'inquiries_count') {
            $query->reorder()->orderBy('inquiries_count', $request->dir === 'asc' ? 'asc' : 'desc');
        }

        $properties = $query->paginate($this->perPage())->withQueryString();

        $counts = Property::selectRaw('status, COUNT(*) total')->groupBy('status')->pluck('total', 'status');
        $counts['inactive'] = Property::where('is_active', false)->count();
        $counts['all'] = Property::count();

        return view('admin.properties.index', [
            'properties' => $properties,
            'counts' => $counts,
            'staff' => $this->staffOptions(),
            'view' => $request->get('view', session('property_view', 'table')),
        ]);
    }

    public function create()
    {
        return view('admin.properties.form', ['property' => new Property([
            'type' => 'land', 'purpose' => 'sale', 'size_unit' => 'katha', 'status' => 'available',
            'is_active' => true, 'price_negotiable' => true, 'commission_type' => 'percent',
            'assigned_to' => auth()->id(),
        ]), 'staff' => $this->staffOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $property = Property::create($data);
        $this->storeMedia($request, $property);

        return redirect()->route('admin.properties.show', $property)->with('success', __('Property :code added successfully.', ['code' => $property->code]));
    }

    public function show(Property $property)
    {
        $property->load([
            'photos', 'videos', 'documents', 'assignee', 'creator', 'activeRental.tenant',
            'inquiries' => fn ($q) => $q->with(['client', 'receiver'])->latest('inquiry_at'),
            'leads' => fn ($q) => $q->with(['client', 'assignee'])->latest(),
            'siteVisits' => fn ($q) => $q->with(['client', 'assignee'])->latest('visit_at'),
            'bookings' => fn ($q) => $q->with('client')->withSum('payments', 'amount')->latest('booking_date'),
            'commissions' => fn ($q) => $q->with('staff')->latest('date'),
            'maintenance' => fn ($q) => $q->latest('date'),
        ]);

        $interestStats = $property->inquiries->groupBy('interest_status')->map->count();
        $history = ActivityLog::with('user')->where('subject_type', 'Property')->where('subject_id', $property->id)->latest('id')->limit(20)->get();

        return view('admin.properties.show', compact('property', 'interestStats', 'history'));
    }

    public function edit(Property $property)
    {
        $property->load('media');

        return view('admin.properties.form', ['property' => $property, 'staff' => $this->staffOptions()]);
    }

    public function update(Request $request, Property $property)
    {
        $property->update($this->validated($request));
        $this->storeMedia($request, $property);

        return redirect()->route('admin.properties.show', $property)->with('success', __('Property updated successfully.'));
    }

    public function destroy(Property $property)
    {
        $this->ensureCanDelete();
        $property->delete();

        return redirect()->route('admin.properties.index')->with('success', __('Property moved to the recycle bin.'));
    }

    /** Active / Inactive switch (inactive properties are hidden from the website & pickers) */
    public function toggleActive(Request $request, Property $property)
    {
        $property->update(['is_active' => ! $property->is_active]);
        $msg = $property->is_active ? __('Property is now ACTIVE.') : __('Property is now INACTIVE.');

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'is_active' => $property->is_active, 'message' => $msg])
            : back()->with('success', $msg);
    }

    /** Quick status change: Available / On Hold / Sold / Rented */
    public function updateStatus(Request $request, Property $property)
    {
        $request->validate(['status' => ['required', Rule::in(array_keys(config('crm.property_statuses')))]]);
        $property->update(['status' => $request->status]);
        $msg = __('Status changed to :status.', ['status' => $property->statusLabel()]);

        return $request->wantsJson()
            ? response()->json(['ok' => true, 'status' => $property->status, 'label' => $property->statusLabel(), 'color' => status_color($property->status), 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function uploadMedia(Request $request, Property $property)
    {
        $this->validateMedia($request);
        $count = $this->storeMedia($request, $property);
        if ($count === 0) return back();

        return back()->with('success', __(':count file(s) uploaded.', ['count' => $count]));
    }

    public function deleteMedia(Request $request, PropertyMedia $media)
    {
        $this->authorizeDocument($media);
        ActivityLog::record('media_deleted', $media->property, 'Deleted ' . $media->type . ' ' . ($media->original_name ?? $media->url));
        $media->delete();

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'message' => __('File deleted.')])
            : back()->with('success', __('File deleted.'));
    }

    /**
     * Photo / video order and caption. move: first (= cover photo), left, right.
     * The first photo is the cover on the website and in lists.
     */
    public function updateMedia(Request $request, PropertyMedia $media)
    {
        $this->authorizeDocument($media);
        $data = $request->validate([
            'move' => 'nullable|in:first,left,right',
            'caption' => 'nullable|string|max:150',
        ]);

        if ($request->has('caption')) {
            $media->update(['caption' => $this->clean(['caption' => $data['caption'] ?? null])['caption']]);
        }

        if (! empty($data['move'])) {
            DB::transaction(function () use ($media, $data) {
                $items = PropertyMedia::where('property_id', $media->property_id)->where('type', $media->type)
                    ->orderBy('sort')->orderBy('id')->lockForUpdate()->get()->values();
                $from = $items->search(fn ($m) => $m->id === $media->id);
                $to = ['first' => 0, 'left' => max(0, $from - 1), 'right' => min($items->count() - 1, $from + 1)][$data['move']];
                if ($from === false || $from === $to) return;
                $moved = $items->pull($from);
                $items = $items->values();
                $items->splice($to, 0, [$moved]);
                foreach ($items->values() as $i => $m) {
                    if ($m->sort !== $i + 1) $m->forceFill(['sort' => $i + 1])->saveQuietly();
                }
            });
            \App\Support\QueryCache::bump('property_media');
            if ($data['move'] === 'first' && $media->type === 'photo') {
                ActivityLog::record('media_cover', $media->property, 'Cover photo changed');
            }
        }

        $order = PropertyMedia::where('property_id', $media->property_id)->where('type', $media->type)->orderBy('sort')->orderBy('id')->pluck('unique_id');

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'order' => $order, 'message' => ! empty($data['move']) && $data['move'] === 'first' && $media->type === 'photo' ? __('Cover photo updated.') : __('Saved.')])
            : back()->with('success', __('Saved.'));
    }

    /** Drag & drop order of a property's photos (or videos): ids in the new order. The first photo becomes the cover. */
    public function orderMedia(Request $request, Property $property)
    {
        $data = $request->validate([
            'type' => 'required|in:photo,video',
            'ids' => 'required|array|max:500',
            'ids.*' => ['string', 'regex:/^[a-z]{10}$/'],
        ]);
        // the page sends unique_ids; work with the numeric ids of this property's media
        $map = $property->media()->where('type', $data['type'])->pluck('id', 'unique_id');
        $ids = array_values(array_unique(array_map(fn ($u) => $map[$u] ?? 0, $data['ids'])));
        $current = $map->values()->all();
        // must be exactly this property's photos (videos): nothing missing, nothing foreign
        if (count($ids) !== count($current) || array_diff($ids, $current)) {
            return response()->json(['message' => __('The list has changed in the meantime. Please reload the page.')], 422);
        }
        $oldCover = $current ? $property->media()->where('type', $data['type'])->orderBy('sort')->orderBy('id')->value('id') : null;

        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                PropertyMedia::whereKey($id)->update(['sort' => $i + 1]);
            }
        });
        if ($data['type'] === 'photo' && $oldCover !== ($ids[0] ?? null)) {
            ActivityLog::record('media_cover', $property, 'Cover photo changed');
        }

        return response()->json([
            'ok' => true, 'order' => array_values(array_unique($data['ids'])),
            'message' => $data['type'] === 'photo' && $oldCover !== ($ids[0] ?? null) ? __('Order saved. The first photo is now the cover.') : __('Order saved.'),
        ]);
    }

    /** Private documents are streamed only to Super Admin, Manager and the assigned staff member */
    public function downloadMedia(PropertyMedia $media)
    {
        $this->authorizeDocument($media);
        if ($media->url) return redirect()->away($media->url);
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, $media->original_name);
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(config('crm.property_types_all', config('crm.property_types'))))],
            'purpose' => ['required', Rule::in(array_keys(config('crm.property_purposes_all', config('crm.property_purposes'))))],
            'location' => 'required|string|max:255',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:1000',
            'size' => 'nullable|numeric|min:0',
            'size_unit' => ['required', Rule::in(array_keys(config('crm.size_units')))],
            'price' => 'nullable|numeric|min:0',
            'owner_name' => 'nullable|string|max:255',
            'owner_mobile' => 'nullable|string|max:20|regex:/^[0-9+\-\s]{6,20}$/',
            'road_width' => 'nullable|string|max:50',
            'facing' => ['nullable', Rule::in(array_keys(config('crm.facings')))],
            'floor_no' => 'nullable|string|max:20',
            'flat_no' => 'nullable|string|max:20',
            'bedrooms' => 'nullable|integer|min:0|max:50',
            'bathrooms' => 'nullable|integer|min:0|max:50',
            'description' => 'nullable|string|max:20000',
            'commission_type' => ['nullable', Rule::in(array_keys(config('crm.commission_types')))],
            'commission_value' => 'nullable|numeric|min:0',
            'commission_note' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(config('crm.property_statuses')))],
            'assigned_to' => 'nullable|exists:users,id',
        ] + $this->mediaRules(), $this->mediaMessages(), $this->mediaAttributes($request));

        $data = $this->clean(collect($data)->except(['photos', 'videos', 'documents', 'video_url'])->all());
        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['price_negotiable'] = $request->boolean('price_negotiable');

        // rich text from the editor is cleaned before it is stored (no scripts, no unsafe links)
        if (! empty($data['description']) && $data['description'] !== strip_tags($data['description'])) $data['description'] = rich_text($data['description']);

        return $data;
    }

    private function mediaRules(): array
    {
        $u = config('crm.upload');

        return [
            'photos' => 'nullable|array|max:20',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:' . $u['photo_max_kb'],
            'videos' => 'nullable|array|max:10',
            'videos.*' => 'file|mimes:mp4,webm,mov|max:' . $u['video_max_kb'],
            'video_url' => ['nullable', 'string', 'max:3000', function ($attr, $value, $fail) {
                foreach ($this->videoLinks($value) as $link) {
                    if (! filter_var($link, FILTER_VALIDATE_URL) || ! preg_match('~^https?://~i', $link) || strlen($link) > 500) {
                        return $fail(__('Each video link must be a full web address (https://...), one per line.'));
                    }
                }
            }],
            'documents' => 'nullable|array|max:20',
            'documents.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:' . $u['document_max_kb'],
        ];
    }

    /** Clear, translated upload errors (instead of "The photos.0 must be...") */
    private function mediaMessages(): array
    {
        $mb = fn (string $key) => round(config("crm.upload.$key") / 1024);

        return [
            'photos.*.image' => __(':attribute is not a valid photo. Use JPG, PNG or WEBP.'),
            'photos.*.mimes' => __(':attribute is not a valid photo. Use JPG, PNG or WEBP.'),
            'photos.*.max' => __(':attribute is too large. Maximum photo size is :mb MB.', ['mb' => $mb('photo_max_kb')]),
            'videos.*.mimes' => __(':attribute is not a supported video. Use MP4, WEBM or MOV.'),
            'videos.*.max' => __(':attribute is too large. Maximum video size is :mb MB.', ['mb' => $mb('video_max_kb')]),
            'documents.*.mimes' => __(':attribute is not an allowed document. Use PDF, Word, Excel, JPG or PNG.'),
            'documents.*.max' => __(':attribute is too large. Maximum document size is :mb MB.', ['mb' => $mb('document_max_kb')]),
            'photos.max' => __('You can upload at most :max photos at a time.'),
            'documents.max' => __('You can upload at most :max documents at a time.'),
            'videos.max' => __('You can upload at most :max videos at a time.'),
            'video_url.url' => __('The video link must be a full web address (https://...).'),
        ];
    }

    /** Names each uploaded file by its own file name in error messages */
    private function mediaAttributes(Request $request): array
    {
        $names = [];
        foreach (['photos', 'videos', 'documents'] as $field) {
            foreach ((array) $request->file($field, []) as $i => $file) {
                $names["$field.$i"] = $file ? '"' . Str::limit($file->getClientOriginalName(), 60) . '"' : $field;
            }
        }

        return $names;
    }

    private function validateMedia(Request $request): void
    {
        $request->validate($this->mediaRules(), $this->mediaMessages(), $this->mediaAttributes($request));
    }

    /** Saves uploaded photos/videos (public) and documents (private). Returns the number of files saved. */
    private function authorizeDocument(PropertyMedia $media): void
    {
        if ($media->type !== 'document') return;
        abort_unless($media->property && $media->property->canViewDocuments(auth()->user()), 403, __('Only Admin, Manager and the assigned staff member can access property documents.'));
    }

    private function storeMedia(Request $request, Property $property): int
    {
        $docsAllowed = $property->canViewDocuments(auth()->user());
        if (! $docsAllowed && $request->hasFile('documents')) {
            session()->flash('warning', __('Documents were not saved: only Admin, Manager and the assigned staff member can manage property documents.'));
        }
        $count = 0;
        $folder = 'properties/' . $property->id;
        $sort = (int) $property->media()->max('sort');

        foreach (['photos' => ['photo', 'uploads'], 'videos' => ['video', 'uploads'], 'documents' => ['document', 'private']] as $field => [$type, $disk]) {
            if ($type === 'document' && ! $docsAllowed) continue;
            foreach ((array) $request->file($field, []) as $file) {
                if (! $file || ! $file->isValid()) continue;
                // second line of defence: only known-safe extensions are ever written to disk
                $ext = strtolower($file->getClientOriginalExtension());
                $allowed = ['photo' => ['jpg', 'jpeg', 'png', 'webp'], 'video' => ['mp4', 'webm', 'mov'], 'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png']][$type];
                if (! in_array($ext, $allowed, true)) continue;
                $name = Str::random(20) . '.' . $ext;
                $path = $file->storeAs($folder . ($type === 'document' ? '/docs' : ''), $name, $disk);
                $property->media()->create([
                    'type' => $type, 'disk' => $disk, 'path' => $path,
                    'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                    'mime' => $file->getMimeType(), 'size' => $file->getSize(),
                    'sort' => ++$sort, 'uploaded_by' => auth()->id(),
                ]);
                $count++;
            }
        }

        foreach ($this->videoLinks($request->video_url) as $link) {
            if ($property->media()->where('type', 'video')->where('url', $link)->exists()) continue; // same link twice
            $property->media()->create([
                'type' => 'video', 'disk' => 'uploads', 'url' => $link,
                'original_name' => Str::limit($link, 250, ''), 'sort' => ++$sort, 'uploaded_by' => auth()->id(),
            ]);
            $count++;
        }

        return $count;
    }

    /** Video links typed one per line (or separated by spaces) */
    private function videoLinks(?string $value): array
    {
        return array_values(array_unique(array_filter(preg_split('/[\s,]+/', trim((string) $value)))));
    }
}
