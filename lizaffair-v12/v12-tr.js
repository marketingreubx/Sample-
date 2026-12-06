(function () {
	'use strict';
	/* Before/after slider (v13.22, rebuilt).
	   - A short thumb swipe covers the whole photo: the line moves 2.5x to 5x the finger distance,
	     more when the swipe is faster (like a laptop cursor), so one swipe reaches either edge.
	   - It starts from where the line is (no jump), works in both directions in the same swipe,
	     and snaps to the edge when released close to it. A tap moves the line to the tapped spot.
	   - Up/down swipes scroll the page as normal. Movement is transform-only (smooth on phones). */
	function cmp(el) {
		var bimg = el.querySelector('img.b'), h = el.querySelector('.lzCmp-h'), k = el.querySelector('.lzCmp-k');
		if (!bimg) return;
		var bw = document.createElement('div'); bw.className = 'lzCmp-bw';
		bimg.parentNode.insertBefore(bw, bimg); bw.appendChild(bimg);
		el.classList.add('lzCmp-x');
		var W = el.clientWidth || 1, p = 50, raf = 0, anim = 0;
		function paint() {
			var x = Math.round(p / 100 * W * 10) / 10, t = 'translate3d(' + x + 'px,0,0)';
			bw.style.transform = 'translate3d(' + (x - W) + 'px,0,0)';
			bimg.style.transform = 'translate3d(' + (W - x) + 'px,0,0)';
			if (h) h.style.transform = t; if (k) { k.style.transform = t; k.setAttribute('aria-valuenow', Math.round(p)); }
		}
		function set(v) { p = Math.max(0, Math.min(100, v)); if (!raf) raf = requestAnimationFrame(function () { raf = 0; paint(); }); }
		function stop() { if (anim) { cancelAnimationFrame(anim); anim = 0; } }
		function glide(to, ms) { stop(); var from = p, t0 = 0; anim = requestAnimationFrame(function f(t) { if (!t0) t0 = t; var q = Math.min(1, (t - t0) / ms); q = 1 - Math.pow(1 - q, 3); p = from + (to - from) * q; paint(); anim = q < 1 ? requestAnimationFrame(f) : 0; }); }
		function snap() { if (p < 12) glide(0, 180); else if (p > 88) glide(100, 180); }
		window.addEventListener('resize', function () { W = el.clientWidth || W; paint(); });
		paint();
		var mode = '', sx = 0, sy = 0, lx = 0, lt = 0, vs = 0, left = 0;
		el.addEventListener('touchstart', function (e) {
			stop(); var t = e.touches[0], r = el.getBoundingClientRect(); W = r.width || W; left = r.left;
			sx = lx = t.clientX; sy = t.clientY; lt = performance.now(); vs = 0; mode = 'wait';
		}, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!mode || e.touches.length > 1) return; var t = e.touches[0];
			if (mode === 'wait') {
				var dx = t.clientX - sx, dy = t.clientY - sy;
				if (Math.abs(dx) < 4 && Math.abs(dy) < 4) return;
				if (Math.abs(dx) < Math.abs(dy) * 0.7) { mode = ''; return; }
				mode = 'move'; lx = sx;
			}
			if (e.cancelable) e.preventDefault();
			var now = performance.now(), d = t.clientX - lx, dt = Math.max(8, now - lt);
			vs = vs * 0.5 + (Math.abs(d) / dt) * 0.5;
			var gain = Math.max(2.5, Math.min(5, 2.5 + vs * 4));
			set(p + d * gain / W * 100);
			lx = t.clientX; lt = now;
		}, { passive: false });
		el.addEventListener('touchend', function (e) {
			if (mode === 'wait' && e.changedTouches[0]) glide(Math.max(0, Math.min(100, (e.changedTouches[0].clientX - left) / W * 100)), 220);
			else if (mode === 'move') snap();
			mode = '';
		}, { passive: true });
		el.addEventListener('touchcancel', function () { if (mode === 'move') snap(); mode = ''; }, { passive: true });
		/* mouse and pen: the line follows the pointer */
		var md = false;
		function at(x) { var r = el.getBoundingClientRect(); W = r.width || W; return (x - r.left) / W * 100; }
		el.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') return; stop(); md = true; try { el.setPointerCapture(e.pointerId); } catch (x) {} set(at(e.clientX)); e.preventDefault(); });
		el.addEventListener('pointermove', function (e) { if (md && e.pointerType !== 'touch') set(at(e.clientX)); });
		['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (n) { el.addEventListener(n, function () { md = false; }); });
		el.addEventListener('dragstart', function (e) { e.preventDefault(); });
		if (k) k.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') { set(p - 5); e.preventDefault(); } if (e.key === 'ArrowRight') { set(p + 5); e.preventDefault(); } });
	}
	function ready() {
		document.querySelectorAll('.lzCmp').forEach(cmp);
		document.querySelectorAll('.lzTr').forEach(function (s) {
			var tr = s.querySelector('.lzTr-track'), cards = tr ? tr.children : [], dots = s.querySelector('.lzTr-dots');
			if (!tr || !cards.length) return;
			if (dots) for (var i = 0; i < cards.length; i++) (function (j) { var d = document.createElement('i'); d.addEventListener('click', function () { go(j); }); dots.appendChild(d); })(i);
			/* phones: the row does not swipe under the photos (they are sliders); swipe the caption area instead */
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
