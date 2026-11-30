<?php
require __DIR__ . '/inc/bootstrap.php';
try { $c = gj_config(); } catch (Throwable $ex) { $c = gj_merge(gj_defaults(), []); }
$pub = gj_public($c);
$tel = $c['contacto']['telefono'];
$h = $c['horario'];
$horaCorta = $h['semana_dias'] . ' ' . $h['semana_horas'];
$horaLarga = $h['semana_dias'] . ' ' . $h['semana_horas'] . ' · ' . $h['domingo_dias'] . ' ' . $h['domingo_horas'];
$L = $c['local']; $L2 = $c['local2'];
$mapsUrl = gj_maps_url($L['direccion'], $L['comuna']);
$items = $c['precios']['items'];
$mp = (string)$c['precios']['mas_pedido'];
$fmt = fn($v) => $v === null || $v === '' ? null : number_format((int)$v, 0, ',', '.');
$tagKg = $mp && isset($items[$mp]) ? $mp : '11';
$tagL = gj_precio_info($c, $tagKg, 'local'); $tagD = gj_precio_info($c, $tagKg, 'domicilio');
$tagOp = array_filter([['l', $tagL], ['d', $tagD]], fn($x) => $x[1]['final'] !== null);
usort($tagOp, fn($a, $b) => $a[1]['final'] <=> $b[1]['final']);
$tagMin = $tagOp ? (int)$tagOp[0][1]['final'] : null;
$tagModo = $tagOp && $tagOp[0][0] === 'l' ? 'en local' : 'a domicilio';
$tagQr = $tagOp && $tagOp[0][1]['qr'] !== null;
$textoQr = $c['precios']['texto_qr'] ?: 'con el uso de descuento QR';
$CYL = ['5' => [166, 36], '11' => [188, 40], '15' => [218, 48], '45' => [336, 30]];
$redes = array_filter($c['redes']);
$desc = !empty($c['precios']['descuento']);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($c['seo']['titulo']) ?></title>
<meta name="description" content="<?= e($c['seo']['descripcion']) ?>">
<meta name="theme-color" content="#0b1f4d">
<meta property="og:title" content="<?= e($c['seo']['titulo']) ?>">
<meta property="og:description" content="<?= e($c['seo']['descripcion']) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="es_CL">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
html{-webkit-text-size-adjust:100%}
:root{padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
body{margin:0}
img{max-width:100%}
[hidden]{display:none!important}
.mapa{margin-top:20px;border-radius:16px;overflow:hidden;border:1px solid var(--line);aspect-ratio:16/10;max-width:100%;background:var(--soft)}
.mapa iframe{display:block;width:100%;height:100%;border:0}
</style>
<style>
/* Layout: página blanca de catálogo; títulos serif azul marino, cilindros como fotografía de producto sobre un pedestal suave, líneas finas en vez de cajas. */
:root{
  --bg:#ffffff; --bg-2:#f5f7fc; --ink:#0b1f4d; --brand:#1240c4; --brand-2:#2f6bff;
  --muted:#5d6987; --line:#e2e7f1; --soft:#eef2fb; --wa:#1fb855;
  --f-serif:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
  --f-sans:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
  --ease:cubic-bezier(.2,.8,.2,1);
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--ink);font-family:var(--f-sans);font-size:16px;line-height:1.65;-webkit-font-smoothing:antialiased}
h1,h2,h3{margin:0;font-weight:400;text-wrap:balance}
p{margin:0}
a{color:inherit}
.wrap{max-width:1180px;margin:0 auto;padding-left:max(20px,env(safe-area-inset-left,0px));padding-right:max(20px,env(safe-area-inset-right,0px))}
.eyebrow{display:inline-flex;align-items:center;gap:10px;font-size:12px;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:var(--brand)}
.eyebrow::before{content:"";width:22px;height:1px;background:currentColor}
.serif{font-family:var(--f-serif)}
.serif em{font-style:italic;color:var(--brand)}

.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;font:600 14.5px/1 var(--f-sans);letter-spacing:.01em;padding:16px 26px;border-radius:999px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .3s,color .3s,border-color .3s,transform .3s var(--ease)}
.btn:hover{transform:translateY(-2px)}
.btn:focus-visible,.copy:focus-visible,.fab:focus-visible,.contact:focus-visible,.social a:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
.btn-dark{background:var(--ink);color:#fff}
.btn-dark:hover{background:var(--brand)}
.btn-ghost{border-color:var(--line);color:var(--ink);background:#fff}
.btn-ghost:hover{border-color:var(--ink)}
.copy{font:600 13px var(--f-sans);padding:9px 16px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);cursor:pointer;transition:border-color .3s}
.copy:hover{border-color:var(--ink)}

/* ---------- NAV ---------- */
.top{position:sticky;top:env(safe-area-inset-top,0px);z-index:15;background:#ffffffe6;backdrop-filter:saturate(1.4) blur(14px);border-bottom:1px solid transparent;transition:border-color .3s}
.top.scrolled{border-bottom-color:var(--line)}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:16;background:#fff}
.nav{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-block:18px}
.logo{display:flex;align-items:center;gap:12px;text-decoration:none;font-weight:700;font-size:18px;letter-spacing:-.01em;color:var(--ink)}
.logo-mark{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:var(--ink);color:#fff;font-family:var(--f-serif);font-size:17px;letter-spacing:.02em}
.nav-links{display:flex;gap:30px;font-size:14px;font-weight:500;color:var(--muted)}
.nav-links a{text-decoration:none;position:relative;transition:color .3s}
.nav-links a::after{content:"";position:absolute;left:0;right:0;bottom:-6px;height:1px;background:var(--ink);transform:scaleX(0);transform-origin:left;transition:transform .35s var(--ease)}
.nav-links a:hover{color:var(--ink)}
.nav-links a:hover::after{transform:scaleX(1)}

/* ---------- HERO ---------- */
.hero{position:relative;overflow:hidden}
.hero-grid{display:grid;grid-template-columns:1fr 1.05fr;gap:40px;align-items:center;padding-block:56px 40px}
.hero-copy{display:flex;flex-direction:column;gap:26px;min-width:0}
.hero h1{font-family:var(--f-serif);font-weight:500;font-size:clamp(38px,4.6vw,64px);line-height:1.08;letter-spacing:-.015em}
.hero h1 em{font-style:italic;color:var(--brand)}
.contacts{display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:520px}
.contact{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:18px;border:1px solid var(--line);background:#fff;text-decoration:none;transition:border-color .3s,box-shadow .3s,transform .3s var(--ease);min-width:0}
.contact:hover{border-color:transparent;box-shadow:0 18px 40px -22px #0b1f4d55;transform:translateY(-3px)}
.contact .ic{flex:none;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;color:#fff;background:var(--ink)}
.contact.wa .ic{background:var(--wa)}
.contact small{display:block;font-size:12px;color:var(--muted);letter-spacing:.04em}
.contact b{display:block;font-size:16px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.num-row{display:flex;flex-wrap:wrap;align-items:center;gap:14px;font-size:14px;color:var(--muted)}
.num-row .phone-num{font-weight:700;color:var(--ink);font-variant-numeric:tabular-nums;user-select:all}
.hero .lead{color:var(--muted);font-size:17px;max-width:30em;padding-top:20px;border-top:1px solid var(--line)}

/* Vitrina de cilindros */
.stage{position:relative;min-width:0;padding-top:30px}
.stage::before{content:"";position:absolute;left:50%;top:44%;width:94%;aspect-ratio:1;transform:translate(-50%,-50%);border-radius:50%;background:radial-gradient(circle at 50% 45%,#e9efff 0%,#f4f7ff 45%,#ffffff00 70%);z-index:0}
.lineup{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:center;gap:clamp(4px,1.2vw,14px)}
.unit{display:flex;flex-direction:column;align-items:center;gap:14px;min-width:0;animation:rise 1.1s var(--ease) both}
.unit:nth-child(1){animation-delay:.05s}.unit:nth-child(2){animation-delay:.15s}.unit:nth-child(3){animation-delay:.25s}.unit:nth-child(4){animation-delay:.35s}
@keyframes rise{from{transform:translateY(40px)}to{transform:none}}
.unit .cyl-svg{width:100%;transition:transform .5s var(--ease)}
.unit:hover .cyl-svg{transform:translateY(-8px)}
.unit svg{display:block;width:100%;height:auto}
.unit .lbl{font-family:var(--f-serif);font-size:clamp(20px,2vw,26px);line-height:1;color:var(--ink)}
.unit .lbl small{font-family:var(--f-sans);font-size:11px;font-weight:600;letter-spacing:.14em;color:var(--muted);margin-left:4px}
.u5{width:19%}.u11{width:20%}.u15{width:25.5%}.u45{width:20%}
.floor{position:relative;z-index:1;height:1px;margin:0 6% 0;background:linear-gradient(90deg,transparent,var(--line) 20%,var(--line) 80%,transparent)}

/* Franja de beneficios */
.perks{border-block:1px solid var(--line)}
.perks .wrap{display:grid;grid-template-columns:repeat(4,1fr)}
.perks div{display:flex;align-items:center;gap:14px;padding-block:22px;font-size:14.5px;font-weight:600;min-width:0}
.perks div + div{padding-left:24px;border-left:1px solid var(--line)}
.perks svg{flex:none;color:var(--brand)}

/* ---------- SECCIONES ---------- */
section.band{padding-block:110px}
.sec-head{display:flex;flex-direction:column;gap:16px;max-width:680px;margin-bottom:56px}
.sec-head h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(32px,3.6vw,48px);line-height:1.12;letter-spacing:-.01em}
.sec-head h2 em{font-style:italic;color:var(--brand)}
.sec-head p{color:var(--muted);font-size:17px}
.reveal{animation:none}
@supports (animation-timeline: view()){
  .reveal{animation:fadeUp linear both;animation-timeline:view();animation-range:entry 0% entry 40%}
  @keyframes fadeUp{from{opacity:.25;transform:translateY(28px)}to{opacity:1;transform:none}}
}

/* Descuentos */
.deal{position:relative;overflow:hidden;display:grid;grid-template-columns:1fr 1.2fr;gap:48px;align-items:center;padding:56px;border-radius:28px;color:#fff;background:radial-gradient(600px 400px at 100% 0%,#2f6bff 0%,transparent 60%),linear-gradient(140deg,#0b1f4d 0%,#12309a 100%)}
.deal::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 40%,#ffffff14 50%,transparent 60%);background-size:250% 100%;animation:sheen 7s ease-in-out infinite;pointer-events:none}
@keyframes sheen{0%,60%{background-position:120% 0}100%{background-position:-120% 0}}
.deal-copy{position:relative;z-index:1;display:flex;flex-direction:column;align-items:flex-start;gap:18px;min-width:0}
.deal .eyebrow{color:#b9cdff}
.deal h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(30px,3.2vw,44px);line-height:1.12}
.deal h2 em{font-style:italic;color:#b9cdff}
.deal-copy p{color:#d3defa;max-width:28em}
.deal .btn{background:#fff;color:var(--ink)}
.deal-items{position:relative;z-index:1;display:grid;grid-template-columns:1fr 1fr;gap:16px;min-width:0}
.offer{display:flex;align-items:flex-end;gap:16px;padding:24px 22px;border-radius:20px;background:#ffffff10;border:1px solid #ffffff22;min-width:0;transition:background .3s,transform .4s var(--ease)}
.offer:hover{background:#ffffff18;transform:translateY(-4px)}
.offer-pic{flex:none;width:30%;max-width:96px}
.offer-pic svg{display:block;width:100%;height:auto}
.offer-txt{display:flex;flex-direction:column;gap:4px;min-width:0;padding-bottom:4px}
.offer-kg{font-size:11.5px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:#b9cdff}
.offer-amt{font-family:var(--f-serif);font-weight:600;font-size:clamp(30px,2.8vw,40px);line-height:1;font-variant-numeric:tabular-nums;white-space:nowrap}
.offer-amt small{font-size:.55em;margin-right:3px;vertical-align:.45em}
.offer-lbl{font-size:13.5px;color:#d3defa}
.deal-note{margin-top:16px;font-size:13px;color:var(--muted)}

/* Cilindros */
.cyl-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
.cyl{position:relative;display:flex;flex-direction:column;align-items:center;gap:18px;min-width:0}
.cyl .pic{width:100%;aspect-ratio:4/5;max-width:100%;display:flex;align-items:flex-end;justify-content:center;padding:28px 0 26px;border-radius:22px;background:radial-gradient(80% 60% at 50% 35%,#ffffff 0%,#eef2fb 70%,#e6ecf8 100%);overflow:hidden;transition:box-shadow .4s}
.cyl:hover .pic{box-shadow:0 30px 50px -36px #0b1f4d88}
.cyl .pic > div{transition:transform .5s var(--ease)}
.cyl:hover .pic > div{transform:translateY(-8px) scale(1.02)}
.cyl .pic svg{display:block;width:100%;height:auto}
.cyl .meta{display:flex;align-items:baseline;justify-content:space-between;width:100%;padding-inline:4px;border-top:1px solid var(--line);padding-top:14px}
.cyl .kg{font-family:var(--f-serif);font-weight:500;font-size:34px;line-height:1}
.cyl .kg small{font-family:var(--f-sans);font-size:12px;font-weight:600;letter-spacing:.14em;color:var(--muted);margin-left:6px}
.cyl .use{font-size:12px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.tag{position:absolute;top:16px;left:16px;z-index:2;font-size:10.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;padding:6px 11px;border-radius:999px;background:var(--ink);color:#fff}

/* Locales */
.locales{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.local{display:grid;grid-template-columns:auto 1fr;gap:28px;padding:36px;border-radius:24px;border:1px solid var(--line);background:#fff;transition:box-shadow .4s,border-color .4s;min-width:0}
.local:hover{border-color:transparent;box-shadow:0 30px 60px -40px #0b1f4d77}
.local .big{font-family:var(--f-serif);font-weight:500;font-size:60px;line-height:.85;color:var(--brand)}
.local h3{font-family:var(--f-serif);font-weight:500;font-size:28px;line-height:1.1;margin-bottom:18px}
.local dl{display:grid;grid-template-columns:auto 1fr;gap:12px 20px;margin:0;font-size:15px}
.local dt{font-size:11.5px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);padding-top:3px}
.local dd{margin:0}
.local > div{min-width:0}

/* Pasos */
.alt{background:var(--bg-2)}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:40px;position:relative}
.step{display:flex;flex-direction:column;gap:12px;padding-top:26px;border-top:1px solid #cdd6ea;position:relative}
.step::before{content:"";position:absolute;left:0;top:-1px;height:2px;width:48px;background:var(--brand)}
.step .k{font-family:var(--f-serif);font-weight:500;font-size:48px;line-height:1;color:var(--brand)}
.step h3{font-size:20px;font-weight:700;letter-spacing:-.01em}
.step p{color:var(--muted)}

/* Seguridad */
.safety{display:grid;grid-template-columns:.95fr 1.05fr;gap:72px;align-items:start}
.safety .sec-head{margin-bottom:0}
.emergency{margin-top:12px;padding:28px;border-radius:22px;background:var(--soft);display:flex;flex-direction:column;gap:12px}
.emergency b.q{font-family:var(--f-serif);font-weight:500;font-size:26px;line-height:1.1;color:var(--ink)}
.emergency p{color:var(--ink);font-size:15.5px}
.emergency .nums{display:flex;flex-wrap:wrap;gap:10px;margin-top:4px}
.emergency .nums span{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;background:#fff;font-weight:700;font-size:14.5px;font-variant-numeric:tabular-nums}
.emergency .nums span.hot{background:var(--ink);color:#fff}
.safety-list{list-style:none;margin:0;padding:0}
.safety-list li{display:grid;grid-template-columns:64px 1fr;gap:16px;padding:26px 0;border-bottom:1px solid var(--line)}
.safety-list li:first-child{border-top:1px solid var(--line)}
.safety-list .n{font-family:var(--f-serif);font-size:36px;line-height:1;color:var(--brand)}
.safety-list b{display:block;font-size:17.5px;margin-bottom:6px}
.safety-list span{color:var(--muted)}

/* CTA final */
.final{border-top:1px solid var(--line);background:radial-gradient(700px 360px at 90% 100%,#e8eeff 0%,transparent 65%),#fff}
.final-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:48px;align-items:center;padding-block:110px}
.final h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(36px,4.4vw,60px);line-height:1.08}
.final h2 em{font-style:italic;color:var(--brand)}
.final p{color:var(--muted);font-size:18px;margin-top:20px}
.final-box{display:flex;flex-direction:column;gap:16px;padding:32px;border-radius:24px;border:1px solid var(--line);background:#fff;box-shadow:0 30px 60px -45px #0b1f4d66;min-width:0}
.final-box small{font-size:11.5px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--muted)}
.final-box .phone-num{font-family:var(--f-serif);font-weight:500;font-size:clamp(28px,3vw,38px);line-height:1;font-variant-numeric:tabular-nums;user-select:all}
.final-box .row{display:flex;flex-wrap:wrap;gap:10px}

/* Footer */
footer{border-top:1px solid var(--line);background:var(--bg-2);color:var(--ink);font-size:15px}
.foot{display:grid;grid-template-columns:1.2fr 1.1fr 1fr .9fr;gap:44px;padding-block:72px 52px}
.foot > div{display:flex;flex-direction:column;gap:12px;min-width:0}
.foot h4{margin:0 0 6px;font-size:11.5px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--muted)}
.foot a{text-decoration:none;color:var(--ink);transition:color .3s}
.foot a:hover{color:var(--brand)}
.f-logo{display:flex;align-items:center;gap:12px;font-weight:700;font-size:22px}
.f-logo span{width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:var(--ink);color:#fff;font-family:var(--f-serif);font-weight:400;font-size:20px}
.foot p,.social-note{color:var(--muted)}
.social-note{font-size:13px}
.foot .big{font-family:var(--f-serif);font-weight:500;font-size:24px;line-height:1.1;font-variant-numeric:tabular-nums}
.foot hr{width:100%;border:0;border-top:1px solid var(--line);margin:6px 0}
.social{display:flex;gap:10px;margin-top:6px}
.social a{width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:#fff;border:1px solid var(--line);transition:transform .3s var(--ease),border-color .3s}
.social a:hover{transform:translateY(-3px);border-color:var(--ink)}
.emg{display:inline-flex;align-items:center;gap:8px;align-self:flex-start;padding:9px 16px;border-radius:999px;background:var(--ink);color:#fff;font-weight:700;font-variant-numeric:tabular-nums}
.hours{margin:0;display:flex;flex-direction:column;gap:2px}
.hours dt{color:var(--muted);font-size:14px}
.hours dd{margin:0 0 14px;font-family:var(--f-serif);font-weight:500;font-size:22px;line-height:1.15;font-variant-numeric:tabular-nums}
.foot-bottom{border-top:1px solid var(--line)}
.foot-bottom .wrap{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;padding-block:22px;font-size:13px;color:var(--muted)}

/* Flotantes */
.fab{position:fixed;right:calc(18px + env(safe-area-inset-right,0px));z-index:20;display:flex;align-items:center;gap:10px;text-decoration:none;font-weight:700;border-radius:999px;transition:transform .3s var(--ease)}
.fab:hover{transform:translateY(-3px)}
.fab-call{bottom:calc(18px + env(safe-area-inset-bottom,0px));padding:15px 22px;background:var(--ink);color:#fff;box-shadow:0 16px 34px -14px #0b1f4daa}
.fab-wa{bottom:calc(84px + env(safe-area-inset-bottom,0px));width:52px;height:52px;justify-content:center;background:var(--wa);color:#fff;box-shadow:0 14px 30px -12px #1fb855}
.fab-wa::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--wa);animation:ring 2.4s ease-out infinite}
@keyframes ring{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.6);opacity:0}}
.toast{position:fixed;left:50%;bottom:calc(150px + env(safe-area-inset-bottom,0px));transform:translateX(-50%);background:var(--ink);color:#fff;padding:10px 18px;border-radius:999px;font-size:14px;font-weight:600;z-index:30}

/* Responsivo */
@media (max-width:980px){
  .hero-grid,.safety,.final-grid,.deal{grid-template-columns:1fr}
  .stage{max-width:560px;width:100%;margin:0 auto}
  .cyl-grid{grid-template-columns:repeat(2,1fr)}
  .perks .wrap{grid-template-columns:1fr 1fr}
  .perks div:nth-child(3){padding-left:0;border-left:0}
  .perks div:nth-child(n+3){border-top:1px solid var(--line)}
  .locales,.steps{grid-template-columns:1fr}
  .steps{gap:32px}
  .nav-links{display:none}
  .deal{padding:40px 32px;gap:32px}
  .foot{grid-template-columns:1fr 1fr}
  .safety{gap:48px}
}
@media (max-width:560px){
  section.band{padding-block:80px}
  .hero-grid{padding-block:32px 24px}
  .contacts{grid-template-columns:1fr}
  .perks div{font-size:13px;gap:10px}
  .perks div + div{padding-left:14px}
  .deal{padding:30px 20px;border-radius:22px}
  .deal-items{grid-template-columns:1fr}
  .local{grid-template-columns:1fr;gap:12px;padding:28px}
  .local .big{font-size:52px}
  .foot{grid-template-columns:1fr;gap:36px;padding-block:56px 40px}
  .fab-call span{display:none}
  .fab-call{padding:15px}
  .cyl-grid{gap:14px}
  .cyl .kg{font-size:30px}
  .cyl .use{display:none}
}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation:none!important;transition:none!important}
  html{scroll-behavior:auto}
}
h1,h2,h3,.serif{font-variant-numeric:lining-nums}
.unit .lbl,.cyl .kg,.offer-amt,.hours dd,.foot .big,.final-box .phone-num,.step .k,.local .big,.safety-list .n{font-variant-numeric:lining-nums tabular-nums}

/* Tipografía única: Plus Jakarta Sans */
h1,h2,h3,.serif,.unit .lbl,.cyl .kg,.offer-amt,.hours dd,.foot .big,.final-box .phone-num,.step .k,.local .big,.safety-list .n,.emergency b.q,.local h3{font-weight:700!important;letter-spacing:-.025em}
h1 em,h2 em{font-style:normal!important}
.hero h1{font-weight:800!important;font-size:clamp(36px,4.4vw,60px);line-height:1.08;letter-spacing:-.035em}
.sec-head h2,.deal h2{letter-spacing:-.03em}
.final h2{font-weight:800!important;letter-spacing:-.035em}
.logo-mark,.f-logo span{font-weight:800;font-size:14px;letter-spacing:0}
.f-logo span{font-size:16px}
.step .k,.local .big,.safety-list .n{font-weight:300!important;letter-spacing:-.04em}
.unit .lbl{font-size:clamp(18px,1.8vw,22px)}

.foto-cil{display:block;width:100%;height:auto;filter:drop-shadow(0 18px 18px #0b1f4d2e)}
.cyl .pic .foto-cil{filter:drop-shadow(0 14px 14px #0b1f4d26)}
.offer .foto-cil{filter:drop-shadow(0 12px 14px #00104a66)}
.deal-home{margin-top:20px;background:radial-gradient(600px 400px at 0% 100%,#2f6bff 0%,transparent 60%),linear-gradient(220deg,#0b1f4d 0%,#12309a 100%)}
.offer-qr{display:inline-flex;align-items:center;gap:6px;margin-top:6px;align-self:flex-start;font-size:12px;font-weight:600;color:#fff;padding:5px 10px;border-radius:999px;background:#ffffff1f;white-space:nowrap}

/* Zonas de reparto */
.zonas{padding-top:0}
.zonas-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:64px;align-items:start;padding:56px;border-radius:28px;background:linear-gradient(160deg,#f5f8ff,#eef2fb)}
.zonas .sec-head{margin-bottom:0}
.zonas-cta{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:10px;font-weight:600}
.comunas{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:12px;align-content:flex-start}
.comunas li{display:inline-flex;align-items:center;gap:10px;padding:14px 20px 14px 16px;border-radius:999px;background:#fff;border:1px solid var(--line);font-weight:600;font-size:15.5px;color:var(--ink);box-shadow:0 8px 20px -18px #0b1f4d88;transition:transform .3s var(--ease),border-color .3s,box-shadow .3s}
.comunas li svg{color:var(--brand);flex:none}
.comunas li:hover{transform:translateY(-3px);border-color:var(--brand);box-shadow:0 14px 26px -18px #1240c4aa}
@media (max-width:980px){.zonas-grid{grid-template-columns:1fr;gap:36px;padding:40px 32px}}
@media (max-width:560px){.zonas-grid{padding:30px 20px;border-radius:22px}.comunas{gap:8px}.comunas li{padding:11px 16px 11px 12px;font-size:14.5px}}

.addr{color:var(--ink);text-decoration:underline;text-decoration-color:#1240c455;text-underline-offset:3px;transition:text-decoration-color .3s}
.addr:hover{text-decoration-color:var(--brand)}
.maps{display:inline-flex;align-items:center;gap:8px;margin-top:22px;padding:12px 18px;border-radius:999px;background:var(--ink);color:#fff;font-weight:600;font-size:14px;text-decoration:none;transition:background .3s,transform .3s var(--ease)}
.maps:hover{background:var(--brand);transform:translateY(-2px)}
.maps:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
#cilindros .sec-head{margin-bottom:0}
#cilindros{padding-bottom:48px}
#descuentos{padding-top:0}

/* ===== Asistente de pedidos ===== */
.order-cta{display:flex;align-items:center;gap:14px;max-width:520px;width:100%;padding:14px 18px;border-radius:18px;border:0;cursor:pointer;text-align:left;font:inherit;color:#fff;background:linear-gradient(120deg,#0b1f4d,#1240c4);box-shadow:0 18px 36px -20px #1240c4;transition:transform .3s var(--ease),box-shadow .3s}
.order-cta:hover{transform:translateY(-3px);box-shadow:0 24px 44px -20px #1240c4}
.order-cta:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
.oc-ic{flex:none;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:#ffffff1f}
.oc-txt{flex:1;min-width:0}.oc-txt b{display:block;font-size:16px}.oc-txt small{display:block;font-size:13px;color:#c9d6ff}
.oc-arrow{font-size:20px;transition:transform .3s var(--ease)}
.order-cta:hover .oc-arrow{transform:translateX(4px)}
button.fab{border:0;cursor:pointer;font:inherit;font-weight:700}

.asst-back{position:fixed;inset:0;z-index:40;background:#0b1f4d40;backdrop-filter:blur(2px)}
.asst{position:fixed;z-index:41;right:calc(20px + env(safe-area-inset-right,0px));bottom:calc(20px + env(safe-area-inset-bottom,0px));width:400px;max-width:calc(100vw - 32px);height:min(640px,calc(100vh - 40px));display:flex;flex-direction:column;background:#fff;border-radius:24px;box-shadow:0 40px 80px -30px #0b1f4d99,0 0 0 1px #0b1f4d14;overflow:hidden;animation:asstIn .35s var(--ease)}
@keyframes asstIn{from{transform:translateY(20px) scale(.98);opacity:0}to{transform:none;opacity:1}}
.asst-head{display:flex;align-items:center;gap:12px;padding:16px 16px 16px 18px;background:linear-gradient(120deg,#0b1f4d,#1240c4);color:#fff}
.asst-av{flex:none;width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:#fff;color:var(--ink);font-weight:800;font-size:14px}
.asst-id{flex:1;min-width:0}.asst-id b{display:block;font-size:15.5px}
.asst-id small{display:flex;align-items:center;gap:6px;font-size:12.5px;color:#c9d6ff}
.dot-on{width:7px;height:7px;border-radius:50%;background:#3ddc84}
.asst-ico{width:36px;height:36px;border-radius:50%;border:0;background:#ffffff1a;color:#fff;display:grid;place-items:center;cursor:pointer}
.asst-ico:hover{background:#ffffff2e}
.asst-ico:focus-visible{outline:2px solid #fff;outline-offset:2px}
.asst-log{flex:1;overflow-y:auto;padding:18px 16px 8px;display:flex;flex-direction:column;gap:10px;background:#f5f7fc;overscroll-behavior:contain}
.msg{max-width:86%;padding:11px 14px;border-radius:18px;font-size:14.5px;line-height:1.5;animation:msgIn .3s var(--ease) both}
@keyframes msgIn{from{transform:translateY(6px);opacity:0}to{transform:none;opacity:1}}
.msg.bot{align-self:flex-start;background:#fff;color:var(--ink);border-bottom-left-radius:6px;box-shadow:0 4px 14px -10px #0b1f4d66}
.msg.me{align-self:flex-end;background:var(--ink);color:#fff;border-bottom-right-radius:6px}
.msg.bot small{display:block;color:var(--muted);font-size:12.5px;margin-top:4px}
.typing{align-self:flex-start;display:flex;gap:4px;padding:14px 16px;background:#fff;border-radius:18px;border-bottom-left-radius:6px}
.typing i{width:6px;height:6px;border-radius:50%;background:#9aa6c4;animation:tp 1s infinite}
.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes tp{0%,60%,100%{transform:none;opacity:.5}30%{transform:translateY(-4px);opacity:1}}
.asst-ctl{padding:12px 14px calc(14px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line);background:#fff;display:flex;flex-direction:column;gap:10px;max-height:55%;overflow-y:auto}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{padding:10px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);font:600 14px var(--f-sans);cursor:pointer;transition:border-color .2s,background .2s}
.chip:hover{border-color:var(--brand);background:var(--soft)}
.chip:focus-visible,.qbtn:focus-visible,.go:focus-visible,.asst-in input:focus-visible{outline:2px solid var(--brand-2);outline-offset:2px}
.chip.big{flex:1 1 140px;display:flex;flex-direction:column;align-items:flex-start;gap:2px;border-radius:16px;padding:12px 14px;text-align:left}
.chip.big small{font-weight:500;color:var(--muted);font-size:12.5px}
.qty{display:flex;flex-direction:column;gap:6px}
.qrow{display:flex;align-items:center;gap:10px;padding:8px 10px 8px 14px;border:1px solid var(--line);border-radius:14px}
.qrow .qk{font-weight:700;width:52px}
.qrow .qp{flex:1;font-size:12.5px;color:var(--muted);min-width:0}
.qbtn{width:32px;height:32px;border-radius:50%;border:1px solid var(--line);background:#fff;font:700 18px/1 var(--f-sans);color:var(--ink);cursor:pointer}
.qbtn:hover{border-color:var(--ink)}
.qbtn:disabled{opacity:.35;cursor:default}
.qrow output{width:22px;text-align:center;font-weight:700;font-variant-numeric:tabular-nums}
.go{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px;border:0;border-radius:14px;background:var(--ink);color:#fff;font:700 15px var(--f-sans);cursor:pointer;text-decoration:none;transition:background .2s}
.go:hover{background:var(--brand)}
.go:disabled{background:#b9c2d8;cursor:default}
.go.wa{background:var(--wa)}.go.wa:hover{background:#18a34a}
.go.ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}
.asst-in{display:flex;gap:8px}
.asst-in input{flex:1;min-width:0;padding:13px 14px;border-radius:14px;border:1px solid var(--line);font:500 15px var(--f-sans);color:var(--ink)}
.asst-in .go{width:auto;padding:0 18px}
.sum{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;margin-top:8px;font-size:13.5px}
.sum dt{color:var(--muted)}.sum dd{margin:0;font-weight:600}
.sum-total{margin-top:10px;padding-top:10px;border-top:1px dashed var(--line);display:flex;justify-content:space-between;font-weight:800;font-size:16px;font-variant-numeric:tabular-nums}
.hint{font-size:12.5px;color:var(--muted);text-align:center}
@media (max-width:560px){
  .asst{inset:0;width:100%;max-width:none;height:100%;border-radius:0;padding-top:env(safe-area-inset-top,0px);background:linear-gradient(120deg,#0b1f4d,#1240c4)}
  .asst-head{padding-left:max(18px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
  .asst-log,.asst-ctl{padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
}

/* ===== Rediseño v2 ===== */
[hidden]{display:none!important}
.stage{padding-top:90px}
.logo{gap:10px}
.mark{display:block;flex:none}
.wm{font-weight:800;font-size:20px;letter-spacing:-.03em;color:var(--ink)}
.wm b{color:var(--brand);margin-left:3px;font-weight:800}
.f-logo .wm{font-size:24px}
.asst-av{background:none!important;width:40px;height:40px;padding:0}
.asst-av .mark rect{fill:#ffffff1f}

.hero-grid{padding-block:64px 48px}
.hero h1{font-size:clamp(38px,5vw,68px)!important;line-height:1.04}
.hero h1 em{display:block}
.hero .lead{border-top:0;padding-top:0;font-size:18.5px;max-width:31em}
.hero-ctas{display:flex;flex-wrap:wrap;gap:10px;margin-top:4px}
.btn-primary{background:linear-gradient(120deg,#0b1f4d,#1240c4);color:#fff;padding:18px 30px;font-size:15.5px;box-shadow:0 18px 36px -18px #1240c4}
.btn-primary span{transition:transform .3s var(--ease)}
.btn-primary:hover span{transform:translateX(4px)}
.btn-soft{background:#fff;border-color:var(--line);color:var(--ink)}
.btn-soft:hover{border-color:var(--ink)}
.btn-soft.wa svg{color:var(--wa)}
.hero-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:14px;color:var(--muted)}
.hero-meta b{color:var(--ink);font-variant-numeric:tabular-nums}
.price-tag{position:absolute;z-index:2;left:0;top:0;display:flex;flex-direction:column;padding:14px 18px;border-radius:18px;background:#fff;box-shadow:0 24px 50px -24px #0b1f4d66;border:1px solid var(--line);animation:floaty 5s ease-in-out infinite}
.price-tag small{font-size:11.5px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.price-tag b{font-size:26px;font-weight:800;letter-spacing:-.03em;color:var(--brand);line-height:1.15}
.price-tag span{font-size:12.5px;color:var(--muted)}
@keyframes floaty{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}

.perks div{align-items:flex-start}
.perks div span{display:flex;flex-direction:column;min-width:0}
.perks b{font-size:14.5px}
.perks small{font-weight:500;font-size:12.5px;color:var(--muted)}

/* Precios */
#descuentos{padding-top:96px;position:relative}
.anchor{position:absolute;top:0}
.prices{position:relative;overflow:hidden;padding:52px;border-radius:30px;color:#fff;background:radial-gradient(700px 420px at 100% 0%,#2f6bff 0%,transparent 60%),linear-gradient(150deg,#0b1f4d 0%,#12309a 100%)}
.prices::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 40%,#ffffff12 50%,transparent 60%);background-size:250% 100%;animation:sheen 8s ease-in-out infinite;pointer-events:none}
.prices-head{position:relative;z-index:1;display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:28px;margin-bottom:36px}
.ph-copy{display:flex;flex-direction:column;gap:14px;max-width:600px;min-width:0}
.prices .eyebrow{color:#b9cdff}
.prices h2{font-size:clamp(30px,3.6vw,46px);font-weight:700;letter-spacing:-.03em;line-height:1.08}
.prices h2 em{font-style:normal;color:#b9cdff}
.ph-copy p{color:#d3defa}
.seg{display:inline-flex;padding:5px;border-radius:999px;background:#ffffff14;border:1px solid #ffffff26}
.seg button{border:0;background:transparent;color:#d3defa;font:600 14px var(--f-sans);padding:11px 20px;border-radius:999px;cursor:pointer;transition:background .3s,color .3s}
.seg button.on{background:#fff;color:var(--ink)}
.seg button:focus-visible{outline:2px solid #fff;outline-offset:2px}
.pgrid{position:relative;z-index:1;display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.pcard{position:relative;display:flex;flex-direction:column;gap:14px;padding:18px;border-radius:22px;background:#ffffff0f;border:1px solid #ffffff22;min-width:0;transition:background .3s,transform .4s var(--ease)}
.pcard:hover{background:#ffffff17;transform:translateY(-4px)}
.pcard .tag{top:14px;left:14px;background:#fff;color:var(--ink)}
.pimg{height:200px;display:flex;align-items:flex-end;justify-content:center;border-radius:16px;background:radial-gradient(70% 60% at 50% 60%,#ffffff26,transparent 70%)}
.pimg > div{transition:transform .5s var(--ease)}
.pcard:hover .pimg > div{transform:translateY(-6px)}
.pinfo{display:flex;flex-direction:column;gap:2px;min-width:0}
.pkg{font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#b9cdff}
.pamt{font-size:clamp(28px,2.6vw,36px);font-weight:800;letter-spacing:-.03em;line-height:1.1;font-variant-numeric:tabular-nums;white-space:nowrap}
.pamt small{font-size:.55em;margin-right:2px;vertical-align:.45em;font-weight:600}
.pamt.consult{font-size:clamp(22px,2vw,26px);color:#e4ebff}
.pamt.swap{animation:swapIn .45s var(--ease)}
@keyframes swapIn{from{opacity:.2;transform:translateY(8px)}to{opacity:1;transform:none}}
.plbl{font-size:13px;color:#d3defa}
.pcard .offer-qr{margin-top:6px}
.pbtn{margin-top:auto;border:0;border-radius:12px;padding:12px;background:#fff;color:var(--ink);font:700 14px var(--f-sans);cursor:pointer;transition:background .3s,transform .3s var(--ease)}
.pbtn:hover{background:#e6edff}
.pbtn:focus-visible{outline:2px solid #fff;outline-offset:2px}
.seg-note{position:relative;z-index:1;margin-top:22px;font-size:14px;color:#d3defa}

/* Locales */
.local.soon{border-style:dashed;background:var(--bg-2)}
.local.soon .big{color:#b8c3dc}
.local.soon p{color:var(--muted);margin-top:4px}
.soon-tag{display:inline-block;margin-bottom:10px;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;padding:5px 10px;border-radius:999px;background:var(--soft);color:var(--brand)}
.locales{align-items:start}

/* Barra fija en celular */
.mbar{display:none}
@media (max-width:980px){
  .pgrid{grid-template-columns:repeat(2,1fr)}
  .prices{padding:40px 32px}
}
@media (max-width:560px){
  .fab{display:none!important}
  .mbar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:30;gap:10px;padding:10px max(16px,env(safe-area-inset-right,0px)) calc(10px + env(safe-area-inset-bottom,0px)) max(16px,env(safe-area-inset-left,0px));background:#ffffffeb;backdrop-filter:blur(12px);border-top:1px solid var(--line)}
  .mbar > *{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;border-radius:14px;border:0;font:700 15px var(--f-sans);text-decoration:none;cursor:pointer}
  .mb-order{background:var(--ink);color:#fff}
  .mb-wa{background:var(--wa);color:#fff}
  body{padding-bottom:calc(76px + env(safe-area-inset-bottom,0px))}
  .toast{bottom:calc(96px + env(safe-area-inset-bottom,0px))}
  .hero-grid{padding-block:28px 24px}
  .btn-primary{flex:1 1 100%}
  .btn-soft{flex:1}
  .prices{padding:28px 18px;border-radius:24px}
  .pgrid{gap:10px}
  .pcard{padding:12px;gap:10px}
  .pimg{height:140px}
  .pamt{font-size:26px}
  .pcard .offer-qr{font-size:11px;padding:4px 8px}
  .pbtn{padding:10px;font-size:13px}
  .seg{width:100%}.seg button{flex:1;padding:11px 10px}
  .price-tag{padding:10px 14px}.price-tag b{font-size:20px}
  .wm{font-size:18px}
  .nav .js-order{display:none}
  .pcard .offer-qr{white-space:normal;max-width:100%}
  .hero-meta{font-size:13px}
}
@media (prefers-reduced-motion:reduce){.price-tag,.prices::after{animation:none}}
.zonas-grid{grid-template-columns:1fr!important}
.zonas .sec-head{max-width:760px}

/* ===== Ajuste de espacios ===== */
section.band{padding-block:72px}
section.band#descuentos{padding-top:56px}
section.band#locales{padding-top:16px}
section.band.zonas{padding-top:0}
section.band#seguridad{padding-top:56px}
.sec-head{margin-bottom:36px}
.hero-grid{padding-block:48px 40px}
.safety .sec-head{margin-bottom:0}
.zonas-grid{padding:44px 52px}
.foot{padding-block:56px 40px}
.f-logo .wm{width:auto;height:auto;border-radius:0;background:none;display:inline;color:var(--ink);font-family:var(--f-sans);font-size:24px}
@media (max-width:980px){.zonas-grid{padding:36px 32px}}
@media (max-width:560px){
  section.band{padding-block:48px}
  section.band#descuentos{padding-top:32px}
  section.band#locales{padding-top:8px}
  section.band.zonas{padding-top:0}
  section.band#seguridad{padding-top:40px}
  .sec-head{margin-bottom:28px}
  .zonas-grid{padding:28px 20px}
  .foot{padding-block:44px 32px;gap:28px}
  .perks div{padding-block:16px}
}

/* ===== Animaciones ===== */
#progreso{position:fixed;left:0;right:0;top:env(safe-area-inset-top,0px);height:3px;z-index:20;transform-origin:0 50%;transform:scaleX(0);background:linear-gradient(90deg,#1240c4,#5aa0ff,#1fb855);pointer-events:none}
.top .nav{transition:padding .35s var(--ease)}
.top.scrolled .nav{padding-block:10px}
.btn,.pbtn,.chip,.mb-order,.mb-wa{position:relative;overflow:hidden}
.ripple{position:absolute;border-radius:50%;transform:scale(0);background:currentColor;opacity:.25;pointer-events:none;animation:ripple .6s ease-out forwards}
@keyframes ripple{to{transform:scale(2.6);opacity:0}}
.seg{position:relative}
.seg button{position:relative;z-index:1;transition:color .35s}
.seg.has-ind button.on{background:transparent}
.seg-ind{position:absolute;top:5px;bottom:5px;left:0;width:0;border-radius:999px;background:#fff;box-shadow:0 6px 16px -8px #0008;transition:transform .45s var(--ease),width .45s var(--ease)}
@media (prefers-reduced-motion:no-preference){
  .hero-copy > *{animation:heroIn .9s var(--ease) both}
  .hero-copy > :nth-child(1){animation-delay:.05s}.hero-copy > :nth-child(2){animation-delay:.15s}.hero-copy > :nth-child(3){animation-delay:.28s}
  .hero-copy > :nth-child(4){animation-delay:.4s}.hero-copy > :nth-child(5){animation-delay:.52s}
  @keyframes heroIn{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
  .hero h1 em{background:linear-gradient(90deg,var(--brand) 0%,#5aa0ff 25%,var(--brand) 50%,#5aa0ff 75%,var(--brand) 100%);background-size:200% auto;-webkit-background-clip:text;background-clip:text;color:transparent;animation:brillo 7s linear infinite}
  @keyframes brillo{to{background-position:-200% 0}}
  .stage::before{animation:halo 8s ease-in-out infinite}
  @keyframes halo{0%,100%{transform:translate(-50%,-50%) scale(1)}50%{transform:translate(-50%,-50%) scale(1.06)}}
  .lineup{transition:transform .6s var(--ease);transform:translate3d(calc(var(--mx,0) * 14px),calc(var(--my,0) * 8px),0)}
  .unit .foto-cil{animation:flota 6s ease-in-out infinite}
  .unit:nth-child(2) .foto-cil{animation-delay:-1.5s}.unit:nth-child(3) .foto-cil{animation-delay:-3s}.unit:nth-child(4) .foto-cil{animation-delay:-4.5s}
  @keyframes flota{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}
  .logo .mark path,.f-logo .mark path,.asst-av .mark path{transform-origin:24px 33px;animation:llama 2.6s ease-in-out infinite}
  .logo .mark path:last-of-type,.f-logo .mark path:last-of-type,.asst-av .mark path:last-of-type{animation-duration:1.9s;animation-delay:-.6s}
  @keyframes llama{0%,100%{transform:scale(1,1)}30%{transform:scale(.96,1.06)}60%{transform:scale(1.03,.95)}}
  .btn-primary::after,.pbtn::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,#ffffff55 50%,transparent 70%);transform:translateX(-130%);animation:destello 5s ease-in-out 2s infinite;pointer-events:none}
  .pbtn::after{background:linear-gradient(110deg,transparent 30%,#1240c422 50%,transparent 70%);animation-delay:3s}
  @keyframes destello{0%,70%{transform:translateX(-130%)}100%{transform:translateX(130%)}}
  .perks div:hover svg{animation:salto .6s var(--ease)}
  @keyframes salto{40%{transform:translateY(-5px) rotate(-6deg)}70%{transform:translateY(1px)}}
  .js-anim .reveal{animation:none!important}
  .js-anim .a-in{opacity:0;transform:translateY(28px) scale(.985);transition:opacity .8s var(--ease),transform .8s var(--ease);transition-delay:var(--d,0s)}
  .js-anim .a-in.a-on{opacity:1;transform:none}
  .comunas li,.pcard{will-change:transform}
  .mbar{animation:barra .6s var(--ease) .8s both}
  @keyframes barra{from{transform:translateY(110%)}to{transform:none}}
  .price-tag b{display:inline-block}
}

/* ===== Muestra: menos IA ===== */
.eyebrow{display:none!important}
.hero h1{font-size:clamp(38px,4.6vw,62px)!important;letter-spacing:-.03em}
.hero h1 em{display:inline!important;background:none!important;color:var(--brand)!important;-webkit-text-fill-color:currentColor;animation:none!important;position:relative;white-space:nowrap}
.trazo::after{content:"";position:absolute;left:-2%;right:-2%;bottom:-.12em;height:.32em;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 20' preserveAspectRatio='none'%3E%3Cpath d='M3 14 C 60 6, 120 4, 180 9 S 270 13, 297 6' fill='none' stroke='%23f5b300' stroke-width='6' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat center/100% 100%;z-index:-1}
.hero h1 em::before{display:none}
.stage::before{animation:none!important;background:#f1f4fb!important;border-radius:24px!important;width:100%!important;aspect-ratio:auto!important;height:78%;top:58%!important}
.unit .foto-cil{animation:none!important}
.lineup{transform:none!important}
.btn-primary{background:var(--ink)!important;box-shadow:none!important;border-radius:12px}
.btn,.btn-soft{border-radius:12px}
.btn-primary::after,.pbtn::after,.prices::after{display:none!important}
.price-tag{animation:none!important;border-radius:10px;box-shadow:none;border:2px solid var(--ink);transform:rotate(-2deg)}
.price-tag b{color:var(--ink)}
.prices{background:var(--ink)!important;border-radius:16px!important}
.pcard{background:#ffffff0a!important;border-radius:12px!important;border-color:#ffffff1f}
.pcard:hover{transform:none!important}
.pimg{background:none!important}
.pcard .tag{background:#f5b300!important;color:var(--ink)!important;border-radius:6px}
.pbtn{border-radius:8px}
.seg{border-radius:10px}.seg-ind,.seg button{border-radius:7px!important}
.sec-head h2,.prices h2{letter-spacing:-.03em}
.local{border-radius:12px!important}
.local .big{font-weight:700!important;font-size:15px!important;color:var(--muted)!important;letter-spacing:.04em}
.zonas-grid{background:#fff!important;border:2px dashed #cdd6ea;border-radius:14px!important}
.emergency{border-radius:12px;background:#fff4da!important}
.emergency .nums span.hot{background:#b42318!important}
.perks{background:var(--ink);border:0}
.perks div,.perks b{color:#fff}.perks small{color:#b9c6e8!important}.perks svg{color:#f5b300!important}
.perks div + div{border-left-color:#ffffff22!important}
.perks div:hover svg{animation:none!important}
.foot{border-top:0}
.pmodo{display:flex;flex-direction:column;gap:2px}.pmodo.swap{animation:swapIn .45s var(--ease)}.pnormal{margin-top:6px;font-size:12.5px;color:#b9c6e8}.pnormal s{color:#d3defa}.pcard .offer-qr{white-space:normal;line-height:1.3}
/* Cilindros con descuento QR destacados */
.pcard:has(.pmodo.conqr:not([hidden])){border:2px solid #f5b300!important;background:linear-gradient(180deg,#f5b3001f,#ffffff08 55%)!important;box-shadow:0 0 0 4px #f5b30022,0 22px 40px -22px #f5b300aa}
.qr-cinta{position:absolute;top:14px;right:-1px;padding:6px 12px 6px 14px;border-radius:8px 0 0 8px;background:#f5b300;color:#0b1f4d;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 6px 14px -6px #0008}
.pmodo.conqr .pamt{color:#ffd24d}
.pmodo.conqr .offer-qr{background:#f5b300!important;color:#0b1f4d!important;font-weight:700}
.ahorro{align-self:flex-start;margin-top:6px;padding:4px 10px;border-radius:999px;background:#1fb855;color:#fff;font-size:12.5px;font-weight:800}
.pcard > .tag{display:none!important}
.pkg-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tag-inline{font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#fff;color:#0b1f4d}
.pcard:has(.tag) .qr-cinta{top:14px}
@media (max-width:560px){.pcard:has(.tag) .qr-cinta{top:12px}}
.ahorro{white-space:nowrap}
@media (max-width:560px){.qr-cinta{font-size:9.5px;padding:5px 8px;letter-spacing:.06em}.pcard .qr-cinta{top:12px}.ahorro{font-size:11.5px;padding:3px 8px}.pnormal{font-size:11.5px}}
@media (prefers-reduced-motion:no-preference){
  .pcard:has(.pmodo.conqr:not([hidden])) .qr-cinta{animation:cinta 2.4s ease-in-out infinite}
  @keyframes cinta{0%,100%{transform:translateX(0)}50%{transform:translateX(-4px)}}
}
.pmodo{display:flex;flex-direction:column;gap:2px}
.pmodo.swap{animation:swapIn .45s var(--ease)}
.pnormal{margin-top:6px;font-size:12.5px;color:#b9c6e8}
.pnormal s{color:#d3defa;text-decoration-thickness:1.5px}
.pcard .offer-qr{white-space:normal;line-height:1.3}
.foot-bottom a{color:inherit}
.msg.bot small a{color:var(--brand)}
/* Cómo funciona el descuento QR */
.qrinfo{padding-top:40px!important;padding-bottom:56px!important}
.qri{border:2px solid #f5b300;border-radius:16px;padding:36px;background:linear-gradient(180deg,#fff8e1,#fff 60%)}
.qri-head{display:flex;flex-direction:column;gap:10px;max-width:640px;margin-bottom:28px}
.qri-badge{align-self:flex-start;display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:8px;background:#f5b300;color:#0b1f4d;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.qri h2{font-size:clamp(26px,3vw,38px);letter-spacing:-.03em;line-height:1.1}
.qri-head p{color:var(--muted);font-size:17px}
.qri-steps{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:16px;counter-reset:q}
.qri-steps li{position:relative;display:flex;flex-direction:column;gap:6px;padding:20px;border-radius:12px;background:#fff;border:1px solid var(--line);counter-increment:q;min-width:0}
.qri-steps li::before{content:counter(q);position:absolute;top:16px;right:18px;font-size:34px;font-weight:800;color:#f5b30055;line-height:1}
.qri-ic{width:48px;height:48px;border-radius:12px;display:grid;place-items:center;background:var(--ink);color:#f5b300;margin-bottom:6px}
.qri-steps b{font-size:16.5px}
.qri-steps li > span:last-child{color:var(--muted);font-size:14.5px}
.qri-nota{display:flex;gap:10px;align-items:flex-start;margin-top:20px;padding:14px 16px;border-radius:10px;background:var(--ink);color:#fff;font-size:15px}
.qri-nota svg{flex:none;color:#f5b300;margin-top:2px}
.qri-nota b{color:#f5b300}
@media (max-width:860px){.qri-steps{grid-template-columns:1fr}.qri{padding:24px 18px}}
.qr-link{color:#ffd24d;font-weight:700;white-space:nowrap}
.nav-links a.nav-qr{color:var(--ink);font-weight:700;display:inline-flex;align-items:center;gap:6px}
.nav-links a.nav-qr::before{content:"";width:8px;height:8px;border-radius:50%;background:#f5b300;box-shadow:0 0 0 3px #f5b30033}
#como-qr{scroll-margin-top:80px}
.emergency .nums a{display:inline-flex;align-items:center;gap:8px;padding:11px 16px;border-radius:999px;background:#fff;color:var(--ink);font-weight:700;font-size:14.5px;text-decoration:none;font-variant-numeric:tabular-nums;border:1px solid var(--line);transition:transform .2s,box-shadow .2s}
.emergency .nums a.hot{background:#b42318;color:#fff;border-color:#b42318}
.emergency .nums a:hover{transform:translateY(-2px);box-shadow:0 10px 20px -12px #0008}
.foot a.emg{color:#fff;text-decoration:none}
.foot a.emg:hover{color:#fff;filter:brightness(1.15)}
.foot a.emg.bomb{background:#b42318}
.emergency .nums a:focus-visible,.foot a.emg:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}

/* Sección Gasco */
.gasco{padding-block:24px 8px!important}
.gx{display:grid;grid-template-columns:.9fr 1.1fr;gap:48px;align-items:center}
.gx-foto{position:relative;border-radius:16px;overflow:hidden;max-width:100%;aspect-ratio:474/514;background:#e8eef9;box-shadow:0 30px 60px -36px #0b1f4d99}
.gx-foto img{display:block;width:100%;height:100%;object-fit:cover}
.gx-copy{display:flex;flex-direction:column;gap:16px;align-items:flex-start;min-width:0}
.gx-logo{width:220px;max-width:70%;height:auto}
.gx-copy h2{font-size:clamp(30px,3.6vw,46px);letter-spacing:-.03em;line-height:1.08}
.gx-copy h2 em{font-style:normal;color:var(--brand)}
.gx-copy p{color:var(--muted);font-size:17px;max-width:34em}
.gx-copy p b{color:#e4002b}
.gx-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
.gx-list li{display:flex;gap:10px;align-items:center;font-weight:600}
.gx-list li::before{content:"";flex:none;width:20px;height:20px;border-radius:50%;background:#e8f1ff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231240c4' stroke-width='3'%3E%3Cpath d='M5 12l5 5 9-10'/%3E%3C/svg%3E") center/12px no-repeat}
.foot .gx-sello{display:flex;align-items:center;gap:10px;margin-top:10px;font-size:13px;color:var(--muted)}
.foot .gx-sello img{height:28px;width:auto;mix-blend-mode:multiply}
@media (max-width:860px){.gx{grid-template-columns:1fr;gap:28px}.gx-foto{max-width:460px}}

/* Portada con foto de reparto Gasco */
.stage::before{display:none!important}
.stage{padding-top:0!important}
.hero-foto{margin:0;position:relative;border-radius:20px;overflow:hidden;aspect-ratio:474/514;max-width:100%;max-height:560px;margin-left:auto;background:#e8eef9;box-shadow:0 30px 60px -34px #0b1f4dAA}
.hero-foto img{display:block;width:100%;height:100%;object-fit:cover}
.stage .price-tag{left:-22px!important;top:auto!important;bottom:36px;z-index:3;background:#fff}
.hero-marca{display:flex;align-items:center;gap:12px;font-size:14px;font-weight:600;color:var(--muted)}
.hero-marca img{height:40px;width:auto}
.hero-marca span{padding-left:12px;border-left:1px solid var(--line)}
@media (max-width:980px){
  .hero-grid{gap:20px}
  .stage{order:0;max-width:none!important}
  .hero-foto{aspect-ratio:16/10;max-height:none;margin:0}
  .hero-foto img{object-position:center 35%}
  .stage .price-tag{left:12px!important;bottom:12px}
}
@media (max-width:560px){.hero-copy{gap:18px}.hero-foto{aspect-ratio:4/3;border-radius:16px}.hero-marca img{height:32px}.stage .price-tag{left:auto!important;right:10px;top:auto!important;bottom:10px;padding:7px 10px!important;transform:none}.stage .price-tag small{font-size:9.5px}.stage .price-tag b{font-size:16px!important}.stage .price-tag span{font-size:10.5px}.hero-grid{padding-top:16px!important}}

/* Reparto con foto del camión */
.zonas-grid{grid-template-columns:1fr 1.1fr!important;gap:40px!important;align-items:center!important;padding:0!important;background:#fff!important;border:2px dashed #cdd6ea;overflow:hidden}
.zonas-grid > .sec-head{padding:44px 0 44px 44px;margin:0}
.zonas-foto{margin:0;height:100%;min-height:340px;max-width:100%}
.zonas-foto img{display:block;width:100%;height:100%;object-fit:cover;object-position:40% 55%}
.zonas-datos{list-style:none;margin:8px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:12px 28px}
.zonas-datos li{display:flex;flex-direction:column;padding-left:12px;border-left:3px solid #f5b300}
.zonas-datos b{font-size:15px}.zonas-datos span{font-size:13px;color:var(--muted)}
@media (max-width:980px){.zonas-grid{grid-template-columns:1fr!important;gap:0!important}.zonas-grid > .sec-head{padding:28px 22px}.zonas-foto{order:-1;min-height:0;aspect-ratio:16/9}}
.qri-head p b{color:var(--ink)}
.qri-req{display:grid;grid-template-columns:1.4fr 1fr;gap:12px;margin-top:20px}
.qri-req > div{padding:14px 16px;border-radius:10px;font-size:14.5px;line-height:1.5}
.qri-req > div:first-child{background:#fff;border:1px solid var(--line);color:var(--ink)}
.qri-mes{background:var(--ink);color:#fff}
.qri-mes b{color:#f5b300}
.qri-link{display:inline-block;margin-top:14px;font-size:14px;font-weight:700;color:var(--brand)}
@media (max-width:1100px){.qri-steps{grid-template-columns:repeat(2,1fr)!important}}
@media (max-width:620px){.qri-steps{grid-template-columns:1fr!important}.qri-req{grid-template-columns:1fr}}
.canje{display:block;margin-bottom:4px;color:#fff;font-weight:700}
.qri-top{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:28px}
.qri-top .qri-head{margin-bottom:0}
.gc-logo{flex:none;width:200px;max-width:40%;height:auto}
@media (max-width:620px){.qri-top{flex-direction:column-reverse;align-items:flex-start;gap:12px}.gc-logo{width:150px;max-width:60%}}
.aviso{position:relative;z-index:16;padding:11px max(16px,env(safe-area-inset-right,0px)) 11px max(16px,env(safe-area-inset-left,0px));text-align:center;font-size:14px;font-weight:600;background:var(--ink);color:#fff}
.aviso.alerta{background:#b42318}.aviso.ok{background:#127a3e}
.foot a.staff{display:inline-flex;align-items:center;gap:7px;margin-top:8px;font-size:13.5px;color:var(--muted)}
.foot a.staff:hover{color:var(--brand)}
.local-foto{display:block;width:100%;aspect-ratio:16/10;max-width:100%;object-fit:cover;border-radius:14px;margin-bottom:18px;background:var(--soft)}
.hero-meta .estado{color:var(--ink)}
.hero-meta .estado:not([hidden]) + span{flex-basis:100%;padding-left:16px}
.dot-on.off{background:#e5484d}
.tels{list-style:none;margin:14px 0 0;padding:0;display:flex;flex-direction:column;gap:8px}
.tels li{display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:14.5px}
.tels .tl{min-width:72px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.tels a{text-decoration:none}
.tels .tn{display:inline-flex;align-items:center;gap:7px;font-weight:700;color:var(--ink);font-variant-numeric:tabular-nums}
.tels .tn svg{color:var(--brand)}
.tels .tw{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:#1fb855;color:#fff}
.tels a:hover .tn,.tels .tn:hover{color:var(--brand)}
.local dd a.tn{color:var(--ink);text-decoration:none;font-weight:600}
.foot a.big{color:var(--ink)!important;text-decoration:none}
.foot .foot-tels{margin-top:4px}

/* Cilindros con descuento QR destacados */
.pcard:has(.pmodo.conqr:not([hidden])){border:2px solid #f5b300!important;background:linear-gradient(180deg,#f5b3001f,#ffffff08 55%)!important;box-shadow:0 0 0 4px #f5b30022,0 22px 40px -22px #f5b300aa}
.qr-cinta{position:absolute;top:14px;right:-1px;padding:6px 12px 6px 14px;border-radius:8px 0 0 8px;background:#f5b300;color:#0b1f4d;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 6px 14px -6px #0008}
.pmodo.conqr .pamt{color:#ffd24d}
.pmodo.conqr .offer-qr{background:#f5b300!important;color:#0b1f4d!important;font-weight:700}
.ahorro{align-self:flex-start;margin-top:6px;padding:4px 10px;border-radius:999px;background:#1fb855;color:#fff;font-size:12.5px;font-weight:800}
.pcard > .tag{display:none!important}
.pkg-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tag-inline{font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#fff;color:#0b1f4d}
.pcard:has(.tag) .qr-cinta{top:14px}
@media (max-width:560px){.pcard:has(.tag) .qr-cinta{top:12px}}
.ahorro{white-space:nowrap}
@media (max-width:560px){.qr-cinta{font-size:9.5px;padding:5px 8px;letter-spacing:.06em}.pcard .qr-cinta{top:12px}.ahorro{font-size:11.5px;padding:3px 8px}.pnormal{font-size:11.5px}}
@media (prefers-reduced-motion:no-preference){
  .pcard:has(.pmodo.conqr:not([hidden])) .qr-cinta{animation:cinta 2.4s ease-in-out infinite}
  @keyframes cinta{0%,100%{transform:translateX(0)}50%{transform:translateX(-4px)}}
}
.pmodo{display:flex;flex-direction:column;gap:2px}
.pmodo.swap{animation:swapIn .45s var(--ease)}
.pnormal{margin-top:6px;font-size:12.5px;color:#b9c6e8}
.pnormal s{color:#d3defa;text-decoration-thickness:1.5px}
.pcard .offer-qr{white-space:normal;line-height:1.3}
.foot-bottom a{color:inherit}
.msg.bot small a{color:var(--brand)}
</style>
</head>
<body>
</head></style>

<?php if ($c['aviso']['activo'] && trim($c['aviso']['texto']) !== ''): ?>
<div class="aviso <?= e($c['aviso']['tipo']) ?>" role="status"><?= e($c['aviso']['texto']) ?></div>
<?php endif; ?>
<header class="top" id="top">
  <div class="wrap nav">
    <a class="logo" href="#inicio" aria-label="Gas JR, inicio"><svg class="mark" width="40" height="40" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="lgF1" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#2f6bff"/><stop offset="1" stop-color="#9ad7ff"/></linearGradient></defs><rect width="48" height="48" rx="14" fill="#0b1f4d"/><path d="M24 8.5c-1 5.2-7.5 9.2-7.5 16.5a7.5 7.5 0 0 0 15 0c0-3.2-1.5-5.8-3.2-7.5-.3 2.8-1.7 4.3-3.4 4.9C26.4 18.6 26 13.2 24 8.5z" fill="url(#lgF1)"/><path d="M24 25.5c-.7 2.1-3.1 3.5-3.1 6.1a3.1 3.1 0 0 0 6.2 0c0-2.1-1.7-3.8-3.1-6.1z" fill="#fff"/></svg><span class="wm">Gas<b>JR</b></span></a>
    <nav class="nav-links" aria-label="Secciones">
      <a href="#descuentos">Precios</a>
<?php if ($desc): ?>      <a href="#como-qr" class="nav-qr">Descuento QR</a>
<?php endif; ?>      <a href="#locales">Locales</a>
      <a href="#reparto">Reparto</a>
      <a href="#seguridad">Seguridad</a>
      <a href="#contacto">Contacto</a>
    </nav>
    <button class="btn btn-dark js-order" type="button" style="padding:12px 20px">Hacer pedido</button>
  </div>
</header>

<section class="hero" id="inicio">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">Gas licuado · Región Metropolitana</span>
      <div class="hero-marca"><img class="gx-logo" src="<?= e(gj_foto_url($c, 'gasco_logo') ?? 'img/gasco-logo.webp') ?>" alt="Gasco" width="700" height="212"><span>Distribuidora de gas licuado</span></div>
      <h1>¿Se te acabó el gas? <em class="trazo">Te lo llevamos.</em></h1>
      <p class="lead">Escríbenos por WhatsApp o llámanos y te dejamos el cilindro en la puerta. Si pasas por el local en <?= e($L['direccion']) ?>, te sale más barato.</p>
      <div class="hero-ctas">
        <button class="btn btn-primary js-order" type="button">Hacer pedido <span aria-hidden="true">→</span></button>
        <a class="btn btn-soft wa js-wa" href="#contacto"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>WhatsApp</a>
        <a class="btn btn-soft js-tel" href="#contacto"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Llamar</a>
      </div>
      <p class="hero-meta"><span class="dot-on" id="estadoDot"></span><b class="estado" id="estadoHoy" hidden></b><span>Pedidos al <b class="js-num"><?= e($tel) ?></b> · <?= e($horaCorta) ?></span></p>
    </div>

    <div class="stage">
      <?php if ($tagMin !== null): ?><div class="price-tag"><small>Cilindro <?= e($tagKg) ?> kg</small><b>desde <?= e(gj_clp($tagMin)) ?></b><span><?= $tagQr ? 'con descuento QR ' : 'precio ' ?><?= e($tagModo) ?></span></div><?php endif; ?>
      <figure class="hero-foto"><img class="gx-reparto" src="<?= e(gj_foto_url($c, 'reparto') ?? 'img/gasco-reparto.webp') ?>" alt="Repartidor llevando un cilindro de gas Gasco junto al camión" width="474" height="514" fetchpriority="high"></figure>
    </div>
  </div>

  <div class="perks">
    <div class="wrap">
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 10l9-6 9 6v10H3z"/><path d="M9 20v-6h6v6"/></svg><span><b>Mismo local de siempre</b><small>Ahora con gas Gasco</small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg><span><b>Reparto a domicilio</b><small><?= e($c['reparto']['resumen']) ?></small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg><span><b>Todo medio de pago</b><small>Efectivo, tarjetas y transferencia</small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M9 12l2 2 4-4"/></svg><span><b>Cilindros sellados</b><small>Revisados antes de salir</small></span></div>
    </div>
  </div>
</section>

<main>
  <section class="band" id="descuentos">
    <span id="cilindros" class="anchor"></span>
    <div class="wrap reveal">
      <div class="prices">
        <div class="prices-head">
          <div class="ph-copy">
            <span class="eyebrow">Formatos y precios</span>
            <h2>Precios de hoy</h2>
            <p><b class="canje">¿Tienes cilindro de otro color? Te lo cambiamos por uno Gasco.</b> Recibimos cilindros de cualquier color: naranjo, blanco o amarillo.<?= $desc ? ' Precio con descuento escaneando el QR. <a class="qr-link" href="#como-qr">¿Cómo funciona?</a>' : '' ?></p>
          </div>
          <div class="seg" role="group" aria-label="Tipo de entrega">
            <button type="button" class="on" data-seg="domicilio" aria-pressed="true">A domicilio</button>
            <button type="button" data-seg="local" aria-pressed="false">Retiro en local</button>
          </div>
        </div>
        <div class="pgrid">
<?php foreach (GJ_KG as $kg): [$hh, $ww] = $CYL[$kg]; ?>
          <article class="pcard"><?php if ($kg === $mp): ?><span class="tag">Más pedido</span><?php endif; ?>
            <div class="pimg"><div class="js-cyl" data-h="<?= $hh ?>" style="width:<?= $ww ?>%"></div></div>
            <div class="pinfo"><span class="pkg-row"><span class="pkg"><?= e($kg) ?> kg</span><?php if ($kg === $mp): ?><span class="tag-inline">Más pedido</span><?php endif; ?></span>
            <?php foreach (['domicilio', 'local'] as $modoP): $pi = gj_precio_info($c, $kg, $modoP); ?>
              <div class="pmodo<?= $pi['qr'] !== null ? ' conqr' : '' ?>" data-modo="<?= $modoP ?>"<?= $modoP === 'local' ? ' hidden' : '' ?>><?php if ($pi['qr'] !== null): ?><span class="qr-cinta">Descuento QR</span><?php endif; ?>
              <?php if ($pi['final'] === null): ?><span class="pamt consult">Consultar</span><span class="plbl">precio del día</span>
              <?php elseif ($pi['qr'] !== null): ?><span class="pamt"><small>$</small><?= e($fmt($pi['qr'])) ?></span><span class="offer-qr"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg><?= e($textoQr) ?></span><?php if ($pi['normal'] !== null && $pi['normal'] > $pi['qr']): ?><span class="pnormal">Precio normal <s><?= e(gj_clp($pi['normal'])) ?></s></span><span class="ahorro">Ahorras <?= e(gj_clp($pi['normal'] - $pi['qr'])) ?></span><?php endif; ?>
              <?php else: ?><span class="pamt"><small>$</small><?= e($fmt($pi['final'])) ?></span><span class="plbl">por cilindro</span>
              <?php endif; ?>
              </div>
            <?php endforeach; ?></div>
            <button class="pbtn js-order" type="button" data-modo="domicilio" data-kg="<?= e($kg) ?>">Pedir <?= e($kg) ?> kg</button>
          </article>
<?php endforeach; ?>
        </div>
        <p class="seg-note" id="segNote"><?= e($pub['notas']['domicilio']) ?></p>
      </div>
      <p class="deal-note"><?= e($c['precios']['nota']) ?></p>
    </div>
  </section>

<?php if ($desc): ?>
  <section class="band qrinfo" id="como-qr">
    <div class="wrap">
      <div class="qri reveal">
        <div class="qri-top">
          <div class="qri-head">
          <span class="qri-badge"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg>Descuento QR</span>
          <h2>¿Cómo funciona el descuento QR?</h2>
          <p>Es el programa <b>Gas Contigo</b> de Gasco: ahorra <b>hasta $4.000</b> retirando tu cilindro en nuestro local.</p>
        </div>
          <img class="gc-logo" src="img/gascontigo.webp" alt="Gas Contigo de Gasco" width="305" height="202" loading="lazy">
        </div>
        <ol class="qri-steps">
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V4h3M17 4h3v3M21 17v3h-3M7 20H4v-3"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4"/></svg></span><b>Pide el QR en nuestro local</b><span>Escanéalo con tu celular y registra tu número de teléfono.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><path d="m12 7 1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.3-2.4 1.3.5-2.6-1.9-1.8 2.6-.4z"/></svg></span><b>Elige “Retiro en local”</b><span>En la página de Gas Contigo, selecciona esa opción.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="6" width="10" height="15" rx="4"/><path d="M9 3h6v3H9zM12 11c-1.5 1.6-2 2.5-2 3.5a2 2 0 0 0 4 0c0-1-.5-1.9-2-3.5z"/></svg></span><b>Elige la carga</b><span>Selecciona el cilindro que quieres comprar.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M10 9h4M10 12h4"/><path d="M11 18h2"/></svg></span><b>Recibe tu código</b><span>Te llega un código al teléfono. Muéstralo al retirar en el local y pagas con descuento.</span></li>
        </ol>
        <div class="qri-req">
          <div><b>La primera vez trae tu celular y tu carnet.</b> Te pediremos tu RUT y número de documento para habilitar el descuento. Este registro se hace <b>una sola vez</b>.</div>
          <div class="qri-mes"><b>Un descuento al mes por persona.</b> Monto, vigencia y stock según el distribuidor.</div>
        </div>
        <a class="qri-link" href="https://digital.gasco.cl/gascontigo/" target="_blank" rel="noopener">Más información en Gas Contigo (Gasco) →</a>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="band" id="locales" style="padding-top:0">
    <div class="wrap">
      <div class="sec-head reveal">
        <span class="eyebrow">Locales</span>
        <h2>Dónde estamos</h2>
        <p>Pasa a buscar tu cilindro y paga menos que a domicilio.</p>
      </div>
      <div class="locales">
        <article class="local reveal"><span class="big">01</span><div><?php if ($fl = gj_foto_url($c, 'local')): ?><img class="local-foto" src="<?= e($fl) ?>" alt="Fachada de <?= e($L['nombre']) ?>" loading="lazy"><?php endif; ?><h3><?= e($L['nombre']) ?></h3>
          <dl><dt>Dirección</dt><dd><a class="addr" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e($L['direccion']) ?><?= $L['comuna'] ? ', ' . e($L['comuna']) : '' ?></a></dd><dt>Horario</dt><dd><?= e($horaLarga) ?></dd><dt>Teléfono</dt><dd><a class="tn js-num" href="<?= e(gj_tel_href($tel)) ?>"><?= e($tel) ?></a></dd></dl><?= gj_extras_html($c, 'tels') ?>
          <a class="maps" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>Cómo llegar en Google Maps</a>
          <div class="mapa"><iframe title="Mapa de <?= e($L['nombre']) ?>, <?= e($L['direccion']) ?>" src="<?= e(gj_maps_embed($L['direccion'], $L['comuna'])) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div></div></article>
        <?php if ($L2['activo'] && trim($L2['direccion']) !== ''): $m2 = gj_maps_url($L2['direccion'], $L2['comuna']); ?>
        <article class="local reveal"><span class="big">02</span><div><?php if ($fl2 = gj_foto_url($c, 'local2')): ?><img class="local-foto" src="<?= e($fl2) ?>" alt="Fachada de <?= e($L2['nombre']) ?>" loading="lazy"><?php endif; ?><h3><?= e($L2['nombre']) ?></h3>
          <dl><dt>Dirección</dt><dd><a class="addr" href="<?= e($m2) ?>" target="_blank" rel="noopener"><?= e($L2['direccion']) ?><?= $L2['comuna'] ? ', ' . e($L2['comuna']) : '' ?></a></dd><dt>Horario</dt><dd><?= e($horaLarga) ?></dd><dt>Teléfono</dt><dd><a class="tn js-num" href="<?= e(gj_tel_href($tel)) ?>"><?= e($tel) ?></a></dd></dl><?= gj_extras_html($c, 'tels') ?>
          <a class="maps" href="<?= e($m2) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>Cómo llegar en Google Maps</a></div></article>
        <?php else: ?>
        <article class="local soon reveal"><span class="big">02</span><div><span class="soon-tag">Próximamente</span><h3><?= e($L2['titulo_pronto']) ?></h3>
          <p><?= e($L2['texto_pronto']) ?></p></div></article>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section class="band zonas" id="reparto">
    <div class="wrap"><div class="zonas-grid">
      <div class="sec-head reveal">
        <span class="eyebrow">Zonas de reparto</span>
        <h2><?= e($c['reparto']['titulo']) ?><?php if (trim($c['reparto']['destacado']) !== ''): ?> <em><?= e($c['reparto']['destacado']) ?></em><?php endif; ?></h2>
        <p><?= e($c['reparto']['texto']) ?></p>
        <div class="zonas-cta">
          <span>¿Estás más lejos?</span>
          <a class="btn btn-dark js-wa" href="#contacto">Consúltanos por WhatsApp</a>
        </div>
        <ul class="zonas-datos">
          <li><b>Reparto en camión</b><span>Cilindros Gasco a tu puerta</span></li>
          <li><b>Lunes a domingo</b><span>Según horario de atención</span></li>
        </ul>
      </div>
      <figure class="zonas-foto reveal"><img class="gx-camion" src="<?= e(gj_foto_url($c, 'camion') ?? 'img/gasco-camion.webp') ?>" alt="Camión de reparto de gas Gasco" width="1100" height="733" loading="lazy"></figure>
    </div></div>
  </section>

  <section class="band" id="seguridad">
    <div class="wrap safety">
      <div class="sec-head reveal">
        <span class="eyebrow">Seguridad</span>
        <h2>Para usar tu gas tranquilo</h2>
        <p>Cuatro cosas que conviene revisar en la casa.</p>
        <div class="emergency">
          <b class="q">¿Siente olor a gas?</b>
          <p>Cierra la llave del cilindro. Si la válvula sigue soltando gas, coloca un paño mojado encima de ella. Abre puertas y ventanas, no prendas luces ni fósforos y llama al Fono Emergencia o a Bomberos.</p>
          <div class="nums"><a class="hot" href="tel:<?= e(gj_wa_digits($c['contacto']['emergencia'])) ?>" aria-label="Llamar al Fono Emergencia <?= e($c['contacto']['emergencia']) ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Fono Emergencia <?= e($c['contacto']['emergencia']) ?></a><a href="tel:132" aria-label="Llamar a Bomberos 132"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Bomberos 132</a></div>
        </div>
      </div>
      <ul class="safety-list reveal">
        <li><span class="n">1</span><div><b>Revisa el sello</b><span>Recibe solo cilindros con el sello de seguridad intacto.</span></div></li>
        <li><span class="n">2</span><div><b>Siempre de pie</b><span>Mantén el cilindro vertical y en un lugar ventilado.</span></div></li>
        <li><span class="n">3</span><div><b>Cuida el regulador</b><span>Cambia la manguera y el regulador si están gastados. Recuerda que los reguladores tienen fecha de vencimiento: revísala y cámbialo a tiempo.</span></div></li>
        <li><span class="n">4</span><div><b>Prueba con agua y jabón</b><span>Si salen burbujas en la conexión, hay una fuga. Nunca uses fuego.</span></div></li>
      </ul>
    </div>
  </section>

</main>

<footer id="contacto">
  <div class="wrap foot">
    <div>
      <div class="f-logo"><svg class="mark" width="46" height="46" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="lgF2" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#2f6bff"/><stop offset="1" stop-color="#9ad7ff"/></linearGradient></defs><rect width="48" height="48" rx="14" fill="#0b1f4d"/><path d="M24 8.5c-1 5.2-7.5 9.2-7.5 16.5a7.5 7.5 0 0 0 15 0c0-3.2-1.5-5.8-3.2-7.5-.3 2.8-1.7 4.3-3.4 4.9C26.4 18.6 26 13.2 24 8.5z" fill="url(#lgF2)"/><path d="M24 25.5c-.7 2.1-3.1 3.5-3.1 6.1a3.1 3.1 0 0 0 6.2 0c0-2.1-1.7-3.8-3.1-6.1z" fill="#fff"/></svg><span class="wm">Gas<b>JR</b></span></div>
      <p>Tu gas de barrio, con despacho a domicilio.</p>
      <div class="gx-sello"><img class="gx-logo-foot" src="<?= e(gj_foto_url($c, 'gasco_logo') ?? 'img/gasco-logo.webp') ?>" alt="Gasco" width="700" height="212"><span>Vendemos gas Gasco</span></div>
      <?php if ($redes): ?><div class="social" aria-label="Redes sociales">
        <?php if (!empty($redes['facebook'])): ?><a href="<?= e($redes['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook de Gas JR"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="#1877f2" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.6 1.6-1.6h1.7V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.6V14h2.7v8z"/></svg></a><?php endif; ?>
        <?php if (!empty($redes['instagram'])): ?><a href="<?= e($redes['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram de Gas JR"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="igg" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#f9a33a"/><stop offset=".5" stop-color="#e1306c"/><stop offset="1" stop-color="#7a3cf0"/></linearGradient></defs><rect x="2.5" y="2.5" width="19" height="19" rx="5.5" fill="none" stroke="url(#igg)" stroke-width="2.2"/><circle cx="12" cy="12" r="4.3" fill="none" stroke="url(#igg)" stroke-width="2.2"/><circle cx="17.4" cy="6.6" r="1.3" fill="#e1306c"/></svg></a><?php endif; ?>
        <?php if (!empty($redes['tiktok'])): ?><a href="<?= e($redes['tiktok']) ?>" target="_blank" rel="noopener" aria-label="TikTok de Gas JR"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="#25f4ee" transform="translate(-0.8 -0.6)" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/><path fill="#fe2c55" transform="translate(0.8 0.6)" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/><path fill="#111" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/></svg></a><?php endif; ?>
      </div>
      <?php else: ?><small class="social-note">Pronto en redes sociales</small><?php endif; ?>
    </div>
    <div>
      <h4>Atención al cliente</h4>
      <span>Pedidos de cilindros</span>
      <a class="big js-num" href="<?= e(gj_tel_href($tel)) ?>"><?= e($tel) ?></a><?= gj_extras_html($c, 'tels foot-tels') ?>
      <hr>
      <span>Fono emergencia</span>
      <a class="emg" href="tel:<?= e(gj_wa_digits($c['contacto']['emergencia'])) ?>" aria-label="Llamar al Fono Emergencia"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg><?= e($c['contacto']['emergencia']) ?></a>
      <a class="emg bomb" href="tel:132" aria-label="Llamar a Bomberos 132"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Bomberos 132</a>
    </div>
    <div>
      <h4>Horario de atención</h4>
      <dl class="hours">
        <dt><?= e($h['semana_dias']) ?></dt><dd><?= e($h['semana_horas']) ?></dd>
        <dt><?= e($h['domingo_dias']) ?></dt><dd><?= e($h['domingo_horas']) ?></dd>
      </dl>
    </div>
    <div>
      <h4>Encuéntranos</h4>
      <a href="#locales">Nuestro local</a>
      <a href="#descuentos">Precios</a>
<?php if ($desc): ?>      <a href="#como-qr">Descuento QR</a>
<?php endif; ?>      <a href="#reparto">Zonas de reparto</a>
      <a href="#seguridad">Seguridad</a>
      <a href="#contacto">Hacer un pedido</a>
      <a class="staff" href="admin/"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Área del personal</a>
    </div>
  </div>
  <div class="foot-bottom"><div class="wrap"><span>© <?= date('Y') ?> Gas JR · Distribución de gas licuado</span><span><a href="privacidad.php">Política de privacidad</a> · Hecho en Chile</span></div></div>
</footer>

<a class="fab fab-wa js-wa" href="#contacto" aria-label="Pedir gas por WhatsApp"><svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg></a>
<button class="fab fab-call js-order" type="button" aria-label="Hacer pedido con el asistente">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
  <span>Hacer pedido</span>
</button>
<nav class="mbar" aria-label="Pedir gas">
  <button class="mb-order js-order" type="button">Hacer pedido</button>
  <a class="mb-wa js-wa" href="#contacto"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2c-1.6 0-3.1-.4-4.4-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>WhatsApp</a>
</nav>
<div class="asst-back" id="asstBack" hidden></div>
<section class="asst" id="asst" role="dialog" aria-modal="true" aria-labelledby="asstTitle" hidden>
  <header class="asst-head">
    <span class="asst-av"><svg class="mark" width="40" height="40" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="lgF3" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#2f6bff"/><stop offset="1" stop-color="#9ad7ff"/></linearGradient></defs><rect width="48" height="48" rx="14" fill="#0b1f4d"/><path d="M24 8.5c-1 5.2-7.5 9.2-7.5 16.5a7.5 7.5 0 0 0 15 0c0-3.2-1.5-5.8-3.2-7.5-.3 2.8-1.7 4.3-3.4 4.9C26.4 18.6 26 13.2 24 8.5z" fill="url(#lgF3)"/><path d="M24 25.5c-.7 2.1-3.1 3.5-3.1 6.1a3.1 3.1 0 0 0 6.2 0c0-2.1-1.7-3.8-3.1-6.1z" fill="#fff"/></svg></span>
    <div class="asst-id"><b id="asstTitle">Asistente Gas JR</b><small><span class="dot-on"></span>Pedidos en línea</small></div>
    <button class="asst-ico" type="button" id="asstReset" aria-label="Empezar de nuevo" title="Empezar de nuevo"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></button>
    <button class="asst-ico" type="button" id="asstClose" aria-label="Cerrar asistente"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
  </header>
  <div class="asst-log" id="asstLog" aria-live="polite"></div>
  <div class="asst-ctl" id="asstCtl"></div>
</section>
<div class="toast" id="toast" hidden>Número copiado</div>

<script>
/* ==== CAMBIA AQUÍ EL NÚMERO CUANDO LO TENGAS ==== */
window.GASJR = <?= json_encode($pub, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const TELEFONO = GASJR.telefono;
/* ==== PEGA AQUÍ LOS LINKS CUANDO CREEN LAS CUENTAS ==== */
const INSTAGRAM = "";
const FACEBOOK  = "";
const TIKTOK    = "";

const TIENE_NUMERO = !!GASJR.whatsapp;
function link(sel, url){ document.querySelectorAll(sel).forEach(a => { a.href = url; a.target = "_blank"; a.rel = "noopener"; }); }
if (INSTAGRAM) link(".js-ig", INSTAGRAM);
if (FACEBOOK)  link(".js-fb", FACEBOOK);
if (TIKTOK)    link(".js-tt", TIKTOK);
document.querySelectorAll(".js-num").forEach(e => e.textContent = TELEFONO);
if (TIENE_NUMERO) {
  document.querySelectorAll(".js-tel").forEach(a => a.href = "tel:" + TELEFONO.replace(/\s/g, ""));
  link(".js-wa", "https://wa.me/" + GASJR.whatsapp);
}

/* Cilindro realista: cuerpo con hombros curvos, brillo especular, cordón de soldadura,
   asas, tapa de válvula verde, base con perforaciones y sombra al piso. */
let uid = 0;
function cylinder(H){
  const id = "c" + (uid++);
  const footTop = H - 22, y0 = 26, y1 = y0 + 26, y2 = footTop + 2;
  const weld = y1 + (y2 - y1) * 0.5;
  const logoY = y1 + Math.min(30, (y2 - y1) * 0.22);
  const holes = [22,38,62,78].map(x => `<ellipse cx="${x}" cy="${H-11}" rx="2.6" ry="2" fill="#2b3550"/><ellipse cx="${x}" cy="${H-10.2}" rx="2.6" ry="1" fill="#ffffff" opacity=".35"/>`).join("");
  return `<svg viewBox="0 -4 100 ${H+8}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <defs>
    <linearGradient id="${id}m" x1="0" x2="1">
      <stop offset="0" stop-color="#9aa3b4"/><stop offset=".06" stop-color="#c9cfda"/><stop offset=".16" stop-color="#eef1f6"/>
      <stop offset=".27" stop-color="#ffffff"/><stop offset=".36" stop-color="#f7f8fb"/><stop offset=".6" stop-color="#e9edf3"/>
      <stop offset=".82" stop-color="#cdd3de"/><stop offset=".94" stop-color="#a9b1c1"/><stop offset="1" stop-color="#8e97a9"/>
    </linearGradient>
    <linearGradient id="${id}s" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#ffffff" stop-opacity=".55"/><stop offset=".12" stop-color="#ffffff" stop-opacity="0"/>
      <stop offset=".85" stop-color="#7a849a" stop-opacity="0"/><stop offset="1" stop-color="#5c6680" stop-opacity=".35"/>
    </linearGradient>
    <linearGradient id="${id}v" x1="0" x2="1">
      <stop offset="0" stop-color="#14612f"/><stop offset=".35" stop-color="#3fbf6c"/><stop offset=".55" stop-color="#7fe3a2"/><stop offset="1" stop-color="#14612f"/>
    </linearGradient>
    <radialGradient id="${id}g" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#0b1f4d" stop-opacity=".35"/><stop offset="1" stop-color="#0b1f4d" stop-opacity="0"/></radialGradient>
    <filter id="${id}b" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="1.6"/></filter>
  </defs>
  <ellipse cx="50" cy="${H+1}" rx="50" ry="5" fill="url(#${id}g)"/>
  <!-- base -->
  <path d="M9 ${footTop} H91 V${H-3} q0 3 -3 3 H12 q-3 0 -3 -3 Z" fill="url(#${id}m)"/>
  <rect x="9" y="${footTop}" width="82" height="3" fill="#8e97a9" opacity=".45"/>
  ${holes}
  <!-- cuerpo -->
  <path d="M4 ${y1} C4 ${y0+6} 24 ${y0} 50 ${y0} C76 ${y0} 96 ${y0+6} 96 ${y1} L96 ${y2-10} C96 ${y2-2} 82 ${y2+2} 50 ${y2+2} C18 ${y2+2} 4 ${y2-2} 4 ${y2-10} Z" fill="url(#${id}m)"/>
  <path d="M4 ${y1} C4 ${y0+6} 24 ${y0} 50 ${y0} C76 ${y0} 96 ${y0+6} 96 ${y1} L96 ${y2-10} C96 ${y2-2} 82 ${y2+2} 50 ${y2+2} C18 ${y2+2} 4 ${y2-2} 4 ${y2-10} Z" fill="url(#${id}s)"/>
  <path d="M4.5 ${weld} Q50 ${weld+6} 95.5 ${weld}" stroke="#b7becb" stroke-width="1.8" fill="none"/>
  <path d="M4.5 ${weld+1.4} Q50 ${weld+7.4} 95.5 ${weld+1.4}" stroke="#ffffff" stroke-width=".9" fill="none" opacity=".9"/>
  <path d="M8 ${y1+2} Q50 ${y1-6} 92 ${y1+2}" stroke="#ffffff" stroke-width="1" fill="none" opacity=".7"/>
  <rect x="19" y="${y1-4}" width="6" height="${y2-y1-8}" rx="3" fill="#ffffff" opacity=".9" filter="url(#${id}b)"/>
  <rect x="80" y="${y1+6}" width="3" height="${y2-y1-24}" rx="1.5" fill="#ffffff" opacity=".35" filter="url(#${id}b)"/>
  <!-- logo impreso -->
  <g opacity=".95">
    <circle cx="30" cy="${logoY}" r="7.6" fill="none" stroke="#1240c4" stroke-width="2"/>
    <text x="30" y="${logoY+2.6}" text-anchor="middle" font-family="Plus Jakarta Sans,Segoe UI,sans-serif" font-weight="800" font-size="8.2" fill="#1240c4">JR</text>
    <text x="41.5" y="${logoY+4.4}" font-family="Plus Jakarta Sans,Segoe UI,sans-serif" font-weight="700" font-size="12.5" letter-spacing="-.3" fill="#1240c4">gas jr</text>
  </g>
  <!-- collar y asas -->
  <path d="M26 30 V22 q0 -2 2 -2 H72 q2 0 2 2 V30 Z" fill="url(#${id}m)"/>
  <rect x="45" y="6" width="10" height="17" rx="1.5" fill="url(#${id}v)"/>
  <rect x="44" y="4" width="12" height="4" rx="1.5" fill="#2ea85a"/>
  <g stroke="#14612f" stroke-width=".6" opacity=".7">${[47,49,51,53].map(x=>`<line x1="${x}" y1="9" x2="${x}" y2="22"/>`).join("")}</g>
  <path d="M28 24 V3.5 q0 -3.5 3.5 -3.5 H38.5 q3.5 0 3.5 3.5 V24 Z" fill="url(#${id}m)"/>
  <path d="M58 24 V3.5 q0 -3.5 3.5 -3.5 H68.5 q3.5 0 3.5 3.5 V24 Z" fill="url(#${id}m)"/>
  <rect x="30.5" y="3" width="2.2" height="18" rx="1.1" fill="#ffffff" opacity=".9"/>
  <rect x="60.5" y="3" width="2.2" height="18" rx="1.1" fill="#ffffff" opacity=".9"/>
</svg>`;
}
const FOTOS = GASJR.fotos;
const KG_POR_ALTO = {166:"5",188:"11",218:"15",336:"45"};
document.querySelectorAll(".js-cyl").forEach(el => {
  const kg = KG_POR_ALTO[el.dataset.h];
  el.innerHTML = `<img src="${FOTOS[kg]}" alt="Cilindro de ${kg} kg" class="foto-cil" decoding="async" fetchpriority="high">`;
});

/* Barra superior con borde al hacer scroll */
const topBar = document.getElementById("top");
addEventListener("scroll", () => topBar.classList.toggle("scrolled", scrollY > 8), {passive:true});

/* Copiar número */
const toast = document.getElementById("toast");
let tt;
function showToast(m){ toast.textContent = m; toast.hidden = false; clearTimeout(tt); tt = setTimeout(() => toast.hidden = true, 1800); }
document.querySelectorAll(".js-copy").forEach(b => b.addEventListener("click", () => {
  const p = navigator.clipboard && navigator.clipboard.writeText(TELEFONO);
  if (p) p.then(() => showToast("Número copiado"), () => showToast("Mantén presionado el número para copiarlo"));
  else showToast("Mantén presionado el número para copiarlo");
}));
/* ===== Horario: abierto / cerrado (hora de Chile) ===== */
function gjEstado(){
  const H = GASJR.horario; if (!H) return null;
  let P;
  try { P = Object.fromEntries(new Intl.DateTimeFormat("en-US", {timeZone:"America/Santiago", year:"numeric", month:"2-digit", day:"2-digit", hour:"2-digit", minute:"2-digit", hourCycle:"h23"}).formatToParts(new Date()).map(p => [p.type, p.value])); } catch(_) { return null; }
  const base = Date.UTC(+P.year, +P.month - 1, +P.day), ahora = (+P.hour % 24) * 60 + (+P.minute);
  const hhmm = m => Math.floor(m / 60) + ":" + String(m % 60).padStart(2, "0");
  const DIAS = ["domingo","lunes","martes","miércoles","jueves","viernes","sábado"];
  for (let i = 0; i < 8; i++) {
    const d = new Date(base + i * 864e5), ymd = d.toISOString().slice(0, 10), wd = d.getUTCDay();
    const r = (wd === 0 || (H.feriados || []).includes(ymd)) ? H.domingo : H.semana;
    if (!r) continue;
    if (i === 0 && ahora >= r[0] && ahora < r[1]) return {abierto:true, texto:"Abierto ahora · hasta las " + hhmm(r[1])};
    if (i === 0 && ahora < r[0]) return {abierto:false, texto:"Cerrado · abrimos hoy a las " + hhmm(r[0]), cuando:"hoy desde las " + hhmm(r[0])};
    if (i > 0) { const dia = i === 1 ? "mañana" : "el " + DIAS[wd]; return {abierto:false, texto:"Cerrado · abrimos " + dia + " a las " + hhmm(r[0]), cuando:dia + " desde las " + hhmm(r[0])}; }
  }
  return null;
}
(function(){
  const pintar = () => { const e = gjEstado(), el = document.getElementById("estadoHoy"), dot = document.getElementById("estadoDot");
    if (!e || !el) return; el.textContent = e.texto; el.hidden = false; if (dot) dot.classList.toggle("off", !e.abierto); };
  pintar(); setInterval(pintar, 60000);
})();

/* ===== Selector A domicilio / Retiro en local ===== */
(function(){
  const btns = document.querySelectorAll(".seg button"), note = document.getElementById("segNote");
  const NOTAS = GASJR.notas;
  btns.forEach(b => b.addEventListener("click", () => {
    const m = b.dataset.seg;
    btns.forEach(x => { const on = x === b; x.classList.toggle("on", on); x.setAttribute("aria-pressed", on); });
    document.querySelectorAll(".pmodo").forEach(el => { el.hidden = el.dataset.modo !== m; if (!el.hidden) { el.classList.remove("swap"); void el.offsetWidth; el.classList.add("swap"); } });
    document.querySelectorAll(".pbtn").forEach(p => p.dataset.modo = m);
    note.textContent = NOTAS[m];
  }));
})();

/* ===== Asistente de pedidos ===== */
(function(){
  const COMUNAS = GASJR.comunas;
  const LOCALES = GASJR.locales;
  const PRECIOS = GASJR.precios;
  const KGS = [5,11,15,45];
  const PAGOS = GASJR.pagos;
  const $ = id => document.getElementById(id);
  const panel = $("asst"), back = $("asstBack"), log = $("asstLog"), ctl = $("asstCtl");
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const clp = n => "$" + n.toLocaleString("es-CL");
  const esc = t => String(t).replace(/[&<>"]/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;"}[c]));
  let S, lastFocus, token = 0;

  function reset(preset, kg){
    registrado = false;
    S = {modo:null, items:{5:0,11:0,15:0,45:0}, comuna:null, dir:"", local:null, pago:null, nombre:""};
    if (kg && S.items[kg] !== undefined) S.items[kg] = 1;
    log.innerHTML = ""; ctl.innerHTML = ""; token++;
    const est = gjEstado(); S.fuera = !!(est && !est.abierto);
    const saludo = "¡Hola! Soy el asistente de Gas JR. Te ayudo a hacer tu pedido en pocos pasos." + (S.fuera ? "<small>Ahora estamos cerrados. Puedes dejar tu pedido igual: lo confirmamos " + est.cuando + ".</small>" : "");
    if (preset) { bot(saludo).then(()=>{ S.modo = preset; me(preset==="domicilio" ? "A domicilio" : "Retiro en local"); stepCil(); }); }
    else if (!kg && ultimo()) stepRepetir(saludo);
    else stepModo(saludo);
  }
  function scroll(){ log.scrollTop = log.scrollHeight; }
  function bot(html){
    const my = token;
    return new Promise(res => {
      const t = document.createElement("div"); t.className = "typing"; t.innerHTML = "<i></i><i></i><i></i>";
      log.appendChild(t); scroll();
      setTimeout(() => { t.remove(); if (my !== token) return; const m = document.createElement("div"); m.className = "msg bot"; m.innerHTML = html; log.appendChild(m); scroll(); res(); }, reduce ? 0 : 450);
    });
  }
  function me(text){ const m = document.createElement("div"); m.className = "msg me"; m.textContent = text; log.appendChild(m); scroll(); }
  function controls(html, focusSel){ ctl.innerHTML = html; const f = ctl.querySelector(focusSel || "button,input"); if (f) f.focus({preventScroll:true}); requestAnimationFrame(scroll); }
  function clear(){ ctl.innerHTML = ""; }

  const KEY = "gasjr_ultimo";
  function ultimo(){ try { const u = JSON.parse(localStorage.getItem(KEY) || "null"); return u && u.items && KGS.some(k => u.items[k]) ? u : null; } catch(_) { return null; } }
  function guardarUltimo(){ try { localStorage.setItem(KEY, JSON.stringify({modo:S.modo, items:S.items, comuna:S.comuna, dir:S.dir, local:S.local, pago:S.pago, nombre:S.nombre})); } catch(_){} }
  function stepRepetir(saludo){
    const u = ultimo();
    const det = KGS.filter(k => u.items[k]).map(k => u.items[k] + " × " + k + " kg").join(", ") + " · " + (u.modo === "domicilio" ? "a domicilio" + (u.comuna ? " en " + esc(u.comuna) : "") : "retiro en local");
    bot(saludo + "<br><br>¿Quieres repetir tu último pedido?<small>" + det + "</small>").then(()=>{
      controls(`<div class="chips"><button class="chip big" id="rep">Repetir pedido<small>Mismos datos, precios de hoy</small></button><button class="chip big" id="nuevo">Pedido nuevo<small>Elegir otra cosa</small></button></div>`);
      $("rep").onclick = () => {
        Object.assign(S, {modo:u.modo, items:Object.assign({5:0,11:0,15:0,45:0}, u.items), comuna:u.comuna, dir:u.dir || "", local:u.local, pago:u.pago, nombre:u.nombre || ""});
        if (S.modo === "local" && (!S.local || !LOCALES.some(l => l.n === S.local.n))) S.local = LOCALES[0];
        me("Repetir pedido"); clear();
        if (!PAGOS.includes(S.pago)) stepPago(); else stepResumen();
      };
      $("nuevo").onclick = () => { me("Pedido nuevo"); clear(); stepModo(""); };
    });
  }
  function stepModo(saludo){
    bot((saludo ? saludo + "<br><br>" : "") + "¿Cómo quieres recibir tu gas?").then(()=>{
      controls(`<div class="chips">
        <button class="chip big" data-m="domicilio">A domicilio<small>Te lo llevamos a tu casa</small></button>
        <button class="chip big" data-m="local">Retiro en local<small>Pasas a buscarlo</small></button></div>`);
      ctl.querySelectorAll("[data-m]").forEach(b => b.onclick = () => { S.modo = b.dataset.m; me(b.firstChild.textContent.trim()); clear(); stepCil(); });
    });
  }

  function precioTxt(kg){ const p = PRECIOS[S.modo][kg]; const i = (GASJR.pinfo[S.modo] || {})[kg] || {}; if (i.q != null) return clp(i.q) + " c/u " + GASJR.texto_qr + (i.n != null && i.n > i.q ? " (normal " + clp(i.n) + ")" : ""); return p ? clp(p) + " c/u" : "Precio a confirmar"; }
  function stepCil(){
    bot("¿Qué cilindros necesitas? Elige la cantidad." + (GASJR.descuento ? "<small>Precios con descuento escaneando el QR.</small>" : "")).then(()=>{
      controls(`<div class="qty">${KGS.map(k=>`
        <div class="qrow"><span class="qk">${k} kg</span><span class="qp">${precioTxt(k)}</span>
        <button class="qbtn" data-k="${k}" data-d="-1" aria-label="Quitar cilindro de ${k} kg">−</button>
        <output id="q${k}">${S.items[k]}</output>
        <button class="qbtn" data-k="${k}" data-d="1" aria-label="Agregar cilindro de ${k} kg">+</button></div>`).join("")}</div>
        <button class="go" id="cilOk" disabled>Continuar</button>`, '.qbtn[data-d="1"]');
      const upd = () => { KGS.forEach(k => { $("q"+k).textContent = S.items[k]; ctl.querySelector(`.qbtn[data-k="${k}"][data-d="-1"]`).disabled = !S.items[k]; }); $("cilOk").disabled = !KGS.some(k => S.items[k]); };
      ctl.querySelectorAll(".qbtn").forEach(b => b.onclick = () => { const k = b.dataset.k; S.items[k] = Math.max(0, Math.min(9, S.items[k] + +b.dataset.d)); upd(); });
      upd();
      $("cilOk").onclick = () => { me(itemsTxt().join(", ")); clear(); S.modo === "domicilio" ? stepComuna() : stepLocal(); };
    });
  }
  function itemsTxt(){ return KGS.filter(k => S.items[k]).map(k => `${S.items[k]} × ${k} kg`); }

  function stepComuna(){
    bot("¿En qué comuna estás?").then(()=>{
      controls(`<div class="chips">${COMUNAS.map(c=>`<button class="chip" data-c="${esc(c)}">${esc(c)}</button>`).join("")}<button class="chip" data-c="">Otra comuna</button></div>`);
      ctl.querySelectorAll("[data-c]").forEach(b => b.onclick = () => {
        me(b.textContent); clear();
        if (!b.dataset.c) { bot("Por ahora despachamos solo en las comunas de la lista. Puedes retirar en nuestro local o consultarnos por WhatsApp si llegamos a tu sector.").then(()=>{
          controls(`<div class="chips"><button class="chip" id="toLocal">Retirar en local</button><button class="chip" id="reCom">Elegir otra comuna</button></div>`);
          $("toLocal").onclick = () => { S.modo = "local"; me("Retirar en local"); clear(); stepLocal(); };
          $("reCom").onclick = () => { me("Elegir otra comuna"); clear(); stepComuna(); };
        }); return; }
        S.comuna = b.dataset.c; stepDir();
      });
    });
  }
  function stepDir(){
    bot(`Perfecto, llegamos a ${esc(S.comuna)}. ¿Cuál es tu dirección?<small>Calle, número y depto o una referencia.</small>`).then(()=>{
      controls(`<form class="asst-in" id="dirF"><input id="dirI" autocomplete="street-address" placeholder="Ej: Av. Matta 1234, depto 52" aria-label="Dirección de entrega" maxlength="120"><button class="go" type="submit">Enviar</button></form>`, "#dirI");
      $("dirF").onsubmit = e => { e.preventDefault(); const v = $("dirI").value.trim(); if (v.length < 5) { $("dirI").placeholder = "Escribe la dirección completa"; $("dirI").focus(); return; } S.dir = v; me(v); clear(); stepPago(); };
    });
  }
  function stepLocal(){
    bot("¿En qué local lo retiras?").then(()=>{
      controls(`<div class="chips">${LOCALES.map((l,i)=>`<button class="chip big" data-l="${i}">${esc(l.n)}<small>${esc(l.d)}</small></button>`).join("")}</div>`);
      ctl.querySelectorAll("[data-l]").forEach(b => b.onclick = () => { S.local = LOCALES[b.dataset.l]; me(S.local.n); clear(); stepPago(); });
    });
  }
  function stepPago(){
    bot("¿Cómo vas a pagar?").then(()=>{
      controls(`<div class="chips">${PAGOS.map(p=>`<button class="chip" data-p="${p}">${p}</button>`).join("")}</div>`);
      ctl.querySelectorAll("[data-p]").forEach(b => b.onclick = () => { S.pago = b.dataset.p; me(S.pago); clear(); stepNombre(); });
    });
  }
  function stepNombre(){
    bot("Por último, ¿a nombre de quién va el pedido?<small>Al enviar tu pedido aceptas nuestra <a href=\"privacidad.php\" target=\"_blank\" rel=\"noopener\">política de privacidad</a>.</small>").then(()=>{
      controls(`<form class="asst-in" id="nomF"><input id="nomI" autocomplete="name" placeholder="Tu nombre" aria-label="Nombre" maxlength="60"><button class="go" type="submit">Listo</button></form><button class="chip" id="nomSkip" type="button" style="align-self:center">Omitir</button>`, "#nomI");
      const fin = v => { S.nombre = v; me(v || "Omitir"); clear(); stepResumen(); };
      $("nomF").onsubmit = e => { e.preventDefault(); fin($("nomI").value.trim()); };
      $("nomSkip").onclick = () => fin("");
    });
  }

  function total(){
    let t = 0, pend = [];
    KGS.forEach(k => { if (!S.items[k]) return; const p = PRECIOS[S.modo][k]; p ? t += p * S.items[k] : pend.push(k + " kg"); });
    return {t, pend};
  }
  function texto(){
    const {t, pend} = total();
    const L = ["Hola Gas JR, quiero hacer un pedido:", ...itemsTxt().map(i => "• Cilindro " + i)];
    if (S.modo === "domicilio") L.push("Entrega: a domicilio", "Comuna: " + S.comuna, "Dirección: " + S.dir);
    else L.push("Entrega: retiro en " + S.local.n + " (" + S.local.d + ")");
    L.push("Pago: " + S.pago);
    if (S.fuera) L.push("(Pedido hecho fuera de horario)");
    if (S.nombre) L.push("Nombre: " + S.nombre);
    if (t) L.push("Total estimado: " + clp(t) + (pend.length ? " + " + pend.join(" y ") + " a confirmar" : "") + (GASJR.descuento ? " (precio con descuento escaneando el QR)" : ""));
    else L.push("Precio: a confirmar");
    return L.join("\n");
  }
  let registrado = false;
  function registrar(){
    guardarUltimo();
    if (registrado || !GASJR.registrar) return; registrado = true;
    const {t} = total();
    const body = JSON.stringify({modo:S.modo, items:S.items, comuna:S.comuna, dir:S.dir, local:S.local ? S.local.n : "", pago:S.pago, nombre:S.nombre, total:t});
    try { if (navigator.sendBeacon) navigator.sendBeacon("api/pedido.php", new Blob([body], {type:"application/json"})); else fetch("api/pedido.php", {method:"POST", headers:{"Content-Type":"application/json"}, body, keepalive:true}).catch(()=>{}); } catch(_){}
  }
  function transfHtml(){
    const t = GASJR.transferencia;
    if (S.pago !== "Transferencia" || !t) return "";
    const f = [["Banco",t.banco],["Tipo",t.tipo],["N° cuenta",t.numero],["Titular",t.titular],["RUT",t.rut],["Correo",t.email]].filter(r => r[1]);
    return `<small style="margin-top:12px;font-weight:700;color:var(--ink)">Datos para transferir</small><dl class="sum">${f.map(r=>`<dt>${r[0]}</dt><dd>${esc(r[1])}</dd>`).join("")}</dl>`;
  }
  function stepResumen(){
    const {t, pend} = total();
    const rows = [["Cilindros", itemsTxt().join("<br>")],
      ...(S.modo === "domicilio" ? [["Entrega","A domicilio"],["Comuna",esc(S.comuna)],["Dirección",esc(S.dir)]] : [["Retiro",esc(S.local.n)],["Dirección",esc(S.local.d)]]),
      ["Pago", S.pago], ...(S.nombre ? [["Nombre", esc(S.nombre)]] : [])];
    const tot = t ? `<div class="sum-total"><span>Total estimado</span><span>${clp(t)}</span></div>${pend.length ? `<small>${pend.join(" y ")}: precio a confirmar.</small>` : ""}${GASJR.descuento ? "<small>Precio con descuento escaneando el QR.</small>" : ""}` : `<small>Te confirmaremos el precio por WhatsApp.</small>`;
    bot(`Este es tu pedido:<dl class="sum">${rows.map(r=>`<dt>${r[0]}</dt><dd>${r[1]}</dd>`).join("")}</dl>${tot}${transfHtml()}`).then(()=>{
      const msg = texto(), hay = typeof TIENE_NUMERO !== "undefined" && TIENE_NUMERO;
      const wa = hay ? "https://wa.me/" + GASJR.whatsapp + "?text=" + encodeURIComponent(msg) : null;
      controls(`${hay ? `<a class="go wa" href="${wa}" target="_blank" rel="noopener">Enviar pedido por WhatsApp</a><p class="hint">Se abrirá WhatsApp con tu pedido escrito. Solo presiona enviar.</p>` : `<p class="hint">El número de WhatsApp aún no está disponible. Copia tu pedido y envíalo cuando lo publiquemos.</p>`}
        <button class="go ghost" id="cpy" type="button">Copiar pedido</button>
        <button class="chip" id="again" type="button" style="align-self:center">Hacer otro pedido</button>`);
      const wl = ctl.querySelector(".go.wa"); if (wl) wl.addEventListener("click", registrar);
      $("cpy").onclick = () => { registrar(); const p = navigator.clipboard && navigator.clipboard.writeText(msg); p ? p.then(() => showToast("Pedido copiado"), () => showToast("No se pudo copiar")) : showToast("No se pudo copiar"); };
      $("again").onclick = () => reset();
    });
  }

  function open(preset, kg){
    lastFocus = document.activeElement;
    panel.hidden = false; back.hidden = false;
    reset(preset, kg);
    setTimeout(() => $("asstClose").focus({preventScroll:true}), 50);
  }
  function close(){ panel.hidden = true; back.hidden = true; token++; if (lastFocus) lastFocus.focus({preventScroll:true}); }
  document.querySelectorAll(".js-order").forEach(b => b.addEventListener("click", e => { e.preventDefault(); open(b.dataset.modo, b.dataset.kg); }));
  $("asstClose").onclick = close; back.onclick = close;
  $("asstReset").onclick = () => reset();
  addEventListener("keydown", e => { if (e.key === "Escape" && !panel.hidden) close(); });
})();

/* ===== Animaciones ===== */
(function(){
  const quieto = matchMedia("(prefers-reduced-motion: reduce)").matches;
  // Barra de progreso de lectura
  const bar = document.createElement("div"); bar.id = "progreso"; bar.setAttribute("aria-hidden", "true"); document.body.appendChild(bar);
  let pend = false;
  addEventListener("scroll", () => { if (pend) return; pend = true; requestAnimationFrame(() => {
    const h = document.documentElement.scrollHeight - innerHeight; bar.style.transform = "scaleX(" + (h > 0 ? scrollY / h : 0) + ")"; pend = false; }); }, {passive:true});
  // Onda al tocar botones
  document.addEventListener("pointerdown", e => {
    const b = null; if (!b) return;
    const r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), o = document.createElement("span");
    o.className = "ripple"; o.style.cssText = `width:${s}px;height:${s}px;left:${e.clientX - r.left - s/2}px;top:${e.clientY - r.top - s/2}px`;
    b.appendChild(o); setTimeout(() => o.remove(), 650);
  });
  // Pastilla que se desliza en el selector de precios
  document.querySelectorAll(".seg").forEach(seg => {
    const ind = document.createElement("span"); ind.className = "seg-ind"; seg.prepend(ind); seg.classList.add("has-ind");
    const mover = () => { const on = seg.querySelector("button.on"); if (!on) return; ind.style.width = on.offsetWidth + "px"; ind.style.transform = `translateX(${on.offsetLeft}px)`; };
    seg.addEventListener("click", () => requestAnimationFrame(mover)); addEventListener("resize", mover); mover();
  });
  if (quieto) return;
  // Cilindros que siguen el mouse
  const stage = document.querySelector(".stage");
  if (stage && matchMedia("(hover: hover)").matches) {
    stage.addEventListener("pointermove", e => { const r = stage.getBoundingClientRect();
      stage.style.setProperty("--mx", ((e.clientX - r.left) / r.width - .5).toFixed(3)); stage.style.setProperty("--my", ((e.clientY - r.top) / r.height - .5).toFixed(3)); });
    stage.addEventListener("pointerleave", () => { stage.style.setProperty("--mx", 0); stage.style.setProperty("--my", 0); });
  }
  // Números que cuentan
  const fmt = n => n.toLocaleString("es-CL");
  function contar(el, pre){
    const t = el.textContent.trim(), m = t.match(/^(\D*)([\d.]+)(\D*)$/); if (!m) return;
    const fin = +m[2].replace(/\./g, ""); if (!fin) return;
    const t0 = performance.now(), dur = 1100;
    const paso = now => { const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      el.textContent = m[1] + fmt(Math.round(fin * e)) + m[3]; if (k < 1) requestAnimationFrame(paso); };
    requestAnimationFrame(paso);
  }
  // Aparición al bajar, en cascada
  document.documentElement.classList.add("js-anim");
  const grupos = [".sec-head", ".prices-head", ".pcard", ".perks .wrap > div", ".local", ".zonas-grid", ".safety-list li", ".emergency", ".foot > div", ".deal-note"];
  const items = [];
  grupos.forEach(sel => document.querySelectorAll(sel).forEach(el => {
    if (el.closest(".hero-copy")) return;
    const hermanos = [...el.parentElement.children].filter(x => x.matches(sel));
    el.style.setProperty("--d", (Math.max(0, hermanos.indexOf(el)) * 0.09).toFixed(2) + "s");
    el.classList.add("a-in"); items.push(el);
  }));
  const ver = el => {
    el.classList.add("a-on");
    
  };
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { ver(en.target); io.unobserve(en.target); } }), {rootMargin:"0px 0px -8% 0px", threshold:.12});
    items.forEach(el => io.observe(el));
  } else items.forEach(ver);
  setTimeout(() => items.forEach(el => el.classList.add("a-on")), 4000); // red de seguridad
  
})();
</script>
</body>
</html>
