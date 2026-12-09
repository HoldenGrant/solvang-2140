/**
 * Manage Booking page: code + email → POST {api}lookup → show the matching status block.
 * All wording lives in page-my-booking.php; this only picks the block and fills values.
 *
 * Prefill: ?code=SLV-… in the URL fills the code; on the device the guest booked from,
 * the browser's saved copy of the request fills both fields and looks it up straight away.
 */
(function () {
  'use strict';
  var S = window.Solvang;
  var form = S.$('[data-lookup-form]');
  var API = S.data.api;
  if (!form || !API) return;

  var result = S.$('[data-lookup-result]');
  var CODE = /^SLV-?\d{4}-?[A-Z0-9]{4}$/;
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function normaliseCode(value) { return value.toUpperCase().replace(/[^A-Z0-9]/g, '').replace(/^(SLV)(\d{4})([A-Z0-9]{4})$/, '$1-$2-$3'); }
  function lk(name) { return S.$$('[data-lk="' + name + '"]', result); }
  function fill(name, text) { lk(name).forEach(function (el) { el.textContent = text; }); }

  function showError(name, message) {
    var input = form.elements[name];
    var el = S.$('[data-error-for="' + name + '"]', form);
    el.textContent = message || '';
    el.hidden = !message;
    input.setAttribute('aria-invalid', String(!!message));
    if (message) input.setAttribute('aria-describedby', el.id); else input.removeAttribute('aria-describedby');
  }
  function setFormError(message) {
    var el = S.$('[data-lookup-error]', form);
    el.textContent = message || '';
    el.hidden = !message;
  }
  function setBusy(busy) {
    S.$('[data-lookup-submit]', form).disabled = busy;
    S.show(S.$('[data-lookup-idle]', form), !busy);
    S.show(S.$('[data-lookup-busy]', form), busy);
  }

  /** "Thu 11 Mar, 14:30": when an unanswered request expires, in the guest's own time. */
  function formatDeadline(iso) {
    return new Date(iso).toLocaleString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
  }

  function breakdown(p, total) {
    if (!p || !p.nights) return '<div class="flex justify-between text-sm font-semibold text-basalt"><span>Total</span><span class="font-mono-tabular">' + S.money(total) + '</span></div>';
    var row = function (label, value) {
      return '<div class="flex justify-between text-lichen"><span class="pr-2">' + label + '</span><span class="font-mono-tabular shrink-0">' + value + '</span></div>';
    };
    return row(p.nights + ' nights × ' + S.money(p.averageNightlyRate) + ' avg', S.money(p.nightlySubtotal)) +
      (p.addons || []).map(function (a) { return row(S.escapeHtml(a.name), S.money(a.cost)); }).join('') +
      row('Preparation &amp; linen', S.money(p.cleaningFee)) +
      row('Visitor tax', S.money(p.touristTax)) +
      '<div class="mt-2 flex items-baseline justify-between border-t border-mist pt-3 text-sm font-semibold text-basalt"><span>Total (incl. VAT)</span><span class="font-mono-tabular text-base">' + S.money(total) + '</span></div>';
  }

  function render(r) {
    S.$$('[data-lk-badge]', result).forEach(function (el) { el.hidden = el.getAttribute('data-lk-badge') !== r.status; });
    S.$$('[data-lk-copy]', result).forEach(function (el) { el.hidden = el.getAttribute('data-lk-copy') !== r.status; });
    S.$$('[data-lk-if-deposit]', result).forEach(function (el) { el.hidden = !r.deposit; });

    fill('code', r.code);
    fill('first-name', r.firstName);
    fill('hold-until', formatDeadline(r.holdUntil));
    fill('deposit', r.deposit ? S.money(r.deposit) : '');
    fill('cancel-by', S.cancellationCutoff(r.checkIn));
    fill('check-in', S.formatFullDate(r.checkIn));
    fill('check-out', S.formatFullDate(r.checkOut));
    fill('window', r.arrivalWindow || '—');
    lk('breakdown')[0].innerHTML = breakdown(r.pricing, r.total) +
      '<div class="flex justify-between text-lichen"><span>Guests</span><span>' + S.plural(r.guests, 'guest', 'guests') + '</span></div>';

    result.hidden = false;
    result.focus();
  }

  function lookUp() {
    setFormError(null);
    var code = normaliseCode(form.elements.code.value);
    var email = form.elements.email.value.trim();
    var codeError = CODE.test(code) ? null : 'Enter the reference from your confirmation, e.g. SLV-2027-K4QZ.';
    var emailError = EMAIL.test(email) ? null : 'Enter the email address you booked with.';
    showError('code', codeError);
    showError('email', emailError);
    if (codeError || emailError) { (codeError ? form.elements.code : form.elements.email).focus(); return; }
    form.elements.code.value = code;

    setBusy(true);
    fetch(API + 'lookup', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ code: code, email: email }),
    })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (body) { return { status: res.status, body: body }; });
      })
      .then(function (r) {
        setBusy(false);
        if (r.status === 200) { render(r.body); return; }
        result.hidden = true;
        setFormError((r.body && r.body.message) || 'Something went wrong. Please try again.');
      })
      .catch(function () {
        setBusy(false);
        setFormError('We couldn’t reach the booking server. Check your connection and try again.');
      });
  }

  form.addEventListener('submit', function (event) { event.preventDefault(); lookUp(); });

  // ---- Prefill -------------------------------------------------------------------------
  var fromUrl = new URLSearchParams(window.location.search).get('code');
  var saved = null;
  try { saved = JSON.parse(window.localStorage.getItem('solvang2140_recent_reservation') || 'null'); } catch (e) { /* storage blocked */ }

  if (saved && saved.code && saved.guestEmail && (!fromUrl || normaliseCode(fromUrl) === saved.code)) {
    form.elements.code.value = saved.code;
    form.elements.email.value = saved.guestEmail;
    lookUp(); // same device that booked: show the status straight away
  } else if (fromUrl) {
    form.elements.code.value = normaliseCode(fromUrl);
    form.elements.email.focus();
  }
})();
