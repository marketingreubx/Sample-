/* Lizaffair v13 — reveal, counters, sticky CTA, quick booking */
(function () {
	'use strict';
	var d = document;
	function ready(f) { if (d.readyState !== 'loading') f(); else d.addEventListener('DOMContentLoaded', f); }
	ready(function () {
		var rv = d.querySelectorAll('[data-rv]');
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }); }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
			rv.forEach(function (el) { io.observe(el); });
			var cio = new IntersectionObserver(function (es) {
				es.forEach(function (e) {
					if (!e.isIntersecting) return; cio.unobserve(e.target);
					var el = e.target, to = parseFloat(el.dataset.count), dec = (el.dataset.count.split('.')[1] || '').length, t0 = null;
					function f(t) { if (!t0) t0 = t; var p = Math.min(1, (t - t0) / 1400); el.textContent = (to * (1 - Math.pow(1 - p, 3))).toFixed(dec); if (p < 1) requestAnimationFrame(f); }
					requestAnimationFrame(f);
				});
			}, { threshold: 0.6 });
			d.querySelectorAll('[data-count]').forEach(function (el) { cio.observe(el); });
		} else rv.forEach(function (el) { el.classList.add('in'); });

		var st = d.querySelector('.lh-sticky'), hero = d.querySelector('.lh-hero'), foot = d.querySelector('.lf');
		if (st && hero) {
			var on = function () { var y = window.scrollY, h = hero.offsetHeight, fy = foot ? foot.getBoundingClientRect().top : 1e9; st.classList.toggle('on', y > h * 0.7 && fy > window.innerHeight * 0.85); };
			window.addEventListener('scroll', on, { passive: true }); on();
		}

		function go(branch, q) {
			try { if (branch) localStorage.setItem('lizb_branch', branch); } catch (e) {}
			location.href = '/book/' + (q ? '?q=' + encodeURIComponent(q) : '');
		}
		var qb = d.querySelector('[data-qb]');
		if (qb) qb.addEventListener('submit', function (e) { e.preventDefault(); go((qb.querySelector('[name=b]:checked') || {}).value, qb.q.value); });
		d.querySelectorAll('[data-branch]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); go(a.dataset.branch, ''); }); });

		/* booking page: prefill treatment search from ?q= */
		var q = new URLSearchParams(location.search).get('q');
		if (q && d.body.classList.contains('lizb-page')) {
			var n = 0, iv = setInterval(function () {
				var inp = d.querySelector('#lizb-book .lizb-search input');
				if (inp || ++n > 40) {
					clearInterval(iv);
					if (inp) { inp.value = q; inp.dispatchEvent(new Event('input', { bubbles: true })); }
				}
			}, 120);
		}
	});
})();
