<?php
require __DIR__ . '/../lib/comun.php';
iniciar_sesion();
if (!logueado()) json_out(['ok' => false, 'error' => 'Tu sesión terminó. Vuelve a entrar.'], 401);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok((string)($in['csrf'] ?? ''))) json_out(['ok' => false, 'error' => 'La sesión expiró. Recarga la página.'], 403);
$sav = readj(F_CONTENIDO);
if (!empty($in['restaurar'])) {
    unset($sav['home']);
    foreach (array_keys($sav) as $k) if (preg_match('/^(titular|confianza[12]|bloque_\w+|t[123]_\w+)$/', $k)) unset($sav[$k]);
}
else { $sav['home'] = sanear_home($in['home'] ?? []); $sav['v_carrusel'] = 1; }
if (!writej(F_CONTENIDO, $sav)) json_out(['ok' => false, 'error' => 'No se pudo guardar.'], 500);
json_out(['ok' => true, 'home' => home_actual()]);
