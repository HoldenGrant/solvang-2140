/**
 * Booking: availability calendar, stay ledger, checkout dialog, reservation banner.
 *
 * With the solvang-booking plugin active (window.SOLVANG.api set), booked dates come from
 * GET {api}availability and "Request to book" POSTs to {api}reservations: the server re-prices
 * the stay and holds the dates. Without the plugin it falls back to the prototype's demo
 * (generated booked dates kept in localStorage, nothing saved).
 */
(function () {
  'use strict';
  var S = window.Solvang;
  var section = S.$('[data-booking]');
  if (!section) return;

  var meta = S.meta;
  var minNights = Number(meta.minNights) || 2;
  var maxGuests = Number(meta.maxGuests) || 6;
  var STORAGE_BOOKED = 'solvang2140_booked_dates';
  var STORAGE_RECENT = 'solvang2140_recent_reservation';

  // ---- Initial state -------------------------------------------------------------------
  function demoBookedDates() {
    var booked = new Set();
    [[2, 5], [11, 14], [19, 23], [28, 32], [39, 43], [51, 55], [66, 70]].forEach(function (block) {
      for (var offset = block[0]; offset <= block[1]; offset++) booked.add(S.toISODate(S.addDays(S.today, offset)));
    });
    return booked;
  }
  function readJSON(key) {
    try { var raw = window.localStorage.getItem(key); return raw ? JSON.parse(raw) : null; } catch (e) { return null; }
  }
  function writeJSON(key, value) {
    try {
      if (value === null) window.localStorage.removeItem(key);
      else window.localStorage.setItem(key, JSON.stringify(value));
    } catch (e) { /* storage unavailable */ }
  }

  var API = S.data.api || null;
  var booked = new Set();
  if (!API) {
    booked = demoBookedDates();
    (readJSON(STORAGE_BOOKED) || []).forEach(function (iso) { if (typeof iso === 'string') booked.add(iso); });
  }

  var params = new URLSearchParams(window.location.search);
  var isIso = function (v) { return !!v && /^\d{4}-\d{2}-\d{2}$/.test(v); };
  var initialRange = S.findNextAvailableRange(S.today, booked, 3, false);
  var qGuests = Number(params.get('guests'));

  var recentReservation = readJSON(STORAGE_RECENT);

  S.set({
    booked: booked,
    checkIn: isIso(params.get('in')) ? params.get('in') : (initialRange ? initialRange.checkIn : null),
    checkOut: isIso(params.get('out')) ? params.get('out') : (initialRange ? initialRange.checkOut : null),
    guests: Number.isInteger(qGuests) && qGuests >= 1 && qGuests <= maxGuests ? qGuests : 2,
    addons: [], // transparent default: nothing pre-selected
    monthOffset: 0,
  });

  // Real availability from the plugin. The page renders right away with no booked dates,
  // then fills them in. If the selection now overlaps a booking: on first load, quietly move
  // the default (non-URL) suggestion; otherwise clear it and say why.
  var hasUrlDates = isIso(params.get('in')) && isIso(params.get('out'));
  function loadAvailability(initial) {
    if (!API) return Promise.resolve();
    var from = S.toISODate(S.today);
    var to = S.toISODate(new Date(S.today.getFullYear(), S.today.getMonth() + 13, 1));
    return fetch(API + 'availability?from=' + from + '&to=' + to, { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
      .then(function (data) {
        var next = new Set(data.booked || []);
        var st = S.state;
        var patch = { booked: next };
        if (st.checkIn && st.checkOut && S.rangeContainsBooked(st.checkIn, st.checkOut, next)) {
          var range = initial && !hasUrlDates ? S.findNextAvailableRange(S.today, next, 3, false) : null;
          patch.checkIn = range ? range.checkIn : null;
          patch.checkOut = range ? range.checkOut : null;
          if (!range) setFeedback('Some of those dates were just booked. Please choose new dates.');
        }
        S.set(patch);
      })
      .catch(function () {
        setFeedback('We couldn’t load live availability. Refresh the page to try again.');
      });
  }

  var fallbackRate = S.nightlyRate(S.toISODate(S.addDays(S.today, 1)));

  // ---- Calendar ------------------------------------------------------------------------
  var grid = S.$('[data-cal-grid]', section);
  var hoverIso = null;
  var feedback = null;

  // Day-cell classes (kept here as full strings so the Tailwind build includes them).
  var CELL = 'relative flex h-[52px] flex-col items-center justify-center rounded-lg text-xs transition-all ';
  var CELL_ENDPOINT = 'bg-spruce font-semibold text-white shadow-xs active:scale-95';
  var CELL_PREVIEW = 'bg-spruce/85 font-semibold text-white';
  var CELL_RANGE = 'bg-spruce-soft font-medium text-basalt hover:bg-[#CFE0D6]';
  var CELL_DISABLED = 'cursor-not-allowed bg-[#F5F7F4] text-lichen-soft';
  var CELL_OPEN = 'cursor-pointer text-basalt hover:z-10 hover:scale-[1.05] hover:bg-stone-bg hover:ring-1 hover:ring-spruce/50 active:scale-95';
  var WEEKDAYS = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

  function setFeedback(message) { feedback = message; renderCalendarMessages(); }

  function renderCalendarMessages() {
    var st = S.state;
    S.show(S.$('[data-cal-guidance]', section), !!(st.checkIn && !st.checkOut && !feedback));
    if (st.checkIn) S.$('[data-cal-guidance-date]', section).textContent = S.formatShortDate(st.checkIn);
    S.show(S.$('[data-cal-feedback]', section), !!feedback);
    S.$('[data-cal-feedback-text]', section).textContent = feedback || '';
    S.show(S.$('[data-cal-clear]', section), !!(st.checkIn || st.checkOut));
  }

  function monthLabel(date) { return date.toLocaleDateString('en-US', { month: 'long', year: 'numeric' }); }

  function renderCalendar() {
    var st = S.state;
    var todayIso = S.toISODate(S.today);
    var months = [0, 1].map(function (i) { return new Date(S.today.getFullYear(), S.today.getMonth() + st.monthOffset + i, 1); });
    var effectiveEnd = st.checkOut || (st.checkIn && hoverIso && hoverIso > st.checkIn ? hoverIso : null);

    S.$('[data-cal-range-label]', section).textContent = monthLabel(months[0]) + ' — ' + monthLabel(months[1]);
    S.$('[data-cal-prev]', section).disabled = st.monthOffset === 0;
    S.$('[data-cal-next]', section).disabled = st.monthOffset >= 10;

    grid.innerHTML = months.map(function (first) {
      var year = first.getFullYear();
      var month = first.getMonth();
      var leading = (first.getDay() + 6) % 7;
      var days = new Date(year, month + 1, 0).getDate();
      var html = '<div><div class="mb-3 text-center text-sm font-semibold text-basalt">' + monthLabel(first) + '</div>' +
        '<div class="grid grid-cols-7 gap-1 text-center">' +
        WEEKDAYS.map(function (d) { return '<div class="pb-1.5 font-mono-tabular text-[11px] font-medium tracking-[0.08em] text-lichen uppercase">' + d + '</div>'; }).join('');

      for (var i = 0; i < leading; i++) html += '<div class="h-[52px]"></div>';

      for (var day = 1; day <= days; day++) {
        var iso = S.toISODate(new Date(year, month, day));
        var isPast = iso < todayIso;
        var isBooked = st.booked.has(iso);
        var isEndpoint = st.checkIn === iso || st.checkOut === iso;
        var inRange = !!(st.checkIn && effectiveEnd && iso > st.checkIn && iso < effectiveEnd);
        var isPreviewEnd = !st.checkOut && st.checkIn && hoverIso === iso && iso > st.checkIn;
        // A reserved day can still be a morning check-out if the stay is long enough and clear.
        var checkoutOnBooked = !!(st.checkIn && !st.checkOut && iso > st.checkIn && isBooked &&
          S.diffNights(st.checkIn, iso) >= minNights && !S.rangeContainsBooked(st.checkIn, iso, st.booked));
        var rate = S.nightlyRate(iso);
        var disabled = isPast || (isBooked && !checkoutOnBooked);

        var cls = CELL + (isEndpoint ? CELL_ENDPOINT
          : isPreviewEnd && !disabled ? CELL_PREVIEW
          : inRange ? CELL_RANGE
          : disabled ? CELL_DISABLED
          : CELL_OPEN);
        var status = isPast ? 'Unavailable' : checkoutOnBooked ? 'Morning check-out only' : isBooked ? 'Reserved' : '€' + rate + ' per night';
        var strike = isBooked && !checkoutOnBooked && !isPast;
        var showRate = !isPast && (!isBooked || checkoutOnBooked);

        html += '<button type="button" class="' + cls + '"' + (disabled ? ' disabled' : '') +
          ' data-day="' + iso + '" data-blocked="' + (isBooked && !checkoutOnBooked) + '"' +
          ' aria-pressed="' + isEndpoint + '" aria-label="' + S.formatFullDate(iso) + ' — ' + status + '">' +
          '<span class="' + (strike ? 'line-through decoration-lichen-soft' : '') + '">' + day + '</span>' +
          (showRate ? '<span class="font-mono-tabular mt-0.5 text-[11px] leading-none ' +
            (isEndpoint || isPreviewEnd ? 'text-white/90' : 'text-lichen') + '">' +
            (checkoutOnBooked ? 'out' : '€' + rate) + '</span>' : '') +
          '</button>';
      }
      return html + '</div></div>';
    }).join('');

    renderCalendarMessages();
  }

  function onDayClick(iso, isBlocked) {
    var st = S.state;
    feedback = null;
    if (!st.checkIn || st.checkOut || iso <= st.checkIn) {
      if (isBlocked) {
        setFeedback(!st.checkIn || st.checkOut
          ? 'That arrival date is already reserved. Choose an open date.'
          : 'That date is reserved. Pick an open arrival date.');
        return;
      }
      hoverIso = null;
      S.set({ checkIn: iso, checkOut: null });
      return;
    }
    if (S.diffNights(st.checkIn, iso) < minNights) {
      setFeedback('Minimum stay is ' + minNights + ' nights. Select a departure date at least ' + minNights + ' nights after ' + S.formatShortDate(st.checkIn) + '.');
      return;
    }
    if (S.rangeContainsBooked(st.checkIn, iso, st.booked)) {
      setFeedback('Your selected dates overlap an existing reservation. Choose continuous open nights.');
      return;
    }
    hoverIso = null;
    S.set({ checkOut: iso });
  }

  grid.addEventListener('click', function (event) {
    var cell = event.target.closest('[data-day]');
    if (cell && !cell.disabled) onDayClick(cell.getAttribute('data-day'), cell.getAttribute('data-blocked') === 'true');
  });
  grid.addEventListener('mouseover', function (event) {
    var cell = event.target.closest('[data-day]');
    var st = S.state;
    if (!cell || cell.disabled || !st.checkIn || st.checkOut) return;
    var iso = cell.getAttribute('data-day');
    if (iso > st.checkIn && iso !== hoverIso) { hoverIso = iso; renderCalendar(); }
  });
  grid.addEventListener('mouseleave', function () {
    if (hoverIso) { hoverIso = null; renderCalendar(); }
  });

  S.$('[data-cal-prev]', section).addEventListener('click', function () { S.set({ monthOffset: Math.max(0, S.state.monthOffset - 1) }); });
  S.$('[data-cal-next]', section).addEventListener('click', function () { S.set({ monthOffset: Math.min(10, S.state.monthOffset + 1) }); });
  S.$('[data-cal-clear]', section).addEventListener('click', function () { feedback = null; S.set({ checkIn: null, checkOut: null }); });
  S.$$('[data-cal-preset]', section).forEach(function (button) {
    button.addEventListener('click', function () {
      var weekend = button.getAttribute('data-cal-preset') === 'weekend';
      var found = S.findNextAvailableRange(S.today, S.state.booked, weekend ? 2 : 4, weekend);
      if (!found) { setFeedback('No continuous window found in the next 90 days.'); return; }
      feedback = null;
      S.set({ checkIn: found.checkIn, checkOut: found.checkOut, monthOffset: S.monthOffsetForDate(S.today, found.checkIn) });
    });
  });

  // ---- Ledger --------------------------------------------------------------------------
  function breakdownHtml(p, labels) {
    var row = function (label, value, muted) {
      return '<div class="flex justify-between ' + (muted ? 'text-lichen' : 'text-basalt') + '"><span class="pr-2">' + label +
        '</span><span class="font-mono-tabular shrink-0' + (muted ? '' : ' font-medium') + '">' + value + '</span></div>';
    };
    return row(p.nights + ' nights × ' + S.money(p.averageNightlyRate) + ' avg', S.money(p.nightlySubtotal), false) +
      p.addons.map(function (a) { return row(S.escapeHtml(a.name), S.money(a.cost), true); }).join('') +
      row(labels.cleaning, S.money(p.cleaningFee), true) +
      row(labels.tax, S.money(p.touristTax), true) +
      '<div class="mt-3 flex items-baseline justify-between border-t border-mist pt-3 text-sm font-semibold text-basalt">' +
      '<span>Total (incl. VAT)</span><span data-total class="font-mono-tabular inline-block origin-right text-lg">' + S.money(p.total) + '</span></div>';
  }

  var addonsOpen = false;
  var lastTotal = null;

  function bind(name, text) { S.$$('[data-bind="' + name + '"]').forEach(function (el) { el.textContent = text; }); }

  function renderLedger() {
    var st = S.state;
    var p = S.pricing();

    bind('avg-rate', S.money(p ? p.averageNightlyRate : fallbackRate));
    bind('stay-label', st.checkIn && st.checkOut ? S.formatShortDate(st.checkIn) + '–' + S.formatShortDate(st.checkOut) : st.guests + ' guests');
    bind('check-in', st.checkIn ? S.formatShortDate(st.checkIn) : 'Select date');
    bind('check-out', st.checkOut ? S.formatShortDate(st.checkOut) : 'Select date');
    bind('guests', String(st.guests));
    bind('guests-label', S.plural(st.guests, 'guest', 'guests'));
    bind('addon-count', String(st.addons.length));

    S.$('[data-guests="-1"]', section).disabled = st.guests <= 1;
    S.$('[data-guests="1"]', section).disabled = st.guests >= maxGuests;

    S.$$('[data-addon]', section).forEach(function (button) {
      var active = st.addons.indexOf(button.getAttribute('data-addon')) !== -1;
      S.swap(button, active);
      S.swap(S.$('[data-addon-box]', button), active);
      S.show(S.$('[data-addon-check]', button), active);
      button.setAttribute('aria-pressed', String(active));
    });

    var breakdown = S.$('[data-ledger-breakdown]', section);
    S.show(breakdown, !!p);
    S.show(S.$('[data-ledger-empty]', section), !p);
    if (p) {
      breakdown.innerHTML = breakdownHtml(p, { cleaning: 'Final preparation &amp; linen service', tax: 'South Tyrol local visitor tax' });
      if (lastTotal !== null && lastTotal !== p.total && S.gsap && !S.prefersReducedMotion()) {
        S.gsap.fromTo(S.$('[data-total]', breakdown), { scale: 1.07, color: '#1E3F32' }, { scale: 1, color: '#171C19', duration: 0.4, ease: 'expo.out' });
      }
    }
    lastTotal = p ? p.total : null;

    var proceed = S.$('[data-checkout-open]', section);
    proceed.disabled = !p;
    S.$('[data-checkout-label]', section).textContent = p ? 'Continue to guest details' : 'Select dates to reserve';
  }

  section.addEventListener('click', function (event) {
    var stepper = event.target.closest('[data-guests]');
    if (stepper) {
      var next = S.state.guests + Number(stepper.getAttribute('data-guests'));
      S.set({ guests: Math.max(1, Math.min(maxGuests, next)) });
    }
    var addon = event.target.closest('[data-addon]');
    if (addon) {
      var id = addon.getAttribute('data-addon');
      var list = S.state.addons.slice();
      var at = list.indexOf(id);
      if (at === -1) list.push(id); else list.splice(at, 1);
      S.set({ addons: list });
    }
  });

  var addonsToggle = S.$('[data-addons-toggle]', section);
  addonsToggle.addEventListener('click', function () {
    addonsOpen = !addonsOpen;
    addonsToggle.setAttribute('aria-expanded', String(addonsOpen));
    S.show(S.$('[data-addons-list]', section), addonsOpen);
    S.$('[data-addons-chevron]', section).classList.toggle('rotate-180', addonsOpen);
  });

  // ---- URL deep-linking ----------------------------------------------------------------
  function syncUrl() {
    var st = S.state;
    var q = new URLSearchParams(window.location.search);
    if (st.checkIn) q.set('in', st.checkIn); else q.delete('in');
    if (st.checkOut) q.set('out', st.checkOut); else q.delete('out');
    q.set('guests', String(st.guests));
    window.history.replaceState(null, '', window.location.pathname + '?' + q.toString() + window.location.hash);
  }

  // ---- Reservation banner + .ics -------------------------------------------------------
  function buildIcs(r) {
    return [
      'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Solvang 2140//Alpine Cabin Reservation//EN', 'BEGIN:VEVENT',
      'UID:' + r.code + '@solvang2140.it',
      'DTSTART;VALUE=DATE:' + r.checkIn.replace(/-/g, ''),
      'DTEND;VALUE=DATE:' + r.checkOut.replace(/-/g, ''),
      'SUMMARY:' + meta.name + ' — Alpine Cabin Stay (' + r.code + ')',
      'DESCRIPTION:Private reservation for ' + r.guestName + ' (' + r.guests + ' guests). Check-in from ' + meta.checkInTime +
        ', check-out by ' + meta.checkOutTime + '. Coordinates: ' + meta.coordinates + '.',
      'LOCATION:' + meta.name + ', ' + meta.region,
      'END:VEVENT', 'END:VCALENDAR',
    ].join('\r\n');
  }
  function downloadIcs(r) {
    var url = URL.createObjectURL(new Blob([buildIcs(r)], { type: 'text/calendar;charset=utf-8' }));
    var a = document.createElement('a');
    a.href = url;
    a.download = 'solvang-2140-' + r.code.toLowerCase() + '.ics';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  function renderBanner() {
    var banner = S.$('[data-res-banner]', section);
    S.show(banner, !!recentReservation);
    if (!recentReservation) return;
    S.$('[data-res-code]', banner).textContent = recentReservation.code;
    S.$('[data-res-dates]', banner).textContent = S.formatShortDate(recentReservation.checkIn) + ' – ' + S.formatShortDate(recentReservation.checkOut);
    S.$('[data-res-guests]', banner).textContent = S.plural(recentReservation.guests, 'guest', 'guests');
  }
  S.$('[data-res-ics]', section).addEventListener('click', function () { if (recentReservation) downloadIcs(recentReservation); });
  S.$('[data-res-dismiss]', section).addEventListener('click', function () {
    recentReservation = null;
    writeJSON(STORAGE_RECENT, null);
    renderBanner();
  });

  // ---- Checkout dialog -----------------------------------------------------------------
  var dialog = S.$('[data-checkout]');
  var panel = S.$('[data-checkout-panel]', dialog);
  var form = S.$('[data-co-form]', dialog);
  var confirmedView = S.$('[data-co-confirmed]', dialog);
  var confirmed = null;
  var submitting = false;
  var previousFocus = null;
  var co = function (name) { return S.$('[data-co="' + name + '"]', dialog); };

  var MESSAGES = {
    guestName: 'Enter the primary guest’s full name.',
    guestEmail: 'Enter a valid email address for your itinerary and gate PIN.',
    guestPhone: 'Enter at least 7 digits or leave the phone field blank.',
  };
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function fieldError(name) {
    var value = form.elements[name].value.trim();
    if (name === 'guestName') return value.length < 2 ? MESSAGES.guestName : null;
    if (name === 'guestEmail') return !EMAIL.test(value) ? MESSAGES.guestEmail : null;
    if (name === 'guestPhone') return value && value.replace(/\D/g, '').length < 7 ? MESSAGES.guestPhone : null;
    return null;
  }
  function showError(name, message) {
    var input = form.elements[name];
    var el = S.$('[data-error-for="' + name + '"]', form);
    el.textContent = message || '';
    el.hidden = !message;
    input.setAttribute('aria-invalid', String(!!message));
    if (message) input.setAttribute('aria-describedby', el.id); else input.removeAttribute('aria-describedby');
  }

  function animatePanel() {
    if (S.gsap && !S.prefersReducedMotion()) {
      S.gsap.fromTo(panel, { opacity: 0, y: 18, scale: 0.98 }, { opacity: 1, y: 0, scale: 1, duration: 0.32, ease: 'expo.out' });
    }
  }

  function openCheckout() {
    var st = S.state;
    var p = S.pricing();
    if (!p) return;
    previousFocus = document.activeElement;
    confirmed = null;
    form.reset();
    ['guestName', 'guestEmail', 'guestPhone', 'notes'].forEach(function (n) { showError(n, null); });
    setFormError(null);
    form.hidden = false;
    confirmedView.hidden = true;
    S.$('[data-co-title]', dialog).textContent = S.$('[data-co-title]', dialog).getAttribute('data-default');

    co('cutoff').textContent = S.cancellationCutoff(st.checkIn);
    co('check-in').textContent = S.formatFullDate(st.checkIn);
    co('check-out').textContent = S.formatFullDate(st.checkOut);
    co('party').textContent = S.plural(st.guests, 'guest', 'guests') + ' · ' + p.nights + ' nights';
    co('breakdown').innerHTML = breakdownHtml(p, { cleaning: 'Final preparation &amp; linen', tax: 'South Tyrol visitor tax' });
    if (PAY) {
      if (pendingPay && pendingPay.key !== stayKey(st)) abandonPending(false);
      S.$$('[data-co-deposit]', dialog).forEach(function (el) { el.textContent = S.money(depositCents(p.total) / 100); });
    }

    dialog.hidden = false;
    setPaymentError(null);
    S.$('[data-co-submit]', form).disabled = !mountPayment(p.total);
    S.lockScroll(true);
    animatePanel();
    window.setTimeout(function () { form.elements.guestName.focus(); }, 20);
  }

  function closeCheckout() {
    if (dialog.hidden) return;
    dialog.hidden = true;
    S.lockScroll(false);
    if (previousFocus && previousFocus.focus) previousFocus.focus();
    // After booking, clear the just-booked dates from the selection.
    if (recentReservation && S.state.checkIn === recentReservation.checkIn && S.state.checkOut === recentReservation.checkOut) {
      S.set({ checkIn: null, checkOut: null });
    }
  }

  function generateCode() {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    var suffix = '';
    for (var i = 0; i < 4; i++) suffix += chars[Math.floor(Math.random() * chars.length)];
    return 'SLV-' + new Date().getFullYear() + '-' + suffix;
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (submitting) return;
    var firstInvalid = null;
    ['guestName', 'guestEmail', 'guestPhone'].forEach(function (name) {
      var message = fieldError(name);
      showError(name, message);
      if (message && !firstInvalid) firstInvalid = form.elements[name];
    });
    if (firstInvalid) { firstInvalid.focus(); return; }

    var st = S.state;
    if (!st.checkIn || !st.checkOut) { closeCheckout(); return; } // selection changed underneath

    submitting = true;
    setFormError(null);
    setBusy(true);

    if (!API) {
      // Demo mode (plugin inactive): fake a confirmation locally.
      window.setTimeout(function () {
        setBusy(false);
        showConfirmed({
          code: generateCode(), checkIn: st.checkIn, checkOut: st.checkOut, guests: st.guests,
          guestName: form.elements.guestName.value.trim(), guestEmail: form.elements.guestEmail.value.trim(),
          arrivalWindow: form.elements.arrivalWindow.value, total: S.pricing().total,
        });
      }, 320);
      return;
    }

    var flow = PAY ? payAndReserve(st) : postJSON('reservations', reservationBody(st)).then(function (r) {
      if (r.status === 201) return r.body;
      showServerError(r);
      return null;
    });
    flow
      .then(function (reservation) {
        setBusy(false);
        if (reservation) showConfirmed(reservation); // server's code + price are the source of truth
      })
      .catch(function (err) {
        setBusy(false);
        setFormError((err && err.guestMessage) || 'We couldn’t reach the booking server. Check your connection and try again.');
      });
  });

  function postJSON(path, data) {
    return fetch(API + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(data || {}),
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (body) { return { status: res.status, body: body }; });
    });
  }

  function reservationBody(st) {
    return {
      checkIn: st.checkIn,
      checkOut: st.checkOut,
      guests: st.guests,
      addons: st.addons,
      guestName: form.elements.guestName.value.trim(),
      guestEmail: form.elements.guestEmail.value.trim(),
      guestPhone: form.elements.guestPhone.value.trim(),
      arrivalWindow: form.elements.arrivalWindow.value,
      notes: form.elements.notes.value.trim(),
      website: form.elements.website.value, // honeypot
    };
  }

  /** Server said no: highlight fields, show the message; on 409 send the guest back to the calendar. */
  function showServerError(r) {
    var fields = r.body && r.body.data && r.body.data.fields;
    if (fields) {
      var first = null;
      Object.keys(fields).forEach(function (name) {
        if (!form.elements[name]) return;
        showError(name, fields[name]);
        if (!first) first = form.elements[name];
      });
      if (first) first.focus();
    }
    setFormError((r.body && r.body.message) || 'Something went wrong. Please try again.');
    if (r.status === 409) {
      pendingPay = null;
      loadAvailability(false).then(function () {
        closeCheckout();
        setFeedback((r.body && r.body.message) || 'Those dates were just booked. Please pick other dates.');
        S.scrollToEl && S.scrollToEl(section);
      });
    }
  }

  // ---- Stripe deposit --------------------------------------------------------------------
  // Card fields are Stripe's own iframe (Payment Element); card numbers never touch this site.
  // Order: check the card form -> save the request (server creates an authorise-only
  // PaymentIntent) -> stripe.confirmPayment (card authorised, 3-D Secure if the bank asks)
  // -> ask the server to verify with Stripe -> confirmation.
  var PAY = (API && S.data.payments) || null;
  var stripe = null;
  var elements = null;
  var pendingPay = null; // request saved but card not yet authorised: { code, clientSecret, key }

  function depositCents(total) { return Math.round(total * PAY.depositPercent); } // total x % / 100, in cents
  function stayKey(st) { return [st.checkIn, st.checkOut, st.guests, st.addons.slice().sort().join(',')].join('|'); }

  function setPaymentError(message) {
    var el = S.$('[data-co-payment-error]', dialog);
    if (!el) return;
    el.textContent = message || '';
    el.hidden = !message;
  }

  function mountPayment(total) {
    if (!PAY) return true;
    if (!window.Stripe) {
      setFormError('Card payments couldn’t load. Please refresh the page, or allow js.stripe.com in your blocker.');
      return false;
    }
    if (!stripe) {
      stripe = window.Stripe(PAY.key);
      elements = stripe.elements({
        mode: 'payment',
        amount: depositCents(total),
        currency: PAY.currency,
        captureMethod: 'manual',
        paymentMethodTypes: ['card'],
        appearance: {
          theme: 'stripe',
          variables: { colorPrimary: '#1E3F32', colorText: '#171C19', colorDanger: '#9A3412', borderRadius: '12px', fontSizeBase: '14px' },
        },
      });
      var paymentElement = elements.create('payment', {
        layout: 'tabs',
        wallets: { link: 'never' }, // no "save my info with Link" sign-up box
      });
      paymentElement.on('change', function () { setPaymentError(null); });
      paymentElement.mount(S.$('[data-co-payment-element]', dialog));
    } else {
      elements.update({ amount: depositCents(total) });
    }
    return true;
  }

  function payAndReserve(st) {
    var key = stayKey(st);
    return elements.submit()
      .then(function (checked) {
        if (checked.error) throw { guestMessage: 'Please check your card details.' }; // Stripe marks the field itself
        // Retrying after a declined card: reuse the saved request instead of booking twice.
        if (pendingPay && pendingPay.key === key) return pendingPay;
        return postJSON('reservations', reservationBody(st)).then(function (r) {
          if (r.status !== 201 || !r.body.clientSecret) { showServerError(r); return null; }
          pendingPay = { code: r.body.code, clientSecret: r.body.clientSecret, key: key };
          return pendingPay;
        });
      })
      .then(function (pay) {
        if (!pay) return null;
        return stripe.confirmPayment({
          elements: elements,
          clientSecret: pay.clientSecret,
          confirmParams: { return_url: window.location.href },
          redirect: 'if_required', // cards finish here (3-D Secure opens in a popup)
        }).then(function (result) {
          if (result.error) {
            // A card problem can be retried on the same request; anything else (e.g. the
            // request timed out and was released) needs a fresh one next time.
            if (result.error.type !== 'card_error' && result.error.type !== 'validation_error') pendingPay = null;
            setPaymentError(result.error.message); // Stripe's wording is written for guests
            throw { guestMessage: 'Your card wasn’t authorised. Nothing was charged.' };
          }
          return postJSON('reservations/' + pay.code + '/payment', { clientSecret: pay.clientSecret });
        }).then(function (r) {
          if (r.status === 200) { pendingPay = null; return r.body; }
          showServerError(r);
          return null;
        });
      });
  }

  /** Guest went back and changed the stay (or left): release the dates they were holding. */
  function abandonPending(useBeacon) {
    if (!pendingPay) return;
    var url = API + 'reservations/' + pendingPay.code + '/abandon';
    var body = JSON.stringify({ clientSecret: pendingPay.clientSecret });
    pendingPay = null;
    if (useBeacon && navigator.sendBeacon) navigator.sendBeacon(url, new Blob([body], { type: 'application/json' }));
    else fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true }).catch(function () {});
  }
  window.addEventListener('pagehide', function () { abandonPending(true); });

  function setBusy(busy) {
    if (!busy) submitting = false;
    var submit = S.$('[data-co-submit]', form);
    submit.disabled = busy;
    S.show(S.$('[data-co-submit-idle]', form), !busy);
    S.show(S.$('[data-co-submit-busy]', form), busy);
  }

  function setFormError(message) {
    var el = S.$('[data-co-form-error]', form);
    el.textContent = message || '';
    el.hidden = !message;
  }

  function showConfirmed(reservation) {
    confirmed = {
      code: reservation.code,
      status: reservation.status || 'confirmed',
      checkIn: reservation.checkIn,
      checkOut: reservation.checkOut,
      guests: reservation.guests,
      guestName: reservation.guestName,
      guestEmail: reservation.guestEmail,
      arrivalWindow: reservation.arrivalWindow,
      total: reservation.total,
    };

    // Block the nights on the calendar (the server already holds them).
    var nextBooked = new Set(S.state.booked);
    var start = S.parseISODate(confirmed.checkIn);
    for (var i = 0; i < S.diffNights(confirmed.checkIn, confirmed.checkOut); i++) nextBooked.add(S.toISODate(S.addDays(start, i)));
    if (!API) writeJSON(STORAGE_BOOKED, Array.from(nextBooked));
    recentReservation = confirmed;
    writeJSON(STORAGE_RECENT, confirmed);

    S.$('[data-co-title]', dialog).textContent = confirmed.status === 'pending' ? 'Request Received' : 'Reservation Confirmed';
    co('first-name').textContent = confirmed.guestName.split(' ')[0];
    co('email').textContent = confirmed.guestEmail;
    co('code').textContent = confirmed.code;
    co('ci-full').textContent = S.formatFullDate(confirmed.checkIn);
    co('window').textContent = confirmed.arrivalWindow;
    co('co-full').textContent = S.formatFullDate(confirmed.checkOut);
    co('guests-line').textContent = S.plural(confirmed.guests, 'guest', 'guests');
    co('conf-total').textContent = S.money(confirmed.total);
    if (co('conf-deposit')) co('conf-deposit').textContent = reservation.deposit ? S.money(reservation.deposit) : '';
    form.hidden = true;
    confirmedView.hidden = false;
    animatePanel();
    S.$('[data-checkout-close]', dialog).focus();

    S.set({ booked: nextBooked });
    renderBanner();
  }

  // Live validation: show on blur, clear while typing.
  ['guestName', 'guestEmail', 'guestPhone'].forEach(function (name) {
    var input = form.elements[name];
    input.addEventListener('blur', function () { if (input.value.trim()) showError(name, fieldError(name)); });
    input.addEventListener('input', function () { if (input.getAttribute('aria-invalid') === 'true') showError(name, null); });
  });

  function setCopyState(state) {
    S.$$('[data-copy-state]', dialog).forEach(function (el) { el.hidden = el.getAttribute('data-copy-state') !== state; });
  }
  S.$('[data-co-copy]', dialog).addEventListener('click', function () {
    if (!confirmed) return;
    navigator.clipboard.writeText(confirmed.code).then(function () {
      setCopyState('copied');
      window.setTimeout(function () { setCopyState('idle'); }, 2200);
    }, function () {
      setCopyState('failed');
      window.setTimeout(function () { setCopyState('idle'); }, 2600);
    });
  });
  S.$('[data-co-ics]', dialog).addEventListener('click', function () { if (confirmed) downloadIcs(confirmed); });

  S.$('[data-checkout-open]', section).addEventListener('click', openCheckout);
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog || event.target.closest('[data-checkout-close]')) closeCheckout();
  });
  window.addEventListener('keydown', function (event) {
    if (dialog.hidden) return;
    if (event.key === 'Escape') { event.preventDefault(); closeCheckout(); return; }
    if (event.key === 'Tab') {
      var focusable = S.$$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', panel)
        .filter(function (el) { return el.offsetParent !== null; });
      if (!focusable.length) return;
      var first = focusable[0];
      var last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });

  // ---- Wire up -------------------------------------------------------------------------
  var shownOffset = null;
  S.on(function (st) {
    renderCalendar();
    if (shownOffset !== null && shownOffset !== st.monthOffset && S.gsap && !S.prefersReducedMotion()) {
      S.gsap.fromTo(grid, { opacity: 0.55, y: 6 }, { opacity: 1, y: 0, duration: 0.3, ease: 'expo.out' });
    }
    shownOffset = st.monthOffset;
    renderLedger();
    syncUrl();
  });
  renderBanner();
  loadAvailability(true);
})();
