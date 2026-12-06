(function () {
	'use strict';
	/* Before/after slider, rebuilt on the browser's own range control.
	   A see-through <input type="range"> covers the photo with a wide invisible thumb over the round handle,
	   so dragging the handle is handled natively by the phone (no gesture guessing). A drag that starts
	   anywhere else on the photo is followed by script: sideways moves the line, up/down scrolls the page. */
	function cmp(el) {
		var k = el.querySelector('.lzCmp-k'), r = document.createElement('input'), raf = 0, lx = 0, box = null;
		r.type = 'range'; r.min = 0; r.max = 100; r.step = 0.1; r.value = 50; r.className = 'lzCmp-r';
		r.setAttribute('aria-label', 'Compare before and after');
		if (k) { k.setAttribute('aria-hidden', 'true'); k.setAttribute('tabindex', '-1'); k.removeAttribute('role'); }
		el.appendChild(r);
		var user = false;
		function set(p, fromInput) { p = Math.max(0, Math.min(100, p)); el.style.setProperty('--p', p + '%'); if (!fromInput) r.value = p; }
		function to(x) { lx = x; if (raf) return; raf = requestAnimationFrame(function () { raf = 0; var b = box || el.getBoundingClientRect(); set((lx - b.left) / b.width * 100); }); }
		r.addEventListener('input', function () { user = true; set(parseFloat(r.value), true); });
		var sx = 0, sy = 0, axis = '', drag = false;
		el.addEventListener('touchstart', function (e) {
			user = true; var t = e.touches[0]; box = el.getBoundingClientRect();
			var hx = box.left + box.width * parseFloat(r.value) / 100;
			drag = Math.abs(t.clientX - hx) > 34; /* on the handle: let the native control take it */
			sx = t.clientX; sy = t.clientY; axis = '';
		}, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!drag) return; var t = e.touches[0], dx = t.clientX - sx, dy = t.clientY - sy;
			if (!axis) { if (Math.abs(dx) < 2 && Math.abs(dy) < 2) { if (e.cancelable) e.preventDefault(); return; } axis = Math.abs(dx) >= Math.abs(dy) * 0.5 ? 'x' : 'y'; }
			if (axis === 'y') { drag = false; return; }
			if (e.cancelable) e.preventDefault(); to(t.clientX);
		}, { passive: false });
		el.addEventListener('touchend', function (e) { if (drag && !axis && e.changedTouches[0]) to(e.changedTouches[0].clientX); drag = false; box = null; }, { passive: true });
		el.addEventListener('touchcancel', function () { drag = false; box = null; }, { passive: true });
		el.addEventListener('mousedown', function () { user = true; });
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (!x.isIntersecting) return; io.disconnect(); var t0 = null; function f(t) { if (!t0) t0 = t; var d = (t - t0) / 1600; if (user) return; if (d >= 1) { set(50); return; } set(50 + Math.sin(d * Math.PI * 2) * 18); requestAnimationFrame(f); } requestAnimationFrame(f); }); }, { threshold: .6 });
			io.observe(el);
		}
	}
	function ready() {
		document.querySelectorAll('.lzCmp').forEach(cmp);
		document.querySelectorAll('.lzTr').forEach(function (s) {
			var tr = s.querySelector('.lzTr-track'), cards = tr ? tr.children : [], dots = s.querySelector('.lzTr-dots');
			if (!tr || !cards.length) return;
			if (dots) for (var i = 0; i < cards.length; i++) (function (j) { var d = document.createElement('i'); d.addEventListener('click', function () { go(j); }); dots.appendChild(d); })(i);
			/* phones: the row does not swipe under the photos (the photos are sliders); swipe the caption area instead */
			var tx = 0, ty = 0, on = false;
			tr.addEventListener('touchstart', function (e) { on = !e.target.closest('.lzCmp'); var t = e.touches[0]; tx = t.clientX; ty = t.clientY; }, { passive: true });
			tr.addEventListener('touchend', function (e) { if (!on) return; on = false; var t = e.changedTouches[0], dx = t.clientX - tx; if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(t.clientY - ty)) go(idx() + (dx < 0 ? 1 : -1)); }, { passive: true });
			function idx() { var best = 0, bd = 1e9, c = tr.getBoundingClientRect().left + tr.clientWidth / 2; for (var i = 0; i < cards.length; i++) { var r = cards[i].getBoundingClientRect(), d = Math.abs(r.left + r.width / 2 - c); if (d < bd) { bd = d; best = i; } } return best; }
			function mark() { var n = idx(); if (dots) Array.prototype.forEach.call(dots.children, function (d, i) { d.classList.toggle('on', i === n); }); }
			function go(n) { n = (n + cards.length) % cards.length; var c = cards[n]; tr.scrollTo({ left: c.offsetLeft - (tr.clientWidth - c.offsetWidth) / 2, behavior: 'smooth' }); }
			tr.addEventListener('scroll', function () { clearTimeout(tr._t); tr._t = setTimeout(mark, 60); }, { passive: true });
			var p = s.querySelector('[data-tr-prev]'), n = s.querySelector('[data-tr-next]');
			if (p) p.addEventListener('click', function () { go(idx() - 1); });
			if (n) n.addEventListener('click', function () { go(idx() + 1); });
			mark();
		});
	}
	if (document.readyState !== 'loading') ready(); else document.addEventListener('DOMContentLoaded', ready);
})();
