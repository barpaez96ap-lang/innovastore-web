/* Innova Store: dibuja el inicio a partir de bloques (lo usan la página y el editor). */
(function () {
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function okImg(u) { return typeof u === 'string' && /^(https:\/\/[^\s"'()<>\\]+|\/datos\/img\/[a-f0-9]{16}\.(jpg|png|webp))$/.test(u); }
  function okLink(u) { return typeof u === 'string' && /^(\/[^\s"'<>]*|https:\/\/[^\s"'<>]+|whatsapp)$/i.test(u); }
  var COL = { verde: 'hogar', azul: 'rep', rojo: 'eq', negro: 'dark' };
  var FONDO = { blanco: '', verde: 'bg-verde', azul: 'band-rep', rojo: 'band-eq' };
  var SECBTN = { hogar: 'b-hogar', repuestos: 'b-rep', equipos: 'b-eq' };
  var AL = { izq: '', centro: 'al-centro', der: 'al-der' };

  // ctx.edit: true en el editor (agrega marcas para editar y no navega)
  function E(ctx, path) { return ctx.edit ? ' data-e="' + esc(path) + '"' : ''; }
  function txt(ctx, path, val, ph) { return (ctx.edit && !String(val || '').trim()) ? '<span class="ph-txt">' + esc(ph || 'Escribe aquí') + '</span>' : esc(val); }
  function href(u) { return u === 'whatsapp' ? 'https://wa.me/' : (okLink(u) ? u : '#'); }
  function waAttr(u, msg) { return u === 'whatsapp' ? ' data-wa="' + esc(msg || '') + '" target="_blank" rel="noopener"' : (/^https:/i.test(u || '') ? ' target="_blank" rel="noopener"' : ''); }
  function btn(ctx, b, path, cls) {
    var c = 'btn b-' + (COL[b.color] || 'hogar');
    var t = '<span' + E(ctx, path + 'boton') + '>' + txt(ctx, path + 'boton', b.boton, 'Texto del botón') + '</span>';
    if (ctx.edit) return '<span class="' + c + ' ' + (cls || '') + '" data-eb="' + esc(path) + '">' + t + '</span>';
    return '<a class="' + c + ' ' + (cls || '') + '" href="' + esc(href(b.enlace)) + '"' + waAttr(b.enlace) + '>' + t + '</a>';
  }
  function img(ctx, url, path, cls, extra) {
    var st = okImg(url) ? ' style="background-image:url(&quot;' + esc(url) + '&quot;)"' : '';
    var empty = okImg(url) ? '' : (ctx.edit ? '<span class="ph-img">Clic para poner una imagen</span>' : '');
    return '<div class="' + cls + (okImg(url) ? '' : ' sin-img') + '"' + st + (ctx.edit ? ' data-ei="' + esc(path) + '"' : '') + (extra || '') + '>' + empty + '</div>';
  }

  var R = {
    carrusel: function (b, ctx) {
      var sl = (b.slides || []).slice(0, 3);
      var slides = sl.map(function (t, i) {
        var p = 'slides.' + i + '.', st = okImg(t.imagen) ? ' style="background-image:url(&quot;' + esc(t.imagen) + '&quot;)"' : '';
        var solo = okImg(t.imagen) && !t.con_texto;
        var cls = 'hero-slide c-' + (COL[t.color] ? t.color : 'verde') + (okImg(t.imagen) ? '' : ' sin-img') + (solo ? ' solo-img' : '');
        var inner = solo ? (ctx.edit ? '<span class="ph-img" style="opacity:0"></span>' : '<span class="sr">' + esc(t.titulo) + '</span>') : '<div class="hero-in"><h2' + E(ctx, p + 'titulo') + '>' + txt(ctx, p + 'titulo', t.titulo, 'Título del banner') + '</h2><p' + E(ctx, p + 'texto') + '>' + txt(ctx, p + 'texto', t.texto, 'Texto') + '</p>' +
          (ctx.edit ? btn(ctx, t, p) : (t.boton ? '<span class="btn">' + esc(t.boton) + '</span>' : '')) + '</div>';
        return ctx.edit ? '<div class="' + cls + '"' + st + ' data-ei="' + p + 'imagen">' + inner + '</div>'
          : '<a class="' + cls + '"' + st + ' href="' + esc(href(t.enlace)) + '"' + waAttr(t.enlace) + '>' + inner + '</a>';
      }).join('');
      return '<div class="hero-car" data-hero><div class="hero-track">' + slides + '</div>' +
        (sl.length > 1 ? '<button type="button" class="hero-nav prev" data-hero-go="-1" aria-label="Banner anterior">‹</button><button type="button" class="hero-nav next" data-hero-go="1" aria-label="Banner siguiente">›</button><div class="hero-dots">' + sl.map(function (x, i) { return '<button type="button" data-hero-to="' + i + '" aria-label="Banner ' + (i + 1) + '"' + (i ? '' : ' class="on"') + '></button>'; }).join('') + '</div>' : '') + '</div>';
    },
    titular: function (b, ctx) {
      return '<div class="wrap ' + (AL[b.alineacion] || '') + '"><h1 class="lead"' + E(ctx, 'texto') + '>' + txt(ctx, 'texto', b.texto, 'Titular') + '</h1></div>';
    },
    puertas: function (b, ctx) {
      var cards = (b.tarjetas || []).slice(0, 3).map(function (t, i) {
        var p = 'tarjetas.' + i + '.', c = COL[t.color] || 'hogar';
        var inner = '<p class="kick"' + E(ctx, p + 'etiqueta') + '>' + txt(ctx, p + 'etiqueta', t.etiqueta, 'ETIQUETA') + '</p>' +
          '<h2' + E(ctx, p + 'titulo') + '>' + txt(ctx, p + 'titulo', t.titulo, 'Título') + '</h2>' +
          '<p class="txt"' + E(ctx, p + 'texto') + '>' + txt(ctx, p + 'texto', t.texto, 'Texto') + '</p>' +
          img(ctx, t.imagen, p + 'imagen', 'art') +
          '<span class="door-cta">' + (ctx.edit ? btn(ctx, t, p) : '<span class="btn b-' + c + '">' + esc(t.boton) + '</span>') + '</span>';
        return ctx.edit ? '<div class="door d-' + c + '">' + inner + '</div>'
          : '<a class="door d-' + c + '" href="' + esc(href(t.enlace)) + '"' + waAttr(t.enlace) + '>' + inner + '</a>';
      }).join('');
      return '<div class="wrap"><div class="doors">' + cards + '</div></div>';
    },
    franja: function (b, ctx) {
      var it = (b.items || []).slice(0, 4).map(function (x, i) {
        var p = 'items.' + i + '.texto';
        if (x.tipo === 'whatsapp') return '<p><a href="https://wa.me/"' + (ctx.edit ? '' : ' data-wa="" target="_blank" rel="noopener"') + '><span' + E(ctx, p) + '>' + txt(ctx, p, x.texto, 'Texto') + '</span>: <span data-wa-num></span></a></p>';
        if (x.tipo === 'correo') return '<p><a href="mailto:" data-mail></a></p>';
        return '<p' + E(ctx, p) + '>' + txt(ctx, p, x.texto, 'Texto') + '</p>';
      }).join('');
      return '<div class="wrap"><div class="trust">' + it + '</div></div>';
    },
    productos: function (b, ctx) {
      var sec = SECBTN[b.seccion] ? b.seccion : 'hogar';
      var todos = (window.SECCIONES || {})[sec] || []; var slugs = [8, 12].indexOf(+b.cantidad) >= 0 ? todos.slice(0, +b.cantidad) : todos;
      var marcas = String(b.marcas || '').split(',').map(function (m) { return m.trim(); }).filter(Boolean);
      return '<div class="wrap block"><div class="head"><h2' + E(ctx, 'titulo') + '>' + txt(ctx, 'titulo', b.titulo, 'Título') + '</h2>' +
        '<a href="/' + sec + '/"' + E(ctx, 'enlace_texto') + '>' + txt(ctx, 'enlace_texto', b.enlace_texto, 'Ver todo') + '</a></div>' +
        (marcas.length ? '<div class="chips">' + marcas.map(function (m) { return '<a class="chip" href="/buscar/?q=' + encodeURIComponent(m) + '">' + esc(m) + '</a>'; }).join('') + '</div>' : '') +
        '<div class="carr"><button type="button" class="carr-btn" data-carr="-1" aria-label="Ver productos anteriores">‹</button>' +
        '<div class="grid" data-btn="' + SECBTN[sec] + '" data-grid="' + esc(slugs.join(',')) + '"><p>Cargando productos…</p></div>' +
        '<button type="button" class="carr-btn" data-carr="1" aria-label="Ver más productos">›</button></div>' +
        (b.ayuda ? '<p class="ayuda">¿No encuentras tu pieza? <a href="https://wa.me/" data-wa="Hola, busco un repuesto" target="_blank" rel="noopener">Mándanos una foto por WhatsApp</a> y te decimos cuál es.</p>' : '') +
        '</div>';
    },
    texto: function (b, ctx) {
      return '<div class="wrap txtblk ' + (AL[b.alineacion] || '') + '"><h2' + E(ctx, 'titulo') + '>' + txt(ctx, 'titulo', b.titulo, 'Título') + '</h2>' +
        '<p' + E(ctx, 'texto') + '>' + txt(ctx, 'texto', b.texto, 'Escribe el texto') + '</p></div>';
    },
    imagen_texto: function (b, ctx) {
      return '<div class="wrap"><div class="it ' + (b.lado === 'der' ? 'img-der' : '') + '">' + img(ctx, b.imagen, 'imagen', 'it-img') +
        '<div class="txtblk"><h2' + E(ctx, 'titulo') + '>' + txt(ctx, 'titulo', b.titulo, 'Título') + '</h2><p' + E(ctx, 'texto') + '>' + txt(ctx, 'texto', b.texto, 'Escribe el texto') + '</p>' +
        (b.boton || ctx.edit ? btn(ctx, b, '') : '') + '</div></div></div>';
    },
    banner: function (b, ctx) {
      var h = { baja: 'h-baja', media: '', alta: 'h-alta' }[b.altura] || '';
      return '<div class="wrap">' + img(ctx, b.imagen, 'imagen', 'banner ' + h + ' ' + (AL[b.alineacion] || '')) .replace(/<\/div>$/, '') +
        '<div class="banner-in"><h2' + E(ctx, 'titulo') + '>' + txt(ctx, 'titulo', b.titulo, 'Título del banner') + '</h2><p' + E(ctx, 'texto') + '>' + txt(ctx, 'texto', b.texto, 'Texto') + '</p>' +
        (b.boton || ctx.edit ? btn(ctx, b, '') : '') + '</div></div></div>';
    },
    boton: function (b, ctx) {
      return '<div class="wrap ' + (AL[b.alineacion] || 'al-centro') + '">' + btn(ctx, b, '') + '</div>';
    },
    resenas: function (b, ctx) {
      return '<div class="wrap block"><div class="head"><h2' + E(ctx, 'titulo') + '>' + txt(ctx, 'titulo', b.titulo, 'Título') + '</h2></div>' +
        '<div data-resenas' + (ctx.edit ? ' data-preview' : '') + '><p>Cargando recomendaciones…</p></div></div>';
    }
  };

  function render(blocks, ctx) {
    ctx = ctx || {};
    return (blocks || []).map(function (b, i) {
      if (!b || !R[b.tipo]) return '';
      if (b.oculto && !ctx.edit) return '';
      var inner = R[b.tipo](b, ctx);
      return '<section class="blk blk-' + b.tipo + ' ' + (FONDO[b.fondo] || '') + (b.oculto ? ' oculto' : '') + '" data-i="' + i + '">' +
        (ctx.edit && ctx.toolbar ? ctx.toolbar(b, i) : '') + inner + '</section>';
    }).join('');
  }

  // ---------- Recomendaciones ----------
  function stars(n) { var s = ''; for (var i = 1; i <= 5; i++) s += i <= n ? '★' : '☆'; return '<span class="stars" aria-label="' + n + ' de 5 estrellas">' + s + '</span>'; }
  function resenas(clientId) {
    var boxes = document.querySelectorAll('[data-resenas]');
    if (!boxes.length) return;
    var get = function (u, nc) { return fetch(u, nc ? { cache: 'no-store' } : {}).then(function (r) { return r.ok ? r.json() : {}; }).catch(function () { return {}; }); };
    Promise.all([get('/api/resenas.php', 1), get('/api/google-resenas.php')]).then(function (res) {
      var d = res[0] || {}, g = res[1] || {};
      var l = d.lista || [];
      var gh = '';
      if (g.activo) {
        var gl = g.lista || [];
        gh = '<div class="rs-g"><div class="rs-ghead"><span class="rs-glogo" aria-hidden="true">G</span><div><strong>' + esc(g.promedio) + '</strong> ' + stars(Math.round(g.promedio)) + '<br><small>' + esc(g.total) + ' reseñas en Google</small></div>' +
          '<span class="rs-gbtns">' + (okLink(g.maps) ? '<a class="btn b-dark" href="' + esc(g.maps) + '" target="_blank" rel="noopener">Ver en Google</a>' : '') +
          '<a class="btn b-hogar" href="' + esc(g.escribir) + '" target="_blank" rel="noopener">Escribe tu reseña</a></span></div>' +
          (gl.length ? '<div class="rs-grid">' + gl.map(function (x) {
            var av = okImg(x.foto) ? '<img class="rs-av" src="' + esc(x.foto) + '" alt="" referrerpolicy="no-referrer" loading="lazy">' : '<span class="rs-av" aria-hidden="true">' + esc((x.nombre || '?').charAt(0)) + '</span>';
            var nm = okLink(x.perfil) ? '<a href="' + esc(x.perfil) + '" target="_blank" rel="noopener">' + esc(x.nombre) + '</a>' : esc(x.nombre);
            return '<article class="rs-card">' + '<div class="rs-top">' + av + '<div><strong>' + nm + '</strong><br><small>' + esc(x.fecha) + ' · Google</small></div></div>' + stars(x.estrellas) + '<p>' + esc(x.texto) + '</p></article>';
          }).join('') + '</div>' : '') + '<p class="rs-attr">Reseñas publicadas en Google</p></div>';
      }
      var head = l.length ? '<p class="rs-avg">' + stars(Math.round(d.promedio)) + ' <strong>' + esc(d.promedio) + '</strong> de 5 · ' + l.length + ' recomendaci' + (l.length === 1 ? 'ón' : 'ones') + '</p>' : (g.activo ? '' : '<p class="rs-avg">Aún no hay recomendaciones. ¡Sé el primero!</p>');
      var cards = '<div class="rs-grid">' + l.map(function (x) {
        return '<article class="rs-card"><div class="rs-top"><span class="rs-av" aria-hidden="true">' + esc((x.nombre || '?').charAt(0)) + '</span><div><strong>' + esc(x.nombre) + '</strong><br><small>' + esc(x.fecha) + '</small></div></div>' + stars(x.estrellas) + '<p>' + esc(x.texto) + '</p></article>';
      }).join('') + '</div>';
      boxes.forEach(function (box) {
        var form = box.hasAttribute('data-preview') ? '<p class="rs-note">Aquí los clientes ven el botón para dejar su recomendación con Google.</p>' : formHtml(clientId);
        box.innerHTML = gh + head + (l.length ? cards : '') + form;
      });
      if (clientId && !document.querySelector('[data-preview]')) initForm(clientId);
    });
  }
  function formHtml(clientId) {
    if (!clientId) return '';
    return '<div class="rs-form"><h3>Deja tu recomendación</h3><div class="rs-pick" role="radiogroup" aria-label="Calificación">' +
      [1, 2, 3, 4, 5].map(function (n) { return '<button type="button" role="radio" aria-checked="false" data-star="' + n + '" aria-label="' + n + ' estrellas">★</button>'; }).join('') +
      '</div><label class="sr" for="rs-txt">Tu comentario</label><textarea id="rs-txt" rows="3" maxlength="600" placeholder="Cuéntanos cómo te fue con tu compra"></textarea>' +
      '<p class="rs-help">Para publicar, entra con tu cuenta de Google. Solo mostramos tu nombre y tu comentario, y lo revisamos antes de publicarlo.</p>' +
      '<div id="rs-google"></div><p class="msg" id="rs-msg" role="status"></p></div>';
  }
  var rating = 0;
  function initForm(clientId) {
    document.addEventListener('click', function (e) {
      var s = e.target.closest('[data-star]'); if (!s) return;
      rating = +s.getAttribute('data-star');
      document.querySelectorAll('[data-star]').forEach(function (b) { var on = +b.getAttribute('data-star') <= rating; b.classList.toggle('on', on); b.setAttribute('aria-checked', String(+b.getAttribute('data-star') === rating)); });
    });
    var sc = document.createElement('script'); sc.src = 'https://accounts.google.com/gsi/client'; sc.async = true;
    sc.onload = function () {
      if (!window.google || !google.accounts) return;
      google.accounts.id.initialize({ client_id: clientId, callback: enviar });
      var el = document.getElementById('rs-google');
      if (el) google.accounts.id.renderButton(el, { theme: 'outline', size: 'large', text: 'continue_with', locale: 'es' });
    };
    document.head.appendChild(sc);
  }
  function enviar(resp) {
    var msg = document.getElementById('rs-msg'), t = (document.getElementById('rs-txt') || {}).value || '';
    if (!rating) { msg.textContent = 'Elige de 1 a 5 estrellas y vuelve a dar clic en el botón de Google.'; return; }
    if (t.trim().length < 10) { msg.textContent = 'Escribe un comentario de al menos 10 caracteres y vuelve a dar clic en el botón de Google.'; return; }
    msg.textContent = 'Enviando…';
    fetch('/api/resenas.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ credential: resp.credential, estrellas: rating, texto: t }) })
      .then(function (r) { return r.json().catch(function () { return {}; }); })
      .then(function (d) { msg.textContent = d.ok ? '¡Gracias! Publicaremos tu recomendación cuando la revisemos.' : (d.error || 'No pudimos enviarla. Intenta de nuevo.'); if (d.ok) { var f = document.querySelector('.rs-form textarea'); if (f) f.value = ''; } })
      .catch(function () { msg.textContent = 'No pudimos enviarla. Intenta de nuevo.'; });
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-carr]'); if (!b) return;
    var g = b.parentNode.querySelector('.grid'); if (!g) return;
    var card = g.firstElementChild; var step = card ? card.getBoundingClientRect().width + 20 : g.clientWidth;
    g.scrollBy({ left: +b.getAttribute('data-carr') * step * (innerWidth < 560 ? 1 : 2), behavior: 'smooth' });
  });

  function heroGo(c, i) {
    var n = c.querySelectorAll('.hero-slide').length; if (!n) return; i = (i + n) % n; c._i = i;
    c.querySelector('.hero-track').style.transform = 'translateX(' + (-100 * i) + '%)';
    c.querySelectorAll('.hero-dots button').forEach(function (d, j) { d.classList.toggle('on', j === i); });
  }
  document.addEventListener('click', function (e) {
    var g = e.target.closest && e.target.closest('[data-hero-go],[data-hero-to]'); if (!g) return;
    e.preventDefault(); var c = g.closest('[data-hero]');
    heroGo(c, g.hasAttribute('data-hero-to') ? +g.getAttribute('data-hero-to') : (c._i || 0) + +g.getAttribute('data-hero-go')); c._t = Date.now();
  });
  setInterval(function () {
    if (window.INNOVA_EDITOR) return;
    document.querySelectorAll('[data-hero]').forEach(function (c) { if (c.matches(':hover') || Date.now() - (c._t || 0) < 8000) return; heroGo(c, (c._i || 0) + 1); });
  }, 5000);

  window.InnovaBloques = { render: render, resenas: resenas, okImg: okImg, okLink: okLink, esc: esc };
})();
