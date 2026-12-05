<?php
// Panel de edición de Innova Store: textos, imágenes de las tarjetas, contacto y pie de página.
// Lo guardado vive en /datos (fuera de Git), así que publicar una actualización no lo borra.
declare(strict_types=1);
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$ROOT = dirname(__DIR__);
$DATA = $ROOT . '/datos';
$IMG  = $DATA . '/img';
$CONTENT = $DATA . '/contenido.json';
$ADMIN   = $DATA . '/admin.json';
$TRIES   = $DATA . '/intentos.json';

foreach ([$DATA, $IMG] as $d) { if (!is_dir($d)) @mkdir($d, 0755, true); }
if (!is_file($DATA . '/.htaccess')) {
    @file_put_contents($DATA . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(json|php[0-9]?|phtml|phar|htaccess)$\">\nRequire all denied\n</FilesMatch>\n");
}

session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Strict']);
session_name('innova_admin');
session_start();

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function readj(string $f): array { return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : []; }
function writej(string $f, array $d): bool {
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) return false;
    return rename($tmp, $f);
}
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_ok(): bool { return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string)$_POST['csrf']); }

$DEF = readj($ROOT . '/contenido.default.json');

// Campos editables: clave => [etiqueta, tipo, grupo]
$FIELDS = [
  'titular' => ['Titular principal', 'textarea', 'Inicio'],
  'confianza1' => ['Franja: primer mensaje', 'text', 'Inicio'],
  'confianza2' => ['Franja: texto antes del número de WhatsApp', 'text', 'Inicio'],
  'bloque_hogar' => ['Título del bloque de Hogar', 'text', 'Inicio'],
  'bloque_repuestos' => ['Título del bloque de Repuestos', 'text', 'Inicio'],
  'bloque_equipos' => ['Título del bloque de Equipos', 'text', 'Inicio'],
];
foreach ([1 => 'Tarjeta Hogar', 2 => 'Tarjeta Repuestos', 3 => 'Tarjeta Equipos'] as $i => $g) {
  $FIELDS["t{$i}_etiqueta"] = ['Etiqueta pequeña', 'text', $g];
  $FIELDS["t{$i}_titulo"]   = ['Título', 'text', $g];
  $FIELDS["t{$i}_texto"]    = ['Texto', 'textarea', $g];
  $FIELDS["t{$i}_boton"]    = ['Texto del botón', 'text', $g];
  $FIELDS["t{$i}_imagen"]   = ['Imagen', 'img', $g];
}
$FIELDS += [
  'whatsapp' => ['Número de WhatsApp (10 dígitos)', 'tel', 'Contacto'],
  'correo' => ['Correo', 'email', 'Contacto'],
  'pie_frase' => ['Frase debajo del logo', 'textarea', 'Pie de página'],
  'pie_envios' => ['Línea de envíos', 'text', 'Pie de página'],
  'instagram' => ['Enlace de Instagram (vacío = no se muestra)', 'url', 'Pie de página'],
  'facebook' => ['Enlace de Facebook (vacío = no se muestra)', 'url', 'Pie de página'],
  'tiktok' => ['Enlace de TikTok (vacío = no se muestra)', 'url', 'Pie de página'],
  'pie_copy' => ['Línea final (©)', 'text', 'Pie de página'],
];

$msg = ''; $err = '';
$admin = readj($ADMIN);
$ip = $_SERVER['REMOTE_ADDR'] ?? 'x';

// Cerrar sesión
if (isset($_GET['salir'])) { $_SESSION = []; session_destroy(); header('Location: /admin/'); exit; }

// Primera vez: crear la contraseña
if (empty($admin['hash'])) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $p = (string)($_POST['p1'] ?? ''); $p2 = (string)($_POST['p2'] ?? '');
    if (mb_strlen($p) < 10) $err = 'La contraseña debe tener al menos 10 caracteres.';
    elseif ($p !== $p2) $err = 'Las contraseñas no coinciden.';
    elseif (!writej($ADMIN, ['hash' => password_hash($p, PASSWORD_DEFAULT)])) $err = 'No se pudo guardar. Revisa los permisos de la carpeta del sitio.';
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
if (empty($_SESSION['ok'])) {
  $t = readj($TRIES); $mine = $t[$ip] ?? ['n' => 0, 't' => 0];
  $locked = $mine['n'] >= 5 && time() - $mine['t'] < 900;
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && !$locked) {
    if (password_verify((string)($_POST['p'] ?? ''), $admin['hash'])) {
      unset($t[$ip]); writej($TRIES, $t);
      session_regenerate_id(true); $_SESSION['ok'] = true; header('Location: /admin/'); exit;
    }
    sleep(1);
    $mine = ['n' => ($mine['n'] ?? 0) + 1, 't' => time()]; $t[$ip] = $mine; writej($TRIES, $t);
    $err = 'Contraseña incorrecta.';
    $locked = $mine['n'] >= 5;
  }
  if ($locked) $err = 'Demasiados intentos. Espera 15 minutos y vuelve a intentar.';
  page('Entrar al panel', ($err ? '<p class="err">' . h($err) . '</p>' : '')
    . '<form method="post"><input type="hidden" name="csrf" value="' . h(csrf()) . '">'
    . '<label>Contraseña<input type="password" name="p" autocomplete="current-password" required autofocus></label>'
    . '<button class="btn b-hogar">Entrar</button></form>');
}

// Guardar cambios
$saved = readj($CONTENT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { $err = 'La sesión expiró. Vuelve a intentarlo.'; }
  else {
    $new = $saved; $problems = [];
    foreach ($FIELDS as $k => [$label, $type, $g]) {
      if ($type === 'img') {
        if (!empty($_POST[$k . '_quitar'])) { delimg($saved[$k] ?? '', $IMG); unset($new[$k]); continue; }
        $f = $_FILES[$k] ?? null;
        if ($f && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
          if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 4 * 1024 * 1024) { $problems[] = "$g: la imagen no se pudo subir (máximo 4 MB)."; continue; }
          $info = @getimagesize($f['tmp_name']);
          $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
          if (!$ext) { $problems[] = "$g: la imagen debe ser JPG, PNG o WEBP."; continue; }
          $name = bin2hex(random_bytes(8)) . '.' . $ext;
          if (!move_uploaded_file($f['tmp_name'], "$IMG/$name")) { $problems[] = "$g: no se pudo guardar la imagen."; continue; }
          @chmod("$IMG/$name", 0644);
          delimg($saved[$k] ?? '', $IMG);
          $new[$k] = "/datos/img/$name";
        }
        continue;
      }
      $v = trim(strip_tags((string)($_POST[$k] ?? '')));
      $v = mb_substr($v, 0, $type === 'textarea' ? 400 : 200);
      if ($type === 'tel') { $v = preg_replace('/\D/', '', $v); if ($v !== '' && (strlen($v) < 10 || strlen($v) > 12)) { $problems[] = 'El WhatsApp debe tener 10 dígitos.'; continue; } }
      if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $problems[] = 'El correo no es válido.'; continue; }
      if ($type === 'url' && $v !== '' && !preg_match('~^https://[^\s"<>]+$~i', $v)) { $problems[] = "$label: debe empezar por https://"; continue; }
      if ($v === '' && $type !== 'url') { unset($new[$k]); continue; } // vacío = vuelve al texto original
      $new[$k] = $v;
    }
    $p = (string)($_POST['nueva'] ?? '');
    if ($p !== '') {
      if (mb_strlen($p) < 10) $problems[] = 'La nueva contraseña debe tener al menos 10 caracteres.';
      elseif ($p !== (string)($_POST['nueva2'] ?? '')) $problems[] = 'Las contraseñas nuevas no coinciden.';
      else writej($ADMIN, ['hash' => password_hash($p, PASSWORD_DEFAULT)]);
    }
    if (writej($CONTENT, $new)) { $saved = $new; $msg = 'Cambios guardados. Ya se ven en la página.'; }
    else $err = 'No se pudo guardar. Revisa los permisos de la carpeta del sitio.';
    if ($problems) $err = trim($err . ' ' . implode(' ', $problems));
  }
}
if (isset($_GET['listo'])) $msg = 'Contraseña creada. Ya puedes editar la página.';

function delimg(string $path, string $dir): void {
  if (preg_match('~^/datos/img/([a-f0-9]{16}\.(jpg|png|webp))$~', $path, $m)) @unlink("$dir/{$m[1]}");
}

// Formulario
$val = fn($k) => $saved[$k] ?? $DEF[$k] ?? '';
$out = ($msg ? '<p class="ok" role="status">' . h($msg) . '</p>' : '') . ($err ? '<p class="err" role="alert">' . h($err) . '</p>' : '');
$out .= '<p class="hint">Si dejas un texto vacío, vuelve al texto original. Los productos y precios se editan en Hostinger → Comercio electrónico.</p>';
$out .= '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="' . h(csrf()) . '">';
$cur = null;
foreach ($FIELDS as $k => [$label, $type, $g]) {
  if ($g !== $cur) { if ($cur !== null) $out .= '</fieldset>'; $out .= '<fieldset><legend>' . h($g) . '</legend>'; $cur = $g; }
  $id = 'f_' . $k;
  if ($type === 'img') {
    $src = $val($k);
    $out .= '<div class="imgf"><span class="lbl">' . h($label) . '</span><div class="prev" style="background-image:url(\'' . h($src) . '\')"></div>'
      . '<label>Cambiar imagen (JPG, PNG o WEBP, máx. 4 MB)<input type="file" name="' . h($k) . '" accept="image/jpeg,image/png,image/webp"></label>'
      . (isset($saved[$k]) ? '<label class="chk"><input type="checkbox" name="' . h($k) . '_quitar" value="1"> Volver a la imagen original</label>' : '') . '</div>';
  } elseif ($type === 'textarea') {
    $out .= '<label for="' . $id . '">' . h($label) . '</label><textarea id="' . $id . '" name="' . h($k) . '" rows="3">' . h($val($k)) . '</textarea>';
  } else {
    $t = ['tel' => 'tel', 'email' => 'email', 'url' => 'url'][$type] ?? 'text';
    $out .= '<label for="' . $id . '">' . h($label) . '</label><input id="' . $id . '" type="' . $t . '" name="' . h($k) . '" value="' . h($val($k)) . '">';
  }
}
$out .= '</fieldset><fieldset><legend>Cambiar contraseña (opcional)</legend>'
  . '<label for="nv">Nueva contraseña</label><input id="nv" type="password" name="nueva" autocomplete="new-password">'
  . '<label for="nv2">Repítela</label><input id="nv2" type="password" name="nueva2" autocomplete="new-password"></fieldset>'
  . '<div class="bar"><button class="btn b-hogar">Guardar cambios</button> <a class="btn b-dark" href="/" target="_blank" rel="noopener">Ver página</a></div></form>';
page('Editar la página', $out, true);

function page(string $title, string $body, bool $logged = false): void {
  echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">'
    . '<title>' . h($title) . ' · Innova Store</title><link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="/assets/site.css?v=5">'
    . '<style>.adm{max-width:760px;margin:0 auto;padding:24px}.adm header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:8px}.adm header img{height:56px}'
    . '.adm h1{font-size:28px;margin:8px 0 16px}fieldset{border:1px solid #E4E2DC;border-radius:14px;padding:16px 20px 20px;margin:0 0 20px}legend{font-weight:800;padding:0 8px;color:#0E713B}'
    . '.adm label{display:block;font-weight:600;font-size:14px;margin:14px 0 6px}.adm input[type=text],.adm input[type=tel],.adm input[type=email],.adm input[type=url],.adm input[type=password],.adm textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #CFCCC4;border-radius:10px;font:inherit;font-size:15px}'
    . '.adm input[type=file]{display:block;margin-top:6px;font-weight:400}.imgf{margin-top:14px}.lbl{font-weight:600;font-size:14px}.prev{height:150px;border:1px solid #E4E2DC;border-radius:12px;background:#fff center/contain no-repeat;margin:6px 0}'
    . '.chk{font-weight:400!important}.ok{background:#EAF4EE;color:#0A5A2E;padding:12px 16px;border-radius:10px;font-weight:600}.err{background:#FBEBED;color:#9B1628;padding:12px 16px;border-radius:10px;font-weight:600}'
    . '.hint{color:#4A4F55;font-size:14px}.bar{position:sticky;bottom:0;background:#fff;padding:14px 0;border-top:1px solid #E4E2DC}.adm form .btn{margin-top:12px}</style></head><body><div class="adm">'
    . '<header><a href="/"><img src="/assets/logo.png" alt="Innova Store"></a>' . ($logged ? '<a href="?salir=1">Cerrar sesión</a>' : '') . '</header>'
    . '<h1>' . h($title) . '</h1>' . $body . '</div></body></html>';
  exit;
}
