const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const NG=n=>'₦'+Number(n).toLocaleString('en-NG');
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const api=async(u,o={})=>{const h={'Content-Type':'application/json'};const t=localStorage.mc_tok;if(t)h.Authorization='Bearer '+t;const r=await fetch(u,{...o,headers:h});let j={};try{j=await r.json()}catch{}if(!r.ok)throw Object.assign(new Error(j.error||'Something went wrong'),{status:r.status});return j};
const IC={bag:'<svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8zM9 8V6a3 3 0 016 0v2"/></svg>',user:'<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>',heart:'<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.6-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.4-7 10-7 10z"/></svg>',search:'<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/></svg>',menu:'<svg viewBox="0 0 24 24"><path d="M4 8h16M4 16h10"/></svg>'};
let products=[],cfg={phone:'09048312109'},me=null,cart=JSON.parse(localStorage.getItem('mc_cart')||'[]');
const prod=id=>products.find(p=>p.id===id);
const SH=(st,sub)=>sub>=300000?0:/lagos/i.test(st||'')?3500:6000;
const sub=()=>cart.reduce((s,i)=>s+(prod(i.id)?.price||0)*i.qty,0);
const saveCart=()=>{localStorage.setItem('mc_cart',JSON.stringify(cart));const n=cart.reduce((s,i)=>s+i.qty,0);$$('[data-cartn]').forEach(e=>{e.textContent=n;e.dataset.n=n})};
const stars=(a)=>{const f=Math.round(a);return `<span class="stars">${'★'.repeat(f)}<i>${'★'.repeat(5-f)}</i></span>`};

// ---- shell ----
const PAGE=document.body.dataset.page||'';
$('#hdr').innerHTML=`<div class="ann">Free delivery over ₦300,000 &nbsp;·&nbsp; Call or text 09048312109</div>
<header id="hd"><div class="wrap"><div class="nav1">
 <div class="l"><button class="ic" id="burger" aria-label="Menu">${IC.menu}</button><a class="txtlink" href="index.html#about" style="margin-left:.6rem">Our Story</a></div>
 <a class="brand" href="index.html" aria-label="Mariam Collectionz"><img src="img/logo.png" alt="Mariam Collectionz"></a>
 <div class="r"><a class="ic" href="account.html#wishlist" aria-label="Wishlist">${IC.heart}<b data-wn data-n="0"></b></a><a class="ic" href="account.html" aria-label="Account">${IC.user}</a><button class="ic" id="bag" aria-label="Bag">${IC.bag}<b data-cartn data-n="0">0</b></button></div>
</div>
<div class="nav2"><form class="sbox" action="shop.html"><input name="q" placeholder="Search kaftans, sets, gowns…" aria-label="Search"><button aria-label="Search">${IC.search}</button></form>
 <nav class="pills"><a class="pill" href="shop.html" data-c="all">New In</a><a class="pill" href="shop.html?c=kaftans" data-c="kaftans">Kaftans</a><a class="pill" href="shop.html?c=sets" data-c="sets">Sets</a><a class="pill" href="shop.html?c=occasion" data-c="occasion">Occasion</a><a class="pill" href="index.html#looks">Shop the Looks</a></nav></div>
</div></header>`;
$('#ftr').innerHTML=`<footer><div class="wrap"><div class="fg">
 <div><img src="img/logo.png" alt="Mariam Collectionz"><p>Luxury ready-to-wear for women, hand-finished in small batches. Est. 2017.</p></div>
 <div><h4>Shop</h4><ul><li><a href="shop.html">New In</a></li><li><a href="shop.html?c=kaftans">Kaftans</a></li><li><a href="shop.html?c=sets">Sets</a></li><li><a href="shop.html?c=occasion">Occasion</a></li></ul></div>
 <div><h4>Account</h4><ul><li><a href="account.html">Sign in</a></li><li><a href="account.html#orders">My orders</a></li><li><a href="account.html#wishlist">Wishlist</a></li></ul></div>
 <div><h4>Help</h4><ul><li><a href="#" data-info="ship">Shipping &amp; returns</a></li><li><a href="index.html#about">Our story</a></li><li><a href="staff.html">Staff portal</a></li></ul></div>
 <div><h4>Contact</h4><ul><li><a href="tel:+2349048312109">09048312109</a></li><li><a href="mailto:hello@mariamcollectionz.com">hello@mariamcollectionz.com</a></li></ul></div>
</div><div class="copy"><span>© 2026 Mariam Collectionz</span><span>All rights reserved</span></div></div></footer>
<div class="ov" id="ov"></div>
<aside class="drawer left" id="mdrawer"><div class="dhead"><h3>Menu</h3><button class="x" data-close>&times;</button></div><div class="dbody mnav"><a href="shop.html">New In</a><a href="shop.html?c=kaftans">Kaftans</a><a href="shop.html?c=sets">Sets</a><a href="shop.html?c=occasion">Occasion</a><a href="index.html#looks">Shop the Looks</a><a href="index.html#about">Our Story</a><a href="account.html">My Account</a><a href="tel:+2349048312109">Call 09048312109</a></div></aside>
<aside class="drawer" id="drawer"><div class="dhead"><h3>Your bag</h3><button class="x" data-close>&times;</button></div><div class="dbody" id="dbody"></div><div class="dfoot" id="dfoot"></div></aside>
<div class="modal" id="modal"></div><div class="toast" id="toast"></div>`;
if(PAGE==='shop'){const c=new URLSearchParams(location.search).get('c')||'all';$$('.pills [data-c]').forEach(a=>a.classList.toggle('on',a.dataset.c===c))}
const ov=$('#ov'),drawer=$('#drawer'),mdrawer=$('#mdrawer'),modal=$('#modal');
const closeAll=()=>{drawer.classList.remove('on');mdrawer.classList.remove('on');modal.classList.remove('on');ov.classList.remove('on')};
ov.onclick=closeAll;document.addEventListener('click',e=>{if(e.target.closest('[data-close]')||e.target.closest('.mnav a'))closeAll()});
document.addEventListener('keydown',e=>e.key==='Escape'&&closeAll());
$('#burger').onclick=()=>{mdrawer.classList.add('on');ov.classList.add('on')};
function toast(t){const e=$('#toast');e.textContent=t;e.classList.add('on');setTimeout(()=>e.classList.remove('on'),2200)}
function openModal(html){modal.innerHTML='<button class="x" data-close>&times;</button>'+html;drawer.classList.remove('on');modal.classList.add('on');ov.classList.add('on')}
document.addEventListener('click',e=>{if(e.target.closest('[data-info="ship"]')){e.preventDefault();openModal('<div class="done"><h2>Shipping &amp; returns</h2><p style="max-width:34rem;margin:1rem auto;color:#5a5055">Delivery within Lagos ₦3,500, other Nigerian states ₦6,000, free over ₦300,000. Orders ship within 5–10 working days as pieces are hand-finished. For international orders or fitting questions, call 09048312109. Unworn items may be exchanged within 7 days.</p></div>')}});

// ---- auth + wishlist ----
function setMe(u){me=u;$$('[data-wn]').forEach(e=>{const n=u?u.wishlist.length:0;e.textContent=n;e.dataset.n=n});$$('.heart,.heartbtn').forEach(h=>h.classList.toggle('on',!!u&&u.wishlist.includes(h.dataset.heart)))}
async function loadMe(){if(!localStorage.mc_tok)return setMe(null);try{setMe(await api('/api/me'))}catch{localStorage.removeItem('mc_tok');setMe(null)}}
function authForm(el,ok){
  let mode='login';
  const draw=()=>{el.innerHTML=`<div class="tabs2"><button data-m="login" class="${mode==='login'?'on':''}">Sign in</button><button data-m="register" class="${mode==='register'?'on':''}">Create account</button></div>
  <form id="af"><div class="fld">${mode==='register'?'<div class="full"><label class="lab">Full name</label><input name="name" required autocomplete="name"></div><div class="full"><label class="lab">Phone</label><input name="phone" type="tel" autocomplete="tel"></div>':''}
  <div class="full"><label class="lab">Email</label><input name="email" type="email" required autocomplete="email"></div>
  <div class="full"><label class="lab">Password${mode==='register'?' (8+ characters)':''}</label><input name="password" type="password" required minlength="${mode==='register'?8:1}" autocomplete="${mode==='register'?'new-password':'current-password'}"></div></div>
  <div class="err" id="aerr"></div><button class="btn block" style="height:50px">${mode==='login'?'Sign in':'Create account'}</button></form>`;
  $$('[data-m]',el).forEach(b=>b.onclick=()=>{mode=b.dataset.m;draw()});
  $('#af',el).onsubmit=async e=>{e.preventDefault();const b=$('.btn',el);b.disabled=true;try{const r=await api('/api/auth/'+mode,{method:'POST',body:JSON.stringify(Object.fromEntries(new FormData(e.target)))});localStorage.mc_tok=r.token;setMe(r.user);ok&&ok(r.user)}catch(x){$('#aerr',el).textContent=x.message;b.disabled=false}}};
  draw();
}
function openAuth(after){openModal('<div style="padding:2.4rem"><h2 style="font-size:2.3rem;margin-bottom:1.2rem">Welcome</h2><div id="am"></div></div>');authForm($('#am'),u=>{closeAll();toast('Welcome, '+u.name.split(' ')[0]);after&&after()})}
async function toggleWish(id){if(!me)return openAuth(()=>toggleWish(id));const r=await api('/api/me/wishlist/'+id,{method:'POST'});me.wishlist=r.wishlist;setMe(me);toast(r.wishlist.includes(id)?'Saved to wishlist':'Removed from wishlist')}
document.addEventListener('click',e=>{const h=e.target.closest('[data-heart]');if(h){e.preventDefault();e.stopPropagation();toggleWish(h.dataset.heart)}});

// ---- cards ----
function cardHTML(p){const r=p.rating||{count:0,avg:0};
 return `<article class="card" data-id="${p.id}" data-c="${p.category}"><div class="ph"><a href="product.html?id=${p.id}" aria-label="${esc(p.name)}" style="position:absolute;inset:0;z-index:1"></a>
 ${p.stock<1?'<div class="sold">Sold out</div>':p.badge?`<span class="badge">${esc(p.badge)}</span>`:''}
 <img src="${p.images[0]}" alt="${esc(p.name)}" loading="lazy">${p.images[1]?`<img class="b" src="${p.images[1]}" alt="" loading="lazy">`:''}
 <button class="heart ${me&&me.wishlist.includes(p.id)?'on':''}" data-heart="${p.id}" aria-label="Wishlist">${IC.heart}</button>
 ${p.stock>0?`<button class="quick" data-quick="${p.id}" style="z-index:3">Quick add</button>`:''}</div>
 <h3><a href="product.html?id=${p.id}">${esc(p.name)}</a></h3><div class="meta">${r.count?stars(r.avg)+' '+r.avg:esc(p.subtitle)}</div><div class="pr">${NG(p.price)}</div></article>`}
document.addEventListener('click',e=>{const q=e.target.closest('[data-quick]');if(q){e.preventDefault();openQuick(q.dataset.quick)}});
function openQuick(id){
  const p=prod(id);if(!p)return;let size='';
  openModal(`<div class="qv"><div class="g"><img src="${p.images[0]}" alt="${esc(p.name)}"></div><div class="in"><span class="eyebrow">${esc(p.subtitle)}</span><h2>${esc(p.name)}</h2><div class="price">${NG(p.price)}</div><p>${esc(p.description)}</p>
  <span class="lbl">Select size</span><div class="sizes" id="qs">${p.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div><div class="err" id="qe"></div>
  <button class="btn block" id="qa" style="height:52px">Add to bag</button><p style="margin-top:1rem"><a class="ul" href="product.html?id=${p.id}">View full details</a></p></div></div>`);
  $$('#qs button').forEach(b=>b.onclick=()=>{size=b.dataset.s;$$('#qs button').forEach(x=>x.classList.toggle('on',x===b));$('#qe').textContent=''});
  $('#qa').onclick=()=>{if(!size)return $('#qe').textContent='Please choose a size.';add(p.id,size);closeAll();openCart()};
}
function add(id,size,qty=1){const l=cart.find(i=>i.id===id&&i.size===size);l?l.qty=Math.min(10,l.qty+qty):cart.push({id,size,qty});saveCart();renderCart();toast('Added to your bag')}

// ---- cart ----
function renderCart(){
  cart=cart.filter(i=>!products.length||prod(i.id));const b=$('#dbody'),f=$('#dfoot');
  if(!cart.length){b.innerHTML='<div class="empty">Your bag is empty</div>';f.innerHTML='<a class="btn block" href="shop.html">Continue shopping</a>';saveCart();return}
  b.innerHTML=cart.map((i,n)=>{const p=prod(i.id);if(!p)return '';return `<div class="li"><img src="${p.images[0]}" alt=""><div><h4>${esc(p.name)}</h4><small>Size ${i.size}</small><br><div class="qty"><button data-q="${n}" data-d="-1">−</button><span>${i.qty}</span><button data-q="${n}" data-d="1">+</button></div><button class="rm" data-rm="${n}">Remove</button></div><b style="font-weight:400">${NG(p.price*i.qty)}</b></div>`}).join('');
  const s=sub();f.innerHTML=`<div class="row"><span>Subtotal</span><span>${NG(s)}</span></div><small style="color:var(--grey)">Delivery calculated at checkout${s<300000?' · free over ₦300,000':' · free delivery applied'}</small><button class="btn block" id="chk" style="height:52px;margin-top:1rem">Checkout</button>`;
  saveCart();$('#chk').onclick=checkout;
}
document.addEventListener('click',e=>{const q=e.target.closest('[data-q]'),r=e.target.closest('[data-rm]');
  if(q){const i=cart[q.dataset.q];i.qty=Math.max(1,Math.min(10,i.qty+ +q.dataset.d));renderCart()}
  if(r){cart.splice(r.dataset.rm,1);renderCart()}});
function openCart(){renderCart();modal.classList.remove('on');mdrawer.classList.remove('on');drawer.classList.add('on');ov.classList.add('on')}
$('#bag').onclick=openCart;

// ---- checkout ----
const STATES=['Abia','Abuja (FCT)','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
function checkout(){
  if(!cart.length)return;const a=me?.addresses?.[0]||{};
  openModal(`<div class="co"><h2>Checkout</h2>${me?'':'<p style="margin:-.6rem 0 1rem;color:var(--grey);font-size:.9rem">Have an account? <a class="ul" href="#" id="si">Sign in</a> to track this order from your dashboard.</p>'}<div class="cog"><form id="cf"><div class="fld">
  <input class="full" name="name" placeholder="Full name" required autocomplete="name" value="${esc(me?.name||'')}">
  <input name="email" type="email" placeholder="Email" required autocomplete="email" value="${esc(me?.email||'')}"><input name="phone" type="tel" placeholder="Phone number" required autocomplete="tel" value="${esc(me?.phone||'')}">
  <input class="full" name="address" placeholder="Delivery address" required autocomplete="street-address" value="${esc(a.address||'')}">
  <input name="city" placeholder="City / Town" required value="${esc(a.city||'')}"><select name="state" required><option value="">State</option>${STATES.map(s=>`<option ${s===a.state?'selected':''}>${s}</option>`).join('')}</select>
  <textarea class="full" name="note" rows="2" placeholder="Order note (optional)"></textarea></div>
  <span class="lbl" style="display:block;margin-top:1.2rem">Payment</span><div class="pay">
  ${cfg.card?`<label><input type="radio" name="method" value="card" checked><span>Pay now with card / bank / USSD<small>Secured by Paystack</small></span></label>`:''}
  <label><input type="radio" name="method" value="transfer" ${cfg.card?'':'checked'}><span>Bank transfer<small>Place your order, then transfer. We confirm and ship once payment is received.</small></span></label></div>
  <div class="err" id="cerr"></div><button class="btn block" id="pbtn" style="height:52px">Place order</button></form>
  <div class="sum"><span class="lbl">Order summary</span><div id="sumi"></div></div></div></div>`);
  const f=$('#cf'),draw=()=>{const s=sub(),sh=SH(f.state.value,s);$('#sumi').innerHTML=cart.map(i=>{const p=prod(i.id);return `<div class="li"><img src="${p.images[0]}" alt=""><div><h4 style="font-size:.95rem">${esc(p.name)}</h4><small>${i.size} × ${i.qty}</small></div><b style="font-size:.9rem;font-weight:400">${NG(p.price*i.qty)}</b></div>`}).join('')+`<div class="row" style="margin-top:1rem"><span>Subtotal</span><span>${NG(s)}</span></div><div class="row"><span>Delivery</span><span>${f.state.value?(sh?NG(sh):'Free'):'Select state'}</span></div><div class="row t"><span>Total</span><span>${NG(s+sh)}</span></div>`};
  f.state.onchange=draw;draw();if($('#si'))$('#si').onclick=e=>{e.preventDefault();openAuth(checkout)};
  f.onsubmit=async e=>{e.preventDefault();const btn=$('#pbtn'),err=$('#cerr');err.textContent='';btn.disabled=true;btn.textContent='Please wait…';
    const d=Object.fromEntries(new FormData(f));
    try{const o=await api('/api/orders',{method:'POST',body:JSON.stringify({items:cart,method:d.method,customer:d})});
      if(o.method==='card')return payCard(o,d);finish(o,false)}
    catch(x){err.textContent=x.message;btn.disabled=false;btn.textContent='Place order'}};
}
function payCard(o,d){
  const run=()=>PaystackPop.setup({key:cfg.paystackKey,email:o.email,amount:o.total*100,currency:'NGN',ref:o.ref,metadata:{name:d.name,phone:d.phone},
    callback:r=>{api('/api/orders/'+o.ref+'/verify',{method:'POST'}).then(v=>finish(o,v.paid))},
    onClose:()=>{const b=$('#pbtn');if(b){b.disabled=false;b.textContent='Place order';$('#cerr').textContent='Payment not completed. You can try again.'}}}).openIframe();
  if(window.PaystackPop)return run();const s=document.createElement('script');s.src='https://js.paystack.co/v1/inline.js';s.onload=run;document.head.appendChild(s);
}
function finish(o,paid){
  cart=[];saveCart();loadProducts();
  openModal(`<div class="done"><span class="eyebrow">Thank you</span><h2>${paid?'Payment received':'Order placed'}</h2><div class="ref">${o.ref}</div>
  ${paid?'<p style="color:#5a5055">Your payment was successful. We’ll be in touch about delivery.</p>':`<p style="color:#5a5055">To confirm your order, transfer <b>${NG(o.total)}</b> using reference <b>${o.ref}</b>:</p><div class="bankbox">${(o.bank||'Our bank details will be shared by phone shortly.').split('|').map(s=>esc(s.trim())).join('<br>')}</div><p style="font-size:.9rem;color:#5a5055">Then call or text <b>09048312109</b> with your reference so we can confirm and ship.</p>`}
  <div style="margin-top:1.4rem;display:flex;gap:.7rem;justify-content:center;flex-wrap:wrap">${me?'<a class="btn" href="account.html#orders">Track my order</a>':'<a class="btn" href="account.html">Create account to track</a>'}<button class="btn ghost" data-close>Continue shopping</button></div></div>`);
}

// ---- boot ----
async function loadProducts(){try{products=await api('/api/products')}catch{}renderCart();document.dispatchEvent(new Event('products'))}
const io=new IntersectionObserver(e=>e.forEach(x=>{if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}}),{threshold:.1});
const observe=()=>$$('.rv:not(.in)').forEach(el=>io.observe(el));
(async()=>{try{cfg=await api('/api/config')}catch{}await loadMe();await loadProducts();saveCart();observe();document.dispatchEvent(new Event('appready'))})();
