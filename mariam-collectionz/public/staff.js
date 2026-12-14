const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const NG=n=>'₦'+Number(n||0).toLocaleString('en-NG'),esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const fd=d=>new Date(d).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'}),fdt=d=>new Date(d).toLocaleString('en-GB',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'});
const STATUSES=['awaiting payment','paid','processing','shipped','delivered','cancelled'];
let T=sessionStorage.ms_tok||'',ME=null,tab=(location.hash||'#overview').slice(1),D={};
const api=async(u,o={})=>{const r=await fetch(u,{...o,headers:{'Content-Type':'application/json',Authorization:'Bearer '+T}});let j={};try{j=await r.json()}catch{}if(r.status===401){logout();throw new Error('Session expired')}if(!r.ok)throw new Error(j.error||'Error');return j};
const toast=t=>{const e=$('#toast');e.textContent=t;e.classList.add('on');setTimeout(()=>e.classList.remove('on'),2000)};
const stc=s=>s.split(' ')[0];
function logout(){delete sessionStorage.ms_tok;T='';ME=null;boot()}
function closeDr(){$('#dr').classList.remove('on');$('#ovl').classList.remove('on')}
function openDr(h){$('#dr').innerHTML='<button class="x" id="dx">&times;</button>'+h;$('#dr').classList.add('on');$('#ovl').classList.add('on');$('#dx').onclick=closeDr}
$('#ovl').onclick=closeDr;

async function boot(){
  if(!T){$('#root').innerHTML=`<div class="login"><form id="lf"><img src="img/logo.png" alt="Mariam Collectionz"><h1>Staff portal</h1><label class="l">Email</label><input class="fi" name="email" type="email" required autocomplete="username"><label class="l">Password</label><input class="fi" name="password" type="password" required autocomplete="current-password"><div class="err" id="le"></div><button class="b w">Sign in</button></form></div>`;
    $('#lf').onsubmit=async e=>{e.preventDefault();try{const r=await fetch('/api/staff/login',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(Object.fromEntries(new FormData(e.target)))});const j=await r.json();if(!r.ok)throw new Error(j.error);T=sessionStorage.ms_tok=j.token;boot()}catch(x){$('#le').textContent=x.message}};return}
  try{ME=await api('/api/staff/me')}catch{return}
  shell();go(tab)
}
const NAV=[['overview','Overview'],['orders','Orders'],['products','Products'],['customers','Customers'],['reviews','Reviews'],['team','Team','owner']];
function shell(){
  $('#root').innerHTML=`<div class="app"><nav class="sb"><img src="img/logo-white.png" alt=""><small>Staff portal</small>${NAV.filter(n=>!n[2]||n[2]===ME.role).map(([k,l])=>`<button data-t="${k}">${l}<i id="n-${k}" hidden></i></button>`).join('')}<div class="me"><b>${esc(ME.name)}</b>${ME.role==='owner'?'Owner':'Staff'}<br><a href="#" id="lo" style="text-decoration:underline">Sign out</a> · <a href="index.html" style="text-decoration:underline">View site</a></div></nav><main id="mn"></main></div>`;
  $$('[data-t]').forEach(b=>b.onclick=()=>go(b.dataset.t));$('#lo').onclick=e=>{e.preventDefault();logout()};
}
async function go(t){
  if(!NAV.some(n=>n[0]===t&&(!n[2]||n[2]===ME.role)))t='overview';tab=t;history.replaceState(null,'','#'+t);closeDr();
  $$('[data-t]').forEach(b=>b.classList.toggle('on',b.dataset.t===t));
  $('#mn').innerHTML='<p style="color:var(--grey)">Loading…</p>';
  try{await({overview,orders,products,customers,reviews,team}[t])()}catch(e){$('#mn').innerHTML='<p class="err">'+esc(e.message)+'</p>'}
}
const head=(t,extra='')=>`<div class="top"><h1>${t}</h1><div>${extra}</div></div>`;

async function overview(){
  const s=await api('/api/staff/stats'),mx=Math.max(1,...s.days.map(d=>d.revenue)),pend=s.byStatus['awaiting payment']+s.byStatus.paid+s.byStatus.processing;
  const nb=$('#n-orders');if(nb){nb.textContent=s.byStatus['awaiting payment']+s.byStatus.paid;nb.hidden=!nb.textContent||nb.textContent==='0'}
  $('#mn').innerHTML=head('Overview',`<span style="color:var(--grey)">${new Date().toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long'})}</span>`)+`
  <div class="cards"><div class="cd"><small>Total revenue</small><b>${NG(s.revenue)}</b><em>paid orders</em></div><div class="cd"><small>This month</small><b>${NG(s.monthRevenue)}</b></div><div class="cd"><small>Orders</small><b>${s.orders}</b><em>${pend} need action</em></div><div class="cd"><small>Customer accounts</small><b>${s.customers}</b></div></div>
  <div class="two"><div class="pn"><h3>Revenue, last 14 days</h3><div class="chart">${s.days.map(d=>`<div title="${d.date}: ${NG(d.revenue)}"><u style="height:${d.revenue/mx*100}%"></u><span>${d.date.slice(8)}</span></div>`).join('')}</div></div>
  <div class="pn"><h3>Orders by status</h3>${Object.entries(s.byStatus).map(([k,v])=>`<div style="display:flex;justify-content:space-between;padding:.35rem 0"><span class="st ${stc(k)}">${k}</span><b style="font-weight:400">${v}</b></div>`).join('')}</div></div>
  <div class="two"><div class="pn"><h3>Recent orders</h3><table><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr>${s.recent.map(o=>`<tr class="c" data-o="${o.ref}"><td>${o.ref}</td><td>${esc(o.customer.name)}</td><td>${NG(o.total)}</td><td><span class="st ${stc(o.status)}">${o.status}</span></td></tr>`).join('')||'<tr><td colspan=4 style="color:var(--grey)">No orders yet</td></tr>'}</table></div>
  <div><div class="pn"><h3>Low stock</h3>${s.lowStock.map(p=>`<div style="display:flex;justify-content:space-between;padding:.3rem 0"><span>${esc(p.name)}</span><b style="font-weight:500;color:${p.stock?'#8a6a10':'#9a2b22'}">${p.stock} left</b></div>`).join('')||'<span style="color:var(--grey)">All stocked</span>'}</div>
  <div class="pn"><h3>Top sellers</h3>${s.top.map(([n,q])=>`<div style="display:flex;justify-content:space-between;padding:.3rem 0"><span>${esc(n)}</span><b style="font-weight:400">${q} sold</b></div>`).join('')||'<span style="color:var(--grey)">No sales yet</span>'}</div></div></div>`;
  $$('[data-o]').forEach(r=>r.onclick=async()=>{D.orders=await api('/api/staff/orders');orderDr(r.dataset.o)});
}

let of={s:'all',q:''};
async function orders(){
  D.orders=await api('/api/staff/orders');const nb=$('#n-orders');if(nb){const n=D.orders.filter(o=>['awaiting payment','paid'].includes(o.status)).length;nb.textContent=n;nb.hidden=!n}
  $('#mn').innerHTML=head('Orders')+`<div class="bar"><input class="fi" id="oq" placeholder="Search order, name, phone…" value="${esc(of.q)}">${['all',...STATUSES].map(s=>`<button class="chip ${of.s===s?'on':''}" data-s="${s}">${s}</button>`).join('')}</div><div class="pn" id="ot"></div>`;
  const draw=()=>{const q=of.q.toLowerCase(),l=D.orders.filter(o=>(of.s==='all'||o.status===of.s)&&(!q||(o.ref+o.customer.name+o.customer.phone+o.customer.email).toLowerCase().includes(q)));
    $('#ot').innerHTML=`<table><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Pay</th><th>Status</th></tr>${l.map(o=>`<tr class="c" data-o="${o.ref}"><td><b style="font-weight:500">${o.ref}</b></td><td>${fd(o.created)}</td><td>${esc(o.customer.name)}<br><small style="color:var(--grey)">${esc(o.customer.phone)}</small></td><td>${o.items.reduce((s,i)=>s+i.qty,0)}</td><td>${NG(o.total)}</td><td>${o.method}</td><td><span class="st ${stc(o.status)}">${o.status}</span></td></tr>`).join('')||'<tr><td colspan=7 style="color:var(--grey)">No orders</td></tr>'}</table>`;
    $$('[data-o]').forEach(r=>r.onclick=()=>orderDr(r.dataset.o))};
  $('#oq').oninput=e=>{of.q=e.target.value;draw()};$$('[data-s]').forEach(b=>b.onclick=()=>{of.s=b.dataset.s;orders()});draw();
}
function orderDr(ref){
  const o=D.orders.find(x=>x.ref===ref);if(!o)return;const c=o.customer;
  openDr(`<h2>${o.ref}</h2><p style="color:var(--grey)">${fdt(o.created)} · ${o.method==='card'?'Card (Paystack)':'Bank transfer'}</p>
  <div class="sec"><b style="font-weight:500">${esc(c.name)}</b><br><a href="tel:${esc(c.phone)}" style="text-decoration:underline">${esc(c.phone)}</a> · <a href="mailto:${esc(c.email)}" style="text-decoration:underline">${esc(c.email)}</a><br>${esc(c.address)}, ${esc(c.city)}, ${esc(c.state)}${c.note?`<div class="note">Customer note: ${esc(c.note)}</div>`:''}${o.userId?'<br><small style="color:var(--grey)">Has an account</small>':'<br><small style="color:var(--grey)">Guest checkout</small>'}</div>
  <div class="sec">${o.items.map(i=>`<div class="it"><img src="${i.image}" alt=""><div>${esc(i.name)}<br><small style="color:var(--grey)">Size ${i.size} × ${i.qty}</small></div><span>${NG(i.price*i.qty)}</span></div>`).join('')}<div style="display:flex;justify-content:space-between;margin-top:.5rem"><span>Delivery</span><span>${NG(o.shipping)}</span></div><div style="display:flex;justify-content:space-between;font-size:1.15rem;margin-top:.2rem"><span>Total</span><b style="font-weight:500">${NG(o.total)}</b></div></div>
  <div class="sec"><label class="l">Status</label><select class="fi" id="os">${STATUSES.map(s=>`<option ${s===o.status?'selected':''}>${s}</option>`).join('')}</select><label class="l">Tracking / courier info (shown to customer)</label><input class="fi" id="ot2" value="${esc(o.tracking||'')}" placeholder="e.g. GIG Logistics #12345"><button class="b w" id="osv">Save changes</button></div>
  <div class="sec"><label class="l">Internal notes</label>${(o.notes||[]).map(n=>`<div class="note">${esc(n.text)}<br><small style="color:var(--grey)">${esc(n.by)} · ${fdt(n.at)}</small></div>`).join('')}<div style="display:flex;gap:.5rem;margin-top:.5rem"><input class="fi" id="on" placeholder="Add a note" style="margin:0"><button class="b g" id="ona">Add</button></div></div>
  <div class="sec hist"><b style="font-weight:500;color:var(--ink)">History</b>${(o.history||[]).map(h=>`<div>${fdt(h.at)} · <span style="text-transform:capitalize">${h.status}</span> · ${esc(h.by)}</div>`).join('')}</div>
  <button class="b g w" onclick="print()">Print order</button>`);
  $('#osv').onclick=async()=>{try{const n=await api('/api/staff/orders/'+ref,{method:'PATCH',body:JSON.stringify({status:$('#os').value,tracking:$('#ot2').value})});Object.assign(o,n);toast('Order updated');tab==='orders'?orders().then(()=>orderDr(ref)):overview()}catch(e){toast(e.message)}};
  $('#ona').onclick=async()=>{const v=$('#on').value.trim();if(!v)return;const n=await api('/api/staff/orders/'+ref,{method:'PATCH',body:JSON.stringify({note:v})});Object.assign(o,n);orderDr(ref)};
}

async function products(){
  D.products=await api('/api/staff/products');const own=ME.role==='owner';
  $('#mn').innerHTML=head('Products',own?'<button class="b" id="np">+ Add product</button>':'')+`<div class="pn"><table><tr><th></th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th></tr>${D.products.map(p=>`<tr class="c" data-p="${p.id}"><td><img src="${p.images[0]}" style="width:40px;height:52px;object-fit:cover;border-radius:8px" alt=""></td><td>${esc(p.name)}</td><td style="text-transform:capitalize">${p.category}</td><td>${NG(p.price)}</td><td style="color:${p.stock<=3?'#9a2b22':'inherit'}">${p.stock}</td><td><span class="st ${p.active?'paid':'cancelled'}">${p.active?'Live':'Hidden'}</span></td></tr>`).join('')}</table></div>`;
  $$('[data-p]').forEach(r=>r.onclick=()=>prodDr(D.products.find(p=>p.id===r.dataset.p)));if(own)$('#np').onclick=()=>prodDr(null);
}
function prodDr(p){
  const own=ME.role==='owner',isNew=!p;let imgs=p?[...p.images]:[];const dis=own?'':'disabled';
  openDr(`<h2>${isNew?'New product':esc(p.name)}</h2><div class="sec"><label class="l">Name</label><input class="fi" id="pn" value="${esc(p?.name||'')}" ${dis}>
  <div class="g2"><div><label class="l">Price (₦)</label><input class="fi" id="pp" type="number" value="${p?.price||0}" ${dis}></div><div><label class="l">Stock</label><input class="fi" id="ps" type="number" value="${p?.stock||0}"></div>
  <div><label class="l">Category</label><select class="fi" id="pc" ${dis}>${['kaftans','sets','occasion'].map(c=>`<option ${p?.category===c?'selected':''}>${c}</option>`).join('')}</select></div><div><label class="l">Badge (optional)</label><input class="fi" id="pb" value="${esc(p?.badge||'')}" ${dis}></div></div>
  <label class="l">Short description line</label><input class="fi" id="pst" value="${esc(p?.subtitle||'')}" ${dis}><label class="l">Description</label><textarea class="fi" id="pd" rows="4" ${dis}>${esc(p?.description||'')}</textarea>
  <label class="l">Sizes (comma separated)</label><input class="fi" id="pz" value="${esc((p?.sizes||['XS','S','M','L','XL','2XL','3XL']).join(', '))}" ${dis}>
  ${own?`<label class="l">Photos (first is the main photo)</label><div class="thumbs" id="th"></div><input type="file" id="pf" accept="image/*" multiple class="fi">`:''}
  <label style="display:flex;gap:.6rem;align-items:center;margin:.4rem 0 1rem"><input type="checkbox" id="pa" ${p?.active||isNew&&false?'checked':''}> Visible in the shop</label><div class="err" id="pe"></div>
  <button class="b w" id="psv">${isNew?'Create product':'Save changes'}</button>${own&&!isNew?'<button class="b red w" id="pdl" style="margin-top:.6rem">Delete product</button>':''}</div>`);
  const th=()=>{const e=$('#th');if(e){e.innerHTML=imgs.map((s,i)=>`<div><img src="${s}" alt=""><button data-i="${i}">&times;</button></div>`).join('');$$('[data-i]',e).forEach(b=>b.onclick=()=>{imgs.splice(+b.dataset.i,1);th()})}};th();
  if(own)$('#pf').onchange=async e=>{for(const f of e.target.files){const data=await new Promise(r=>{const x=new FileReader();x.onload=()=>r(x.result);x.readAsDataURL(f)});try{imgs.push((await api('/api/staff/upload',{method:'POST',body:JSON.stringify({data})})).path)}catch(x){$('#pe').textContent=x.message}}th()};
  $('#psv').onclick=async()=>{const body={stock:$('#ps').value,active:$('#pa').checked};
    if(own)Object.assign(body,{name:$('#pn').value,price:$('#pp').value,category:$('#pc').value,badge:$('#pb').value,subtitle:$('#pst').value,description:$('#pd').value,sizes:$('#pz').value.split(',').map(s=>s.trim()).filter(Boolean),images:imgs.length?imgs:undefined});
    try{if(isNew){const n=await api('/api/staff/products',{method:'POST',body:JSON.stringify(body)});await api('/api/staff/products/'+n.id,{method:'PUT',body:JSON.stringify(body)})}else await api('/api/staff/products/'+p.id,{method:'PUT',body:JSON.stringify(body)});toast('Saved');closeDr();products()}catch(e){$('#pe').textContent=e.message}};
  if($('#pdl'))$('#pdl').onclick=async()=>{if(confirm('Delete '+p.name+'? This cannot be undone. (Hide it instead to keep order history.)')){await api('/api/staff/products/'+p.id,{method:'DELETE'});closeDr();products()}};
}
async function customers(){
  const l=await api('/api/staff/customers');
  $('#mn').innerHTML=head('Customers',`<span style="color:var(--grey)">${l.length} total</span>`)+`<div class="pn"><table><tr><th>Name</th><th>Email</th><th>Phone</th><th>Account</th><th>Orders</th><th>Spent</th></tr>${l.map(c=>`<tr><td>${esc(c.name)}</td><td>${esc(c.email)}</td><td>${esc(c.phone||'')}</td><td>${c.account?'Yes':'Guest'}</td><td>${c.orders}</td><td>${NG(c.spent)}</td></tr>`).join('')||'<tr><td colspan=6 style="color:var(--grey)">No customers yet</td></tr>'}</table></div>`;
}
async function reviews(){
  const l=await api('/api/staff/reviews');
  $('#mn').innerHTML=head('Reviews')+`<div class="pn">${l.map(r=>`<div style="display:flex;justify-content:space-between;gap:1rem;padding:.9rem 0;border-bottom:1px solid #f1ebe5;opacity:${r.hidden?.5:1}"><div><b style="font-weight:500">${esc(r.name)}</b> <span style="color:var(--gold)">${'★'.repeat(r.rating)}</span> <small style="color:var(--grey)">on ${esc(r.product)} · ${fd(r.date)}</small><br>${esc(r.text)}</div><button class="b g sm" data-r="${r.id}" data-h="${r.hidden?0:1}">${r.hidden?'Show':'Hide'}</button></div>`).join('')||'<span style="color:var(--grey)">No reviews yet. Customers can review pieces they have bought.</span>'}</div>`;
  $$('[data-r]').forEach(b=>b.onclick=async()=>{await api('/api/staff/reviews/'+b.dataset.r,{method:'PATCH',body:JSON.stringify({hidden:b.dataset.h==='1'})});reviews()});
}
async function team(){
  const l=await api('/api/staff/team');
  $('#mn').innerHTML=head('Team')+`<div class="two"><div class="pn"><table><tr><th>Name</th><th>Email</th><th>Role</th><th></th></tr>${l.map(m=>`<tr><td>${esc(m.name)}</td><td>${esc(m.email)}</td><td style="text-transform:capitalize">${m.role}</td><td>${m.id==='owner'?'':`<button class="b red sm" data-d="${m.id}">Remove</button>`}</td></tr>`).join('')}</table><p style="color:var(--grey);font-size:.82rem;margin-top:1rem"><b style="font-weight:500">Staff</b> can manage orders, stock and reviews. <b style="font-weight:500">Owner</b> can also edit products, prices and the team.</p></div>
  <div class="pn"><h3>Add team member</h3><form id="tf"><label class="l">Name</label><input class="fi" name="name" required><label class="l">Email</label><input class="fi" name="email" type="email" required><label class="l">Temporary password (8+ characters)</label><input class="fi" name="password" type="text" minlength="8" required><label class="l">Role</label><select class="fi" name="role"><option value="staff">Staff</option><option value="owner">Owner</option></select><div class="err" id="te"></div><button class="b w">Add member</button></form></div></div>`;
  $('#tf').onsubmit=async e=>{e.preventDefault();try{await api('/api/staff/team',{method:'POST',body:JSON.stringify(Object.fromEntries(new FormData(e.target)))});toast('Member added');team()}catch(x){$('#te').textContent=x.message}};
  $$('[data-d]').forEach(b=>b.onclick=async()=>{if(confirm('Remove this team member?')){await api('/api/staff/team/'+b.dataset.d,{method:'DELETE'});team()}});
}
boot();
