/* Scroll effects: luxy.js (smooth scroll), Rolly (gallery page), simpleParallax (images), lax.js (reveals).
   luxy and Rolly both take over page scrolling, so only one of them runs on any page.
   Images are never replaced; without JavaScript the site looks and works as before. */
(function () {
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var desktop = matchMedia('(min-width: 901px) and (pointer: fine)').matches;
  var body = document.body, root = document.documentElement;

  // Header + progress bar stay outside the scrolling wrapper.
  var head = document.createElement('div'); head.className = 'fx-head';
  var header = document.querySelector('.site-header'), topbar = document.querySelector('.topbar');
  if (!header) return;
  body.insertBefore(head, body.firstChild);
  if (topbar) head.appendChild(topbar);
  head.appendChild(header);
  var bar = document.createElement('div'); bar.className = 'fx-progress'; body.appendChild(bar);
  function onScroll() {
    var max = root.scrollHeight - innerHeight;
    bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, scrollY / max) : 0) + ')';
    body.classList.toggle('fx-scrolled', scrollY > 40);
  }
  addEventListener('scroll', onScroll, { passive: true }); onScroll();
  if (reduce) return;

  var wrap = document.createElement('div'); wrap.id = 'luxy';
  Array.prototype.slice.call(body.children).forEach(function (el) {
    if (el !== head && el !== bar && el.tagName !== 'SCRIPT') wrap.appendChild(el);
  });
  body.insertBefore(wrap, head.nextSibling);

  var gallery = wrap.querySelector('.gallery-grid');
  if (gallery) {
    Array.prototype.slice.call(gallery.querySelectorAll('img')).forEach(function (img, i) {
      var fig = document.createElement('figure');
      gallery.insertBefore(fig, img); fig.appendChild(img);
      fig.setAttribute('data-scene', '');
      fig.setAttribute('data-speed', i % 3 === 1 ? '1.07' : '1');
    });
  }

  function start() {
    var headHeight = head.offsetHeight;

    if (desktop && gallery && window.rolly) {
      history.scrollRestoration = 'manual'; scrollTo(0, 0);
      root.style.setProperty('--fx-head', headHeight + 'px');
      root.classList.add('fx-rolly');
      wrap.querySelectorAll('.page-hero, .center-action, .site-footer').forEach(function (el) { el.setAttribute('data-scene', ''); });
      rolly({ view: wrap, native: true, preload: true, ease: 0.09 }).init();
      // Recalculate once lazy layout (parallax wrappers, fonts) has settled.
      setTimeout(function () { dispatchEvent(new Event('resize')); }, 600);
    } else if (desktop && !gallery && window.luxy) {
      history.scrollRestoration = 'manual'; scrollTo(0, 0);
      root.style.setProperty('--fx-head', headHeight + 'px');
      root.classList.add('fx-on');
      luxy.init({ wrapper: '#luxy', targets: '.luxy-el', wrapperSpeed: 0.09 });
      // A fixed wrapper cannot be scrolled by the browser, so follow keyboard focus ourselves.
      wrap.addEventListener('focusin', function (e) {
        var r = e.target.getBoundingClientRect();
        if (r.top < headHeight || r.bottom > innerHeight) {
          scrollTo(0, r.top - wrap.getBoundingClientRect().top - innerHeight / 3);
        }
      });
    }

    if (window.simpleParallax) {
      var imgs = wrap.querySelectorAll('.photo-stack img, .dish-card img, .gallery-grid img');
      if (imgs.length) new simpleParallax(imgs, { scale: 1.14, delay: 0.5, transition: 'cubic-bezier(0,0,0,1)' });
    }

    if (window.lax) {
      lax.init();
      lax.addDriver('scrollY', function () { return window.scrollY; });
      // Fade-and-rise only for content that starts below the screen.
      var list = gallery ? [] : wrap.querySelectorAll('.section-head, .copy-block, .dish-card, .feature-row > div, .quote blockquote, .menu-category, .info-card, .faq-item');
      Array.prototype.forEach.call(list, function (el) {
        if (el.getBoundingClientRect().top > innerHeight) el.classList.add('fx-reveal');
      });
      if (wrap.querySelector('.fx-reveal')) {
        lax.addElements('.fx-reveal', { scrollY: { opacity: [['elInY', 'elInY+170'], [0, 1]], translateY: [['elInY', 'elInY+220'], [60, 0]] } });
      }
      if (wrap.querySelector('.fx-bigtext span')) {
        lax.addElements('.fx-bigtext span', { scrollY: { translateX: [['elInY', 'elOutY'], [120, -520]] } });
      }
      if (desktop && wrap.querySelector('.hero-copy')) {
        lax.addElements('.hero-copy', { scrollY: { translateY: [[0, 700], [0, 110]], opacity: [[0, 550], [1, 0.15]] } });
      }
    }
  }
  if (document.readyState === 'complete') start(); else addEventListener('load', start);
})();
