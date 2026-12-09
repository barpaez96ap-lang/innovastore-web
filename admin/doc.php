<?php
// Abre un documento privado (RUT) solo con la sesión del panel.
require __DIR__ . '/../lib/comun.php';
iniciar_sesion();
if (!logueado()) { http_response_code(403); exit('Entra al panel.'); }
$f = basename((string)($_GET['f'] ?? ''));
if (!preg_match('/^[a-f0-9]{20}\.(pdf|jpg|png)$/', $f) || !is_file(DOCSDIR . "/$f")) { http_response_code(404); exit('No encontrado.'); }
header('Content-Type: ' . ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png'][pathinfo($f, PATHINFO_EXTENSION)]);
header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
readfile(DOCSDIR . "/$f");
