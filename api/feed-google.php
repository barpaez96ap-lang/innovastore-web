<?php
// Catálogo para Google Merchant Center (RSS 2.0 con espacio g:). Precios de Odoo cuando el SKU existe.
require __DIR__ . '/../lib/odoo.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$SITE = 'https://www.innovastore.com.co';
[$code, $j] = http_json(TIENDA_API);
$P = precios_odoo(false);
$MARCAS = ['Black+Decker','Black And Decker','Black Decker','Hamilton Beach','Power Motors','Ducati','Oster','Advance','Yorking','Karcher','Electrolux','Imusa','Kalley','Samurai','Bosch','Makita','Midea','York','Ninja','Universal','Corona','Cuisinart','Ametek','Groway','Toyama'];
$BOIL = '/\s*((somos\s+)?distribuidor\w*\s+autorizad\w*|(somos\s+)?import\w*dores\s+directos|env[ií]os?\s+a\s+todo\s+(el\s+pa[ií]s|colombia)|(productos\s+)?100\s*%\s*(nuevos\s+y\s+)?garantizad\w*|producto\s+nuevo|ventas\s+al\s+por\s+mayor\s+y\s+al\s+detal)\.?/iu';
function x($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); }
function marca($t, $M) { foreach ($M as $m) if (stripos($t, $m) !== false) return $m === 'Black And Decker' || $m === 'Black Decker' ? 'Black+Decker' : $m; return 'Innova Store'; }
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>'
  . '<title>Innova Store</title><link>' . $SITE . '/</link><description>Hogar, repuestos y equipos con envío a toda Colombia</description>' . "\n";
foreach (($j['data'] ?? []) as $p) {
  if (($p['status'] ?? 'published') !== 'published' && isset($p['status'])) continue;
  $slug = $p['slug'] ?? $p['url_handle'] ?? ''; if ($slug === '') continue;
  $imgs = array_values(array_filter(array_map(fn($i) => is_array($i) ? ($i['url'] ?? '') : $i, $p['images'] ?? [])));
  if (!$imgs && !empty($p['thumbnail'])) $imgs = [$p['thumbnail']];
  $desc = trim(preg_replace('/\s+/u', ' ', preg_replace($BOIL, ' ', strip_tags(str_replace(['<br>', '</p>'], ' ', (string)($p['description'] ?? ''))))));
  if ($desc === '' || mb_strtolower($desc) === mb_strtolower($p['title'])) $desc = $p['title'] . '. Compra en Innova Store con envío a toda Colombia.';
  static $seen = [];
  $vs = $p['variants'] ?? []; $multi = count($vs) > 1;
  foreach ($vs as $v) {
    $sku = trim((string)($v['sku'] ?? ''));
    $cents = precio_odoo($sku, $P) ?? (int)($v['prices'][0]['amount'] ?? 0);
    if ($cents <= 0) continue;
    $sale = $v['prices'][0]['sale_amount'] ?? null;
    $img = ($v['image_url'] ?? '') ?: ($imgs[0] ?? ''); if ($img === '') continue;
    $vt = $multi ? trim(implode(' / ', array_map(fn($o) => $o['value'] ?? '', $v['options'] ?? [])) ?: ($v['title'] ?? '')) : '';
    $title = mb_substr($p['title'] . ($vt && stripos($p['title'], $vt) === false ? ' - ' . $vt : ''), 0, 150);
    $gid = $sku !== '' ? $sku : $v['id']; if (isset($seen[strtoupper($gid)])) $gid .= '-' . substr($v['id'], -6); $seen[strtoupper($gid)] = 1;
    echo '<item><g:id>' . x($gid) . '</g:id>'
      . ($multi ? '<g:item_group_id>' . x($p['id']) . '</g:item_group_id>' : '')
      . '<g:title>' . x($title) . '</g:title><g:description>' . x(mb_substr($desc, 0, 4900)) . '</g:description>'
      . '<g:link>' . x($SITE . '/producto/' . $slug . '/') . '</g:link><g:image_link>' . x($img) . '</g:image_link>';
    foreach (array_slice(array_diff($imgs, [$img]), 0, 9) as $ai) echo '<g:additional_image_link>' . x($ai) . '</g:additional_image_link>';
    echo '<g:availability>' . (!empty($p['is_available']) ? 'in_stock' : 'out_of_stock') . '</g:availability>'
      . '<g:price>' . round($cents / 100) . ' COP</g:price>'
      . ($sale && $sale < $cents && precio_odoo($sku, $P) === null ? '<g:sale_price>' . round($sale / 100) . ' COP</g:sale_price>' : '')
      . '<g:brand>' . x(marca($p['title'], $MARCAS)) . '</g:brand><g:condition>new</g:condition><g:identifier_exists>no</g:identifier_exists>'
      . ($sku !== '' ? '<g:mpn>' . x($sku) . '</g:mpn>' : '')
      . '</item>' . "\n";
  }
}
echo '</channel></rss>';
