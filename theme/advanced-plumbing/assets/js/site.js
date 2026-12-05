/* Advanced Plumbing theme: menu, hero slider, testimonial and review sliders, review "Read more",
   video dialog and lazy Housecall Pro booking. No dependencies. */
(function () {
	'use strict';

	var mobile = window.matchMedia('(max-width: 1199px)');

	/* Embedded maps pasted into text widgets often have no title; screen readers need one. */
	document.querySelectorAll('iframe:not([title]), iframe[title=""]').forEach(function (f) {
		if (/google\.com\/maps/.test(f.src)) { f.title = 'Map: Advanced Plumbing & Drain location'; }
	});

	/* Main menu toggle and sub-menu buttons on small screens. */
	var toggle = document.querySelector('.js-nav-toggle');
	var nav = document.getElementById('main-nav');
	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			var open = toggle.getAttribute('aria-expanded') === 'true';
			if (!open) {
				// The drawer starts right under the header, wherever the header is on screen.
				var hb = document.querySelector('.js-header').getBoundingClientRect();
				document.documentElement.style.setProperty('--nav-top', Math.max(0, hb.bottom) + 'px');
			}
			toggle.setAttribute('aria-expanded', String(!open));
			nav.classList.toggle('is-open', !open);
			document.body.classList.toggle('nav-open', !open);
		});
		nav.querySelectorAll('.menu-item-has-children').forEach(function (li, i) {
			var sub = li.querySelector(':scope > .sub-menu');
			if (!sub) { return; }
			sub.id = sub.id || 'sub-menu-' + i;
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'sub-toggle';
			b.setAttribute('aria-expanded', 'false');
			b.setAttribute('aria-controls', sub.id);
			b.setAttribute('aria-label', 'Show ' + li.firstElementChild.textContent.trim() + ' pages');
			b.innerHTML = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8.6 4 6.9 5.7l6.3 6.3-6.3 6.3L8.6 20l8-8z"/></svg>';
			b.addEventListener('click', function () {
				var o = b.getAttribute('aria-expanded') === 'true';
				b.setAttribute('aria-expanded', String(!o));
				sub.classList.toggle('is-open', !o);
			});
			li.insertBefore(b, sub);
			// Menu items that only open a sub-menu ("#") toggle it on small screens.
			var a = li.firstElementChild;
			if (a && a.getAttribute('href') === '#') {
				a.addEventListener('click', function (e) { e.preventDefault(); if (mobile.matches) { b.click(); } });
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { toggle.click(); toggle.focus(); }
		});
	}

	/* Header: a soft shadow once the page scrolls under it. */
	var header = document.querySelector('.js-header');
	if (header) {
		var onScroll = function () { header.classList.toggle('is-stuck', window.scrollY > 40); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* Hero slider: cross-fade, autoplay paused on hover, focus and hidden tabs. */
	document.querySelectorAll('.js-hero').forEach(function (hero) {
		var slides = hero.querySelectorAll('.hero__slide');
		if (slides.length < 2) { return; }
		var i = 0;
		var timer = null;
		var wait = parseInt(hero.getAttribute('data-interval'), 10) || 0;
		var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		function show(n) {
			slides[i].classList.remove('is-active');
			slides[i].setAttribute('aria-hidden', 'true');
			i = (n + slides.length) % slides.length;
			var img = slides[i].querySelector('img');
			if (img && img.loading === 'lazy') { img.loading = 'eager'; }
			slides[i].classList.add('is-active');
			slides[i].removeAttribute('aria-hidden');
		}
		function stop() { clearInterval(timer); timer = null; }
		function start() { if (wait > 0 && !reduce && !timer) { timer = setInterval(function () { show(i + 1); }, wait * 1000); } }
		hero.querySelector('.js-hero-prev').addEventListener('click', function () { stop(); show(i - 1); });
		hero.querySelector('.js-hero-next').addEventListener('click', function () { stop(); show(i + 1); });
		hero.addEventListener('mouseenter', stop);
		hero.addEventListener('focusin', stop);
		hero.addEventListener('mouseleave', start);
		document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });
		// Start after the page has loaded so the first photo gets the bandwidth.
		window.addEventListener('load', function () { setTimeout(start, 1500); });
	});

	/* Scroll-snap sliders (testimonials, reviews). */
	document.querySelectorAll('.js-slider').forEach(function (s) {
		var track = s.querySelector('.js-slider-track');
		var prev = s.querySelector('.js-slider-prev');
		var next = s.querySelector('.js-slider-next');
		if (!track || !prev || !next) { return; }
		function step() { var c = track.firstElementChild; return c ? c.getBoundingClientRect().width + parseFloat(getComputedStyle(track).columnGap || 0) : track.clientWidth; }
		function update() {
			prev.disabled = track.scrollLeft <= 2;
			next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
		}
		prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
		next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
		track.addEventListener('scroll', function () { window.requestAnimationFrame(update); }, { passive: true });
		window.addEventListener('resize', update);
		update();
	});

	/* Long reviews: show six lines with a "Read more" button. */
	document.querySelectorAll('.js-clamp').forEach(function (el) {
		el.classList.add('is-clamped');
		if (el.scrollHeight <= el.clientHeight + 2) { el.classList.remove('is-clamped'); return; }
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'review__more';
		b.textContent = 'Read more';
		b.setAttribute('aria-expanded', 'false');
		b.addEventListener('click', function () {
			var open = el.classList.toggle('is-clamped') === false;
			b.textContent = open ? 'Show less' : 'Read more';
			b.setAttribute('aria-expanded', String(open));
		});
		el.after(b);
	});

	/* Brand video: the file is requested only when the visitor opens the dialog. */
	var dialog = document.querySelector('.js-video-dialog');
	if (dialog) {
		var video = dialog.querySelector('video');
		document.querySelectorAll('.js-video-open').forEach(function (b) {
			b.addEventListener('click', function () {
				if (!video.getAttribute('src')) { video.src = video.getAttribute('data-src'); }
				dialog.showModal();
				var p = video.play();
				if (p && p.catch) { p.catch(function () {}); }
			});
		});
		dialog.addEventListener('close', function () { video.pause(); });
		dialog.querySelector('.js-video-close').addEventListener('click', function () { dialog.close(); });
		dialog.addEventListener('click', function (e) { if (e.target === dialog) { dialog.close(); } });
	}

	/* Housecall Pro booking: load their script on the first click, then open the booking window. */
	var hcpLoading = false;
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.js-book');
		if (!b) { return; }
		if (window.HCPWidget && window.HCPWidget.openModal) { window.HCPWidget.openModal(); return; }
		if (hcpLoading) { return; }
		hcpLoading = true;
		b.setAttribute('aria-busy', 'true');
		var s = document.createElement('script');
		s.src = 'https://online-booking.housecallpro.com/script.js?token=' + encodeURIComponent(b.getAttribute('data-token')) + '&orgName=' + encodeURIComponent(b.getAttribute('data-org'));
		s.async = true;
		s.onload = function () {
			b.removeAttribute('aria-busy');
			var tries = 0;
			(function open() {
				if (window.HCPWidget && window.HCPWidget.openModal) { window.HCPWidget.openModal(); return; }
				if (++tries < 40) { setTimeout(open, 100); }
			})();
		};
		s.onerror = function () { hcpLoading = false; b.removeAttribute('aria-busy'); };
		document.head.appendChild(s);
	});
})();
