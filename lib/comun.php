<?php
// Funciones compartidas del panel, el editor y las API. No se abre directamente (lib/.htaccess lo bloquea).
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
define('DATOS', RAIZ . '/datos');
define('IMGDIR', DATOS . '/img');
define('F_CONTENIDO', DATOS . '/contenido.json');
define('F_ADMIN', DATOS . '/admin.json');
define('F_INTENTOS', DATOS . '/intentos.json');
define('F_RESENAS', DATOS . '/resenas.json');
define('F_GOOGLE', DATOS . '/google.json');
define('F_PAGOS', DATOS . '/pagos.json');
define('F_PEDIDOS', DATOS . '/pedidos.json');
define('F_CLIENTES', DATOS . '/clientes.json');
define('F_VENDEDORES', DATOS . '/vendedores.json');
define('F_SELLERS', DATOS . '/sellers.json');
define('DOCSDIR', DATOS . '/docs');
define('COMISION', 0.10);
function sesion_vendedor(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 14, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_name('innova_vendedor');
    session_start();
}
function vendedor_actual(): ?array {
    sesion_vendedor();
    $id = (string)($_SESSION['vid'] ?? '');
    $v = $id !== '' ? (readj(F_SELLERS)['cuentas'][$id] ?? null) : null;
    return $v ? $v + ['id' => $id] : null;
}
// Guarda un documento (PDF o imagen) en una carpeta privada que solo se abre desde el panel.
function guardar_doc(array $f): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [null, 'El archivo no se pudo subir.'];
    if ($f['size'] > 5 * 1024 * 1024) return [null, 'El archivo pesa más de 5 MB.'];
    $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 5);
    $ext = str_starts_with($head, '%PDF-') ? 'pdf' : ([IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][@getimagesize($f['tmp_name'])[2] ?? 0] ?? null);
    if (!$ext) return [null, 'El RUT debe ser PDF, JPG o PNG.'];
    if (!is_dir(DOCSDIR)) @mkdir(DOCSDIR, 0750, true);
    if (!is_file(DOCSDIR . '/.htaccess')) @file_put_contents(DOCSDIR . '/.htaccess', "Require all denied\n");
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], DOCSDIR . "/$name")) return [null, 'No se pudo guardar el archivo.'];
    return [$name, null];
}
function sesion_cliente(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
    session_name('innova_cliente');
    session_start();
}
function cliente_actual(): ?array {
    sesion_cliente();
    $id = (string)($_SESSION['cid'] ?? '');
    if ($id === '') return null;
    $c = readj(F_CLIENTES)['cuentas'][$id] ?? null;
    return $c ? $c + ['id' => $id] : null;
}
define('TIENDA_API', 'https://api-ecommerce.hostinger.com/v2/channels/scha_01M93JF3NJQ4BVE4KZ55FZRFFR/products?limit=200');
function http_json(string $url, array $headers = [], ?string $body = null): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12, CURLOPT_HTTPHEADER => $headers]);
    if ($body !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$code, json_decode((string)$raw, true)];
}
function rid(array $r): string { return substr(hash('sha256', ($r['nombre'] ?? '') . '|' . ($r['texto'] ?? '')), 0, 16); }
function pagos_cfg(): array { return readj(F_PAGOS) + ['wompi_pub' => '', 'wompi_int' => '', 'mp_token' => '', 'nequi' => '3006838220', 'breb_llave' => '', 'breb_qr' => '', 'breb_nombre' => '']; }
define('F_CORREO', DATOS . '/correo.json');
function correo_cfg(): array { return readj(F_CORREO) + ['host' => 'smtp.gmail.com', 'puerto' => 465, 'usuario' => '', 'clave' => '', 'destino' => '']; }
// Envía un correo de texto. Usa SMTP (p. ej. Gmail con contraseña de aplicación) si está configurado; si no, mail().
function enviar_correo(string $to, string $asunto, string $texto, ?string &$error = null): bool {
    $c = correo_cfg();
    $subj = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    if ($c['usuario'] === '' || $c['clave'] === '') {
        $ok = @mail($to, $subj, $texto, "From: Innova Store <" . ($_SERVER['SERVER_ADMIN'] ?? 'no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) . ">\r\nContent-Type: text/plain; charset=UTF-8");
        if (!$ok) $error = 'El servidor no pudo enviar el correo (mail).';
        return $ok;
    }
    $port = (int)$c['puerto'];
    $fp = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $port, $en, $es, 15);
    if (!$fp) { $error = "No se pudo conectar a {$c['host']}:$port ($es)"; return false; }
    stream_set_timeout($fp, 15);
    $leer = function () use ($fp) { $r = ''; while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $r; };
    $cmd = function ($x, $esperado) use ($fp, $leer, &$error) { if ($x !== null) fwrite($fp, $x . "\r\n"); $r = $leer(); if ((int)substr($r, 0, 3) !== $esperado) { $error = trim($r) ?: 'Sin respuesta del servidor'; return false; } return true; };
    $yo = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $ok = $cmd(null, 220) && $cmd("EHLO $yo", 250);
    if ($ok && $port !== 465) $ok = $cmd('STARTTLS', 220) && stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) && $cmd("EHLO $yo", 250);
    $ok = $ok && $cmd('AUTH LOGIN', 334) && $cmd(base64_encode($c['usuario']), 334) && $cmd(base64_encode($c['clave']), 235);
    $dest = array_filter(array_map('trim', explode(',', $to)));
    $ok = $ok && $cmd('MAIL FROM:<' . $c['usuario'] . '>', 250);
    foreach ($dest as $d) $ok = $ok && $cmd('RCPT TO:<' . $d . '>', 250);
    if ($ok && $cmd('DATA', 354)) {
        $body = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $texto));
        $msg = "From: Innova Store <{$c['usuario']}>\r\nTo: " . implode(', ', $dest) . "\r\nSubject: $subj\r\nDate: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n$body\r\n.";
        $ok = $cmd($msg, 250);
    } else $ok = false;
    @fwrite($fp, "QUIT\r\n"); fclose($fp);
    return $ok;
}
function avisar(string $asunto, string $texto): void {
    $c = correo_cfg();
    $to = $c['destino'] ?: ((string)(readj(F_CONTENIDO)['correo'] ?? '') ?: 'info@innovastore.com.co');
    $err = null;
    if (!enviar_correo($to, $asunto, $texto, $err)) { $l = readj(DATOS . '/correo_errores.json'); $l[] = ['t' => date('c'), 'asunto' => $asunto, 'error' => $err]; writej(DATOS . '/correo_errores.json', array_slice($l, -20)); }
}
function metodos_activos(): array {
    $p = pagos_cfg();
    return ['wompi' => $p['wompi_pub'] !== '' && $p['wompi_int'] !== '', 'mercadopago' => $p['mp_token'] !== '', 'nequi' => $p['nequi'] !== '', 'breb' => $p['breb_llave'] !== '' || $p['breb_qr'] !== '', 'whatsapp' => true];
}
define('F_GCACHE', DATOS . '/google_cache.json');

function preparar_datos(): void {
    foreach ([DATOS, IMGDIR] as $d) { if (!is_dir($d)) @mkdir($d, 0755, true); }
    if (!is_file(DATOS . '/.htaccess')) {
        @file_put_contents(DATOS . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(json|php[0-9]?|phtml|phar|htaccess|tmp)$\">\nRequire all denied\n</FilesMatch>\n");
    }
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function readj(string $f): array { return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : []; }
function writej(string $f, array $d): bool {
    preparar_datos();
    $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) return false;
    return rename($tmp, $f);
}
function defaults(): array { return readj(RAIZ . '/contenido.default.json'); }

// Sesión del panel
function iniciar_sesion(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_name('innova_admin');
    session_start();
}
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_ok(?string $t = null): bool { $t = $t ?? (string)($_POST['csrf'] ?? ''); return $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t); }
function logueado(): bool { return !empty($_SESSION['ok']); }
function json_out($d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Imagen subida: valida tipo real y guarda con nombre aleatorio
function guardar_imagen(array $f): array {
    preparar_datos();
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [null, 'La imagen no se pudo subir.'];
    if ($f['size'] > 4 * 1024 * 1024) return [null, 'La imagen pesa más de 4 MB.'];
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) return [null, 'La imagen debe ser JPG, PNG o WEBP.'];
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], IMGDIR . "/$name")) return [null, 'No se pudo guardar la imagen.'];
    @chmod(IMGDIR . "/$name", 0644);
    return ["/datos/img/$name", null];
}

// ---------- Bloques del inicio ----------
function home_actual(): array {
    $def = defaults(); $sav = readj(F_CONTENIDO);
    if (isset($sav['home']) && is_array($sav['home'])) {
        $h = array_values(array_filter($sav['home'], fn($b) => ($b['tipo'] ?? '') !== 'franja'));
        if (empty($sav['v_carrusel'])) foreach ($def['home'] ?? [] as $b) if ($b['tipo'] === 'carrusel') { array_unshift($h, $b); break; }
        return $h;
    }
    $home = $def['home'] ?? [];
    // Textos que se guardaron con la versión anterior del panel
    foreach ($home as &$b) {
        if ($b['tipo'] === 'titular' && !empty($sav['titular'])) $b['texto'] = $sav['titular'];
        if ($b['tipo'] === 'puertas') foreach ($b['tarjetas'] as $i => &$t) {
            foreach (['etiqueta', 'titulo', 'texto', 'boton', 'imagen'] as $k) { $key = 't' . ($i + 1) . '_' . $k; if (!empty($sav[$key])) $t[$k] = $sav[$key]; }
        }
        unset($t);
        if ($b['tipo'] === 'franja') {
            if (!empty($sav['confianza1'])) $b['items'][0]['texto'] = $sav['confianza1'];
            if (!empty($sav['confianza2'])) $b['items'][1]['texto'] = $sav['confianza2'];
        }
        if ($b['tipo'] === 'productos') {
            $k = ['hogar' => 'bloque_hogar', 'repuestos' => 'bloque_repuestos', 'equipos' => 'bloque_equipos'][$b['seccion']] ?? '';
            if ($k && !empty($sav[$k])) $b['titulo'] = $sav[$k];
        }
    }
    unset($b);
    return array_values(array_filter($home, fn($b) => ($b['tipo'] ?? '') !== 'franja'));
}

function limpiar_txt($v, int $max): string {
    $v = str_replace(["\r\n", "\r"], "\n", strip_tags((string)$v));
    $v = preg_replace("/\n{3,}/", "\n\n", trim($v));
    return mb_substr($v, 0, $max);
}
function valido($v, string $t) {
    switch ($t) {
        case 't80': case 't120': case 't200': case 't600': return limpiar_txt(is_scalar($v) ? $v : '', (int)substr($t, 1));
        case 'bool': return (bool)$v;
        case 'al': return in_array($v, ['izq', 'centro', 'der'], true) ? $v : 'izq';
        case 'fondo': return in_array($v, ['blanco', 'verde', 'azul', 'rojo'], true) ? $v : 'blanco';
        case 'color': return in_array($v, ['verde', 'azul', 'rojo', 'negro'], true) ? $v : 'verde';
        case 'sec': return in_array($v, ['hogar', 'repuestos', 'equipos'], true) ? $v : 'hogar';
        case 'num': return in_array((int)$v, [8, 12], true) ? (int)$v : 0;
        case 'lado': return $v === 'der' ? 'der' : 'izq';
        case 'altura': return in_array($v, ['baja', 'media', 'alta'], true) ? $v : 'media';
        case 'item': return in_array($v, ['texto', 'whatsapp', 'correo'], true) ? $v : 'texto';
        case 'link': return (is_string($v) && preg_match('~^(/[^\s"\'<>]*|https://[^\s"\'<>]+|whatsapp)$~i', $v)) ? mb_substr($v, 0, 300) : '/';
        case 'img': return (is_string($v) && preg_match('~^(https://[^\s"\'()<>\\\\]+|/datos/img/[a-f0-9]{16}\.(jpg|png|webp))$~', $v)) ? mb_substr($v, 0, 400) : '';
    }
    return null;
}
function esquema(): array {
    $btn = ['boton' => 't80', 'enlace' => 'link', 'color' => 'color'];
    return [
        'carrusel' => ['slides' => ['max' => 3, 'campos' => ['titulo' => 't120', 'texto' => 't200', 'imagen' => 'img', 'con_texto' => 'bool'] + $btn]],
        'titular' => ['texto' => 't200', 'alineacion' => 'al'],
        'puertas' => ['tarjetas' => ['max' => 3, 'campos' => ['etiqueta' => 't80', 'titulo' => 't80', 'texto' => 't200', 'imagen' => 'img'] + $btn]],
        'franja' => ['items' => ['max' => 4, 'campos' => ['tipo' => 'item', 'texto' => 't120']]],
        'productos' => ['titulo' => 't120', 'seccion' => 'sec', 'cantidad' => 'num', 'enlace_texto' => 't80', 'marcas' => 't200', 'ayuda' => 'bool'],
        'texto' => ['titulo' => 't120', 'texto' => 't600', 'alineacion' => 'al'],
        'imagen_texto' => ['titulo' => 't120', 'texto' => 't600', 'imagen' => 'img', 'lado' => 'lado'] + $btn,
        'banner' => ['titulo' => 't120', 'texto' => 't200', 'imagen' => 'img', 'altura' => 'altura', 'alineacion' => 'al'] + $btn,
        'boton' => ['alineacion' => 'al'] + $btn,
        'resenas' => ['titulo' => 't120'],
    ];
}
function sanear_home($home): array {
    if (!is_array($home)) return [];
    $esq = esquema(); $out = [];
    foreach (array_slice(array_values($home), 0, 40) as $b) {
        if (!is_array($b) || !isset($esq[$b['tipo'] ?? ''])) continue;
        $n = ['tipo' => $b['tipo'], 'oculto' => !empty($b['oculto']), 'fondo' => valido($b['fondo'] ?? '', 'fondo')];
        foreach ($esq[$b['tipo']] as $k => $t) {
            if (is_array($t)) {
                $lista = [];
                foreach (array_slice(is_array($b[$k] ?? null) ? array_values($b[$k]) : [], 0, $t['max']) as $x) {
                    if (!is_array($x)) continue;
                    $y = []; foreach ($t['campos'] as $ck => $ct) $y[$ck] = valido($x[$ck] ?? '', $ct);
                    $lista[] = $y;
                }
                $n[$k] = $lista;
            } else {
                $n[$k] = valido($b[$k] ?? '', $t);
            }
        }
        $out[] = $n;
    }
    return $out;
}
