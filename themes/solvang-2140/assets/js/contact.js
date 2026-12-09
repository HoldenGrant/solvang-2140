/**
 * Contact page form → POST {api}contact (solvang-booking plugin). The server validates
 * again, saves the message under Reservations → Messages and emails it to the host.
 */
(function () {
  'use strict';
  var S = window.Solvang;
  var form = S.$('[data-contact-form]');
  var API = S.data.api;
  if (!form || !API) return;

  var sent = S.$('[data-contact-sent]');
  var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  var MESSAGES = {
    name: 'Please enter your name.',
    email: 'Please enter a valid email address so we can reply.',
    message: 'Please write a short message (at least 10 characters).',
  };

  function fieldError(name) {
    var value = form.elements[name].value.trim();
    if (name === 'name') return value.length < 2 ? MESSAGES.name : null;
    if (name === 'email') return EMAIL.test(value) ? null : MESSAGES.email;
    if (name === 'message') return value.length < 10 ? MESSAGES.message : null;
    return null;
  }

  function showError(name, message) {
    var input = form.elements[name];
    var el = S.$('[data-error-for="' + name + '"]', form);
    if (!input || !el) return;
    el.textContent = message || '';
    el.hidden = !message;
    input.setAttribute('aria-invalid', String(!!message));
    if (message) input.setAttribute('aria-describedby', el.id); else input.removeAttribute('aria-describedby');
  }

  function setFormError(message) {
    var el = S.$('[data-contact-form-error]', form);
    el.textContent = message || '';
    el.hidden = !message;
  }

  function setBusy(busy) {
    S.$('[data-contact-submit]', form).disabled = busy;
    S.show(S.$('[data-contact-idle]', form), !busy);
    S.show(S.$('[data-contact-busy]', form), busy);
  }

  var submitting = false;
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if (submitting) return;
    setFormError(null);

    var first = null;
    ['name', 'email', 'message'].forEach(function (name) {
      var message = fieldError(name);
      showError(name, message);
      if (message && !first) first = form.elements[name];
    });
    if (first) { first.focus(); return; }

    submitting = true;
    setBusy(true);
    var body = {
      name: form.elements.name.value.trim(),
      email: form.elements.email.value.trim(),
      dates: form.elements.dates.value.trim(),
      message: form.elements.message.value.trim(),
      website: form.elements.website.value, // honeypot
    };

    fetch(API + 'contact', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(body),
    })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) { return { status: res.status, body: data }; });
      })
      .then(function (r) {
        submitting = false;
        setBusy(false);
        if (r.status === 201) {
          S.$('[data-contact-first-name]', sent).textContent = body.name.split(' ')[0];
          S.$('[data-contact-email]', sent).textContent = body.email;
          form.hidden = true;
          sent.hidden = false;
          sent.focus();
          return;
        }
        var fields = r.body && r.body.data && r.body.data.fields;
        if (fields) Object.keys(fields).forEach(function (name) { showError(name, fields[name]); });
        setFormError((r.body && r.body.message) || 'Something went wrong. Please try again, or email us directly.');
      })
      .catch(function () {
        submitting = false;
        setBusy(false);
        setFormError('We couldn’t send your message. Check your connection and try again, or email us directly.');
      });
  });

  ['name', 'email', 'message'].forEach(function (name) {
    var input = form.elements[name];
    input.addEventListener('blur', function () { if (input.value.trim()) showError(name, fieldError(name)); });
    input.addEventListener('input', function () { if (input.getAttribute('aria-invalid') === 'true') showError(name, null); });
  });
})();
