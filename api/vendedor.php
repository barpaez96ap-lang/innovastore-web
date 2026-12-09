<?php
// Solicitud para vender en Innova Store (etapa piloto: la revisamos a mano).
require __DIR__ . '/../lib/comun.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$d = [];
foreach (['empresa' => 120, 'nit' => 30, 'contacto' => 80, 'telefono' => 20, 'correo' => 120, 'ciudad' => 60, 'categoria' => 40, 'productos' => 800, 'web' => 200, 'cantidad' => 30] as $k => $max)
    $d[$k] = mb_substr(trim(strip_tags((string)($in[$k] ?? ''))), 0, $max);
if (mb_strlen($d['empresa']) < 2 || mb_strlen($d['contacto']) < 3) json_out(['ok' => false, 'error' => 'Escribe la empresa y el nombre de contacto.'], 400);
if (strlen(preg_replace('/\D/', '', $d['telefono'])) < 10) json_out(['ok' => false, 'error' => 'Escribe un celular de 10 dígitos.'], 400);
if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Escribe un correo válido.'], 400);
if (mb_strlen($d['productos']) < 10) json_out(['ok' => false, 'error' => 'Cuéntanos qué productos vendes.'], 400);
if (empty($in['acepto'])) json_out(['ok' => false, 'error' => 'Debes autorizar el tratamiento de datos.'], 400);
$db = readj(F_VENDEDORES);
$ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x');
$rec = array_filter($db, fn($v) => ($v['ip'] ?? '') === $ip && strtotime($v['creada']) > time() - 3600);
if (count($rec) >= 3) json_out(['ok' => false, 'error' => 'Ya recibimos tu solicitud. Te contactaremos pronto.'], 429);
$id = 'V' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));
$db[$id] = $d + ['id' => $id, 'estado' => 'nueva', 'creada' => date('c'), 'ip' => $ip];
$ok = writej(F_VENDEDORES, $db);
if ($ok) avisar('Nueva solicitud de vendedor: ' . $d['empresa'], "Empresa: {$d['empresa']}\nContacto: {$d['contacto']}\nCelular: {$d['telefono']}\nCorreo: {$d['correo']}\nCiudad: {$d['ciudad']}\nProductos: {$d['productos']}\n\nRevísala en https://" . ($_SERVER['HTTP_HOST'] ?? '') . '/admin/');
json_out($ok ? ['ok' => true, 'id' => $id] : ['ok' => false, 'error' => 'No pudimos guardar la solicitud.'], 200);
