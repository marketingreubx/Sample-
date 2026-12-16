import express from 'express';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
try { for (const l of fs.readFileSync(path.join(__dirname,'.env'),'utf8').split('\n')) { const m=l.match(/^\s*([A-Z_]+)\s*=\s*(.*)\s*$/); if(m&&!process.env[m[1]]) process.env[m[1]]=m[2]; } } catch {}
const E = process.env;
const PORT = E.PORT || 3000;
const OWNER_EMAIL = (E.ADMIN_EMAIL || 'owner@mariamcollectionz.com').toLowerCase();
const OWNER_PASSWORD = E.ADMIN_PASSWORD || 'change-me';
const PK = E.PAYSTACK_PUBLIC_KEY || '', SK = E.PAYSTACK_SECRET_KEY || '';
const SECRET = E.SESSION_SECRET || crypto.createHash('sha256').update(OWNER_PASSWORD + '|mc').digest('hex');
const DATA = path.join(__dirname, 'data'), PUB = path.join(__dirname, 'public'), UP = path.join(PUB, 'uploads');
fs.mkdirSync(DATA, { recursive: true }); fs.mkdirSync(UP, { recursive: true });
const F = n => path.join(DATA, n + '.json');
const read = (n, d) => { try { return JSON.parse(fs.readFileSync(F(n), 'utf8')); } catch { return d; } };
const write = (n, v) => { const t = F(n) + '.tmp'; fs.writeFileSync(t, JSON.stringify(v, null, 1)); fs.renameSync(t, F(n)); };
const cfg = () => ({ phone: E.STORE_PHONE || '09038232917', email: E.STORE_EMAIL || 'hello@mariamcollectionz.com', bank: E.BANK_DETAILS || '', paystackKey: PK, card: !!(PK && SK) });
const clean = (s, n = 200) => String(s ?? '').replace(/[<>]/g, '').trim().slice(0, n);
const uid = () => crypto.randomBytes(8).toString('hex');
const shipping = (state, sub) => sub >= 300000 ? 0 : /lagos/i.test(state || '') ? 3500 : 6000;
const STATUSES = ['awaiting payment', 'paid', 'processing', 'shipped', 'delivered', 'cancelled'];
const PAID = ['paid', 'processing', 'shipped', 'delivered'];

// ---- auth helpers ----
const hmac = s => crypto.createHmac('sha256', SECRET).update(s).digest('base64url');
const tokSign = (o, hours = 24 * 14) => { const b = Buffer.from(JSON.stringify({ ...o, exp: Date.now() + hours * 3600e3 })).toString('base64url'); return b + '.' + hmac(b); };
const tokRead = h => { try { const [b, s] = String(h || '').replace('Bearer ', '').split('.'); if (!b || s !== hmac(b)) return null; const o = JSON.parse(Buffer.from(b, 'base64url')); return o.exp > Date.now() ? o : null; } catch { return null; } };
const hash = (pw, salt = crypto.randomBytes(16).toString('hex')) => ({ salt, hash: crypto.scryptSync(pw, salt, 64).toString('hex') });
const verify = (pw, rec) => { const a = Buffer.from(hash(pw, rec.salt).hash), b = Buffer.from(rec.hash); return a.length === b.length && crypto.timingSafeEqual(a, b); };
const tries = new Map();
const limited = (q, r) => { const k = q.ip, n = (tries.get(k) || []).filter(t => t > Date.now() - 9e5); if (n.length >= 12) { r.status(429).json({ error: 'Too many attempts. Try again in a few minutes.' }); return true; } n.push(Date.now()); tries.set(k, n); return false; };
const pub = u => ({ id: u.id, name: u.name, email: u.email, phone: u.phone || '', addresses: u.addresses || [], wishlist: u.wishlist || [] });

const userFrom = q => { const t = tokRead(q.headers.authorization); return t && t.t === 'u' ? read('users', []).find(x => x.id === t.id) : null; };
const optUser = (q, _r, n) => { q.user = userFrom(q); n(); };
const needUser = (q, r, n) => { q.user = userFrom(q); q.user ? n() : r.sendStatus(401); };
const needStaff = (...roles) => (q, r, n) => {
  const t = tokRead(q.headers.authorization); if (!t || t.t !== 's') return r.sendStatus(401);
  const m = t.id === 'owner' ? { id: 'owner', name: 'Owner', role: 'owner', email: OWNER_EMAIL } : read('staff', []).find(x => x.id === t.id);
  if (!m) return r.sendStatus(401);
  if (roles.length && !roles.includes(m.role)) return r.status(403).json({ error: 'Not allowed for your role.' });
  q.staff = m; n();
};

const app = express();
app.set('trust proxy', 1);
app.use('/api/staff/upload', express.json({ limit: '9mb' }));
app.use(express.json({ limit: '200kb', verify: (req, _res, buf) => { req.raw = buf; } }));
app.use(express.static(PUB, { extensions: ['html'] }));

// ---- products & reviews ----
const ratingOf = (rv, id) => { const l = rv.filter(x => x.productId === id && !x.hidden); const dist = [0, 0, 0, 0, 0]; l.forEach(x => dist[x.rating - 1]++); return { count: l.length, avg: l.length ? +(l.reduce((s, x) => s + x.rating, 0) / l.length).toFixed(1) : 0, dist }; };
app.get('/api/config', (_q, r) => r.json(cfg()));
app.get('/api/products', (_q, r) => { const rv = read('reviews', []); r.json(read('products', []).filter(p => p.active).map(p => ({ ...p, rating: ratingOf(rv, p.id) }))); });
app.get('/api/products/:id', (q, r) => {
  const p = read('products', []).find(x => x.id === q.params.id && x.active); if (!p) return r.sendStatus(404);
  const rv = read('reviews', []);
  r.json({ product: p, rating: ratingOf(rv, p.id), reviews: rv.filter(x => x.productId === p.id && !x.hidden).sort((a, b) => b.date.localeCompare(a.date)).slice(0, 30).map(x => ({ name: x.name, rating: x.rating, text: x.text, date: x.date, verified: x.verified })) });
});

// ---- customer accounts ----
app.post('/api/auth/register', (q, r) => {
  if (limited(q, r)) return;
  const b = q.body || {}, email = clean(b.email, 120).toLowerCase(), name = clean(b.name, 80), pw = String(b.password || '');
  if (!name || !/^\S+@\S+\.\S+$/.test(email)) return r.status(400).json({ error: 'Enter your name and a valid email.' });
  if (pw.length < 8) return r.status(400).json({ error: 'Password must be at least 8 characters.' });
  const us = read('users', []); if (us.some(u => u.email === email)) return r.status(409).json({ error: 'An account with this email already exists. Please sign in.' });
  const u = { id: uid(), name, email, phone: clean(b.phone, 30), ...hash(pw), addresses: [], wishlist: [], created: new Date().toISOString() };
  us.push(u); write('users', us); r.json({ token: tokSign({ t: 'u', id: u.id }), user: pub(u) });
});
app.post('/api/auth/login', (q, r) => {
  if (limited(q, r)) return;
  const email = clean(q.body?.email, 120).toLowerCase(), u = read('users', []).find(x => x.email === email);
  if (!u || !verify(String(q.body?.password || ''), u)) return r.status(401).json({ error: 'Incorrect email or password.' });
  r.json({ token: tokSign({ t: 'u', id: u.id }), user: pub(u) });
});
app.get('/api/me', needUser, (q, r) => r.json(pub(q.user)));
app.put('/api/me', needUser, (q, r) => {
  const us = read('users', []), u = us.find(x => x.id === q.user.id), b = q.body || {};
  if (b.name) u.name = clean(b.name, 80); if (b.phone != null) u.phone = clean(b.phone, 30);
  if (Array.isArray(b.addresses)) u.addresses = b.addresses.slice(0, 5).map(a => ({ label: clean(a.label, 30), address: clean(a.address, 250), city: clean(a.city, 80), state: clean(a.state, 60) }));
  write('users', us); r.json(pub(u));
});
app.put('/api/me/password', needUser, (q, r) => {
  const us = read('users', []), u = us.find(x => x.id === q.user.id);
  if (!verify(String(q.body?.current || ''), u)) return r.status(400).json({ error: 'Current password is incorrect.' });
  if (String(q.body?.next || '').length < 8) return r.status(400).json({ error: 'New password must be at least 8 characters.' });
  Object.assign(u, hash(q.body.next)); write('users', us); r.json({ ok: true });
});
app.post('/api/me/wishlist/:id', needUser, (q, r) => {
  const us = read('users', []), u = us.find(x => x.id === q.user.id); u.wishlist = u.wishlist || [];
  const i = u.wishlist.indexOf(q.params.id); i < 0 ? u.wishlist.push(q.params.id) : u.wishlist.splice(i, 1);
  write('users', us); r.json({ wishlist: u.wishlist });
});
const mine = u => read('orders', []).filter(o => o.userId === u.id || o.customer.email.toLowerCase() === u.email);
app.get('/api/me/orders', needUser, (q, r) => r.json(mine(q.user)));
app.post('/api/reviews', needUser, (q, r) => {
  const b = q.body || {}, rating = Math.round(+b.rating), text = clean(b.text, 600), p = read('products', []).find(x => x.id === b.productId);
  if (!p || !(rating >= 1 && rating <= 5) || text.length < 3) return r.status(400).json({ error: 'Add a star rating and a short review.' });
  if (!mine(q.user).some(o => PAID.includes(o.status) && o.items.some(i => i.id === p.id))) return r.status(403).json({ error: 'You can review pieces you have purchased.' });
  const rv = read('reviews', []), old = rv.find(x => x.productId === p.id && x.userId === q.user.id);
  if (old) Object.assign(old, { rating, text, date: new Date().toISOString() });
  else rv.push({ id: uid(), productId: p.id, userId: q.user.id, name: q.user.name.split(' ')[0] + ' ' + (q.user.name.split(' ')[1]?.[0] || '') , rating, text, date: new Date().toISOString(), verified: true, hidden: false });
  write('reviews', rv); r.json({ ok: true });
});
app.get('/api/me/reviews', needUser, (q, r) => r.json(read('reviews', []).filter(x => x.userId === q.user.id)));

// ---- orders ----
app.post('/api/orders', optUser, (q, r) => {
  const b = q.body || {}, c = b.customer || {};
  const cust = { name: clean(c.name, 80), email: clean(c.email, 120), phone: clean(c.phone, 30), address: clean(c.address, 250), city: clean(c.city, 80), state: clean(c.state, 60), note: clean(c.note, 300) };
  if (!cust.name || !/^\S+@\S+\.\S+$/.test(cust.email) || cust.phone.length < 7 || !cust.address || !cust.city || !cust.state) return r.status(400).json({ error: 'Please complete all delivery details.' });
  const method = b.method === 'card' && PK && SK ? 'card' : 'transfer';
  const products = read('products', []), items = [];
  for (const i of Array.isArray(b.items) ? b.items : []) {
    const p = products.find(x => x.id === i.id && x.active), qty = Math.floor(+i.qty);
    if (!p || !(qty >= 1 && qty <= 10)) return r.status(400).json({ error: 'A cart item is no longer available.' });
    if (!p.sizes.includes(i.size)) return r.status(400).json({ error: `Choose a size for ${p.name}.` });
    if (p.stock < qty) return r.status(400).json({ error: `${p.name} has only ${p.stock} left.` });
    items.push({ id: p.id, name: p.name, size: i.size, qty, price: p.price, image: p.images[0] });
  }
  if (!items.length) return r.status(400).json({ error: 'Your bag is empty.' });
  const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0), ship = shipping(cust.state, subtotal);
  const orders = read('orders', []), ref = 'MC' + Date.now().toString(36).toUpperCase() + crypto.randomBytes(2).toString('hex').toUpperCase(), now = new Date().toISOString();
  const order = { ref, created: now, status: 'awaiting payment', method, userId: q.user?.id || null, customer: cust, items, subtotal, shipping: ship, total: subtotal + ship, tracking: '', notes: [], history: [{ status: 'awaiting payment', at: now, by: 'customer' }] };
  orders.unshift(order); write('orders', orders);
  r.json({ ref, total: order.total, email: cust.email, method, bank: cfg().bank });
});
function setStatus(o, status, by) {
  if (o.status === status) return;
  if (status === 'cancelled' && o.stockTaken) { const ps = read('products', []); for (const i of o.items) { const p = ps.find(x => x.id === i.id); if (p) p.stock += i.qty; } write('products', ps); o.stockTaken = false; }
  if (PAID.includes(status) && !o.stockTaken) { const ps = read('products', []); for (const i of o.items) { const p = ps.find(x => x.id === i.id); if (p) p.stock = Math.max(0, p.stock - i.qty); } write('products', ps); o.stockTaken = true; }
  o.status = status; if (status === 'paid') o.paidAt = new Date().toISOString();
  (o.history ||= []).push({ status, at: new Date().toISOString(), by });
}
function markPaid(ref, paidKobo) {
  const orders = read('orders', []), o = orders.find(x => x.ref === ref);
  if (o && o.status === 'awaiting payment' && paidKobo >= o.total * 100) { setStatus(o, 'paid', 'paystack'); write('orders', orders); }
  return o;
}
async function paystackVerify(ref) {
  const res = await fetch('https://api.paystack.co/transaction/verify/' + encodeURIComponent(ref), { headers: { Authorization: 'Bearer ' + SK } });
  const j = await res.json(); return j.status && j.data?.status === 'success' ? j.data.amount : 0;
}
app.post('/api/orders/:ref/verify', async (q, r) => {
  try { const amt = await paystackVerify(q.params.ref); const o = amt ? markPaid(q.params.ref, amt) : null; r.json({ paid: !!o && o.status !== 'awaiting payment' }); }
  catch { r.status(502).json({ error: 'Could not verify payment.' }); }
});
app.post('/api/paystack/webhook', (q, r) => {
  const sig = crypto.createHmac('sha512', SK).update(q.raw || '').digest('hex');
  if (!SK || sig !== q.headers['x-paystack-signature']) return r.sendStatus(401);
  if (q.body.event === 'charge.success') markPaid(q.body.data.reference, q.body.data.amount);
  r.sendStatus(200);
});

// ---- staff portal ----
app.post('/api/staff/login', (q, r) => {
  if (limited(q, r)) return;
  const email = clean(q.body?.email, 120).toLowerCase(), pw = String(q.body?.password || '');
  if (email === OWNER_EMAIL) {
    const a = Buffer.from(hmac(pw)), b = Buffer.from(hmac(OWNER_PASSWORD));
    if (crypto.timingSafeEqual(a, b)) return r.json({ token: tokSign({ t: 's', id: 'owner' }, 12), me: { name: 'Owner', role: 'owner', email } });
  } else { const m = read('staff', []).find(x => x.email === email && x.active !== false); if (m && verify(pw, m)) return r.json({ token: tokSign({ t: 's', id: m.id }, 12), me: { name: m.name, role: m.role, email } }); }
  r.status(401).json({ error: 'Incorrect email or password.' });
});
const S = needStaff(), OWNER = needStaff('owner');
app.get('/api/staff/me', S, (q, r) => r.json({ name: q.staff.name, role: q.staff.role, email: q.staff.email }));
app.get('/api/staff/stats', S, (q, r) => {
  const os = read('orders', []), ps = read('products', []), paid = os.filter(o => PAID.includes(o.status));
  const days = []; for (let i = 13; i >= 0; i--) { const d = new Date(Date.now() - i * 864e5).toISOString().slice(0, 10); const dd = paid.filter(o => (o.paidAt || o.created).slice(0, 10) === d); days.push({ date: d, revenue: dd.reduce((s, o) => s + o.total, 0), orders: dd.length }); }
  const top = {}; paid.forEach(o => o.items.forEach(i => { top[i.name] = (top[i.name] || 0) + i.qty; }));
  const m = new Date().toISOString().slice(0, 7);
  r.json({ revenue: paid.reduce((s, o) => s + o.total, 0), monthRevenue: paid.filter(o => (o.paidAt || o.created).startsWith(m)).reduce((s, o) => s + o.total, 0), orders: os.length, byStatus: Object.fromEntries(STATUSES.map(s => [s, os.filter(o => o.status === s).length])), customers: read('users', []).length, lowStock: ps.filter(p => p.active && p.stock <= 3).map(p => ({ id: p.id, name: p.name, stock: p.stock })), days, top: Object.entries(top).sort((a, b) => b[1] - a[1]).slice(0, 5), recent: os.slice(0, 6) });
});
app.get('/api/staff/orders', S, (_q, r) => r.json(read('orders', [])));
app.patch('/api/staff/orders/:ref', S, (q, r) => {
  const orders = read('orders', []), o = orders.find(x => x.ref === q.params.ref); if (!o) return r.sendStatus(404);
  const b = q.body || {};
  if (b.status) { if (!STATUSES.includes(b.status)) return r.sendStatus(400); setStatus(o, b.status, q.staff.name); }
  if (b.tracking != null) o.tracking = clean(b.tracking, 200);
  if (b.note) (o.notes ||= []).push({ text: clean(b.note, 400), at: new Date().toISOString(), by: q.staff.name });
  write('orders', orders); r.json(o);
});
app.get('/api/staff/products', S, (_q, r) => r.json(read('products', [])));
const applyProduct = (p, b, owner) => {
  if (b.stock != null) p.stock = Math.max(0, Math.round(+b.stock) || 0);
  if (b.active != null) p.active = !!b.active;
  if (owner) {
    if (b.name) p.name = clean(b.name, 80); if (b.subtitle != null) p.subtitle = clean(b.subtitle, 80); if (b.description != null) p.description = clean(b.description, 800);
    if (b.price != null) p.price = Math.max(0, Math.round(+b.price) || 0);
    if (['kaftans', 'sets', 'occasion'].includes(b.category)) p.category = b.category;
    if (b.badge != null) p.badge = clean(b.badge, 20);
    if (Array.isArray(b.images) && b.images.length) p.images = b.images.map(x => clean(x, 200)).filter(x => /^(img|uploads)\/[\w.\-]+$/.test(x)).slice(0, 6);
    if (Array.isArray(b.sizes) && b.sizes.length) p.sizes = b.sizes.map(x => clean(x, 8)).slice(0, 12);
  }
  return p;
};
app.put('/api/staff/products/:id', S, (q, r) => { const ps = read('products', []), p = ps.find(x => x.id === q.params.id); if (!p) return r.sendStatus(404); applyProduct(p, q.body || {}, q.staff.role === 'owner'); write('products', ps); r.json(p); });
app.post('/api/staff/products', OWNER, (q, r) => {
  const b = q.body || {}, name = clean(b.name, 80); if (!name) return r.status(400).json({ error: 'Name required.' });
  const ps = read('products', []); let id = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); while (ps.some(x => x.id === id)) id += '-' + Math.floor(Math.random() * 99);
  const p = applyProduct({ id, name, category: 'kaftans', subtitle: '', description: '', price: 0, images: ['img/logo.png'], sizes: ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL'], stock: 0, badge: '', active: false }, b, true);
  ps.push(p); write('products', ps); r.json(p);
});
app.delete('/api/staff/products/:id', OWNER, (q, r) => { write('products', read('products', []).filter(x => x.id !== q.params.id)); r.json({ ok: true }); });
app.post('/api/staff/upload', S, (q, r) => {
  const m = /^data:image\/(png|jpe?g|webp);base64,(.+)$/.exec(q.body?.data || ''); if (!m) return r.status(400).json({ error: 'Upload a PNG, JPG or WebP image.' });
  const buf = Buffer.from(m[2], 'base64'); if (buf.length > 6e6) return r.status(400).json({ error: 'Image is over 6MB.' });
  const name = uid() + '.' + (m[1] === 'jpeg' ? 'jpg' : m[1]); fs.writeFileSync(path.join(UP, name), buf); r.json({ path: 'uploads/' + name });
});
app.get('/api/staff/customers', S, (_q, r) => {
  const os = read('orders', []), map = new Map();
  for (const u of read('users', [])) map.set(u.email, { name: u.name, email: u.email, phone: u.phone, joined: u.created, account: true, orders: 0, spent: 0 });
  for (const o of os) { const e = o.customer.email.toLowerCase(); const c = map.get(e) || map.set(e, { name: o.customer.name, email: e, phone: o.customer.phone, joined: o.created, account: false, orders: 0, spent: 0 }).get(e); c.orders++; if (PAID.includes(o.status)) c.spent += o.total; }
  r.json([...map.values()].sort((a, b) => b.spent - a.spent));
});
app.get('/api/staff/reviews', S, (_q, r) => { const ps = read('products', []); r.json(read('reviews', []).map(x => ({ ...x, product: ps.find(p => p.id === x.productId)?.name || x.productId })).sort((a, b) => b.date.localeCompare(a.date))); });
app.patch('/api/staff/reviews/:id', S, (q, r) => { const rv = read('reviews', []), x = rv.find(y => y.id === q.params.id); if (!x) return r.sendStatus(404); x.hidden = !!q.body?.hidden; write('reviews', rv); r.json(x); });
app.get('/api/staff/team', OWNER, (_q, r) => r.json([{ id: 'owner', name: 'Owner', email: OWNER_EMAIL, role: 'owner' }, ...read('staff', []).map(({ id, name, email, role, active }) => ({ id, name, email, role, active }))]));
app.post('/api/staff/team', OWNER, (q, r) => {
  const b = q.body || {}, email = clean(b.email, 120).toLowerCase(), name = clean(b.name, 80), pw = String(b.password || '');
  if (!name || !/^\S+@\S+\.\S+$/.test(email) || pw.length < 8) return r.status(400).json({ error: 'Name, valid email and a password of 8+ characters are required.' });
  const st = read('staff', []); if (email === OWNER_EMAIL || st.some(x => x.email === email)) return r.status(409).json({ error: 'That email is already on the team.' });
  st.push({ id: uid(), name, email, role: b.role === 'owner' ? 'owner' : 'staff', ...hash(pw), active: true }); write('staff', st); r.json({ ok: true });
});
app.delete('/api/staff/team/:id', OWNER, (q, r) => { write('staff', read('staff', []).filter(x => x.id !== q.params.id)); r.json({ ok: true }); });

app.get('/staff', (_q, r) => r.sendFile(path.join(PUB, 'staff.html')));
app.listen(PORT, () => console.log('Mariam Collectionz on :' + PORT + (PK && SK ? ' (Paystack on)' : ' (bank transfer only)')));
