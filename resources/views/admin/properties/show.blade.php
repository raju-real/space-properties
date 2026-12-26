@extends('layouts.admin')
@section('title', $property->code . ' · ' . $property->title)

@section('content')
@php $u = auth()->user(); @endphp
<div class="page-head">
    <div>
        <h1>{{ $property->title }} <span class="code-pill fs-6 align-middle">{{ $property->code }}</span></h1>
        <div class="crumbs"><a href="{{ route('admin.properties.index') }}">{{ __('Properties') }}</a> / {{ $property->code }} · <i class="bi bi-geo-alt"></i> {{ $property->location }}</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($property->is_active && in_array($property->status, ['available', 'on_hold']))
            <a href="{{ route('site.property', $property->code) }}" target="_blank" class="btn btn-light"><i class="bi bi-globe2 me-1"></i>{{ __('Website') }}</a>
        @endif
        <div class="dropdown">
            <button class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-lightning me-1"></i>{{ __('Quick actions') }}</button>
            <ul class="dropdown-menu dropdown-menu-end">
                @if($u->canAccess('inquiries'))<li><a class="dropdown-item" href="{{ route('admin.inquiries.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-telephone-inbound me-2"></i>{{ __('Log inquiry') }}</a></li>@endif
                @if($u->canAccess('leads'))<li><a class="dropdown-item" href="{{ route('admin.leads.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-funnel me-2"></i>{{ __('Create lead') }}</a></li>@endif
                @if($u->canAccess('site_visits'))<li><a class="dropdown-item" href="{{ route('admin.site-visits.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-geo-alt me-2"></i>{{ __('Book site visit') }}</a></li>@endif
                @if($u->canAccess('bookings'))<li><a class="dropdown-item" href="{{ route('admin.bookings.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-journal-check me-2"></i>{{ __('New booking') }}</a></li>@endif
                @if($u->canAccess('rentals'))<li><a class="dropdown-item" href="{{ route('admin.rentals.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-key me-2"></i>{{ __('Rent out') }}</a></li>@endif
                @if($u->canAccess('buildings'))<li><a class="dropdown-item" href="{{ route('admin.buildings.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-building me-2"></i>{{ __('Manage as building (units & tenants)') }}</a></li>@endif
                @if($u->canAccess('lands'))<li><a class="dropdown-item" href="{{ route('admin.land-leases.create', ['property_id' => $property->unique_id]) }}"><i class="bi bi-map me-2"></i>{{ __('Lease out land') }}</a></li>@endif
            </ul>
        </div>
        <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('Edit') }}</a>
        @include('partials.delete', ['action' => route('admin.properties.destroy', $property), 'small' => false])
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        {{-- the thumbnail first (photo or video), then the photos --}}
                        @php $tVideo = $property->thumbnailIsVideo(); @endphp
                        <div class="main-photo" data-main-media>
                            @if($tVideo)<video src="{{ $property->thumbnailUrl() }}" data-main-video controls muted playsinline preload="metadata"></video>@endif
                            <img src="{{ $property->coverUrl() }}" data-main-img alt="" @if($tVideo) hidden @endif>
                        </div>
                        @if(! $property->thumbnail)<div class="small text-danger mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ __('No thumbnail yet. Add one on the edit page: it is shown first on the website.') }}</div>@endif
                        @if($property->photos->count() + ($property->thumbnail ? 1 : 0) > 1)
                            <div class="thumbs">
                                @if($tVideo)<span class="thumb-play"><video src="{{ $property->thumbnailUrl() }}#t=0.1" class="thumb-video" muted preload="metadata" data-show-video title="{{ __('Thumbnail') }}"></video></span>
                                @elseif($property->thumbnail)<img src="{{ $property->thumbnailUrl() }}" alt="" data-show-img title="{{ __('Thumbnail') }}">@endif
                                @foreach($property->photos as $ph)<img src="{{ $ph->url() }}" alt="" data-show-img>@endforeach
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex gap-2 flex-wrap mb-2">
                            {!! badge($property->status, $property->statusLabel()) !!}
                            <span class="badge badge-gold">{{ $property->purposeLabel() }}</span>
                            <span class="badge badge-soft-primary">{{ $property->typeLabel() }}</span>
                            @if($property->is_featured)<span class="badge badge-soft-warning"><i class="bi bi-star-fill"></i> {{ __('Featured') }}</span>@endif
                        </div>
                        <div class="fs-3 fw-bold" style="color:var(--spm-navy)">{{ $property->price ? money($property->price) : __('Price on call') }}
                            @if($property->purpose === 'rent')<span class="fs-6 text-muted">/ {{ __('month') }}</span>@endif</div>
                        @if($property->price_negotiable)<div class="small text-muted mb-2">{{ __('Negotiable') }}</div>@endif

                        <div class="p-3 rounded-3 mb-3" style="background:var(--spm-bg)">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="form-check form-switch form-switch-lg m-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="actSw" data-toggle-active="{{ route('admin.properties.toggle', $property) }}" @checked($property->is_active)>
                                    <label class="form-check-label fw-600 ms-1" for="actSw">{{ $property->is_active ? __('Active') : __('Inactive') }}</label>
                                </div>
                                <span class="small text-muted">{{ __('Website visibility') }}</span>
                            </div>
                            <label class="form-label small mb-1">{{ __('Change status') }}</label>
                            <select class="form-select form-select-sm" data-quick-status="{{ route('admin.properties.status', $property) }}">
                                @foreach(opts('property_statuses') as $k => $l)<option value="{{ $k }}" @selected($property->status === $k)>{{ $l }}</option>@endforeach
                            </select>
                        </div>

                        <div class="row g-2 text-center">
                            <div class="col-4"><div class="p-2 border rounded-3"><div class="fw-bold fs-5">{{ $property->inquiries->count() }}</div><div class="small-xs text-muted">{{ __('Inquiries') }}</div></div></div>
                            <div class="col-4"><div class="p-2 border rounded-3"><div class="fw-bold fs-5 text-success">{{ $interestStats['interested'] ?? 0 }}</div><div class="small-xs text-muted">{{ __('Interested') }}</div></div></div>
                            <div class="col-4"><div class="p-2 border rounded-3"><div class="fw-bold fs-5">{{ $property->siteVisits->count() }}</div><div class="small-xs text-muted">{{ __('Site Visits') }}</div></div></div>
                        </div>
                    </div>
                </div>

                <hr>
                <dl class="detail-list">
                    <div><dt>{{ __('Property ID') }}</dt><dd>{{ $property->code }}</dd></div>
                    <div><dt>{{ __('Type') }}</dt><dd>{{ $property->typeLabel() }}</dd></div>
                    <div><dt>{{ __('Size') }}</dt><dd>{{ $property->sizeLabel() }}</dd></div>
                    <div><dt>{{ __('Location') }}</dt><dd>{{ $property->location }}{{ $property->city ? ', ' . $property->city : '' }}</dd></div>
                    <div><dt>{{ __('Address') }}</dt><dd>{{ $property->address ?: '-' }}</dd></div>
                    <div><dt>{{ __('Road Width') }}</dt><dd>{{ $property->road_width ?: '-' }}</dd></div>
                    <div><dt>{{ __('Facing') }}</dt><dd>{{ $property->facing ? opt_label('facings', $property->facing) : '-' }}</dd></div>
                    @if($property->floor_no || $property->flat_no)<div><dt>{{ __('Floor / Flat') }}</dt><dd>{{ $property->floor_no ?: '-' }} / {{ $property->flat_no ?: '-' }}</dd></div>@endif
                    @if($property->bedrooms)<div><dt>{{ __('Bed / Bath') }}</dt><dd>{{ $property->bedrooms }} / {{ $property->bathrooms ?: '-' }}</dd></div>@endif
                    <div><dt>{{ __('Owner') }}</dt><dd>{{ $property->owner_name ?: '-' }}
                        @if($property->owner_mobile)<br><a href="tel:{{ $property->owner_mobile }}">{{ $property->owner_mobile }}</a>@endif</dd></div>
                    <div><dt>{{ __('Commission') }}</dt><dd>{{ $property->commissionLabel() }}@if($property->commission_note)<div class="small text-muted">{{ $property->commission_note }}</div>@endif</dd></div>
                    <div><dt>{{ __('Responsible Staff') }}</dt><dd>{{ optional($property->assignee)->name ?? '-' }}</dd></div>
                    <div><dt>{{ __('Added') }}</dt><dd>{{ dt($property->created_at) }} · {{ optional($property->creator)->name }}</dd></div>
                    @if($property->activeRental)<div><dt>{{ __('Current Tenant') }}</dt><dd>@if(can_open($property->activeRental))<a href="{{ route('admin.rentals.show', $property->activeRental) }}">{{ optional($property->activeRental->tenant)->name }}</a>@else{{ optional($property->activeRental->tenant)->name }}@endif</dd></div>@endif
                </dl>
                @if($property->description)
                    <hr><div class="small text-muted fw-600 text-uppercase mb-1">{{ __('Description') }}</div>
                    <div class="rich-text">{!! rich_text($property->description) !!}</div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header p-0 px-2">
                <ul class="nav nav-tabs-line" data-remember-tab role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#t-inq" type="button">{{ __('Inquiries') }} ({{ $property->inquiries->count() }})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-leads" type="button">{{ __('Leads') }} ({{ $property->leads->count() }})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-visits" type="button">{{ __('Site Visits') }} ({{ $property->siteVisits->count() }})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-book" type="button">{{ __('Bookings') }} ({{ $property->bookings->count() }})</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-comm" type="button">{{ __('Commission') }}</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#t-hist" type="button">{{ __('History') }}</button></li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="t-inq">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Date & Time') }}</th><th>{{ __('Client') }}</th><th>{{ __('Source') }}</th><th>{{ __('Received By') }}</th><th>{{ __('Interest') }}</th><th>{{ __('Notes') }}</th></tr></thead>
                        <tbody>
                        @forelse($property->inquiries as $i)
                            <tr>
                                <td data-label="{{ __('Date') }}" class="text-nowrap">{{ dt($i->inquiry_at, true) }}</td>
                                <td class="td-main">@if(can_open($i->client))<a href="{{ route('admin.clients.show', $i->client) }}" class="fw-600">{{ optional($i->client)->name }}</a>@else<span class="fw-600">{{ optional($i->client)->name }}</span>@endif<div class="cell-sub">{{ optional($i->client)->code }} · {{ optional($i->client)->mobile }}</div></td>
                                <td data-label="{{ __('Source') }}">{{ $i->sourceLabel() }}</td>
                                <td data-label="{{ __('Received By') }}">{{ optional($i->receiver)->name }}</td>
                                <td data-label="{{ __('Interest') }}">{!! badge($i->interest_status, $i->interestLabel()) !!}</td>
                                <td data-label="{{ __('Notes') }}" class="small">{{ $i->notes }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No inquiries yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-leads">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Lead') }}</th><th>{{ __('Client') }}</th><th>{{ __('Stage') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Created') }}</th></tr></thead>
                        <tbody>
                        @forelse($property->leads as $l)
                            <tr>
                                <td class="td-main">@if(can_open($l))<a href="{{ route('admin.leads.show', $l) }}" class="code-pill">{{ $l->code }}</a>@else<span class="code-pill">{{ $l->code }}</span>@endif</td>
                                <td data-label="{{ __('Client') }}">{{ optional($l->client)->name }}</td>
                                <td data-label="{{ __('Stage') }}">{!! badge($l->stage, $l->stageLabel()) !!}</td>
                                <td data-label="{{ __('Staff') }}">{{ optional($l->assignee)->name }}</td>
                                <td data-label="{{ __('Created') }}">{{ dt($l->created_at) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('No leads yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-visits">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Visit Date') }}</th><th>{{ __('Client') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Status') }}</th><th>{{ __('Feedback') }}</th></tr></thead>
                        <tbody>
                        @forelse($property->siteVisits as $v)
                            <tr>
                                <td class="td-main">{{ dt($v->visit_at, true) }}</td>
                                <td data-label="{{ __('Client') }}">{{ optional($v->client)->name }}</td>
                                <td data-label="{{ __('Staff') }}">{{ optional($v->assignee)->name }}</td>
                                <td data-label="{{ __('Status') }}">{!! badge($v->status, $v->statusLabel()) !!}</td>
                                <td data-label="{{ __('Feedback') }}" class="small">{{ $v->feedback }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('No site visits yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-book">
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Booking') }}</th><th>{{ __('Client') }}</th><th>{{ __('Date') }}</th><th>{{ __('Agreed Price') }}</th><th>{{ __('Paid') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse($property->bookings as $b)
                            <tr>
                                <td class="td-main">@if(can_open($b))<a href="{{ route('admin.bookings.show', $b) }}" class="code-pill">{{ $b->code }}</a>@else<span class="code-pill">{{ $b->code }}</span>@endif</td>
                                <td data-label="{{ __('Client') }}">{{ optional($b->client)->name }}</td>
                                <td data-label="{{ __('Date') }}">{{ dt($b->booking_date) }}</td>
                                <td data-label="{{ __('Agreed Price') }}">{{ money($b->agreed_price) }}</td>
                                <td data-label="{{ __('Paid') }}">{{ money($b->paidTotal()) }}</td>
                                <td data-label="{{ __('Status') }}">{!! badge($b->sale_status === 'sold' ? 'sold' : $b->status, $b->sale_status === 'sold' ? $b->saleStatusLabel() : $b->statusLabel()) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No bookings yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade" id="t-comm">
                    <div class="p-3 small">{{ __('Expected commission') }}: <strong>{{ $property->commissionLabel() }}</strong></div>
                    <div class="table-responsive"><table class="table table-mobile mb-0">
                        <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Type') }}</th><th>{{ __('Party') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Paid / Received') }}</th><th>{{ __('Status') }}</th></tr></thead>
                        <tbody>
                        @forelse($property->commissions as $c)
                            <tr>
                                <td class="td-main">{{ dt($c->date) }}</td>
                                <td data-label="{{ __('Type') }}">{{ $c->partyLabel() }}</td>
                                <td data-label="{{ __('Party') }}">{{ $c->partyName() }}</td>
                                <td data-label="{{ __('Amount') }}">{{ money($c->amount) }}</td>
                                <td data-label="{{ __('Paid') }}">{{ money($c->paid_amount) }}</td>
                                <td data-label="{{ __('Status') }}">{!! badge($c->status, $c->statusLabel()) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No commission entries yet.') }}</td></tr>
                        @endforelse
                        </tbody>
                    </table></div>
                </div>
                <div class="tab-pane fade p-3" id="t-hist">
                    <ul class="timeline">
                        @forelse($history as $h)
                            <li><span class="dot"></span>
                                <div class="small"><span class="fw-600">{{ optional($h->user)->name ?? __('System') }}</span> · {{ $h->description }}</div>
                                @if(! empty($h->changes['new']))
                                    <div class="small-xs text-muted">
                                        @foreach($h->changes['new'] as $k => $v)
                                            {{ $k }}: <s>{{ \Illuminate\Support\Str::limit((string) ($h->changes['old'][$k] ?? ''), 40) }}</s> → {{ \Illuminate\Support\Str::limit((string) $v, 40) }}@if(! $loop->last); @endif
                                        @endforeach
                                    </div>
                                @endif
                                <div class="small-xs text-muted">{{ dt($h->created_at, true) }}</div>
                            </li>
                        @empty
                            <li class="text-muted small">{{ __('No history.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3" id="media">
            <div class="card-header"><span class="title"><i class="bi bi-images"></i>{{ __('Photos & Videos') }}</span>
                <a href="{{ route('site.property', $property->code) }}" target="_blank" class="small" title="{{ __('How visitors see it') }}"><i class="bi bi-globe2 me-1"></i>{{ __('Website view') }}</a></div>
            <div class="card-body">
                @include('admin.properties._media', ['property' => $property, 'only' => 'photo'])
                <form method="POST" action="{{ route('admin.properties.media.store', $property) }}#media" enctype="multipart/form-data" class="d-flex gap-2 mt-2 mb-4">
                    @csrf
                    <input type="file" name="photos[]" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" multiple required aria-label="{{ __('Add photos') }}">
                    <button class="btn btn-sm btn-primary text-nowrap" data-loading="..."><i class="bi bi-upload me-1"></i>{{ __('Add') }}</button>
                </form>

                @include('admin.properties._media', ['property' => $property, 'only' => 'video'])
                <form method="POST" action="{{ route('admin.properties.media.store', $property) }}#media" enctype="multipart/form-data" class="mt-2">
                    @csrf
                    <textarea name="video_url" rows="2" class="form-control form-control-sm mb-2" placeholder="{{ __('YouTube / Facebook video links, one per line') }}" aria-label="{{ __('Video links') }}"></textarea>
                    <div class="d-flex gap-2">
                        <input type="file" name="videos[]" class="form-control form-control-sm" accept="video/mp4,video/webm,video/quicktime" multiple aria-label="{{ __('Video files') }}">
                        <button class="btn btn-sm btn-primary text-nowrap" data-loading="..."><i class="bi bi-upload me-1"></i>{{ __('Add') }}</button>
                    </div>
                    <div class="form-text">{{ __('MP4 / WEBM / MOV up to :mb MB each, or links.', ['mb' => round(config('crm.upload.video_max_kb') / 1024)]) }}</div>
                </form>
            </div>
        </div>

        @php $linkedBuildings = $u->canAccess('buildings') ? $property->buildings()->withCount(['units', 'units as occupied_count' => fn ($q) => $q->where('status', 'occupied')])->get() : collect(); @endphp
        @if($linkedBuildings->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-building"></i>{{ __('Building Management') }}</span></div>
            <div class="list-group list-group-flush">
                @foreach($linkedBuildings as $b)
                    <a href="{{ route('admin.buildings.show', $b) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span><span class="fw-600">{{ $b->name }}</span><div class="cell-sub">{{ $b->code }}</div></span>
                        <span class="small text-muted">{{ $b->occupied_count }} / {{ $b->units_count }} {{ __('rented') }}</span>
                    </a>
                @endforeach
            </div>
        </div>
        @endif

        @php $landLeases = $u->canAccess('lands') ? $property->landLeases()->with('client:id,unique_id,name,mobile')->withDues()->orderByRaw("status = 'active' desc")->latest('start_date')->get() : collect(); @endphp
        @if($landLeases->isNotEmpty() || ($u->canAccess('lands') && $property->type === 'land'))
        <div class="card mb-3">
            <div class="card-header"><span class="title"><i class="bi bi-map"></i>{{ __('Land Leases') }}</span>
                <a href="{{ route('admin.land-leases.create', ['property_id' => $property->unique_id]) }}" class="small"><i class="bi bi-plus"></i> {{ __('Lease out land') }}</a></div>
            <div class="list-group list-group-flush">
                @forelse($landLeases as $ll)
                    <a href="{{ route('admin.land-leases.show', $ll) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <span><span class="fw-600">{{ optional($ll->client)->name }}</span> {!! badge($ll->status, $ll->statusLabel()) !!}
                            <div class="cell-sub">{{ $ll->code }} · {{ $ll->portion ?: __('Whole land') }} · {{ money($ll->rent_amount) }} {{ $ll->perLabel() }}</div></span>
                        @if($ll->due_sum > 0)<span class="small text-danger fw-600 text-nowrap">{{ __('Due') }} {{ money($ll->due_sum) }}</span>@endif
                    </a>
                @empty
                    <div class="list-group-item small text-muted">{{ __('This land is not leased out yet.') }}</div>
                @endforelse
            </div>
        </div>
        @endif

        @if($property->canViewDocuments(auth()->user()))
            @include('partials.documents', ['documents' => $property->documents, 'owner' => $property, 'ownerType' => 'property', 'title' => __('Property Documents'),
                'note' => __('Documents are private: only Admin, Manager and the assigned staff member can open them.'),
                'suggestions' => \App\Models\Property::documentTitles(), 'placeholder' => __('e.g. Deed (Dolil)')])
        @else
            <div class="card"><div class="card-header"><span class="title"><i class="bi bi-file-earmark-lock"></i>{{ __('Property Documents') }} ({{ $property->documents->count() }})</span></div>
                <div class="card-body small text-muted"><i class="bi bi-lock me-1"></i>{{ __('Only Admin, Manager and the assigned staff member can access property documents.') }}</div></div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
// main view: a strip tile shows its photo, or plays the video thumbnail
document.addEventListener('click', e => {
    const t = e.target.closest('[data-show-img], [data-show-video]');
    if (!t) return;
    const box = document.querySelector('[data-main-media]'), img = box.querySelector('[data-main-img]'), video = box.querySelector('[data-main-video]');
    if (t.matches('[data-show-video]')) { img.hidden = true; video.hidden = false; video.play().catch(() => {}); return; }
    if (video) { video.pause(); video.hidden = true; }
    img.hidden = false; img.src = t.src;
});
</script>
@endpush
