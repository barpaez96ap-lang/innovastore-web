<?php
// Crea un pedido: recalcula el total con los precios reales de la tienda y abre el medio de pago elegido.
require __DIR__ . '/../lib/odoo.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false], 405);
$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$m = (string)($in['metodo'] ?? '');
$act = metodos_activos();
if (empty($act[$m])) json_out(['ok' => false, 'error' => 'Ese medio de pago no está disponible.'], 400);

$cli = [];
foreach (['nombre' => 80, 'documento' => 20, 'telefono' => 20, 'correo' => 120, 'ciudad' => 60, 'direccion' => 160, 'notas' => 300, 'transportadora' => 30, 'departamento' => 60] as $k => $max)
    $cli[$k] = mb_substr(trim(strip_tags((string)($in['cliente'][$k] ?? ''))), 0, $max);
$feo = in_array(($in['cliente']['fe'] ?? ''), ['mismos', 'otros', 'final'], true) ? $in['cliente']['fe'] : 'mismos';
$fact = ['modo' => $feo];
if ($feo === 'otros') {
    foreach (['fe_tipo' => 10, 'fe_nombre' => 120, 'fe_doc_tipo' => 5, 'fe_doc' => 20, 'fe_correo' => 120, 'fe_telefono' => 20, 'fe_direccion' => 160, 'fe_ciudad' => 60] as $k => $max) $fact[substr($k, 3)] = mb_substr(trim(strip_tags((string)($in['cliente'][$k] ?? ''))), 0, $max);
    if (mb_strlen($fact['nombre']) < 3 || strlen(preg_replace('/\D/', '', $fact['doc'])) < 5) json_out(['ok' => false, 'error' => 'Completa el nombre y el documento para la factura.'], 400);
    if (!filter_var($fact['correo'], FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Escribe un correo válido para la factura.'], 400);
} elseif ($feo === 'mismos' && strlen(preg_replace('/\D/', '', $cli['documento'])) < 5) json_out(['ok' => false, 'error' => 'Escribe tu cédula o NIT para la factura electrónica.'], 400);
if (mb_strlen($cli['nombre']) < 3) json_out(['ok' => false, 'error' => 'Escribe tu nombre completo.'], 400);
if (strlen(preg_replace('/\D/', '', $cli['telefono'])) < 10) json_out(['ok' => false, 'error' => 'Escribe un celular de 10 dígitos.'], 400);
if (!filter_var($cli['correo'], FILTER_VALIDATE_EMAIL)) json_out(['ok' => false, 'error' => 'Escribe un correo válido.'], 400);
if (!in_array($cli['transportadora'], ['Interrapidísimo','Servientrega'], true)) json_out(['ok' => false, 'error' => 'Elige la transportadora: Interrapidísimo o Servientrega.'], 400);
if ($cli['ciudad'] === '' || mb_strlen($cli['direccion']) < 5) json_out(['ok' => false, 'error' => 'Escribe la ciudad y la dirección de entrega.'], 400);

// Precios reales (no se confía en el navegador)
[$code, $j] = http_json(TIENDA_API);
if ($code !== 200 || empty($j['data'])) json_out(['ok' => false, 'error' => 'No pudimos consultar los precios. Intenta de nuevo.'], 502);
$PO = precios_odoo(false);
$byV = [];
foreach ($j['data'] as $p) foreach (($p['variants'] ?? []) as $v) {
    $pr = $v['prices'][0] ?? [];
    $po = precio_odoo($v['sku'] ?? '', $PO);
    $byV[$v['id']] = ['sku' => (string)($v['sku'] ?? ''), 'titulo' => (string)($p['title'] ?? 'Producto') . (count($p['variants']) > 1 && !empty($v['title']) ? ' (' . $v['title'] . ')' : ''), 'precio' => $po ?? (int)(!empty($pr['sale_amount']) ? $pr['sale_amount'] : ($pr['amount'] ?? 0))];
}
$items = []; $total = 0;
foreach (array_slice((array)($in['items'] ?? []), 0, 50) as $it) {
    $vid = (string)($it['v'] ?? ''); $q = max(1, min(99, (int)($it['q'] ?? 1)));
    if (!isset($byV[$vid]) || $byV[$vid]['precio'] <= 0) continue;
    $items[] = ['v' => $vid, 'sku' => $byV[$vid]['sku'], 'titulo' => $byV[$vid]['titulo'], 'cant' => $q, 'precio' => $byV[$vid]['precio']];
    $total += $byV[$vid]['precio'] * $q;
}
if (!$items) json_out(['ok' => false, 'error' => 'Tu carrito está vacío.'], 400);

$ref = 'INV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$ped = readj(F_PEDIDOS);
$yo = cliente_actual();
$ped[$ref] = ['ref' => $ref, 'cuenta' => $yo['id'] ?? '', 'creado' => date('c'), 'metodo' => $m, 'estado' => 'pendiente', 'total' => $total, 'items' => $items, 'cliente' => $cli, 'factura' => $fact];
if (!writej(F_PEDIDOS, $ped)) json_out(['ok' => false, 'error' => 'No pudimos guardar el pedido.'], 500);
if ($yo) { // completa los datos guardados de la cuenta con lo que escribió al comprar
    $db = readj(F_CLIENTES); $dd = $db['cuentas'][$yo['id']]['datos'] ?? [];
    foreach (['nombre', 'documento', 'telefono', 'ciudad', 'direccion'] as $k) if (empty($dd[$k]) && $cli[$k] !== '') $dd[$k] = $cli[$k];
    $db['cuentas'][$yo['id']]['datos'] = $dd; writej(F_CLIENTES, $db);
}
$cid = preg_replace('/[^a-z0-9]/', '', (string)($in['carrito'] ?? ''));
if ($cid !== '') { $cf = DATOS . '/carritos.json'; $cdb = readj($cf); if (isset($cdb[$cid])) { $cdb[$cid]['pedido'] = $ref; $cdb[$cid]['t'] = date('c'); writej($cf, $cdb); } }
$MET = ['wompi' => 'Wompi', 'mercadopago' => 'Mercado Pago', 'nequi' => 'Nequi', 'breb' => 'Bre-B', 'whatsapp' => 'WhatsApp'];
avisar("Nuevo pedido $ref · $" . number_format($total / 100, 0, ',', '.'),
    "Pedido $ref (" . ($MET[$m] ?? $m) . ")\n\n" . implode("\n", array_map(fn($i) => $i['cant'] . ' x ' . $i['titulo'], $items))
    . "\n\nTotal: $" . number_format($total / 100, 0, ',', '.') . " + envío (pago al recibir)\nTransportadora: {$cli['transportadora']}\n\nCliente: {$cli['nombre']}\nCelular: {$cli['telefono']}\nCorreo: {$cli['correo']}\nEntrega: {$cli['direccion']}, {$cli['ciudad']} ({$cli['departamento']})\nEnvío: " . (stripos($cli['ciudad'], 'bogot') !== false ? '$10.000' : 'por confirmar') . " (pago al recibir)\n" . ($cli['notas'] ? "Notas: {$cli['notas']}\n" : '') . "Factura: " . ($feo === 'otros' ? "{$fact['nombre']} · {$fact['doc_tipo']} {$fact['doc']} · {$fact['correo']}" : ($feo === 'final' ? 'consumidor final' : 'con los datos del comprador')) . "\n"
    . "\nEl pago con Wompi o Mercado Pago se confirma en el panel. Ver todos los pedidos: https://" . ($_SERVER['HTTP_HOST'] ?? '') . "/admin/");

// Se envía a Odoo después de responder al cliente, para no demorar el pago; si falla se reintenta luego.
register_shutdown_function(function () use ($ref) { if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); ignore_user_abort(true); odoo_registrar_envio($ref); });
$base = 'https://' . ($_SERVER['HTTP_HOST'] ?? '');
$cfg = pagos_cfg();
if ($m === 'wompi') {
    $sig = hash('sha256', $ref . $total . 'COP' . $cfg['wompi_int']);
    $url = 'https://checkout.wompi.co/p/?' . http_build_query([
        'public-key' => $cfg['wompi_pub'], 'currency' => 'COP', 'amount-in-cents' => $total, 'reference' => $ref,
        'signature:integrity' => $sig, 'redirect-url' => $base . '/checkout/resultado/?ref=' . $ref,
        'customer-data:email' => $cli['correo'], 'customer-data:full-name' => $cli['nombre'],
        'customer-data:phone-number' => preg_replace('/\D/', '', $cli['telefono']), 'customer-data:phone-number-prefix' => '+57',
    ]);
    json_out(['ok' => true, 'ref' => $ref, 'url' => $url]);
}
if ($m === 'mercadopago') {
    $body = json_encode([
        'items' => array_map(fn($i) => ['title' => mb_substr($i['titulo'], 0, 250), 'quantity' => $i['cant'], 'unit_price' => round($i['precio'] / 100, 2), 'currency_id' => 'COP'], $items),
        'payer' => ['name' => $cli['nombre'], 'email' => $cli['correo']],
        'external_reference' => $ref,
        'back_urls' => ['success' => $base . '/checkout/resultado/?ref=' . $ref, 'pending' => $base . '/checkout/resultado/?ref=' . $ref, 'failure' => $base . '/checkout/cancel/'],
        'auto_return' => 'approved',
    ], JSON_UNESCAPED_UNICODE);
    [$c2, $r] = http_json('https://api.mercadopago.com/checkout/preferences', ['Authorization: Bearer ' . $cfg['mp_token'], 'Content-Type: application/json'], $body);
    if ($c2 >= 300 || empty($r['init_point'])) json_out(['ok' => false, 'error' => 'Mercado Pago no respondió. Intenta otro medio de pago.'], 502);
    json_out(['ok' => true, 'ref' => $ref, 'url' => $r['init_point']]);
}
// Nequi directo o WhatsApp: el pedido queda guardado y se confirma por WhatsApp
json_out(['ok' => true, 'ref' => $ref, 'total' => $total, 'items' => array_map(fn($i) => ['titulo' => $i['titulo'], 'cant' => $i['cant']], $items), 'nequi' => $cfg['nequi'], 'breb' => ['llave' => $cfg['breb_llave'], 'qr' => $cfg['breb_qr'], 'nombre' => $cfg['breb_nombre']]]);
