/**
 * Hero walkthrough.
 * Desktop: scrolling scrubs the glass-entry video (exterior → hearth) while the hero is pinned.
 * Everywhere: room buttons play short walkthrough clips between rooms.
 */
(function () {
  'use strict';
  var S = window.Solvang;
  var hero = S.$('[data-hero]');
  if (!hero) return;

  var videoBase = hero.getAttribute('data-video-base');
  var entryVideo = S.$('[data-hero-entry]', hero);
  var walkVideo = S.$('[data-hero-walk]', hero);

  var CLIPS = {
    'hearth-to-kitchen': 'hearth-to-kitchen.mp4',
    'kitchen-to-hearth': 'kitchen-to-hearth.mp4',
    'hearth-to-sauna': 'hearth-to-sauna.mp4',
    'sauna-to-hearth': 'sauna-to-hearth.mp4',
    'hearth-to-exterior': 'hearth-to-exterior.mp4',
  };

  var activeRoom = 'exterior';
  var scrollProgress = 0;
  var walkingClip = null;
  var isWalking = false;
  var scrollTrigger = null;

  function render() {
    var isExterior = activeRoom === 'exterior';
    var showExteriorOverlay = isExterior && scrollProgress < 0.22 && !isWalking;
    var showRoomCard = !isExterior && !isWalking;

    S.show(walkVideo, !!walkingClip);
    S.show(S.$('[data-hero-bedroom]', hero), activeRoom === 'bedroom' && !isWalking);
    S.swap(S.$('[data-hero-vignette]', hero), isWalking);
    S.show(S.$('[data-hero-outside]', hero), !isExterior && !isWalking);
    S.swap(S.$('[data-hero-spec]', hero), showExteriorOverlay);
    S.swap(S.$('[data-hero-lockup]', hero), showExteriorOverlay);
    S.show(S.$('[data-hero-exterior-bar]', hero), showExteriorOverlay);
    S.$$('[data-hero-room]', hero).forEach(function (card) {
      S.show(card, showRoomCard && card.getAttribute('data-hero-room') === activeRoom);
    });
  }

  function setRoom(room) { activeRoom = room; render(); }

  // Play a forward or reversed walkthrough clip, then land in `destination`.
  function playWalkClip(clip, destination, onComplete) {
    if (S.prefersReducedMotion()) {
      walkingClip = null;
      isWalking = false;
      setRoom(destination);
      if (onComplete) onComplete();
      return;
    }

    walkingClip = clip;
    isWalking = true;
    // Phones and tablets get the 720p encodes (a quarter of the bytes); desktop the 1600px ones.
    walkVideo.src = videoBase + (window.matchMedia('(min-width: 1024px)').matches ? '' : '720/') + CLIPS[clip];
    render();

    var done = false;
    var finish = function () {
      if (done) return;
      done = true;
      window.clearTimeout(fallback);
      walkVideo.onloadeddata = null;
      isWalking = false;
      activeRoom = destination;
      // Kitchen and sauna keep the clip's last frame as their backdrop.
      if (destination === 'hearth' || destination === 'exterior') walkingClip = null;
      render();
      if (onComplete) onComplete();
    };

    // If the clip can't start within 4 s (slow network, background tab), skip to the room.
    var fallback = window.setTimeout(function () { if (walkVideo.paused) finish(); }, 4000);

    var start = function () {
      walkVideo.currentTime = 0;
      walkVideo.playbackRate = 1.4;
      walkVideo.onended = finish;
      walkVideo.play().catch(finish);
    };

    if (walkVideo.readyState >= 2) {
      start();
    } else {
      walkVideo.onloadeddata = function () { walkVideo.onloadeddata = null; start(); };
      walkVideo.load();
    }
  }

  function navigate(target) {
    if (isWalking || target === activeRoom) return;

    // Stepping inside from the exterior
    if (activeRoom === 'exterior' && target === 'hearth') {
      if (scrollTrigger) {
        // Desktop: the scroll scrub does the walk-in.
        if (S.lenis) S.lenis.scrollTo(scrollTrigger.end - 4);
        else window.scrollTo({ top: scrollTrigger.end - 4, behavior: 'smooth' });
        return;
      }
      if (!S.prefersReducedMotion()) {
        isWalking = true;
        render();
        entryVideo.currentTime = 0;
        entryVideo.playbackRate = 1.35;
        entryVideo.onended = function () { isWalking = false; setRoom('hearth'); };
        entryVideo.play().catch(function () { isWalking = false; setRoom('hearth'); });
      } else {
        setRoom('hearth');
      }
      return;
    }

    // Back outside: reversed glass-exit clip, then reset scroll to the top
    if (target === 'exterior') {
      playWalkClip('hearth-to-exterior', 'exterior', function () {
        entryVideo.currentTime = 0;
        if (scrollTrigger) S.scrollToTop(true);
      });
      return;
    }

    var route = activeRoom + '>' + target;
    var clips = {
      'hearth>kitchen': 'hearth-to-kitchen',
      'kitchen>hearth': 'kitchen-to-hearth',
      'hearth>sauna': 'hearth-to-sauna',
      'sauna>hearth': 'sauna-to-hearth',
      'kitchen>sauna': 'hearth-to-sauna',
      'bedroom>kitchen': 'hearth-to-kitchen',
    };
    if (clips[route]) {
      playWalkClip(clips[route], target);
      return;
    }

    // Still-photo transition (primary suite ↔ hearth)
    walkingClip = null;
    setRoom(target);
  }

  hero.addEventListener('click', function (event) {
    var button = event.target.closest('[data-hero-go]');
    if (button) navigate(button.getAttribute('data-hero-go'));
  });

  // Desktop: pin the hero and scrub the entry video 1:1 with scroll.
  if (S.gsap && S.ScrollTrigger) {
    S.gsap.matchMedia().add('(min-width: 1024px) and (prefers-reduced-motion: no-preference)', function () {
      var target = 0;
      var rafId = 0;
      // Scrubbing needs the whole clip buffered; phones keep preload="metadata".
      if (entryVideo.preload !== 'auto') { entryVideo.preload = 'auto'; entryVideo.load(); }
      var sync = function () {
        if (entryVideo.readyState >= 2 && isFinite(entryVideo.duration)) {
          var diff = target * entryVideo.duration - entryVideo.currentTime;
          if (Math.abs(diff) > 0.015) entryVideo.currentTime += diff * 0.22;
        }
        rafId = window.requestAnimationFrame(sync);
      };
      rafId = window.requestAnimationFrame(sync);

      scrollTrigger = S.ScrollTrigger.create({
        trigger: hero,
        start: 'top top',
        end: '+=160%',
        pin: true,
        scrub: true,
        onUpdate: function (self) {
          target = self.progress;
          var wasOverlay = scrollProgress < 0.22;
          scrollProgress = self.progress;
          if (self.progress >= 0.86 && activeRoom === 'exterior') {
            setRoom('hearth');
          } else if (self.progress < 0.2 && activeRoom !== 'exterior') {
            isWalking = false;
            walkingClip = null;
            setRoom('exterior');
          } else if (wasOverlay !== scrollProgress < 0.22) {
            render();
          }
        },
      });

      return function () {
        window.cancelAnimationFrame(rafId);
        scrollTrigger = null;
      };
    });
  }

  render();
})();
