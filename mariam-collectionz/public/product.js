const id=new URLSearchParams(location.search).get('id');let D=null,size='',img=0;
async function load(){
  try{D=await api('/api/products/'+encodeURIComponent(id))}catch{$('#pv').innerHTML='<div class="empty">This piece could not be found. <a class="ul" href="shop.html">Back to shop</a></div>';return}
  const p=D.product;document.title=p.name+' — Mariam Collectionz';$('#crumb').textContent=p.name;draw();
}
function draw(){
  const p=D.product,r=D.rating,im=p.images,rel=products.filter(x=>x.id!==p.id&&x.category===p.category).concat(products.filter(x=>x.id!==p.id&&x.category!==p.category)).slice(0,4);
  const bars=[5,4,3,2,1].map(n=>`<div><span>${n}★</span><i><u style="width:${r.count?r.dist[n-1]/r.count*100:0}%"></u></i><span>${r.dist[n-1]}</span></div>`).join('');
  $('#pv').innerHTML=`<div class="pd"><div class="gal"><div class="main"><img id="gm" src="${im[img]}" alt="${esc(p.name)}"></div>${im.length>1?`<div class="th">${im.map((s,i)=>`<button data-th="${i}" class="${i===img?'on':''}"><img src="${s}" alt=""></button>`).join('')}</div>`:''}</div>
  <div class="info"><span class="pill" style="cursor:default">${{kaftans:'Kaftans',sets:'Sets',occasion:'Occasion'}[p.category]}</span><h1>${esc(p.name)}</h1>
  <div style="display:flex;gap:.6rem;align-items:center;color:var(--grey);font-size:.85rem">${r.count?stars(r.avg)+` ${r.avg} (${r.count} review${r.count>1?'s':''})`:esc(p.subtitle)}</div>
  <div class="price" style="margin-top:.8rem">${NG(p.price)}</div>
  <div class="note"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Made to order · ships in 5–10 working days</div>
  <span class="lbl">Select size</span><div class="sizes" id="sz">${p.sizes.map(s=>`<button data-s="${s}" class="${s===size?'on':''}">${s}</button>`).join('')}</div>
  <div class="err" id="pe">${p.stock<1?'This piece is currently sold out.':p.stock<=3?'Only '+p.stock+' left.':''}</div>
  <div class="buyrow"><button class="btn" id="pa" ${p.stock<1?'disabled':''}>${p.stock<1?'Sold out':'Add to bag'}</button><button class="heartbtn" data-heart="${p.id}" aria-label="Wishlist">${IC.heart}</button></div>
  <details class="acc" open><summary>Description &amp; fit</summary><div class="in">${esc(p.description)}<br><br>Relaxed, flattering fit. If you are between sizes, size up. For custom measurements call 09038232917.</div></details>
  <details class="acc"><summary>Shipping</summary><div class="in"><div class="ship4"><div><small>Lagos delivery</small><b>₦3,500</b></div><div><small>Other states</small><b>₦6,000</b></div><div><small>Free delivery</small><b>Orders over ₦300,000</b></div><div><small>Returns</small><b>Exchange within 7 days, unworn</b></div></div></div></details></div></div>
  <section style="padding:1rem 0 0"><h2 style="font-size:2.4rem;margin-bottom:1.5rem">Ratings &amp; reviews</h2><div class="rev"><div>${r.count?`<div class="big">${r.avg}<small> / 5</small></div>${stars(r.avg)} <span style="color:var(--grey);font-size:.85rem">(${r.count})</span><div class="bars">${bars}</div>`:'<p style="color:var(--grey)">No reviews yet. Purchased this piece? Be the first to share how it fits.</p>'}</div>
  <div id="rl">${D.reviews.map(v=>`<div class="rcard"><div class="top"><span><b>${esc(v.name)}</b>${v.verified?'<span class="vf">Verified buyer</span>':''}</span>${stars(v.rating)}</div><p>${esc(v.text)}</p><small>${new Date(v.date).toLocaleDateString('en-GB',{day:'numeric',month:'short',year:'numeric'})}</small></div>`).join('')}<div id="wr"></div></div></div></section>
  ${rel.length?`<section style="padding:2rem 0 0"><h2 style="font-size:2.6rem;text-align:center;margin-bottom:2rem">You might also like</h2><div class="grid">${rel.map(cardHTML).join('')}</div></section>`:''}`;
  $$('[data-th]').forEach(b=>b.onclick=()=>{img=+b.dataset.th;draw()});
  $$('#sz button').forEach(b=>b.onclick=()=>{size=b.dataset.s;$$('#sz button').forEach(x=>x.classList.toggle('on',x===b));$('#pe').textContent=''});
  $('#pa').onclick=()=>{if(!size)return $('#pe').textContent='Please choose a size.';add(p.id,size);openCart()};
  setMe(me);reviewBox();
}
async function reviewBox(){
  const w=$('#wr');if(!w)return;if(!me)return w.innerHTML='<div class="wr" style="color:var(--grey);font-size:.9rem"><a class="ul" href="account.html">Sign in</a> to review pieces you have purchased.</div>';
  let ok=false;try{ok=(await api('/api/me/orders')).some(o=>['paid','processing','shipped','delivered'].includes(o.status)&&o.items.some(i=>i.id===id))}catch{}
  if(!ok)return;let rt=0;
  w.innerHTML=`<div class="wr"><b style="font-weight:500">Write a review</b><div class="starpick" id="sp">${[1,2,3,4,5].map(n=>`<span data-n="${n}">★</span>`).join('')}</div><textarea class="in" id="rt" rows="3" placeholder="How does it fit and feel?"></textarea><div class="err" id="re"></div><button class="btn" id="rs" style="margin-top:.4rem">Submit review</button></div>`;
  $$('#sp span').forEach(s=>s.onclick=()=>{rt=+s.dataset.n;$$('#sp span').forEach(x=>x.classList.toggle('on',+x.dataset.n<=rt))});
  $('#rs').onclick=async()=>{try{await api('/api/reviews',{method:'POST',body:JSON.stringify({productId:id,rating:rt,text:$('#rt').value})});toast('Thank you for your review');D=await api('/api/products/'+id);draw()}catch(e){$('#re').textContent=e.message}}
}
document.addEventListener('appready',load);
