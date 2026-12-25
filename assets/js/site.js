/* Public website effects: scroll reveal, number counters, sticky navbar, back-to-top.
   Everything degrades gracefully: without JS (or with reduced motion) the content is simply shown. */
(function () {
    'use strict';
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var nf = new Intl.NumberFormat(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en-US');

    // children of [data-reveal-group] appear one after another
    document.querySelectorAll('[data-reveal-group]').forEach(function (group) {
        var step = parseFloat(group.getAttribute('data-reveal-group')) || 0.1;
        group.querySelectorAll(':scope > [data-reveal]').forEach(function (el, i) {
            el.style.setProperty('--reveal-delay', (i * step).toFixed(2) + 's');
        });
    });

    function countUp(el) {
        var target = parseFloat(el.getAttribute('data-count')) || 0;
        var suffix = el.getAttribute('data-suffix') || '';
        if (reduce || target === 0) { el.textContent = nf.format(target) + suffix; return; }
        var start = null, duration = Math.min(2200, 900 + target / 3);
        function frame(ts) {
            if (!start) start = ts;
            var p = Math.min(1, (ts - start) / duration);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = nf.format(Math.round(target * eased)) + suffix;
            if (p < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    var revealEls = document.querySelectorAll('[data-reveal]');
    var counters = document.querySelectorAll('[data-count]');

    if (!('IntersectionObserver' in window) || reduce) {
        revealEls.forEach(function (el) { el.classList.add('is-visible'); });
        counters.forEach(countUp);
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var el = entry.target;
                if (el.hasAttribute('data-count')) countUp(el); else el.classList.add('is-visible');
                io.unobserve(el);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(function (el) { io.observe(el); });
        counters.forEach(function (el) { el.textContent = nf.format(0) + (el.getAttribute('data-suffix') || ''); io.observe(el); });
    }

    // navbar shadow + back-to-top button
    var nav = document.querySelector('.site-nav');
    var toTop = document.querySelector('.to-top');
    function onScroll() {
        var y = window.scrollY || window.pageYOffset;
        if (nav) nav.classList.toggle('scrolled', y > 30);
        if (toTop) toTop.classList.toggle('show', y > 600);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (toTop) toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });

    // home search: Buy / Rent tabs set the purpose select
    document.querySelectorAll('[data-search-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = btn.closest('.hero-search').querySelector('form');
            var select = form && form.querySelector('select[name="purpose"]');
            if (select) select.value = btn.getAttribute('data-search-tab');
            btn.parentNode.querySelectorAll('.btn').forEach(function (b) {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('btn-light', b !== btn);
            });
        });
    });
    // icon-only links / buttons (social icons, back-to-top, WhatsApp...) get a styled tooltip
    if (window.bootstrap && window.matchMedia('(hover: hover)').matches) {
        document.addEventListener('mouseover', function (e) {
            var el = e.target.closest && e.target.closest('a, button');
            if (!el || el.closest('.pg-nav, .lightbox') || el.classList.contains('pg-nav') || bootstrap.Tooltip.getInstance(el)) return;
            var text = (el.getAttribute('title') || el.getAttribute('aria-label') || '').trim();
            if (!text || !el.querySelector('i.bi') || el.innerText.trim() !== '') return;
            var side = el.matches('.to-top, .float-whatsapp') ? 'left' : 'top';
            var tip = new bootstrap.Tooltip(el, { title: text, customClass: 'spm-tip', container: 'body', trigger: 'hover', placement: side });
            tip.show();
        });
        document.addEventListener('click', function () { document.querySelectorAll('.tooltip.spm-tip').forEach(function (t) { t.classList.remove('show'); }); }, true);
    }
})();
