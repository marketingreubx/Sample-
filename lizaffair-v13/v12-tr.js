(function () {
	'use strict';
	/* Before/after slider (v13.20), built the same way as zagsbeauty.com: a see-through native
	   range control covers the whole photo and its value drives --p. No custom touch code, no demo animation. */
	function cmp(el) {
		var r = document.createElement('input'), k = el.querySelector('.lzCmp-k');
		r.type = 'range'; r.min = 0; r.max = 100; r.step = 'any'; r.value = 50; r.className = 'lzCmp-rg';
		r.setAttribute('aria-label', 'Compare before and after');
		if (k) { k.setAttribute('aria-hidden', 'true'); k.tabIndex = -1; k.removeAttribute('role'); }
		el.appendChild(r);
		el.style.setProperty('--p', '50%');
		r.addEventListener('input', function () { el.style.setProperty('--p', r.value + '%'); });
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
