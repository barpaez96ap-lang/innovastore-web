<?php
require __DIR__ . '/../lib/comun.php';
iniciar_sesion();
if (!logueado()) json_out(['ok' => false, 'error' => 'Tu sesión terminó. Vuelve a entrar.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) json_out(['ok' => false, 'error' => 'La sesión expiró. Recarga la página.'], 403);
[$url, $err] = guardar_imagen($_FILES['imagen'] ?? []);
if (!$url) json_out(['ok' => false, 'error' => $err], 400);
json_out(['ok' => true, 'url' => $url]);
