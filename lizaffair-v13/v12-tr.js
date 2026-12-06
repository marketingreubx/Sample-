(function () {
	'use strict';
	/* Before/after slider (v13.19): a see-through native range control covers the whole photo,
	   so one swipe anywhere moves the line, exactly like a phone's own slider. No custom touch code. */
	function cmp(el) {
		var r = document.createElement('input'), k = el.querySelector('.lzCmp-k'), user = false;
		r.type = 'range'; r.min = 0; r.max = 100; r.step = 0.1; r.value = 50; r.className = 'lzCmp-rg';
		r.setAttribute('aria-label', 'Compare before and after');
		if (k) { k.setAttribute('aria-hidden', 'true'); k.tabIndex = -1; k.removeAttribute('role'); }
		el.appendChild(r);
		function set(p) { el.style.setProperty('--p', p + '%'); }
		r.addEventListener('input', function () { user = true; set(r.value); });
		['touchstart', 'pointerdown', 'keydown'].forEach(function (n) { r.addEventListener(n, function () { user = true; }, { passive: true }); });
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (!x.isIntersecting) return; io.disconnect(); var t0 = null; function f(t) { if (user) return; if (!t0) t0 = t; var d = (t - t0) / 1600; if (d >= 1) { set(50); r.value = 50; return; } set(50 + Math.sin(d * Math.PI * 2) * 18); requestAnimationFrame(f); } requestAnimationFrame(f); }); }, { threshold: .6 });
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
