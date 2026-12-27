<?php
// Precios vigentes desde Odoo (SKU => centavos). La página los aplica encima de los de la tienda.
require __DIR__ . '/../lib/odoo.php';
header('Cache-Control: public, max-age=300');
json_out(['precios' => (object)precios_odoo()]);
