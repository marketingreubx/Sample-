(function () {
  if (!window.MC || document.getElementById('mcai')) return;
  var CHIPS = ['Find an owambe look', 'What size am I?', 'Delivery fees', 'How do I pay?', 'Track my order'];
  var HELLO = { t: ['Hi, I’m the Mariam style assistant. Tell me the occasion, your budget, a colour or your measurements, and I’ll pick pieces for you.', 'I can also help with sizes, delivery, payment and your orders.'], c: CHIPS };
  var W = document.createElement('div');
  W.id = 'mcai';
  W.innerHTML =
    '<button class="mcai-fab" type="button" aria-label="Ask our style assistant" aria-expanded="false">' +
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H10l-5 4v-4H4z"/><path d="M8.5 10.5h.01M12 10.5h.01M15.5 10.5h.01"/></svg><span>Ask Mariam</span></button>' +
    '<section class="mcai-panel" role="dialog" aria-label="Mariam style assistant" hidden>' +
    '<header><span class="mcai-av" aria-hidden="true">M</span><div><b>Mariam style assistant</b><small>Looks, sizes, delivery and orders</small></div>' +
    '<button type="button" class="mcai-x" aria-label="Close">&times;</button></header>' +
    '<div class="mcai-log" aria-live="polite"></div><div class="mcai-chips"></div>' +
    '<form class="mcai-form"><input type="text" maxlength="300" placeholder="Ask about a look, size or delivery" aria-label="Your question" autocomplete="off">' +
    '<button type="submit" aria-label="Send"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l16-8-6 16-2.5-6.5z"/></svg></button></form></section>';
  document.body.appendChild(W);
  var fab = W.querySelector('.mcai-fab'), P = W.querySelector('.mcai-panel'), log = W.querySelector('.mcai-log'),
      chips = W.querySelector('.mcai-chips'), F = W.querySelector('form'), I = F.querySelector('input');
  var KEY = 'mcai-h', H = [], seen = [], busy = false;
  try { H = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) { H = []; }

  function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
  function save() { try { sessionStorage.setItem(KEY, JSON.stringify(H.slice(-30))); } catch (e) {} }
  function add(who, d, keep) {
    var b = el('div', 'mcai-m ' + who);
    if (who === 'me') { b.textContent = d; }
    else {
      (Array.isArray(d.t) ? d.t : [d.t || '']).forEach(function (line) { b.appendChild(el('p', null, line)); });
      if (d.p && d.p.length) {
        var g = el('div', 'mcai-ps');
        d.p.forEach(function (p) {
          if (seen.indexOf(p.u) < 0) seen.push(p.u);
          var a = el('a', 'mcai-p'); a.href = p.u;
          if (p.i) { var im = el('img'); im.src = p.i; im.alt = p.n; im.loading = 'lazy'; a.appendChild(im); }
          var s = el('span'); s.appendChild(el('b', null, p.n)); s.appendChild(el('em', null, p.p)); s.appendChild(el('i', null, 'View and choose size →'));
          a.appendChild(s); g.appendChild(a);
        });
        b.appendChild(g);
      }
      if (d.l && d.l.length) {
        var L = el('div', 'mcai-ls');
        d.l.forEach(function (l) { var a = el('a', null, l[0]); a.href = l[1]; L.appendChild(a); });
        b.appendChild(L);
      }
    }
    log.appendChild(b);
    log.scrollTop = log.scrollHeight;
    if (keep) { H.push([who, d]); save(); }
  }
  function setChips(c) {
    chips.innerHTML = '';
    (c || []).forEach(function (t) { var b = el('button', null, t); b.type = 'button'; b.onclick = function () { ask(t); }; chips.appendChild(b); });
  }
  function ask(m) {
    m = (m || '').trim();
    if (!m || busy) return;
    busy = true; add('me', m, true); I.value = ''; setChips([]);
    var t = el('div', 'mcai-m bot mcai-typing'); t.innerHTML = '<i></i><i></i><i></i>'; log.appendChild(t); log.scrollTop = log.scrollHeight;
    var fd = new FormData();
    fd.append('action', 'mc_ai'); fd.append('nonce', MC.nonce); fd.append('m', m);
    seen.slice(-60).forEach(function (u) { fd.append('seen[]', u); });
    fetch(MC.ajax, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) { t.remove(); var d = r && r.data ? r.data : { t: ['Sorry, something went wrong. Please try again.'] }; add('bot', d, true); setChips(d.c); })
      .catch(function () { t.remove(); add('bot', { t: ['I couldn’t connect just now. Please try again.'] }, false); setChips(CHIPS); })
      .then(function () { busy = false; });
  }
  function open(o) {
    P.hidden = !o; fab.setAttribute('aria-expanded', o ? 'true' : 'false'); document.body.classList.toggle('mcai-open', o);
    if (!o) return;
    if (!log.children.length) {
      if (H.length) { H.forEach(function (h) { add(h[0], h[1], false); }); var last = H[H.length - 1]; setChips(last[0] === 'bot' && last[1].c && last[1].c.length ? last[1].c : CHIPS); }
      else { add('bot', HELLO, false); setChips(CHIPS); }
    }
    if (window.matchMedia('(min-width: 1001px)').matches) setTimeout(function () { I.focus(); }, 60);
  }
  fab.addEventListener('click', function () { open(P.hidden); });
  W.querySelector('.mcai-x').addEventListener('click', function () { open(false); fab.focus(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !P.hidden) open(false); });
  F.addEventListener('submit', function (e) { e.preventDefault(); ask(I.value); });
})();
