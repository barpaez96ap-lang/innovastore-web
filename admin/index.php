<?php
// Panel de Innova Store: acceso, contacto y pie de página, recomendaciones y contraseña.
// El inicio se edita en /admin/editor.php. Lo guardado vive en /datos (fuera de Git).
require __DIR__ . '/../lib/odoo.php';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
preparar_datos();
iniciar_sesion();

$DEF = defaults();
$FIELDS = [
  'whatsapp' => ['Número de WhatsApp (10 dígitos)', 'tel', 'Contacto'],
  'correo' => ['Correo', 'email', 'Contacto'],
  'pie_frase' => ['Frase debajo del logo', 'textarea', 'Pie de página'],
  'pie_envios' => ['Línea de envíos', 'text', 'Pie de página'],
  'pie_direccion' => ['Dirección', 'text', 'Pie de página'],
  'instagram' => ['Enlace de Instagram (vacío = no se muestra)', 'url', 'Pie de página'],
  'facebook' => ['Enlace de Facebook (vacío = no se muestra)', 'url', 'Pie de página'],
  'tiktok' => ['Enlace de TikTok (vacío = no se muestra)', 'url', 'Pie de página'],
  'youtube' => ['Enlace de YouTube (vacío = no se muestra)', 'url', 'Pie de página'],
  'pie_copy' => ['Línea final (©)', 'text', 'Pie de página'],
  'google_client_id' => ['ID de cliente de Google (termina en .apps.googleusercontent.com)', 'gid', 'Recomendaciones'],
  'google_place_id' => ['ID de tu negocio en Google Maps (Place ID, empieza por ChIJ)', 'pid', 'Reseñas de Google'],
  'google_places_key' => ['Llave de API de Google Places (no se muestra; déjala vacía para conservar la actual)', 'secret', 'Reseñas de Google'],
];

$msg = ''; $err = '';
$admin = readj(F_ADMIN);
$ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x');

if (isset($_GET['salir'])) { $_SESSION = []; session_destroy(); header('Location: /admin/'); exit; }

// Primera vez: crear la contraseña
if (empty($admin['hash'])) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $p = (string)($_POST['p1'] ?? ''); $p2 = (string)($_POST['p2'] ?? '');
    if (mb_strlen($p) < 10) $err = 'La contraseña debe tener al menos 10 caracteres.';
    elseif ($p !== $p2) $err = 'Las contraseñas no coinciden.';
    elseif (!writej(F_ADMIN, ['hash' => password_hash($p, PASSWORD_DEFAULT)])) $err = 'No se pudo guardar. Revisa los permisos de la carpeta del sitio.';
    else { session_regenerate_id(true); $_SESSION['ok'] = true; header('Location: /admin/?listo=1'); exit; }
  }
  page('Crear contraseña', '<p>Es la primera vez que entras. Crea la contraseña del panel (mínimo 10 caracteres). Guárdala bien: no se puede recuperar desde aquí.</p>'
    . ($err ? '<p class="err">' . h($err) . '</p>' : '')
    . '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
    . '<label>Contraseña<input type="password" name="p1" autocomplete="new-password" required minlength="10"></label>'
    . '<label>Repítela<input type="password" name="p2" autocomplete="new-password" required minlength="10"></label>'
    . '<button class="btn b-hogar">Crear y entrar</button></form>');
}

// Iniciar sesión
if (!logueado()) {
  $t = readj(F_INTENTOS); $mine = $t[$ip] ?? ['n' => 0, 't' => 0];
  $locked = $mine['n'] >= 5 && time() - $mine['t'] < 900;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && !$locked) {
    if (password_verify((string)($_POST['p'] ?? ''), $admin['hash'])) {
      unset($t[$ip]); writej(F_INTENTOS, $t);
      session_regenerate_id(true); $_SESSION['ok'] = true;
      header('Location: ' . (['editor' => '/admin/editor.php', 'productos' => '/admin/productos.php'][$_GET['ir'] ?? ''] ?? '/admin/')); exit;
    }
    sleep(1);
    $mine = ['n' => ($mine['n'] ?? 0) + 1, 't' => time()]; $t[$ip] = $mine; writej(F_INTENTOS, $t);
    $err = 'Contraseña incorrecta.';
    $locked = $mine['n'] >= 5;
  }
  if ($locked) $err = 'Demasiados intentos. Espera 15 minutos y vuelve a intentar.';
  page('Entrar al panel', ($err ? '<p class="err">' . h($err) . '</p>' : '')
    . '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
    . '<label>Contraseña<input type="password" name="p" autocomplete="current-password" required autofocus></label>'
    . '<button class="btn b-hogar">Entrar</button></form>');
}

$saved = readj(F_CONTENIDO);
$res = readj(F_RESENAS);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { $err = 'La sesión expiró. Vuelve a intentarlo.'; }
  elseif (isset($_POST['pedido'], $_POST['estado'])) {
    $ped = readj(F_PEDIDOS); $r = (string)$_POST['pedido']; $e = (string)$_POST['estado'];
    if (isset($ped[$r]) && in_array($e, ['pendiente', 'pagado', 'enviado', 'entregado', 'anulado'], true)) { $ped[$r]['estado'] = $e; $ped[$r]['guia'] = mb_substr(trim(strip_tags((string)($_POST['guia'] ?? ''))), 0, 120); $ped[$r]['actualizado'] = date('c'); $msg = writej(F_PEDIDOS, $ped) ? "Pedido $r: $e." : 'No se pudo guardar.'; odoo_cambio_estado($r, $e); }
  }
  elseif (isset($_POST['vendedor'], $_POST['estado'])) {
    $vs = readj(F_VENDEDORES); $r = (string)$_POST['vendedor']; $e = (string)$_POST['estado'];
    if (isset($vs[$r]) && in_array($e, ['nueva', 'en contacto', 'aprobada', 'rechazada'], true)) { $vs[$r]['estado'] = $e; $msg = writej(F_VENDEDORES, $vs) ? 'Solicitud actualizada.' : 'No se pudo guardar.'; }
  }
  elseif (isset($_POST['correo_cfg'])) {
    $c = readj(F_CORREO);
    $c['destino'] = implode(', ', array_filter(array_map('trim', explode(',', (string)($_POST['destino'] ?? ''))), fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL)));
    $c['host'] = preg_replace('/[^a-z0-9.\-]/i', '', (string)($_POST['host'] ?? '')) ?: 'smtp.gmail.com';
    $c['puerto'] = in_array((int)($_POST['puerto'] ?? 465), [465, 587], true) ? (int)$_POST['puerto'] : 465;
    $u = trim((string)($_POST['usuario'] ?? '')); if ($u === '' || filter_var($u, FILTER_VALIDATE_EMAIL)) $c['usuario'] = $u;
    $k = preg_replace('/\s+/', '', (string)($_POST['clave'] ?? '')); if ($k !== '') $c['clave'] = $k;
    if ($c['usuario'] === '') $c['clave'] = '';
    writej(F_CORREO, $c);
    if (!empty($_POST['probar'])) {
      $e = null; $to = $c['destino'] ?: ((string)($saved['correo'] ?? '') ?: 'info@innovastore.com.co');
      if (enviar_correo($to, 'Prueba de avisos · Innova Store', "Si lees esto, los avisos de pedidos y vendedores ya llegan a este correo.\n\nInnova Store", $e)) $msg = "Correo de prueba enviado a $to. Revisa también la carpeta de spam.";
      else $err = 'No se pudo enviar el correo de prueba: ' . $e;
    } else $msg = 'Configuración de correo guardada.';
  }
  elseif (isset($_POST['seller'], $_POST['accion'])) {
    $db = readj(F_SELLERS); $id = (string)$_POST['seller']; $acc = (string)$_POST['accion'];
    $map = ['aprobar' => 'aprobado', 'rechazar' => 'rechazado', 'suspender' => 'suspendido'];
    if (isset($db['cuentas'][$id], $map[$acc])) {
      $v = &$db['cuentas'][$id]; $v['estado'] = $map[$acc]; $v['motivo'] = mb_substr(trim(strip_tags((string)($_POST['motivo'] ?? ''))), 0, 300); $v['revisado'] = date('c'); unset($v);
      if (writej(F_SELLERS, $db)) {
        $v = $db['cuentas'][$id]; $url = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . '/vendedores/';
        $txt = $acc === 'aprobar' ? "¡Hola!\n\nTu cuenta de vendedor en Innova Store fue aprobada. Entra a tu panel: $url\n\nInnova Store"
          : ($acc === 'rechazar' ? "Hola,\n\nRevisamos tu solicitud de vendedor y por ahora no pudimos aprobarla." . ($v['motivo'] ? "\n\nMotivo: {$v['motivo']}" : '') . "\n\nPuedes corregir tus datos en $url y la revisamos de nuevo.\n\nInnova Store"
          : "Hola,\n\nTu cuenta de vendedor en Innova Store fue suspendida." . ($v['motivo'] ? "\n\nMotivo: {$v['motivo']}" : '') . "\n\nEscríbenos para más información.\n\nInnova Store");
        $e = null; $env = enviar_correo($v['correo'], 'Tu cuenta de vendedor · Innova Store', $txt, $e);
        $msg = 'Vendedor ' . $map[$acc] . '.' . ($env ? ' Le avisamos por correo.' : ' No se pudo enviar el correo de aviso; avísale por WhatsApp.');
      } else $err = 'No se pudo guardar.';
    }
  }
  elseif (isset($_POST['google_vis'])) {
    $g = readj(F_GOOGLE); $todas = array_map('rid', readj(F_GCACHE)['data']['lista'] ?? []); $ver = (array)($_POST['ver'] ?? []);
    $g['ocultas'] = array_values(array_unique(array_merge(array_diff($g['ocultas'] ?? [], $todas), array_diff($todas, $ver))));
    $msg = writej(F_GOOGLE, $g) ? 'Reseñas de Google actualizadas.' : 'No se pudo guardar.';
  }
  elseif (isset($_POST['odoo'])) {
    $o = readj(F_ODOO);
    $url = trim((string)($_POST['odoo_url'] ?? '')); $db = trim((string)($_POST['odoo_db'] ?? '')); $us = trim((string)($_POST['odoo_usuario'] ?? '')); $k = trim((string)($_POST['odoo_clave'] ?? ''));
    if ($url !== '') { if (preg_match('~^https://[a-z0-9.\-]+$~i', rtrim($url, '/'))) $o['url'] = rtrim($url, '/'); else $err = 'La dirección de Odoo debe empezar por https://'; }
    if ($db !== '') $o['db'] = mb_substr($db, 0, 80);
    if ($us !== '') $o['usuario'] = mb_substr($us, 0, 120);
    if ($k !== '') $o['clave'] = mb_substr($k, 0, 200);
    $o['activo'] = !empty($_POST['odoo_activo']); $o['pedidos'] = !empty($_POST['odoo_pedidos']);
    if (!empty($_POST['quitar_odoo'])) $o = ['activo' => false];
    if (!writej(F_ODOO, $o)) $err = 'No se pudo guardar.';
    elseif (empty($err)) {
      if (odoo_listo()) { [$ok, $m2] = odoo_sync_precios(); if ($ok) { $msg = 'Odoo conectado. ' . $m2; odoo_reintentar_pedidos(); } else $err = 'No se pudo conectar con Odoo: ' . $m2; }
      else $msg = 'Configuración de Odoo guardada (desactivada).';
    }
  }
  elseif (isset($_POST['pagos'])) {
    $p = readj(F_PAGOS); $probs = [];
    $pub = trim((string)($_POST['wompi_pub'] ?? '')); $int = trim((string)($_POST['wompi_int'] ?? '')); $mp = trim((string)($_POST['mp_token'] ?? ''));
    $neq = preg_replace('/\D/', '', (string)($_POST['nequi'] ?? ''));
    if ($pub !== '') { if (preg_match('~^pub_(prod|test)_[A-Za-z0-9]{10,80}$~', $pub)) $p['wompi_pub'] = $pub; else $probs[] = 'La llave pública de Wompi debe empezar por pub_prod_ o pub_test_.'; }
    if ($int !== '') { if (preg_match('~^(prod|test)_integrity_[A-Za-z0-9]{10,80}$~', $int)) $p['wompi_int'] = $int; else $probs[] = 'El secreto de integridad de Wompi debe empezar por prod_integrity_ o test_integrity_.'; }
    if ($mp !== '') { if (preg_match('~^(APP_USR|TEST)-[A-Za-z0-9\-]{20,120}$~', $mp)) $p['mp_token'] = $mp; else $probs[] = 'El Access Token de Mercado Pago debe empezar por APP_USR- o TEST-.'; }
    if ($neq === '' || strlen($neq) === 10) $p['nequi'] = $neq; else $probs[] = 'El Nequi debe tener 10 dígitos.';
    $p['breb_llave'] = mb_substr(trim(strip_tags((string)($_POST['breb_llave'] ?? ''))), 0, 80);
    $p['breb_nombre'] = mb_substr(trim(strip_tags((string)($_POST['breb_nombre'] ?? ''))), 0, 80);
    if (!empty($_FILES['breb_qr']['name'])) { [$u, $e] = guardar_imagen($_FILES['breb_qr']); if ($u) $p['breb_qr'] = $u; else $probs[] = 'QR de Bre-B: ' . $e; }
    if (!empty($_POST['quitar_qr'])) $p['breb_qr'] = '';
    foreach (['quitar_wompi' => ['wompi_pub', 'wompi_int'], 'quitar_mp' => ['mp_token']] as $q => $ks) if (!empty($_POST[$q])) foreach ($ks as $k) $p[$k] = '';
    $msg = writej(F_PAGOS, $p) ? 'Medios de pago guardados.' : 'No se pudo guardar.';
    if ($probs) $err = implode(' ', $probs);
  }
  elseif (isset($_POST['resena'], $_POST['accion'])) {
    // Moderar una recomendación
    $id = (string)$_POST['resena']; $acc = (string)$_POST['accion'];
    $lista = $res['lista'] ?? [];
    foreach ($lista as $i => $r) {
      if (($r['id'] ?? '') !== $id) continue;
      if ($acc === 'aprobar') $lista[$i]['estado'] = 'aprobada';
      elseif ($acc === 'ocultar') $lista[$i]['estado'] = 'oculta';
      elseif ($acc === 'eliminar') unset($lista[$i]);
    }
    $res['lista'] = array_values($lista);
    $msg = writej(F_RESENAS, $res) ? 'Recomendación actualizada.' : 'No se pudo guardar.';
  } else {
    $new = $saved; $problems = [];
    foreach ($FIELDS as $k => [$label, $type, $g]) {
      $v = trim(strip_tags((string)($_POST[$k] ?? '')));
      if ($type === 'secret') {
        if ($v !== '') { if (!preg_match('~^[A-Za-z0-9_\-]{20,120}$~', $v)) { $problems[] = 'La llave de Google Places no tiene el formato correcto.'; continue; }
          $g = readj(F_GOOGLE); $g['key'] = $v; writej(F_GOOGLE, $g); @unlink(F_GCACHE); }
        continue;
      }
      if ($type === 'pid' && $v !== '' && !preg_match('~^[A-Za-z0-9_\-]{10,300}$~', $v)) { $problems[] = 'El Place ID no tiene el formato correcto.'; continue; }
      if ($type === 'pid' && $v !== ($saved[$k] ?? '')) @unlink(F_GCACHE);
      $v = mb_substr($v, 0, $type === 'textarea' ? 400 : 200);
      if ($type === 'tel') { $v = preg_replace('/\D/', '', $v); if ($v !== '' && (strlen($v) < 10 || strlen($v) > 12)) { $problems[] = 'El WhatsApp debe tener 10 dígitos.'; continue; } }
      if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $problems[] = 'El correo no es válido.'; continue; }
      if ($type === 'url' && $v !== '' && !preg_match('~^https://[^\s"<>]+$~i', $v)) { $problems[] = "$label: debe empezar por https://"; continue; }
      if ($type === 'gid' && $v !== '' && !preg_match('~^[0-9a-z\-]+\.apps\.googleusercontent\.com$~i', $v)) { $problems[] = 'El ID de cliente de Google no tiene el formato correcto.'; continue; }
      if ($v === '' && !in_array($type, ['url', 'gid', 'pid'], true)) { unset($new[$k]); continue; }
      $new[$k] = $v;
    }
    $p = (string)($_POST['nueva'] ?? '');
    if ($p !== '') {
      if (mb_strlen($p) < 10) $problems[] = 'La nueva contraseña debe tener al menos 10 caracteres.';
      elseif ($p !== (string)($_POST['nueva2'] ?? '')) $problems[] = 'Las contraseñas nuevas no coinciden.';
      else writej(F_ADMIN, ['hash' => password_hash($p, PASSWORD_DEFAULT)]);
    }
    if (writej(F_CONTENIDO, $new)) { $saved = $new; $msg = 'Cambios guardados. Ya se ven en la página.'; }
    else $err = 'No se pudo guardar. Revisa los permisos de la carpeta del sitio.';
    if ($problems) $err = trim($err . ' ' . implode(' ', $problems));
  }
}
if (isset($_GET['listo'])) $msg = 'Contraseña creada. Ya puedes editar la página.';

$val = fn($k) => $saved[$k] ?? $DEF[$k] ?? '';
$tok = h(csrf());
$out = ($msg ? '<p class="ok" role="status">' . h($msg) . '</p>' : '') . ($err ? '<p class="err" role="alert">' . h($err) . '</p>' : '');
$out .= '<div class="hero"><div><h2>Editor visual del inicio</h2><p>Cambia textos e imágenes con un clic, mueve secciones, ocúltalas o agrega nuevas.</p></div><a class="btn b-hogar" href="/admin/editor.php">Abrir editor</a></div>';
$out .= '<div class="hero"><div><h2>Productos</h2><p>Edita nombre, descripción, estado, opciones, SKU, precios y fotos de cada producto.</p></div><a class="btn b-hogar" href="/admin/productos.php">Abrir productos</a></div>';

// Resumen rápido con enlaces a cada sección
$nPed = count(array_filter(readj(F_PEDIDOS), fn($o) => $o['estado'] === 'pendiente'));
$nVen = count(array_filter(readj(F_SELLERS)['cuentas'] ?? [], fn($v) => $v['estado'] === 'pendiente'));
$nRes = count(array_filter($res['lista'] ?? [], fn($r) => ($r['estado'] ?? '') === 'pendiente'));
$out .= '<nav class="qnav"><a href="#s-pedidos">Pedidos' . ($nPed ? ' <b>' . $nPed . '</b>' : '') . '</a><a href="#s-carritos">Carritos abandonados</a><a href="#s-vendedores">Vendedores por aprobar' . ($nVen ? ' <b>' . $nVen . '</b>' : '') . '</a><a href="#s-cumple">Cumpleaños</a><a href="#s-correo">Avisos por correo</a><a href="#s-pagos">Medios de pago</a><a href="#s-odoo">Odoo</a><a href="#s-google">Reseñas de Google</a><a href="#s-resenas">Recomendaciones' . ($nRes ? ' <b>' . $nRes . '</b>' : '') . '</a><a href="#s-pie">Contacto y pie</a></nav>';
// Carritos abandonados (más de 1 hora sin comprar)
$cars = readj(DATOS . '/carritos.json'); $prec = readj(DATOS . '/precios_cache.json');
if (($prec['t'] ?? 0) < time() - 3600) { [$pc0, $pj] = http_json(TIENDA_API); if ($pc0 === 200 && !empty($pj['data'])) { $m = []; foreach ($pj['data'] as $pp) foreach (($pp['variants'] ?? []) as $vv) { $pr = $vv['prices'][0] ?? []; $m[$vv['id']] = ['t' => (string)$pp['title'], 'p' => (int)(!empty($pr['sale_amount']) ? $pr['sale_amount'] : ($pr['amount'] ?? 0))]; } $prec = ['t' => time(), 'm' => $m]; writej(DATOS . '/precios_cache.json', $prec); } }
$aband = []; $conv = 0; $hace30 = time() - 30 * 86400;
foreach ($cars as $cid0 => $c) { $t = strtotime($c['t']); if ($t < $hace30) continue; if (!empty($c['pedido'])) { $conv++; continue; } if ($t > time() - 3600) continue;
  $vl = 0; $its = []; foreach ($c['items'] as $it) { $x = $prec['m'][$it['v']] ?? null; if ($x) { $vl += $x['p'] * $it['q']; $its[] = $it['q'] . '× ' . $x['t']; } }
  if ($its) $aband[] = ['t' => $t, 'val' => $vl, 'its' => $its, 'cuenta' => $c['cuenta'] ?? '']; }
usort($aband, fn($a, $b) => $b['t'] <=> $a['t']);
$valT = array_sum(array_column($aband, 'val')); $tasa = ($conv + count($aband)) ? round($conv * 100 / ($conv + count($aband))) : 0;
$cls = readj(F_CLIENTES)['cuentas'] ?? [];
$out .= '<fieldset id="s-carritos"><legend>Carritos abandonados · últimos 30 días</legend><div class="kpis"><div><b>' . count($aband) . '</b><span>carritos sin comprar</span></div><div><b>$' . number_format($valT / 100, 0, ',', '.') . '</b><span>en productos que no se vendieron</span></div><div><b>' . $tasa . '%</b><span>de los carritos terminaron en pedido</span></div></div>'
  . '<p class="hint">Cuenta los carritos con productos que llevan más de 1 hora sin convertirse en pedido. Solo vemos quién es la persona si había iniciado sesión.</p>';
foreach (array_slice($aband, 0, 25) as $c) { $cl = $cls[$c['cuenta']] ?? null; $d = $cl['datos'] ?? []; $tel = preg_replace('/\D/', '', $d['telefono'] ?? '');
  $wa = $tel ? 'https://wa.me/57' . substr($tel, -10) . '?text=' . rawurlencode('Hola ' . explode(' ', $d['nombre'] ?? '')[0] . ', vimos que dejaste productos en tu carrito de Innova Store. ¿Te ayudamos a terminar tu compra?') : '';
  $out .= '<div class="rs"><div><strong>$' . number_format($c['val'] / 100, 0, ',', '.') . '</strong> · ' . h(date('d/m H:i', $c['t'])) . '<p>' . h(implode(', ', $c['its'])) . '</p><p class="hint">' . ($cl ? h($d['nombre'] ?? '') . ' · ' . h($cl['correo']) . ($tel ? ' · ' . h($d['telefono']) : '') : 'Visitante sin cuenta') . '</p></div>' . ($wa ? '<a class="btn b-hogar" href="' . h($wa) . '" target="_blank" rel="noopener">Escribirle</a>' : '') . '</div>'; }
$out .= '</fieldset>';

// Pedidos
$peds = array_values(readj(F_PEDIDOS)); usort($peds, fn($a, $b) => strcmp($b['creado'], $a['creado']));
$out .= '<fieldset id="s-pedidos"><legend>Pedidos' . ($peds ? ' · ' . count($peds) : '') . '</legend>';
if (!$peds) $out .= '<p class="hint">Todavía no hay pedidos.</p>';
$MET = ['wompi' => 'Wompi', 'mercadopago' => 'Mercado Pago', 'nequi' => 'Nequi', 'breb' => 'Bre-B', 'whatsapp' => 'WhatsApp'];
foreach (array_slice($peds, 0, 60) as $o) {
  $c = $o['cliente']; $its = implode(', ', array_map(fn($i) => $i['cant'] . '× ' . $i['titulo'], $o['items']));
  $sel = ''; foreach (['pendiente', 'pagado', 'enviado', 'entregado', 'anulado'] as $e) $sel .= '<option' . ($e === $o['estado'] ? ' selected' : '') . '>' . $e . '</option>';
  $out .= '<div class="rs"><div><strong>' . h($o['ref']) . '</strong> <span class="tag t-' . h($o['estado']) . '">' . h($o['estado']) . '</span> · ' . h($MET[$o['metodo']] ?? $o['metodo']) . ' · <strong>$' . number_format($o['total'] / 100, 0, ',', '.') . '</strong>'
    . '<p>' . h($its) . '</p><p class="hint">' . h($c['nombre']) . ' · ' . h($c['telefono']) . ' · ' . h($c['correo']) . ($c['documento'] ? ' · CC ' . h($c['documento']) : '') . '<br>' . h($c['direccion']) . ', ' . h($c['ciudad']) . ($c['notas'] ? '<br>Nota: ' . h($c['notas']) : '') . (isset($o['factura']) ? '<br>Factura: ' . (($o['factura']['modo'] ?? '') === 'otros' ? h($o['factura']['nombre'] . ' · ' . $o['factura']['doc_tipo'] . ' ' . $o['factura']['doc'] . ' · ' . $o['factura']['correo']) : (($o['factura']['modo'] ?? '') === 'final' ? 'consumidor final' : 'datos del comprador')) : '') . '<br>' . h(date('d/m/Y H:i', strtotime($o['creado']))) . '</p>'
    . (!empty($o['odoo_id']) ? '<p class="hint">Odoo: <a href="' . h(rtrim(odoo_cfg()['url'], '/') . '/odoo/sales/' . (int)$o['odoo_id']) . '" target="_blank" rel="noopener">' . h($o['odoo_nombre'] ?? ('#' . $o['odoo_id'])) . '</a>' . (isset($o['odoo_margen']) ? ' · Utilidad: <strong>$' . number_format((float)$o['odoo_margen'], 0, ',', '.') . '</strong> (' . number_format((float)($o['odoo_margen_pct'] ?? 0) * 100, 1, ',', '.') . '%)' : '') . (!empty($o['odoo_aviso']) ? ' · ' . h($o['odoo_aviso']) : '') . '</p>' : (!empty($o['odoo_error']) ? '<p class="hint">Odoo: no se pudo enviar (' . h($o['odoo_error']) . ')</p>' : ''))
    . '</div>'
    . '<form method="post" class="rs-acc"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="pedido" value="' . h($o['ref']) . '"><select name="estado">' . $sel . '</select><input type="text" name="guia" value="' . h($o['guia'] ?? '') . '" placeholder="Guía de envío" style="width:150px"><button class="btn b-hogar">Guardar</button></form></div>';
}
$out .= '</fieldset>';

// Cumpleaños del mes
$MESES = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$cumple = [];
foreach (readj(F_CLIENTES)['cuentas'] ?? [] as $c) { $n = $c['datos']['nacimiento'] ?? ''; if ($n && (int)substr($n, 5, 2) === (int)date('n')) $cumple[] = $c; }
usort($cumple, fn($a, $b) => strcmp(substr($a['datos']['nacimiento'], 8), substr($b['datos']['nacimiento'], 8)));
$out .= '<fieldset id="s-cumple"><legend>Cumpleaños de ' . $MESES[(int)date('n')] . ($cumple ? ' · ' . count($cumple) : '') . '</legend>';
$out .= $cumple ? '' : '<p class="hint">Ningún cliente registrado cumple años este mes.</p>';
foreach ($cumple as $c) { $d = $c['datos']; $dia = (int)substr($d['nacimiento'], 8, 2); $hoy = $dia === (int)date('j');
  $tel = preg_replace('/\D/', '', $d['telefono'] ?? ''); $wa = $tel ? 'https://wa.me/57' . substr($tel, -10) . '?text=' . rawurlencode('¡Feliz cumpleaños, ' . explode(' ', $d['nombre'] ?? '')[0] . '! En Innova Store te regalamos un descuento especial este mes 🎉') : '';
  $out .= '<div class="rs"><div><strong>' . h($d['nombre'] ?? '') . '</strong> · ' . $dia . ' de ' . $MESES[(int)date('n')] . ($hoy ? ' <span class="tag t-aprobada">¡hoy!</span>' : '') . '<p class="hint">' . h($c['correo']) . ($tel ? ' · ' . h($d['telefono']) : '') . '</p></div>' . ($wa ? '<a class="btn b-hogar" href="' . h($wa) . '" target="_blank" rel="noopener">Saludar por WhatsApp</a>' : '') . '</div>'; }
$out .= '</fieldset>';

// Vendedores del marketplace
$sl = readj(F_SELLERS)['cuentas'] ?? []; uasort($sl, fn($a, $b) => [($a['estado'] !== 'pendiente'), $b['creada']] <=> [($b['estado'] !== 'pendiente'), $a['creada']]);
$pend = array_filter($sl, fn($v) => $v['estado'] === 'pendiente');
$out .= '<fieldset id="s-vendedores"><legend>Vendedores del marketplace' . ($pend ? ' · ' . count($pend) . ' por aprobar' : '') . '</legend><p class="hint">Se registran en /vendedores/. Comisión: ' . (COMISION * 100) . '% por venta. Los datos bancarios solo se ven aquí.</p>';
if (!$sl) $out .= '<p class="hint">Todavía no hay vendedores registrados.</p>';
foreach ($sl as $id => $v) { $d = $v['datos'];
  $btn = fn($a, $l, $c) => '<button class="btn ' . $c . '" name="accion" value="' . $a . '">' . $l . '</button>';
  $out .= '<div class="rs"><div><strong>' . h($d['empresa']) . '</strong> <span class="tag t-' . h($v['estado']) . '">' . h($v['estado']) . '</span>'
    . '<p class="hint">' . h($d['tipo'] ?: 'Empresa') . ($d['nit'] ? ' · NIT ' . h($d['nit']) : '') . ($d['documento'] ? ' · CC ' . h($d['documento']) : '') . '<br>' . h($d['contacto']) . ' · ' . h($d['telefono']) . ' · ' . h($v['correo']) . '<br>Despacha desde ' . h($d['ciudad']) . ($d['direccion'] ? ', ' . h($d['direccion']) : '') . ' · ' . h($d['categoria'])
    . ($d['descripcion'] ? '<br>' . h($d['descripcion']) : '') . ($d['web'] ? '<br>' . h($d['web']) : '')
    . '<br><strong>Pago:</strong> ' . ($d['cuenta'] ? h($d['banco']) . ' · ' . h($d['tipo_cuenta']) . ' ' . h($d['cuenta']) . ' · ' . h($d['titular']) : 'sin cuenta bancaria')
    . '<br>' . ($v['rut'] ? '<a href="/admin/doc.php?f=' . h($v['rut']) . '" target="_blank" rel="noopener">Ver RUT</a>' : 'Sin RUT') . ' · registrado ' . h(date('d/m/Y', strtotime($v['creada']))) . ($v['motivo'] ?? '' ? '<br>Nota: ' . h($v['motivo']) : '') . '</p></div>'
    . '<form method="post" class="rs-acc" style="flex-direction:column;align-items:stretch;min-width:190px"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="seller" value="' . h($id) . '"><input type="text" name="motivo" placeholder="Motivo (si rechazas)">'
    . ($v['estado'] !== 'aprobado' ? $btn('aprobar', 'Aprobar', 'b-hogar') : '') . ($v['estado'] === 'pendiente' ? $btn('rechazar', 'Rechazar', 'b-eq') : '') . ($v['estado'] === 'aprobado' ? $btn('suspender', 'Suspender', 'b-dark') : '') . '</form></div>'; }
$out .= '</fieldset>';

// Solicitudes de vendedores (formulario anterior)
$vs = array_values(readj(F_VENDEDORES)); usort($vs, fn($a, $b) => strcmp($b['creada'], $a['creada']));
$nuevas = array_filter($vs, fn($v) => $v['estado'] === 'nueva');
$out .= '<fieldset><legend>Vendedores' . ($nuevas ? ' · ' . count($nuevas) . ' nuevas' : '') . '</legend><p class="hint">Empresas que quieren vender en Innova Store (formulario en /vender/). Clientes registrados: ' . count(readj(F_CLIENTES)['cuentas'] ?? []) . '.</p>';
foreach (array_slice($vs, 0, 60) as $v) {
  $sel = ''; foreach (['nueva', 'en contacto', 'aprobada', 'rechazada'] as $e) $sel .= '<option' . ($e === $v['estado'] ? ' selected' : '') . '>' . $e . '</option>';
  $out .= '<div class="rs"><div><strong>' . h($v['empresa']) . '</strong>' . ($v['nit'] ? ' · NIT ' . h($v['nit']) : '') . ' <span class="tag">' . h($v['estado']) . '</span><p>' . h($v['productos']) . '</p><p class="hint">' . h($v['contacto']) . ' · ' . h($v['telefono']) . ' · ' . h($v['correo']) . ' · ' . h($v['ciudad']) . ($v['categoria'] ? ' · ' . h($v['categoria']) : '') . ($v['cantidad'] ? ' · ' . h($v['cantidad']) . ' productos' : '') . ($v['web'] ? '<br>' . h($v['web']) : '') . '<br>' . h(date('d/m/Y H:i', strtotime($v['creada']))) . '</p></div>'
    . '<form method="post" class="rs-acc"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="vendedor" value="' . h($v['id']) . '"><select name="estado">' . $sel . '</select><button class="btn b-hogar">Guardar</button></form></div>';
}
$out .= '</fieldset>';

// Avisos por correo
$cc = correo_cfg(); $errs = array_reverse(readj(DATOS . '/correo_errores.json'));
$out .= '<fieldset id="s-correo"><legend>Avisos por correo</legend><form method="post"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="correo_cfg" value="1">'
  . '<p class="hint">A estos correos llegan los pedidos nuevos y las solicitudes de vendedores. Para que lleguen bien, se envían desde una cuenta de Gmail con una <strong>contraseña de aplicación</strong> (Cuenta de Google → Seguridad → Verificación en 2 pasos → Contraseñas de aplicaciones).</p>'
  . '<label for="cd">Enviar los avisos a (puedes poner varios separados por coma)</label><input id="cd" type="text" name="destino" value="' . h($cc['destino']) . '" placeholder="info@innovastore.com.co">'
  . '<label for="cu">Cuenta que envía (Gmail)</label><input id="cu" type="email" name="usuario" value="' . h($cc['usuario']) . '" placeholder="tucorreo@gmail.com">'
  . '<label for="ck">Contraseña de aplicación de esa cuenta (16 letras)</label><input id="ck" type="password" name="clave" autocomplete="off" placeholder="' . ($cc['clave'] ? 'Guardada ✓' : 'xxxx xxxx xxxx xxxx') . '">'
  . '<details><summary class="hint">Servidor (solo si no usas Gmail)</summary><label for="ch">Servidor SMTP</label><input id="ch" type="text" name="host" value="' . h($cc['host']) . '"><label for="cp">Puerto</label><input id="cp" type="text" name="puerto" value="' . h($cc['puerto']) . '"></details>'
  . '<button class="btn b-hogar">Guardar</button> <button class="btn b-dark" name="probar" value="1">Guardar y enviar prueba</button></form>'
  . ($errs ? '<p class="hint"><strong>Últimos avisos que no se pudieron enviar:</strong><br>' . implode('<br>', array_map(fn($x) => h(date('d/m H:i', strtotime($x['t'])) . ' · ' . $x['asunto'] . ' · ' . $x['error']), array_slice($errs, 0, 5))) . '</p>' : '')
  . '</fieldset>';

// Medios de pago
$pc = pagos_cfg();
$out .= '<fieldset id="s-pagos"><legend>Medios de pago</legend><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="pagos" value="1">'
  . '<p class="hint">Las llaves se guardan en el servidor y no se muestran. Déjalas vacías para conservar las actuales.</p>'
  . '<label for="wp">Wompi · Llave pública ' . ($pc['wompi_pub'] ? '<span class="tag t-aprobada">activa</span>' : '') . '</label><input id="wp" type="text" name="wompi_pub" autocomplete="off" placeholder="pub_prod_…">'
  . '<label for="wi">Wompi · Secreto de integridad</label><input id="wi" type="password" name="wompi_int" autocomplete="off" placeholder="' . ($pc['wompi_int'] ? 'Guardado ✓' : 'prod_integrity_…') . '">'
  . ($pc['wompi_pub'] ? '<label><input type="checkbox" name="quitar_wompi" value="1"> Desactivar Wompi</label>' : '')
  . '<label for="mp">Mercado Pago · Access Token ' . ($pc['mp_token'] ? '<span class="tag t-aprobada">activo</span>' : '') . '</label><input id="mp" type="password" name="mp_token" autocomplete="off" placeholder="' . ($pc['mp_token'] ? 'Guardado ✓' : 'APP_USR-…') . '">'
  . ($pc['mp_token'] ? '<label><input type="checkbox" name="quitar_mp" value="1"> Desactivar Mercado Pago</label>' : '')
  . '<label for="nq">Nequi para pago directo (10 dígitos, vacío = no se ofrece)</label><input id="nq" type="tel" name="nequi" value="' . h($pc['nequi']) . '">'
  . '<label for="bl">Bre-B · Llave (celular, correo, documento o alfanumérica; vacío = no se ofrece)</label><input id="bl" type="text" name="breb_llave" value="' . h($pc['breb_llave']) . '">'
  . '<label for="bn">Bre-B · Nombre que verá el cliente al pagar</label><input id="bn" type="text" name="breb_nombre" value="' . h($pc['breb_nombre']) . '" placeholder="Ej: Grupo Innova BP SAS">'
  . '<label for="bq">Bre-B · Imagen del código QR (JPG o PNG)</label>' . ($pc['breb_qr'] ? '<img src="' . h($pc['breb_qr']) . '" alt="QR actual" style="width:140px;display:block;margin:6px 0;border:1px solid #EEE;border-radius:8px"><label><input type="checkbox" name="quitar_qr" value="1"> Quitar el QR</label>' : '') . '<input id="bq" type="file" name="breb_qr" accept="image/jpeg,image/png,image/webp">'
  . '<button class="btn b-hogar">Guardar medios de pago</button></form></fieldset>';

// Odoo
$oc = odoo_cfg(); $pd = readj(F_PRECIOS); $pend = array_filter(readj(F_PEDIDOS), fn($x) => empty($x['odoo_id']) && !empty($x['odoo_error']));
$out .= '<fieldset id="s-odoo"><legend>Odoo</legend><form method="post"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="odoo" value="1">'
  . '<p class="hint">Los precios de la página se toman de Odoo por el código (SKU), con IVA incluido, cada 6 horas. El inventario no se sincroniza. Los pedidos de la web entran a Odoo como presupuestos. La clave se guarda en el servidor y no se muestra.</p>'
  . ($pd ? '<p class="hint">Última lectura: ' . h(date('d/m/Y H:i', (int)$pd['t'])) . ' · ' . count((array)($pd['precios'] ?? [])) . ' precios.' . ($pend ? ' <b>' . count($pend) . ' pedido(s) sin pasar a Odoo:</b> ' . h(implode(' · ', array_map(fn($x) => $x['ref'] . ': ' . $x['odoo_error'], array_slice($pend, 0, 3)))) : '') . '</p>' : '')
  . '<label for="ou">Dirección de Odoo</label><input id="ou" type="url" name="odoo_url" value="' . h($oc['url']) . '">'
  . '<label for="od">Base de datos</label><input id="od" type="text" name="odoo_db" value="' . h($oc['db']) . '" placeholder="Ej: gibp">'
  . '<label for="os">Usuario (correo con el que entras a Odoo)</label><input id="os" type="text" name="odoo_usuario" value="' . h($oc['usuario']) . '" autocomplete="off">'
  . '<label for="ok">Clave de API de Odoo</label><input id="ok" type="password" name="odoo_clave" autocomplete="off" placeholder="' . ($oc['clave'] ? 'Guardada ✓' : 'Pégala aquí') . '">'
  . '<label><input type="checkbox" name="odoo_activo" value="1"' . ($oc['activo'] ? ' checked' : '') . '> Usar precios de Odoo en la página</label>'
  . '<label><input type="checkbox" name="odoo_pedidos" value="1"' . ($oc['pedidos'] ? ' checked' : '') . '> Enviar los pedidos de la web a Odoo</label>'
  . ($oc['clave'] ? '<label><input type="checkbox" name="quitar_odoo" value="1"> Desconectar Odoo y borrar la clave</label>' : '')
  . '<button class="btn b-hogar">Guardar y sincronizar ahora</button></form></fieldset>';

// Reseñas de Google: elegir cuáles se muestran
$gd = readj(F_GCACHE)['data'] ?? []; $oc = readj(F_GOOGLE)['ocultas'] ?? [];
$out .= '<fieldset id="s-google"><legend>Reseñas de Google</legend>';
if (!$gd) $out .= '<p class="hint">Aún no hay reseñas cargadas. Pega abajo el Place ID y la llave de Google Places (grupo "Reseñas de Google"), guarda y abre la página de inicio una vez.</p>';
else { $out .= '<p class="hint">' . h($gd['promedio']) . ' ★ · ' . h($gd['total']) . ' reseñas en Google. Google solo entrega las 5 más relevantes; marca las que quieres mostrar en la página. La calificación y el total siempre se muestran tal como están en Google.</p><form method="post"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="google_vis" value="1">';
  foreach ($gd['lista'] ?? [] as $r) { $k = rid($r); $out .= '<label class="gr"><input type="checkbox" name="ver[]" value="' . h($k) . '"' . (in_array($k, $oc, true) ? '' : ' checked') . '> <span><strong>' . h($r['nombre']) . '</strong> · ' . str_repeat('★', (int)$r['estrellas']) . ' · ' . h($r['fecha']) . '<br>' . h(mb_strimwidth($r['texto'], 0, 220, '…')) . '</span></label>'; }
  $out .= '<button class="btn b-hogar">Guardar selección</button></form>'; }
$out .= '</fieldset>';

// Recomendaciones
$lista = $res['lista'] ?? [];
usort($lista, fn($a, $b) => strcmp($b['creada'] ?? '', $a['creada'] ?? ''));
$pend = array_filter($lista, fn($r) => ($r['estado'] ?? '') === 'pendiente');
$out .= '<fieldset id="s-resenas"><legend>Recomendaciones' . ($pend ? ' · ' . count($pend) . ' por revisar' : '') . '</legend>';
if (!$val('google_client_id')) $out .= '<p class="hint">Para que los clientes puedan dejar recomendaciones, pega abajo el ID de cliente de Google (sección "Recomendaciones" del formulario).</p>';
if (!$lista) $out .= '<p class="hint">Todavía no hay recomendaciones.</p>';
foreach ($lista as $r) {
  $est = $r['estado'] ?? '';
  $tag = ['pendiente' => 'Por revisar', 'aprobada' => 'Publicada', 'oculta' => 'Oculta'][$est] ?? $est;
  $out .= '<div class="rs"><div><strong>' . h($r['nombre']) . '</strong> · ' . str_repeat('★', (int)$r['estrellas']) . str_repeat('☆', 5 - (int)$r['estrellas'])
    . ' · <small>' . h($r['fecha']) . '</small> <span class="tag t-' . h($est) . '">' . h($tag) . '</span><p>' . nl2br(h($r['texto'])) . '</p></div>'
    . '<form method="post" class="rs-acc"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="resena" value="' . h($r['id']) . '">'
    . ($est !== 'aprobada' ? '<button class="btn b-hogar" name="accion" value="aprobar">Publicar</button>' : '<button class="btn b-dark" name="accion" value="ocultar">Ocultar</button>')
    . '<button class="btn b-eq" name="accion" value="eliminar" onclick="return confirm(\'¿Eliminar esta recomendación?\')">Eliminar</button></form></div>';
}
$out .= '</fieldset>';

// Contacto, pie y Google
$out .= '<form method="post" id="s-pie"><input type="hidden" name="csrf" value="' . $tok . '">';
$cur = null;
foreach ($FIELDS as $k => [$label, $type, $g]) {
  if ($g !== $cur) { if ($cur !== null) $out .= '</fieldset>'; $out .= '<fieldset><legend>' . h($g) . '</legend>'; $cur = $g; }
  $id = 'f_' . $k;
  if ($type === 'secret') { $tiene = !empty(readj(F_GOOGLE)['key']); $out .= '<label for="' . $id . '">' . h($label) . '</label><input id="' . $id . '" type="password" autocomplete="off" name="' . h($k) . '" value="" placeholder="' . ($tiene ? 'Llave guardada ✓' : 'Pega aquí la llave') . '">'; continue; }
  if ($type === 'textarea') $out .= '<label for="' . $id . '">' . h($label) . '</label><textarea id="' . $id . '" name="' . h($k) . '" rows="3">' . h($val($k)) . '</textarea>';
  else $out .= '<label for="' . $id . '">' . h($label) . '</label><input id="' . $id . '" type="' . (['tel' => 'tel', 'email' => 'email', 'url' => 'url'][$type] ?? 'text') . '" name="' . h($k) . '" value="' . h($val($k)) . '">';
  if ($type === 'gid') $out .= '<p class="hint">Se crea gratis en Google Cloud. Si no lo tienes, pídele a Claude los pasos.</p>';
}
$out .= '</fieldset><fieldset><legend>Cambiar contraseña (opcional)</legend>'
  . '<label for="nv">Nueva contraseña</label><input id="nv" type="password" name="nueva" autocomplete="new-password">'
  . '<label for="nv2">Repítela</label><input id="nv2" type="password" name="nueva2" autocomplete="new-password"></fieldset>'
  . '<p class="hint">Los productos y precios se editan en Hostinger → Comercio electrónico.</p>'
  . '<div class="bar"><button class="btn b-hogar">Guardar cambios</button> <a class="btn b-dark" href="/" target="_blank" rel="noopener">Ver página</a></div></form>';
page('Panel de Innova Store', $out, true);

function page(string $title, string $body, bool $logged = false): void {
  echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">'
    . '<link rel="icon" href="/favicon.ico?v=2" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/assets/icon/32.png?v=2"><link rel="apple-touch-icon" href="/assets/icon/180.png?v=2"><title>' . h($title) . ' · Innova Store</title><link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/site.css?v=11">'
    . '<style>.adm{max-width:780px;margin:0 auto;padding:24px}.adm header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:8px}.adm header img{height:56px}'
    . '.adm h1{font-size:28px;margin:8px 0 16px}fieldset{border:1px solid #E4E2DC;border-radius:14px;padding:16px 20px 20px;margin:0 0 20px}legend{font-weight:800;padding:0 8px;color:#0E713B}'
    . '.adm label{display:block;font-weight:600;font-size:14px;margin:14px 0 6px}.adm input[type=text],.adm input[type=tel],.adm input[type=email],.adm input[type=url],.adm input[type=password],.adm textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #CFCCC4;border-radius:10px;font:inherit;font-size:15px}'
    . '.ok{background:#EAF4EE;color:#0A5A2E;padding:12px 16px;border-radius:10px;font-weight:600}.err{background:#FBEBED;color:#9B1628;padding:12px 16px;border-radius:10px;font-weight:600}'
    . '.hint{color:#4A4F55;font-size:14px}.kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:6px 0 4px}.kpis div{background:#F3F4F4;border-radius:12px;padding:12px 14px}.kpis b{display:block;font-size:22px}.kpis span{font-size:13px;color:#4A4F55}.gr{display:flex!important;gap:10px;font-weight:400!important;border-top:1px solid #EEE;padding:10px 0;margin:0!important}.gr input{margin-top:4px}.qnav{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px}.qnav a{background:#F3F4F4;border-radius:99px;padding:8px 14px;font-weight:600;font-size:14px;color:#1B1D1F;text-decoration:none}.qnav a:hover{background:#EAF4EE}.qnav b{background:#C8102E;color:#fff;border-radius:99px;padding:1px 7px;margin-left:4px;font-size:12px}fieldset{scroll-margin-top:16px}.bar{position:sticky;bottom:0;background:#fff;padding:14px 0;border-top:1px solid #E4E2DC}.adm form .btn{margin-top:12px}'
    . '.hero{display:flex;gap:20px;align-items:center;justify-content:space-between;background:#EAF4EE;border-radius:16px;padding:20px 24px;margin:0 0 20px}.hero h2{margin:0 0 4px;font-size:20px}.hero p{margin:0;color:#33403A}'
    . '.rs{display:flex;gap:16px;justify-content:space-between;border-top:1px solid #EEE;padding:14px 0}.rs p{margin:6px 0 0}.rs-acc{display:flex;gap:8px;align-items:flex-start}.rs-acc .btn{margin:0;height:38px;padding:0 14px;font-size:14px}'
    . '.tag{font-size:12px;font-weight:700;padding:2px 8px;border-radius:99px;background:#EEE}.t-pendiente{background:#FFF3D6;color:#7A5200}.t-aprobada,.t-pagado,.t-entregado{background:#EAF4EE;color:#0A5A2E}.t-enviado{background:#E8F1FA;color:#13609F}.t-anulado,.t-rechazado,.t-suspendido{background:#FBEBED;color:#9B1628}.t-aprobado{background:#EAF4EE;color:#0A5A2E}'
    . '@media(max-width:640px){.hero,.rs{flex-direction:column;align-items:flex-start}}</style></head><body><div class="adm">'
    . '<header><a href="/"><img src="/assets/logo.png?v=2" alt="Innova Store"></a>' . ($logged ? '<a href="?salir=1">Cerrar sesión</a>' : '') . '</header>'
    . '<h1>' . h($title) . '</h1>' . $body . '</div></body></html>';
  exit;
}
