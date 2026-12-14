const root=$('#ac');let tab=(location.hash||'#overview').slice(1),orders=[],reviews=[];
const STEPS=['awaiting payment','paid','processing','shipped','delivered'];
const stc=s=>s.split(' ')[0];
async function boot(){
  if(!me){root.innerHTML='<div class="authbox"><h1 style="font-size:2.4rem;margin-bottom:.4rem">My account</h1><p style="color:var(--grey);margin-bottom:1.4rem">Sign in to track orders, save favourites and manage your details.</p><div id="am"></div></div>';return authForm($('#am'),()=>boot())}
  try{[orders,reviews]=await Promise.all([api('/api/me/orders'),api('/api/me/reviews')])}catch{}
  draw();
}
function draw(){
  const T=[['overview','Overview'],['orders','Orders',orders.length],['wishlist','Wishlist',me.wishlist.length],['reviews','Reviews'],['profile','Profile & addresses']];
  root.innerHTML=`<div class="crumbs"><a href="index.html">Home</a> · My account</div><div class="acct"><aside class="side"><div class="me"><b>${esc(me.name)}</b><span>${esc(me.email)}</span></div>
  ${T.map(([k,l,n])=>`<button data-t="${k}" class="${tab===k?'on':''}"><span>${l}</span>${n?`<span>${n}</span>`:''}</button>`).join('')}<button id="so" style="margin-top:.6rem;color:var(--grey)">Sign out</button></aside><div id="tb"></div></div>`;
  $$('[data-t]').forEach(b=>b.onclick=()=>{tab=b.dataset.t;history.replaceState(null,'','#'+tab);draw()});
  $('#so').onclick=()=>{localStorage.removeItem('mc_tok');setMe(null);boot()};
  ({overview,orders:ordersTab,wishlist,reviews:reviewsTab,profile}[tab]||overview)();
}
const paid=o=>['paid','processing','shipped','delivered'].includes(o.status);
function ordCard(o,open){
  const idx=STEPS.indexOf(o.status),cancelled=o.status==='cancelled';
  return `<div class="ord ${open?'open':''}"><div class="hd" data-o><div><b>${o.ref}</b><small>${new Date(o.created).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'})} · ${o.items.reduce((s,i)=>s+i.qty,0)} item(s)</small></div><div style="display:flex;gap:1rem;align-items:center"><b style="font-weight:400">${NG(o.total)}</b><span class="st ${stc(o.status)}">${o.status}</span></div></div>
  <div class="bd">${cancelled?'<p style="margin:1rem 0;color:#9a2b22">This order was cancelled.</p>':`<div class="tl">${STEPS.map((s,i)=>`<div class="${i<=idx?'done':''}">${s==='awaiting payment'?'Placed':s}</div>`).join('')}</div>`}
  ${o.tracking?`<p style="margin-bottom:.8rem"><b style="font-weight:500">Tracking:</b> ${esc(o.tracking)}</p>`:''}
  ${o.status==='awaiting payment'&&o.method==='transfer'?'<p style="background:var(--cream);padding:1rem;border-radius:14px;margin-bottom:1rem;font-size:.9rem">Awaiting your bank transfer. Use reference <b>'+o.ref+'</b> and call 09048312109 once paid.</p>':''}
  <div class="lines">${o.items.map(i=>`<div class="li"><img src="${i.image}" alt=""><div><a href="product.html?id=${i.id}"><b style="font-weight:400">${esc(i.name)}</b></a><br><small style="color:var(--grey)">Size ${i.size} × ${i.qty}</small></div><span>${NG(i.price*i.qty)}</span></div>`).join('')}</div>
  <div class="row" style="margin-top:.8rem"><span>Delivery</span><span>${o.shipping?NG(o.shipping):'Free'}</span></div><div class="row t"><span>Total</span><span>${NG(o.total)}</span></div>
  <p style="color:var(--grey);font-size:.85rem">Delivering to ${esc(o.customer.address)}, ${esc(o.customer.city)}, ${esc(o.customer.state)}</p>
  <button class="btn ghost" data-re="${o.ref}" style="margin-top:1rem">Buy again</button></div></div>`}
function bindOrders(){$$('[data-o]').forEach(h=>h.onclick=()=>h.parentElement.classList.toggle('open'));
  $$('[data-re]').forEach(b=>b.onclick=()=>{const o=orders.find(x=>x.ref===b.dataset.re);o.items.forEach(i=>prod(i.id)&&add(i.id,i.size,i.qty));openCart()})}
function overview(){
  const spent=orders.filter(paid).reduce((s,o)=>s+o.total,0),last=orders[0];
  $('#tb').innerHTML=`<h1 style="font-size:2.6rem;margin-bottom:1.2rem">Hello, ${esc(me.name.split(' ')[0])}</h1><div class="stats4"><div class="stat"><small>Orders</small><b>${orders.length}</b></div><div class="stat"><small>Total spent</small><b>${NG(spent)}</b></div><div class="stat"><small>Wishlist</small><b>${me.wishlist.length}</b></div></div>
  <div class="panel2"><h3>${last?'Latest order':'No orders yet'}</h3>${last?ordCard(last,true):'<p style="color:var(--grey)">When you place an order, you can follow it here from payment to delivery.</p><a class="btn" href="shop.html" style="margin-top:1rem">Start shopping</a>'}</div>`;bindOrders()}
function ordersTab(){$('#tb').innerHTML='<h1 style="font-size:2.6rem;margin-bottom:1.2rem">My orders</h1>'+(orders.map(o=>ordCard(o,false)).join('')||'<div class="empty">No orders yet.<br><a class="ul" href="shop.html">Browse the collection</a></div>');bindOrders()}
function wishlist(){const l=products.filter(p=>me.wishlist.includes(p.id));$('#tb').innerHTML='<h1 style="font-size:2.6rem;margin-bottom:1.2rem">Wishlist</h1>'+(l.length?`<div class="grid" style="grid-template-columns:repeat(3,1fr)">${l.map(cardHTML).join('')}</div>`:'<div class="empty">Nothing saved yet. Tap the heart on any piece.<br><a class="ul" href="shop.html">Browse the collection</a></div>');setMe(me)}
function reviewsTab(){
  const bought=[...new Map(orders.filter(paid).flatMap(o=>o.items).map(i=>[i.id,i])).values()];
  $('#tb').innerHTML='<h1 style="font-size:2.6rem;margin-bottom:1.2rem">Reviews</h1>'+(bought.length?bought.map(i=>{const r=reviews.find(x=>x.productId===i.id);return `<div class="addr"><div style="display:flex;gap:1rem;align-items:center"><img src="${i.image}" style="width:56px;height:74px;object-fit:cover;border-radius:10px" alt=""><div><b style="font-weight:400">${esc(i.name)}</b><br>${r?stars(r.rating)+` <small style="color:var(--grey)">${esc(r.text)}</small>`:'<small style="color:var(--grey)">Not reviewed yet</small>'}</div></div><a class="btn ghost" href="product.html?id=${i.id}#wr">${r?'Edit':'Write review'}</a></div>`}).join(''):'<div class="empty">Once an order is paid you can review your pieces here.</div>')}
function profile(){
  const ad=me.addresses||[];
  $('#tb').innerHTML=`<h1 style="font-size:2.6rem;margin-bottom:1.2rem">Profile &amp; addresses</h1>
  <div class="panel2"><h3>Your details</h3><form id="pf"><div class="fld"><div><label class="lab">Full name</label><input name="name" value="${esc(me.name)}" required></div><div><label class="lab">Phone</label><input name="phone" value="${esc(me.phone)}"></div><div class="full"><label class="lab">Email</label><input value="${esc(me.email)}" disabled></div></div><button class="btn" style="margin-top:1rem">Save details</button></form></div>
  <div class="panel2"><h3>Saved addresses</h3><div id="al">${ad.map((a,i)=>`<div class="addr"><div><b style="font-weight:500">${esc(a.label||'Address')}</b><br>${esc(a.address)}, ${esc(a.city)}, ${esc(a.state)}</div><button class="rm" data-del="${i}">Remove</button></div>`).join('')||'<p style="color:var(--grey);margin-bottom:1rem">No saved addresses.</p>'}</div>
  <form id="af2"><div class="fld"><input name="label" placeholder="Label (Home, Office)"><input name="city" placeholder="City" required><input class="full" name="address" placeholder="Street address" required><select name="state" required><option value="">State</option>${STATES.map(s=>`<option>${s}</option>`).join('')}</select><button class="btn ghost">Add address</button></div></form></div>
  <div class="panel2"><h3>Change password</h3><form id="pw"><div class="fld"><div><label class="lab">Current password</label><input name="current" type="password" required></div><div><label class="lab">New password</label><input name="next" type="password" minlength="8" required></div></div><div class="err" id="pe2"></div><button class="btn" style="margin-top:.6rem">Update password</button></form></div>`;
  $('#pf').onsubmit=async e=>{e.preventDefault();setMe(await api('/api/me',{method:'PUT',body:JSON.stringify(Object.fromEntries(new FormData(e.target)))}));toast('Details saved');draw()};
  $('#af2').onsubmit=async e=>{e.preventDefault();const a=Object.fromEntries(new FormData(e.target));setMe(await api('/api/me',{method:'PUT',body:JSON.stringify({addresses:[...ad,a]})}));profile()};
  $$('[data-del]').forEach(b=>b.onclick=async()=>{setMe(await api('/api/me',{method:'PUT',body:JSON.stringify({addresses:ad.filter((_,i)=>i!==+b.dataset.del)})}));profile()});
  $('#pw').onsubmit=async e=>{e.preventDefault();try{await api('/api/me/password',{method:'PUT',body:JSON.stringify(Object.fromEntries(new FormData(e.target)))});toast('Password updated');e.target.reset();$('#pe2').textContent=''}catch(x){$('#pe2').textContent=x.message}};
}
document.addEventListener('appready',boot);
addEventListener('hashchange',()=>{if(me){tab=(location.hash||'#overview').slice(1);draw()}});
