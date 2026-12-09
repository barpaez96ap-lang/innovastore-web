<?php
// Qué medios de pago están activos y el número de Nequi (nada secreto sale de aquí).
require __DIR__ . '/../lib/comun.php';
$p = pagos_cfg();
json_out(['metodos' => metodos_activos(), 'nequi' => $p['nequi']]);
