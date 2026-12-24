{{--
    Day pop-up for the activity calendar (calendar page + dashboard).
    Vars: $events (date => list), $kinds. Any element with data-cal-open="Y-m-d" opens it.
    Types hidden on the calendar page (localStorage "spm-cal-hidden") are hidden here too.
--}}
@php $mu = auth()->user(); @endphp
<div class="modal fade" id="calModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="calModalTitle"></h5>
                    <div class="small text-muted" id="calModalSub"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body" id="calModalBody"></div>
            <div class="modal-footer justify-content-between">
                <div class="d-flex gap-2 flex-wrap">
                    @if($mu->canAccess('followups'))<a class="btn btn-sm btn-outline-primary" data-cal-add="{{ route('admin.follow-ups.create') }}"><i class="bi bi-alarm me-1"></i>{{ __('Add follow-up on this date') }}</a>@endif
                    @if($mu->canAccess('site_visits'))<a class="btn btn-sm btn-outline-primary" data-cal-add="{{ route('admin.site-visits.create') }}"><i class="bi bi-geo-alt me-1"></i>{{ __('Book site visit on this date') }}</a>@endif
                </div>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.spmCalendar = (function () {
    const EVENTS = {!! json_encode((object) $events, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const KINDS = {!! json_encode((object) $kinds, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const L = {!! json_encode(['none' => __('Nothing scheduled on this date.'), 'open' => __('Open'), 'items' => __('activities'), 'more' => __('more')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
    const LOCALE = {!! json_encode(app()->getLocale() === 'bn' ? 'bn-BD' : 'en-GB') !!};
    const STORE = 'spm-cal-hidden';
    const hidden = new Set(JSON.parse(localStorage.getItem(STORE) || '[]'));
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const modalEl = document.getElementById('calModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    function open(date) {
        const list = (EVENTS[date] || []).filter(e => !hidden.has(e.kind));
        const d = new Date(date + 'T00:00:00');
        document.getElementById('calModalTitle').textContent = d.toLocaleDateString(LOCALE, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        document.getElementById('calModalSub').textContent = list.length + ' ' + L.items;
        let html = '';
        if (!list.length) html = '<div class="text-center text-muted py-5"><i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>' + esc(L.none) + '</div>';
        const groups = {};
        list.forEach(e => (groups[e.kind] = groups[e.kind] || []).push(e));
        Object.keys(KINDS).forEach(k => {
            if (!groups[k]) return;
            const kind = KINDS[k];
            html += `<div class="cal-group" style="--kind:${esc(kind.color)}"><div class="cal-group-head"><i class="bi ${esc(kind.icon)}"></i>${esc(kind.label)}<span class="count">${groups[k].length}</span></div>`;
            groups[k].forEach(e => {
                html += `<div class="cal-entry">
                    <div class="cal-time">${e.timeLabel ? esc(e.timeLabel) : '<i class="bi bi-calendar-check"></i>'}</div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-600 text-truncate">${e.url ? `<a href="${esc(e.url)}">${esc(e.title)}</a>` : esc(e.title)}</div>
                        ${e.sub ? `<div class="small text-muted">${esc(e.sub)}</div>` : ''}
                        <div class="d-flex gap-2 flex-wrap align-items-center mt-1">
                            ${e.status ? `<span class="badge badge-soft-${esc(e.statusColor || 'secondary')}">${esc(e.status)}</span>` : ''}
                            ${e.amount ? `<span class="small fw-600">${esc(e.amount)}</span>` : ''}
                            ${e.who ? `<span class="small text-muted"><i class="bi bi-person"></i> ${esc(e.who)}</span>` : ''}
                        </div>
                    </div>
                    ${e.url ? `<a href="${esc(e.url)}" class="btn btn-sm btn-light align-self-center">${esc(L.open)}</a>` : ''}
                </div>`;
            });
            html += '</div>';
        });
        document.getElementById('calModalBody').innerHTML = html;
        modalEl.querySelectorAll('[data-cal-add]').forEach(a => a.href = a.dataset.calAdd + '?date=' + date);
        modal.show();
    }

    document.querySelectorAll('[data-cal-open]').forEach(el => {
        el.addEventListener('click', e => { if (e.target.closest('a')) return; open(el.dataset.calOpen); });
        el.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(el.dataset.calOpen); } });
    });
    const q = new URLSearchParams(location.search).get('day');
    if (q && /^\d{4}-\d{2}-\d{2}$/.test(q)) open(q);

    return { open, hidden, store: () => localStorage.setItem(STORE, JSON.stringify([...hidden])), more: L.more };
})();
</script>
@endpush
