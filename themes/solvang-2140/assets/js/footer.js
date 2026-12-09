/** Footer: snowfield canvas, Dolomites clock, hearth/snow toggles, pointer glow, magnetic CTA, wordmark. */
(function () {
  'use strict';
  var S = window.Solvang;
  var footer = S.$('[data-footer]');
  if (!footer) return;

  var hearth = true;
  var flurry = false;
  var pointer = { x: -999, y: -999, active: false };

  // ---- Live clock (Europe/Rome) --------------------------------------------------------
  var clock = S.$('[data-footer-clock]', footer);
  var timeFormat;
  try {
    timeFormat = new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Rome', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
  } catch (e) { timeFormat = null; }
  function tick() { clock.textContent = timeFormat ? timeFormat.format(new Date()) : '14:00:00'; }
  tick();
  window.setInterval(tick, 1000);

  // ---- Snowfield -----------------------------------------------------------------------
  var canvas = S.$('[data-footer-snow]', footer);
  var ctx = canvas.getContext && canvas.getContext('2d');
  var flakes = [];
  var width = 0;
  var height = 0;
  var running = false;

  function resize() {
    var rect = footer.getBoundingClientRect();
    width = rect.width;
    height = rect.height;
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = width * dpr;
    canvas.height = height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
  }

  function makeFlakes() {
    var count = flurry ? 140 : 70;
    flakes = [];
    for (var i = 0; i < count; i++) {
      flakes.push({
        x: Math.random() * width,
        y: Math.random() * height,
        r: Math.random() * 2.2 + 0.8,
        vx: (Math.random() - 0.5) * 0.45,
        vy: Math.random() * (flurry ? 1.5 : 0.85) + 0.35,
        alpha: Math.random() * 0.55 + 0.25,
        wobble: Math.random() * Math.PI * 2,
      });
    }
  }

  function render() {
    if (!running) return;
    ctx.clearRect(0, 0, width, height);
    for (var i = 0; i < flakes.length; i++) {
      var f = flakes[i];
      f.wobble += 0.018;
      f.x += f.vx + Math.sin(f.wobble) * 0.35;
      f.y += f.vy;
      if (pointer.active) {
        var dx = f.x - pointer.x;
        var dy = f.y - pointer.y;
        var dist = Math.hypot(dx, dy);
        if (dist < 130 && dist > 1) {
          var force = (130 - dist) / 130;
          f.x += (dx / dist) * force * 2.4;
          f.y += (dy / dist) * force * 1.1;
        }
      }
      if (f.y > height + 8) { f.y = -8; f.x = Math.random() * width; }
      if (f.x > width + 8) f.x = -8;
      if (f.x < -8) f.x = width + 8;
      ctx.beginPath();
      ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
      ctx.fillStyle = hearth ? 'rgba(255, 244, 232, ' + f.alpha + ')' : 'rgba(220, 236, 245, ' + f.alpha + ')';
      ctx.fill();
    }
    window.requestAnimationFrame(render);
  }

  if (ctx && !S.prefersReducedMotion()) {
    resize();
    makeFlakes();
    window.addEventListener('resize', resize);
    // Only animate while the footer is on screen.
    new IntersectionObserver(function (entries) {
      var visible = entries[0].isIntersecting;
      if (visible && !running) { running = true; window.requestAnimationFrame(render); }
      if (!visible) running = false;
    }).observe(footer);
  }

  // ---- Pointer glow + snow repulsion ---------------------------------------------------
  var glow = S.$('[data-footer-glow]', footer);
  footer.addEventListener('mousemove', function (event) {
    var rect = footer.getBoundingClientRect();
    var x = event.clientX - rect.left;
    var y = event.clientY - rect.top;
    pointer = { x: x, y: y, active: true };
    glow.style.setProperty('--glow-x', (x / rect.width) * 100 + '%');
    glow.style.setProperty('--glow-y', (y / rect.height) * 100 + '%');
    glow.style.opacity = '1';
  });
  footer.addEventListener('mouseleave', function () {
    pointer.active = false;
    glow.style.opacity = '0.4';
  });

  // ---- Ambience toggles ----------------------------------------------------------------
  var hearthBtn = S.$('[data-footer-hearth]', footer);
  var snowBtn = S.$('[data-footer-snow-toggle]', footer);
  hearthBtn.addEventListener('click', function () {
    hearth = !hearth;
    [hearthBtn, glow, S.$('[data-footer-tint]', footer), S.$('[data-footer-pulse]', footer)].forEach(function (el) { S.swap(el, hearth); });
    hearthBtn.setAttribute('aria-pressed', String(hearth));
    S.$('[data-footer-hearth-label]', footer).textContent = hearth ? 'On' : 'Off';
  });
  snowBtn.addEventListener('click', function () {
    flurry = !flurry;
    S.swap(snowBtn, flurry);
    snowBtn.setAttribute('aria-pressed', String(flurry));
    S.$('[data-footer-snow-label]', footer).textContent = flurry ? 'flurry' : 'gentle';
    if (ctx && width) makeFlakes();
  });

  // ---- Magnetic CTA --------------------------------------------------------------------
  var cta = S.$('[data-magnetic]', footer);
  cta.addEventListener('pointermove', function (event) {
    // Mouse only: a tap sends one fake move and no "leave", so the button would jump and stay.
    if (event.pointerType !== 'mouse' || S.prefersReducedMotion()) return;
    var rect = cta.getBoundingClientRect();
    var dx = (event.clientX - (rect.left + rect.width / 2)) * 0.16;
    var dy = (event.clientY - (rect.top + rect.height / 2)) * 0.2;
    cta.style.transform = 'translate3d(' + dx + 'px, ' + dy + 'px, 0)';
  });
  cta.addEventListener('pointerleave', function () { cta.style.transform = 'translate3d(0, 0, 0)'; });

  // ---- Kinetic wordmark: hovered letter lifts, neighbours follow -----------------------
  var LIFT = {
    direct: '-translate-y-4 scale-105 text-ember drop-shadow-[0_0_28px_rgba(229,167,108,0.55)]',
    neighbor: '-translate-y-2 text-white/95',
    rest: 'translate-y-0 text-white/40',
  };
  var ALL_LIFT = (LIFT.direct + ' ' + LIFT.neighbor + ' ' + LIFT.rest).split(' ');
  var chars = S.$$('[data-wordmark-char]', footer);
  function lift(hovered) {
    chars.forEach(function (el, i) {
      var distance = hovered === null ? 99 : Math.abs(hovered - i);
      el.classList.remove.apply(el.classList, ALL_LIFT);
      el.classList.add.apply(el.classList, (distance === 0 ? LIFT.direct : distance === 1 ? LIFT.neighbor : LIFT.rest).split(' '));
    });
  }
  chars.forEach(function (el, i) { el.addEventListener('mouseenter', function () { lift(i); }); });
  S.$('[data-wordmark]', footer).addEventListener('mouseleave', function () { lift(null); });

  // ---- Scroll reveals + parallax -------------------------------------------------------
  if (S.gsap && S.ScrollTrigger) {
    S.gsap.matchMedia().add('(prefers-reduced-motion: no-preference)', function () {
      var reveal = { trigger: footer, start: 'top 95%', once: true };
      S.gsap.from(S.$$('.footer-stagger', footer), { y: 24, duration: 0.8, stagger: 0.08, ease: 'expo.out', scrollTrigger: reveal });
      S.gsap.from(chars, { y: 26, duration: 0.75, stagger: 0.03, ease: 'expo.out', scrollTrigger: reveal });
      S.gsap.fromTo(S.$('[data-footer-photo]', footer), { yPercent: -8, scale: 1.12 }, {
        yPercent: 6, scale: 1.04, ease: 'none',
        scrollTrigger: { trigger: footer, start: 'top bottom', end: 'bottom bottom', scrub: true },
      });
    });
  }
})();
