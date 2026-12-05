<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$def = json_decode((string)@file_get_contents(__DIR__ . '/../contenido.default.json'), true) ?: [];
$f = __DIR__ . '/../datos/contenido.json';
$c = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
$out = $def;
foreach ($c as $k => $v) { if (array_key_exists($k, $def) && is_string($v)) $out[$k] = $v; }
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
