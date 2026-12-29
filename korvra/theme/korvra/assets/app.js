(() => {
window.KVOK = 1;
const $ = (s, c = document) => c.querySelector(s), $$ = (s, c = document) => [...c.querySelectorAll(s)];
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const money = (n, d = 2) => { n *= KV.rate || 1; return KV.cur + (d ? n : Math.ceil(+n.toFixed(2))).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }); };
/* a page kept by the browser from before the currency changed: load it fresh, once */
const curNow = () => { const c = document.cookie.match(/korvra_cur=([A-Z]{3})/)?.[1]; if (c && c !== KV.code && sessionStorage.kvcur !== c + location.href) { sessionStorage.kvcur = c + location.href; location.reload(); } };
curNow(); addEventListener('pageshow', e => e.persisted && curNow());
document.addEventListener('click', e => document.querySelectorAll('.cur[open]').forEach(d => d.contains(e.target) || (d.open = false)));
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.cur[open]').forEach(d => { d.open = false; d.firstElementChild.focus(); }); });
const post = (e, d) => { const b = new FormData(); for (const [k, v] of Object.entries(d || {})) [].concat(v).forEach(x => b.append(Array.isArray(v) ? k + '[]' : k, x)); return fetch(KV.ajax.replace('%%e%%', 'korvra_' + e), { method: 'POST', body: b, credentials: 'same-origin' }).then(r => { if (!r.ok) throw Error(); return r.json(); }); };

/* overlays */
let last;
const shade = $('.shade');
const open = id => { const el = $('#' + id); if (!el) return; close(true); last = document.activeElement; el.inert = false; el.classList.add('on'); if (!el.matches('.modal')) shade?.classList.add('on'); document.body.classList.add('lock'); setTimeout(() => $(el.dataset.auto !== undefined ? '[data-close]' : 'input:not([type=hidden],[type=radio]),[data-close]', el)?.focus(), 60); if (id === 'bag') loadBag(); $$('img[data-src]', el).forEach(wake); };
const close = keep => { const on = $$('.drawer.on,.search.on,.modal.on'); on.forEach(e => { e.classList.remove('on'); e.inert = true; }); shade?.classList.remove('on'); document.body.classList.remove('lock'); if (on.length && !keep) last?.focus(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape') close();
  if (e.key === 'Tab') { const el = $('.drawer.on,.search.on,.modal.on'); if (!el) return; const f = $$('a[href],button:not(:disabled),input:not([type=hidden]),select', el).filter(x => x.offsetParent); if (!f.length) return; if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f.at(-1).focus(); } else if (!e.shiftKey && document.activeElement === f.at(-1)) { e.preventDefault(); f[0].focus(); } } });

/* popup memory, in days */
const keep = d => { try { localStorage.kvclub = Date.now() + d * 864e5; } catch {} };

/* pictures nobody can see yet wait until the page is done */
const wake = i => { if (i.dataset.srcset) i.srcset = i.dataset.srcset; i.src = i.dataset.src; i.removeAttribute('data-src'); i.removeAttribute('data-srcset'); };
const seen = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { seen.unobserve(e.target); $$('img[data-src]', e.target).forEach(wake); } }), { rootMargin: '120px' });
const late = (c = document) => $$('.card__t', c).forEach(t => seen.observe(t));
const idle = () => setTimeout(late, 400); document.readyState === 'complete' ? idle() : addEventListener('load', idle);
['pointerenter', 'focusin'].forEach(n => $('.has')?.addEventListener(n, () => $$('.mega img[data-src]').forEach(wake), { once: true }));
document.addEventListener('click', e => { const b = e.target.closest('[data-hold]'); if (!b) return; const on = b.closest('section').classList.toggle('held'); b.textContent = on ? 'Play' : 'Pause'; b.setAttribute('aria-pressed', on); });

/* bag */
const bag = $('[data-bag]'), err = $('.drawer__err');
let loaded = false;
const paint = r => { if (!bag) return; loaded = true; bag.innerHTML = r.html; bag.classList.remove('wait'); err.hidden = !r.error; err.textContent = r.error || ''; $$('[data-count]').forEach(c => { c.textContent = r.count; c.hidden = !r.count; c.classList.remove('pop'); void c.offsetWidth; c.classList.add('pop'); }); return r; };
const fail = () => { bag?.classList.remove('wait'); if (err) { err.hidden = false; err.textContent = 'We could not reach the shop. Check your connection and try again.'; } };
const loadBag = () => { if (!loaded) post('bag').then(paint).catch(fail); };
/* pages are shared from a cache, so the bag count is always asked for */
if (/woocommerce_items_in_cart=[1-9]/.test(document.cookie) && $('[data-count]')) loadBag();
const add = (ids, btn) => { btn?.classList.add('busy'); if (btn) btn.disabled = true; return post('add', { ids }).then(r => { paint(r); open('bag'); err.hidden = !r.error; }).catch(() => { open('bag'); fail(); }).finally(() => { if (btn) { btn.classList.remove('busy'); btn.disabled = false; } }); };

document.addEventListener('click', e => {
  const t = e.target; let b;
  if ((b = t.closest('[data-fold]'))) { const on = b.getAttribute('aria-expanded') !== 'true'; b.setAttribute('aria-expanded', on); $('#' + b.getAttribute('aria-controls')).hidden = !on; return; }
  if ((b = t.closest('[data-open]'))) { e.preventDefault(); return open(b.dataset.open); }
  if (t.closest('[data-close]') || t.matches('.modal')) return close();
  if ((b = t.closest('[data-add]'))) return add([b.dataset.add], b);
  if ((b = t.closest('[data-remove],[data-q]'))) { const l = b.closest('.k-line'); const q = b.dataset.q ? +$('.k-qty span', l).textContent + +b.dataset.q : 0; bag.classList.add('wait'); return void post('qty', { key: l.dataset.key, qty: q }).then(paint).catch(fail); }
  if ((b = t.closest('[data-wish]'))) { if (!KV.nonce) return void (location.href = KV.account); return void fetch(KV.rest + 'korvra/v1/wishlist', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': KV.nonce }, body: JSON.stringify({ id: b.dataset.wish }) }).then(r => r.json()).then(r => { if (r.ok) $$(`[data-wish="${b.dataset.wish}"]`).forEach(x => x.setAttribute('aria-pressed', r.on)); }); }
  if ((b = t.closest('[data-copy]'))) return void navigator.clipboard?.writeText(b.dataset.copy).then(() => { $('span', b).textContent = 'Copied'; }).catch(() => {});
  if ((b = t.closest('[data-sl]'))) { const r = $('.card__t', b.parentElement); return r.scrollBy({ left: +b.dataset.sl * r.clientWidth, behavior: calm ? 'auto' : 'smooth' }); }
  if ((b = t.closest('[data-rail]'))) { const r = $('.rail', b.closest('section')); r.scrollBy({ left: +b.dataset.rail * r.clientWidth * .7, behavior: calm ? 'auto' : 'smooth' }); }
});
document.addEventListener('submit', e => {
  const f = e.target, btn = $('button[type=submit],button:not([type])', f), msg = $('.k-form__msg', f);
  const say = (m, bad) => { if (msg) { msg.textContent = m; msg.classList.toggle('err', !!bad); } };
  if (f.matches('[data-quick]')) { e.preventDefault(); bag.classList.add('wait'); post('add', { ids: [f.elements.id.value] }).then(paint).catch(fail); }
  else if (f.matches('[data-pair]')) { e.preventDefault(); const s = $$('[data-size]', f), miss = s.find(x => !x.value); if (miss) { say('Choose a size for both pieces.', true); return miss.focus(); } say(''); add(s.map(x => x.value), btn); }
  else if (f.matches('[data-buy]')) { e.preventDefault(); const id = f.elements.variation_id ? $('input[name=variation_id]:checked', f)?.value : f.elements['add-to-cart'].value; if (!id) return say('Choose a size first.', true); say(''); add([id], btn); }
  else if (f.dataset.rest) { e.preventDefault(); btn.disabled = true; fetch(KV.rest + 'korvra/v1/' + f.dataset.rest, { method: 'POST', body: new FormData(f) }).then(r => r.json()).then(r => { say(r.message || 'Something went wrong. Please try again.', !r.ok); if (r.ok) { f.reset(); if (f.closest('#club')) { keep(3650); $('.pop__a').hidden = true; $('.pop__d').hidden = false; $('.pop__c').focus(); } } }).catch(() => say('We could not send that. Please try again.', true)).finally(() => btn.disabled = false); }
});

/* card photos: arrows and dots follow the swipe */
document.addEventListener('scroll', e => { const r = e.target; if (!r.matches?.('.card__t')) return; const n = Math.round(r.scrollLeft / r.clientWidth), w = r.parentElement; $$('.card__d i', w).forEach((d, i) => d.classList.toggle('on', i === n)); $$('[data-sl]', w).forEach(b => b.disabled = +b.dataset.sl < 0 ? n < 1 : n >= r.children.length - 1); }, { capture: true, passive: true });


/* header, reveals, drift */
const head = $('[data-head]'), drift = calm ? [] : $$('[data-drift]'); let y0 = scrollY, tick = false;
const frame = () => { tick = false; const y = scrollY; head?.classList.toggle('stuck', y > 40); head?.classList.toggle('up', y > 500 && y > y0 && !head.matches(':focus-within,:hover')); y0 = y;
  drift.forEach(d => { const r = d.parentElement.getBoundingClientRect(); if (r.bottom > 0 && r.top < innerHeight) d.style.transform = `translate3d(0,${((r.top + r.height / 2 - innerHeight / 2) / innerHeight * -5).toFixed(2)}%,0)`; }); };
addEventListener('scroll', () => { if (!tick) { tick = true; requestAnimationFrame(frame); } }, { passive: true }); if (scrollY) frame();
const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' }); $$('.rv').forEach(e => io.observe(e));
/* motion: only things still below the screen are prepared, so nothing already visible blinks */
if (!calm) {
  const split = (n, c) => [...n.childNodes].forEach(k => {
    if (k.nodeType === 1) return split(k, c);
    if (k.nodeType !== 3 || !k.data.trim()) return;
    const f = document.createDocumentFragment();
    k.data.split(/(\s+)/).forEach(t => {
      if (!t.trim()) return f.append(t);
      const o = document.createElement('i'), q = document.createElement('i');
      o.className = 'w'; o.style.setProperty('--w', c.n++); q.textContent = t; o.append(q); f.append(o);
    });
    k.replaceWith(f);
  });
  $$('h2.rv').forEach(h => { if (!h.classList.contains('in')) { split(h, { n: 0 }); h.classList.add('sp'); } });
  const show = (e, i) => { e.style.setProperty('--d', Math.min(i, 6) * 80 + 'ms'); e.classList.add('in'); };
  const mo = new IntersectionObserver(es => {
    let i = 0;
    es.forEach(({ isIntersecting: on, target: t }) => {
      if (!on) return;
      mo.unobserve(t);
      if (t.matches('.rail')) $$('.up', t).forEach(show); else show(t, t.matches('.power') ? 0 : i++);
    });
  }, { rootMargin: '0px 0px -7% 0px' });
  const low = e => e.getBoundingClientRect().top > innerHeight;
  $$('.rail').filter(low).forEach(r => { [...r.children].forEach(e => e.classList.add('up')); mo.observe(r); });
  $$('.tile,.cats__g a,.train__b li,.ab-lv li,.power .k-pair,.products .card').filter(e => !e.closest('.rail,[hidden],.sup__r') && low(e)).forEach(e => { e.classList.add('up'); mo.observe(e); });
  $$('.power').filter(low).forEach(e => { e.classList.add('mo'); mo.observe(e); });
}


/* training tabs */
$$('[data-tabs]').forEach(s => { const t = $$('[role=tab]', s); const pick = b => { t.forEach(x => { const on = x === b; x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1; $('#' + x.getAttribute('aria-controls')).hidden = !on; }); }; t.forEach((b, i) => { b.onclick = () => pick(b); b.onkeydown = e => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); const n = t[(i + d + t.length) % t.length]; n.focus(); pick(n); } }; }); });

/* support slider */
$$('[data-sup]').forEach(s => { const r = $('input', s); const set = () => { r.style.setProperty('--v', (r.value - 1) * 50 + '%'); r.setAttribute('aria-valuetext', ['Light', 'Medium', 'High'][r.value - 1]); $$('[data-lv]', s).forEach(p => p.hidden = p.dataset.lv !== r.value); }; r.oninput = set; set(); });

/* search */
const sb = $('#search'); if (sb) { const inp = $('[type=search]', sb), out = $('.search__r', sb); let t, n = 0; inp.oninput = () => { clearTimeout(t); const q = inp.value.trim(); if (q.length < 2) return void (out.innerHTML = ''); t = setTimeout(() => { const me = ++n; fetch(KV.rest + 'wc/store/v1/products?per_page=6&search=' + encodeURIComponent(q)).then(r => r.json()).then(l => { if (me !== n) return; out.textContent = ''; if (!l.length) { const p = document.createElement('p'); p.textContent = 'No matches. Try "legging" or "bra".'; return out.append(p); } l.forEach(p => { const a = document.createElement('a'); a.href = p.permalink; const im = new Image(); im.src = p.images[0]?.thumbnail || ''; im.alt = ''; const s = document.createElement('span'); s.innerHTML = p.name; a.append(im, s); out.append(a); }); }); }, 220); }; }

/* product page */
const buy = $('[data-buy]'); if (buy) { const note = $('.buy__n', buy), upd = () => { const c = $('input[name=variation_id]:checked', buy); if (note) { const q = +c?.dataset.qty; note.textContent = c && c.dataset.qty && q <= 5 ? `Only ${q} left in this size` : ''; } }; buy.addEventListener('change', () => { upd(); $('.k-form__msg', buy).textContent = ''; }); upd();
  const st = $('[data-stick]'); const bb = $('.buy__b', buy); addEventListener('scroll', () => st.classList.toggle('on', bb.getBoundingClientRect().bottom < 0), { passive: true }); $('button', st).onclick = () => { const v = buy.elements.variation_id; if (v && !$('input[name=variation_id]:checked', buy)) { buy.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' }); $('.k-form__msg', buy).textContent = 'Choose a size first.'; } else buy.requestSubmit(); }; }

/* size finder */
$$('.k-finder').forEach(f => { const T = JSON.parse(f.dataset.table), form = $('form', f), out = $('.k-finder__r', f); let unit = 'in';
  form.onsubmit = e => e.preventDefault();
  form.oninput = e => { const u = form.elements.unit.value; if (u !== unit) { ['bust', 'waist', 'hips'].forEach(k => { const i = form.elements[k]; if (i.value) i.value = Math.round((u === 'cm' ? i.value * 2.54 : i.value / 2.54) * 2) / 2; }); unit = u; }
    const S = Object.keys(T), v = ['bust', 'waist', 'hips'].map(k => +form.elements[k].value * (u === 'in' ? 2.54 : 1)); if (!v.some(Boolean)) return;
    const pick = j => { if (!v[j]) return null; const i = S.findIndex(s => v[j] <= T[s][j][1] + .5); return i < 0 ? 99 : i; }; const b = pick(0), lo = [pick(1), pick(2)].filter(x => x !== null), low = lo.length ? Math.max(...lo) : null;
    const line = (l, i) => i === null ? '' : `<p>${l}: ${i > 5 ? 'above our current range. Message us and we will help.' : '<strong>' + S[i] + '</strong>'}</p>`; out.innerHTML = line('Tops', b) + line('Bottoms', low) + (b !== null && low !== null && b !== low && b < 6 && low < 6 ? '<p>You can mix sizes in a set and still get the set price.</p>' : ''); }; });

/* set builder */
$$('[data-build]').forEach(w => { const bar = $('.k-build__bar', w), btn = $('.btn', bar), sum = $('.k-build__sum', bar), pct = +w.dataset.pct; const sel = k => $(`[data-for=${k}]`, bar), cur = k => $(`input[name=b-${k}]:checked`, w);
  const total = () => { const a = cur('top'), b = cur('bottom'); btn.disabled = !(sel('top').value && sel('bottom').value); if (a && b) { const t = +a.dataset.price + +b.dataset.price; sum.innerHTML = `<del>${money(t)}</del> ${money(t * (1 - pct / 100))}`; } else if (a || b) sum.textContent = a ? 'Now choose a bottom' : 'Now choose a top'; };
  w.addEventListener('change', e => { const i = e.target; if (i.matches('.k-opt input')) { const k = i.name.slice(2), s = sel(k), was = s.selectedOptions[0]?.dataset.l; s.disabled = false; s.innerHTML = `<option value="">${k === 'top' ? 'Top' : 'Bottom'} size</option>`; JSON.parse(i.dataset.sizes).forEach(z => { const o = new Option(z.label + (z.stock ? '' : ' (sold out)'), z.id); o.disabled = !z.stock; o.dataset.l = z.label; if (z.stock && was === z.label) o.selected = true; s.add(o); }); $(`[data-pic=${k}]`, bar).style.backgroundImage = `url("${i.dataset.img}")`; } total(); });
  bar.onsubmit = e => { e.preventDefault(); add([sel('top').value, sel('bottom').value], btn); }; });

/* shop filters */
const ff = $('[data-filter]'); if (ff) { let t; const go = () => { $$('[type=hidden][name^=filter_]', ff).forEach(h => h.value = $$(`[data-list=${h.name}]:checked`, ff).map(x => x.value).join(',')); const q = new URLSearchParams(new FormData(ff)); [...q].forEach(([k, v]) => { if (!v || v === 'menu_order') q.delete(k); }); if (!q.get('filter_size')) q.delete('query_type_size'); if (!q.get('filter_color')) q.delete('query_type_color'); const u = ff.action + (q.size ? '?' + q : ''); const res = $('[data-results]'); res.classList.add('wait');
    fetch(u).then(r => r.text()).then(h => { const d = new DOMParser().parseFromString(h, 'text/html'), n = $('[data-results]', d); if (!n) return void (location.href = u); res.innerHTML = n.innerHTML; late(res); $('.filters summary').innerHTML = $('.filters summary', d).innerHTML; $('.ban__h').textContent = $('.ban__h', d).textContent; $('[data-n]').textContent = $('[data-n]', d).textContent; const c = $('.filters .link', d), old = $('.link', ff); old?.remove(); if (c) ff.append(c); history.replaceState(null, '', u); }).catch(() => location.href = u).finally(() => res.classList.remove('wait')); };
  ff.addEventListener('input', e => { if (e.target.matches('[data-price]')) { $('output', ff).textContent = money(+e.target.value, 0); $('[name=max_price]', ff).value = +e.target.value < 100 ? e.target.value : ''; } clearTimeout(t); t = setTimeout(go, e.target.type === 'range' ? 350 : 60); }); ff.onsubmit = e => { e.preventDefault(); go(); }; $('.shop__s select').onchange = go; }

/* 10% popup: once, after some interest, never over another panel */
const pop = $('#club'); if (pop) { let due = false, quiet = false; try { quiet = +localStorage.kvclub > Date.now(); } catch {}
  const show = () => { if (due || quiet) return; if ($('.drawer.on,.search.on,.modal.on') || document.activeElement?.matches('input,select,textarea')) return void setTimeout(show, 6000); due = true; $$('img[data-src]', pop).forEach(wake); open('club'); keep(30); };
  if (!quiet) { setTimeout(() => $$('img[data-src]', pop).forEach(wake), 5000); setTimeout(show, 9000); document.addEventListener('mouseleave', e => { if (e.clientY <= 0) show(); }); } }

/* checkout discount code */
$('[data-code]')?.addEventListener('click', e => { const b = e.currentTarget, w = b.closest('.k-code'), i = $('input', w), m = $('p', w); if (!i.value.trim()) return i.focus(); b.disabled = true; const d = new FormData(); d.append('security', b.dataset.code); d.append('coupon_code', i.value.trim()); d.append('billing_email', $('#billing_email')?.value || '');
  fetch(KV.ajax.replace('%%e%%', 'apply_coupon'), { method: 'POST', body: d, credentials: 'same-origin' }).then(r => r.text()).then(h => { const t = new DOMParser().parseFromString(h, 'text/html').body; m.textContent = t.textContent.trim(); m.classList.toggle('err', !!$('.woocommerce-error,.is-error', t)); window.jQuery?.(document.body).trigger('update_checkout'); }).catch(() => { m.textContent = 'We could not check that code. Try again.'; }).finally(() => b.disabled = false); });
$('#k-code')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); $('[data-code]').click(); } });

/* checkout add-on */
document.addEventListener('change', e => { if (e.target.id === 'korvra-bump') { e.target.disabled = true; post('bump').then(() => window.jQuery?.(document.body).trigger('update_checkout')).then(() => { e.target.disabled = false; }).catch(() => { e.target.disabled = false; e.target.checked = !e.target.checked; }); } });
})();
