<?php
// Recomendaciones: GET devuelve las aprobadas; POST recibe una nueva con la cuenta de Google verificada.
require __DIR__ . '/../lib/comun.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $l = array_values(array_filter(readj(F_RESENAS)['lista'] ?? [], fn($r) => ($r['estado'] ?? '') === 'aprobada'));
    usort($l, fn($a, $b) => strcmp($b['creada'] ?? '', $a['creada'] ?? ''));
    $pub = array_map(fn($r) => ['nombre' => $r['nombre'], 'estrellas' => (int)$r['estrellas'], 'texto' => $r['texto'], 'fecha' => $r['fecha']], $l);
    $prom = $pub ? round(array_sum(array_column($pub, 'estrellas')) / count($pub), 1) : 0;
    json_out(['promedio' => $prom, 'lista' => $pub]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);

$cfg = readj(F_CONTENIDO); $cid = (string)($cfg['google_client_id'] ?? '');
if ($cid === '') json_out(['ok' => false, 'error' => 'Las recomendaciones todavía no están activas.'], 400);

$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$cred = (string)($in['credential'] ?? '');
$est = (int)($in['estrellas'] ?? 0);
$txt = limpiar_txt($in['texto'] ?? '', 600);
if ($est < 1 || $est > 5) json_out(['ok' => false, 'error' => 'Elige de 1 a 5 estrellas.'], 400);
if (mb_strlen($txt) < 10) json_out(['ok' => false, 'error' => 'Escribe un comentario de al menos 10 caracteres.'], 400);
if ($cred === '' || strlen($cred) > 4096) json_out(['ok' => false, 'error' => 'Vuelve a entrar con Google.'], 400);

// Límite por IP: 5 envíos por hora
$ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x');
$all = readj(F_RESENAS); $lim = $all['limite'] ?? [];
$lim = array_filter($lim, fn($t) => is_array($t) && count(array_filter($t, fn($x) => $x > time() - 3600)) > 0);
$mine = array_values(array_filter($lim[$ip] ?? [], fn($x) => $x > time() - 3600));
if (count($mine) >= 5) json_out(['ok' => false, 'error' => 'Demasiados envíos. Intenta más tarde.'], 429);

// Verificación del token con Google
$url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($cred);
$raw = false;
if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => true]);
    $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200) $raw = false;
} else {
    $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
}
$tok = $raw ? (json_decode($raw, true) ?: []) : [];
$okIss = in_array($tok['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
if (!$tok || ($tok['aud'] ?? '') !== $cid || !$okIss || (int)($tok['exp'] ?? 0) < time() || (string)($tok['email_verified'] ?? '') !== 'true' || empty($tok['sub'])) {
    json_out(['ok' => false, 'error' => 'No pudimos verificar tu cuenta de Google. Intenta de nuevo.'], 401);
}

// Nombre visible: nombre + inicial del apellido
$nom = trim((string)($tok['given_name'] ?? ''));
$ape = trim((string)($tok['family_name'] ?? ''));
if ($nom === '') $nom = trim(explode(' ', (string)($tok['name'] ?? 'Cliente'))[0]);
$vis = limpiar_txt($nom . ($ape !== '' ? ' ' . mb_substr($ape, 0, 1) . '.' : ''), 60);

$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
date_default_timezone_set('America/Bogota');
$lista = $all['lista'] ?? [];
$sub = hash('sha256', (string)$tok['sub']);
$lista = array_values(array_filter($lista, fn($r) => ($r['sub'] ?? '') !== $sub)); // una por persona: la nueva reemplaza la anterior
$lista[] = ['id' => bin2hex(random_bytes(6)), 'sub' => $sub, 'nombre' => $vis, 'estrellas' => $est, 'texto' => $txt,
    'fecha' => date('j') . ' de ' . $meses[(int)date('n') - 1] . ' de ' . date('Y'), 'creada' => date('c'), 'estado' => 'pendiente'];
$mine[] = time(); $lim[$ip] = $mine;
$all['lista'] = $lista; $all['limite'] = $lim;
if (!writej(F_RESENAS, $all)) json_out(['ok' => false, 'error' => 'No pudimos guardarla. Intenta más tarde.'], 500);
json_out(['ok' => true]);
