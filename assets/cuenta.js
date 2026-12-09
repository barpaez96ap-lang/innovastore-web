// Mi cuenta (clientes) y solicitud de vendedores. Sin dependencias.
(function () {
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmt(c) { return '$' + Math.round((c || 0) / 100).toLocaleString('es-CO'); }
  function api(a, body) {
    return fetch('/api/cuenta.php?a=' + a, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body), credentials: 'same-origin' } : { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }
  function datos(f) { var o = {}; new FormData(f).forEach(function (v, k) { o[k] = String(v); }); f.querySelectorAll('input[type=checkbox]').forEach(function (c) { o[c.name] = c.checked; }); return o; }
  function campo(n, l, t, a, v) { return '<label>' + l + '<input name="' + n + '" type="' + (t || 'text') + '" ' + (a || '') + ' value="' + esc(v || '') + '"></label>'; }
  var LEGAL = 'Acepto los <a href="/legal/terminos-y-condiciones.pdf" target="_blank" rel="noopener">términos y condiciones</a> y autorizo el tratamiento de mis datos según la <a href="/legal/politica-proteccion-datos.pdf" target="_blank" rel="noopener">política de protección de datos</a>.';
  var ESTADOS = { pendiente: 'Pendiente de pago', pagado: 'Pagado', enviado: 'Enviado', entregado: 'Entregado', anulado: 'Anulado', rechazado: 'Pago rechazado', error: 'Error en el pago' };

  var box = document.getElementById('cuenta');
  if (box) {
    var q = new URLSearchParams(location.search);
    if (q.get('restablecer')) {
      box.innerHTML = '<form class="cta-f" id="f-res"><h2>Crea una contraseña nueva</h2>' + campo('clave', 'Contraseña nueva (mínimo 8 caracteres)', 'password', 'autocomplete="new-password" minlength="8" required') + '<button class="btn b-hogar">Guardar contraseña</button><p class="msg" role="status"></p></form>';
      box.querySelector('form').addEventListener('submit', function (e) {
        e.preventDefault(); var f = e.target, m = f.querySelector('.msg');
        api('restablecer', { c: q.get('c'), token: q.get('restablecer'), clave: f.clave.value }).then(function (j) { if (j.ok) location.href = '/cuenta/'; else m.textContent = j.error || 'No se pudo.'; });
      });
    } else api('yo').then(function (j) { j.cliente ? panel(j.cliente) : acceso(); });
  }

  function acceso(modo) {
    modo = modo || 'entrar';
    var t = modo === 'entrar' ? '<h2>Entra a tu cuenta</h2>' + campo('correo', 'Correo', 'email', 'autocomplete="email" required') + campo('clave', 'Contraseña', 'password', 'autocomplete="current-password" required') + '<button class="btn b-hogar">Entrar</button><p class="cta-alt"><a href="#" data-modo="olvido">¿Olvidaste tu contraseña?</a></p><p class="cta-alt">¿No tienes cuenta? <a href="#" data-modo="registro">Créala aquí</a></p>'
      : modo === 'registro' ? '<h2>Crea tu cuenta</h2>' + campo('nombre', 'Nombre completo', 'text', 'autocomplete="name" required') + campo('correo', 'Correo', 'email', 'autocomplete="email" required') + campo('clave', 'Contraseña (mínimo 8 caracteres)', 'password', 'autocomplete="new-password" minlength="8" required') + campo('nacimiento', 'Fecha de cumpleaños (opcional, para enviarte un regalo ese mes)', 'date', 'autocomplete="bday" min="1920-01-01" max="' + new Date().toISOString().slice(0, 10) + '"') + '<label class="acepto"><input type="checkbox" name="acepto" required> ' + LEGAL + '</label><button class="btn b-hogar">Crear cuenta</button><p class="cta-alt">¿Ya tienes cuenta? <a href="#" data-modo="entrar">Entra</a></p>'
      : '<h2>Recupera tu contraseña</h2><p>Te enviamos un enlace a tu correo para crear una nueva.</p>' + campo('correo', 'Correo', 'email', 'autocomplete="email" required') + '<button class="btn b-hogar">Enviar enlace</button><p class="cta-alt"><a href="#" data-modo="entrar">Volver</a></p>';
    box.innerHTML = '<div class="cta-wrap"><form class="cta-f" data-form="' + modo + '">' + t + '<p class="msg" role="status"></p></form><div class="cta-ben"><h3>Con tu cuenta puedes</h3><ul><li>Ver tus pedidos y en qué estado van</li><li>Consultar la guía de envío</li><li>Comprar más rápido con tus datos guardados</li></ul><div class="cta-vende"><h3>¿Tienes un negocio?</h3><p>Publica tus productos en Innova Store y vende en toda Colombia.</p><a class="btn b-hogar" href="/vender/">Vende con nosotros</a></div></div></div>';
    var f = box.querySelector('form');
    box.querySelectorAll('[data-modo]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); acceso(a.getAttribute('data-modo')); }); });
    f.addEventListener('submit', function (e) {
      e.preventDefault(); var m = f.querySelector('.msg'); m.textContent = 'Un momento…';
      api(modo, datos(f)).then(function (j) {
        if (modo === 'olvido') { m.textContent = 'Si el correo está registrado, te llegará el enlace en unos minutos. Revisa también la carpeta de spam.'; return; }
        if (j.ok) { var v = new URLSearchParams(location.search).get('volver'); if (v === 'carrito') location.href = '/carrito/'; else panel(j.cliente); }
        else m.textContent = j.error || 'No se pudo.';
      });
    });
  }

  function panel(c) {
    var d = c.datos || {};
    box.innerHTML = '<div class="cta-head"><div><h2>Hola, ' + esc((d.nombre || c.correo).split(' ')[0]) + '</h2><p>' + esc(c.correo) + '</p></div><button class="btn b-dark" id="salir">Cerrar sesión</button></div>' +
      '<h3>Mis pedidos</h3><div id="mis-ped"><p>Cargando…</p></div>' +
      (d.nacimiento ? '' : '<p class="cta-cumple">🎁 Agrega tu fecha de cumpleaños en <strong>Mis datos</strong> y recibe un regalo ese mes.</p>') + '<details class="cta-det"><summary>Mis datos de entrega</summary><form class="cta-f" id="f-datos"><div class="chk-g">' + campo('nombre', 'Nombre completo', 'text', 'autocomplete="name"', d.nombre) + campo('documento', 'Cédula o NIT', 'text', '', d.documento) + campo('telefono', 'Celular', 'tel', 'autocomplete="tel"', d.telefono) + campo('ciudad', 'Ciudad', 'text', 'autocomplete="address-level2"', d.ciudad) + campo('nacimiento', 'Fecha de cumpleaños', 'date', 'autocomplete="bday"', d.nacimiento) + '</div>' + campo('direccion', 'Dirección', 'text', 'autocomplete="street-address"', d.direccion) +
      '<p class="hint-env">Para cambiar la contraseña, llena estos dos campos:</p><div class="chk-g">' + campo('clave_actual', 'Contraseña actual', 'password', 'autocomplete="current-password"') + campo('clave_nueva', 'Contraseña nueva', 'password', 'autocomplete="new-password" minlength="8"') + '</div><button class="btn b-hogar">Guardar</button><p class="msg" role="status"></p></form></details>' +
      '<details class="cta-det"><summary>Borrar mi cuenta</summary><form class="cta-f" id="f-borrar"><p>Se borran tu cuenta y tus datos guardados. Los pedidos que ya hiciste se conservan en nuestros registros.</p>' + campo('clave', 'Escribe tu contraseña para confirmar', 'password', 'required') + '<button class="btn b-eq">Borrar mi cuenta</button><p class="msg" role="status"></p></form></details>';
    document.getElementById('salir').onclick = function () { api('salir', {}).then(function () { acceso(); }); };
    box.querySelector('#f-datos').addEventListener('submit', function (e) { e.preventDefault(); var m = e.target.querySelector('.msg'); api('guardar', datos(e.target)).then(function (j) { m.textContent = j.ok ? 'Datos guardados.' : (j.error || 'No se pudo.'); if (j.ok) { e.target.clave_actual.value = ''; e.target.clave_nueva.value = ''; } }); });
    box.querySelector('#f-borrar').addEventListener('submit', function (e) { e.preventDefault(); if (!confirm('¿Seguro que quieres borrar tu cuenta?')) return; var m = e.target.querySelector('.msg'); api('borrar', datos(e.target)).then(function (j) { if (j.ok) acceso(); else m.textContent = j.error || 'No se pudo.'; }); });
    api('pedidos').then(function (j) {
      var l = j.pedidos || [], el = document.getElementById('mis-ped');
      if (!l.length) { el.innerHTML = '<p>Aún no tienes pedidos. <a href="/">Ver productos</a></p>'; return; }
      el.innerHTML = l.map(function (o) {
        return '<article class="ped"><div class="ped-top"><strong>' + esc(o.ref) + '</strong><span class="tag t-' + esc(o.estado) + '">' + esc(ESTADOS[o.estado] || o.estado) + '</span></div><p>' + o.items.map(function (i) { return esc(i.cant + ' × ' + i.titulo); }).join('<br>') + '</p><p class="hint-env">' + new Date(o.fecha).toLocaleDateString('es-CO', { day: 'numeric', month: 'long', year: 'numeric' }) + ' · ' + esc(o.metodo) + ' · <strong>' + fmt(o.total) + '</strong>' + (o.guia ? '<br>Guía de envío: <strong>' + esc(o.guia) + '</strong>' : '') + '</p></article>';
      }).join('');
    });
  }

  // Formulario de vendedores
  var fv = document.getElementById('f-vender');
  if (fv) fv.addEventListener('submit', function (e) {
    e.preventDefault(); var m = fv.querySelector('.msg'), b = fv.querySelector('button'); b.disabled = true; m.textContent = 'Enviando…';
    fetch('/api/vendedor.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(datos(fv)) }).then(function (r) { return r.json(); }).then(function (j) {
      if (j.ok) fv.innerHTML = '<div class="empty"><h2>¡Recibimos tu solicitud!</h2><p>Te contactaremos por WhatsApp o correo para conocer tus productos.</p></div>';
      else { m.textContent = j.error || 'No se pudo enviar.'; b.disabled = false; }
    }).catch(function () { m.textContent = 'No se pudo enviar. Escríbenos por WhatsApp.'; b.disabled = false; });
  });
})();
