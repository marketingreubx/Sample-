(()=>{
const LOOKS=[
{id:'petal-kaftan',img:'leaf-kaftan',word:'petal',bg:'#d6c8ee',tag:'Petal Kaftan',hs:[[.5,.17,'Appliqué petal collar'],[.12,.3,'Petal-trim sleeves'],[.5,.92,'Patchwork aso-oke hem']]},
{id:'striped-set',img:'striped-set',word:'stripe',bg:'#ecc9b8',tag:'Kente Stripe Suit',hs:[[.5,.2,'Scalloped beaded lapel'],[.5,.4,'Ring-buckle belt'],[.22,.56,'Cargo pocket with beadwork']]},
{id:'indigo-set',img:'blue-overall',word:'indigo',bg:'#c5d5f2',tag:'Indigo Strap Set',hs:[[.5,.2,'Cross-strap bodice'],[.5,.46,'Fringed woven panel'],[.5,.85,'Wide-leg trouser']]},
{id:'rose-tunic',img:'pink-fringe',word:'rose',bg:'#f2cdd7',tag:'Rose Fringe Tunic',hs:[[.5,.35,'Floral beaded panel'],[.1,.22,'Striped kimono sleeves'],[.5,.66,'Hand-knotted fringe hem']]},
{id:'gilded-kaftan',img:'gold-kaftan',word:'gilded',bg:'#ecdcae',tag:'Gilded Kaftan',hs:[[.3,.42,'Hand-beaded gold half'],[.62,.52,'Oversized patch pocket'],[.62,.78,'Woven plaid half']]},
{id:'spiral-kaftan',img:'agbada',word:'spiral',bg:'#c4d6e4',tag:'Spiral Kaftan',hs:[[.5,.28,'Beaded spiral panel'],[.1,.42,'Beaded side pockets'],[.5,.94,'Fringed hem']]},
{id:'sunrise-set',img:'hijab-set',word:'sunrise',bg:'#f5dcc0',tag:'Sunrise Set',hs:[[.5,.27,'Embellished corset top'],[.12,.28,'Patchwork shawl'],[.5,.72,'Wide-leg striped trouser']]},
{id:'cocoa-kaftan',img:'stripe-kaftan',word:'cocoa',bg:'#e1d0c3',tag:'Cocoa Stripe Kaftan',hs:[[.2,.45,'Beaded patch pockets'],[.5,.71,'Embellished hem band'],[.5,.93,'Fringed edge']]},
{id:'lace-gown',img:'gown',word:'lace',bg:'#c8d8ec',tag:'Lace Corset Gown',hs:[[.5,.27,'Pearl-beaded corset bodice'],[.18,.33,'French lace sleeves'],[.5,.72,'Pleated satin skirt']]}
];
const $=(s,r=document)=>r.querySelector(s);
const stage=$('#stage');if(!stage)return;
let cur=3,detail=false,size='',hsOn=-1;
const row=$('#row'),zoom=$('#zoom'),zi=$('#zi'),zimg=$('#zimg'),panel=$('#rpanel');
const P=id=>products.find(p=>p.id===id);

row.innerHTML=LOOKS.map((l,i)=>`<figure data-i="${i}"><img src="img/cut-${l.img}.webp" alt="${l.tag}" loading="lazy"><span class="tag">${l.tag}</span></figure>`).join('');
$('#thumbs').innerHTML='<button class="ar" data-d="-1" aria-label="Previous">←</button>'+LOOKS.map((l,i)=>`<button data-t="${i}" aria-label="${l.tag}"><img src="img/cut-${l.img}.webp" alt=""></button>`).join('')+'<button class="ar" data-d="1" aria-label="Next">→</button>';

function center(){const f=row.children[cur];if(!f)return;row.style.transform=`translateX(${stage.clientWidth/2-(f.offsetLeft+f.offsetWidth/2)}px)`}
function select(i){
  cur=(i+LOOKS.length)%LOOKS.length;const l=LOOKS[cur];
  stage.style.setProperty('--bg',l.bg);$('#ghost').textContent=l.word;
  [...row.children].forEach((f,k)=>{f.classList.toggle('sel',k===cur);f.classList.toggle('near',Math.abs(k-cur)===1)});
  [...$('#thumbs').querySelectorAll('[data-t]')].forEach((b,k)=>b.classList.toggle('on',k===cur));
  center();
}
function base(){ // fit zoom image
  const zw=zoom.clientWidth,zh=zoom.clientHeight,r=zimg.naturalWidth/zimg.naturalHeight||.42;
  const H=zh*1.1,W=H*r;zi.style.width=W+'px';zi.style.height=H+'px';zi._b={zw,zh,W,H};
  zi.style.transform=`translate(${(zw-W)/2}px,${-zh*.05}px) scale(1)`;zi.style.setProperty('--inv',1);
}
function focus(k){
  const b=zi._b,l=LOOKS[cur];hsOn=k;
  [...zi.querySelectorAll('.hs')].forEach((h,n)=>h.classList.toggle('on',n===k));
  [...panel.querySelectorAll('.dl button')].forEach((h,n)=>h.classList.toggle('on',n===k));
  if(k<0)return base();
  const s=1.9,[x,y]=l.hs[k],tx=b.zw/2-x*b.W*s,ty=b.zh*.48-y*b.H*s;
  zi.style.transform=`translate(${tx}px,${ty}px) scale(${s})`;zi.style.setProperty('--inv',1/s);
}
function render(){
  const l=LOOKS[cur],p=P(l.id);if(!p)return;size='';
  zimg.onload=()=>{base()};zimg.src=`img/cut-${l.img}.webp`;if(zimg.complete)base();
  zi.querySelectorAll('.hs').forEach(h=>h.remove());
  l.hs.forEach(([x,y,t],k)=>{const h=document.createElement('button');h.className='hs';h.style.left=x*100+'%';h.style.top=y*100+'%';h.innerHTML=(k+1)+`<span>${t}</span>`;h.onclick=()=>focus(hsOn===k?-1:k);zi.appendChild(h)});
  panel.innerHTML=`<div class="top"><h3>In this look <small>${l.hs.length} details</small></h3><button class="x" data-x aria-label="Close">&times;</button></div>
  <div class="body"><div class="pitem"><img src="${p.images[0]}" alt=""><div><small>${p.subtitle}</small><b>${p.name}</b><div class="pr">${NG(p.price)}</div></div></div>
  <div class="psz">Select size</div><div class="psizes">${p.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div>
  <div class="dl"><div class="psz">Details</div>${l.hs.map(([,,t],k)=>`<button data-h="${k}"><i>${k+1}</i>${t}</button>`).join('')}</div></div>
  <div class="pfoot"><div class="perr" id="perr2"></div><button class="pbtn" data-add><span>${p.stock>0?'Add to bag':'Sold out'}</span><span>${NG(p.price)}</span></button></div>`;
  focus(-1);
}
function open(i){select(i);detail=true;scrollTo({top:stage.getBoundingClientRect().top+scrollY-(innerWidth>1000?84:68),behavior:"smooth"});stage.classList.add('detail');render();requestAnimationFrame(base)}
function close(){detail=false;stage.classList.remove('detail')}
stage.addEventListener('click',e=>{
  const f=e.target.closest('figure[data-i]'),t=e.target.closest('[data-t]'),d=e.target.closest('[data-d]'),h=e.target.closest('[data-h]'),s=e.target.closest('.psizes [data-s]');
  if(f&&!detail)return open(+f.dataset.i);
  if(t)return detail?open(+t.dataset.t):select(+t.dataset.t);
  if(d)return detail?open(cur+ +d.dataset.d):select(cur+ +d.dataset.d);
  if(e.target.closest('[data-x]'))return close();
  if(h)return focus(hsOn===+h.dataset.h?-1:+h.dataset.h);
  if(s){size=s.dataset.s;panel.querySelectorAll('.psizes button').forEach(b=>b.classList.toggle('on',b===s));$('#perr2').textContent='';return}
  if(e.target.closest('[data-add]')){const p=P(LOOKS[cur].id);if(p.stock<1)return;if(!size)return $('#perr2').textContent='Please choose a size.';add(p.id,size);close();openCart()}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&detail)close()});
addEventListener('resize',()=>{center();if(detail)base()});
row.querySelectorAll('img').forEach(i=>i.addEventListener('load',center));
select(cur);
// products load async in shop.js; re-render when ready
const iv=setInterval(()=>{if(typeof products!=='undefined'&&products.length){clearInterval(iv);if(detail)render()}},300);
})();
