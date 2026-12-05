(function () {
	'use strict';
	function cmp(el) {
		var k = el.querySelector('.lzCmp-k'), drag = false;
		function set(p) { p = Math.max(0, Math.min(100, p)); el.style.setProperty('--p', p + '%'); if (k) k.setAttribute('aria-valuenow', Math.round(p)); }
		function at(e) { var r = el.getBoundingClientRect(); set((e.clientX - r.left) / r.width * 100); }
		el.addEventListener('pointerdown', function (e) { drag = true; try { el.setPointerCapture(e.pointerId); } catch (x) {} at(e); });
		el.addEventListener('pointermove', function (e) { if (drag) { at(e); e.preventDefault(); } });
		['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (t) { el.addEventListener(t, function () { drag = false; }); });
		el.addEventListener('touchmove', function (e) { if (drag && e.cancelable) e.preventDefault(); }, { passive: false });
		el.addEventListener('dragstart', function (e) { e.preventDefault(); });
		if (k) { k.addEventListener('keydown', function (e) { var v = parseFloat(el.style.getPropertyValue('--p')) || 50; if (e.key === 'ArrowLeft') { set(v - 5); e.preventDefault(); } if (e.key === 'ArrowRight') { set(v + 5); e.preventDefault(); } }); }
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (!x.isIntersecting) return; io.disconnect(); var t0 = null; function f(t) { if (!t0) t0 = t; var d = (t - t0) / 1600; if (d >= 1 || drag) { if (!drag) set(50); return; } set(50 + Math.sin(d * Math.PI * 2) * 18); requestAnimationFrame(f); } requestAnimationFrame(f); }); }, { threshold: .6 });
			io.observe(el);
		}
	}
	function ready() {
		document.querySelectorAll('.lzCmp').forEach(cmp);
		document.querySelectorAll('.lzTr').forEach(function (s) {
			var tr = s.querySelector('.lzTr-track'), cards = tr ? tr.children : [], dots = s.querySelector('.lzTr-dots');
			if (!tr || !cards.length) return;
			if (dots) for (var i = 0; i < cards.length; i++) dots.appendChild(document.createElement('i'));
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
