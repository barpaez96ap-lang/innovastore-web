<?php
// Panel de productos: ver y editar los productos de la tienda (nombre, descripción, estado, variantes y fotos).
require __DIR__ . '/../lib/hapi.php';
header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
preparar_datos(); iniciar_sesion();
if (!logueado()) { header('Location: /admin/?ir=productos'); exit; }
$msg = ''; $err = []; $tok = h(csrf());
$pid = preg_replace('/[^A-Za-z0-9_]/', '', (string)($_GET['p'] ?? $_POST['p'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) $err[] = 'La sesión expiró. Vuelve a intentarlo.';
  elseif (isset($_POST['llave'])) {
    $t = trim((string)$_POST['token']);
    if ($t !== '') { writej(F_HAPI, ['token' => $t]); $r = hapi('GET', '/products?page=1'); $msg = $r['ok'] ? 'Llave guardada y conectada.' : ''; if (!$r['ok']) $err[] = 'Llave guardada, pero ' . hapi_error($r); }
  } elseif ($pid && isset($_POST['guardar'])) {
    $b = ['name' => trim((string)$_POST['name']), 'status' => in_array($_POST['status'] ?? '', ['draft','published','archived'], true) ? $_POST['status'] : 'draft'];
    if (isset($_POST['description'])) $b['description'] = mb_substr((string)$_POST['description'], 0, 5000);
    $r = hapi('PATCH', '/products/' . $pid, $b); if (!$r['ok']) $err[] = 'Producto: ' . hapi_error($r);
    $vs = [];
    foreach ((array)($_POST['v'] ?? []) as $vid => $v) {
      $vid = preg_replace('/[^A-Za-z0-9_]/', '', (string)$vid); if (!$vid) continue;
      $x = ['variant_id' => $vid, 'title' => trim((string)$v['title']) ?: 'Opción'];
      if (trim((string)$v['sku']) !== '') $x['sku'] = trim((string)$v['sku']);
      $pr = (int)preg_replace('/\D/', '', (string)$v['precio']); if ($pr > 0) $x['prices'] = [['amount' => $pr * 100]];
      $vs[] = $x;
    }
    if ($vs) { $r = hapi('PATCH', '/products/' . $pid . '/variants/batch', ['variants' => $vs]); if (!$r['ok']) $err[] = 'Variantes: ' . hapi_error($r); }
    $nt = trim((string)($_POST['nv_title'] ?? ''));
    if ($nt !== '') {
      $x = ['title' => $nt]; if (trim((string)$_POST['nv_sku']) !== '') $x['sku'] = trim((string)$_POST['nv_sku']);
      $x['prices'] = [['amount' => (int)preg_replace('/\D/', '', (string)$_POST['nv_precio']) * 100]];
      $r = hapi('POST', '/products/' . $pid . '/variants', $x); if (!$r['ok']) $err[] = 'Nueva variante: ' . hapi_error($r);
    }
    $urls = [];
    $iu = trim((string)($_POST['img_url'] ?? ''));
    if ($iu !== '') { if (!preg_match('~^https://~', $iu)) $err[] = 'La foto debe ser un enlace que empiece por https://'; else $urls[] = $iu; }
    $fs = $_FILES['img_file'] ?? null;
    if ($fs && is_array($fs['name'])) for ($i = 0; $i < count($fs['name']); $i++) {
      if (($fs['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
      [$ruta, $e] = guardar_imagen(['name' => $fs['name'][$i], 'tmp_name' => $fs['tmp_name'][$i], 'error' => $fs['error'][$i], 'size' => $fs['size'][$i]]);
      if ($e) $err[] = h($fs['name'][$i]) . ': ' . $e; else $urls[] = 'https://' . $_SERVER['HTTP_HOST'] . $ruta;
    }
    $iv = array_values(array_filter((array)($_POST['img_v'] ?? [])));
    foreach ($urls as $n => $u) {
      $x = ['image_url' => $u, 'is_thumbnail' => $n === 0 && !empty($_POST['img_thumb'])]; if ($iv) $x['variant_ids'] = $iv;
      $r = hapi('POST', '/products/' . $pid . '/images', $x); if (!$r['ok']) $err[] = 'Foto: ' . hapi_error($r);
    }
    if (!$err) $msg = 'Cambios guardados. Pueden tardar unos minutos en verse en la tienda.';
  } elseif ($pid && isset($_POST['borrar_v'])) {
    $vid = preg_replace('/[^A-Za-z0-9_]/', '', (string)$_POST['borrar_v']);
    $r = hapi('DELETE', '/products/' . $pid . '/variants/' . $vid); $r['ok'] ? $msg = 'Variante eliminada.' : $err[] = hapi_error($r);
  }
}

$css = '<style>body{font-family:Manrope,system-ui,sans-serif;margin:0;background:#F6F6F4;color:#1B1D1F}.w{max-width:1100px;margin:0 auto;padding:20px}a{color:#0E713B}h1{font-size:26px;margin:6px 0 14px}'
 . 'table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden}td,th{padding:8px 10px;border-bottom:1px solid #EEE;text-align:left;font-size:14px;vertical-align:middle}th{background:#F0F1EE}'
 . 'img.t{width:52px;height:52px;object-fit:contain;background:#fff;border:1px solid #EEE;border-radius:8px}input,select,textarea{font:inherit;padding:8px 10px;border:1px solid #CFCCC4;border-radius:8px;box-sizing:border-box}'
 . '.btn{display:inline-block;background:#0E713B;color:#fff;border:0;border-radius:9px;padding:10px 16px;font-weight:700;cursor:pointer;text-decoration:none}.b2{background:#2A2E33}.b3{background:#B3202F}'
 . '.ok{background:#EAF4EE;color:#0A5A2E;padding:12px;border-radius:10px;font-weight:600}.err{background:#FBEBED;color:#9B1628;padding:12px;border-radius:10px;font-weight:600}.hint{color:#555;font-size:13px}'
 . '.box{background:#fff;border-radius:12px;padding:16px;margin:0 0 16px}.tag{font-size:12px;font-weight:700;padding:2px 8px;border-radius:99px}.published{background:#EAF4EE;color:#0A5A2E}.draft{background:#FFF3D6;color:#7A5200}.archived{background:#EEE}'
 . '.gal{display:flex;gap:8px;flex-wrap:wrap}.gal img{width:90px;height:90px;object-fit:contain;border:1px solid #EEE;border-radius:8px;background:#fff}</style>';
$top = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Productos · Innova Store</title>'
 . '<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">' . $css . '</head><body><div class="w"><p><a href="/admin/">← Volver al panel</a></p>';
$out = ($msg ? '<p class="ok">' . h($msg) . '</p>' : '') . implode('', array_map(fn($e) => '<p class="err">' . h($e) . '</p>', $err));
$EST = ['published' => 'Publicado', 'draft' => 'Oculto', 'archived' => 'Archivado'];

if (hapi_token() === '') {
  echo $top . '<h1>Productos</h1>' . $out . '<div class="box"><p>Para editar productos desde aquí, pega una <b>llave de API de Hostinger</b>. Se crea en <a href="https://hpanel.hostinger.com/profile/api" target="_blank" rel="noopener">hpanel.hostinger.com → Perfil → API</a> → "Generar token". Se guarda en el servidor y no se vuelve a mostrar.</p>'
   . '<form method="post"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="llave" value="1"><input type="password" name="token" style="width:100%" autocomplete="off" placeholder="Pega la llave aquí"><p><button class="btn">Guardar llave</button></p></form></div></div></body></html>';
  exit;
}

$all = hapi_todos();
if (isset($all['error'])) { echo $top . '<h1>Productos</h1>' . $out . '<p class="err">No pude leer los productos. ' . h($all['error']) . '</p><div class="box"><form method="post"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="llave" value="1"><label>Cambiar la llave de API</label><br><input type="password" name="token" style="width:100%" autocomplete="off"><p><button class="btn">Guardar llave</button></p></form></div></div></body></html>'; exit; }
$lista = $all['lista'];

if ($pid) {
  $p = null; foreach ($lista as $x) if ($x['id'] === $pid) $p = $x;
  if (!$p) { echo $top . $out . '<p class="err">No encontré ese producto.</p></div></body></html>'; exit; }
  $cd = canal_descripciones()[$pid] ?? ['desc' => '', 'slug' => ''];
  $f = '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="' . $tok . '"><input type="hidden" name="p" value="' . h($pid) . '"><input type="hidden" name="guardar" value="1">';
  $f .= '<div class="box"><label><b>Nombre</b></label><br><input name="name" value="' . h($p['title']) . '" style="width:100%" maxlength="255">'
   . '<p><label><b>Estado</b></label> <select name="status">' . implode('', array_map(fn($k) => '<option value="' . $k . '"' . ($p['status'] === $k ? ' selected' : '') . '>' . $EST[$k] . '</option>', array_keys($EST))) . '</select>'
   . ($cd['slug'] && $p['status'] === 'published' ? ' · <a href="/producto/' . h($cd['slug']) . '/" target="_blank">Ver en la tienda</a>' : '') . '</p>'
   . ($p['status'] === 'published' ? '<label><b>Descripción</b></label><br><textarea name="description" rows="8" style="width:100%">' . h(strip_tags(str_replace(['<br>','</p>'], "\n", $cd['desc']))) . '</textarea>' : '<p class="hint">La descripción se puede editar cuando el producto esté publicado.</p>') . '</div>';
  $f .= '<div class="box"><b>Opciones (variantes)</b><p class="hint">Si el SKU existe en Odoo, el precio de la tienda lo toma de Odoo cada 6 horas; el precio de aquí se usa solo si no hay SKU en Odoo.</p><table><tr><th>Foto</th><th>Nombre de la opción</th><th>SKU</th><th>Precio (pesos)</th><th></th></tr>';
  foreach ($p['variants'] ?? [] as $v) {
    $f .= '<tr><td>' . ($v['image_url'] ? '<img class="t" src="' . h($v['image_url']) . '" alt="">' : '<span class="hint">General</span>') . '</td><td><input name="v[' . h($v['id']) . '][title]" value="' . h($v['title']) . '"></td><td><input name="v[' . h($v['id']) . '][sku]" value="' . h($v['sku']) . '" style="width:140px"></td>'
     . '<td><input name="v[' . h($v['id']) . '][precio]" value="' . h(number_format(($v['prices'][0]['amount'] ?? 0) / 100, 0, ',', '.')) . '" style="width:130px"></td>'
     . '<td>' . (count($p['variants']) > 1 ? '<button class="btn b3" name="borrar_v" value="' . h($v['id']) . '" formnovalidate onclick="return confirm(\'¿Eliminar esta opción? No se puede deshacer.\')">Eliminar</button>' : '') . '</td></tr>';
  }
  $f .= '<tr><td class="hint">Nueva</td><td><input name="nv_title" placeholder="Ej: DTL 15000"></td><td><input name="nv_sku" style="width:140px"></td><td><input name="nv_precio" style="width:130px"></td><td></td></tr></table></div>';
  $f .= '<div class="box"><b>Fotos</b><div class="gal" style="margin:10px 0">' . implode('', array_map(fn($m) => '<img src="' . h($m['url']) . '" alt="">', $p['media'] ?? [])) . '</div>'
   . '<label>Agregar foto (enlace de la imagen, por ejemplo copiado de Mercado Libre: clic derecho en la foto → "Copiar dirección de imagen")</label><br><input name="img_url" type="url" style="width:100%" placeholder="https://...">'
   . '<p><label><b>O sube fotos desde tu computador</b> (JPG, PNG o WEBP, máximo 4 MB cada una)</label><br><input type="file" name="img_file[]" accept="image/jpeg,image/png,image/webp" multiple></p>'
   . '<p>Esta foto es de la opción: ' . implode(' ', array_map(fn($v) => '<label style="white-space:nowrap"><input type="checkbox" name="img_v[]" value="' . h($v['id']) . '"> ' . h($v['title']) . '</label>', $p['variants'] ?? [])) . '</p>'
   . '<label><input type="checkbox" name="img_thumb" value="1"> Usarla como foto principal</label><p class="hint">Si no marcas ninguna opción, la foto queda para el producto en general. Para quitar fotos usa Hostinger.</p></div>';
  $f .= '<p><button class="btn">Guardar cambios</button> <a class="btn b2" href="/admin/productos.php">Volver a la lista</a></p></form>';
  echo $top . '<h1>' . h($p['title']) . '</h1>' . $out . $f . '</div></body></html>'; exit;
}

$rows = '';
foreach ($lista as $p) {
  $rows .= '<tr data-q="' . h(mb_strtolower($p['title'] . ' ' . implode(' ', array_map(fn($v) => $v['sku'] . ' ' . $v['title'], $p['variants'] ?? [])))) . '" data-s="' . h($p['status']) . '"><td>' . ($p['thumbnail'] ? '<img class="t" src="' . h($p['thumbnail']) . '" alt="" loading="lazy">' : '<span class="hint">Sin foto</span>') . '</td><td>' . h($p['title']) . '</td><td><span class="tag ' . h($p['status']) . '">' . h($EST[$p['status']] ?? $p['status']) . '</span></td><td>' . count($p['variants'] ?? []) . '</td><td><a class="btn" href="?p=' . h($p['id']) . '">Editar</a></td></tr>';
}
echo $top . '<h1>Productos (' . count($lista) . ')</h1>' . $out . '<p><input id="q" placeholder="Buscar por nombre o SKU" style="width:60%"> <select id="fs"><option value="">Todos</option><option value="published">Publicados</option><option value="draft">Ocultos</option><option value="sinfoto">Sin foto</option></select></p>'
 . '<table id="tb"><tr><th>Foto</th><th>Producto</th><th>Estado</th><th>Opciones</th><th></th></tr>' . $rows . '</table>'
 . '<script>function f(){var q=document.getElementById("q").value.toLowerCase(),s=document.getElementById("fs").value;document.querySelectorAll("#tb tr[data-q]").forEach(function(r){var ok=r.dataset.q.indexOf(q)>-1&&(!s||(s=="sinfoto"?!r.querySelector("img"):r.dataset.s==s));r.style.display=ok?"":"none"})}document.getElementById("q").oninput=f;document.getElementById("fs").onchange=f</script></div></body></html>';
