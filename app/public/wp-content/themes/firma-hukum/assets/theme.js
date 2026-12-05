(function(){
  'use strict';
  var b = document.querySelector('.menu-toggle');
  var n = document.querySelector('.main-nav');
  if (b && n) {
    b.addEventListener('click', function(){
      var open = b.getAttribute('aria-expanded') === 'true';
      var openLabel = b.getAttribute('data-open-label') || 'Buka menu';
      var closeLabel = b.getAttribute('data-close-label') || 'Tutup menu';
      b.setAttribute('aria-expanded', String(!open));
      b.setAttribute('aria-label', open ? openLabel : closeLabel);
      n.classList.toggle('open', !open);
    });
  }

  var waWrap = document.querySelector('.wa-float');
  if (!waWrap) return;
  var waToggle = waWrap.querySelector('.wa-toggle');
  var waBox = waWrap.querySelector('.wa-box');
  var waClose = waWrap.querySelector('.wa-close');
  var waInput = waWrap.querySelector('.wa-input');
  var waSend = waWrap.querySelector('.wa-send');
  var waBase = waWrap.getAttribute('data-wa-base') || '';
  var waDefault = waWrap.getAttribute('data-wa-default') || '';

  function setWaOpen(open) {
    if (!waToggle || !waBox) return;
    waToggle.setAttribute('aria-expanded', String(open));
    waBox.hidden = !open;
    waBox.classList.toggle('open', open);
    if (open && waInput) {
      waInput.focus();
    }
  }

  function updateWaHref() {
    if (!waSend || !waBase) return;
    var text = waInput && waInput.value.trim() ? waInput.value.trim() : waDefault;
    var sep = waBase.indexOf('?') === -1 ? '?' : '&';
    waSend.href = text ? waBase + sep + 'text=' + encodeURIComponent(text) : waBase;
  }

  if (waToggle) {
    waToggle.addEventListener('click', function(){
      var isOpen = waToggle.getAttribute('aria-expanded') === 'true';
      setWaOpen(!isOpen);
    });
  }
  if (waClose) {
    waClose.addEventListener('click', function(){
      setWaOpen(false);
      if (waToggle) waToggle.focus();
    });
  }
  if (waInput) {
    waInput.addEventListener('input', updateWaHref);
  }
  if (waSend) {
    waSend.addEventListener('click', updateWaHref);
  }
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && waBox && !waBox.hidden) {
      setWaOpen(false);
      if (waToggle) waToggle.focus();
    }
  });
}());

(function(){
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var sliders = document.querySelectorAll('[data-doc-slider]');
  if (!sliders.length) return;

  Array.prototype.forEach.call(sliders, function(slider){
    var track = slider.querySelector('[data-doc-track]');
    if (!track) return;
    var prev = slider.querySelector('[data-doc-prev]');
    var next = slider.querySelector('[data-doc-next]');
    var slides = Array.prototype.slice.call(track.querySelectorAll('.doc-slide'));
    var count = slides.length;
    var current = 0;
    var loop = slider.getAttribute('data-loop') === 'true';
    var previousClone = null;
    var timer = null;
    var autoplay = slider.getAttribute('data-autoplay') === 'true' && !reduce;
    var speed = parseInt(slider.getAttribute('data-autoplay-speed') || '5000', 10);
    if (!speed || speed < 1000) speed = 5000;

    if (count === 2) {
      previousClone = slides[0].cloneNode(true);
      previousClone.className = 'doc-slide doc-carousel-clone';
      previousClone.setAttribute('aria-hidden', 'true');
      track.appendChild(previousClone);
    }

    function neighbor(direction){
      var index = current + direction;
      if (loop) return (index + count) % count;
      return index >= 0 && index < count ? index : -1;
    }

    function update(){
      var previous = count > 1 ? neighbor(-1) : -1;
      var following = neighbor(1);
      slides.forEach(function(slide, index){
        slide.classList.remove('is-active', 'is-previous', 'is-next', 'is-hidden');
        if (index === current) {
          slide.classList.add('is-active');
        } else if (count > 2 && index === previous) {
          slide.classList.add('is-previous');
        } else if (index === following) {
          slide.classList.add('is-next');
        } else {
          slide.classList.add('is-hidden');
        }
        slide.setAttribute('aria-hidden', slide.classList.contains('is-hidden') ? 'true' : 'false');
      });
      if (previousClone) {
        var previousSource = previous >= 0 ? slides[previous] : null;
        if (previousSource) {
          previousClone.innerHTML = previousSource.innerHTML;
          previousClone.setAttribute('aria-label', previousSource.getAttribute('aria-label') || '');
          previousClone.className = 'doc-slide doc-carousel-clone is-previous';
        } else {
          previousClone.className = 'doc-slide doc-carousel-clone is-hidden';
        }
      }
      if (prev) {
        prev.hidden = count < 2;
        prev.disabled = !loop && current === 0;
      }
      if (next) {
        next.hidden = count < 2;
        next.disabled = !loop && current === count - 1;
      }
    }

    function move(direction){
      var index = current + direction;
      if (loop) current = (index + count) % count;
      else current = Math.max(0, Math.min(index, count - 1));
      update();
    }

    function start(){
      if (!autoplay || timer || count < 2) return;
      timer = window.setInterval(function(){ move(1); }, speed);
    }
    function stop(){
      if (timer) { window.clearInterval(timer); timer = null; }
    }

    if (prev) prev.addEventListener('click', function(){ stop(); move(-1); start(); });
    if (next) next.addEventListener('click', function(){ stop(); move(1); start(); });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', function(e){ if (e.relatedTarget && slider.contains(e.relatedTarget)) return; start(); });
    document.addEventListener('visibilitychange', function(){ if (document.hidden) stop(); else start(); });

    update();
    start();
  });
}());

(function(){
  'use strict';
  var sliders = document.querySelectorAll('[data-team-carousel]');
  if (!sliders.length) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  Array.prototype.forEach.call(sliders, function(slider){
    var viewport = slider.querySelector('[data-team-viewport]');
    var track = slider.querySelector('[data-team-track]');
    var previous = slider.querySelector('[data-team-prev]');
    var next = slider.querySelector('[data-team-next]');
    if (!viewport || !track) return;

    var slides = Array.prototype.slice.call(track.querySelectorAll('[data-team-slide]'));
    var current = 0;
    var direction = 1;
    var timer = null;
    var speed = parseInt(slider.getAttribute('data-autoplay-speed') || '5000', 10);
    if (!speed || speed < 1000) speed = 5000;

    function gapSize(){
      var style = window.getComputedStyle(track);
      return parseFloat(style.columnGap || style.gap) || 0;
    }

    function visibleSlides(){
      if (!slides.length) return 0;
      var width = slides[0].getBoundingClientRect().width;
      var gap = gapSize();
      if (!width) return 1;
      return Math.max(1, Math.floor((viewport.clientWidth + gap + 0.5) / (width + gap)));
    }

    function maxStart(){
      return Math.max(0, slides.length - visibleSlides());
    }

    function render(){
      var gap = gapSize();
      var width = slides.length ? slides[0].getBoundingClientRect().width : 0;
      var max = maxStart();
      current = Math.min(current, max);
      track.style.transform = 'translate3d(' + (-(current * (width + gap))) + 'px, 0, 0)';
      slides.forEach(function(slide, index){
        slide.setAttribute('aria-hidden', index < current || index >= current + visibleSlides() ? 'true' : 'false');
      });
      if (previous) previous.hidden = max === 0;
      if (next) next.hidden = max === 0;
    }

    function move(step){
      var max = maxStart();
      if (!max) return;
      current = (current + step + max + 1) % (max + 1);
      direction = step;
      render();
    }

    function advance(){
      var max = maxStart();
      if (!max) return;
      if (current >= max) direction = -1;
      else if (current <= 0) direction = 1;
      current += direction;
      render();
    }

    function start(){
      if (reduce || timer || maxStart() === 0) return;
      timer = window.setInterval(advance, speed);
    }

    function stop(){
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }

    if (previous) previous.addEventListener('click', function(){ stop(); move(-1); start(); });
    if (next) next.addEventListener('click', function(){ stop(); move(1); start(); });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', function(event){
      if (event.relatedTarget && slider.contains(event.relatedTarget)) return;
      start();
    });
    document.addEventListener('visibilitychange', function(){
      if (document.hidden) stop();
      else start();
    });
    window.addEventListener('resize', render);

    render();
    start();
  });
}());
