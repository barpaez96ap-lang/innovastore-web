<?php
// Consulta el resultado del pago con Wompi o Mercado Pago y actualiza el pedido.
require __DIR__ . '/../lib/odoo.php';
$ref = preg_replace('/[^A-Z0-9\-]/', '', (string)($_GET['ref'] ?? ''));
$ped = readj(F_PEDIDOS);
if ($ref === '' || !isset($ped[$ref])) json_out(['ok' => false], 404);
$o = $ped[$ref]; $cfg = pagos_cfg(); $estado = $o['estado'];
if ($o['metodo'] === 'wompi' && !empty($_GET['id'])) {
    $id = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$_GET['id']);
    $host = str_starts_with($cfg['wompi_pub'], 'pub_test_') ? 'https://sandbox.wompi.co' : 'https://production.wompi.co';
    [$c, $r] = http_json($host . '/v1/transactions/' . $id);
    $t = $r['data'] ?? [];
    if ($c === 200 && ($t['reference'] ?? '') === $ref && (int)($t['amount_in_cents'] ?? 0) === (int)$o['total'])
        $estado = ['APPROVED' => 'pagado', 'DECLINED' => 'rechazado', 'VOIDED' => 'anulado', 'ERROR' => 'error'][$t['status'] ?? ''] ?? 'pendiente';
}
if ($o['metodo'] === 'mercadopago' && !empty($_GET['payment_id'])) {
    $id = preg_replace('/\D/', '', (string)$_GET['payment_id']);
    [$c, $r] = http_json('https://api.mercadopago.com/v1/payments/' . $id, ['Authorization: Bearer ' . $cfg['mp_token']]);
    if ($c === 200 && ($r['external_reference'] ?? '') === $ref)
        $estado = ['approved' => 'pagado', 'rejected' => 'rechazado', 'cancelled' => 'anulado'][$r['status'] ?? ''] ?? 'pendiente';
}
if ($estado !== $o['estado']) { $ped[$ref]['estado'] = $estado; $ped[$ref]['actualizado'] = date('c'); writej(F_PEDIDOS, $ped); $rr = $ref; $ee = $estado; register_shutdown_function(function () use ($rr, $ee) { if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request(); odoo_cambio_estado($rr, $ee); }); }
json_out(['ok' => true, 'ref' => $ref, 'estado' => $estado, 'total' => $o['total']]);
