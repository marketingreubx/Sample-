(function(){
'use strict';
var C=window.MCS,app=document.getElementById('mcs-app'),S={tab:'today',cart:[],prods:null};
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function N(v){return '₦'+Math.round(+v||0).toLocaleString('en-NG')}
function api(p,body,method){return fetch(C.api+p,{method:method||(body?'POST':'GET'),credentials:'same-origin',headers:{'X-WP-Nonce':C.nonce,'Content-Type':'application/json'},body:body?JSON.stringify(body):undefined}).then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j&&j.message||'Something went wrong');return j})})}
function toast(m,bad){var t=document.createElement('div');t.className='mcs-toast'+(bad?' bad':'');t.textContent=m;document.body.appendChild(t);setTimeout(function(){t.classList.add('on')},10);setTimeout(function(){t.remove()},3200)}
function pill(st,label){return '<span class="mcs-pill s-'+esc(st)+'">'+esc(label)+'</span>'}
var TABS=[['today','Dashboard','M3 12l9-8 9 8v8a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],['orders','Orders','M6 7h12l-1 13H7zM9 7a3 3 0 0 1 6 0'],['sale','New sale','M12 5v14M5 12h14'],['products','Products','M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10'],['customers','Customers','M16 19a4 4 0 0 0-8 0M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6M20 19a3 3 0 0 0-3-3M4 19a3 3 0 0 1 3-3'],['inbox','Inbox','M4 5h16v11H8l-4 4z'],['offers','Discounts','M20 12l-8 8-9-9V3h8zM7.5 7.5h.01'],['reports','Reports','M4 20V10M10 20V4M16 20v-7M22 20H2']];
if(C.admin)TABS.push(['team','Team','M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21a8 8 0 0 1 16 0']);
function ico(d){return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="'+d+'"/></svg>'}
function shell(){
 var nav=TABS.map(function(t){return '<button class="mcs-nav" data-tab="'+t[0]+'">'+ico(t[2])+'<span>'+t[1]+'</span><i class="mcs-badge" data-badge="'+t[0]+'"></i></button>'}).join('');
 app.innerHTML='<aside class="mcs-side"><div class="mcs-brand">'+(C.logo_w?'<img class="mcs-logo" src="'+esc(C.logo_w)+'" alt="Mariam Collectionzz">':'<b>Mariam Collectionzz</b>')+'<small>Staff portal</small></div><nav>'+nav+'</nav><div class="mcs-sidefoot"><span>Signed in as <b>'+esc(C.me)+'</b></span><a href="'+esc(C.shop)+'" target="_blank">View shop</a>'+(C.wpadmin?'<a href="'+esc(C.wpadmin)+'">WP admin</a>':'')+'<a href="'+esc(C.logout)+'">Sign out</a></div></aside><main class="mcs-main"><header class="mcs-top">'+(C.logo?'<img class="mcs-mlogo" src="'+esc(C.logo)+'" alt="Mariam Collectionzz">':'')+'<h1 id="mcs-title"></h1><div class="mcs-topr"><a class="mcs-btn ghost sm" href="'+esc(C.shop)+'" target="_blank">View shop</a><a class="mcs-out" href="'+esc(C.logout)+'">Sign out</a></div></header><div id="mcs-view"></div></main><div id="mcs-sheet" class="mcs-sheet" hidden><div class="mcs-sheetbg"></div><div class="mcs-sheetin"></div></div>';
 app.addEventListener('click',onClick);
 go(location.hash.replace('#','')||'today');
}
function go(t){if(!TABS.some(function(x){return x[0]===t}))t='today';S.tab=t;history.replaceState(null,'','#'+t);
 [].forEach.call(document.querySelectorAll('.mcs-nav'),function(b){b.classList.toggle('on',b.dataset.tab===t)});
 document.getElementById('mcs-title').textContent=TABS.filter(function(x){return x[0]===t})[0][1];
 view('<p class="mcs-muted">Loading…</p>');(R[t])();window.scrollTo(0,0)}
function view(h){document.getElementById('mcs-view').innerHTML=h}
function badge(t,n){var b=document.querySelector('[data-badge="'+t+'"]');if(b){b.textContent=n||'';b.style.display=n?'':'none'}}
function sheet(h){var s=document.getElementById('mcs-sheet');s.querySelector('.mcs-sheetin').innerHTML='<button class="mcs-x" data-act="close" aria-label="Close">×</button>'+h;s.hidden=false;document.body.classList.add('mcs-lock')}
function closeSheet(){document.getElementById('mcs-sheet').hidden=true;document.body.classList.remove('mcs-lock')}
function orderRows(list){if(!list.length)return '<p class="mcs-empty">No orders here yet.</p>';
 return '<div class="mcs-list">'+list.map(function(o){return '<button class="mcs-row" data-order="'+o.id+'"><div><b>#'+esc(o.num)+' · '+esc(o.name)+'</b><small>'+esc(o.date)+' · '+o.items+' item'+(o.items==1?'':'s')+' · '+esc((C.channels[o.channel]||o.channel))+'</small></div><div class="mcs-rowr"><b>'+N(o.total)+'</b>'+pill(o.status,o.label)+'</div></button>'}).join('')+'</div>'}
var R={};
R.orders=function(){var f=S.filter||'all';S.filter=null;
 var tabs=[['all','All'],['awaiting','Awaiting payment'],['topack','To pack'],['shipped','Shipped'],['delivered','Delivered'],['cancelled','Cancelled']];
 view('<div class="mcs-bar"><div class="mcs-chips">'+tabs.map(function(t){return '<button class="mcs-chip'+(t[0]===f?' on':'')+'" data-ofilter="'+t[0]+'">'+t[1]+'</button>'}).join('')+'</div><input class="mcs-in" id="mcs-oq" placeholder="Search name, phone or order number"></div><div id="mcs-olist"><p class="mcs-muted">Loading…</p></div>');
 S.of=f;loadOrders()};
function loadOrders(){var q=(document.getElementById('mcs-oq')||{}).value||'';api('orders?status='+S.of+'&q='+encodeURIComponent(q)).then(function(d){document.getElementById('mcs-olist').innerHTML=orderRows(d.orders)}).catch(err)}
function openOrder(id){sheet('<p class="mcs-muted">Loading order…</p>');api('order/'+id).then(drawOrder).catch(function(e){closeSheet();err(e)})}
function drawOrder(o){
 var next='';
 if(o.status==='pending'||o.status==='on-hold')next='<button class="mcs-btn" data-ost="processing" data-id="'+o.id+'">Mark as paid</button>';
 else if(o.status==='processing')next='<div class="mcs-ship"><input class="mcs-in" id="mcs-track" placeholder="Delivery update, e.g. GIG waybill 12345, arrives Thursday"><button class="mcs-btn" data-ost="shipped" data-id="'+o.id+'">Mark as shipped</button></div>';
 else if(o.status==='shipped')next='<button class="mcs-btn" data-ost="completed" data-id="'+o.id+'">Mark as delivered</button>';
 var wa=o.phone?'https://wa.me/'+o.phone.replace(/\D/g,'').replace(/^0/,'234'):'';
 sheet('<div class="mcs-oh"><div><small>Order #'+esc(o.num)+' · '+esc(o.date)+'</small><h2>'+esc(o.name)+'</h2></div>'+pill(o.status,o.label)+'</div>'+
 '<div class="mcs-contact">'+(o.phone?'<a href="tel:'+esc(o.phone)+'">'+esc(o.phone)+'</a>':'')+(wa?'<a href="'+esc(wa)+'" target="_blank" rel="noopener">WhatsApp</a>':'')+(o.email?'<a href="mailto:'+esc(o.email)+'">'+esc(o.email)+'</a>':'')+'</div>'+
 '<div class="mcs-lines">'+o.lines.map(function(l){return '<div class="mcs-line">'+(l.img?'<img src="'+esc(l.img)+'" alt="">':'<span class="ph"></span>')+'<div><b>'+esc(l.name)+'</b><small>'+(l.meta?esc(l.meta)+' · ':'')+'Qty '+l.qty+'</small></div><b>'+N(l.total)+'</b></div>'}).join('')+'</div>'+
 '<dl class="mcs-sum"><dt>Subtotal</dt><dd>'+N(o.subtotal)+'</dd><dt>Delivery'+(o.ship_method?' ('+esc(o.ship_method)+')':'')+'</dt><dd>'+N(o.shipping)+'</dd><dt><b>Total</b></dt><dd><b>'+N(o.total)+'</b></dd><dt>Payment</dt><dd>'+esc(o.method||'—')+'</dd><dt>Came from</dt><dd>'+esc(C.channels[o.channel]||o.channel)+(o.staff?' · by '+esc(o.staff):'')+'</dd></dl>'+
 (o.address?'<div class="mcs-box"><small>Deliver to</small><p>'+esc(o.address).replace(/\n/g,'<br>')+'</p></div>':'')+
 (o.customer_note?'<div class="mcs-box"><small>Customer note</small><p>'+esc(o.customer_note)+'</p></div>':'')+
 (o.tracking?'<div class="mcs-box"><small>Delivery update the customer sees</small><p>'+esc(o.tracking)+'</p></div>':'')+
 '<div class="mcs-actions">'+next+(['pending','on-hold','processing'].indexOf(o.status)>-1?'<button class="mcs-btn ghost danger" data-ost="cancelled" data-id="'+o.id+'">Cancel order</button>':'')+'</div>'+
 '<h3>Notes</h3><div class="mcs-note-add"><textarea class="mcs-in" id="mcs-note" rows="2" placeholder="Add a note"></textarea><label><input type="checkbox" id="mcs-note-c"> Send to the customer by email</label><button class="mcs-btn sm" data-note="'+o.id+'">Add note</button></div>'+
 '<div class="mcs-notes">'+(o.notes.length?o.notes.map(function(n){return '<div class="mcs-n'+(n.customer?' c':'')+'"><p>'+esc(n.text)+'</p><small>'+esc(n.date)+(n.by?' · '+esc(n.by):'')+(n.customer?' · sent to customer':'')+'</small></div>'}).join(''):'<p class="mcs-muted">No notes yet.</p>')+'</div>')}
R.sale=function(){
 if(!S.prods){api('products').then(function(p){S.prods=p;R.sale()}).catch(err);return}
 var ch=Object.keys(C.channels).filter(function(k){return k!=='website'}).map(function(k){return '<option value="'+k+'">'+esc(C.channels[k])+'</option>'}).join('');
 var me=Object.keys(C.methods).map(function(k){return '<option value="'+k+'">'+esc(C.methods[k])+'</option>'}).join('');
 view('<div class="mcs-grid2 sale"><section class="mcs-card"><div class="mcs-cardh"><h2>1. Pieces</h2></div><input class="mcs-in" id="mcs-ps" placeholder="Search pieces by name"><div id="mcs-pick" class="mcs-pick"></div></section>'+
 '<section class="mcs-card"><div class="mcs-cardh"><h2>2. Order</h2></div><div id="mcs-cart"></div>'+
 '<div class="mcs-form"><label>Customer name<input class="mcs-in" id="s-name"></label><label>Phone<input class="mcs-in" id="s-phone" inputmode="tel"></label><label>Email (optional)<input class="mcs-in" id="s-email" type="email"></label><label>Delivery address (optional)<textarea class="mcs-in" id="s-addr" rows="2"></textarea></label>'+
 '<div class="mcs-two"><label>Came from<select class="mcs-in" id="s-ch">'+ch+'</select></label><label>Payment<select class="mcs-in" id="s-me">'+me+'</select></label></div><div class="mcs-two"><label>Delivery fee (₦)<input class="mcs-in" id="s-del" inputmode="numeric" value="0"></label><label class="mcs-check"><input type="checkbox" id="s-paid"> Payment received</label></div><label>Note (optional)<textarea class="mcs-in" id="s-note" rows="2"></textarea></label>'+
 '<button class="mcs-btn wide" data-act="savesale">Save sale</button><p class="mcs-small">Saved sales show in Orders and in Reports under the channel you pick.</p></div></section></div>');
 drawPick('');drawCart()};
function drawPick(q){q=q.toLowerCase();var l=S.prods.filter(function(p){return !q||p.name.toLowerCase().indexOf(q)>-1}).slice(0,40);
 document.getElementById('mcs-pick').innerHTML=l.map(function(p){return '<button class="mcs-pi" data-add="'+p.id+'">'+(p.img?'<img src="'+esc(p.img)+'" alt="">':'<span class="ph"></span>')+'<span><b>'+esc(p.name)+'</b><small>'+N(p.sale!=null?p.sale:p.price)+(p.stock!=null?' · '+p.stock+' left':'')+'</small></span><i>+</i></button>'}).join('')||'<p class="mcs-empty">No pieces match.</p>'}
function drawCart(){var el=document.getElementById('mcs-cart');if(!el)return;if(!S.cart.length){el.innerHTML='<p class="mcs-empty">Tap a piece to add it.</p>';return}
 var t=0;el.innerHTML='<div class="mcs-lines">'+S.cart.map(function(c,i){t+=c.price*c.qty;var sz=c.sizes&&c.sizes.length?'<select class="mcs-in xs" data-csize="'+i+'"><option value="">Size</option>'+c.sizes.map(function(s){return '<option'+(c.size===s?' selected':'')+'>'+esc(s)+'</option>'}).join('')+'</select>':'<input class="mcs-in xs" data-csize="'+i+'" placeholder="Size" value="'+esc(c.size||'')+'">';
 return '<div class="mcs-line cart"><div><b>'+esc(c.name)+'</b><div class="mcs-cl">'+sz+'<input class="mcs-in xs n" data-cqty="'+i+'" inputmode="numeric" value="'+c.qty+'"><input class="mcs-in xs p" data-cprice="'+i+'" inputmode="numeric" value="'+c.price+'"></div></div><button class="mcs-x sm" data-crm="'+i+'" aria-label="Remove">×</button></div>'}).join('')+'</div><p class="mcs-total">Pieces total <b>'+N(t)+'</b></p>'}
R.products=function(){api('products').then(function(p){S.prods=p;
 view('<div class="mcs-bar"><input class="mcs-in" id="mcs-pq" placeholder="Search pieces"><span class="mcs-muted">'+p.length+' pieces · edit price or stock and press Save</span></div><div class="mcs-card flush"><div class="mcs-table" id="mcs-ptab"></div></div>');drawProds('')}).catch(err)};
function drawProds(q){q=q.toLowerCase();document.getElementById('mcs-ptab').innerHTML='<div class="mcs-tr th"><span>Piece</span><span>Price (₦)</span><span>Stock</span><span></span></div>'+S.prods.filter(function(p){return !q||p.name.toLowerCase().indexOf(q)>-1}).map(function(p){return '<div class="mcs-tr" data-pid="'+p.id+'"><span class="mcs-prodn">'+(p.img?'<img src="'+esc(p.img)+'" alt="">':'')+'<span><b>'+esc(p.name)+'</b><small>'+esc(p.cat)+(p.sale!=null?' · on sale '+N(p.sale):'')+'</small></span></span><span><input class="mcs-in xs" data-f="price" inputmode="numeric" value="'+p.price+'"></span><span><input class="mcs-in xs" data-f="stock" inputmode="numeric" placeholder="—" value="'+(p.stock==null?'':p.stock)+'"></span><span><button class="mcs-btn sm" data-psave="'+p.id+'">Save</button>'+(p.edit?' <a class="mcs-link" href="'+esc(p.edit)+'" target="_blank">Edit</a>':'')+'</span></div>'}).join('')}
var STAGES={lead:'New lead',contacted:'Contacted',customer:'Customer',vip:'VIP'};
R.customers=function(){api('customers').then(function(l){S.cust=l;
 var cnt={};l.forEach(function(c){cnt[c.stage]=(cnt[c.stage]||0)+1});
 view('<div class="mcs-kpis small">'+Object.keys(STAGES).map(function(k){return '<button class="mcs-kpi" data-stagef="'+k+'"><small>'+STAGES[k]+'</small><b>'+(cnt[k]||0)+'</b></button>'}).join('')+'</div><div class="mcs-bar"><input class="mcs-in" id="mcs-cq" placeholder="Search name, phone or email"></div><section class="mcs-card"><div id="mcs-clist"></div></section>');drawCust('','')}).catch(err)};
function drawCust(q,st){q=q.toLowerCase();var l=S.cust.filter(function(c){return (!st||c.stage===st)&&(!q||(c.name+' '+c.phone+' '+c.email).toLowerCase().indexOf(q)>-1)});
 document.getElementById('mcs-clist').innerHTML=l.length?'<div class="mcs-list">'+l.map(function(c){return '<button class="mcs-row" data-cust="'+esc(c.key)+'"><div><b>'+esc(c.name||c.email||c.phone)+'</b><small>'+esc(c.phone||c.email)+(c.last?' · last order '+esc(c.last):'')+(c.follow?' · follow up '+esc(c.follow):'')+'</small></div><div class="mcs-rowr"><b>'+N(c.spent)+'</b><span class="mcs-pill st-'+c.stage+'">'+STAGES[c.stage]+'</span></div></button>'}).join('')+'</div>':'<p class="mcs-empty">No customers yet. They appear here after their first order, account or enquiry.</p>'}
function openCust(k){var c=S.cust.filter(function(x){return x.key===k})[0];if(!c)return;sheet('<p class="mcs-muted">Loading…</p>');
 api('customer?key='+encodeURIComponent(k)).then(function(d){var wa=c.phone?'https://wa.me/'+c.phone.replace(/\D/g,'').replace(/^0/,'234'):'';var m=d.measure;
 sheet('<div class="mcs-oh"><div><small>'+esc(c.source?'First came from '+(C.channels[c.source]||c.source):'Customer')+'</small><h2>'+esc(c.name||c.email||c.phone)+'</h2></div><span class="mcs-pill st-'+c.stage+'">'+STAGES[c.stage]+'</span></div>'+
 '<div class="mcs-contact">'+(c.phone?'<a href="tel:'+esc(c.phone)+'">'+esc(c.phone)+'</a>':'')+(wa?'<a href="'+esc(wa)+'" target="_blank" rel="noopener">WhatsApp</a>':'')+(c.email?'<a href="mailto:'+esc(c.email)+'">'+esc(c.email)+'</a>':'')+(d.uid?'<button class="mcs-link" data-thread="'+d.uid+'">Message in account</button>':'')+'</div>'+
 '<div class="mcs-kpis small"><div class="mcs-kpi"><small>Orders</small><b>'+c.orders+'</b></div><div class="mcs-kpi"><small>Spent</small><b>'+N(c.spent)+'</b></div><div class="mcs-kpi"><small>Last order</small><b>'+esc(c.last||'—')+'</b></div></div>'+
 '<div class="mcs-form"><div class="mcs-two"><label>Stage<select class="mcs-in" id="c-stage">'+Object.keys(STAGES).map(function(s){return '<option value="'+s+'"'+(s===c.stage?' selected':'')+'>'+STAGES[s]+'</option>'}).join('')+'</select></label><label>Follow up on<input class="mcs-in" type="date" id="c-follow" value="'+esc(c.follow)+'"></label></div><label>Notes (sizes, style, birthdays, what they asked for)<textarea class="mcs-in" id="c-note" rows="3">'+esc(c.note)+'</textarea></label><button class="mcs-btn" data-csave="'+esc(k)+'">Save</button></div>'+
 (m?'<h3>Measurements</h3><div class="mcs-meas">'+['bust','waist','hips','shoulder','sleeve','length','height','size'].filter(function(x){return m[x]}).map(function(x){return '<span><small>'+x+'</small><b>'+esc(m[x])+(x!=='size'&&x!=='height'?' '+esc(m.unit||'in'):'')+'</b></span>'}).join('')+'</div>'+(m.notes?'<p class="mcs-small">'+esc(m.notes)+'</p>':''):'')+
 '<h3>Orders</h3>'+orderRows(d.orders))}).catch(err)}
R.inbox=function(){Promise.all([api('enquiries'),api('messages')]).then(function(r){S.enq=r[0];var msgs=r[1];
 var nNew=S.enq.filter(function(e){return e.status==='new'}).length,nMsg=msgs.filter(function(m){return m.unread}).length;badge('inbox',nNew+nMsg);
 view('<div class="mcs-grid2"><section class="mcs-card"><div class="mcs-cardh"><h2>Messages from customers</h2></div>'+(msgs.length?'<div class="mcs-list">'+msgs.map(function(m){return '<button class="mcs-row" data-thread="'+m.uid+'"><div><b>'+(m.unread?'<i class="dot"></i>':'')+esc(m.name)+'</b><small>'+esc(m.last).slice(0,80)+'</small></div><small>'+esc(m.when)+'</small></button>'}).join('')+'</div>':'<p class="mcs-empty">When customers write from their account, the messages land here.</p>')+'</section>'+
 '<section class="mcs-card"><div class="mcs-cardh"><h2>Enquiries from the site</h2></div>'+(S.enq.length?'<div class="mcs-list">'+S.enq.slice().reverse().map(function(e){var wa=e.phone?'https://wa.me/'+e.phone.replace(/\D/g,'').replace(/^0/,'234'):'';return '<div class="mcs-enq"><div class="mcs-enqh"><b>'+esc(e.name)+'</b><select class="mcs-in xs" data-enq="'+e.id+'">'+[['new','New'],['contacted','Contacted'],['closed','Closed']].map(function(s){return '<option value="'+s[0]+'"'+(e.status===s[0]?' selected':'')+'>'+s[1]+'</option>'}).join('')+'</select></div><small>'+esc(e.when)+(e.topic?' · '+esc(e.topic):'')+'</small><p>'+esc(e.msg)+'</p><div class="mcs-contact">'+(e.phone?'<a href="tel:'+esc(e.phone)+'">'+esc(e.phone)+'</a>':'')+(wa?'<a href="'+esc(wa)+'" target="_blank" rel="noopener">WhatsApp</a>':'')+(e.email?'<a href="mailto:'+esc(e.email)+'">'+esc(e.email)+'</a>':'')+'</div></div>'}).join('')+'</div>':'<p class="mcs-empty">No enquiries yet.</p>')+'</section></div>')}).catch(err)};
function openThread(uid){sheet('<p class="mcs-muted">Loading…</p>');api('messages/'+uid).then(function(t){drawThread(uid,t)}).catch(err)}
function drawThread(uid,t){sheet('<h2>Messages</h2><div class="mcs-thread">'+(t.length?t.map(function(m){return '<div class="mcs-msg '+(m.from==='shop'?'out':'in')+'"><p>'+esc(m.text)+'</p><small>'+esc(m.when)+(m.by?' · '+esc(m.by):'')+'</small></div>'}).join(''):'<p class="mcs-muted">No messages yet. Write the first one.</p>')+'</div><div class="mcs-compose"><textarea class="mcs-in" id="mcs-reply" rows="2" placeholder="Write a reply. The customer also gets an email."></textarea><button class="mcs-btn" data-sendmsg="'+uid+'">Send</button></div>');var th=document.querySelector('.mcs-thread');if(th)th.scrollTop=th.scrollHeight}
/* v47 dashboard: real figures, compared with the period before */
var RANGES=[['today','Today'],['yesterday','Yesterday'],['7d','7 days'],['30d','30 days'],['month','This month'],['lastmonth','Last month'],['year','This year']];
function rq(){var r=S.rg||'7d';return 'range='+r+(r==='custom'?'&from='+encodeURIComponent(S.rf||'')+'&to='+encodeURIComponent(S.rt||''):'')}
function rangeBar(d){var r=S.rg||'7d';return '<div class="mcs-rbar"><div class="mcs-chips">'+RANGES.map(function(x){return '<button class="mcs-chip'+(x[0]===r?' on':'')+'" data-rg="'+x[0]+'">'+x[1]+'</button>'}).join('')+'<button class="mcs-chip'+(r==='custom'?' on':'')+'" data-act="rgcustom">Pick dates</button></div>'+
 '<div class="mcs-rcust"'+(r==='custom'||S.rc?'':' hidden')+'><input type="date" class="mcs-in xs" id="rg-f" value="'+esc(S.rf||(d?d.range.from:''))+'"><span>to</span><input type="date" class="mcs-in xs" id="rg-t" value="'+esc(S.rt||(d?d.range.to:''))+'"><button class="mcs-btn sm" data-act="rgapply">Apply</button></div></div>'}
function pct(a,b){if(!a&&!b)return '';if(!b)return '<em class="up">New</em>';var p=(a-b)/Math.abs(b)*100;if(Math.abs(p)<.5)return '<em>Same as before</em>';return '<em class="'+(p>0?'up':'down')+'">'+(p>0?'▲ ':'▼ ')+Math.abs(p).toFixed(Math.abs(p)<10?1:0)+'%</em>'}
function kpi(lbl,v,a,b,hint,hi){return '<div class="mcs-kpi'+(hi?' hi':'')+'"><small>'+lbl+'</small><b>'+v+'</b><span>'+pct(a,b)+(hint?' <i>'+hint+'</i>':'')+'</span></div>'}
function hbars(o,money,empty){var k=Object.keys(o||{});if(!k.length)return '<p class="mcs-empty">'+(empty||'Nothing in this period yet.')+'</p>';var m=Math.max.apply(null,k.map(function(x){return o[x]})),t=k.reduce(function(a,x){return a+o[x]},0);
 return k.slice(0,8).map(function(x){return '<div class="mcs-hb"><span>'+esc(x)+'</span><i style="width:'+Math.max(3,o[x]/m*100)+'%"></i><b>'+(money?N(o[x]):o[x])+'<small> '+Math.round(o[x]/t*100)+'%</small></b></div>'}).join('')}
function chart(d){var s=d.series,max=Math.max.apply(null,s.map(function(x){return Math.max(x.v,x.p)}).concat([1])),nw=window.innerWidth<700,lab=s.length<=(nw?7:16)?1:Math.ceil(s.length/(nw?5:8));
 return '<div class="mcs-chart2"><div class="mcs-yax"><span>'+N(max)+'</span><span>'+N(max/2)+'</span><span>₦0</span></div><div class="mcs-cols">'+s.map(function(x,i){return '<div class="mcs-c2" title="'+esc(x.d)+': '+N(x.v)+' from '+x.n+' order'+(x.n==1?'':'s')+' · before: '+N(x.p)+'"><div class="mcs-cb"><i class="pv" style="height:'+(x.p?Math.max(2,x.p/max*100):0)+'%"></i><i class="cv" style="height:'+(x.v?Math.max(3,x.v/max*100):0)+'%"></i></div><small>'+(i%lab===0?esc(x.d):'')+'</small></div>'}).join('')+'</div></div>'+
 '<div class="mcs-legend"><span><i class="cv"></i>'+esc(d.range.label)+'</span><span><i class="pv"></i>Period before</span></div>'}
function prodList(l,fn,empty){if(!l||!l.length)return '<p class="mcs-empty">'+empty+'</p>';return '<div class="mcs-rank">'+l.map(function(p,i){return '<div class="mcs-rk"><b class="n">'+(i+1)+'</b>'+(p.img?'<img src="'+esc(p.img)+'" alt="">':'<span class="ph"></span>')+'<div><b>'+esc(p.name)+'</b><small>'+fn(p)+'</small></div></div>'}).join('')+'</div>'}
function card(t,body,extra,cls){return '<section class="mcs-card'+(cls?' '+cls:'')+'"><div class="mcs-cardh"><h2>'+t+'</h2>'+(extra||'')+'</div>'+body+'</section>'}
var DAYS=['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
function weekBars(w){var m=Math.max.apply(null,w.concat([1]));if(!w.some(Number))return '<p class="mcs-empty">No paid sales in this period yet.</p>';var best=w.indexOf(Math.max.apply(null,w));return '<div class="mcs-week">'+w.map(function(v,i){return '<div'+(i===best?' class="on"':'')+'><span><i style="height:'+(v?Math.max(4,v/m*100):0)+'%"></i></span><small>'+DAYS[i]+'</small></div>'}).join('')+'</div><p class="mcs-small">Best day: <b>'+DAYS[best]+'</b>. Post new pieces and run ads before it.</p>'}
function hourText(h){var m=Math.max.apply(null,h);if(!m)return '';var i=h.indexOf(m),f=function(x){return (x%12||12)+(x<12?' AM':' PM')};return '<p class="mcs-small">Most orders come in between <b>'+f(i)+' and '+f((i+1)%24)+'</b>.</p>'}
function needs(n){var b=n.bags||{count:0,value:0};return '<div class="mcs-needs">'+
 '<button data-go="orders" data-filter="awaiting" class="'+(n.owed_n?'warn':'')+'"><small>Money to confirm</small><b>'+N(n.owed)+'</b><span>'+n.owed_n+' order'+(n.owed_n==1?'':'s')+' awaiting transfer</span></button>'+
 '<button data-go="orders" data-filter="topack"><small>To pack</small><b>'+n.topack+'</b><span>paid, not shipped</span></button>'+
 '<button data-go="orders" data-filter="shipped"><small>On the way</small><b>'+n.shipped+'</b><span>shipped to customers</span></button>'+
 '<button data-go="inbox" class="'+(n.enquiries+n.messages?'warn':'')+'"><small>Inbox</small><b>'+(n.enquiries+n.messages)+'</b><span>new enquiries and messages</span></button>'+
 '<button data-go="customers"><small>Follow-ups due</small><b>'+n.follow+'</b><span>customers to call back</span></button>'+
 '<div><small>In shoppers’ bags now</small><b>'+N(b.value)+'</b><span>'+b.count+' shopper'+(b.count==1?'':'s')+' not checked out</span></div></div>'}
function insights(d,full){var k=d.k,p=d.p,html='';
 html+='<div class="mcs-kpis kp8">'+kpi('Sales',N(k.sales),k.sales,p.sales,'',1)+kpi('Orders',k.orders,k.orders,p.orders)+kpi('Average order',N(k.aov),k.aov,p.aov)+kpi('Pieces sold',k.pieces,k.pieces,p.pieces)+
  kpi('Website visitors',k.visitors,k.visitors,p.visitors)+kpi('Visitors who bought',k.conv.toFixed(1)+'%',k.conv,p.conv)+kpi('New customers',k.new,k.new,p.new)+kpi('Returning customers',k.ret,k.ret,p.ret)+'</div>';
 html+='<div class="mcs-grid2 wide">'+card('Sales over time',chart(d))+card('Where sales came from',hbars(d.sources,1,'No paid sales in this period yet.'))+'</div>';
 html+='<div class="mcs-grid2">'+card('Best sellers',prodList(d.top,function(p){return p.qty+' sold · '+N(p.total)},'No paid sales in this period yet.'))+
  card('What shoppers want',prodList(d.demand,function(p){return p.v+' views · '+p.c+' added to bag · '+p.w+' saved · '+p.s+' sold'},'Views, bag adds and saves show here as shoppers browse the site.'),'<span class="mcs-hint">from the website</span>')+'</div>';
 html+='<div class="mcs-grid2">'+card('Sizes selling',hbars(d.sizes,0,'Sizes show here once pieces sell.'))+card('Where customers are',hbars(d.places,1,'Locations show here once orders come in.'))+'</div>';
 html+='<div class="mcs-grid2">'+card('Busiest days',weekBars(d.week)+hourText(d.hours))+card('Where visitors came from',hbars(d.visit_src,0,'Visitors show here from today. Every visit is counted from now on.')+(Object.keys(d.devices||{}).length?'<div class="mcs-dev">'+Object.keys(d.devices).map(function(x){return '<span>'+esc(x)+' <b>'+d.devices[x]+'</b></span>'}).join('')+'</div>':''))+'</div>';
 if(full){
  html+='<div class="mcs-grid2">'+card('How customers paid',hbars(d.methods,1,'No paid sales in this period yet.'))+card('Sales by category',hbars(d.cats,1,'No paid sales in this period yet.'))+'</div>';
  html+='<div class="mcs-grid2">'+card('Discount codes used',d.codes.length?'<div class="mcs-list">'+d.codes.map(function(c){return '<div class="mcs-row static"><div><b>'+esc(c.code)+'</b><small>used '+c.n+' time'+(c.n==1?'':'s')+'</small></div><b>'+N(c.sales)+'</b></div>'}).join('')+'</div>':'<p class="mcs-empty">No codes used in this period.</p>','<button class="mcs-link" data-go="offers">Discounts</button>')+
   card('Money in and out','<div class="mcs-mini"><div><small>Discounts given</small><b>'+N(k.disc)+'</b></div><div><small>Delivery fees collected</small><b>'+N(k.ship)+'</b></div><div><small>Refunded</small><b>'+N(d.refunds.v)+'</b><span>'+d.refunds.n+' order'+(d.refunds.n==1?'':'s')+'</span></div><div><small>Cancelled or failed</small><b>'+N(d.cancelled.v)+'</b><span>'+d.cancelled.n+' order'+(d.cancelled.n==1?'':'s')+'</span></div></div>')+'</div>';
 }
 html+='<div class="mcs-grid2">'+card('Most saved to wishlists',prodList(d.loved,function(p){return p.n+' wishlist'+(p.n==1?'':'s')+(p.stock!=null?' · '+(p.stock<1?'sold out':p.stock+' in stock'):'')},'Pieces customers save show here.'),'<span class="mcs-hint">good pieces to advertise</span>')+
  card('Stock','<div class="mcs-mini"><div><small>Pieces on the site</small><b>'+d.stock.pieces+'</b></div><div><small>Units in stock</small><b>'+d.stock.units+'</b></div><div><small>Stock value</small><b>'+N(d.stock.value)+'</b></div><div><small>Sold out</small><b>'+d.stock.out+'</b></div></div>'+
  (d.now.low.length?'<div class="mcs-list">'+d.now.low.slice(0,5).map(function(p){return '<div class="mcs-row static"><div class="mcs-prodn">'+(p.img?'<img src="'+esc(p.img)+'" alt="">':'')+'<b>'+esc(p.name)+'</b></div><span class="mcs-pill '+(p.stock<1?'s-cancelled':'s-on-hold')+'">'+(p.stock<1?'Sold out':p.stock+' left')+'</span></div>'}).join('')+'</div>':''),'<button class="mcs-link" data-go="products">Products</button>')+'</div>';
 return html}
function feed(l){return l.length?'<div class="mcs-feed">'+l.map(function(x){return '<div class="k-'+esc(x.kind)+'"><i></i><p>'+esc(x.text)+'<small>'+esc(x.when)+(x.by?' · '+esc(x.by):'')+'</small></p></div>'}).join('')+'</div>':'<p class="mcs-empty">New orders, payments and changes show here as they happen.</p>'}
R.today=function(){var h=new Date().getHours();
 view('<div class="mcs-hello"><div><p>Good '+(h<12?'morning':h<17?'afternoon':'evening')+', '+esc(C.me)+'.</p><span>'+new Date().toLocaleDateString('en-GB',{weekday:'long',day:'numeric',month:'long'})+'</span></div><div class="mcs-quick"><button class="mcs-btn" data-go="sale">+ Record a sale</button><button class="mcs-btn ghost" data-go="offers">Discount codes</button></div></div><div id="mcs-ins"><p class="mcs-muted">Loading figures…</p></div>');
 Promise.all([api('insights?'+rq()),api('overview')]).then(function(r){var d=r[0],o=r[1];S.ins=d;
  badge('orders',d.now.owed_n+d.now.topack);badge('inbox',d.now.enquiries+d.now.messages);
  document.getElementById('mcs-ins').innerHTML=needs(d.now)+rangeBar(d)+insights(d,0)+
   '<div class="mcs-grid2">'+card('Needs action',orderRows(o.action),'<button class="mcs-link" data-go="orders">All orders</button>')+card('Shop activity',feed(d.log))+'</div>'+card('Latest orders',orderRows(o.recent))}).catch(err)};
R.reports=function(){view(rangeBar(null)+'<div id="mcs-rep"><p class="mcs-muted">Loading figures…</p></div>');
 api('insights?'+rq()).then(function(d){S.ins=d;var bar=document.querySelector('.mcs-rbar');if(bar)bar.outerHTML=rangeBar(d);
  document.getElementById('mcs-rep').innerHTML='<div class="mcs-rhead"><p><b>'+esc(d.range.label)+'</b> compared with the '+d.range.days+' day'+(d.range.days==1?'':'s')+' before</p><button class="mcs-btn ghost sm" data-act="export">Download orders (CSV)</button></div>'+insights(d,1)}).catch(err)};
R.offers=function(){api('coupons').then(function(l){
 view(card('Discount codes',l.length?'<div class="mcs-list">'+l.map(function(c){return '<div class="mcs-row static mcs-code'+(c.active&&!c.expired?'':' off')+'"><div><b>'+esc(c.code)+'</b><small>'+(c.type==='percent'?c.amount+'% off':N(c.amount)+' off')+(c.min?' · min spend '+N(c.min):'')+' · used '+c.used+(c.limit?' of '+c.limit:'')+' time'+(c.used==1?'':'s')+(c.expires?' · '+(c.expired?'ended ':'ends ')+esc(c.expires):'')+(c.note?' · '+esc(c.note):'')+'</small></div><div class="mcs-codeR"><span><small>Sales</small><b>'+N(c.sales)+'</b></span><button class="mcs-btn ghost sm" data-cp="'+c.id+'" data-on="'+(c.active?0:1)+'">'+(c.active?'Pause':'Switch on')+'</button></div></div>'}).join('')+'</div>':'<p class="mcs-empty">No discount codes yet. Make one below and put it in your ads, so you can see exactly what each ad sells.</p>')+
 card('Make a discount code','<div class="mcs-form2"><label>Code<input class="mcs-in" id="cp-code" placeholder="For example MARIAM10" maxlength="20"></label><label>Type<select class="mcs-in" id="cp-type"><option value="percent">Percent off</option><option value="fixed_cart">Naira off</option></select></label>'+
  '<label>Amount<input class="mcs-in" id="cp-amt" inputmode="numeric" placeholder="10"></label><label>Minimum spend (₦)<input class="mcs-in" id="cp-min" inputmode="numeric" placeholder="Optional"></label>'+
  '<label>Total uses<input class="mcs-in" id="cp-lim" inputmode="numeric" placeholder="No limit"></label><label>Uses per customer<input class="mcs-in" id="cp-per" inputmode="numeric" placeholder="No limit"></label>'+
  '<label>Ends on<input class="mcs-in" type="date" id="cp-exp"></label><label>Note for the team<input class="mcs-in" id="cp-note" placeholder="For example December Instagram ad"></label></div><button class="mcs-btn" data-act="addcp">Create code</button>'))}).catch(err)};
function dl(name,text){var a=document.createElement('a');a.href=URL.createObjectURL(new Blob(['﻿'+text],{type:'text/csv'}));a.download=name;document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},500)}
function insClick(b,d){
 if(d.rg){S.rg=d.rg;S.rc=0;R[S.tab]();return 1}
 if(d.act==='rgcustom'){S.rc=1;var c=document.querySelector('.mcs-rcust');if(c)c.hidden=false;return 1}
 if(d.act==='rgapply'){var f=val('rg-f'),t=val('rg-t');if(!f||!t||f>t){toast('Pick a start date and an end date',1);return 1}S.rg='custom';S.rf=f;S.rt=t;R[S.tab]();return 1}
 if(d.act==='export'){b.disabled=true;api('export?'+rq()).then(function(r){b.disabled=false;if(!r.rows){toast('No orders in these dates');return}dl(r.name,r.csv);toast(r.rows+' orders downloaded')}).catch(function(x){b.disabled=false;err(x)});return 1}
 if(d.act==='addcp'){b.disabled=true;api('coupons',{code:val('cp-code'),type:val('cp-type'),amount:val('cp-amt'),min:val('cp-min'),limit:val('cp-lim'),per:val('cp-per'),expires:val('cp-exp'),note:val('cp-note')}).then(function(){toast('Code created');R.offers()}).catch(function(x){b.disabled=false;err(x)});return 1}
 if(d.cp){b.disabled=true;api('coupon/'+d.cp,{active:d.on==='1'}).then(function(){toast(d.on==='1'?'Code switched on':'Code paused');R.offers()}).catch(function(x){b.disabled=false;err(x)});return 1}
 return 0}

R.team=function(){api('team').then(function(l){view('<section class="mcs-card"><div class="mcs-cardh"><h2>Staff</h2></div>'+(l.length?'<div class="mcs-list">'+l.map(function(u){return '<div class="mcs-row static"><div><b>'+esc(u.name)+'</b><small>'+esc(u.email)+' · '+esc(u.role)+' · since '+esc(u.since)+'</small></div><button class="mcs-btn ghost sm danger" data-rmstaff="'+u.id+'">Remove</button></div>'}).join('')+'</div>':'<p class="mcs-empty">No staff yet. Add your first team member below.</p>')+'</section>'+
 '<section class="mcs-card"><div class="mcs-cardh"><h2>Add a team member</h2></div><div class="mcs-form"><div class="mcs-two"><label>Full name<input class="mcs-in" id="t-name"></label><label>Email<input class="mcs-in" id="t-email" type="email"></label></div><label>Access<select class="mcs-in" id="t-role"><option value="staff">Staff: orders, sales, products, customers</option><option value="manager">Manager: all of that plus shop settings in WP admin</option></select></label><button class="mcs-btn" data-act="addstaff">Add and send invite email</button><p class="mcs-small">They get an email with a link to set their password, then sign in at this page.</p></div></section>');api('settings').then(function(st){var el=document.getElementById('mcs-view');if(!el)return;el.insertAdjacentHTML('beforeend','<section class="mcs-card"><div class="mcs-cardh"><h2>Ads tracking</h2></div><div class="mcs-form"><label>Meta pixel ID<input class="mcs-in" id="s-pixel" inputmode="numeric" placeholder="e.g. 1234567890123456" value="'+esc(st.pixel||'')+'"></label><button class="mcs-btn" data-act="savepixel">Save</button><p class="mcs-small">'+(st.pixel?'Pixel is on: page views, product views, add to bag, checkout and purchases are tracked.':'Pixel is off. Paste the ID from Meta Events Manager when you start running ads.')+'</p></div></section>')}).catch(function(){})}).catch(err)};
function err(e){toast(e.message||'Something went wrong',1)}
function val(id){var e=document.getElementById(id);return e?e.value.trim():''}
function onClick(e){var b=e.target.closest('button,[data-act]');if(!b)return;var d=b.dataset;
 if(insClick(b,d))return;
 if(e.target.classList.contains('mcs-sheetbg')||d.act==='close'){closeSheet();return}
 if(d.tab){go(d.tab);return}
 if(d.go){S.filter=d.filter;go(d.go);return}
 if(d.order){openOrder(d.order);return}
 if(d.ofilter){S.of=d.ofilter;[].forEach.call(document.querySelectorAll('[data-ofilter]'),function(x){x.classList.toggle('on',x===b)});loadOrders();return}
 if(d.ost){var body={status:d.ost};if(d.ost==='cancelled'&&!confirm('Cancel this order? Stock goes back on the shelf.'))return;if(d.ost==='shipped')body.tracking=val('mcs-track');b.disabled=true;api('order/'+d.id+'/status',body).then(function(o){drawOrder(o);toast('Order updated');if(S.tab==='orders')loadOrders();if(S.tab==='today')R.today()}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.note){var t=val('mcs-note');if(!t)return;api('order/'+d.note+'/note',{text:t,customer:document.getElementById('mcs-note-c').checked}).then(function(o){drawOrder(o);toast('Note added')}).catch(err);return}
 if(d.add){var p=S.prods.filter(function(x){return x.id==d.add})[0];var ex=S.cart.filter(function(c){return c.id==p.id&&!c.size})[0];if(ex)ex.qty++;else S.cart.push({id:p.id,name:p.name,price:p.sale!=null?p.sale:p.price,qty:1,size:'',sizes:p.sizes||[]});drawCart();return}
 if(d.crm){S.cart.splice(+d.crm,1);drawCart();return}
 if(d.act==='savesale'){if(!S.cart.length)return toast('Add at least one piece',1);b.disabled=true;
  api('sale',{items:S.cart.map(function(c){return {id:c.id,qty:c.qty,price:c.price,size:c.size}}),name:val('s-name'),phone:val('s-phone'),email:val('s-email'),address:val('s-addr'),channel:val('s-ch'),method:val('s-me'),delivery:val('s-del'),paid:document.getElementById('s-paid').checked,note:val('s-note')}).then(function(o){S.cart=[];toast('Sale saved as order #'+o.num);go('orders');openOrder(o.id)}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.psave){var row=b.closest('.mcs-tr');var pr=row.querySelector('[data-f=price]').value,st=row.querySelector('[data-f=stock]').value;b.disabled=true;api('product/'+d.psave,{price:pr,stock:st}).then(function(r){b.disabled=false;S.prods.forEach(function(p){if(p.id==d.psave){p.price=r.price;p.stock=r.stock}});toast('Saved')}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.stagef!==undefined){drawCust(val('mcs-cq'),S.sf===d.stagef?'':d.stagef);S.sf=S.sf===d.stagef?'':d.stagef;return}
 if(d.cust){openCust(d.cust);return}
 if(d.csave){api('customer',{key:d.csave,stage:val('c-stage'),note:val('c-note'),follow:val('c-follow')}).then(function(){toast('Saved');closeSheet();R.customers()}).catch(err);return}
 if(d.thread){openThread(d.thread);return}
 if(d.sendmsg){var m=val('mcs-reply');if(!m)return;b.disabled=true;api('messages/'+d.sendmsg,{text:m}).then(function(t){drawThread(d.sendmsg,t);toast('Sent')}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.range){S.range=d.range;R.reports();return}
 if(d.act==='addstaff'){b.disabled=true;api('team',{name:val('t-name'),email:val('t-email'),role:val('t-role')}).then(function(r){toast(r.existing?'Access given to that account':'Invite sent');R.team()}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.act==='savepixel'){b.disabled=true;api('settings',{pixel:val('s-pixel')}).then(function(r){toast(r.pixel?'Pixel saved and switched on':'Pixel switched off');R.team()}).catch(function(x){b.disabled=false;err(x)});return}
 if(d.rmstaff){if(!confirm('Remove staff access for this person?'))return;api('team/remove',{id:+d.rmstaff}).then(function(){toast('Removed');R.team()}).catch(err);return}
}
document.addEventListener('input',function(e){var t=e.target;
 if(t.id==='mcs-ps')drawPick(t.value);
 if(t.id==='mcs-pq')drawProds(t.value);
 if(t.id==='mcs-cq')drawCust(t.value,S.sf||'');
 if(t.id==='mcs-oq'){clearTimeout(S.ot);S.ot=setTimeout(loadOrders,350)}
 if(t.dataset.cqty)S.cart[+t.dataset.cqty].qty=Math.max(1,parseInt(t.value)||1);
 if(t.dataset.cprice)S.cart[+t.dataset.cprice].price=parseFloat(t.value)||0;
 if(t.dataset.csize!==undefined)S.cart[+t.dataset.csize].size=t.value;
 if((t.dataset.cqty||t.dataset.cprice)&&e.type==='input'){var tot=S.cart.reduce(function(a,c){return a+c.price*c.qty},0),el=document.querySelector('.mcs-total b');if(el)el.textContent=N(tot)}
});
document.addEventListener('change',function(e){var t=e.target;
 if(t.dataset.csize!==undefined)S.cart[+t.dataset.csize].size=t.value;
 if(t.dataset.enq){api('enquiry',{id:t.dataset.enq,status:t.value}).then(function(){toast('Updated')}).catch(err)}});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeSheet()});
document.addEventListener('click',function(e){if(e.target.classList&&e.target.classList.contains('mcs-sheetbg'))closeSheet()});
window.addEventListener('hashchange',function(){var t=location.hash.replace('#','');if(t&&t!==S.tab)go(t)});
shell();
})();
