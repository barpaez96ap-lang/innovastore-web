<?php
// Reseñas de Google Maps del negocio, vía Google Places API (New).
// La llave vive en /datos/google.json (nunca se envía al navegador). Respuesta guardada 12 horas.
require __DIR__ . '/../lib/comun.php';
header('Cache-Control: public, max-age=600');

$cfg = readj(F_CONTENIDO);
$pid = (string)($cfg['google_place_id'] ?? '');
$key = (string)(readj(F_GOOGLE)['key'] ?? '');
if ($pid === '' || $key === '') json_out(['activo' => false]);

$c = readj(F_GCACHE);
$ocultas = readj(F_GOOGLE)['ocultas'] ?? [];
$filtrar = function (array $d) use ($ocultas) { $d['lista'] = array_values(array_filter($d['lista'] ?? [], fn($r) => !in_array(rid($r), $ocultas, true))); return $d; };
if (($c['pid'] ?? '') === $pid && ($c['t'] ?? 0) > time() - 43200 && isset($c['data'])) json_out($filtrar($c['data']));

$ch = curl_init('https://places.googleapis.com/v1/places/' . rawurlencode($pid) . '?languageCode=es&regionCode=CO');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_HTTPHEADER => [
        'X-Goog-Api-Key: ' . $key,
        'X-Goog-FieldMask: displayName,rating,userRatingCount,googleMapsUri,reviews',
    ],
]);
$raw = curl_exec($ch);
$code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$j = json_decode((string)$raw, true);

if ($code !== 200 || !is_array($j)) {
    if (isset($c['data'])) json_out($filtrar($c['data'])); // si Google falla, se muestra lo último que funcionó
    json_out(['activo' => false]);
}

$revs = [];
foreach (($j['reviews'] ?? []) as $r) {
    $txt = (string)($r['text']['text'] ?? $r['originalText']['text'] ?? '');
    if ($txt === '') continue;
    $revs[] = [
        'nombre' => (string)($r['authorAttribution']['displayName'] ?? 'Cliente de Google'),
        'perfil' => (string)($r['authorAttribution']['uri'] ?? ''),
        'foto' => (string)($r['authorAttribution']['photoUri'] ?? ''),
        'estrellas' => (int)($r['rating'] ?? 0),
        'texto' => mb_substr($txt, 0, 600),
        'fecha' => (string)($r['relativePublishTimeDescription'] ?? ''),
    ];
}
$data = [
    'activo' => true,
    'nombre' => (string)($j['displayName']['text'] ?? ''),
    'promedio' => round((float)($j['rating'] ?? 0), 1),
    'total' => (int)($j['userRatingCount'] ?? 0),
    'maps' => (string)($j['googleMapsUri'] ?? ''),
    'escribir' => 'https://search.google.com/local/writereview?placeid=' . rawurlencode($pid),
    'lista' => $revs,
];
writej(F_GCACHE, ['pid' => $pid, 't' => time(), 'data' => $data]);
json_out($filtrar($data));
