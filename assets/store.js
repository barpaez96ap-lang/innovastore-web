(function(){
var API='https://api-ecommerce.hostinger.com/v2', CH='scha_01M93JF3NJQ4BVE4KZ55FZRFFR';
var KEY='innova_cart';
function load(){try{return JSON.parse(localStorage.getItem(KEY))||[]}catch(e){return []}}
function save(c){try{localStorage.setItem(KEY,JSON.stringify(c))}catch(e){}; badge()}
function badge(){var n=load().reduce(function(a,i){return a+i.q},0);document.querySelectorAll('[data-cart-count]').forEach(function(e){e.textContent=n;if(e.classList.contains('badge'))e.hidden=!n})}
function eff(v){var p=(v&&v.prices&&v.prices[0])||{};return p.sale_amount||p.amount||0}
function fmt(a){return '$'+Math.round(a/100).toLocaleString('es-CO')}
var cache=null;
function all(){if(cache)return cache;cache=fetch(API+'/channels/'+CH+'/products?limit=200').then(function(r){return r.json()}).then(function(j){var m={};(j.data||[]).forEach(function(p){m[p.slug||p.url_handle]=p});return m});return cache}
function img(p){return p.thumbnail||(p.images&&p.images[0]&&p.images[0].url)||''}
function card(p,btn){var v=p.variants&&p.variants[0];var href='/producto/'+(p.slug||p.url_handle)+'/';
 return '<div class="card"><a class="ph" href="'+href+'" style="background-image:url(\''+img(p)+'\')" aria-label="'+esc(p.title)+'"></a>'+
 '<a class="nm" href="'+href+'">'+esc(p.title)+'</a><p class="pr">'+(v?fmt(eff(v)):'')+'</p>'+
 (p.is_available&&v?'<button class="btn '+(btn||'b-hogar')+'" data-add="'+v.id+'">Agregar al carrito</button>':'<span class="btn b-dark" aria-disabled="true">Agotado</span>')+'</div>'}
function esc(s){return String(s||'').replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function add(id,q){var c=load();var it=c.filter(function(i){return i.v===id})[0];if(it)it.q+=q;else c.push({v:id,q:q});save(c)}
document.addEventListener('click',function(e){var b=e.target.closest('[data-add]');if(!b)return;e.preventDefault();var q=1;var qi=document.getElementById('qty');if(qi&&b.id==='buy')q=Math.max(1,parseInt(qi.value)||1);add(b.getAttribute('data-add'),q);var old=b.textContent;b.textContent='Agregado ✓';setTimeout(function(){b.textContent=old},1500)});
var MARCAS=['Oster','Black And Decker','Imusa','Electrolux','Karcher','Bosch','Hamilton Beach','Ducati','Kalley','Samurai','Universal','Philips','Samsung','LG','Mabe','Haceb'];
function marcaDe(t){t=t.toLowerCase();for(var i=0;i<MARCAS.length;i++){if(new RegExp('(^|[^a-záéíóúñ])'+MARCAS[i].toLowerCase()+'($|[^a-záéíóúñ])').test(t))return MARCAS[i];if(MARCAS[i]==='Black And Decker'&&/black\s*(and|&|\+)?\s*decker/.test(t))return MARCAS[i];if(MARCAS[i]==='Hamilton Beach'&&t.indexOf('hamilton')>=0)return MARCAS[i]}return ''}
function precio(p){var v=p.variants&&p.variants[0];return v?eff(v)/100:0}
function filtrar(g,list){var f=document.querySelector('[data-filtros="'+g.id+'"]');if(!f)return list;
 if(!f.dataset.listo){f.dataset.listo='1';var ms={};list.forEach(function(p){var m=marcaDe(p.title);if(m)ms[m]=(ms[m]||0)+1});var sel=f.querySelector('[name=marca]');Object.keys(ms).sort().forEach(function(m){var o=document.createElement('option');o.value=m;o.textContent=m+' ('+ms[m]+')';sel.appendChild(o)});if(!Object.keys(ms).length)sel.parentNode.hidden=true;
  f.addEventListener('input',function(){render1(g)});f.addEventListener('change',function(){render1(g)});f.addEventListener('reset',function(){setTimeout(function(){render1(g)},0)})}
 var q=(f.q.value||'').toLowerCase().trim(),mk=f.marca.value,mn=parseFloat(f.min.value)||0,mx=parseFloat(f.max.value)||0,disp=f.disp.checked,ord=f.orden.value;
 var r=list.filter(function(p){var pr=precio(p);return (!q||p.title.toLowerCase().indexOf(q)>=0)&&(!mk||marcaDe(p.title)===mk)&&(!mn||pr>=mn)&&(!mx||pr<=mx)&&(!disp||p.is_available)});
 if(ord==='asc')r.sort(function(a,b){return precio(a)-precio(b)});if(ord==='desc')r.sort(function(a,b){return precio(b)-precio(a)});if(ord==='az')r.sort(function(a,b){return a.title.localeCompare(b.title,'es')});
 var c=f.querySelector('[data-count]');if(c)c.textContent=r.length+' producto'+(r.length===1?'':'s');return r}
function render1(g){all().then(function(m){var slugs=(g.getAttribute('data-grid')||'').split(',').filter(Boolean);var q=(g.getAttribute('data-q')||'').toLowerCase();var list=slugs.map(function(s){return m[s]}).filter(Boolean);if(q)list=list.filter(function(p){return p.title.toLowerCase().indexOf(q)>=0});list=filtrar(g,list);g.innerHTML=list.length?list.map(function(p){return card(p,g.getAttribute('data-btn'))}).join(''):'<p>No encontramos productos con esos filtros.</p>'})}
function grids(){document.querySelectorAll('[data-grid]').forEach(render1)}
function pdp(){var el=document.querySelector('[data-pdp]');if(!el)return;all().then(function(m){var p=m[el.getAttribute('data-pdp')];if(!p)return;var v=p.variants&&p.variants[0];
 document.getElementById('price').textContent=v?fmt(eff(v)):'';var main=document.getElementById('gal');var ims=(p.images||[]).map(function(i){return i.url});if(!ims.length&&p.thumbnail)ims=[p.thumbnail];if(ims[0])main.style.backgroundImage='url(\''+ims[0]+'\')';
 document.getElementById('thumbs').innerHTML=ims.length>1?ims.map(function(u){return '<button type="button" style="background-image:url(\''+u+'\')" data-img="'+u+'" aria-label="Ver foto"></button>'}).join(''):'';
 var b=document.getElementById('buy');if(p.is_available&&v){b.setAttribute('data-add',v.id);b.disabled=false}else{b.textContent='Agotado';b.disabled=true}})}
document.addEventListener('click',function(e){var t=e.target.closest('[data-img]');if(t)document.getElementById('gal').style.backgroundImage='url(\''+t.getAttribute('data-img')+'\')'});
function cart(){var el=document.getElementById('cart');if(!el)return;var c=load();if(!c.length){el.innerHTML='<div class="empty"><p>Tu carrito está vacío.</p><p><a class="btn b-hogar" href="/">Seguir comprando</a></p></div>';return}
 all().then(function(m){var byV={};Object.keys(m).forEach(function(k){(m[k].variants||[]).forEach(function(v){byV[v.id]={p:m[k],v:v}})});var tot=0;
 var rows=c.filter(function(i){return byV[i.v]}).map(function(i){var x=byV[i.v];var sub=eff(x.v)*i.q;tot+=sub;return '<tr><td><div class="cart-img" style="background-image:url(\''+img(x.p)+'\')"></div></td><td><a href="/producto/'+x.p.slug+'/">'+esc(x.p.title)+'</a></td><td><label class="sr" for="q'+i.v+'">Cantidad</label><input id="q'+i.v+'" type="number" min="1" value="'+i.q+'" data-qty="'+i.v+'" style="width:70px;height:40px;padding:0 8px;border:1px solid #CFCCC4;border-radius:8px;font:inherit"></td><td>'+fmt(sub)+'</td><td><button class="btn b-dark" style="height:40px" data-rm="'+i.v+'">Quitar</button></td></tr>'}).join('');
 el.innerHTML='<table class="cart"><thead><tr><th></th><th>Producto</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead><tbody>'+rows+'</tbody></table><p class="total">Total: '+fmt(tot)+' <span style="font-size:14px;font-weight:600;color:#4A4F55">+ envío</span></p><button class="btn b-hogar" id="pay">Ir a pagar</button><p class="msg" id="paymsg" role="status"></p>'})}
document.addEventListener('change',function(e){var q=e.target.getAttribute&&e.target.getAttribute('data-qty');if(!q)return;var c=load();c.forEach(function(i){if(i.v===q)i.q=Math.max(1,parseInt(e.target.value)||1)});save(c);cart()});
document.addEventListener('click',function(e){var r=e.target.closest('[data-rm]');if(r){save(load().filter(function(i){return i.v!==r.getAttribute('data-rm')}));cart();return}
 if(e.target.id==='pay'){var o=location.origin;e.target.disabled=true;document.getElementById('paymsg').textContent='Abriendo el pago…';
 fetch(API+'/channels/'+CH+'/checkout',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:load().map(function(i){return{variant_id:i.v,quantity:i.q}}),success_url:o+'/checkout/success/',cancel_url:o+'/checkout/cancel/',locale:'es-CO'})}).then(function(r){return r.json()}).then(function(j){if(j.url)location.href=j.url;else{document.getElementById('paymsg').textContent='No pudimos abrir el pago. Escríbenos por WhatsApp.';e.target.disabled=false}}).catch(function(){document.getElementById('paymsg').textContent='No pudimos abrir el pago. Escríbenos por WhatsApp.';e.target.disabled=false})}});
var sq=document.querySelector('[data-search]');if(sq){var u=new URLSearchParams(location.search).get('q');if(u){sq.value=u;document.querySelectorAll('[data-grid]').forEach(function(g){g.setAttribute('data-q',u)})}}
if(document.body.hasAttribute('data-clear'))save([]);
function aplicar(c){
 document.querySelectorAll('[data-c]').forEach(function(e){var v=c[e.getAttribute('data-c')];if(typeof v==='string'&&v.trim()!=='')e.textContent=v});
 var d=String(c.whatsapp||'').replace(/\D/g,'');if(d.length>=10){var full=d.length===10?'57'+d:d;var loc=full.slice(-10);var disp=loc.slice(0,3)+' '+loc.slice(3,6)+' '+loc.slice(6);
  document.querySelectorAll('[data-wa]').forEach(function(a){var t=a.getAttribute('data-wa');a.href='https://wa.me/'+full+(t?'?text='+encodeURIComponent(t):'')});
  document.querySelectorAll('[data-wa-num]').forEach(function(e){e.textContent=disp})}
 if(c.correo&&/^[^\s@<>"]+@[^\s@<>"]+$/.test(c.correo))document.querySelectorAll('[data-mail]').forEach(function(a){a.href='mailto:'+c.correo;a.textContent=c.correo});
 document.querySelectorAll('[data-red]').forEach(function(li){var u=c[li.getAttribute('data-red')];if(typeof u==='string'&&/^https:\/\/[^\s"<>]+$/i.test(u)){li.querySelector('a').href=u;li.hidden=false}else li.hidden=true});
}
function contenido(){if(window.INNOVA_EDITOR)return;fetch('/api/contenido.php',{cache:'no-store'}).then(function(r){return r.ok?r.json():null}).then(function(c){if(!c)return;
 var h=document.getElementById('home');
 if(h&&window.InnovaBloques&&Array.isArray(c.home)){h.innerHTML=InnovaBloques.render(c.home,{});var f=c.home.filter(function(b){return !b.oculto})[0];document.body.classList.toggle('hero-full',!!(f&&f.tipo==='carrusel'));grids();InnovaBloques.resenas(c.google_client_id||'')}
 aplicar(c);
}).catch(function(){})}
window.innovaGrids=function(){grids()};function sc(){document.body.classList.toggle('scrolled',scrollY>40)}addEventListener('scroll',sc,{passive:true});sc();window.innovaAplicar=aplicar;
badge();contenido();grids();pdp();cart();
})();
