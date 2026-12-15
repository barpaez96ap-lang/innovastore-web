<?php
require __DIR__ . '/../lib/comun.php';
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
iniciar_sesion();
if (!logueado()) { header('Location: /admin/?ir=editor'); exit; }
$tok = h(csrf());
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf" content="<?= $tok ?>">
<link rel="icon" href="/favicon.ico?v=2" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/assets/icon/32.png?v=2"><title>Editor del inicio · Innova Store</title>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/site.css?v=11">
<style>
body{padding-top:64px;background:#F1F2F4}
.ed-bar{position:fixed;top:0;left:0;right:0;z-index:50;height:64px;background:#1B1D1F;color:#fff;display:flex;align-items:center;gap:10px;padding:0 16px;box-shadow:0 2px 10px rgba(0,0,0,.2)}
.ed-bar img{height:40px;background:#fff;border-radius:8px;padding:2px}
.ed-bar .sp{flex:1}.ed-bar .st{font-size:14px;color:#C9CDD2;margin-right:6px}
.ed-bar button,.ed-bar a{height:40px;padding:0 14px;border-radius:9px;border:1px solid #3A3F45;background:#2A2E33;color:#fff;font:inherit;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center}
.ed-bar .save{background:#0E713B;border-color:#0E713B}.ed-bar .save:disabled{opacity:.5;cursor:default}
.ed-bar button:hover,.ed-bar a:hover{filter:brightness(1.15);color:#fff}
#home{background:#fff;max-width:1240px;margin:16px auto 80px;box-shadow:0 1px 6px rgba(0,0,0,.08);transition:max-width .2s}
#home.movil{max-width:400px}
#home.movil .doors{grid-template-columns:1fr}#home.movil .it{grid-template-columns:1fr}#home.movil .it.img-der .it-img{order:0}
#home.movil .head{flex-wrap:wrap}#home.movil .lead{font-size:26px}
.blk{position:relative;outline:2px dashed transparent;outline-offset:-2px;min-height:40px}
.blk:hover{outline-color:#13609F}
.blk.oculto>*:not(.ed-tb){opacity:.35}
.blk.oculto:after{content:"Oculto: no se ve en la página";position:absolute;top:8px;left:50%;transform:translateX(-50%);background:#1B1D1F;color:#fff;font-size:12px;font-weight:700;padding:4px 10px;border-radius:99px;z-index:4}
.blk.drop-antes{box-shadow:inset 0 4px 0 #0E713B}.blk.drop-despues{box-shadow:inset 0 -4px 0 #0E713B}
.ed-tb{position:absolute;top:6px;right:6px;z-index:5;display:none;gap:4px;background:#1B1D1F;border-radius:10px;padding:4px;align-items:center}
.blk:hover .ed-tb,.blk:focus-within .ed-tb{display:flex}
.ed-tb .nm{color:#fff;font-size:12px;font-weight:700;padding:0 8px}
.ed-tb button{height:30px;min-width:30px;border:0;border-radius:7px;background:#2E3237;color:#fff;font:inherit;font-size:13px;font-weight:700;cursor:pointer;padding:0 8px}
.ed-tb button:hover{background:#13609F}.ed-tb [data-act=drag]{cursor:grab}
[data-e]{outline:1px dashed transparent;border-radius:4px;cursor:text}
[data-e]:hover{outline-color:#7AA7D6}[data-e]:focus{outline:2px solid #13609F;background:rgba(19,96,159,.05)}
.ph-txt{color:#9AA0A6;font-style:italic}
[data-ei]{cursor:pointer;position:relative}
[data-ei]:hover:after{content:"Cambiar imagen";position:absolute;top:10px;left:10px;background:rgba(27,29,31,.85);color:#fff;font-size:12px;font-weight:700;padding:5px 10px;border-radius:8px}
.ph-img{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#6B7075;font-weight:700;font-size:14px;text-align:center;padding:10px}
[data-eb]{cursor:pointer;position:relative}[data-eb]:hover{outline:2px solid #E8A317;outline-offset:2px}
.ed-add{display:flex;justify-content:center;height:0;position:relative;z-index:6}
.ed-add button{transform:translateY(-50%);height:30px;padding:0 14px;border-radius:99px;border:2px solid #0E713B;background:#fff;color:#0E713B;font:inherit;font-size:13px;font-weight:800;cursor:pointer;opacity:0;transition:opacity .15s}
.ed-add:hover button,.ed-add button:focus,#home:not(:has(.blk)) .ed-add button{opacity:1}
.ed-pop{position:fixed;z-index:60;background:#fff;border-radius:14px;box-shadow:0 10px 40px rgba(0,0,0,.25);padding:18px;width:min(360px,calc(100vw - 24px))}
.ed-pop h3{margin:0 0 10px;font-size:16px}
.ed-pop label{display:block;font-size:13px;font-weight:700;margin:10px 0 4px}
.ed-pop input[type=text],.ed-pop select{width:100%;box-sizing:border-box;height:40px;padding:0 10px;border:1px solid #CFCCC4;border-radius:9px;font:inherit;font-size:14px}
.ed-pop .row{display:flex;gap:8px;margin-top:14px;justify-content:flex-end}
.ed-pop .row button{height:38px;padding:0 14px;border-radius:9px;border:0;font:inherit;font-weight:700;cursor:pointer}
.ed-pop .ok{background:#0E713B;color:#fff}.ed-pop .no{background:#EEE}
.ed-menu{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ed-menu button{height:auto;padding:12px;border:1px solid #E4E2DC;border-radius:10px;background:#fff;font:inherit;text-align:left;cursor:pointer}
.ed-menu button:hover{border-color:#0E713B;background:#F2F8F4}.ed-menu b{display:block;font-size:14px}.ed-menu small{color:#6B7075}
.ed-drawer{position:fixed;top:64px;right:0;bottom:0;width:min(360px,100vw);background:#fff;z-index:55;box-shadow:-4px 0 20px rgba(0,0,0,.15);padding:20px;overflow:auto;transform:translateX(105%);transition:transform .2s}
.ed-drawer.on{transform:none}.ed-drawer h3{margin:0 0 6px}.ed-drawer .x{position:absolute;top:12px;right:12px;border:0;background:#EEE;border-radius:8px;width:34px;height:34px;font-size:18px;cursor:pointer}
.ed-drawer label{display:block;font-size:13px;font-weight:700;margin:14px 0 4px}
.ed-drawer input[type=text],.ed-drawer select{width:100%;box-sizing:border-box;height:40px;padding:0 10px;border:1px solid #CFCCC4;border-radius:9px;font:inherit;font-size:14px}
.ed-drawer .chk{display:flex;gap:8px;align-items:center;font-weight:600}
.ed-drawer .sub{border-top:1px solid #EEE;margin-top:16px;padding-top:4px}
.ed-drawer .mini{height:36px;padding:0 12px;border-radius:9px;border:1px solid #CFCCC4;background:#fff;font:inherit;font-weight:700;cursor:pointer;margin-top:6px}
#home .hero-track{flex-direction:column;transform:none!important}#home .hero-slide{border-bottom:3px solid #fff}#home .hero-slide.sin-img:after{content:"Clic aquí para subir la imagen del banner (1600 × 500 px)";position:absolute;right:16px;bottom:12px;background:rgba(0,0,0,.55);color:#fff;font-size:13px;font-weight:700;padding:6px 12px;border-radius:8px}#home .hero-nav,#home .hero-dots{display:none}
.ed-toast{position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1B1D1F;color:#fff;padding:12px 18px;border-radius:12px;font-weight:700;z-index:70;display:none;max-width:90vw}
.ed-toast.err{background:#9B1628}
.ed-help{max-width:1240px;margin:0 auto;padding:12px 16px 0;color:#4A4F55;font-size:14px}
@media(max-width:900px){.ed-bar .st,.ed-bar .hide-sm{display:none}}
</style>
</head>
<body>
<div class="ed-bar">
  <img src="/assets/logo.png?v=2" alt="Innova Store">
  <strong>Editor del inicio</strong>
  <span class="sp"></span>
  <span class="st" id="st">Sin cambios</span>
  <button type="button" id="b-undo" title="Deshacer">↶ Deshacer</button>
  <button type="button" id="b-movil" class="hide-sm">📱 Vista celular</button>
  <button type="button" id="b-rest" class="hide-sm">Restaurar original</button>
  <a href="/" target="_blank" rel="noopener" class="hide-sm">Ver página</a>
  <a href="/admin/">Panel</a>
  <button type="button" class="save" id="b-save" disabled>Guardar</button>
</div>
<p class="ed-help">Clic en un texto para escribir · clic en una imagen para cambiarla · clic en un botón para cambiar su texto, enlace o color · pasa el mouse por una sección para moverla, ocultarla o ajustarla · usa <b>+ Agregar bloque</b> entre secciones.</p>
<div id="home"><p style="padding:40px">Cargando…</p></div>
<div class="ed-drawer" id="drawer" aria-live="polite"></div>
<div class="ed-toast" id="toast" role="status"></div>
<input type="file" id="file" accept="image/jpeg,image/png,image/webp" hidden>
<script>window.INNOVA_EDITOR = true;</script>
<script src="/assets/secciones.js?v=11"></script>
<script src="/assets/bloques.js?v=11"></script>
<script src="/assets/store.js?v=11"></script>
<script src="/admin/editor.js?v=11"></script>
</body>
</html>
