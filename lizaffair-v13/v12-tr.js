(function () {
	'use strict';
	/* Before/after slider (v13.18). Everything moves with transforms only (GPU, no repaint), and the
	   handle sits on a wide grab strip with touch-action:none, so a finger on the handle is never taken
	   by the page scroll. A drag that starts elsewhere on the photo moves the line if it goes sideways
	   and scrolls the page if it goes up or down. */
	function cmp(el) {
		var bimg = el.querySelector('img.b'), h = el.querySelector('.lzCmp-h'), k = el.querySelector('.lzCmp-k');
		if (!bimg) return;
		var bw = document.createElement('div'); bw.className = 'lzCmp-bw';
		bimg.parentNode.insertBefore(bw, bimg); bw.appendChild(bimg);
		var g = document.createElement('span'); g.className = 'lzCmp-g'; el.appendChild(g);
		el.classList.add('lzCmp-x');
		var W = el.clientWidth || 1, p = 50, raf = 0, want = 50, user = false;
		function paint() {
			var x = Math.round(p / 100 * W * 10) / 10;
			bw.style.transform = 'translate3d(' + (x - W) + 'px,0,0)';
			bimg.style.transform = 'translate3d(' + (W - x) + 'px,0,0)';
			var t = 'translate3d(' + x + 'px,0,0)';
			if (h) h.style.transform = t; if (k) k.style.transform = t; g.style.transform = t;
			if (k) k.setAttribute('aria-valuenow', Math.round(p));
		}
		function set(v) { p = Math.max(0, Math.min(100, v)); paint(); }
		function ask(v) { want = v; if (raf) return; raf = requestAnimationFrame(function () { raf = 0; set(want); }); }
		function at(clientX, off) { var r = el.getBoundingClientRect(); W = r.width || W; return (clientX - off - r.left) / W * 100; }
		window.addEventListener('resize', function () { W = el.clientWidth || W; paint(); });
		paint();
		/* touch */
		var mode = '', sx = 0, sy = 0, off = 0, left = 0, hist = [], glide = 0;
		function stopGlide() { if (glide) { cancelAnimationFrame(glide); glide = 0; } }
		function fling() {
			var n = hist.length; if (n < 2) return; var a = hist[n - 1], i = n - 2;
			while (i > 0 && a.t - hist[i].t < 90) i--;
			var b = hist[i], dt = a.t - b.t; if (dt <= 0 || a.t - b.t > 160 || performance.now() - a.t > 90) return;
			var v = (a.x - b.x) / dt; if (Math.abs(v) < 0.25) return;
			var from = p, to = Math.max(0, Math.min(100, p + v * 320 / W * 100)), t0 = performance.now(), dur = 380;
			function step(t) { var k = Math.min(1, (t - t0) / dur); k = 1 - Math.pow(1 - k, 3); set(from + (to - from) * k); glide = k < 1 ? requestAnimationFrame(step) : 0; }
			glide = requestAnimationFrame(step);
		}
		el.addEventListener('touchstart', function (e) {
			user = true; stopGlide(); hist = []; var t = e.touches[0], r = el.getBoundingClientRect(); W = r.width || W; left = r.left;
			sx = t.clientX; sy = t.clientY;
			if (e.target === g) { mode = 'grab'; off = t.clientX - (left + p / 100 * W); }
			else { mode = 'wait'; off = 0; }
		}, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!mode) return; var t = e.touches[0];
			if (mode === 'wait') {
				var dx = t.clientX - sx, dy = t.clientY - sy;
				if (Math.abs(dx) < 3 && Math.abs(dy) < 3) { if (e.cancelable) e.preventDefault(); return; }
				if (Math.abs(dx) >= Math.abs(dy) * 0.6) mode = 'move'; else { mode = ''; return; }
			}
			if (e.cancelable) e.preventDefault();
			hist.push({ x: t.clientX, t: performance.now() }); if (hist.length > 12) hist.shift();
			ask((t.clientX - off - left) / W * 100);
		}, { passive: false });
		el.addEventListener('touchend', function (e) { if (mode === 'wait' && e.changedTouches[0]) ask(at(e.changedTouches[0].clientX, 0)); else if (mode === 'grab' || mode === 'move') { if (raf) { cancelAnimationFrame(raf); raf = 0; set(want); } fling(); } mode = ''; }, { passive: true });
		el.addEventListener('touchcancel', function () { mode = ''; }, { passive: true });
		/* mouse and pen */
		var md = false;
		el.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') return; user = true; md = true; try { el.setPointerCapture(e.pointerId); } catch (x) {} ask(at(e.clientX, 0)); e.preventDefault(); });
		el.addEventListener('pointermove', function (e) { if (md && e.pointerType !== 'touch') ask(at(e.clientX, 0)); });
		['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (n) { el.addEventListener(n, function () { md = false; }); });
		el.addEventListener('dragstart', function (e) { e.preventDefault(); });
		if (k) k.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') { user = true; set(p - 5); e.preventDefault(); } if (e.key === 'ArrowRight') { user = true; set(p + 5); e.preventDefault(); } });
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (x) { if (!x.isIntersecting) return; io.disconnect(); W = el.clientWidth || W; var t0 = null; function f(t) { if (user) return; if (!t0) t0 = t; var d = (t - t0) / 1600; if (d >= 1) { set(50); return; } set(50 + Math.sin(d * Math.PI * 2) * 18); requestAnimationFrame(f); } requestAnimationFrame(f); }); }, { threshold: .6 });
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
