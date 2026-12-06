(function () {
	'use strict';
	/* Before/after slider (v13.24, "C" picked on the test page): the line jumps to where the finger
	   touches and then stays exactly under the finger. Sideways drags move the line, up/down drags
	   scroll the page, and the row of photos still swipes natively from the captions. */
	function cmp(el) {
		var k = el.querySelector('.lzCmp-k'), on = false, ax = '', sx = 0, sy = 0, md = false;
		function set(v) { v = Math.max(0, Math.min(100, v)); el.style.setProperty('--p', v + '%'); if (k) k.setAttribute('aria-valuenow', Math.round(v)); }
		function to(x) { var b = el.getBoundingClientRect(); set((x - b.left) / b.width * 100); }
		el.addEventListener('touchstart', function (e) { var t = e.touches[0]; on = true; ax = ''; sx = t.clientX; sy = t.clientY; to(sx); }, { passive: true });
		el.addEventListener('touchmove', function (e) {
			if (!on) return; var t = e.touches[0], dx = t.clientX - sx, dy = t.clientY - sy;
			if (!ax) { if (Math.abs(dx) < 4 && Math.abs(dy) < 4) return; ax = Math.abs(dx) >= Math.abs(dy) * 0.7 ? 'x' : 'y'; }
			if (ax === 'y') { on = false; return; }
			if (e.cancelable) e.preventDefault(); to(t.clientX);
		}, { passive: false });
		el.addEventListener('touchend', function () { on = false; }, { passive: true });
		el.addEventListener('touchcancel', function () { on = false; }, { passive: true });
		el.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') return; md = true; try { el.setPointerCapture(e.pointerId); } catch (x) {} to(e.clientX); e.preventDefault(); });
		el.addEventListener('pointermove', function (e) { if (md && e.pointerType !== 'touch') to(e.clientX); });
		['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (n) { el.addEventListener(n, function () { md = false; }); });
		el.addEventListener('dragstart', function (e) { e.preventDefault(); });
		if (k) k.addEventListener('keydown', function (e) { var v = parseFloat(el.style.getPropertyValue('--p')) || 50; if (e.key === 'ArrowLeft') { set(v - 5); e.preventDefault(); } if (e.key === 'ArrowRight') { set(v + 5); e.preventDefault(); } });
	}
	function ready() {
		document.querySelectorAll('.lzCmp').forEach(cmp);
		document.querySelectorAll('.lzTr').forEach(function (s) {
			var tr = s.querySelector('.lzTr-track'), cards = tr ? tr.children : [], dots = s.querySelector('.lzTr-dots');
			if (!tr || !cards.length) return;
			if (dots) for (var i = 0; i < cards.length; i++) (function (j) { var d = document.createElement('i'); d.addEventListener('click', function () { go(j); }); dots.appendChild(d); })(i);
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
