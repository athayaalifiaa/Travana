// Travana - animasi halaman publik (muncul saat scroll, parallax hero, navbar, progress bar)
(function () {
    'use strict';
    var body = document.body;
    if (!body || !body.classList.contains('layout-public')) return;

    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var nav = document.querySelector('.navbar-travana');
    var hero = document.querySelector('.hero');

    var bar = document.createElement('div');
    bar.className = 'scroll-progress';
    bar.setAttribute('aria-hidden', 'true');
    body.appendChild(bar);

    // Satu handler scroll yang dibatasi requestAnimationFrame supaya tetap ringan
    var ticking = false;
    function onScroll() {
        var y = window.pageYOffset || 0;
        var max = document.documentElement.scrollHeight - window.innerHeight;
        bar.style.setProperty('--p', max > 0 ? (y / max).toFixed(4) : 0);
        if (nav) nav.classList.toggle('is-scrolled', y > 24);
        if (hero && !reduce && y < hero.offsetHeight + 200) hero.style.setProperty('--py', (y * 0.22).toFixed(1));
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) { ticking = true; window.requestAnimationFrame(onScroll); }
    }, { passive: true });
    onScroll();

    if (reduce || !('IntersectionObserver' in window)) return;

    // Elemen yang dianimasikan saat muncul di layar
    var targets = document.querySelectorAll(
        'main h2, main .card, main .about-photo, main .ticket, main .cta, main .accordion-item, main .day-band, main .gallery-tile, ' +
        'main .text-center .row > [class*="col-"] > :is(.why-icon, h5, p)'
    );
    var counters = new Map();
    var items = [];
    targets.forEach(function (el) {
        if (el.closest('.hero, .page-header, .modal, .offcanvas, .day-intro')) return;
        if (el.parentElement && el.parentElement.closest('[data-reveal]')) return; // jangan dobel di dalam elemen yang sudah dianimasikan
        var idx = counters.get(el.parentElement) || 0;
        counters.set(el.parentElement, idx + 1);
        el.setAttribute('data-reveal', el.classList.contains('about-photo') ? 'zoom' : 'up');
        el.dataset.delay = String((idx % 4) * 110);
        items.push(el);
    });

    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) return;
            var el = entry.target;
            var delay = parseInt(el.dataset.delay || '0', 10);
            io.unobserve(el);
            el.style.transitionDelay = delay + 'ms';
            el.classList.add('is-in');
            // Setelah selesai, lepaskan transisi masuk agar efek hover kartu tidak ikut lambat
            window.setTimeout(function () {
                el.classList.add('is-done');
                el.style.transitionDelay = '';
            }, delay + 1250);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    items.forEach(function (el) { io.observe(el); });
})();
