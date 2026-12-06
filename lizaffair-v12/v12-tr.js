(function () {
	'use strict';
	function cmp(el) {
		var k = el.querySelector('.lzCmp-k'), drag = false, raf = 0, lx = 0, rect = null;
		function set(p) { p = Math.max(0, Math.min(100, p)); el.style.setProperty('--p', p + '%'); if (k) k.setAttribute('aria-valuenow', Math.round(p)); }
		function to(x) { lx = x; if (raf) return; raf = requestAnimationFrame(function () { raf = 0; var r = rect || el.getBoundingClientRect(); set((lx - r.left) / r.width * 100); }); }
		/* touch: decide the axis on the first move, then own horizontal drags and leave vertical ones to the page */
		var sx = 0, sy = 0, axis = '';
		el.addEventListener('touchstart', function (e) { var t = e.touches[0]; sx = t.clientX; sy = t.clientY; axis = ''; drag = true; rect = el.getBoundingClientRect(); }, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!drag) return; var t = e.touches[0], dx = t.clientX - sx, dy = t.clientY - sy;
			if (!axis) { if (!dx && !dy) { if (e.cancelable) e.preventDefault(); return; } axis = Math.abs(dx) >= Math.abs(dy) * 0.5 ? 'x' : 'y'; }
			if (axis === 'y') { drag = false; return; }
			if (e.cancelable) e.preventDefault(); to(t.clientX);
		}, { passive: false });
		el.addEventListener('touchend', function (e) { if (drag && !axis && e.changedTouches[0]) to(e.changedTouches[0].clientX); drag = false; rect = null; }, { passive: true });
		el.addEventListener('touchcancel', function () { drag = false; rect = null; }, { passive: true });
		/* mouse and pen */
		el.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') return; drag = true; rect = el.getBoundingClientRect(); try { el.setPointerCapture(e.pointerId); } catch (x) {} to(e.clientX); });
		el.addEventListener('pointermove', function (e) { if (e.pointerType !== 'touch' && drag) to(e.clientX); });
		['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (t) { el.addEventListener(t, function (e) { if (e.pointerType !== 'touch') { drag = false; rect = null; } }); });
		el.addEventListener('dragstart', function (e) { e.preventDefault(); });
		if (k) k.addEventListener('keydown', function (e) { var v = parseFloat(getComputedStyle(el).getPropertyValue('--p')) || 50; if (e.key === 'ArrowLeft') { set(v - 5); e.preventDefault(); } if (e.key === 'ArrowRight') { set(v + 5); e.preventDefault(); } });
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (!x.isIntersecting) return; io.disconnect(); var t0 = null, moved = false; el.addEventListener('touchstart', function () { moved = true; }, { passive: true, once: true }); function f(t) { if (!t0) t0 = t; var d = (t - t0) / 1600; if (d >= 1 || drag || moved) { if (!drag && !moved) set(50); return; } set(50 + Math.sin(d * Math.PI * 2) * 18); requestAnimationFrame(f); } requestAnimationFrame(f); }); }, { threshold: .6 });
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
