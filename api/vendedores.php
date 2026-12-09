<?php
// Cuentas de vendedores del marketplace: registro (con RUT), entrada, estado de aprobación y datos.
require __DIR__ . '/../lib/comun.php';
header('Cache-Control: no-store');
sesion_vendedor();
$a = (string)($_GET['a'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orig = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    $oh = parse_url($orig, PHP_URL_HOST) . (parse_url($orig, PHP_URL_PORT) ? ':' . parse_url($orig, PHP_URL_PORT) : '');
    if ($orig !== '' && strcasecmp($oh, (string)($_SERVER['HTTP_HOST'] ?? '')) !== 0) json_out(['ok' => false], 403);
}
// El registro llega como formulario (por el archivo del RUT); lo demás como JSON
$in = stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_POST;

$CAMPOS = ['empresa' => 120, 'nit' => 30, 'tipo' => 20, 'contacto' => 80, 'documento' => 20, 'telefono' => 20, 'ciudad' => 60, 'direccion' => 160,
    'categoria' => 40, 'descripcion' => 600, 'web' => 200, 'banco' => 60, 'tipo_cuenta' => 20, 'cuenta' => 30, 'titular' => 120];
$limpio = function (array $in) use ($CAMPOS) { $d = []; foreach ($CAMPOS as $k => $m) $d[$k] = mb_substr(trim(strip_tags((string)($in[$k] ?? ''))), 0, $m); $d['cuenta'] = preg_replace('/[^0-9\-]/', '', $d['cuenta']); return $d; };
$publico = function (array $v) {
    $d = $v['datos']; $c = (string)($d['cuenta'] ?? '');
    $d['cuenta'] = $c !== '' ? '•••• ' . substr(preg_replace('/\D/', '', $c), -4) : ''; // nunca se devuelve completa
    return ['correo' => $v['correo'], 'estado' => $v['estado'], 'motivo' => $v['motivo'] ?? '', 'creada' => $v['creada'], 'rut' => !empty($v['rut']), 'datos' => $d];
};
function lim(string $t): void {
    $db = readj(F_SELLERS); $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'x') . $t);
    $l = array_values(array_filter($db['lim'][$ip] ?? [], fn($x) => $x > time() - 900));
    if (count($l) >= 8) json_out(['ok' => false, 'error' => 'Demasiados intentos. Espera 15 minutos.'], 429);
    $l[] = time(); $db['lim'][$ip] = $l; writej(F_SELLERS, $db);
}

if ($a === 'yo') { $v = vendedor_actual(); json_out(['ok' => true, 'vendedor' => $v ? $publico($v) : null, 'comision' => COMISION * 100]); }

if ($a === 'registro') {
    lim('reg');
    $m = mb_strtolower(trim((string)($in['correo'] ?? ''))); $p = (string)($in['clave'] ?? '');
    $d = $limpio($in);
    $err = [];
    if (mb_strlen($d['empresa']) < 2) $err[] = 'el nombre de la empresa o tienda';
    if (mb_strlen($d['contacto']) < 3) $err[] = 'el nombre del responsable';
    if (strlen(preg_replace('/\D/', '', $d['nit'] . $d['documento'])) < 6) $err[] = 'el NIT o la cédula';
    if (strlen(preg_replace('/\D/', '', $d['telefono'])) < 10) $err[] = 'un celular de 10 dígitos';
    if ($d['ciudad'] === '') $err[] = 'la ciudad desde donde despachas';
    if (!filter_var($m, FILTER_VALIDATE_EMAIL)) $err[] = 'un correo válido';
    if (mb_strlen($p) < 8) $err[] = 'una contraseña de al menos 8 caracteres';
    if ($err) json_out(['ok' => false, 'error' => 'Falta ' . implode(', ', $err) . '.'], 400);
    if (empty($in['acepto'])) json_out(['ok' => false, 'error' => 'Debes aceptar el contrato de vendedores y la política de datos.'], 400);
    $db = readj(F_SELLERS);
    foreach ($db['cuentas'] ?? [] as $v) if ($v['correo'] === $m) json_out(['ok' => false, 'error' => 'Ya existe una cuenta de vendedor con ese correo.'], 409);
    $rut = '';
    if (!empty($_FILES['rut']['name'])) { [$rut, $e] = guardar_doc($_FILES['rut']); if (!$rut) json_out(['ok' => false, 'error' => $e], 400); }
    $id = 'S' . strtoupper(bin2hex(random_bytes(5)));
    $db['cuentas'][$id] = ['correo' => $m, 'hash' => password_hash($p, PASSWORD_DEFAULT), 'estado' => 'pendiente', 'creada' => date('c'), 'acepto' => date('c'), 'rut' => $rut, 'datos' => $d];
    if (!writej(F_SELLERS, $db)) json_out(['ok' => false, 'error' => 'No pudimos crear la cuenta.'], 500);
    session_regenerate_id(true); $_SESSION['vid'] = $id;
    avisar('Nuevo vendedor por aprobar: ' . $d['empresa'], "Empresa: {$d['empresa']}\nNIT/CC: {$d['nit']} {$d['documento']}\nResponsable: {$d['contacto']}\nCelular: {$d['telefono']}\nCorreo: $m\nCiudad: {$d['ciudad']}\nCategoría: {$d['categoria']}\n\n{$d['descripcion']}\n\nApruébalo en https://" . ($_SERVER['HTTP_HOST'] ?? '') . '/admin/');
    json_out(['ok' => true, 'vendedor' => $publico($db['cuentas'][$id])]);
}

if ($a === 'entrar') {
    lim('ent');
    $m = mb_strtolower(trim((string)($in['correo'] ?? ''))); $p = (string)($in['clave'] ?? '');
    foreach (readj(F_SELLERS)['cuentas'] ?? [] as $id => $v)
        if ($v['correo'] === $m && password_verify($p, $v['hash'])) { session_regenerate_id(true); $_SESSION['vid'] = $id; json_out(['ok' => true, 'vendedor' => $publico($v)]); }
    json_out(['ok' => false, 'error' => 'Correo o contraseña incorrectos.'], 401);
}
if ($a === 'salir') { $_SESSION = []; session_destroy(); json_out(['ok' => true]); }

if ($a === 'olvido') {
    lim('olv');
    $m = mb_strtolower(trim((string)($in['correo'] ?? ''))); $db = readj(F_SELLERS);
    foreach ($db['cuentas'] ?? [] as $id => $v) {
        if ($v['correo'] !== $m) continue;
        $tok = bin2hex(random_bytes(24)); $db['cuentas'][$id]['reset'] = ['h' => hash('sha256', $tok), 't' => time() + 3600]; writej(F_SELLERS, $db);
        enviar_correo($m, 'Recupera tu contraseña de vendedor · Innova Store', "Hola,\n\nPara crear una contraseña nueva entra a este enlace (vence en 1 hora):\nhttps://" . ($_SERVER['HTTP_HOST'] ?? '') . "/vendedores/?restablecer=$tok&c=$id\n\nSi no lo pediste, ignora este correo.\n\nInnova Store");
        break;
    }
    json_out(['ok' => true]);
}
if ($a === 'restablecer') {
    lim('res');
    $id = preg_replace('/[^A-Z0-9]/', '', (string)($in['c'] ?? '')); $tok = (string)($in['token'] ?? ''); $p = (string)($in['clave'] ?? '');
    $db = readj(F_SELLERS); $v = $db['cuentas'][$id] ?? null;
    if (!$v || empty($v['reset']) || $v['reset']['t'] < time() || !hash_equals($v['reset']['h'], hash('sha256', $tok))) json_out(['ok' => false, 'error' => 'El enlace venció o no es válido. Pide uno nuevo.'], 400);
    if (mb_strlen($p) < 8) json_out(['ok' => false, 'error' => 'La contraseña debe tener al menos 8 caracteres.'], 400);
    $db['cuentas'][$id]['hash'] = password_hash($p, PASSWORD_DEFAULT); unset($db['cuentas'][$id]['reset']); writej(F_SELLERS, $db);
    session_regenerate_id(true); $_SESSION['vid'] = $id; json_out(['ok' => true]);
}

$yo = vendedor_actual();
if (!$yo) json_out(['ok' => false, 'error' => 'Entra a tu cuenta de vendedor.'], 401);

if ($a === 'guardar') {
    $db = readj(F_SELLERS); $old = $db['cuentas'][$yo['id']]['datos'];
    $d = $limpio($in);
    if ($d['cuenta'] === '') $d['cuenta'] = $old['cuenta'] ?? ''; // vacío = conservar la cuenta bancaria
    $db['cuentas'][$yo['id']]['datos'] = $d;
    if (!empty($_FILES['rut']['name'])) { [$rut, $e] = guardar_doc($_FILES['rut']); if (!$rut) json_out(['ok' => false, 'error' => $e], 400); $db['cuentas'][$yo['id']]['rut'] = $rut; }
    if ($yo['estado'] === 'rechazado') { $db['cuentas'][$yo['id']]['estado'] = 'pendiente'; avisar('Vendedor actualizó sus datos: ' . $d['empresa'], 'Revísalo de nuevo en https://' . ($_SERVER['HTTP_HOST'] ?? '') . '/admin/'); }
    json_out(writej(F_SELLERS, $db) ? ['ok' => true, 'vendedor' => $publico($db['cuentas'][$yo['id']])] : ['ok' => false, 'error' => 'No pudimos guardar.']);
}
json_out(['ok' => false], 404);
