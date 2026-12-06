/* Editor visual del inicio de Innova Store */
(function () {
  var B = window.InnovaBloques, esc = B.esc;
  var CSRF = document.querySelector('meta[name=csrf]').content;
  var home = [], datos = {}, dirty = false, undo = [];
  var el = document.getElementById('home'), drawer = document.getElementById('drawer');
  var NOMBRES = { carrusel: 'Carrusel de banners', titular: 'Titular', puertas: 'Tarjetas de secciones', franja: 'Franja de mensajes', productos: 'Carrusel de productos', texto: 'Texto', imagen_texto: 'Imagen y texto', banner: 'Banner', boton: 'Botón', resenas: 'Recomendaciones' };
  var NUEVOS = {
    carrusel: { d: '3 banners que rotan', b: { tipo: 'carrusel', fondo: 'blanco', slides: [{ titulo: 'Banner 1', texto: 'Texto del banner', boton: 'Ver más', enlace: '/hogar/', color: 'verde', imagen: '' }, { titulo: 'Banner 2', texto: 'Texto del banner', boton: 'Ver más', enlace: '/repuestos/', color: 'azul', imagen: '' }, { titulo: 'Banner 3', texto: 'Texto del banner', boton: 'Ver más', enlace: '/equipos/', color: 'rojo', imagen: '' }] } },
    texto: { d: 'Título y párrafo', b: { tipo: 'texto', titulo: 'Nuevo título', texto: 'Escribe aquí tu texto.', alineacion: 'centro', fondo: 'blanco' } },
    imagen_texto: { d: 'Foto a un lado, texto al otro', b: { tipo: 'imagen_texto', titulo: 'Nuevo título', texto: 'Escribe aquí tu texto.', imagen: '', lado: 'izq', boton: 'Ver más', enlace: '/hogar/', color: 'verde', fondo: 'blanco' } },
    banner: { d: 'Imagen grande con texto encima', b: { tipo: 'banner', titulo: 'Oferta especial', texto: 'Cuenta aquí tu promoción.', imagen: '', altura: 'media', alineacion: 'izq', boton: 'Ver ofertas', enlace: '/hogar/', color: 'rojo', fondo: 'blanco' } },
    boton: { d: 'Un botón suelto', b: { tipo: 'boton', boton: 'Escríbenos por WhatsApp', enlace: 'whatsapp', color: 'verde', alineacion: 'centro', fondo: 'blanco' } },
    productos: { d: 'Carrusel de productos de una sección', b: { tipo: 'productos', titulo: 'Productos destacados', seccion: 'hogar', cantidad: 0, enlace_texto: 'Ver todo', marcas: '', ayuda: false, fondo: 'blanco' } },
    resenas: { d: 'Recomendaciones de clientes', b: { tipo: 'resenas', titulo: 'Lo que dicen nuestros clientes', fondo: 'blanco' } },
    titular: { d: 'Título grande', b: { tipo: 'titular', texto: 'Nuevo titular', alineacion: 'izq', fondo: 'blanco' } }
  };
  var LINKS = [['/hogar/', 'Sección Hogar'], ['/repuestos/', 'Sección Repuestos'], ['/equipos/', 'Sección Equipos'], ['/carrito/', 'Carrito'], ['whatsapp', 'Abrir WhatsApp'], ['otro', 'Otra dirección…']];
  var COLORES = [['verde', 'Verde'], ['azul', 'Azul'], ['rojo', 'Rojo'], ['negro', 'Negro']];
  var FONDOS = [['blanco', 'Blanco'], ['verde', 'Verde claro'], ['azul', 'Azul claro'], ['rojo', 'Rojo claro']];
  var ALS = [['izq', 'Izquierda'], ['centro', 'Centro'], ['der', 'Derecha']];

  function clone(x) { return JSON.parse(JSON.stringify(x)); }
  function snap() { undo.push(JSON.stringify(home)); if (undo.length > 60) undo.shift(); }
  function setDirty(v) { dirty = v; document.getElementById('b-save').disabled = !v; document.getElementById('st').textContent = v ? 'Cambios sin guardar' : 'Todo guardado'; }
  function toast(t, err) { var x = document.getElementById('toast'); x.textContent = t; x.className = 'ed-toast' + (err ? ' err' : ''); x.style.display = 'block'; clearTimeout(toast.t); toast.t = setTimeout(function () { x.style.display = 'none'; }, err ? 6000 : 3000); }
  function get(obj, path) { return path.split('.').reduce(function (o, k) { return o == null ? o : o[k]; }, obj); }
  function set(obj, path, v) { var ks = path.split('.'), o = obj; for (var i = 0; i < ks.length - 1; i++) o = o[ks[i]]; o[ks[ks.length - 1]] = v; }
  function opts(list, cur) { return list.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (o[0] === cur ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join(''); }

  function toolbar(b, i) {
    return '<div class="ed-tb" contenteditable="false"><span class="nm">' + esc(NOMBRES[b.tipo] || b.tipo) + '</span>' +
      '<button type="button" data-act="drag" draggable="true" title="Arrastrar para mover" aria-label="Arrastrar">⠿</button>' +
      '<button type="button" data-act="up" title="Subir" aria-label="Subir">↑</button><button type="button" data-act="down" title="Bajar" aria-label="Bajar">↓</button>' +
      '<button type="button" data-act="cfg">Ajustes</button>' +
      '<button type="button" data-act="hide">' + (b.oculto ? 'Mostrar' : 'Ocultar') + '</button>' +
      '<button type="button" data-act="dup" title="Duplicar">Duplicar</button>' +
      '<button type="button" data-act="del" title="Eliminar" aria-label="Eliminar">🗑</button></div>';
  }

  function render() {
    el.innerHTML = B.render(home, { edit: true, toolbar: toolbar });
    // botones "+ Agregar bloque" antes de cada sección y al final
    var secs = el.querySelectorAll('section.blk');
    function addBtn(at) { var d = document.createElement('div'); d.className = 'ed-add'; d.innerHTML = '<button type="button" data-add-at="' + at + '">+ Agregar bloque</button>'; return d; }
    secs.forEach(function (s, i) { el.insertBefore(addBtn(i), s); });
    el.appendChild(addBtn(home.length));
    if (!home.length) el.insertAdjacentHTML('afterbegin', '<p style="padding:40px;text-align:center">El inicio está vacío. Agrega un bloque.</p>');
    el.querySelectorAll('[data-e]').forEach(function (n) { if (!n.closest('[data-eb]')) { n.setAttribute('contenteditable', 'true'); n.setAttribute('spellcheck', 'true'); } });
    if (window.innovaGrids) window.innovaGrids();
    if (window.innovaAplicar) window.innovaAplicar(datos);
    B.resenas('');
  }

  // ---------- Textos ----------
  el.addEventListener('focusin', function (e) {
    var n = e.target.closest && e.target.closest('[data-e][contenteditable]'); if (!n) return;
    snap(); var ph = n.querySelector('.ph-txt'); if (ph) n.textContent = '';
  });
  el.addEventListener('input', function (e) {
    var n = e.target.closest('[data-e]'); if (!n) return;
    var i = +n.closest('[data-i]').getAttribute('data-i');
    set(home[i], n.getAttribute('data-e'), n.innerText.replace(/ /g, ' ').replace(/\n{3,}/g, '\n\n').trim());
    setDirty(true);
  });
  el.addEventListener('keydown', function (e) {
    var n = e.target.closest && e.target.closest('[data-e]');
    if (n && e.key === 'Enter' && !/(^|\.)texto$/.test(n.getAttribute('data-e'))) { e.preventDefault(); n.blur(); }
  });
  el.addEventListener('paste', function (e) {
    if (!e.target.closest('[data-e]')) return;
    e.preventDefault(); var t = (e.clipboardData || window.clipboardData).getData('text/plain');
    document.execCommand('insertText', false, t);
  });
  el.addEventListener('focusout', function (e) {
    var n = e.target.closest && e.target.closest('[data-e]'); if (!n) return;
    var i = +n.closest('[data-i]').getAttribute('data-i'); var v = get(home[i], n.getAttribute('data-e'));
    if (!String(v || '').trim()) n.innerHTML = '<span class="ph-txt">Escribe aquí</span>';
  });

  // ---------- Clics ----------
  var imgPath = null;
  el.addEventListener('click', function (e) {
    if (e.target.closest('[data-add]')) { e.preventDefault(); e.stopPropagation(); return; }
    var a = e.target.closest('a'); if (a) e.preventDefault();
    var add = e.target.closest('[data-add-at]'); if (add) { menuAgregar(+add.getAttribute('data-add-at'), add); return; }
    var act = e.target.closest('[data-act]');
    var sec = e.target.closest('[data-i]'); var i = sec ? +sec.getAttribute('data-i') : -1;
    if (act) { accion(act.getAttribute('data-act'), i); return; }
    if (e.target.closest('[data-e][contenteditable]')) return;
    var bt = e.target.closest('[data-eb]'); if (bt) { editarBoton(i, bt.getAttribute('data-eb'), bt); return; }
    var im = e.target.closest('[data-ei]'); if (im) { imgPath = [i, im.getAttribute('data-ei')]; document.getElementById('file').click(); }
  });
  document.getElementById('file').addEventListener('change', function () {
    var f = this.files[0]; this.value = ''; if (!f || !imgPath) return;
    if (f.size > 4 * 1024 * 1024) { toast('La imagen pesa más de 4 MB. Usa una más liviana.', true); return; }
    var fd = new FormData(); fd.append('csrf', CSRF); fd.append('imagen', f);
    toast('Subiendo imagen…');
    fetch('/admin/subir.php', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (d) { d._s = r.status; return d; }); })
      .then(function (d) {
        if (!d.ok) { toast(d.error || 'No se pudo subir la imagen.', true); return; }
        snap(); set(home[imgPath[0]], imgPath[1], d.url); setDirty(true); render(); toast('Imagen lista. Recuerda Guardar.');
      }).catch(function () { toast('No se pudo subir la imagen. Revisa tu conexión.', true); });
  });

  function accion(a, i) {
    if (i < 0) return;
    if (a === 'up' && i > 0) { snap(); home.splice(i - 1, 0, home.splice(i, 1)[0]); }
    else if (a === 'down' && i < home.length - 1) { snap(); home.splice(i + 1, 0, home.splice(i, 1)[0]); }
    else if (a === 'hide') { snap(); home[i].oculto = !home[i].oculto; }
    else if (a === 'dup') { snap(); var c = clone(home[i]); home.splice(i + 1, 0, c); }
    else if (a === 'del') { if (!confirm('¿Eliminar el bloque "' + (NOMBRES[home[i].tipo] || '') + '"? Puedes deshacerlo antes de guardar.')) return; snap(); home.splice(i, 1); }
    else if (a === 'cfg') { ajustes(i); return; }
    else return;
    setDirty(true); render(); cerrarDrawer();
  }

  // ---------- Arrastrar ----------
  var dragFrom = -1;
  el.addEventListener('dragstart', function (e) {
    var h = e.target.closest && e.target.closest('[data-act=drag]'); if (!h) return;
    dragFrom = +h.closest('[data-i]').getAttribute('data-i'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(dragFrom));
    try { e.dataTransfer.setDragImage(h.closest('[data-i]'), 20, 20); } catch (x) {}
  });
  function limpiarDrop() { el.querySelectorAll('.drop-antes,.drop-despues').forEach(function (s) { s.classList.remove('drop-antes', 'drop-despues'); }); }
  el.addEventListener('dragover', function (e) {
    if (dragFrom < 0) return; var s = e.target.closest('[data-i]'); if (!s) return; e.preventDefault(); limpiarDrop();
    var r = s.getBoundingClientRect(); s.classList.add(e.clientY < r.top + r.height / 2 ? 'drop-antes' : 'drop-despues');
  });
  el.addEventListener('drop', function (e) {
    if (dragFrom < 0) return; var s = e.target.closest('[data-i]'); if (!s) return; e.preventDefault();
    var to = +s.getAttribute('data-i'); if (s.classList.contains('drop-despues')) to++;
    limpiarDrop(); if (to === dragFrom || to === dragFrom + 1) { dragFrom = -1; return; }
    snap(); var b = home.splice(dragFrom, 1)[0]; if (to > dragFrom) to--; home.splice(to, 0, b); dragFrom = -1; setDirty(true); render();
  });
  el.addEventListener('dragend', function () { dragFrom = -1; limpiarDrop(); });

  // ---------- Ventanas ----------
  function pop(html, near) {
    cerrarPop(); var p = document.createElement('div'); p.className = 'ed-pop'; p.id = 'pop'; p.innerHTML = html; document.body.appendChild(p);
    var r = near ? near.getBoundingClientRect() : { left: innerWidth / 2 - 180, bottom: 120 };
    p.style.left = Math.max(12, Math.min(innerWidth - p.offsetWidth - 12, r.left)) + 'px';
    p.style.top = Math.max(76, Math.min(innerHeight - p.offsetHeight - 12, r.bottom + 8)) + 'px';
    var f = p.querySelector('input,select,button'); if (f) f.focus();
    return p;
  }
  function cerrarPop() { var p = document.getElementById('pop'); if (p) p.remove(); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrarPop(); cerrarDrawer(); } });
  document.addEventListener('mousedown', function (e) { var p = document.getElementById('pop'); if (p && !p.contains(e.target) && !e.target.closest('[data-eb],[data-add-at]')) cerrarPop(); });

  function linkFields(cur, pre) {
    var known = LINKS.some(function (l) { return l[0] === cur; });
    return '<label for="' + pre + 'l">A dónde lleva</label><select id="' + pre + 'l" data-link>' + opts(LINKS, known ? cur : 'otro') + '</select>' +
      '<div data-otro' + (known ? ' hidden' : '') + '><label for="' + pre + 'u">Dirección (empieza por / o https://)</label><input type="text" id="' + pre + 'u" value="' + esc(known ? '' : cur) + '" placeholder="https://"></div>';
  }
  function leerLink(root) {
    var s = root.querySelector('[data-link]').value; if (s !== 'otro') return s;
    var u = root.querySelector('[data-otro] input').value.trim(); return B.okLink(u) ? u : null;
  }
  document.addEventListener('change', function (e) {
    if (e.target.matches && e.target.matches('[data-link]')) { var o = e.target.parentNode.querySelector('[data-otro]'); if (o) o.hidden = e.target.value !== 'otro'; }
  });

  function editarBoton(i, base, near) {
    var b = base ? get(home[i], base.replace(/\.$/, '')) : home[i];
    var p = pop('<h3>Botón</h3><label for="bt-t">Texto</label><input type="text" id="bt-t" maxlength="80" value="' + esc(b.boton || '') + '">' + linkFields(b.enlace || '/', 'bt-') +
      '<label for="bt-c">Color</label><select id="bt-c">' + opts(COLORES, b.color || 'verde') + '</select>' +
      (base ? '' : '<p style="font-size:13px;color:#6B7075;margin:10px 0 0">Para quitar el botón, deja el texto vacío.</p>') +
      '<div class="row"><button type="button" class="no" data-x>Cancelar</button><button type="button" class="ok" data-ok>Aplicar</button></div>', near);
    p.querySelector('[data-x]').onclick = cerrarPop;
    p.querySelector('[data-ok]').onclick = function () {
      var l = leerLink(p); if (l === null) { toast('La dirección debe empezar por / o https://', true); return; }
      snap(); b.boton = p.querySelector('#bt-t').value.trim(); b.enlace = l; b.color = p.querySelector('#bt-c').value;
      cerrarPop(); setDirty(true); render();
    };
  }

  function menuAgregar(at, near) {
    var p = pop('<h3>Agregar bloque</h3><div class="ed-menu">' + Object.keys(NUEVOS).map(function (k) { return '<button type="button" data-nuevo="' + k + '"><b>' + esc(NOMBRES[k]) + '</b><small>' + esc(NUEVOS[k].d) + '</small></button>'; }).join('') + '</div>', near);
    p.addEventListener('click', function (e) {
      var n = e.target.closest('[data-nuevo]'); if (!n) return;
      snap(); home.splice(at, 0, clone(NUEVOS[n.getAttribute('data-nuevo')].b)); cerrarPop(); setDirty(true); render();
      var s = el.querySelector('[data-i="' + at + '"]'); if (s) s.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
  }

  // ---------- Ajustes del bloque ----------
  function sel(id, label, list, cur) { return '<label for="' + id + '">' + label + '</label><select id="' + id + '" data-k="' + id + '">' + opts(list, cur) + '</select>'; }
  function ajustes(i) {
    var b = home[i], h = '<button type="button" class="x" data-close aria-label="Cerrar">×</button><h3>' + esc(NOMBRES[b.tipo]) + '</h3>';
    h += sel('fondo', 'Color de fondo', FONDOS, b.fondo || 'blanco');
    if ('alineacion' in b) h += sel('alineacion', b.tipo === 'banner' ? 'Posición del texto' : 'Alineación', ALS, b.alineacion || 'izq');
    if (b.tipo === 'imagen_texto') h += sel('lado', 'Lado de la imagen', [['izq', 'Imagen a la izquierda'], ['der', 'Imagen a la derecha']], b.lado);
    if (b.tipo === 'banner') h += sel('altura', 'Altura', [['baja', 'Baja'], ['media', 'Media'], ['alta', 'Alta']], b.altura || 'media');
    if ('imagen' in b) h += '<label>Imagen</label><button type="button" class="mini" data-img="imagen">Cambiar imagen</button>';
    if (b.tipo === 'productos') {
      h += sel('seccion', 'Sección', [['hogar', 'Hogar'], ['repuestos', 'Repuestos'], ['equipos', 'Equipos']], b.seccion);
      h += sel('cantidad', 'Productos en el carrusel', [['0', 'Todos los de la sección'], ['8', '8'], ['12', '12']], String(b.cantidad || 0));
      h += '<label for="marcas">Botones de marcas (separadas por coma, vacío = sin botones)</label><input type="text" id="marcas" data-k="marcas" value="' + esc(b.marcas || '') + '">';
      h += '<label class="chk"><input type="checkbox" data-k="ayuda"' + (b.ayuda ? ' checked' : '') + '> Mostrar "¿No encuentras tu pieza? … WhatsApp"</label>';
    }
    if (b.tipo === 'puertas') (b.tarjetas || []).forEach(function (t, j) {
      h += '<div class="sub" data-card="' + j + '"><label>Tarjeta ' + (j + 1) + ': ' + esc(t.titulo) + '</label>' + linkFields(t.enlace || '/', 'c' + j) +
        '<label for="cc' + j + '">Color</label><select id="cc' + j + '" data-cc>' + opts(COLORES.slice(0, 3), t.color) + '</select>' +
        '<button type="button" class="mini" data-img="tarjetas.' + j + '.imagen">Cambiar imagen</button></div>';
    });
    if (b.tipo === 'carrusel') (b.slides || []).forEach(function (t, j) {
      h += '<div class="sub" data-slide="' + j + '"><label>Banner ' + (j + 1) + '</label>' + linkFields(t.enlace || '/', 's' + j) +
        '<label for="sc' + j + '">Color (si no tiene imagen)</label><select id="sc' + j + '" data-sc>' + opts(COLORES, t.color) + '</select>' +
        '<button type="button" class="mini" data-img="slides.' + j + '.imagen">' + (t.imagen ? 'Cambiar imagen' : 'Subir imagen completa') + '</button> ' + (t.imagen ? '<button type="button" class="mini" data-quitar="slides.' + j + '.imagen">Quitar imagen</button>' : '') +
        '<p style="font-size:12px;color:#6B7075;margin:6px 0 0">Tamaño ideal: 1600 × 500 px. Con imagen, el banner muestra solo la imagen de lado a lado.</p>' + (t.imagen ? '<label class="chk"><input type="checkbox" data-ct' + (t.con_texto ? ' checked' : '') + '> Mostrar texto y botón encima de la imagen</label>' : '') + '</div>';
    });
    if (b.tipo === 'franja') (b.items || []).forEach(function (t, j) {
      h += sel('it' + j, 'Mensaje ' + (j + 1), [['texto', 'Texto'], ['whatsapp', 'WhatsApp'], ['correo', 'Correo']], t.tipo);
    });
    h += '<p style="font-size:13px;color:#6B7075;margin-top:18px">Los cambios se ven al instante. Recuerda <b>Guardar</b> arriba.</p>';
    drawer.innerHTML = h; drawer.classList.add('on'); drawer.dataset.i = i;
  }
  function cerrarDrawer() { drawer.classList.remove('on'); }
  drawer.addEventListener('click', function (e) {
    if (e.target.closest('[data-close]')) { cerrarDrawer(); return; }
    var qu = e.target.closest('[data-quitar]'); if (qu) { var ii = +drawer.dataset.i; snap(); set(home[ii], qu.getAttribute('data-quitar'), ''); setDirty(true); render(); ajustes(ii); return; }
    var im = e.target.closest('[data-img]'); if (im) { imgPath = [+drawer.dataset.i, im.getAttribute('data-img')]; document.getElementById('file').click(); }
  });
  drawer.addEventListener('change', function (e) {
    var i = +drawer.dataset.i, b = home[i], t = e.target; snap();
    var k = t.getAttribute('data-k');
    if (k === 'ayuda') b.ayuda = t.checked;
    else if (k === 'cantidad') b.cantidad = +t.value;
    else if (k && /^it\d$/.test(k)) b.items[+k.slice(2)].tipo = t.value;
    else if (k) b[k] = t.value;
    var sl = t.closest('[data-slide]');
    if (sl) { var o = b.slides[+sl.getAttribute('data-slide')]; var l2 = leerLink(sl); if (l2 !== null) o.enlace = l2; o.color = sl.querySelector('[data-sc]').value; var ct = sl.querySelector('[data-ct]'); if (ct) o.con_texto = ct.checked; }
    var card = t.closest('[data-card]');
    if (card) { var c = b.tarjetas[+card.getAttribute('data-card')]; var l = leerLink(card); if (l !== null) c.enlace = l; c.color = card.querySelector('[data-cc]').value; }
    setDirty(true); render();
  });

  // ---------- Barra superior ----------
  document.getElementById('b-undo').onclick = function () { if (!undo.length) { toast('No hay nada que deshacer.'); return; } home = JSON.parse(undo.pop()); setDirty(true); render(); cerrarDrawer(); };
  document.getElementById('b-movil').onclick = function () { var m = el.classList.toggle('movil'); this.textContent = m ? '🖥 Vista computador' : '📱 Vista celular'; };
  document.getElementById('b-save').onclick = function () { guardar({ home: home }); };
  document.getElementById('b-rest').onclick = function () { if (confirm('¿Volver al diseño original del inicio? Se pierden los cambios del editor (el contacto y el pie de página no cambian).')) guardar({ restaurar: true }); };
  function guardar(body) {
    var btn = document.getElementById('b-save'); btn.disabled = true; btn.textContent = 'Guardando…'; body.csrf = CSRF;
    fetch('/admin/guardar.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (d) { d._s = r.status; return d; }); })
      .then(function (d) {
        btn.textContent = 'Guardar';
        if (!d.ok) { btn.disabled = false; toast((d.error || 'No se pudo guardar.') + (d._s === 401 ? ' Abre el panel en otra pestaña, entra y vuelve a Guardar.' : ''), true); return; }
        home = d.home; undo = []; setDirty(false); render(); toast('Guardado. Ya se ve en la página.');
      }).catch(function () { btn.textContent = 'Guardar'; btn.disabled = false; toast('No se pudo guardar. Revisa tu conexión.', true); });
  }
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  fetch('/api/contenido.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (c) {
    datos = c; home = Array.isArray(c.home) ? c.home : []; setDirty(false); render();
  }).catch(function () { el.innerHTML = '<p style="padding:40px">No se pudo cargar el contenido. Recarga la página.</p>'; });
})();
