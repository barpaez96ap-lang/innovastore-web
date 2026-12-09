<?php
// Cuentas de clientes: registro, entrada, datos guardados, mis pedidos y recuperar contraseña.
require __DIR__ . '/../lib/comun.php';
header('Cache-Control: no-store');
sesion_cliente();
$a = (string)($_GET['a'] ?? '');
$in = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Solo JSON del mismo sitio (protege contra envíos desde otras páginas)
    if (stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === false) json_out(['ok' => false], 415);
    $orig = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $oh = parse_url($orig, PHP_URL_HOST) . (parse_url($orig, PHP_URL_PORT) ? ':' . parse_url($orig, PHP_URL_PORT) : '');
    if ($orig !== '' && strcasecmp($oh, (string)($_SERVER['HTTP_HOST'] ?? '')) !== 0) json_out(['ok' => false], 403);
    $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
}
$CAMPOS = ['nombre' => 80, 'documento' => 20, 'telefono' => 20, 'ciudad' => 60, 'direccion' => 160];
$publico = fn($c) => ['correo' => $c['correo'], 'datos' => $c['datos'] ?? []];
$correo = fn($v) => mb_strtolower(trim((string)$v));

function fecha_ok($v): string {
    $v = (string)$v; if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m)) return '';
    return (checkdate((int)$m[2], (int)$m[3], (int)$m[1]) && (int)$m[1] >= 1920 && $v <= date('Y-m-d')) ? $v : '';
}
function limite(string $tipo): void {
    $db = readj(F_CLIENTES); $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'x') . $tipo);
    $l = array_values(array_filter($db['lim'][$ip] ?? [], fn($t) => $t > time() - 900));
    if (count($l) >= 8) json_out(['ok' => false, 'error' => 'Demasiados intentos. Espera 15 minutos.'], 429);
    $l[] = time(); $db['lim'][$ip] = $l;
    foreach ($db['lim'] ?? [] as $k => $v) if (!array_filter($v, fn($t) => $t > time() - 900)) unset($db['lim'][$k]);
    writej(F_CLIENTES, $db);
}

if ($a === 'yo') { $c = cliente_actual(); json_out(['ok' => true, 'cliente' => $c ? $publico($c) : null]); }

if ($a === 'registro') {
    limite('reg');
    $m = $correo($in['correo'] ?? ''); $p = (string)($in['clave'] ?? ''); $n = mb_substr(trim(strip_tags((string)($in['nombre'] ?? ''))), 0, 80);
    if (!filter_var($m, FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Escribe un correo válido.'], 400);
    if (mb_strlen($p) < 8) json_out(['ok' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres.'], 400);
    if (mb_strlen($n) < 3) json_out(['ok' => false, 'error' => 'Escribe tu nombre.'], 400);
    if (empty($in['acepto'])) json_out(['ok' => false, 'error' => 'Debes aceptar los términos y la política de datos.'], 400);
    $db = readj(F_CLIENTES);
    foreach ($db['cuentas'] ?? [] as $c) if ($c['correo'] === $m) json_out(['ok' => false, 'error' => 'Ya existe una cuenta con ese correo. Entra o recupera tu contraseña.'], 409);
    $id = bin2hex(random_bytes(8));
    $db['cuentas'][$id] = ['correo' => $m, 'hash' => password_hash($p, PASSWORD_DEFAULT), 'creada' => date('c'), 'acepto' => date('c'), 'datos' => ['nombre' => $n, 'nacimiento' => fecha_ok($in['nacimiento'] ?? '')]];
    if (!writej(F_CLIENTES, $db)) json_out(['ok' => false, 'error' => 'No pudimos crear la cuenta.'], 500);
    session_regenerate_id(true); $_SESSION['cid'] = $id;
    json_out(['ok' => true, 'cliente' => $publico($db['cuentas'][$id])]);
}

if ($a === 'entrar') {
    limite('ent');
    $m = $correo($in['correo'] ?? ''); $p = (string)($in['clave'] ?? '');
    foreach (readj(F_CLIENTES)['cuentas'] ?? [] as $id => $c) {
        if ($c['correo'] === $m && password_verify($p, $c['hash'])) { session_regenerate_id(true); $_SESSION['cid'] = $id; json_out(['ok' => true, 'cliente' => $publico($c)]); }
    }
    json_out(['ok' => false, 'error' => 'Correo o contraseña incorrectos.'], 401);
}

if ($a === 'salir') { $_SESSION = []; session_destroy(); json_out(['ok' => true]); }

if ($a === 'olvido') {
    limite('olv');
    $m = $correo($in['correo'] ?? ''); $db = readj(F_CLIENTES);
    foreach ($db['cuentas'] ?? [] as $id => $c) {
        if ($c['correo'] !== $m) continue;
        $tok = bin2hex(random_bytes(24));
        $db['cuentas'][$id]['reset'] = ['h' => hash('sha256', $tok), 't' => time() + 3600];
        writej(F_CLIENTES, $db);
        $url = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . '/cuenta/?restablecer=' . $tok . '&c=' . $id;
        $from = (string)(readj(F_CONTENIDO)['correo'] ?? 'info@innovastore.com.co');
        @mail($m, '=?UTF-8?B?' . base64_encode('Recupera tu contraseña · Innova Store') . '?=',
            "Hola,\n\nPara crear una contraseña nueva entra a este enlace (vence en 1 hora):\n$url\n\nSi no lo pediste, ignora este correo.\n\nInnova Store",
            "From: Innova Store <$from>\r\nContent-Type: text/plain; charset=UTF-8");
        break;
    }
    json_out(['ok' => true]); // misma respuesta exista o no la cuenta
}

if ($a === 'restablecer') {
    limite('res');
    $id = preg_replace('/[^a-f0-9]/', '', (string)($in['c'] ?? '')); $tok = (string)($in['token'] ?? ''); $p = (string)($in['clave'] ?? '');
    $db = readj(F_CLIENTES); $c = $db['cuentas'][$id] ?? null;
    if (!$c || empty($c['reset']) || $c['reset']['t'] < time() || !hash_equals($c['reset']['h'], hash('sha256', $tok))) json_out(['ok' => false, 'error' => 'El enlace venció o no es válido. Pide uno nuevo.'], 400);
    if (mb_strlen($p) < 8) json_out(['ok' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres.'], 400);
    $db['cuentas'][$id]['hash'] = password_hash($p, PASSWORD_DEFAULT); unset($db['cuentas'][$id]['reset']);
    writej(F_CLIENTES, $db); session_regenerate_id(true); $_SESSION['cid'] = $id;
    json_out(['ok' => true]);
}

// Lo que sigue necesita sesión
$yo = cliente_actual();
if (!$yo) json_out(['ok' => false, 'error' => 'Entra a tu cuenta.'], 401);

if ($a === 'guardar') {
    $d = [];
    foreach ($CAMPOS as $k => $max) $d[$k] = mb_substr(trim(strip_tags((string)($in[$k] ?? ''))), 0, $max);
    $d['nacimiento'] = fecha_ok($in['nacimiento'] ?? '');
    $db = readj(F_CLIENTES); $db['cuentas'][$yo['id']]['datos'] = $d;
    $np = (string)($in['clave_nueva'] ?? '');
    if ($np !== '') {
        if (!password_verify((string)($in['clave_actual'] ?? ''), $db['cuentas'][$yo['id']]['hash'])) json_out(['ok' => false, 'error' => 'La contraseña actual no es correcta.'], 400);
        if (mb_strlen($np) < 8) json_out(['ok' => false, 'error' => 'La contraseña nueva debe tener al menos 8 caracteres.'], 400);
        $db['cuentas'][$yo['id']]['hash'] = password_hash($np, PASSWORD_DEFAULT);
    }
    json_out(writej(F_CLIENTES, $db) ? ['ok' => true] : ['ok' => false, 'error' => 'No pudimos guardar.']);
}

if ($a === 'pedidos') {
    $l = array_values(array_filter(readj(F_PEDIDOS), fn($o) => ($o['cuenta'] ?? '') === $yo['id'] || mb_strtolower($o['cliente']['correo'] ?? '') === $yo['correo']));
    usort($l, fn($x, $y) => strcmp($y['creado'], $x['creado']));
    $MET = ['wompi' => 'Wompi', 'mercadopago' => 'Mercado Pago', 'nequi' => 'Nequi', 'whatsapp' => 'WhatsApp'];
    json_out(['ok' => true, 'pedidos' => array_map(fn($o) => ['ref' => $o['ref'], 'fecha' => $o['creado'], 'estado' => $o['estado'], 'metodo' => $MET[$o['metodo']] ?? $o['metodo'], 'total' => $o['total'], 'items' => array_map(fn($i) => ['titulo' => $i['titulo'], 'cant' => $i['cant']], $o['items']), 'guia' => $o['guia'] ?? ''], $l)]);
}

if ($a === 'borrar') {
    if (!password_verify((string)($in['clave'] ?? ''), $yo['hash'])) json_out(['ok' => false, 'error' => 'La contraseña no es correcta.'], 400);
    $db = readj(F_CLIENTES); unset($db['cuentas'][$yo['id']]); writej(F_CLIENTES, $db);
    $_SESSION = []; session_destroy(); json_out(['ok' => true]);
}
json_out(['ok' => false], 404);
