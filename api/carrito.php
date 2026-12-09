<?php
// Guarda una copia anónima del carrito para medir carritos abandonados (sin datos personales,
// salvo que el cliente haya iniciado sesión). Los precios se recalculan en el panel.
require __DIR__ . '/../lib/comun.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$id = preg_replace('/[^a-z0-9]/', '', (string)($in['id'] ?? ''));
if (strlen($id) < 10 || strlen($id) > 40) json_out(['ok' => false], 400);
$items = [];
foreach (array_slice((array)($in['items'] ?? []), 0, 50) as $it) {
    $v = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($it['v'] ?? ''));
    if ($v !== '') $items[] = ['v' => $v, 'q' => max(1, min(99, (int)($it['q'] ?? 1)))];
}
$f = DATOS . '/carritos.json';
$db = readj($f);
$db = array_filter($db, fn($c) => strtotime($c['t']) > time() - 60 * 60 * 24 * 60); // se guardan 60 días
if (!$items) { if (isset($db[$id]) && empty($db[$id]['pedido'])) unset($db[$id]); writej($f, $db); json_out(['ok' => true]); }
$yo = cliente_actual();
$db[$id] = ['t' => date('c'), 'items' => $items, 'cuenta' => $yo['id'] ?? ($db[$id]['cuenta'] ?? ''), 'pedido' => ''] + ($db[$id] ?? []);
$db[$id]['t'] = date('c'); $db[$id]['items'] = $items; $db[$id]['pedido'] = '';
if (count($db) > 5000) $db = array_slice($db, -5000, null, true);
writej($f, $db);
json_out(['ok' => true]);
