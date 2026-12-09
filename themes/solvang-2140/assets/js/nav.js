/** Sticky header: solid-on-scroll, scroll progress bar, active section, mobile drawer. */
(function () {
  'use strict';
  var S = window.Solvang;
  var header = S.$('[data-nav]');
  if (!header) return;

  var drawer = S.$('[data-nav-drawer]', header);
  var toggle = S.$('[data-nav-toggle]', header);
  var scrolled = false;
  var menuOpen = false;
  // Transparent-over-photo only on the homepage hero; every other page has a light background.
  var alwaysSolid = header.hasAttribute('data-nav-static');

  function render() {
    var solid = alwaysSolid || scrolled || menuOpen;
    S.swap(header, solid);
    S.$$('[data-nav-solid]', header).forEach(function (el) { S.swap(el, solid); });
    S.show(drawer, menuOpen);
    toggle.setAttribute('aria-expanded', String(menuOpen));
    toggle.setAttribute('aria-label', menuOpen ? 'Close navigation menu' : 'Open navigation menu');
    S.show(S.$('[data-nav-icon-open]', toggle), !menuOpen);
    S.show(S.$('[data-nav-icon-close]', toggle), menuOpen);
  }

  function onScroll() {
    var next = window.scrollY > 48;
    if (next !== scrolled) { scrolled = next; render(); }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  render();

  toggle.addEventListener('click', function () { menuOpen = !menuOpen; render(); });
  header.addEventListener('click', function (event) {
    if (event.target.closest('[data-nav-close]') && menuOpen) { menuOpen = false; render(); }
  });
  window.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && menuOpen) { menuOpen = false; render(); }
  });

  // Active section highlighting
  var links = S.$$('[data-nav-link]', header);
  var ids = links.map(function (a) { return a.getAttribute('data-nav-link'); }).filter(function (id, i, all) { return all.indexOf(id) === i; });
  var sections = ids.map(function (id) { return document.getElementById(id); }).filter(Boolean);

  function setActive(id) {
    links.forEach(function (a) {
      var active = a.getAttribute('data-nav-link') === id;
      a.setAttribute('data-active', String(active));
      if (active) a.setAttribute('aria-current', 'location'); else a.removeAttribute('aria-current');
      S.swap(a, active);
    });
  }

  if (sections.length && 'IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      var visible = entries.filter(function (e) { return e.isIntersecting; })
        .sort(function (a, b) { return b.intersectionRatio - a.intersectionRatio; });
      if (visible[0]) setActive(visible[0].target.id);
    }, { rootMargin: '-25% 0px -55% 0px', threshold: [0.1, 0.35] });
    sections.forEach(function (el) { observer.observe(el); });
  }

  // Hairline scroll progress
  var progress = S.$('[data-nav-progress]', header);
  if (progress && S.gsap && S.ScrollTrigger) {
    S.gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', function () {
      S.gsap.fromTo(progress, { scaleX: 0 }, {
        scaleX: 1,
        ease: 'none',
        scrollTrigger: { trigger: document.documentElement, start: 'top top', end: 'bottom bottom', scrub: 0.2 },
      });
    });
  }
})();
