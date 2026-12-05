<?php
require __DIR__ . '/../lib/comun.php';
$def = defaults();
$sav = readj(F_CONTENIDO);
$out = [];
foreach ($def as $k => $v) { if (is_string($v)) $out[$k] = (isset($sav[$k]) && is_string($sav[$k])) ? $sav[$k] : $v; }
$out['home'] = home_actual();
json_out($out);
