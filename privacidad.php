<?php
/** Política de privacidad de Gas JR. Los datos del negocio salen del panel. */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
try { $c = gj_config(); } catch (Throwable $ex) { $c = gj_merge(gj_defaults(), []); }
$L = $c['local']; $tel = $c['contacto']['telefono'];
$meses = (int)($c['pedidos']['meses_guardado'] ?? 12);
$actualizada = is_file(GASJR_DATA . '/config.php') ? date('d-m-Y', filemtime(__FILE__)) : date('d-m-Y');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Política de privacidad · Gas JR</title>
<meta name="description" content="Cómo Gas JR usa y protege los datos de sus clientes.">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--ink:#0b1f4d;--brand:#1240c4;--muted:#5d6987;--line:#e2e7f1;--soft:#eef2fb;--bg:#fff;color-scheme:light}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.7 "Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
.wrap{max-width:760px;margin:0 auto;padding:40px max(20px,env(safe-area-inset-right,0px)) 72px max(20px,env(safe-area-inset-left,0px))}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:40px}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;letter-spacing:-.03em;color:var(--ink);text-decoration:none}
.brand i{font-style:normal;color:var(--brand);margin-left:3px}
.back{font-size:14px;font-weight:600;color:var(--brand);text-decoration:none}
h1{font-size:clamp(30px,5vw,42px);line-height:1.1;letter-spacing:-.03em;margin:0 0 8px}
.upd{color:var(--muted);font-size:14px;margin:0 0 32px}
h2{font-size:19px;letter-spacing:-.02em;margin:36px 0 8px}
p,li{color:#33405f}
ul{padding-left:20px}
.box{padding:18px 20px;border-radius:14px;background:var(--soft);margin:16px 0}
a{color:var(--brand)}
a:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
</style>
</head>
<body>
<main class="wrap">
  <div class="top">
    <a class="brand" href="./"><svg width="34" height="34" viewBox="0 0 48 48" aria-hidden="true"><rect width="48" height="48" rx="14" fill="#0b1f4d"/><path d="M24 8.5c-1 5.2-7.5 9.2-7.5 16.5a7.5 7.5 0 0 0 15 0c0-3.2-1.5-5.8-3.2-7.5-.3 2.8-1.7 4.3-3.4 4.9C26.4 18.6 26 13.2 24 8.5z" fill="#5aa0ff"/><path d="M24 25.5c-.7 2.1-3.1 3.5-3.1 6.1a3.1 3.1 0 0 0 6.2 0c0-2.1-1.7-3.8-3.1-6.1z" fill="#fff"/></svg>Gas<i>JR</i></a>
    <a class="back" href="./">← Volver a la página</a>
  </div>

  <h1>Política de privacidad</h1>
  <p class="upd">Última actualización: <?= e($actualizada) ?></p>

  <div class="box">En simple: usamos tus datos <b>solo para entregarte tu pedido</b>. No los vendemos ni los compartimos con terceros para publicidad.</div>

  <h2>1. Quiénes somos</h2>
  <p><b><?= e($L['nombre']) ?></b>, distribuidora de gas licuado ubicada en <?= e($L['direccion']) ?><?= $L['comuna'] ? ', ' . e($L['comuna']) : '' ?>. Contacto: <?= e($tel) ?> (teléfono y WhatsApp). Somos responsables de los datos que nos entregas a través de este sitio.</p>

  <h2>2. Qué datos recogemos</h2>
  <p>Cuando haces un pedido con el asistente de la página:</p>
  <ul>
    <li>Los cilindros que pides, la forma de entrega y el medio de pago.</li>
    <li>Tu comuna y dirección, si pides a domicilio.</li>
    <li>Tu nombre, si decides escribirlo (es opcional).</li>
    <li>Una huella cifrada de tu conexión, que solo usamos para evitar pedidos falsos o repetidos. No guardamos tu dirección IP.</li>
  </ul>
  <p><b>Descuento QR:</b> para habilitarlo te pedimos, una sola vez, tu <b>RUT</b> y el <b>número de documento</b> de tu carnet. Los usamos solo para verificar tu identidad y controlar que el descuento se use una vez al mes por persona. No los usamos para publicidad ni los compartimos con terceros. Puedes pedir que los eliminemos cuando quieras; en ese caso el descuento queda desactivado.</p>
  <p>Si nos escribes por WhatsApp, también recibimos tu número de teléfono a través de esa aplicación, que tiene su propia política de privacidad.</p>

  <h2>3. Para qué los usamos</h2>
  <ul>
    <li>Preparar, confirmar y entregar tu pedido.</li>
    <li>Contactarte si hay dudas con la dirección o el pedido.</li>
    <li>Habilitar y controlar el descuento QR (uno al mes por persona).</li>
    <li>Llevar estadísticas internas de ventas (por ejemplo, cuántos cilindros se venden por comuna), sin identificar a las personas.</li>
  </ul>
  <p>La base para usarlos es tu consentimiento, que entregas al enviar el pedido, y la necesidad de cumplir con la entrega que nos solicitas.</p>

  <h2>4. Cuánto tiempo los guardamos</h2>
  <p>Los pedidos se borran automáticamente después de <b><?= $meses ?> meses</b>. Antes de ese plazo puedes pedirnos que los eliminemos.</p>

  <h2>5. Con quién los compartimos</h2>
  <p>Solo con el personal de <?= e($L['nombre']) ?> que gestiona y reparte los pedidos. El sitio está alojado en Hostinger, que actúa como proveedor de almacenamiento. No compartimos tus datos con otras empresas, salvo que la ley nos obligue.</p>

  <h2>6. Datos guardados en tu teléfono</h2>
  <p>Para que puedas <b>repetir tu último pedido</b> con un toque, la página guarda ese pedido en tu propio navegador (almacenamiento local). Esa información no se envía a nadie y la puedes borrar cuando quieras limpiando los datos del navegador. No usamos cookies de publicidad ni de seguimiento.</p>

  <h2>7. Tus derechos</h2>
  <p>De acuerdo con la Ley N° 19.628 sobre protección de la vida privada y sus modificaciones, puedes pedirnos en cualquier momento:</p>
  <ul>
    <li>Saber qué datos tuyos tenemos.</li>
    <li>Corregirlos si están mal.</li>
    <li>Eliminarlos.</li>
    <li>Oponerte a que los usemos.</li>
  </ul>
  <p>Escríbenos al <?= e($tel) ?> por WhatsApp o pasa por nuestro local. Respondemos en un plazo máximo de 15 días hábiles.</p>

  <h2>8. Seguridad</h2>
  <p>Los datos se guardan en una carpeta privada del servidor, fuera del acceso público, y solo el personal autorizado puede verlos con usuario y contraseña.</p>

  <h2>9. Cambios a esta política</h2>
  <p>Si cambiamos esta política, publicaremos la nueva versión en esta misma página con su fecha de actualización.</p>
</main>
</body>
</html>
