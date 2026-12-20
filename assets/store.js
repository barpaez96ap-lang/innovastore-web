(function(){
var API='https://api-ecommerce.hostinger.com/v2', CH='scha_01M93JF3NJQ4BVE4KZ55FZRFFR';
var KEY='innova_cart';
function load(){try{return JSON.parse(localStorage.getItem(KEY))||[]}catch(e){return []}}
function save(c){try{localStorage.setItem(KEY,JSON.stringify(c))}catch(e){}; badge();seguir(c)}
var SEG=null;function cid(){try{var k=localStorage.getItem('innova_cid');if(!k){k=Math.random().toString(36).slice(2)+Date.now().toString(36);localStorage.setItem('innova_cid',k)}return k}catch(e){return ''}}
function seguir(c){clearTimeout(SEG);SEG=setTimeout(function(){var id=cid();if(!id)return;try{fetch('/api/carrito.php',{method:'POST',headers:{'Content-Type':'application/json'},keepalive:true,credentials:'same-origin',body:JSON.stringify({id:id,items:c})})}catch(e){}},1500)}
function badge(){var n=load().reduce(function(a,i){return a+i.q},0);document.querySelectorAll('[data-cart-count]').forEach(function(e){e.textContent=n;if(e.classList.contains('badge'))e.hidden=!n})}
function eff(v){var p=(v&&v.prices&&v.prices[0])||{};return p.sale_amount||p.amount||0}
function fmt(a){return '$'+Math.round(a/100).toLocaleString('es-CO')}
var cache=null;
function all(){if(cache)return cache;cache=fetch(API+'/channels/'+CH+'/products?limit=200').then(function(r){return r.json()}).then(function(j){var m={};(j.data||[]).forEach(function(p){m[p.slug||p.url_handle]=p});return m});return cache}
function img(p){return p.thumbnail||(p.images&&p.images[0]&&p.images[0].url)||''}
function card(p,btn){var v=p.variants&&p.variants[0];var href='/producto/'+(p.slug||p.url_handle)+'/';
 return '<div class="card"><a class="ph" href="'+href+'">'+(img(p)?'<img src="'+esc(img(p))+'" alt="'+esc(p.title)+'" loading="lazy" decoding="async" width="300" height="180">':'')+'</a>'+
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
 document.getElementById('price').textContent=v?fmt(eff(v)):'';var main=document.getElementById('gal');var ims=(p.images||[]).map(function(i){return i.url});if(!ims.length&&p.thumbnail)ims=[p.thumbnail];if(ims[0])main.innerHTML='<img id="gal-img" src="'+esc(ims[0])+'" alt="'+esc(p.title)+'" fetchpriority="high">';try{var ld=document.getElementById('ld-product');if(ld){var j=JSON.parse(ld.textContent);if(ims.length)j.image=ims.slice(0,6);if(v){j.offers.price=String(Math.round(eff(v)/100));j.offers.availability='https://schema.org/'+(p.is_available?'InStock':'OutOfStock')}ld.textContent=JSON.stringify(j)}}catch(er){}
 document.getElementById('thumbs').innerHTML=ims.length>1?ims.map(function(u){return '<button type="button" style="background-image:url(\''+u+'\')" data-img="'+u+'" aria-label="Ver foto"></button>'}).join(''):'';
 var b=document.getElementById('buy');if(p.is_available&&v){b.setAttribute('data-add',v.id);b.disabled=false}else{b.textContent='Agotado';b.disabled=true}})}
document.addEventListener('click',function(e){var t=e.target.closest('[data-img]');if(t){var gi=document.getElementById('gal-img');if(gi)gi.src=t.getAttribute('data-img')}});
function cart(){var el=document.getElementById('cart');if(!el)return;var c=load();if(!c.length){el.innerHTML='<div class="empty"><p>Tu carrito está vacío.</p><p><a class="btn b-hogar" href="/">Seguir comprando</a></p></div>';return}
 all().then(function(m){var byV={};Object.keys(m).forEach(function(k){(m[k].variants||[]).forEach(function(v){byV[v.id]={p:m[k],v:v}})});var tot=0;
 var rows=c.filter(function(i){return byV[i.v]}).map(function(i){var x=byV[i.v];var sub=eff(x.v)*i.q;tot+=sub;return '<tr><td><div class="cart-img" style="background-image:url(\''+img(x.p)+'\')"></div></td><td><a href="/producto/'+x.p.slug+'/">'+esc(x.p.title)+'</a></td><td><label class="sr" for="q'+i.v+'">Cantidad</label><input id="q'+i.v+'" type="number" min="1" value="'+i.q+'" data-qty="'+i.v+'" style="width:70px;height:40px;padding:0 8px;border:1px solid #CFCCC4;border-radius:8px;font:inherit"></td><td>'+fmt(sub)+'</td><td><button class="btn b-dark" style="height:40px" data-rm="'+i.v+'">Quitar</button></td></tr>'}).join('');
 el.innerHTML='<table class="cart"><thead><tr><th></th><th>Producto</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead><tbody>'+rows+'</tbody></table><p class="total">Total: '+fmt(tot)+' <span style="font-size:14px;font-weight:600;color:#4A4F55">+ envío (se paga al recibir)</span></p><button class="btn b-hogar" id="pay">Ir a pagar</button><div id="chkbox"></div>';pagos().then(function(m){var b=document.getElementById('chkbox');if(!b)return;b.innerHTML=chkHtml(m);fetch('/api/cuenta.php?a=yo',{cache:'no-store',credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){var f=document.getElementById('chk');if(!f)return;if(j.cliente){var d=j.cliente.datos||{};d.correo=j.cliente.correo;Object.keys(d).forEach(function(k){if(f[k]&&!f[k].value)f[k].value=d[k]||''})}else{var p=document.createElement('p');p.className='hint-env';p.innerHTML='¿Ya tienes cuenta? <a href="/cuenta/?volver=carrito">Entra</a> para usar tus datos guardados y seguir tu pedido.';f.insertBefore(p,f.children[1])}}).catch(function(){})})})}
document.addEventListener('change',function(e){var q=e.target.getAttribute&&e.target.getAttribute('data-qty');if(!q)return;var c=load();c.forEach(function(i){if(i.v===q)i.q=Math.max(1,parseInt(e.target.value)||1)});save(c);cart()});
document.addEventListener('click',function(e){var r=e.target.closest('[data-rm]');if(r){save(load().filter(function(i){return i.v!==r.getAttribute('data-rm')}));cart();return}
 if(e.target.id==='pay'){var f=document.getElementById('chk');if(f){f.hidden=false;e.target.hidden=true;f.scrollIntoView({behavior:'smooth'});var n=f.querySelector('input');if(n)n.focus()}}
 var mb=e.target.closest('[data-metodo]');if(mb){pedir(mb.getAttribute('data-metodo'),mb)}});
var PAG=null;function pagos(){if(!PAG)PAG=fetch('/api/pagos.php',{cache:'no-store'}).then(function(r){return r.json()}).catch(function(){return{metodos:{whatsapp:true}}});return PAG}
function chkHtml(m){var M=m.metodos||{};var b='';
 if(M.wompi)b+='<button type="button" class="pm" data-metodo="wompi"><strong>Tarjeta, PSE o Nequi</strong><small>Pago seguro con Wompi (Bancolombia)</small></button>';
 if(M.mercadopago)b+='<button type="button" class="pm" data-metodo="mercadopago"><strong>Mercado Pago</strong><small>Tarjetas, PSE y saldo Mercado Pago</small></button>';
 if(M.breb)b+='<button type="button" class="pm" data-metodo="breb"><strong>Bre-B (código QR)</strong><small>Paga desde la app de tu banco escaneando el QR</small></button>';
 if(M.nequi)b+='<button type="button" class="pm" data-metodo="nequi"><strong>Nequi directo</strong><small>Transfieres a nuestro Nequi y nos envías el comprobante</small></button>';
 b+='<button type="button" class="pm" data-metodo="whatsapp"><strong>Pedir por WhatsApp</strong><small>Te contactamos para coordinar el pago y el envío</small></button>';
 var fl=function(n,l,t,a){return '<label>'+l+'<input name="'+n+'" type="'+(t||'text')+'" '+(a||'')+'></label>'};
 return '<form id="chk" class="chk" hidden onsubmit="return false"><h2>Datos de entrega</h2><div class="chk-g">'+fl('nombre','Nombre completo','text','autocomplete="name" required')+fl('documento','Cédula o NIT (opcional)')+fl('telefono','Celular','tel','autocomplete="tel" required')+fl('correo','Correo','email','autocomplete="email" required')+fl('ciudad','Ciudad','text','autocomplete="address-level2" required')+fl('direccion','Dirección','text','autocomplete="street-address" required')+'</div><label>Notas (opcional)<input name="notas" placeholder="Barrio, apartamento, referencia"></label><div class="envio-box"><h2>Envío</h2><p><strong>El envío no está incluido en el precio y se paga al recibir</strong> (contra entrega del flete).</p><ul><li>Bogotá: <strong>$10.000</strong> aprox.</li><li>Otras ciudades: según la tarifa de la transportadora.</li></ul><p>¿Con qué transportadora prefieres que te enviemos?</p><div class="transp"><label><input type="radio" name="transportadora" value="Interrapidísimo" required> Interrapidísimo</label><label><input type="radio" name="transportadora" value="Servientrega"> Servientrega</label></div></div><label class="acepto"><input type="checkbox" name="acepto" required> Acepto los <a href="/legal/terminos-y-condiciones.pdf" target="_blank" rel="noopener">términos y condiciones</a> y autorizo el tratamiento de mis datos según la <a href="/legal/politica-proteccion-datos.pdf" target="_blank" rel="noopener">política de protección de datos</a>.</label><h2>¿Cómo quieres pagar?</h2><div class="pms">'+b+'</div><p class="msg" id="paymsg" role="status"></p></form>'}
function waNum(){var a=document.querySelector('[data-wa]');var m=a&&a.href.match(/wa\.me\/(\d+)/);return m?m[1]:'573115937468'}
function pedir(met,btn){var f=document.getElementById('chk');var msg=document.getElementById('paymsg');var cli={};new FormData(f).forEach(function(v,k){cli[k]=String(v)});
 if(!f.reportValidity())return;document.querySelectorAll('[data-metodo]').forEach(function(x){x.disabled=true});msg.textContent='Procesando tu pedido…';
 fetch('/api/pedido.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({metodo:met,cliente:cli,items:load(),carrito:cid()})}).then(function(r){return r.json()}).then(function(j){
  if(!j.ok)throw new Error(j.error||'');
  if(j.url){msg.textContent='Te llevamos al pago seguro…';location.href=j.url;return}
  var t='Hola, hice el pedido '+j.ref+' en la página.\n'+j.items.map(function(i){return '• '+i.cant+' × '+i.titulo}).join('\n')+'\nTotal: '+fmt(j.total)+' + envío (pago al recibir)\nTransportadora: '+(cli.transportadora||'')+'\nEntrega: '+cli.direccion+', '+cli.ciudad;
  if(met==='nequi')t+='\nVoy a pagar por Nequi, te envío el comprobante.';if(met==='breb')t+='\nVoy a pagar por Bre-B, te envío el comprobante.';
  var wa='https://wa.me/'+waNum()+'?text='+encodeURIComponent(t);save([]);badge();
  document.getElementById('cart').innerHTML='<div class="empty ok-ped"><h2>¡Pedido '+esc(j.ref)+' recibido!</h2>'+(met==='breb'?'<p>Abre la app de tu banco, entra a <strong>Bre-B</strong> y paga <strong>'+fmt(j.total)+'</strong>'+(j.breb.nombre?' a <strong>'+esc(j.breb.nombre)+'</strong>':'')+'.</p>'+(j.breb.qr?'<p><img class="qr-breb" src="'+esc(j.breb.qr)+'" alt="Código QR Bre-B de Innova Store"></p>':'')+(j.breb.llave?'<p>Llave Bre-B: <strong>'+esc(j.breb.llave)+'</strong></p>':'')+'<p>Luego envíanos el comprobante por WhatsApp. El envío lo pagas al recibir.</p>':met==='nequi'?'<p>Transfiere <strong>'+fmt(j.total)+'</strong> al Nequi <strong>'+esc(String(j.nequi).replace(/(\d{3})(\d{3})(\d{4})/,'$1 $2 $3'))+'</strong> y envíanos el comprobante por WhatsApp. El envío lo pagas al recibir.</p>':'<p>Envíanos el pedido por WhatsApp para confirmar el pago y el envío.</p>')+'<p><a class="btn b-hogar" href="'+wa+'" target="_blank" rel="noopener">Enviar por WhatsApp</a></p></div>';
 }).catch(function(er){msg.textContent=(er&&er.message)||'No pudimos crear el pedido. Escríbenos por WhatsApp.';document.querySelectorAll('[data-metodo]').forEach(function(x){x.disabled=false})})}
function resultado(){var el=document.getElementById('resultado');if(!el)return;var q=new URLSearchParams(location.search);var ref=q.get('ref');if(!ref){el.innerHTML='<p>No encontramos el pedido.</p>';return}
 fetch('/api/estado.php?'+q.toString(),{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){
  if(j.estado==='pagado'){save([]);badge();el.innerHTML='<h1>¡Pago recibido!</h1><p>Tu pedido <strong>'+esc(j.ref)+'</strong> está pagado. Te escribimos por WhatsApp para coordinar el envío.</p><p><a class="btn b-hogar" href="/">Seguir comprando</a></p>'}
  else if(j.estado==='pendiente'){el.innerHTML='<h1>Pago en proceso</h1><p>Tu pedido <strong>'+esc(j.ref)+'</strong> está esperando la confirmación del pago. Te avisaremos apenas se apruebe.</p><p><a class="btn b-hogar" href="/">Volver al inicio</a></p>'}
  else el.innerHTML='<h1>El pago no se completó</h1><p>Tus productos siguen en el carrito. Puedes intentar con otro medio de pago.</p><p><a class="btn b-hogar" href="/carrito/">Volver al carrito</a></p>'}).catch(function(){el.innerHTML='<p>No pudimos consultar el pago. Escríbenos por WhatsApp con tu número de pedido.</p>'})}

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
badge();contenido();grids();pdp();cart();resultado();
})();
