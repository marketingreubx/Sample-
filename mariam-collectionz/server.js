import express from 'express';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
// optional .env loader (no dependency)
try { for (const l of fs.readFileSync(path.join(__dirname,'.env'),'utf8').split('\n')) { const m=l.match(/^\s*([A-Z_]+)\s*=\s*(.*)\s*$/); if(m&&!process.env[m[1]]) process.env[m[1]]=m[2]; } } catch {}

const E = process.env;
const PORT = E.PORT || 3000;
const ADMIN_PASSWORD = E.ADMIN_PASSWORD || 'change-me';
const PK = E.PAYSTACK_PUBLIC_KEY || '', SK = E.PAYSTACK_SECRET_KEY || '';
const SECRET = crypto.createHash('sha256').update(ADMIN_PASSWORD + '|mc').digest('hex');
const DATA = path.join(__dirname, 'data');
const PF = path.join(DATA, 'products.json'), OF = path.join(DATA, 'orders.json');
const read = (f, d) => { try { return JSON.parse(fs.readFileSync(f, 'utf8')); } catch { return d; } };
const write = (f, v) => { const t = f + '.tmp'; fs.writeFileSync(t, JSON.stringify(v, null, 1)); fs.renameSync(t, f); };
const cfg = () => ({ phone: E.STORE_PHONE || '09048312109', email: E.STORE_EMAIL || 'hello@mariamcollectionz.com', bank: E.BANK_DETAILS || '', paystackKey: PK, card: !!(PK && SK) });

const shipping = (state, sub) => sub >= 300000 ? 0 : /lagos/i.test(state || '') ? 3500 : 6000;
const app = express();
app.use(express.json({ limit: '200kb', verify: (req, _res, buf) => { req.raw = buf; } }));
app.use(express.static(path.join(__dirname, 'public')));

const clean = (s, n = 200) => String(s ?? '').replace(/[<>]/g, '').trim().slice(0, n);

app.get('/api/config', (_q, r) => r.json(cfg()));
app.get('/api/products', (_q, r) => r.json(read(PF, []).filter(p => p.active)));

app.post('/api/orders', (q, r) => {
  const b = q.body || {}, c = b.customer || {};
  const cust = { name: clean(c.name, 80), email: clean(c.email, 120), phone: clean(c.phone, 30), address: clean(c.address, 250), city: clean(c.city, 80), state: clean(c.state, 60), note: clean(c.note, 300) };
  if (!cust.name || !/^\S+@\S+\.\S+$/.test(cust.email) || cust.phone.length < 7 || !cust.address || !cust.city || !cust.state) return r.status(400).json({ error: 'Please complete all delivery details.' });
  const method = b.method === 'card' && PK && SK ? 'card' : 'transfer';
  const products = read(PF, []);
  const items = [];
  for (const i of Array.isArray(b.items) ? b.items : []) {
    const p = products.find(x => x.id === i.id && x.active), qty = Math.floor(+i.qty);
    if (!p || !(qty >= 1 && qty <= 10)) return r.status(400).json({ error: 'A cart item is no longer available.' });
    if (!p.sizes.includes(i.size)) return r.status(400).json({ error: `Choose a size for ${p.name}.` });
    if (p.stock < qty) return r.status(400).json({ error: `${p.name} has only ${p.stock} left.` });
    items.push({ id: p.id, name: p.name, size: i.size, qty, price: p.price, image: p.images[0] });
  }
  if (!items.length) return r.status(400).json({ error: 'Your bag is empty.' });
  const subtotal = items.reduce((s, i) => s + i.price * i.qty, 0), ship = shipping(cust.state, subtotal);
  const orders = read(OF, []);
  const ref = 'MC' + Date.now().toString(36).toUpperCase() + crypto.randomBytes(2).toString('hex').toUpperCase();
  const order = { ref, created: new Date().toISOString(), status: 'awaiting payment', method, customer: cust, items, subtotal, shipping: ship, total: subtotal + ship };
  orders.unshift(order); write(OF, orders);
  r.json({ ref, total: order.total, email: cust.email, method, bank: cfg().bank });
});

function markPaid(ref, paidKobo) {
  const orders = read(OF, []), o = orders.find(x => x.ref === ref);
  if (!o) return null;
  if (o.status === 'awaiting payment' && paidKobo >= o.total * 100) {
    o.status = 'paid'; o.paidAt = new Date().toISOString();
    const ps = read(PF, []);
    for (const i of o.items) { const p = ps.find(x => x.id === i.id); if (p) p.stock = Math.max(0, p.stock - i.qty); }
    write(PF, ps); write(OF, orders);
  }
  return o;
}
async function paystackVerify(ref) {
  const res = await fetch('https://api.paystack.co/transaction/verify/' + encodeURIComponent(ref), { headers: { Authorization: 'Bearer ' + SK } });
  const j = await res.json();
  return j.status && j.data?.status === 'success' ? j.data.amount : 0;
}
app.post('/api/orders/:ref/verify', async (q, r) => {
  try {
    const amt = await paystackVerify(q.params.ref);
    const o = amt ? markPaid(q.params.ref, amt) : null;
    r.json({ paid: !!o && o.status !== 'awaiting payment' });
  } catch { r.status(502).json({ error: 'Could not verify payment.' }); }
});
app.post('/api/paystack/webhook', (q, r) => {
  const sig = crypto.createHmac('sha512', SK).update(q.raw || '').digest('hex');
  if (!SK || sig !== q.headers['x-paystack-signature']) return r.sendStatus(401);
  const e = q.body; if (e.event === 'charge.success') markPaid(e.data.reference, e.data.amount);
  r.sendStatus(200);
});
app.get('/api/orders/:ref', (q, r) => {
  const o = read(OF, []).find(x => x.ref === q.params.ref);
  if (!o) return r.sendStatus(404);
  r.json({ ref: o.ref, status: o.status, total: o.total, method: o.method, items: o.items, name: o.customer.name });
});

// ---- admin ----
const sign = t => crypto.createHmac('sha256', SECRET).update(String(t)).digest('hex');
app.post('/api/admin/login', (q, r) => {
  const a = Buffer.from(sign(q.body?.password || '')), b = Buffer.from(sign(ADMIN_PASSWORD));
  if (!crypto.timingSafeEqual(a, b)) return r.status(401).json({ error: 'Wrong password' });
  const exp = Date.now() + 12 * 3600e3; r.json({ token: exp + '.' + sign(exp) });
});
const auth = (q, r, n) => { const [exp, s] = String(q.headers.authorization || '').replace('Bearer ', '').split('.'); if (exp > Date.now() && s === sign(exp)) return n(); r.sendStatus(401); };
app.get('/api/admin/orders', auth, (_q, r) => r.json(read(OF, [])));
app.patch('/api/admin/orders/:ref', auth, (q, r) => {
  const ok = ['awaiting payment', 'paid', 'shipped', 'delivered', 'cancelled'];
  const orders = read(OF, []), o = orders.find(x => x.ref === q.params.ref);
  if (!o || !ok.includes(q.body.status)) return r.sendStatus(400);
  if (q.body.status === 'paid' && o.status === 'awaiting payment') { markPaid(o.ref, o.total * 100); return r.json(read(OF, []).find(x => x.ref === o.ref)); }
  o.status = q.body.status; write(OF, orders); r.json(o);
});
app.get('/api/admin/products', auth, (_q, r) => r.json(read(PF, [])));
app.put('/api/admin/products/:id', auth, (q, r) => {
  const ps = read(PF, []), p = ps.find(x => x.id === q.params.id);
  if (!p) return r.sendStatus(404);
  const b = q.body;
  if (b.price != null) p.price = Math.max(0, Math.round(+b.price) || 0);
  if (b.stock != null) p.stock = Math.max(0, Math.round(+b.stock) || 0);
  if (b.active != null) p.active = !!b.active;
  if (b.name) p.name = clean(b.name, 80);
  if (b.description != null) p.description = clean(b.description, 600);
  write(PF, ps); r.json(p);
});

app.get('/admin', (_q, r) => r.sendFile(path.join(__dirname, 'public/admin.html')));
app.listen(PORT, () => console.log('Mariam Collectionz on :' + PORT + (PK && SK ? ' (Paystack on)' : ' (bank transfer only)')));
