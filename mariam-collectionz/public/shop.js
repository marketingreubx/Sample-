const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const NG=n=>'₦'+Number(n).toLocaleString('en-NG');
let products=[],cfg={},cart=JSON.parse(localStorage.getItem('mc_cart')||'[]'),filter='all';
const save=()=>{localStorage.setItem('mc_cart',JSON.stringify(cart));$('#count').textContent=cart.reduce((s,i)=>s+i.qty,0)};
const prod=id=>products.find(p=>p.id===id);
const SH=(st,sub)=>sub>=300000?0:/lagos/i.test(st||'')?3500:6000;
const sub=()=>cart.reduce((s,i)=>s+(prod(i.id)?.price||0)*i.qty,0);

// ---- UI shell ----
$('#ui').innerHTML=`<div class="ov" id="ov"></div>
<aside class="drawer" id="drawer"><header><h3>Your bag</h3><button class="x" data-close>&times;</button></header><div class="dbody" id="dbody"></div><div class="dfoot" id="dfoot"></div></aside>
<div class="modal" id="modal"></div><div class="toast" id="toast"></div>`;
const ov=$('#ov'),drawer=$('#drawer'),modal=$('#modal');
function closeAll(){drawer.classList.remove('on');modal.classList.remove('on');ov.classList.remove('on')}
ov.onclick=closeAll;document.addEventListener('click',e=>{if(e.target.closest('[data-close]'))closeAll()});
document.addEventListener('keydown',e=>e.key==='Escape'&&closeAll());
function toast(t){const e=$('#toast');e.textContent=t;e.classList.add('on');setTimeout(()=>e.classList.remove('on'),2000)}
function openModal(html){modal.innerHTML='<button class="x" data-close>&times;</button>'+html;drawer.classList.remove('on');modal.classList.add('on');ov.classList.add('on')}

// ---- shop grid ----
function renderGrid(){
  $('#grid').innerHTML=products.filter(p=>filter==='all'||p.category===filter).map(p=>`
  <article class="card in" data-id="${p.id}"><div class="ph" data-open="${p.id}">
   ${p.stock<1?'<div class="sold">Sold out</div>':p.badge?`<span class="badge">${p.badge}</span>`:''}
   <img src="${p.images[0]}" alt="${p.name}" loading="lazy">${p.images[1]?`<img class="b" src="${p.images[1]}" alt="" loading="lazy">`:''}
   ${p.stock>0?'<button class="quick" data-open="'+p.id+'">Choose size</button>':''}</div>
   <h3>${p.name}</h3><p>${p.subtitle}</p><div class="pr">${NG(p.price)}</div></article>`).join('')||'<p style="grid-column:1/-1;text-align:center">Nothing here yet.</p>';
  $$('#filters button').forEach(x=>x.classList.toggle('on',x.dataset.f===filter));
}
$$('#filters button').forEach(x=>x.onclick=()=>{filter=x.dataset.f;renderGrid()});
$$('[data-go]').forEach(a=>a.addEventListener('click',()=>{filter=a.dataset.go;renderGrid()}));
document.addEventListener('click',e=>{const o=e.target.closest('[data-open]');if(o){e.stopPropagation();openProduct(o.dataset.open)}});

// ---- product modal ----
function openProduct(id){
  const p=prod(id);if(!p)return;let size='',img=0;
  openModal(`<div class="pd"><div class="g"><img id="pimg" src="${p.images[0]}" alt="${p.name}"></div>
  <div class="in"><span class="eyebrow">${p.subtitle}</span><h2 style="margin-top:.6rem">${p.name}</h2><div class="price">${NG(p.price)}</div>
  <p>${p.description}</p><span class="lbl">Select size</span><div class="sizes" id="sizes">${p.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div>
  <div class="err" id="perr"></div>
  <button class="btn" id="padd" style="width:100%;justify-content:center">Add to bag</button>
  <p style="font-size:.8rem;margin-top:1rem;color:#7b6570">${p.stock<=3&&p.stock>0?'Only '+p.stock+' left · ':''}Hand-finished · Made in small batches · Questions? Call 09048312109</p>
  ${p.images.length>1?`<div style="display:flex;gap:.5rem;margin-top:1rem">${p.images.map((s,i)=>`<img data-th="${i}" src="${s}" style="width:60px;height:80px;object-fit:cover;cursor:pointer;opacity:${i?.6:1}">`).join('')}</div>`:''}</div></div>`);
  $$('#sizes button').forEach(b=>b.onclick=()=>{size=b.dataset.s;$$('#sizes button').forEach(x=>x.classList.toggle('on',x===b));$('#perr').textContent=''});
  $$('[data-th]').forEach(t=>t.onclick=()=>{$('#pimg').src=p.images[t.dataset.th];$$('[data-th]').forEach(x=>x.style.opacity=x===t?1:.6)});
  $('#padd').onclick=()=>{if(p.stock<1)return $('#perr').textContent='Sold out.';if(!size)return $('#perr').textContent='Please choose a size.';add(p.id,size);closeAll();openCart()};
}
function add(id,size){const l=cart.find(i=>i.id===id&&i.size===size);l?l.qty=Math.min(10,l.qty+1):cart.push({id,size,qty:1});save();renderCart();toast('Added to your bag')}

// ---- cart ----
function renderCart(){
  cart=cart.filter(i=>prod(i.id));const b=$('#dbody'),f=$('#dfoot');
  if(!cart.length){b.innerHTML='<div class="empty">Your bag is empty</div>';f.innerHTML='<a class="btn" style="width:100%;justify-content:center" href="#shop" data-close>Continue shopping</a>';save();return}
  b.innerHTML=cart.map((i,n)=>{const p=prod(i.id);return `<div class="li"><img src="${p.images[0]}" alt=""><div><h4>${p.name}</h4><small>Size ${i.size}</small><br><div class="qty"><button data-q="${n}" data-d="-1">−</button><span>${i.qty}</span><button data-q="${n}" data-d="1">+</button></div><button class="rm" data-rm="${n}">Remove</button></div><b>${NG(p.price*i.qty)}</b></div>`}).join('');
  const s=sub();f.innerHTML=`<div class="row"><span>Subtotal</span><span>${NG(s)}</span></div><small style="color:#7b6570">Delivery calculated at checkout${s<300000?' · free over ₦300,000':' · free delivery applied'}</small><div class="row t" style="margin-bottom:.9rem"></div><button class="btn" id="chk" style="width:100%;justify-content:center">Checkout</button>`;
  save();$('#chk').onclick=checkout;
}
document.addEventListener('click',e=>{
  const q=e.target.closest('[data-q]'),r=e.target.closest('[data-rm]');
  if(q){const i=cart[q.dataset.q];i.qty=Math.max(1,Math.min(10,i.qty+ +q.dataset.d));renderCart()}
  if(r){cart.splice(r.dataset.rm,1);renderCart()}
});
function openCart(){renderCart();modal.classList.remove('on');drawer.classList.add('on');ov.classList.add('on')}
$('#bag').onclick=openCart;

// ---- checkout ----
const STATES=['Abia','Abuja (FCT)','Adamawa','Akwa Ibom','Anambra','Bauchi','Bayelsa','Benue','Borno','Cross River','Delta','Ebonyi','Edo','Ekiti','Enugu','Gombe','Imo','Jigawa','Kaduna','Kano','Katsina','Kebbi','Kogi','Kwara','Lagos','Nasarawa','Niger','Ogun','Ondo','Osun','Oyo','Plateau','Rivers','Sokoto','Taraba','Yobe','Zamfara'];
function checkout(){
  if(!cart.length)return;
  openModal(`<div class="co"><h2>Checkout</h2><div class="cog"><form id="cf"><div class="fld">
  <input class="full" name="name" placeholder="Full name" required autocomplete="name">
  <input name="email" type="email" placeholder="Email" required autocomplete="email"><input name="phone" type="tel" placeholder="Phone number" required autocomplete="tel">
  <input class="full" name="address" placeholder="Delivery address" required autocomplete="street-address">
  <input name="city" placeholder="City / Town" required><select name="state" required><option value="">State</option>${STATES.map(s=>`<option>${s}</option>`).join('')}</select>
  <textarea class="full" name="note" rows="2" placeholder="Order note (optional)"></textarea></div>
  <span class="lbl" style="display:block;margin-top:1.4rem">Payment</span><div class="pay">
  ${cfg.card?`<label><input type="radio" name="method" value="card" checked><span>Pay now with card / bank / USSD<small>Secured by Paystack</small></span></label>`:''}
  <label><input type="radio" name="method" value="transfer" ${cfg.card?'':'checked'}><span>Bank transfer<small>Place your order, then transfer. We confirm and ship once payment is received.</small></span></label></div>
  <div class="err" id="cerr"></div><button class="btn" id="pbtn" style="width:100%;justify-content:center">Place order</button></form>
  <div class="sum"><span class="lbl">Order summary</span><div id="sumi"></div></div></div></div>`);
  const f=$('#cf'),draw=()=>{const s=sub(),sh=SH(f.state.value,s);$('#sumi').innerHTML=cart.map(i=>{const p=prod(i.id);return `<div class="li"><img src="${p.images[0]}" alt=""><div><h4 style="font-size:1.05rem">${p.name}</h4><small>${i.size} × ${i.qty}</small></div><b style="font-size:.9rem">${NG(p.price*i.qty)}</b></div>`}).join('')+`<div class="row" style="margin-top:1rem"><span>Subtotal</span><span>${NG(s)}</span></div><div class="row"><span>Delivery</span><span>${f.state.value?(sh?NG(sh):'Free'):'Select state'}</span></div><div class="row t"><span>Total</span><span>${NG(s+sh)}</span></div>`};
  f.state.onchange=draw;draw();
  f.onsubmit=async e=>{e.preventDefault();const btn=$('#pbtn'),err=$('#cerr');err.textContent='';btn.disabled=true;btn.textContent='Please wait…';
    const d=Object.fromEntries(new FormData(f));
    try{
      const res=await fetch('/api/orders',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:cart,method:d.method,customer:d})});
      const o=await res.json();if(!res.ok)throw new Error(o.error);
      if(o.method==='card')return payCard(o,d);
      finish(o,false);
    }catch(x){err.textContent=x.message||'Something went wrong. Please try again.';btn.disabled=false;btn.textContent='Place order'}
  };
}
function payCard(o,d){
  const run=()=>PaystackPop.setup({key:cfg.paystackKey,email:o.email,amount:o.total*100,currency:'NGN',ref:o.ref,metadata:{name:d.name,phone:d.phone},
    callback:r=>{fetch('/api/orders/'+o.ref+'/verify',{method:'POST'}).then(x=>x.json()).then(v=>finish(o,v.paid))},
    onClose:()=>{const b=$('#pbtn');if(b){b.disabled=false;b.textContent='Place order';$('#cerr').textContent='Payment not completed. You can try again.'}}}).openIframe();
  if(window.PaystackPop)return run();
  const s=document.createElement('script');s.src='https://js.paystack.co/v1/inline.js';s.onload=run;document.head.appendChild(s);
}
function finish(o,paid){
  cart=[];save();loadProducts();
  openModal(`<div class="done"><span class="eyebrow">Thank you</span><h2 style="margin:.8rem 0">${paid?'Payment received':'Order placed'}</h2><div class="ref">${o.ref}</div>
  ${paid?'<p>Your payment was successful. A confirmation will follow and we’ll be in touch about delivery.</p>':`<p>To confirm your order, transfer <b>${NG(o.total)}</b> using reference <b>${o.ref}</b>:</p><div class="bankbox">${(o.bank||'Our bank details will be shared by phone shortly.').split('|').map(s=>s.trim()).join('<br>')}</div><p style="font-size:.9rem">Then call or text <b>09048312109</b> with your reference so we can confirm and ship.</p>`}
  <button class="btn" style="margin-top:1.4rem" data-close>Continue shopping</button></div>`);
}
document.addEventListener('click',e=>{if(e.target.closest('[data-info="ship"]')){e.preventDefault();openModal('<div class="done"><h2>Shipping &amp; returns</h2><p style="max-width:34rem;margin:1rem auto">Delivery within Lagos ₦3,500, other Nigerian states ₦6,000, free over ₦300,000. Orders ship within 5–10 working days as pieces are hand-finished. For international orders or fitting questions, call 09048312109. Unworn items may be exchanged within 7 days.</p></div>')}});

// ---- misc ----
const io=new IntersectionObserver(e=>e.forEach(x=>{if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}}),{threshold:.12});
$$('.rv').forEach((el,i)=>{el.style.transitionDelay=(i%4)*90+'ms';io.observe(el)});

const b=$('#burger'),m=$('#menu');b.onclick=()=>{b.classList.toggle('on');m.classList.toggle('on');document.body.classList.toggle('menu-open')};
$$("#menu a").forEach(a=>a.onclick=()=>{b.classList.remove("on");m.classList.remove("on");document.body.classList.remove("menu-open")});
$('#nl').onsubmit=e=>{e.preventDefault();$('#ok').textContent='Welcome to the inner circle.';e.target.reset()};

async function loadProducts(){products=await (await fetch('/api/products')).json();renderGrid();renderCart()}
(async()=>{cfg=await (await fetch('/api/config')).json();await loadProducts();save()})();
