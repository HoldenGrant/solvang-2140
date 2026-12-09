/** Story reveal, gallery cinema + lightbox, floor plan, ridge map, seasons ledger. */
(function () {
  'use strict';
  var S = window.Solvang;
  var gsap = S.gsap;
  var noMotion = '(prefers-reduced-motion: no-preference)';

  // Lock page scroll while a dialog is open (also pauses Lenis smooth scrolling).
  var lockCount = 0;
  function lockScroll(lock) {
    lockCount += lock ? 1 : -1;
    document.body.style.overflow = lockCount > 0 ? 'hidden' : '';
    if (S.lenis) { if (lockCount > 0) S.lenis.stop(); else S.lenis.start(); }
  }
  S.lockScroll = lockScroll;

  // ---- Story: staggered reveal + elevation count-up ------------------------------------
  var story = S.$('[data-story]');
  if (story && gsap && S.ScrollTrigger) {
    gsap.matchMedia().add(noMotion, function () {
      gsap.from(S.$$('.story-reveal', story), {
        y: 24, opacity: 0, duration: 0.85, stagger: 0.12, ease: 'expo.out',
        scrollTrigger: { trigger: story, start: 'top 80%', once: true },
      });

      var elevation = S.$('[data-elevation]', story);
      var finalText = elevation ? elevation.textContent.trim() : '';
      var match = finalText.match(/^([\d,]+)\s*(.*)$/);
      if (match) {
        var end = Number(match[1].replace(/,/g, ''));
        var unit = match[2];
        var counter = { val: Math.max(0, end - 500) };
        gsap.to(counter, {
          val: end, duration: 1.35, ease: 'expo.out',
          scrollTrigger: { trigger: S.$('.spec-ledger', story), start: 'top 88%', once: true },
          onUpdate: function () { elevation.textContent = Math.round(counter.val).toLocaleString('en-US') + ' ' + unit; },
        });
      }
    });
  }

  // ---- Gallery lightbox ----------------------------------------------------------------
  var photos = S.data.gallery || [];
  var lightbox = S.$('[data-lightbox]');
  var lbImg = S.$('[data-lb-img]');
  var lbIndex = null;

  function renderLightbox() {
    var photo = photos[lbIndex];
    S.$('[data-lb-counter]').textContent =
      String(lbIndex + 1).padStart(2, '0') + ' / ' + String(photos.length).padStart(2, '0') + ' · ' + photo.space;
    lbImg.src = photo.src;
    lbImg.alt = photo.title;
    S.$('[data-lb-title]').textContent = photo.title;
    S.$('[data-lb-caption]').textContent = photo.caption;
    if (gsap && !S.prefersReducedMotion()) {
      gsap.fromTo(lbImg, { opacity: 0.3, scale: 0.97 }, { opacity: 1, scale: 1, duration: 0.35, ease: 'expo.out' });
    }
  }
  function openLightbox(index) {
    if (!lightbox || !photos[index]) return;
    var wasOpen = lbIndex !== null;
    lbIndex = index;
    renderLightbox();
    if (!wasOpen) {
      lightbox.hidden = false;
      lockScroll(true);
      S.$('[data-lb-close]').focus();
    }
  }
  function closeLightbox() {
    if (lbIndex === null) return;
    lbIndex = null;
    lightbox.hidden = true;
    lockScroll(false);
  }
  function stepLightbox(delta) { openLightbox((lbIndex + delta + photos.length) % photos.length); }

  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-open-photo]');
    if (opener) openLightbox(Number(opener.getAttribute('data-open-photo')));
  });
  if (lightbox) {
    S.$('[data-lb-close]').addEventListener('click', closeLightbox);
    S.$('[data-lb-prev]').addEventListener('click', function () { stepLightbox(-1); });
    S.$('[data-lb-next]').addEventListener('click', function () { stepLightbox(1); });
    window.addEventListener('keydown', function (event) {
      if (lbIndex === null) return;
      if (event.key === 'Escape') closeLightbox();
      if (event.key === 'ArrowRight') stepLightbox(1);
      if (event.key === 'ArrowLeft') stepLightbox(-1);
    });
  }

  // ---- Gallery cinema (desktop pinned sequence) ----------------------------------------
  var cinema = S.$('[data-cinema]');
  if (cinema && gsap && S.ScrollTrigger) {
    var slides = S.$$('.cinema-slide', cinema);
    var steps = S.$$('[data-cinema-step]', cinema);
    var activeChapter = 0;

    var setChapter = function (index) {
      if (index === activeChapter) return;
      activeChapter = index;
      var slide = slides[index];
      S.$$('[data-cinema-time]', cinema).forEach(function (el) { el.textContent = slide.getAttribute('data-time'); });
      S.$('[data-cinema-chapter]', cinema).textContent = slide.getAttribute('data-chapter');
      S.$('[data-cinema-title]', cinema).textContent = slide.getAttribute('data-title');
      S.$('[data-cinema-caption]', cinema).textContent = slide.getAttribute('data-caption');
      S.$('[data-cinema-open]', cinema).setAttribute('data-open-photo', slide.getAttribute('data-photo'));
      steps.forEach(function (step, i) {
        Array.prototype.forEach.call(step.children, function (el) { S.swap(el, i === index); });
      });
    };

    gsap.matchMedia().add('(min-width: 1024px) and ' + noMotion, function () {
      var imgs = slides.map(function (slide) { return S.$('.cinema-img', slide); });
      gsap.set(slides, { opacity: 0, zIndex: 0 });
      gsap.set(slides[0], { opacity: 1, zIndex: 2 });
      gsap.set(imgs, { scale: 1.08 });
      gsap.set(imgs[0], { scale: 1.02 });

      var timeline = gsap.timeline({
        scrollTrigger: {
          trigger: cinema, start: 'top top', end: '+=240%', pin: true, scrub: 0.65,
          onUpdate: function (self) { setChapter(Math.min(slides.length - 1, Math.floor(self.progress * slides.length))); },
        },
      });

      slides.forEach(function (_, i) {
        if (i === 0) {
          timeline.to(imgs[0], { scale: 1.0, duration: 0.8, ease: 'none' });
        } else {
          timeline
            .to(slides[i], { opacity: 1, zIndex: i + 2, duration: 0.45, ease: 'power2.inOut' }, 'chapter-' + i)
            .fromTo(imgs[i], { scale: 1.09 }, { scale: 1.0, duration: 1.0, ease: 'none' }, 'chapter-' + i)
            .to(slides[i - 1], { opacity: 0, duration: 0.35, ease: 'power1.out' }, 'chapter-' + i + '+=0.15');
        }
      });
    });
  }

  // ---- Floor plan ----------------------------------------------------------------------
  var plan = S.$('[data-floorplan]');
  if (plan) {
    var activeRoom = S.$('[data-fp-room]', plan).getAttribute('data-fp-room');
    var hoveredRoom = null;
    var shownRoom = activeRoom;

    // The other rooms' photos load on first engagement with the plan (pointer, focus or touch).
    // Until then they sit in data-src/srcset, so a visitor who scrolls past downloads one photo, not five.
    var hydrated = false;
    var hydratePhotos = function () {
      if (hydrated) return;
      hydrated = true;
      S.$$('img[data-src]', plan).forEach(function (img) {
        if (img.dataset.sizes) img.sizes = img.dataset.sizes;
        if (img.dataset.srcset) img.srcset = img.dataset.srcset;
        img.src = img.dataset.src;
      });
    };
    ['pointerenter', 'focusin', 'touchstart'].forEach(function (type) {
      plan.addEventListener(type, hydratePhotos, { once: true, passive: true });
    });

    var renderPlan = function () {
      hydratePhotos(); // safety net: any room switch shows a loaded photo
      var display = hoveredRoom || activeRoom;
      S.$$('[data-fp-room]', plan).forEach(function (g) {
        var id = g.getAttribute('data-fp-room');
        g.toggleAttribute('data-selected', id === display);
        g.setAttribute('aria-pressed', String(id === activeRoom));
      });
      S.$$('[data-fp-pill]', plan).forEach(function (pill) {
        var id = pill.getAttribute('data-fp-pill');
        S.swap(pill, id === display);
        S.swap(pill.lastElementChild, id === display);
        pill.setAttribute('aria-pressed', String(id === activeRoom));
      });
      if (display === shownRoom) return;
      shownRoom = display;

      var panel = null;
      S.$$('[data-fp-panel]', plan).forEach(function (p) {
        var match = p.getAttribute('data-fp-panel') === display;
        p.classList.toggle('invisible', !match); // keeps its space: no layout jump between rooms
        p.setAttribute('aria-hidden', String(!match));
        if (match) panel = p;
      });
      S.$('[data-fp-heading]', plan).textContent = panel.getAttribute('data-heading');
      S.$('[data-fp-orientation]', plan).textContent = panel.getAttribute('data-orientation');
      if (gsap && !S.prefersReducedMotion()) {
        gsap.fromTo(S.$('.fp-photo', panel), { opacity: 0.35, scale: 1.04 }, { opacity: 1, scale: 1, duration: 0.45, ease: 'expo.out' });
        gsap.fromTo(S.$('.fp-copy', panel), { opacity: 0.4, y: 8 }, { opacity: 1, y: 0, duration: 0.35, ease: 'expo.out' });
      }
    };

    var roomOf = function (target) {
      var el = target.closest('[data-fp-room], [data-fp-pill]');
      return el ? el.getAttribute('data-fp-room') || el.getAttribute('data-fp-pill') : null;
    };
    plan.addEventListener('mouseover', function (event) {
      var id = roomOf(event.target);
      if (id && id !== hoveredRoom) { hoveredRoom = id; renderPlan(); }
    });
    plan.addEventListener('mouseout', function (event) {
      var from = roomOf(event.target);
      var to = event.relatedTarget ? roomOf(event.relatedTarget) : null;
      if (from && from !== to) { hoveredRoom = to; renderPlan(); }
    });
    plan.addEventListener('click', function (event) {
      var id = roomOf(event.target);
      if (id) { activeRoom = id; renderPlan(); }
    });
    plan.addEventListener('keydown', function (event) {
      var g = event.target.closest('[data-fp-room]');
      if (g && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        activeRoom = g.getAttribute('data-fp-room');
        renderPlan();
      }
    });
  }

  // ---- Ridge site plan -----------------------------------------------------------------
  var ridge = S.$('[data-ridge]');
  if (ridge) {
    var pins = S.$$('[data-ridge-pin]', ridge);
    var selectPin = function (pin) {
      pins.forEach(function (p) {
        var selected = p === pin;
        S.swap(p, selected);
        S.swap(p.firstElementChild, selected);
        p.setAttribute('aria-pressed', String(selected));
      });
      ['tag', 'distance', 'name', 'description'].forEach(function (key) {
        S.$('[data-ridge-' + key + ']', ridge).textContent = pin.getAttribute('data-' + key);
      });
    };
    pins.forEach(function (pin) {
      pin.addEventListener('mouseenter', function () { selectPin(pin); });
      pin.addEventListener('click', function () { selectPin(pin); });
    });
  }

  // ---- Seasons ledger: reveal + jump the calendar to that season ----------------------
  var ledger = S.$('.seasons-ledger');
  if (ledger) {
    if (gsap && S.ScrollTrigger) {
      gsap.matchMedia().add(noMotion, function () {
        gsap.from(S.$$('.season-row', ledger), {
          y: 18, duration: 0.7, stagger: 0.07, ease: 'expo.out',
          scrollTrigger: { trigger: ledger, start: 'top 95%', once: true },
        });
      });
    }
    ledger.addEventListener('click', function (event) {
      var row = event.target.closest('[data-season]');
      if (!row) return;
      S.set({ monthOffset: S.seasonMonthOffset(S.today, row.getAttribute('data-season')) });
      S.jumpToBooking();
    });
  }
})();
