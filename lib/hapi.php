<?php
// API de Hostinger (tienda): la llave vive en /datos/hostinger.json, nunca en Git.
require_once __DIR__ . '/comun.php';
define('F_HAPI', DATOS . '/hostinger.json');
define('H_STORE', 'store_01M93JF3MXHPNC79W6T26TH53S');
define('H_CANAL', 'scha_01M93JF3NJQ4BVE4KZ55FZRFFR');
function hapi_token(): string { return (string)(readj(F_HAPI)['token'] ?? ''); }
function hapi(string $met, string $ruta, ?array $body = null): array {
  $url = 'https://developers.hostinger.com/api/ecommerce/v1/stores/' . H_STORE . $ruta;
  $ch = curl_init($url);
  $h = ['Authorization: Bearer ' . hapi_token(), 'Accept: application/json'];
  if ($body !== null) { $h[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
  curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $met, CURLOPT_HTTPHEADER => $h, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40]);
  $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  $j = json_decode((string)$r, true) ?: [];
  return ['ok' => $code >= 200 && $code < 300, 'code' => $code, 'data' => $j];
}
function hapi_error(array $r): string {
  $d = $r['data']; $m = $d['message'] ?? ($d['error'] ?? '');
  if (!empty($d['errors']) && is_array($d['errors'])) { $m .= ' ' . json_encode($d['errors'], JSON_UNESCAPED_UNICODE); }
  return 'Hostinger respondió ' . $r['code'] . ($m ? ': ' . (is_string($m) ? $m : json_encode($m)) : '');
}
function hapi_todos(): array {
  $out = [];
  for ($p = 1; $p <= 10; $p++) {
    $q = 'include[]=variants&include[]=media&page=' . $p;
    foreach (['draft','published','archived'] as $s) $q .= '&status[]=' . $s;
    $r = hapi('GET', '/products?' . $q);
    if (!$r['ok']) { if ($p === 1) return ['error' => hapi_error($r)]; break; }
    $d = $r['data']['data'] ?? []; $out = array_merge($out, $d);
    $m = $r['data']['meta'] ?? [];
    if (!$d || (($m['current_page'] ?? $p) * ($m['per_page'] ?? 1000)) >= ($m['total'] ?? 0)) break;
  }
  return ['lista' => $out];
}
function canal_descripciones(): array {
  $j = json_decode((string)@file_get_contents('https://api-ecommerce.hostinger.com/v2/channels/' . H_CANAL . '/products?limit=200'), true) ?: [];
  $m = []; foreach ($j['data'] ?? [] as $p) $m[$p['id']] = ['desc' => $p['description'] ?? '', 'slug' => $p['slug'] ?? ''];
  return $m;
}
