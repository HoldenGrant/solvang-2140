/**
 * Solvang 2140 — shared core. Loaded before every other theme script.
 *
 * window.Solvang:
 *   data     content from WP Admin → Cabin (printed by inc/assets.php as window.SOLVANG)
 *   state    the selected stay { checkIn, checkOut, guests, addons, monthOffset, booked }
 *   set()    change state and notify subscribers; on(fn) to subscribe
 *   swap()   toggle an element between its data-on / data-off class sets
 *   pricing + date helpers (pricing mirrors solvang_nightly_rate() in inc/cabin-data.php)
 */
(function () {
  'use strict';

  var data = window.SOLVANG || {};
  var meta = data.meta || {};

  // ---- DOM helpers ---------------------------------------------------------------------
  function $(selector, root) { return (root || document).querySelector(selector); }
  function $$(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }

  function splitClasses(value) { return (value || '').split(/\s+/).filter(Boolean); }

  /** Switch el between the class lists in its data-on / data-off attributes. */
  function swap(el, active) {
    if (!el) return;
    var on = splitClasses(el.getAttribute('data-on'));
    var off = splitClasses(el.getAttribute('data-off'));
    el.classList.remove.apply(el.classList, active ? off : on);
    el.classList.add.apply(el.classList, active ? on : off);
  }

  function show(el, visible) { if (el) el.hidden = !visible; }

  function escapeHtml(text) {
    return String(text).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
    });
  }

  function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  // ---- Dates (local-time Y-m-d strings, same as the React prototype) -------------------
  function pad(n) { return String(n).padStart(2, '0'); }
  function toISODate(date) { return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()); }
  function parseISODate(iso) { var p = iso.split('-').map(Number); return new Date(p[0], p[1] - 1, p[2]); }
  function addDays(date, days) { var d = new Date(date.getFullYear(), date.getMonth(), date.getDate()); d.setDate(d.getDate() + days); return d; }
  function diffNights(checkIn, checkOut) {
    return Math.round((parseISODate(checkOut) - parseISODate(checkIn)) / 86400000);
  }
  function formatShortDate(iso) { return parseISODate(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }); }
  function formatFullDate(iso) {
    return parseISODate(iso).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
  }
  function cancellationCutoff(checkIn) {
    return addDays(parseISODate(checkIn), -14).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  }
  function monthOffsetForDate(today, iso) {
    var target = parseISODate(iso);
    var diff = (target.getFullYear() - today.getFullYear()) * 12 + (target.getMonth() - today.getMonth());
    return Math.max(0, Math.min(10, diff));
  }
  var SEASON_START_MONTH = { winter: 11, spring: 3, summer: 5, autumn: 9 };
  function seasonMonthOffset(today, seasonId) {
    var target = SEASON_START_MONTH[seasonId];
    if (target === undefined) target = today.getMonth();
    return Math.min(10, (target - today.getMonth() + 12) % 12);
  }

  function money(amount) {
    var whole = amount % 1 === 0;
    return '€' + amount.toLocaleString('en-US', { minimumFractionDigits: whole ? 0 : 2, maximumFractionDigits: whole ? 0 : 2 });
  }
  function plural(count, one, many) { return count + ' ' + (count === 1 ? one : many); }

  // ---- Pricing -------------------------------------------------------------------------
  var SEASON_BY_MONTH = ['winter', 'winter', 'winter', 'spring', 'spring', 'summer', 'summer', 'summer', 'summer', 'autumn', 'autumn', 'winter'];
  var rates = data.rates || { weekendUplift: 80, holidayUplift: 140 };

  function nightlyRate(iso) {
    var d = parseISODate(iso);
    var month = d.getMonth();
    var day = d.getDate();
    var dow = d.getDay();
    var rate = 760;
    (data.seasons || []).forEach(function (season) {
      if (season.id === SEASON_BY_MONTH[month]) rate = season.nightlyFrom;
    });
    if ((month === 11 && day >= 22) || (month === 0 && day <= 4)) rate += rates.holidayUplift;
    if (dow === 5 || dow === 6) rate += rates.weekendUplift;
    return rate;
  }

  function rangeContainsBooked(checkIn, checkOut, booked) {
    var nights = diffNights(checkIn, checkOut);
    if (nights <= 0) return true;
    var start = parseISODate(checkIn);
    for (var i = 0; i < nights; i++) {
      if (booked.has(toISODate(addDays(start, i)))) return true;
    }
    return false;
  }

  function stayPricing(checkIn, checkOut, guests, addonIds) {
    if (!checkIn || !checkOut) return null;
    var nights = diffNights(checkIn, checkOut);
    if (nights <= 0) return null;

    var start = parseISODate(checkIn);
    var nightlySubtotal = 0;
    for (var i = 0; i < nights; i++) nightlySubtotal += nightlyRate(toISODate(addDays(start, i)));

    var addons = (data.addons || []).filter(function (a) { return addonIds.indexOf(a.id) !== -1; }).map(function (a) {
      return { id: a.id, name: a.name, cost: a.unit === 'per guest' ? a.price * guests : a.price };
    });
    var addonsTotal = addons.reduce(function (sum, a) { return sum + a.cost; }, 0);
    var cleaningFee = Number(meta.cleaningFee) || 0;
    var touristTax = nights * guests * (Number(meta.touristTaxPerGuestNight) || 0);

    return {
      nights: nights,
      nightlySubtotal: nightlySubtotal,
      averageNightlyRate: Math.round(nightlySubtotal / nights),
      addons: addons,
      cleaningFee: cleaningFee,
      touristTax: touristTax,
      total: nightlySubtotal + addonsTotal + cleaningFee + touristTax,
    };
  }

  function findNextAvailableRange(today, booked, nights, preferWeekend) {
    for (var offset = 1; offset < 90; offset++) {
      var start = addDays(today, offset);
      if (preferWeekend && start.getDay() !== 5) continue;
      var checkIn = toISODate(start);
      var checkOut = toISODate(addDays(start, nights));
      if (!rangeContainsBooked(checkIn, checkOut, booked)) return { checkIn: checkIn, checkOut: checkOut };
    }
    return null;
  }

  // ---- Stay state ----------------------------------------------------------------------
  var now = new Date();
  var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  var listeners = [];
  var state = {};

  function set(patch) {
    Object.keys(patch).forEach(function (key) { state[key] = patch[key]; });
    listeners.forEach(function (fn) { fn(state); });
  }
  function on(fn) { listeners.push(fn); fn(state); }

  function pricing() { return stayPricing(state.checkIn, state.checkOut, state.guests, state.addons); }

  // ---- Smooth scrolling + GSAP ---------------------------------------------------------
  var gsap = window.gsap;
  var ScrollTrigger = window.ScrollTrigger;
  var lenis = null;
  if (gsap && ScrollTrigger) gsap.registerPlugin(ScrollTrigger);

  if (!prefersReducedMotion() && window.Lenis && gsap) {
    lenis = new window.Lenis({
      duration: 1.15,
      easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
      smoothWheel: true,
    });
    if (ScrollTrigger) lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
    gsap.ticker.lagSmoothing(0);
  }

  function scrollToEl(el) {
    if (!el) return;
    if (lenis) lenis.scrollTo(el);
    else el.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
  }
  function scrollToTop(immediate) {
    if (lenis) lenis.scrollTo(0, { immediate: !!immediate });
    else window.scrollTo({ top: 0, behavior: immediate ? 'auto' : 'smooth' });
  }
  function jumpToBooking() {
    var book = document.getElementById('book');
    if (book) scrollToEl(book);
    else window.location.href = (data.home || '/') + '#book'; // from About, Contact…: go to the homepage calendar
  }

  document.addEventListener('click', function (event) {
    if (event.target.closest('[data-jump-book]')) jumpToBooking();
    if (event.target.closest('[data-scroll-top]')) scrollToTop(false);
  });

  // Arriving with #book (or another section) from another page: the browser jumps before the
  // hero's scroll animation has added its height, so jump again once the layout is final.
  if (window.location.hash.length > 1) {
    window.addEventListener('load', function () {
      var target = document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
      if (!target) return;
      if (ScrollTrigger) ScrollTrigger.refresh();
      window.setTimeout(function () {
        if (lenis) lenis.scrollTo(target, { immediate: true });
        else target.scrollIntoView();
      }, 60);
    });
  }

  // The preloader hides itself via CSS; remove it from the DOM once its fade has finished.
  var preloader = $('.slv-preloader');
  if (preloader) window.setTimeout(function () { preloader.remove(); }, 1300);

  window.Solvang = {
    data: data,
    meta: meta,
    today: today,
    state: state,
    set: set,
    on: on,
    pricing: pricing,
    $: $,
    $$: $$,
    swap: swap,
    show: show,
    escapeHtml: escapeHtml,
    prefersReducedMotion: prefersReducedMotion,
    gsap: gsap,
    ScrollTrigger: ScrollTrigger,
    lenis: lenis,
    scrollToEl: scrollToEl,
    scrollToTop: scrollToTop,
    jumpToBooking: jumpToBooking,
    toISODate: toISODate,
    parseISODate: parseISODate,
    addDays: addDays,
    diffNights: diffNights,
    formatShortDate: formatShortDate,
    formatFullDate: formatFullDate,
    cancellationCutoff: cancellationCutoff,
    monthOffsetForDate: monthOffsetForDate,
    seasonMonthOffset: seasonMonthOffset,
    money: money,
    plural: plural,
    nightlyRate: nightlyRate,
    rangeContainsBooked: rangeContainsBooked,
    stayPricing: stayPricing,
    findNextAvailableRange: findNextAvailableRange,
  };
})();
