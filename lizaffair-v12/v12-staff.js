/* Lizaffair v12 — staff Availability + CSV Import views, drawer scroll lock */
(function () {
	'use strict';
	var DAYS = [['mon', 'Monday'], ['tue', 'Tuesday'], ['wed', 'Wednesday'], ['thu', 'Thursday'], ['fri', 'Friday'], ['sat', 'Saturday'], ['sun', 'Sunday']];
	function fmtD(d) { var p = d.split('-'); if (p.length === 2) return new Date(2000, p[0] - 1, p[1]).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }) + ' · every year'; return new Date(p[0], p[1] - 1, p[2]).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }); }

	function avail(c) {
		var el = c.el, esc = c.esc;
		c.api('v12/availability').then(function (o) {
			var closed = o.closed.slice();
			function closedHtml() {
				return closed.length ? closed.map(function (x, i) { return '<div class="lz12-off"><div><b>' + esc(fmtD(x.date)) + '</b>' + (x.note ? '<span>' + esc(x.note) + '</span>' : '') + '</div><button type="button" class="s2-ghost" data-rm="' + i + '" aria-label="Remove">×</button></div>'; }).join('') : '<p class="lz12-mut">No days off added.</p>';
			}
			el.innerHTML = '<div class="s2-head"><h1>Availability</h1></div><p class="lz12-mut lz12-lead">Set when clients can book online. Changes apply to the booking page straight away.</p>'
				+ '<form class="lz12-av" data-av><div class="s2-card s2-pad"><h3>Weekly hours</h3><div class="lz12-days">'
				+ DAYS.map(function (d) { var h = o.hours[d[0]]; return '<div class="lz12-day' + (h.open ? '' : ' off') + '" data-day="' + d[0] + '"><label class="lz12-sw"><input type="checkbox" name="open"' + (h.open ? ' checked' : '') + '><i></i><b>' + d[1] + '</b></label><div class="lz12-tm"><input class="s2-in sm" type="time" name="from" value="' + esc(h.from) + '"><span>to</span><input class="s2-in sm" type="time" name="to" value="' + esc(h.to) + '"></div><em>Closed</em></div>'; }).join('')
				+ '</div></div>'
				+ '<div class="s2-card s2-pad"><h3>Days off &amp; holidays</h3><div class="lz12-offs" data-offs>' + closedHtml() + '</div>'
				+ '<div class="lz12-add"><input class="s2-in" type="date" data-nd><input class="s2-in" type="text" placeholder="Reason (optional)" data-nn maxlength="60"><label class="lz12-chk"><input type="checkbox" data-ny> Every year</label><button type="button" class="s2-btn" data-add>Add day off</button></div></div>'
				+ '<div class="s2-card s2-pad"><h3>Booking rules</h3><div class="lz12-rules">'
				+ '<label>Time between slots<span><input class="s2-in" type="number" min="5" max="240" name="step" value="' + (o.step || 30) + '"> min</span></label>'
				+ '<label>Clients at the same time<span><input class="s2-in" type="number" min="1" max="50" name="capacity" value="' + (o.capacity || 1) + '"></span></label>'
				+ '<label>Minimum notice<span><input class="s2-in" type="number" min="0" max="1440" name="lead" value="' + (o.lead || 0) + '"> min</span></label></div></div>'
				+ '<div class="lz12-save"><button class="s2-btn" type="submit">Save availability</button></div></form>';
			var f = el.querySelector('[data-av]');
			f.addEventListener('change', function (e) { var d = e.target.closest('[data-day]'); if (d && e.target.name === 'open') d.classList.toggle('off', !e.target.checked); });
			f.addEventListener('click', function (e) {
				var rm = e.target.closest('[data-rm]');
				if (rm) { closed.splice(+rm.dataset.rm, 1); f.querySelector('[data-offs]').innerHTML = closedHtml(); }
				if (e.target.closest('[data-add]')) {
					var d = f.querySelector('[data-nd]').value, n = f.querySelector('[data-nn]').value.trim(), y = f.querySelector('[data-ny]').checked;
					if (!d) { c.toast('Pick a date first', 1); return; }
					var k = y ? d.slice(5) : d;
					if (!closed.some(function (x) { return x.date === k; })) closed.push({ date: k, note: n });
					closed.sort(function (a, b) { return a.date.slice(-5) < b.date.slice(-5) ? -1 : 1; });
					f.querySelector('[data-offs]').innerHTML = closedHtml(); f.querySelector('[data-nd]').value = ''; f.querySelector('[data-nn]').value = '';
				}
			});
			f.addEventListener('submit', function (e) {
				e.preventDefault();
				var hours = {}; f.querySelectorAll('[data-day]').forEach(function (d) { hours[d.dataset.day] = { open: d.querySelector('[name=open]').checked, from: d.querySelector('[name=from]').value, to: d.querySelector('[name=to]').value }; });
				var b = f.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Saving…';
				c.api('v12/availability', { hours: hours, closed: closed, step: f.step.value, capacity: f.capacity.value, lead: f.lead.value })
					.then(function () { c.toast('Availability saved'); }).catch(c.fail).then(function () { b.disabled = false; b.textContent = 'Save availability'; });
			});
		}).catch(c.fail);
	}

	/* ---------- CSV import ---------- */
	function parseCSV(t) {
		t = t.replace(/^﻿/, '');
		var first = t.split(/\r?\n/)[0] || '', cnt = function (ch) { return first.split(ch).length; };
		var dl = cnt('\t') > cnt(',') && cnt('\t') > cnt(';') ? '\t' : cnt(';') > cnt(',') ? ';' : ',';
		var rows = [], row = [], f = '', q = false;
		for (var i = 0; i < t.length; i++) {
			var ch = t[i];
			if (q) { if (ch === '"') { if (t[i + 1] === '"') { f += '"'; i++; } else q = false; } else f += ch; }
			else if (ch === '"') q = true;
			else if (ch === dl) { row.push(f); f = ''; }
			else if (ch === '\n' || ch === '\r') { if (ch === '\r' && t[i + 1] === '\n') i++; row.push(f); f = ''; if (row.join('').trim()) rows.push(row); row = []; }
			else f += ch;
		}
		row.push(f); if (row.join('').trim()) rows.push(row);
		return rows;
	}
	var FIELDS = {
		clients: [['name', 'Full name', /^(full|client|customer|contact)?name$|^client$|^customer$/], ['first', 'First name', /first/], ['last', 'Last name', /last|surname/], ['email', 'Email', /e-?mail/], ['phone', 'Phone', /phone|mobile|tel|whatsapp|cell/], ['birthday', 'Birthday', /birth|dob/], ['note', 'Notes', /note|comment|remark/]],
		bookings: [['date', 'Date *', /^(appointment|booking|start|scheduled)?(date|day|start)/], ['time', 'Time', /time|hour/], ['name', 'Client name *', /^(full|client|customer|contact)?name$|^client$|^customer$/], ['first', 'First name', /first/], ['last', 'Last name', /last|surname/], ['email', 'Email', /e-?mail/], ['phone', 'Phone', /phone|mobile|tel|whatsapp|cell/], ['service', 'Treatment', /service|treatment|item|type|product|package/], ['price', 'Price', /price|amount|total|value|revenue|cost/], ['duration', 'Duration', /duration|length|mins|minutes/], ['status', 'Status', /^(appointment|booking)?status$/], ['paid', 'Payment status', /pay|paid/], ['branch', 'Branch', /location|branch|venue|shop|store/], ['note', 'Notes', /note|comment|remark/]]
	};
	function imp(c) {
		var el = document.createElement('div'), esc = c.esc, type = 'clients', data = null, map = {};
		function norm(h) { return String(h).toLowerCase().replace(/[^a-z]/g, ''); }
		function guess() {
			map = {}; var used = {}, H = data[0].map(norm);
			FIELDS[type].forEach(function (fd) { for (var i = 0; i < H.length; i++) if (!used[i] && fd[2].test(H[i]) && !(fd[0] === 'date' && /birth|created|updated/.test(H[i]))) { map[fd[0]] = i; used[i] = 1; break; } });
		}
		function rowsOut() { return data.slice(1).map(function (r) { var o = {}; Object.keys(map).forEach(function (k) { if (map[k] >= 0) o[k] = (r[map[k]] || '').trim(); }); return o; }); }
		function render() {
			var h = '<div class="s2-head"><h1>Import</h1></div><p class="lz12-mut lz12-lead">Move your clients and appointment history from Fresha, Booksy, Square, Vagaro, Setmore, Excel or Google Sheets. Export a CSV file there, then upload it here.</p>'
				+ '<div class="s2-card s2-pad"><div class="lz12-seg">' + [['clients', 'Clients'], ['bookings', 'Bookings']].map(function (s) { return '<button type="button" data-t="' + s[0] + '"' + (type === s[0] ? ' class="on"' : '') + '>' + s[1] + '</button>'; }).join('') + '</div>'
				+ '<label class="lz12-drop"><input type="file" accept=".csv,text/csv,.txt" data-file hidden><b>' + (data ? esc(el._fname || 'File') + ' · ' + (data.length - 1) + ' rows' : 'Choose a CSV file') + '</b><span>' + (data ? 'Tap to choose a different file' : 'or drop it here') + '</span></label>'
				+ '<a href="#" class="s2-link lz12-tpl" data-tpl>Download a sample ' + type + ' CSV</a></div>';
			if (data) {
				var cols = data[0];
				h += '<div class="s2-card s2-pad"><h3>Match your columns</h3><p class="lz12-mut">We matched what we could. Check each one.</p><div class="lz12-map">'
					+ FIELDS[type].map(function (fd) { return '<label>' + fd[1] + '<select class="s2-in" data-m="' + fd[0] + '"><option value="-1">— Skip —</option>' + cols.map(function (cn, i) { return '<option value="' + i + '"' + (map[fd[0]] === i ? ' selected' : '') + '>' + esc(cn || 'Column ' + (i + 1)) + '</option>'; }).join('') + '</select></label>'; }).join('') + '</div></div>';
				var pv = rowsOut().slice(0, 5), keys = FIELDS[type].filter(function (fd) { return map[fd[0]] >= 0; });
				h += '<div class="s2-card s2-pad"><h3>Preview</h3><div class="lz12-tw"><table class="lz12-tbl"><tr>' + keys.map(function (k) { return '<th>' + esc(k[1].replace(' *', '')) + '</th>'; }).join('') + '</tr>' + pv.map(function (r) { return '<tr>' + keys.map(function (k) { return '<td>' + esc(r[k[0]] || '') + '</td>'; }).join('') + '</tr>'; }).join('') + '</table></div>'
					+ (type === 'bookings' ? '<p class="lz12-mut">Past appointments are saved as completed and no messages are sent. Treatments are matched to your menu by name. Duplicates are skipped.</p>' : '<p class="lz12-mut">Existing clients are matched by email or phone and updated, not duplicated. No emails are sent.</p>')
					+ '<div class="lz12-go"><button type="button" class="s2-btn" data-go>Import ' + (data.length - 1) + ' ' + type + '</button></div><div data-res></div></div>';
			}
			el.innerHTML = h;
		}
		function load(file) {
			if (!file) return;
			var r = new FileReader();
			r.onload = function () { var rows = parseCSV(String(r.result)); if (rows.length < 2) { c.toast('That file has no rows', 1); return; } data = rows; el._fname = file.name; guess(); render(); };
			r.readAsText(file);
		}
		el.onchange = function (e) { if (e.target.matches('[data-file]')) load(e.target.files[0]); if (e.target.matches('[data-m]')) { map[e.target.dataset.m] = +e.target.value; render(); } };
		el.ondragover = function (e) { if (e.target.closest('.lz12-drop')) { e.preventDefault(); } };
		el.ondrop = function (e) { if (e.target.closest('.lz12-drop')) { e.preventDefault(); load(e.dataTransfer.files[0]); } };
		el.onclick = function (e) {
			var t = e.target.closest('[data-t]');
			if (t) { type = t.dataset.t; if (data) guess(); render(); return; }
			if (e.target.closest('[data-tpl]')) {
				e.preventDefault();
				var csv = type === 'clients' ? 'Name,Email,Phone,Birthday,Notes\nAda Obi,ada@example.com,08031234567,1994-03-12,Sensitive skin\n' : 'Date,Time,Client,Email,Phone,Service,Price,Status,Location\n2025-11-02,14:00,Ada Obi,ada@example.com,08031234567,Hydra Facial,45000,Completed,Jabi\n';
				var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' })); a.download = 'lizaffair-' + type + '-sample.csv'; a.click(); return;
			}
			var go = e.target.closest('[data-go]');
			if (go) {
				if (type === 'bookings' && !(map.date >= 0)) { c.toast('Match the Date column first', 1); return; }
				if (!(map.name >= 0) && !(map.first >= 0)) { c.toast('Match the client name column first', 1); return; }
				var all = rowsOut(), tot = { added: 0, updated: 0, skipped: 0, errors: [] }, i = 0, B = 100, res = el.querySelector('[data-res]');
				go.disabled = true;
				(function next() {
					if (i >= all.length) {
						go.textContent = 'Done';
						res.innerHTML = '<div class="lz12-done"><b>' + tot.added + ' added</b>' + (tot.updated ? ' · ' + tot.updated + ' updated' : '') + (tot.skipped ? ' · ' + tot.skipped + ' skipped' : '') + '</div>' + (tot.errors.length ? '<ul class="lz12-err">' + tot.errors.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '');
						c.toast('Import finished'); return;
					}
					go.textContent = 'Importing ' + Math.min(i + B, all.length) + ' of ' + all.length + '…';
					c.api('v12/import', { type: type, rows: all.slice(i, i + B), offset: i }).then(function (r) { ['added', 'updated', 'skipped'].forEach(function (k) { tot[k] += r[k]; }); tot.errors = tot.errors.concat(r.errors).slice(0, 40); i += B; next(); })
						.catch(function (er) { c.fail(er); go.disabled = false; go.textContent = 'Retry import'; });
				})();
			}
		};
		c.el.innerHTML = ''; c.el.appendChild(el); render();
	}
	window.LZ12 = { avail: avail, imp: imp };

	/* lock page scroll while the mobile menu is open */
	document.addEventListener('DOMContentLoaded', function () {
		var app = document.getElementById('lzs'); if (!app) return;
		var y = 0, on = false, b = document.body;
		new MutationObserver(function () {
			var o = app.classList.contains('s2-open');
			if (o === on) return; on = o;
			if (o) { y = window.scrollY; b.style.position = 'fixed'; b.style.top = -y + 'px'; b.style.left = '0'; b.style.right = '0'; }
			else { b.style.position = b.style.top = b.style.left = b.style.right = ''; window.scrollTo(0, y); }
		}).observe(app, { attributes: true, attributeFilter: ['class'] });
	});
})();
