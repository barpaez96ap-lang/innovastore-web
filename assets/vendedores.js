// Portal de vendedores: registro, entrada, estado de aprobación y datos.
(function () {
  var box = document.getElementById('portal'); if (!box) return;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(a, body, form) {
    var o = { method: 'POST', credentials: 'same-origin' };
    if (form) o.body = form; else if (body) { o.headers = { 'Content-Type': 'application/json' }; o.body = JSON.stringify(body); } else o = { credentials: 'same-origin', cache: 'no-store' };
    return fetch('/api/vendedores.php?a=' + a, o).then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }
  function c(n, l, t, a, v, full) { return '<label' + (full ? ' class="full"' : '') + '>' + l + '<input name="' + n + '" type="' + (t || 'text') + '" ' + (a || '') + ' value="' + esc(v || '') + '"></label>'; }
  function sel(n, l, ops, v) { return '<label>' + l + '<select name="' + n + '">' + ops.map(function (o) { return '<option' + (o === v ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select></label>'; }
  var BANCOS = ['Bancolombia', 'Nequi', 'Daviplata', 'Banco de Bogotá', 'Davivienda', 'BBVA', 'Banco de Occidente', 'Banco Popular', 'Banco AV Villas', 'Banco Caja Social', 'Scotiabank Colpatria', 'Itaú', 'Banco Agrario', 'Banco Falabella', 'Nu', 'Lulo Bank', 'Otro'];
  function campos(d, nuevo) {
    d = d || {};
    return '<h3>Tu negocio</h3><div class="chk-g">' + c('empresa', 'Nombre de la empresa o tienda', 'text', 'required', d.empresa) + sel('tipo', 'Tipo', ['Empresa (persona jurídica)', 'Persona natural'], d.tipo) +
      c('nit', 'NIT (si eres empresa)', 'text', '', d.nit) + c('documento', 'Cédula del responsable', 'text', '', d.documento) +
      c('contacto', 'Nombre del responsable', 'text', 'autocomplete="name" required', d.contacto) + c('telefono', 'Celular / WhatsApp', 'tel', 'autocomplete="tel" required', d.telefono) +
      c('ciudad', 'Ciudad desde donde despachas', 'text', 'required', d.ciudad) + c('direccion', 'Dirección de despacho', 'text', '', d.direccion) +
      sel('categoria', 'Categoría principal', ['Repuestos', 'Hogar', 'Equipos', 'Otra'], d.categoria) + c('web', 'Página web o redes (opcional)', 'text', 'placeholder="https://"', d.web) + '</div>' +
      '<label>Cuéntanos qué vendes<textarea name="descripcion" rows="3" placeholder="Marcas, tipo de productos, si son originales o genéricos…">' + esc(d.descripcion || '') + '</textarea></label>' +
      '<h3>¿Dónde te pagamos?</h3><div class="chk-g">' + sel('banco', 'Banco', BANCOS, d.banco) + sel('tipo_cuenta', 'Tipo de cuenta', ['Ahorros', 'Corriente', 'Depósito electrónico'], d.tipo_cuenta) +
      c('cuenta', 'Número de cuenta' + (d.cuenta ? ' (guardada: ' + esc(d.cuenta) + '; déjalo vacío para no cambiarla)' : ''), 'text', 'inputmode="numeric" autocomplete="off"') + c('titular', 'Titular de la cuenta', 'text', '', d.titular) + '</div>' +
      '<label>RUT (PDF o foto, opcional' + (nuevo ? ' — puedes subirlo después' : '') + ')<input name="rut" type="file" accept="application/pdf,image/jpeg,image/png"></label>';
  }
  var q = new URLSearchParams(location.search);
  if (q.get('restablecer')) {
    box.innerHTML = '<form class="cta-f" style="max-width:480px"><h2>Crea una contraseña nueva</h2>' + c('clave', 'Contraseña nueva (mínimo 8 caracteres)', 'password', 'minlength="8" required') + '<button class="btn b-hogar">Guardar</button><p class="msg" role="status"></p></form>';
    box.querySelector('form').onsubmit = function (e) { e.preventDefault(); var m = e.target.querySelector('.msg'); api('restablecer', { c: q.get('c'), token: q.get('restablecer'), clave: e.target.clave.value }).then(function (j) { if (j.ok) location.href = '/vendedores/'; else m.textContent = j.error || 'No se pudo.'; }); };
    return;
  }
  api('yo').then(function (j) { j.vendedor ? panel(j.vendedor) : acceso(q.get('registro') ? 'registro' : 'entrar', j.comision); });

  function acceso(modo, com) {
    var html;
    if (modo === 'registro') html = '<form class="cta-f" id="f-reg" enctype="multipart/form-data"><h2>Crea tu cuenta de vendedor</h2><p class="hint-env">Revisamos cada registro antes de activarlo. Te avisamos por correo.</p>' + campos({}, true) +
      '<h3>Acceso</h3><div class="chk-g">' + c('correo', 'Correo', 'email', 'autocomplete="email" required') + c('clave', 'Contraseña (mínimo 8 caracteres)', 'password', 'autocomplete="new-password" minlength="8" required') + '</div>' +
      '<label class="acepto"><input type="checkbox" name="acepto" value="1" required> Acepto el <a href="/legal/contrato-vendedores/" target="_blank" rel="noopener">contrato de vendedores</a> (comisión del ' + (com || 10) + '% por venta) y autorizo el tratamiento de mis datos según la <a href="/legal/politica-proteccion-datos.pdf" target="_blank" rel="noopener">política de protección de datos</a>.</label>' +
      '<button class="btn b-hogar">Crear cuenta de vendedor</button><p class="msg" role="status"></p><p class="cta-alt">¿Ya tienes cuenta? <a href="#" data-m="entrar">Entra</a></p></form>';
    else if (modo === 'olvido') html = '<form class="cta-f" style="max-width:480px"><h2>Recupera tu contraseña</h2>' + c('correo', 'Correo', 'email', 'required') + '<button class="btn b-hogar">Enviar enlace</button><p class="msg" role="status"></p><p class="cta-alt"><a href="#" data-m="entrar">Volver</a></p></form>';
    else html = '<div class="cta-wrap"><form class="cta-f"><h2>Entra a tu panel de vendedor</h2>' + c('correo', 'Correo', 'email', 'autocomplete="email" required') + c('clave', 'Contraseña', 'password', 'autocomplete="current-password" required') + '<button class="btn b-hogar">Entrar</button><p class="msg" role="status"></p><p class="cta-alt"><a href="#" data-m="olvido">¿Olvidaste tu contraseña?</a></p></form>' +
      '<div class="cta-ben"><h3>¿Aún no vendes con nosotros?</h3><ul><li>Publica tus productos tú mismo</li><li>Comisión de solo ' + (com || 10) + '% por venta</li><li>Despachas directo a tu cliente</li><li>Te pagamos el viernes siguiente a la entrega</li></ul><a class="btn b-hogar" href="#" data-m="registro">Registrarme como vendedor</a></div></div>';
    box.innerHTML = html;
    box.querySelectorAll('[data-m]').forEach(function (a) { a.onclick = function (e) { e.preventDefault(); acceso(a.getAttribute('data-m'), com); }; });
    var f = box.querySelector('form'), m = f.querySelector('.msg');
    f.onsubmit = function (e) {
      e.preventDefault(); m.textContent = 'Un momento…'; var b = f.querySelector('button'); b.disabled = true;
      var p = modo === 'registro' ? api('registro', null, new FormData(f)) : api(modo, { correo: f.correo.value, clave: f.clave ? f.clave.value : '' });
      p.then(function (j) {
        b.disabled = false;
        if (modo === 'olvido') { m.textContent = 'Si el correo está registrado, te llegará el enlace en unos minutos.'; return; }
        if (j.ok) { scrollTo(0, 0); panel(j.vendedor); } else m.textContent = j.error || 'No se pudo.';
      }).catch(function () { b.disabled = false; m.textContent = 'No se pudo conectar. Intenta de nuevo.'; });
    };
  }

  function panel(v) {
    var d = v.datos || {};
    var EST = {
      pendiente: ['t-pendiente', 'En revisión', 'Estamos revisando tu registro. Te avisamos por correo cuando esté aprobado (normalmente en 1 o 2 días hábiles).'],
      aprobado: ['t-aprobado', 'Aprobado', '¡Tu cuenta está activa! Muy pronto podrás publicar tus productos desde aquí.'],
      rechazado: ['t-rechazado', 'Por corregir', 'Revisamos tu registro y hay algo por corregir' + (v.motivo ? ': ' + v.motivo : '.') + ' Actualiza tus datos abajo y lo revisamos de nuevo.'],
      suspendido: ['t-suspendido', 'Suspendido', 'Tu cuenta está suspendida' + (v.motivo ? ': ' + v.motivo : '.') + ' Escríbenos por WhatsApp.']
    }[v.estado] || ['', v.estado, ''];
    box.innerHTML = '<div class="cta-head"><div><h2>' + esc(d.empresa) + '</h2><p>' + esc(v.correo) + '</p></div><button class="btn b-dark" id="salir">Cerrar sesión</button></div>' +
      '<div class="v-estado"><span class="tag ' + EST[0] + '">' + EST[1] + '</span><p>' + esc(EST[2]) + '</p>' + (v.rut ? '' : '<p class="hint-env">📄 Aún no has subido tu RUT. Súbelo en "Mis datos" para agilizar la aprobación.</p>') + '</div>' +
      '<div class="v-grid"><div class="v-card"><h3>Mis productos</h3><p class="hint-env">' + (v.estado === 'aprobado' ? 'La publicación de productos se habilita en la próxima actualización del portal.' : 'Podrás publicar productos cuando tu cuenta esté aprobada.') + '</p></div>' +
      '<div class="v-card"><h3>Cómo funciona</h3><ol><li>Publicas tus productos y los revisamos.</li><li>Cuando alguien compra, te avisamos por correo.</li><li>Despachas al cliente y subes la guía.</li><li>Te pagamos el viernes siguiente a la entrega, menos el 10%.</li></ol></div></div>' +
      '<details class="cta-det"' + (v.estado === 'rechazado' ? ' open' : '') + '><summary>Mis datos</summary><form class="cta-f" id="f-datos">' + campos(d) + '<button class="btn b-hogar">Guardar cambios</button><p class="msg" role="status"></p></form></details>';
    document.getElementById('salir').onclick = function () { api('salir', {}).then(function () { acceso('entrar'); }); };
    var f = document.getElementById('f-datos');
    f.onsubmit = function (e) { e.preventDefault(); var m = f.querySelector('.msg'); m.textContent = 'Guardando…'; api('guardar', null, new FormData(f)).then(function (j) { if (j.ok) { panel(j.vendedor); } else m.textContent = j.error || 'No se pudo.'; }); };
  }
})();
