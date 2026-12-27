<?php
// Conexión con Odoo: trae precios por código (SKU) y envía los pedidos de la web como pedidos de venta.
// Las credenciales viven en datos/odoo.json (fuera del repositorio). El inventario NO se sincroniza.
declare(strict_types=1);
require_once __DIR__ . '/comun.php';

define('F_ODOO', DATOS . '/odoo.json');
define('F_PRECIOS', DATOS . '/precios_odoo.json');
define('ODOO_CADA', 6 * 3600); // refresco de precios cada 6 horas

function odoo_cfg(): array {
    $c = readj(F_ODOO) + ['url' => 'https://gibp.odoo.com', 'db' => '', 'usuario' => '', 'clave' => '', 'activo' => false, 'pedidos' => true];
    if ($c['db'] === '' && preg_match('~^https://([a-z0-9\-]+)\.odoo\.com~i', (string)$c['url'], $m)) $c['db'] = $m[1]; // en Odoo Online la base se llama como el subdominio
    return $c;
}
function odoo_listo(): bool { $c = odoo_cfg(); return $c['activo'] && $c['db'] !== '' && $c['usuario'] !== '' && $c['clave'] !== ''; }

function odoo_rpc(string $service, string $method, array $args, int $timeout = 25): array {
    $c = odoo_cfg();
    $ch = curl_init(rtrim($c['url'], '/') . '/jsonrpc');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['jsonrpc' => '2.0', 'method' => 'call', 'id' => 1, 'params' => ['service' => $service, 'method' => $method, 'args' => $args]])]);
    $raw = curl_exec($ch); $err = curl_error($ch); curl_close($ch);
    $j = json_decode((string)$raw, true);
    if (!is_array($j)) return [null, 'Odoo no respondió' . ($err ? " ($err)" : '')];
    if (isset($j['error'])) return [null, (string)($j['error']['data']['message'] ?? $j['error']['message'] ?? 'Error de Odoo')];
    return [$j['result'] ?? null, null];
}
function odoo_uid(): array {
    $c = odoo_cfg();
    [$uid, $e] = odoo_rpc('common', 'authenticate', [$c['db'], $c['usuario'], $c['clave'], new stdClass()]);
    if ($e) return [0, $e];
    if (!$uid) return [0, 'Usuario o clave de API de Odoo incorrectos.'];
    return [(int)$uid, null];
}
function odoo_call(int $uid, string $model, string $method, array $args, array $kw = []): array {
    $c = odoo_cfg();
    return odoo_rpc('object', 'execute_kw', [$c['db'], $uid, $c['clave'], $model, $method, $args, $kw ?: new stdClass()]);
}

// Descarga todos los productos con código y calcula el precio con impuestos incluidos.
function odoo_sync_precios(): array {
    if (!odoo_listo()) return [false, 'Odoo no está configurado.'];
    [$uid, $e] = odoo_uid(); if ($e) return [false, $e];
    [$tx, $e] = odoo_call($uid, 'account.tax', 'search_read', [[['type_tax_use', '=', 'sale']]], ['fields' => ['id', 'amount', 'amount_type', 'price_include']]);
    if ($e) return [false, $e];
    $tax = []; foreach ((array)$tx as $t) $tax[$t['id']] = $t;
    $out = []; $off = 0;
    do {
        [$rows, $e] = odoo_call($uid, 'product.product', 'search_read', [[['default_code', '!=', false], ['sale_ok', '=', true]]],
            ['fields' => ['default_code', 'lst_price', 'taxes_id'], 'limit' => 500, 'offset' => $off]);
        if ($e) return [false, $e];
        foreach ((array)$rows as $r) {
            $p = (float)$r['lst_price']; if ($p <= 0) continue;
            $pct = 0.0; $incl = false;
            foreach ((array)$r['taxes_id'] as $id) { $t = $tax[$id] ?? null; if ($t && $t['amount_type'] === 'percent') { $pct += (float)$t['amount']; $incl = $incl || !empty($t['price_include']); } }
            $final = $incl ? $p : $p * (1 + $pct / 100);
            $out[strtoupper(trim((string)$r['default_code']))] = (int)round($final) * 100; // centavos, peso redondo
        }
        $off += 500;
    } while (count((array)$rows) === 500);
    writej(F_PRECIOS, ['t' => time(), 'precios' => $out]);
    return [true, count($out) . ' precios leídos de Odoo.'];
}
// Mapa SKU => precio en centavos. Se refresca solo si está viejo (con candado para no repetir).
function precios_odoo(bool $refrescar = true): array {
    $d = readj(F_PRECIOS);
    if ($refrescar && odoo_listo() && time() - (int)($d['t'] ?? 0) > ODOO_CADA) {
        $lk = @fopen(DATOS . '/odoo.lock', 'c');
        if ($lk && flock($lk, LOCK_EX | LOCK_NB)) { [$ok] = odoo_sync_precios(); flock($lk, LOCK_UN); if ($ok) $d = readj(F_PRECIOS); odoo_reintentar_pedidos(); }
        if ($lk) fclose($lk);
    }
    return (array)($d['precios'] ?? []);
}
function precio_odoo(?string $sku, array $mapa): ?int {
    $s = strtoupper(trim((string)$sku)); return $s !== '' && isset($mapa[$s]) ? $mapa[$s] : null;
}

// Envía un pedido de la web a Odoo como pedido de venta (presupuesto). Devuelve [id_odoo, error].
function odoo_enviar_pedido(array $p): array {
    if (!odoo_listo() || !odoo_cfg()['pedidos']) return [0, 'Odoo no configurado'];
    [$uid, $e] = odoo_uid(); if ($e) return [0, $e];
    $c = $p['cliente'];
    [$ids, $e] = odoo_call($uid, 'res.partner', 'search', [[['email', '=ilike', $c['correo']]]], ['limit' => 1]); if ($e) return [0, $e];
    $pid = $ids[0] ?? 0;
    if (!$pid) {
        [$pid, $e] = odoo_call($uid, 'res.partner', 'create', [['name' => $c['nombre'], 'email' => $c['correo'], 'phone' => $c['telefono'], 'vat' => $c['documento'] ?: false,
            'street' => $c['direccion'], 'city' => $c['ciudad'], 'comment' => 'Cliente de la tienda web']]);
        if ($e) return [0, $e];
    }
    $f = $p['factura'] ?? ['modo' => 'mismos']; $inv = $pid; $fnota = '';
    if (($f['modo'] ?? '') === 'mismos' && !empty($c['documento'])) odoo_call($uid, 'res.partner', 'write', [[$pid], ['vat' => $c['documento']]]);
    if (($f['modo'] ?? '') === 'otros') {
        [$ids, $e] = odoo_call($uid, 'res.partner', 'search', [[['vat', '=ilike', $f['doc']]]], ['limit' => 1]);
        $inv = $ids[0] ?? 0;
        if (!$inv) [$inv, $e] = odoo_call($uid, 'res.partner', 'create', [['name' => $f['nombre'], 'vat' => $f['doc'], 'email' => $f['correo'], 'phone' => $f['telefono'], 'street' => $f['direccion'], 'city' => $f['ciudad'], 'is_company' => ($f['tipo'] ?? '') === 'empresa', 'comment' => 'Datos de factura de la tienda web']]);
        if (!$inv) $inv = $pid;
        $fnota = "\nFACTURA A: {$f['nombre']} · {$f['doc_tipo']} {$f['doc']} · {$f['correo']}";
    }
    if (($f['modo'] ?? '') === 'final') {
        [$ids] = odoo_call($uid, 'res.partner', 'search', [[['vat', 'in', ['222222222222', '222222222']]]], ['limit' => 1]);
        if (!empty($ids[0])) $inv = $ids[0];
        $fnota = "\nFACTURA: consumidor final";
    }
    $lineas = []; $faltan = [];
    foreach ($p['items'] as $it) {
        $pr = null;
        if (!empty($it['sku'])) { [$f, $e] = odoo_call($uid, 'product.product', 'search', [[['default_code', '=ilike', $it['sku']]]], ['limit' => 1]); $pr = $f[0] ?? null; }
        $precio = $it['precio'] / 100;
        if ($pr) $lineas[] = [0, 0, ['product_id' => $pr, 'product_uom_qty' => $it['cant'], 'price_unit' => round($precio / 1.19, 2), 'name' => $it['titulo']]];
        else { $faltan[] = $it['titulo']; $lineas[] = [0, 0, ['display_type' => 'line_note', 'name' => "SIN PRODUCTO EN ODOO: {$it['cant']} x {$it['titulo']} a $" . number_format($precio, 0, ',', '.') . (!empty($it['sku']) ? " (SKU {$it['sku']})" : '')]]; }
    }
    $MET = ['wompi' => 'Wompi', 'mercadopago' => 'Mercado Pago', 'nequi' => 'Nequi', 'breb' => 'Bre-B', 'whatsapp' => 'WhatsApp'];
    $nota = "Pedido web {$p['ref']} · Pago: " . ($MET[$p['metodo']] ?? $p['metodo']) . " · Transportadora: {$c['transportadora']}\nEntrega: {$c['direccion']}, {$c['ciudad']} ({$c['departamento']}) · Cel {$c['telefono']}" . ($c['notas'] ? "\nNotas: {$c['notas']}" : '') . $fnota;
    [$so, $e] = odoo_call($uid, 'sale.order', 'create', [['partner_id' => $pid, 'partner_invoice_id' => $inv, 'client_order_ref' => $p['ref'], 'origin' => 'Tienda web', 'note' => $nota, 'order_line' => $lineas]]);
    if ($e) return [0, $e];
    if (in_array($p['estado'] ?? '', ['pagado', 'enviado', 'entregado'], true)) odoo_call($uid, 'sale.order', 'action_confirm', [[(int)$so]]);
    return [(int)$so, $faltan ? 'Sin producto en Odoo: ' . implode(', ', $faltan) : null];
}
function odoo_registrar_envio(string $ref): void {
    $ped = readj(F_PEDIDOS); if (!isset($ped[$ref]) || !empty($ped[$ref]['odoo_id'])) return;
    [$id, $e] = odoo_enviar_pedido($ped[$ref]);
    $ped = readj(F_PEDIDOS);
    if ($id) { $ped[$ref]['odoo_id'] = $id; $ped[$ref] += odoo_leer_venta($id); unset($ped[$ref]['odoo_error']); if ($e) $ped[$ref]['odoo_aviso'] = $e; }
    else { $ped[$ref]['odoo_error'] = $e; $ped[$ref]['odoo_intentos'] = (int)($ped[$ref]['odoo_intentos'] ?? 0) + 1; }
    writej(F_PEDIDOS, $ped);
}
function odoo_reintentar_pedidos(): void {
    if (!odoo_listo()) return;
    foreach (readj(F_PEDIDOS) as $ref => $p) if (empty($p['odoo_id']) && !empty($p['odoo_error']) && (int)($p['odoo_intentos'] ?? 0) < 5 && ($p['estado'] ?? '') !== 'anulado') odoo_registrar_envio((string)$ref);
}

// Número, estado y utilidad (margen) de la venta en Odoo.
function odoo_leer_venta(int $id): array {
    [$uid, $e] = odoo_uid(); if ($e) return [];
    [$r, $e] = odoo_call($uid, 'sale.order', 'read', [[$id]], ['fields' => ['name', 'state', 'margin', 'margin_percent', 'amount_untaxed', 'invoice_status']]);
    if ($e || empty($r[0])) return [];
    $r = $r[0];
    return ['odoo_nombre' => (string)$r['name'], 'odoo_estado' => (string)$r['state'], 'odoo_factura' => (string)($r['invoice_status'] ?? ''), 'odoo_margen' => (float)($r['margin'] ?? 0), 'odoo_margen_pct' => (float)($r['margin_percent'] ?? 0), 'odoo_base' => (float)($r['amount_untaxed'] ?? 0), 'odoo_leido' => date('c')];
}
// Cuando el pedido se paga en la web, se confirma en Odoo y queda listo para facturar. Si se anula, se cancela allá.
function odoo_cambio_estado(string $ref, string $estado): void {
    if (!odoo_listo()) return;
    $ped = readj(F_PEDIDOS); $id = (int)($ped[$ref]['odoo_id'] ?? 0);
    if (!$id) { if ($estado !== 'anulado') odoo_registrar_envio($ref); return; }
    [$uid, $e] = odoo_uid(); if ($e) return;
    [$r] = odoo_call($uid, 'sale.order', 'read', [[$id]], ['fields' => ['state']]);
    $st = $r[0]['state'] ?? '';
    if (in_array($estado, ['pagado', 'enviado', 'entregado'], true) && in_array($st, ['draft', 'sent'], true)) odoo_call($uid, 'sale.order', 'action_confirm', [[$id]]);
    if ($estado === 'anulado' && in_array($st, ['draft', 'sent'], true)) odoo_call($uid, 'sale.order', 'action_cancel', [[$id]]);
    $ped = readj(F_PEDIDOS); if (isset($ped[$ref])) { $ped[$ref] = odoo_leer_venta($id) + $ped[$ref]; writej(F_PEDIDOS, $ped); }
}
