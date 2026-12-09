<?php
// Panel de Innova Store: acceso, contacto y pie de página, recomendaciones y contraseña.
// El inicio se edita en /admin/editor.php. Lo guardado vive en /datos (fuera de Git).
require __DIR__ . '/../lib/comun.php';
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
      header('Location: ' . (($_GET['ir'] ?? '') === 'editor' ? '/admin/editor.php' : '/admin/')); exit;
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

// Recomendaciones
$lista = $res['lista'] ?? [];
usort($lista, fn($a, $b) => strcmp($b['creada'] ?? '', $a['creada'] ?? ''));
$pend = array_filter($lista, fn($r) => ($r['estado'] ?? '') === 'pendiente');
$out .= '<fieldset><legend>Recomendaciones' . ($pend ? ' · ' . count($pend) . ' por revisar' : '') . '</legend>';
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
$out .= '<form method="post"><input type="hidden" name="csrf" value="' . $tok . '">';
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
    . '<title>' . h($title) . ' · Innova Store</title><link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/site.css?v=11">'
    . '<style>.adm{max-width:780px;margin:0 auto;padding:24px}.adm header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:8px}.adm header img{height:56px}'
    . '.adm h1{font-size:28px;margin:8px 0 16px}fieldset{border:1px solid #E4E2DC;border-radius:14px;padding:16px 20px 20px;margin:0 0 20px}legend{font-weight:800;padding:0 8px;color:#0E713B}'
    . '.adm label{display:block;font-weight:600;font-size:14px;margin:14px 0 6px}.adm input[type=text],.adm input[type=tel],.adm input[type=email],.adm input[type=url],.adm input[type=password],.adm textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #CFCCC4;border-radius:10px;font:inherit;font-size:15px}'
    . '.ok{background:#EAF4EE;color:#0A5A2E;padding:12px 16px;border-radius:10px;font-weight:600}.err{background:#FBEBED;color:#9B1628;padding:12px 16px;border-radius:10px;font-weight:600}'
    . '.hint{color:#4A4F55;font-size:14px}.bar{position:sticky;bottom:0;background:#fff;padding:14px 0;border-top:1px solid #E4E2DC}.adm form .btn{margin-top:12px}'
    . '.hero{display:flex;gap:20px;align-items:center;justify-content:space-between;background:#EAF4EE;border-radius:16px;padding:20px 24px;margin:0 0 20px}.hero h2{margin:0 0 4px;font-size:20px}.hero p{margin:0;color:#33403A}'
    . '.rs{display:flex;gap:16px;justify-content:space-between;border-top:1px solid #EEE;padding:14px 0}.rs p{margin:6px 0 0}.rs-acc{display:flex;gap:8px;align-items:flex-start}.rs-acc .btn{margin:0;height:38px;padding:0 14px;font-size:14px}'
    . '.tag{font-size:12px;font-weight:700;padding:2px 8px;border-radius:99px;background:#EEE}.t-pendiente{background:#FFF3D6;color:#7A5200}.t-aprobada{background:#EAF4EE;color:#0A5A2E}'
    . '@media(max-width:640px){.hero,.rs{flex-direction:column;align-items:flex-start}}</style></head><body><div class="adm">'
    . '<header><a href="/"><img src="/assets/logo.png" alt="Innova Store"></a>' . ($logged ? '<a href="?salir=1">Cerrar sesión</a>' : '') . '</header>'
    . '<h1>' . h($title) . '</h1>' . $body . '</div></body></html>';
  exit;
}
