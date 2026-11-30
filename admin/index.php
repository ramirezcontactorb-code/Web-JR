<?php
/** Panel del personal de Gas JR. */
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$errorFatal = null;
try { gj_ensure_data(); } catch (Throwable $ex) { $errorFatal = $ex->getMessage(); }
$sinAdmin = !$errorFatal && !gj_hay_admin();
gj_session();

$SECCIONES = [
    'inicio'    => ['Resumen', '<path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
    'pedidos'   => ['Pedidos', '<path d="M6 2h12l2 4v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6z"/><path d="M4 6h16M9 11h6M9 15h6"/>'],
    'reportes'  => ['Reportes', '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>'],
    'precios'   => ['Precios', '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>'],
    'contacto'  => ['Contacto', '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>'],
    'locales'   => ['Locales y horario', '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>'],
    'fotos'     => ['Fotos', '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 17-5-5-8 7"/>'],
    'reparto'   => ['Reparto', '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>'],
    'pagos'     => ['Medios de pago', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
    'redes'     => ['Redes sociales', '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>'],
    'aviso'     => ['Aviso en la página', '<path d="M3 11l18-7v16L3 13z"/><path d="M7 12v5a2 2 0 0 0 4 0v-3"/>'],
    'seo'       => ['Google (SEO)', '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>'],
    'usuarios'  => ['Usuarios', '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M17 11a3 3 0 1 0 0-6M22 21a6 6 0 0 0-4-5.7"/>'],
    'respaldos' => ['Respaldos', '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>'],
];

function flash(string $msg, string $tipo = 'ok'): void { $_SESSION['flash'] = [$msg, $tipo]; }
function ir(string $s, array $q = []): never { header('Location: ?' . http_build_query(['s' => $s] + $q)); exit; }
function post(string $k, int $max = 300): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function precio_in(string $v): ?int { $d = preg_replace('/\D/', '', $v); return $d === '' ? null : min((int)$d, 9999999); }
function url_ok(string $u): bool { return $u === '' || (bool)preg_match('~^https://[^\s<>"]+$~i', $u); }
function icon(string $p, int $s = 18): string { return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>'; }

/* ---------------- Acceso ---------------- */
$accion = $_POST['accion'] ?? '';
if ($accion === 'login' && !$errorFatal && !$sinAdmin) {
    if (!gj_check_csrf()) { flash('La sesión expiró. Intenta de nuevo.', 'error'); ir('login'); }
    if ($w = gj_blocked()) { flash('Demasiados intentos. Espera ' . ceil($w / 60) . ' minutos.', 'error'); ir('login'); }
    if (gj_login(post('usuario', 40), (string)($_POST['clave'] ?? ''))) ir('inicio');
    flash('Usuario o contraseña incorrectos.', 'error'); ir('login');
}
if (($_GET['s'] ?? '') === 'salir') { $u = gj_user(); if ($u) gj_log($u['usuario'], 'Cerró sesión'); gj_logout(); gj_session(); flash('Sesión cerrada.'); ir('login'); }

$yo = ($errorFatal || $sinAdmin) ? null : gj_user();
$seccion = $_GET['s'] ?? 'inicio';
if (!$yo) $seccion = 'login';
elseif (!isset($SECCIONES[$seccion])) $seccion = 'inicio';

/* ---------------- Guardar cambios ---------------- */
if ($yo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('El archivo es demasiado pesado para el servidor. Usa una foto de menos de 8 MB.', 'error'); ir($seccion); }
    if (!gj_check_csrf()) { flash('La sesión expiró. Vuelve a intentarlo.', 'error'); ir($seccion); }
    $c = gj_config(); $quien = $yo['usuario']; $err = [];
    try {
        switch ($accion) {
            case 'precios':
                foreach (GJ_KG as $kg) {
                    $c['precios']['items'][$kg] = [
                        'domicilio' => precio_in((string)($_POST['dom'][$kg] ?? '')), 'domicilio_qr' => precio_in((string)($_POST['domq'][$kg] ?? '')),
                        'local' => precio_in((string)($_POST['loc'][$kg] ?? '')), 'local_qr' => precio_in((string)($_POST['locq'][$kg] ?? '')),
                        'qr_activo' => isset($_POST['qra'][$kg]),
                    ];
                }
                $mp = (string)($_POST['mas_pedido'] ?? '');
                $c['precios']['mas_pedido'] = in_array($mp, GJ_KG, true) ? $mp : '';
                $c['precios']['nota'] = post('nota', 200);
                $c['precios']['texto_qr'] = post('texto_qr', 60) ?: 'con el uso de descuento QR';
                $antes = !empty(gj_config()['precios']['descuento']);
                $c['precios']['descuento'] = isset($_POST['descuento']);
                gj_save_config($c, $quien, 'Actualizó precios' . ($antes !== $c['precios']['descuento'] ? ($c['precios']['descuento'] ? ' (activó descuentos)' : ' (desactivó descuentos)') : '')); flash('Precios guardados. Ya se ven en la página.'); ir('precios');
            case 'contacto':
                $tel = post('telefono', 30); $wa = post('whatsapp', 30);
                if (strlen(gj_wa_digits($tel)) < 8) $err[] = 'El teléfono no parece válido.';
                if ($wa !== '' && strlen(gj_wa_digits($wa)) < 8) $err[] = 'El WhatsApp no parece válido.';
                if ($err) break;
                $ex = [];
                foreach ((array)($_POST['ex_num'] ?? []) as $i => $num) {
                    $num = mb_substr(trim((string)$num), 0, 30); if ($num === '') continue;
                    if (strlen(gj_wa_digits($num)) < 7) { $err[] = "El número “{$num}” no parece válido."; continue; }
                    $tipo = ($_POST['ex_tipo'][$i] ?? '') === 'fijo' ? 'fijo' : 'celular';
                    $ex[] = ['etiqueta' => mb_substr(trim((string)($_POST['ex_et'][$i] ?? '')), 0, 30), 'numero' => $num, 'tipo' => $tipo, 'wa' => $tipo === 'celular' && isset($_POST['ex_wa'][$i])];
                }
                if ($err) break;
                $c['contacto'] = ['telefono' => $tel, 'whatsapp' => $wa, 'emergencia' => post('emergencia', 30), 'extras' => $ex];
                gj_save_config($c, $quien, 'Actualizó datos de contacto'); flash('Datos de contacto guardados.'); ir('contacto');
            case 'locales':
                if (post('direccion') === '') { $err[] = 'La dirección del local principal no puede quedar vacía.'; break; }
                $c['local'] = ['nombre' => post('nombre', 60) ?: 'Gas JR', 'direccion' => post('direccion', 120), 'comuna' => post('comuna', 60)];
                $c['local2'] = ['activo' => isset($_POST['l2_activo']), 'nombre' => post('l2_nombre', 60), 'direccion' => post('l2_direccion', 120), 'comuna' => post('l2_comuna', 60),
                                'titulo_pronto' => post('l2_titulo', 80), 'texto_pronto' => post('l2_texto', 240)];
                if ($c['local2']['activo'] && $c['local2']['direccion'] === '') { $err[] = 'Para mostrar el segundo local necesitas escribir su dirección.'; break; }
                $fer = [];
                foreach (preg_split('/[\r\n,;]+/', (string)($_POST['feriados'] ?? '')) as $l) {
                    $l = trim($l); if ($l === '') continue;
                    $d = DateTime::createFromFormat('!Y-m-d', $l) ?: DateTime::createFromFormat('!d-m-Y', $l) ?: DateTime::createFromFormat('!d/m/Y', $l);
                    if ($d) $fer[] = $d->format('Y-m-d'); else $err[] = "Fecha no válida: $l (usa 18-09-2027).";
                }
                if ($err) break;
                sort($fer);
                $c['horario'] = ['semana_dias' => post('h_sd', 40), 'semana_horas' => post('h_sh', 40), 'domingo_dias' => post('h_dd', 40), 'domingo_horas' => post('h_dh', 40), 'feriados' => array_values(array_unique($fer))];
                gj_save_config($c, $quien, 'Actualizó locales y horario'); flash('Locales y horario guardados.'); ir('locales');
            case 'reparto':
                $com = array_values(array_unique(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 40), preg_split('/\r?\n|,/', (string)($_POST['comunas'] ?? ''))))));
                $c['reparto'] = ['titulo' => post('titulo', 90), 'destacado' => post('destacado', 60), 'texto' => post('texto', 240), 'resumen' => post('resumen', 90), 'comunas' => array_slice($com, 0, 40)];
                gj_save_config($c, $quien, 'Actualizó zonas de reparto'); flash('Reparto guardado.'); ir('reparto');
            case 'pagos':
                $medios = array_values(array_intersect(['Efectivo', 'Débito', 'Crédito', 'Transferencia'], (array)($_POST['medios'] ?? [])));
                if (!$medios) { $err[] = 'Deja al menos un medio de pago.'; break; }
                $c['pagos'] = ['medios' => $medios, 'transferencia' => ['activo' => isset($_POST['t_activo']), 'banco' => post('t_banco', 60), 'tipo' => post('t_tipo', 40), 'numero' => post('t_numero', 40), 'titular' => post('t_titular', 80), 'rut' => post('t_rut', 20), 'email' => post('t_email', 80)]];
                gj_save_config($c, $quien, 'Actualizó medios de pago'); flash('Medios de pago guardados.'); ir('pagos');
            case 'redes':
                $r = ['facebook' => post('facebook', 200), 'instagram' => post('instagram', 200), 'tiktok' => post('tiktok', 200)];
                foreach ($r as $k => $v) if (!url_ok($v)) $err[] = ucfirst($k) . ': el link debe empezar con https://';
                if ($err) break;
                $c['redes'] = $r; gj_save_config($c, $quien, 'Actualizó redes sociales'); flash('Redes guardadas.'); ir('redes');
            case 'aviso':
                $tipo = in_array($_POST['tipo'] ?? '', ['info', 'alerta', 'ok'], true) ? $_POST['tipo'] : 'info';
                $c['aviso'] = ['activo' => isset($_POST['activo']), 'tipo' => $tipo, 'texto' => post('texto', 200)];
                gj_save_config($c, $quien, $c['aviso']['activo'] ? 'Activó aviso: ' . $c['aviso']['texto'] : 'Desactivó aviso'); flash('Aviso guardado.'); ir('aviso');
            case 'seo':
                $c['seo'] = ['titulo' => post('titulo', 70) ?: 'Gas JR', 'descripcion' => post('descripcion', 170)];
                $c['pedidos']['registrar'] = isset($_POST['registrar']);
                $c['pedidos']['meses_guardado'] = in_array((int)($_POST['meses'] ?? 12), [3, 6, 12, 24], true) ? (int)$_POST['meses'] : 12;
                gj_save_config($c, $quien, 'Actualizó SEO y ajustes'); flash('Ajustes guardados.'); ir('seo');
            case 'foto_subir':
                $slot = (string)($_POST['slot'] ?? '');
                $fl = $_FILES['foto'] ?? null;
                if (!isset(GJ_FOTOS[$slot])) { $err[] = 'Espacio de foto no válido.'; break; }
                if (!$fl || $fl['error'] === UPLOAD_ERR_NO_FILE) { $err[] = 'Elige una foto primero.'; break; }
                if ($fl['error'] === UPLOAD_ERR_INI_SIZE || $fl['error'] === UPLOAD_ERR_FORM_SIZE || $fl['size'] > 8 * 1024 * 1024) { $err[] = 'La foto pesa más de 8 MB. Envíala por WhatsApp a tu computador o redúcela.'; break; }
                if ($fl['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fl['tmp_name'])) { $err[] = 'No se pudo subir la foto. Intenta otra vez.'; break; }
                $nombre = gj_procesar_foto($fl['tmp_name'], $slot);
                $c['fotos'][$slot] = ['archivo' => $nombre, 'v' => time()];
                gj_save_config($c, $quien, 'Subió foto: ' . GJ_FOTOS[$slot]); flash('Foto guardada: ' . GJ_FOTOS[$slot] . '.'); ir('fotos');
            case 'foto_borrar':
                $slot = (string)($_POST['slot'] ?? '');
                if (!isset(GJ_FOTOS[$slot], $c['fotos'][$slot])) break;
                @unlink(GASJR_DATA . '/fotos/' . basename($c['fotos'][$slot]['archivo']));
                unset($c['fotos'][$slot]);
                gj_save_config($c, $quien, 'Quitó foto: ' . GJ_FOTOS[$slot]); flash('Foto quitada. Se vuelve a usar la imagen original.'); ir('fotos');
            case 'pedido_estado':
                $id = post('id', 20); $est = (string)($_POST['estado'] ?? '');
                if (!isset(GJ_ESTADOS[$est])) break;
                gj_pedidos_update(function (array &$l) use ($id, $est, $quien) { foreach ($l as &$p) if ($p['id'] === $id) { $p['estado'] = $est; $p['por'] = $quien; } });
                gj_log($quien, "Pedido $id → " . GJ_ESTADOS[$est]); flash("Pedido $id marcado como " . GJ_ESTADOS[$est] . '.'); ir('pedidos', array_filter(['f' => $_GET['f'] ?? '']));
            case 'pedido_nota':
                $id = post('id', 20); $nota = post('nota', 200);
                gj_pedidos_update(function (array &$l) use ($id, $nota) { foreach ($l as &$p) if ($p['id'] === $id) $p['nota'] = $nota; });
                flash('Nota guardada.'); ir('pedidos', array_filter(['f' => $_GET['f'] ?? '']));
            case 'pedido_borrar':
                $id = post('id', 20);
                gj_pedidos_update(function (array &$l) use ($id) { $l = array_values(array_filter($l, fn($p) => $p['id'] !== $id)); });
                gj_log($quien, "Eliminó pedido $id"); flash("Pedido $id eliminado."); ir('pedidos');
            case 'usuario_nuevo':
                if (($yo['rol'] ?? '') !== 'admin') { $err[] = 'Solo un administrador puede crear usuarios.'; break; }
                $u = strtolower(post('u', 30)); $cl = (string)($_POST['clave'] ?? '');
                $users = gj_users();
                if (!preg_match('/^[a-z0-9._-]{3,30}$/', $u)) $err[] = 'El usuario debe tener 3 a 30 letras, números, punto o guion.';
                elseif (isset($users[$u])) $err[] = 'Ese usuario ya existe.';
                if (mb_strlen($cl) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
                if ($err) break;
                $users[$u] = ['nombre' => post('nombre', 60) ?: $u, 'hash' => password_hash($cl, PASSWORD_DEFAULT), 'rol' => ($_POST['rol'] ?? '') === 'admin' ? 'admin' : 'personal', 'creado' => date('Y-m-d H:i')];
                gj_save_users($users); gj_log($quien, "Creó usuario $u"); flash("Usuario $u creado."); ir('usuarios');
            case 'usuario_borrar':
                $u = post('u', 30); $users = gj_users();
                if (($yo['rol'] ?? '') !== 'admin') $err[] = 'Solo un administrador puede eliminar usuarios.';
                elseif ($u === $yo['usuario']) $err[] = 'No puedes eliminar tu propio usuario.';
                elseif (!isset($users[$u])) $err[] = 'Ese usuario no existe.';
                if ($err) break;
                unset($users[$u]); gj_save_users($users); gj_log($quien, "Eliminó usuario $u"); flash("Usuario $u eliminado."); ir('usuarios');
            case 'clave':
                $users = gj_users(); $me = $users[$quien];
                $nueva = (string)($_POST['nueva'] ?? '');
                if (!password_verify((string)($_POST['actual'] ?? ''), $me['hash'])) $err[] = 'La contraseña actual no es correcta.';
                elseif (mb_strlen($nueva) < 8) $err[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
                elseif ($nueva !== ($_POST['repetir'] ?? '')) $err[] = 'Las contraseñas nuevas no coinciden.';
                if ($err) break;
                $users[$quien]['hash'] = password_hash($nueva, PASSWORD_DEFAULT);
                gj_save_users($users); gj_log($quien, 'Cambió su contraseña'); flash('Contraseña cambiada.'); ir('usuarios');
            case 'restaurar':
                $f = basename((string)($_POST['archivo'] ?? ''));
                $path = GASJR_DATA . '/respaldos/' . $f;
                if (!preg_match('/^config-[\d-]+-[a-f0-9]{4}\.php$/', $f) || !is_file($path)) { $err[] = 'Respaldo no encontrado.'; break; }
                $data = gj_read_php($path);
                if (!$data) { $err[] = 'El respaldo está vacío o dañado.'; break; }
                gj_save_config(gj_merge(gj_defaults(), $data), $quien, "Restauró respaldo $f"); flash('Configuración restaurada.'); ir('respaldos');
        }
    } catch (Throwable $ex) { $err[] = 'No se pudo guardar: ' . $ex->getMessage(); }
    if ($err) { flash(implode(' ', $err), 'error'); ir($seccion); }
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$c = $errorFatal ? gj_merge(gj_defaults(), []) : gj_config();
$pedidos = ($yo && in_array($seccion, ['inicio', 'pedidos'], true)) ? array_reverse(gj_pedidos()) : [];
$users = $yo ? gj_users() : [];

function campo(string $label, string $name, $val, string $extra = '', string $ayuda = '', string $type = 'text'): string {
    return '<label class="f"><span>' . e($label) . '</span><input type="' . $type . '" name="' . e($name) . '" id="f-' . e(str_replace(['[', ']'], '-', $name)) . '" value="' . e($val ?? '') . '" ' . $extra . '>' . ($ayuda ? '<small>' . e($ayuda) . '</small>' : '') . '</label>';
}
$fmtN = fn($v) => $v === null ? '' : number_format((int)$v, 0, ',', '.');
$MARK = '<svg width="36" height="36" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="pf" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#2f6bff"/><stop offset="1" stop-color="#9ad7ff"/></linearGradient></defs><rect width="48" height="48" rx="14" fill="#0b1f4d"/><path d="M24 8.5c-1 5.2-7.5 9.2-7.5 16.5a7.5 7.5 0 0 0 15 0c0-3.2-1.5-5.8-3.2-7.5-.3 2.8-1.7 4.3-3.4 4.9C26.4 18.6 26 13.2 24 8.5z" fill="url(#pf)"/><path d="M24 25.5c-.7 2.1-3.1 3.5-3.1 6.1a3.1 3.1 0 0 0 6.2 0c0-2.1-1.7-3.8-3.1-6.1z" fill="#fff"/></svg>';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>Panel Gas JR<?= $yo ? ' · ' . e($SECCIONES[$seccion][0] ?? '') : '' ?></title>
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="panel.css?v=<?= @filemtime(__DIR__ . '/panel.css') ?: 1 ?>">
</head>
<body class="<?= $yo ? 'app' : 'auth' ?>">
<?php if ($errorFatal): ?>
<main class="login"><div class="card"><div class="brand"><?= $MARK ?><b>Gas<i>JR</i></b></div>
  <h1>Falta la carpeta de datos</h1>
  <p class="msg error"><?= e($errorFatal) ?></p>
  <p class="muted">En el Administrador de archivos de Hostinger crea la carpeta <code>gasjr-data</code> al mismo nivel que <code>public_html</code> (no adentro) y dale permisos de escritura (755). Luego recarga esta página.</p>
  <p class="muted">Ruta esperada: <code><?= e(GASJR_DATA) ?></code></p>
</div></main>
<?php elseif ($sinAdmin): ?>
<main class="login"><div class="card"><div class="brand"><?= $MARK ?><b>Gas<i>JR</i></b></div>
  <h1>Falta crear el administrador</h1>
  <p class="muted">El panel está instalado, pero todavía no hay ningún usuario.</p>
  <ol class="muted steps">
    <li>Sube el archivo <code>instalar.php</code> a la carpeta <code>public_html</code> con el Administrador de archivos de Hostinger.</li>
    <li>Abre <code>tudominio.cl/instalar.php</code> y crea tu usuario y contraseña.</li>
    <li>El instalador se borra solo al terminar.</li>
  </ol>
  <a class="back" href="../">← Volver a la página</a>
</div></main>
<?php elseif (!$yo): ?>
<main class="login">
  <form class="card" method="post" action="?s=login" autocomplete="on">
    <div class="brand"><?= $MARK ?><b>Gas<i>JR</i></b></div>
    <h1>Área del personal</h1>
    <p class="muted">Ingresa para editar precios, horarios, links y ver los pedidos.</p>
    <?php if ($flash): ?><p class="msg <?= e($flash[1]) ?>"><?= e($flash[0]) ?></p><?php endif; ?>
    <?= gj_csrf_field() ?><input type="hidden" name="accion" value="login">
    <label class="f"><span>Usuario</span><input name="usuario" id="usuario" autocomplete="username" required autofocus></label>
    <label class="f"><span>Contraseña</span><input name="clave" id="clave" type="password" autocomplete="current-password" required></label>
    <button class="btn wide" type="submit">Iniciar sesión</button>
    <a class="back" href="../">← Volver a la página</a>
  </form>
</main>
<?php else: ?>
<aside class="side" id="side">
  <div class="brand"><?= $MARK ?><b>Gas<i>JR</i></b><span class="pill">Panel</span></div>
  <nav>
    <?php foreach ($SECCIONES as $k => [$t, $ic]): $nuevos = $k === 'pedidos' ? count(array_filter(gj_pedidos(), fn($p) => $p['estado'] === 'nuevo')) : 0; ?>
      <a href="?s=<?= $k ?>" class="<?= $k === $seccion ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e($t) ?></span><?php if ($nuevos): ?><em><?= $nuevos ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="me"><div><b><?= e($yo['nombre']) ?></b><small><?= e($yo['usuario']) ?> · <?= $yo['rol'] === 'admin' ? 'Administrador' : 'Personal' ?></small></div><a href="?s=salir" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?></a></div>
</aside>
<main class="main">
  <header class="topbar">
    <button class="menu" type="button" aria-controls="side" aria-expanded="false" onclick="const o=document.body.classList.toggle('open');this.setAttribute('aria-expanded',o)"><?= icon('<path d="M3 6h18M3 12h18M3 18h18"/>', 22) ?></button>
    <h1><?= e($SECCIONES[$seccion][0]) ?></h1>
    <a class="btn ghost" href="../" target="_blank" rel="noopener"><?= icon('<path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/>', 16) ?>Ver página</a>
  </header>
  <?php if ($flash): ?><p class="msg <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></p><?php endif; ?>

<?php switch ($seccion): case 'inicio':
  $hoy = date('Y-m-d'); $deHoy = array_filter($pedidos, fn($p) => str_starts_with($p['fecha'], $hoy));
  $nuevos = array_filter($pedidos, fn($p) => $p['estado'] === 'nuevo');
  $mes = array_filter($pedidos, fn($p) => str_starts_with($p['fecha'], date('Y-m')) && $p['estado'] !== 'cancelado');
  $ventaMes = array_sum(array_column($mes, 'total'));
  $cil = 0; foreach ($mes as $p) $cil += array_sum($p['items']); ?>
  <section class="kpis">
    <a class="kpi hot" href="?s=pedidos&f=nuevo"><small>Pedidos nuevos</small><b><?= count($nuevos) ?></b><span>Por confirmar</span></a>
    <div class="kpi"><small>Pedidos hoy</small><b><?= count($deHoy) ?></b><span><?= date('d-m-Y') ?></span></div>
    <div class="kpi"><small>Cilindros este mes</small><b><?= $cil ?></b><span><?= count($mes) ?> <?= count($mes) === 1 ? 'pedido' : 'pedidos' ?></span></div>
    <div class="kpi"><small>Venta estimada del mes</small><b><?= e(gj_clp($ventaMes)) ?></b><span>Según el asistente</span></div>
  </section>
  <div class="grid2">
    <section class="card">
      <div class="card-h"><h2>Últimos pedidos</h2><a href="?s=pedidos">Ver todos →</a></div>
      <?php if (!$pedidos): ?><p class="empty">Aún no hay pedidos. Cuando un cliente use el asistente de la página y presione “Enviar por WhatsApp”, aparecerá aquí.</p>
      <?php else: ?><ul class="mini"><?php foreach (array_slice($pedidos, 0, 6) as $p): ?>
        <li><span class="st <?= e($p['estado']) ?>"><?= e(GJ_ESTADOS[$p['estado']] ?? $p['estado']) ?></span><b><?= e(implode(', ', array_map(fn($k, $q) => "{$q}×{$k}kg", array_keys($p['items']), $p['items']))) ?></b><span><?= e($p['modo'] === 'local' ? 'Retiro' : ($p['comuna'] ?: 'Domicilio')) ?> · <?= e(date('d/m H:i', strtotime($p['fecha']))) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card">
      <div class="card-h"><h2>Precios actuales</h2><a href="?s=precios">Editar →</a></div>
      <table class="t"><thead><tr><th>Cilindro</th><th>Domicilio</th><th>Local</th></tr></thead><tbody>
      <?php $celda = function ($i) { if ($i['final'] === null) return '<span class="muted">Consultar</span>'; $h = '<b>' . e(gj_clp($i['final'])) . '</b>'; if ($i['qr'] !== null) $h .= ' <span class="pill on">QR</span>'; if ($i['qr'] !== null && $i['normal'] !== null) $h .= '<br><small class="muted">Normal ' . e(gj_clp($i['normal'])) . '</small>'; return $h; };
      foreach (GJ_KG as $kg): ?><tr><td><b><?= $kg ?> kg</b><?= $kg === $c['precios']['mas_pedido'] ? ' <span class="pill">Más pedido</span>' : '' ?></td><td><?= $celda(gj_precio_info($c, $kg, 'domicilio')) ?></td><td><?= $celda(gj_precio_info($c, $kg, 'local')) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </section>
    <section class="card">
      <div class="card-h"><h2>Accesos rápidos</h2></div>
      <div class="quick">
        <a href="?s=aviso"><?= icon($SECCIONES['aviso'][1]) ?><span><b>Publicar un aviso</b><small><?= $c['aviso']['activo'] ? 'Activo: ' . e(mb_strimwidth($c['aviso']['texto'], 0, 40, '…')) : 'Ej: “Cerrado por feriado”' ?></small></span></a>
        <a href="?s=locales"><?= icon($SECCIONES['locales'][1]) ?><span><b>Horario</b><small><?= e($c['horario']['semana_horas']) ?> · <?= e($c['horario']['domingo_horas']) ?></small></span></a>
        <a href="?s=contacto"><?= icon($SECCIONES['contacto'][1]) ?><span><b>Teléfono</b><small><?= e($c['contacto']['telefono']) ?></small></span></a>
        <a href="?s=redes"><?= icon($SECCIONES['redes'][1]) ?><span><b>Redes sociales</b><small><?= count(array_filter($c['redes'])) ?> de 3 configuradas</small></span></a>
      </div>
    </section>
    <section class="card">
      <div class="card-h"><h2>Actividad reciente</h2></div>
      <?php $log = gj_read_log(8); if (!$log): ?><p class="empty">Sin actividad todavía.</p><?php else: ?>
      <ul class="log"><?php foreach ($log as $l): ?><li><b><?= e($l['u']) ?></b> <?= e($l['a']) ?><small><?= e(date('d/m H:i', strtotime($l['t']))) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
<?php break; case 'pedidos':
  $f = $_GET['f'] ?? ''; $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
  $lista = array_filter($pedidos, function ($p) use ($f, $q) {
      if ($f && $p['estado'] !== $f) return false;
      if ($q !== '' && !str_contains(mb_strtolower($p['id'] . ' ' . $p['nombre'] . ' ' . $p['dir'] . ' ' . $p['comuna']), $q)) return false;
      return true; });
  $pag = max(1, (int)($_GET['p'] ?? 1)); $porPag = 25; $totalP = max(1, (int)ceil(count($lista) / $porPag));
  $lista = array_slice($lista, ($pag - 1) * $porPag, $porPag); ?>
  <section class="card">
    <form class="filters" method="get">
      <input type="hidden" name="s" value="pedidos">
      <div class="chips"><a class="<?= $f === '' ? 'on' : '' ?>" href="?s=pedidos">Todos</a><?php foreach (GJ_ESTADOS as $k => $t): ?><a class="<?= $f === $k ? 'on' : '' ?>" href="?s=pedidos&f=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?></div>
      <div class="row"><input type="search" name="q" id="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Buscar por nombre, dirección o N°" aria-label="Buscar pedidos"><?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?><button class="btn ghost" type="submit">Buscar</button><a class="btn ghost" href="exportar.php">Descargar Excel (CSV)</a></div>
    </form>
    <p class="muted small">Los pedidos llegan desde el asistente de la página cuando el cliente presiona “Enviar por WhatsApp” o “Copiar pedido”. Confírmalos siempre por WhatsApp.</p>
    <?php if (!$lista): ?><p class="empty">No hay pedidos<?= $f ? ' con este estado' : '' ?>.</p><?php else: ?>
    <div class="orders">
    <?php foreach ($lista as $p): ?>
      <article class="order">
        <header><span class="oid">#<?= e($p['id']) ?></span><span class="st <?= e($p['estado']) ?>"><?= e(GJ_ESTADOS[$p['estado']] ?? $p['estado']) ?></span><time><?= e(date('d/m/Y H:i', strtotime($p['fecha']))) ?></time></header>
        <div class="obody">
          <div><small>Cilindros</small><b><?= e(implode(' · ', array_map(fn($k, $q) => "{$q} × {$k} kg", array_keys($p['items']), $p['items']))) ?></b></div>
          <div><small><?= $p['modo'] === 'local' ? 'Retiro en local' : 'Domicilio' ?></small><b><?= e($p['modo'] === 'local' ? $p['local'] : trim($p['dir'] . ', ' . $p['comuna'], ', ')) ?></b></div>
          <div><small>Pago</small><b><?= e($p['pago'] ?: '—') ?></b></div>
          <div><small>Cliente</small><b><?= e($p['nombre'] ?: 'Sin nombre') ?></b></div>
          <div><small>Total estimado</small><b><?= $p['total'] ? e(gj_clp($p['total'])) : 'A confirmar' ?><?= !empty($p['precio_pendiente']) && $p['total'] ? ' + a confirmar' : '' ?></b></div>
        </div>
        <footer>
          <form method="post" class="inline"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="pedido_estado"><input type="hidden" name="id" value="<?= e($p['id']) ?>">
            <?php foreach (GJ_ESTADOS as $k => $t): if ($k === $p['estado']) continue; ?><button class="sbtn <?= $k ?>" name="estado" value="<?= $k ?>"><?= e($t) ?></button><?php endforeach; ?>
          </form>
          <form method="post" class="inline note"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="pedido_nota"><input type="hidden" name="id" value="<?= e($p['id']) ?>"><input name="nota" id="nota-<?= e($p['id']) ?>" value="<?= e($p['nota'] ?? '') ?>" placeholder="Nota interna (ej: repartidor, teléfono)" aria-label="Nota interna"><button class="btn ghost sm">Guardar</button></form>
          <form method="post" class="inline" onsubmit="return confirmarForm(this,'¿Eliminar el pedido #<?= e($p['id']) ?>?')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="pedido_borrar"><input type="hidden" name="id" value="<?= e($p['id']) ?>"><button class="icon-btn" title="Eliminar" aria-label="Eliminar pedido"><?= icon('<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>', 16) ?></button></form>
        </footer>
      </article>
    <?php endforeach; ?>
    </div>
    <?php if ($totalP > 1): ?><nav class="pager"><?php for ($i = 1; $i <= $totalP; $i++): ?><a class="<?= $i === $pag ? 'on' : '' ?>" href="?<?= e(http_build_query(['s' => 'pedidos', 'f' => $f, 'q' => $_GET['q'] ?? '', 'p' => $i])) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
    <?php endif; ?>
  </section>
<?php break; case 'precios': ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="precios">
    <div class="card-h"><h2>Precios</h2><span class="pill <?= !empty($c['precios']['descuento']) ? 'on' : 'off' ?>"><?= !empty($c['precios']['descuento']) ? 'Descuentos activos' : 'Descuentos apagados' ?></span></div>
    <div class="dsw">
      <label class="switch"><input type="checkbox" name="descuento" id="descuento" <?= !empty($c['precios']['descuento']) ? 'checked' : '' ?>><span></span><b>Descuentos QR (interruptor general)</b></label>
      <p class="muted small">Apagado: ningún cilindro muestra descuento. Encendido: solo los cilindros con su interruptor “Descuento QR” activo muestran el precio QR (y el normal tachado).</p>
    </div>
    <p class="muted">Escribe solo números (ej: 21000). Cada cilindro tiene precio <b>normal</b> y precio <b>con descuento QR</b>, a domicilio y en el local. Los cambios se ven al instante en la página, la portada y el asistente.</p>
    <div class="pcards">
      <?php foreach (GJ_KG as $kg): $it = $c['precios']['items'][$kg]; ?>
      <div class="pc<?= empty($it['qr_activo']) ? ' sinqr' : '' ?>">
        <div class="pc-h"><b><?= $kg ?> kg</b><label class="switch sm"><input type="checkbox" name="qra[<?= $kg ?>]" id="qra-<?= $kg ?>" <?= !empty($it['qr_activo']) ? 'checked' : '' ?> onchange="this.closest('.pc').classList.toggle('sinqr',!this.checked)"><span></span><b>Descuento QR</b></label><label class="radio"><input type="radio" name="mas_pedido" id="mp-<?= $kg ?>" value="<?= $kg ?>" <?= $kg === $c['precios']['mas_pedido'] ? 'checked' : '' ?>><span>Más pedido</span></label></div>
        <div class="pc-g">
        <?php foreach ([['A domicilio', 'dom', 'domicilio'], ['Retiro en local', 'loc', 'local']] as [$tit, $nm, $key]): ?>
          <fieldset class="pc-box"><legend><?= e($tit) ?></legend>
            <label class="pf"><span>Normal</span><span class="money"><span>$</span><input inputmode="numeric" name="<?= $nm ?>[<?= $kg ?>]" id="<?= $nm ?>-<?= $kg ?>" value="<?= e($fmtN($it[$key] ?? null)) ?>" placeholder="—"></span></label>
            <label class="pf qr"><span>Con descuento QR</span><span class="money qr"><span>$</span><input inputmode="numeric" name="<?= $nm ?>q[<?= $kg ?>]" id="<?= $nm ?>q-<?= $kg ?>" value="<?= e($fmtN($it[$key . '_qr'] ?? null)) ?>" placeholder="—"></span></label>
          </fieldset>
        <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="pejemplo">
      <small>Así se ve en la página</small>
      <div class="pe-card"><span class="pe-kg">11 kg</span><b>$21.000</b><span class="pe-qr"><?= e($c['precios']['texto_qr']) ?></span><span class="pe-n">Precio normal <s>$23.000</s></span></div>
      <p class="muted small">El precio <b>con descuento QR</b> se muestra grande. El <b>normal</b> aparece tachado debajo, solo si es mayor. Si dejas el precio QR vacío, se muestra solo el normal. Si dejas los dos vacíos, aparece “Consultar”.</p>
    </div>
    <?= campo('Texto del descuento', 'texto_qr', $c['precios']['texto_qr'], 'maxlength="60"', 'Aparece bajo cada precio con descuento y en el asistente. Ej: con el uso de descuento QR') ?>
    <?= campo('Nota bajo la tabla', 'nota', $c['precios']['nota'], 'maxlength="200"') ?>
    <div class="actions"><button class="btn" type="submit">Guardar precios</button></div>
  </form>
<?php break; case 'contacto': ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="contacto">
    <div class="card-h"><h2>Teléfonos</h2></div>
    <div class="cols">
      <?= campo('Teléfono de pedidos', 'telefono', $c['contacto']['telefono'], 'required maxlength="30" inputmode="tel"', 'Se muestra en toda la página y en el botón Llamar.') ?>
      <?= campo('WhatsApp', 'whatsapp', $c['contacto']['whatsapp'], 'maxlength="30" inputmode="tel"', 'Si lo dejas vacío se usa el teléfono de pedidos. Con código de país: +56 9 ...') ?>
      <?= campo('Fono de emergencia', 'emergencia', $c['contacto']['emergencia'], 'maxlength="30"', 'Aparece en Seguridad y en el pie de página.') ?>
    </div>
    <div class="card-h" style="margin-top:12px"><h2>Otros números</h2></div>
    <p class="muted small">Celulares o teléfonos fijos adicionales. Aparecen en la tarjeta del local y en el pie de página, y al tocarlos se abre la llamada. Deja la fila vacía para no usarla.</p>
    <div class="extras">
      <div class="ex-h"><span>Nombre</span><span>Número</span><span>Tipo</span><span>WhatsApp</span></div>
      <?php $exs = array_values($c['contacto']['extras'] ?? []); for ($i = 0; $i < max(6, count($exs) + 2); $i++): $x = $exs[$i] ?? ['etiqueta' => '', 'numero' => '', 'tipo' => 'celular', 'wa' => false]; ?>
      <div class="ex-r">
        <input name="ex_et[<?= $i ?>]" id="ex_et-<?= $i ?>" value="<?= e($x['etiqueta']) ?>" maxlength="30" placeholder="Ej: Local, Reparto, Oficina" aria-label="Nombre del número <?= $i + 1 ?>">
        <input name="ex_num[<?= $i ?>]" id="ex_num-<?= $i ?>" value="<?= e($x['numero']) ?>" maxlength="30" inputmode="tel" placeholder="+56 9 1234 5678 o 2 2345 6789" aria-label="Número <?= $i + 1 ?>">
        <select name="ex_tipo[<?= $i ?>]" id="ex_tipo-<?= $i ?>" aria-label="Tipo del número <?= $i + 1 ?>"><option value="celular" <?= ($x['tipo'] ?? '') !== 'fijo' ? 'selected' : '' ?>>Celular</option><option value="fijo" <?= ($x['tipo'] ?? '') === 'fijo' ? 'selected' : '' ?>>Fijo</option></select>
        <label class="check sm"><input type="checkbox" name="ex_wa[<?= $i ?>]" id="ex_wa-<?= $i ?>" <?= !empty($x['wa']) ? 'checked' : '' ?>><span>Sí</span></label>
      </div>
      <?php endfor; ?>
    </div>
    <div class="actions"><button class="btn" type="submit">Guardar contacto</button></div>
  </form>
<?php break; case 'locales': $L = $c['local']; $L2 = $c['local2']; $H = $c['horario']; ?>
  <form class="stack" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="locales">
    <section class="card"><div class="card-h"><h2>Local principal</h2><a href="<?= e(gj_maps_url($L['direccion'], $L['comuna'])) ?>" target="_blank" rel="noopener">Ver en Google Maps →</a></div>
      <div class="cols">
        <?= campo('Nombre', 'nombre', $L['nombre'], 'maxlength="60"') ?>
        <?= campo('Dirección', 'direccion', $L['direccion'], 'required maxlength="120"', 'Calle y número. Se usa para el mapa y el botón “Cómo llegar”.') ?>
        <?= campo('Comuna', 'comuna', $L['comuna'], 'maxlength="60"', 'Ayuda a que Google Maps marque el lugar exacto.') ?>
      </div>
    </section>
    <section class="card"><div class="card-h"><h2>Horario de atención</h2></div>
      <div class="cols">
        <?= campo('Días (semana)', 'h_sd', $H['semana_dias'], 'maxlength="40"') ?><?= campo('Horas', 'h_sh', $H['semana_horas'], 'maxlength="40"', 'Ej: 9:00 a 19:30') ?>
        <?= campo('Días (fin de semana)', 'h_dd', $H['domingo_dias'], 'maxlength="40"') ?><?= campo('Horas', 'h_dh', $H['domingo_horas'], 'maxlength="40"', 'Ej: 10:00 a 15:00 o Cerrado') ?>
      </div>
      <p class="muted small">Escribe las horas como <b>9:00 a 19:30</b>. Así la página muestra sola “Abierto ahora” o “Cerrado · abrimos mañana a las 9:00”, y el asistente avisa si piden fuera de horario. El primer horario es de lunes a sábado; el segundo, de domingos y feriados.</p>
      <label class="f"><span>Feriados (usan el horario de domingo)</span><textarea name="feriados" id="feriados" rows="4" placeholder="18-09-2027&#10;19-09-2027"><?= e(implode("\n", array_map(fn($d) => date('d-m-Y', strtotime($d)), $H['feriados'] ?? []))) ?></textarea><small>Una fecha por línea, por ejemplo 25-12-2026.</small></label>
    </section>
    <section class="card"><div class="card-h"><h2>Segundo local</h2></div>
      <label class="switch"><input type="checkbox" name="l2_activo" id="l2_activo" <?= $L2['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar el segundo local con su dirección</b></label>
      <p class="muted small">Si está apagado, la página muestra la tarjeta “Próximamente” con los textos de abajo.</p>
      <div class="cols">
        <?= campo('Nombre', 'l2_nombre', $L2['nombre'], 'maxlength="60"') ?><?= campo('Dirección', 'l2_direccion', $L2['direccion'], 'maxlength="120"') ?><?= campo('Comuna', 'l2_comuna', $L2['comuna'], 'maxlength="60"') ?>
        <?= campo('Título “Próximamente”', 'l2_titulo', $L2['titulo_pronto'], 'maxlength="80"') ?><?= campo('Texto “Próximamente”', 'l2_texto', $L2['texto_pronto'], 'maxlength="240"') ?>
      </div>
    </section>
    <div class="actions"><button class="btn" type="submit">Guardar locales y horario</button></div>
  </form>
<?php break; case 'reparto': $R = $c['reparto']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="reparto">
    <div class="card-h"><h2>Zona de reparto</h2></div>
    <div class="cols">
      <?= campo('Título', 'titulo', $R['titulo'], 'maxlength="90"') ?><?= campo('Parte destacada en azul (opcional)', 'destacado', $R['destacado'], 'maxlength="60"') ?>
      <?= campo('Texto', 'texto', $R['texto'], 'maxlength="240"') ?><?= campo('Resumen corto', 'resumen', $R['resumen'], 'maxlength="90"', 'Se usa en la franja de la portada y en la nota de precios.') ?>
    </div>
    <label class="f"><span>Comunas que aparecen en el asistente</span><textarea name="comunas" id="comunas" rows="8"><?= e(implode("\n", $R['comunas'])) ?></textarea><small>Una por línea. El cliente elige su comuna de esta lista al pedir a domicilio (siempre puede elegir “Otra comuna”).</small></label>
    <div class="actions"><button class="btn" type="submit">Guardar reparto</button></div>
  </form>
<?php break; case 'pagos': $P = $c['pagos']; $T = $P['transferencia']; ?>
  <form class="stack" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="pagos">
    <section class="card"><div class="card-h"><h2>Medios de pago aceptados</h2></div>
      <div class="checks"><?php foreach (['Efectivo', 'Débito', 'Crédito', 'Transferencia'] as $m): ?><label class="check"><input type="checkbox" name="medios[]" id="m-<?= e($m) ?>" value="<?= e($m) ?>" <?= in_array($m, $P['medios'], true) ? 'checked' : '' ?>><span><?= e($m) ?></span></label><?php endforeach; ?></div>
      <p class="muted small">Son las opciones que ve el cliente en el asistente.</p>
    </section>
    <section class="card"><div class="card-h"><h2>Datos de transferencia</h2></div>
      <label class="switch"><input type="checkbox" name="t_activo" id="t_activo" <?= $T['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar estos datos cuando el cliente elige “Transferencia”</b></label>
      <div class="cols">
        <?= campo('Banco', 't_banco', $T['banco'], 'maxlength="60"') ?><?= campo('Tipo de cuenta', 't_tipo', $T['tipo'], 'maxlength="40"', 'Ej: Cuenta Vista, Cuenta Corriente') ?>
        <?= campo('Número de cuenta', 't_numero', $T['numero'], 'maxlength="40"') ?><?= campo('Titular', 't_titular', $T['titular'], 'maxlength="80"') ?>
        <?= campo('RUT', 't_rut', $T['rut'], 'maxlength="20"') ?><?= campo('Correo para el comprobante', 't_email', $T['email'], 'maxlength="80"', '', 'email') ?>
      </div>
    </section>
    <div class="actions"><button class="btn" type="submit">Guardar medios de pago</button></div>
  </form>
<?php break; case 'redes': $Rd = $c['redes']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="redes">
    <div class="card-h"><h2>Redes sociales</h2></div>
    <p class="muted">Pega el link completo de cada cuenta. Solo aparecen en el pie de página las que tengan link; si no hay ninguna, se muestra “Pronto en redes sociales”.</p>
    <div class="cols">
      <?= campo('Facebook', 'facebook', $Rd['facebook'], 'maxlength="200" placeholder="https://facebook.com/gasjr"', '', 'url') ?>
      <?= campo('Instagram', 'instagram', $Rd['instagram'], 'maxlength="200" placeholder="https://instagram.com/gasjr"', '', 'url') ?>
      <?= campo('TikTok', 'tiktok', $Rd['tiktok'], 'maxlength="200" placeholder="https://tiktok.com/@gasjr"', '', 'url') ?>
    </div>
    <div class="actions"><button class="btn" type="submit">Guardar redes</button></div>
  </form>
<?php break; case 'aviso': $A = $c['aviso']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="aviso">
    <div class="card-h"><h2>Aviso en la parte superior de la página</h2></div>
    <p class="muted">Útil para feriados, cortes de stock o promociones del día.</p>
    <label class="switch"><input type="checkbox" name="activo" id="activo" <?= $A['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar aviso</b></label>
    <?= campo('Texto del aviso', 'texto', $A['texto'], 'maxlength="200" placeholder="Ej: Este 18 de septiembre atendemos de 10:00 a 14:00"') ?>
    <div class="checks"><?php foreach (['info' => 'Azul (información)', 'ok' => 'Verde (promoción)', 'alerta' => 'Rojo (importante)'] as $k => $t): ?><label class="check"><input type="radio" name="tipo" id="tipo-<?= $k ?>" value="<?= $k ?>" <?= $A['tipo'] === $k ? 'checked' : '' ?>><span><?= e($t) ?></span></label><?php endforeach; ?></div>
    <div class="preview aviso-<?= e($A['tipo']) ?>" id="avPrev"><?= e($A['texto'] ?: 'Así se verá el aviso') ?></div>
    <div class="actions"><button class="btn" type="submit">Guardar aviso</button></div>
  </form>
<?php break; case 'seo': $S = $c['seo']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="seo">
    <div class="card-h"><h2>Cómo aparece en Google</h2></div>
    <?= campo('Título', 'titulo', $S['titulo'], 'maxlength="70"', 'Máximo 60–70 caracteres.') ?>
    <label class="f"><span>Descripción</span><textarea name="descripcion" id="descripcion" rows="3" maxlength="170"><?= e($S['descripcion']) ?></textarea><small>Máximo 160 caracteres. Es el texto bajo el título en Google y al compartir el link.</small></label>
    <div class="gprev"><small>Vista previa</small><b><?= e($S['titulo']) ?></b><span><?= e($S['descripcion']) ?></span></div>
    <div class="card-h" style="margin-top:28px"><h2>Ajustes</h2></div>
    <label class="switch"><input type="checkbox" name="registrar" id="registrar" <?= $c['pedidos']['registrar'] ? 'checked' : '' ?>><span></span><b>Guardar en el panel los pedidos hechos con el asistente</b></label>
    <label class="f" style="max-width:340px"><span>Borrar pedidos automáticamente después de</span><select name="meses" id="meses"><?php foreach ([3, 6, 12, 24] as $m): ?><option value="<?= $m ?>" <?= (int)$c['pedidos']['meses_guardado'] === $m ? 'selected' : '' ?>><?= $m ?> meses</option><?php endforeach; ?></select><small>Aparece en la política de privacidad. 12 meses es lo recomendado.</small></label>
    <div class="actions"><button class="btn" type="submit">Guardar</button></div>
  </form>
<?php break; case 'usuarios': ?>
  <div class="grid2">
    <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="clave">
      <div class="card-h"><h2>Cambiar mi contraseña</h2></div>
      <?= campo('Contraseña actual', 'actual', '', 'required autocomplete="current-password"', '', 'password') ?>
      <?= campo('Nueva contraseña', 'nueva', '', 'required minlength="8" autocomplete="new-password"', 'Mínimo 8 caracteres.', 'password') ?>
      <?= campo('Repetir nueva contraseña', 'repetir', '', 'required minlength="8" autocomplete="new-password"', '', 'password') ?>
      <div class="actions"><button class="btn" type="submit">Cambiar contraseña</button></div>
    </form>
    <section class="card">
      <div class="card-h"><h2>Usuarios con acceso</h2></div>
      <ul class="users"><?php foreach ($users as $un => $u): ?>
        <li><div><b><?= e($u['nombre']) ?></b><small><?= e($un) ?> · <?= $u['rol'] === 'admin' ? 'Administrador' : 'Personal' ?></small></div>
        <?php if ($un !== $yo['usuario'] && $yo['rol'] === 'admin'): ?><form method="post" onsubmit="return confirmarForm(this,'¿Eliminar al usuario <?= e($un) ?>?')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="usuario_borrar"><input type="hidden" name="u" value="<?= e($un) ?>"><button class="icon-btn" aria-label="Eliminar usuario"><?= icon('<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>', 16) ?></button></form><?php endif; ?></li>
      <?php endforeach; ?></ul>
      <?php if ($yo['rol'] === 'admin'): ?>
      <form method="post" class="newuser"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="usuario_nuevo">
        <h3>Agregar usuario</h3>
        <div class="cols"><?= campo('Nombre', 'nombre', '', 'maxlength="60"') ?><?= campo('Usuario', 'u', '', 'required maxlength="30" autocomplete="off"') ?><?= campo('Contraseña', 'clave', '', 'required minlength="8" autocomplete="new-password"', '', 'password') ?>
        <label class="f"><span>Rol</span><select name="rol" id="rol"><option value="personal">Personal (pedidos y contenido)</option><option value="admin">Administrador (también usuarios)</option></select></label></div>
        <div class="actions"><button class="btn" type="submit">Crear usuario</button></div>
      </form>
      <?php endif; ?>
    </section>
  </div>
<?php break; case 'respaldos': $bk = gj_backups(); ?>
  <div class="grid2">
    <section class="card">
      <div class="card-h"><h2>Respaldos automáticos</h2></div>
      <p class="muted small">Cada vez que guardas algo se crea una copia de la configuración anterior (se guardan las últimas 40). Están en <code><?= e(GASJR_DATA) ?>/respaldos</code>, fuera de public_html.</p>
      <?php if (!$bk): ?><p class="empty">Todavía no hay respaldos.</p><?php else: ?><ul class="users"><?php foreach (array_slice($bk, 0, 20) as $f): $n = basename($f); preg_match('/config-(\d{8})-(\d{6})/', $n, $m); ?>
        <li><div><b><?= e(DateTime::createFromFormat('Ymd His', $m[1] . ' ' . $m[2])->format('d/m/Y H:i:s')) ?></b><small><?= e($n) ?></small></div>
        <form method="post" onsubmit="return confirmarForm(this,'¿Volver a la configuración de esta fecha? Los cambios actuales quedan respaldados.')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="restaurar"><input type="hidden" name="archivo" value="<?= e($n) ?>"><button class="btn ghost sm">Restaurar</button></form></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card">
      <div class="card-h"><h2>Registro de actividad</h2></div>
      <?php $log = gj_read_log(40); if (!$log): ?><p class="empty">Sin actividad.</p><?php else: ?><ul class="log"><?php foreach ($log as $l): ?><li><b><?= e($l['u']) ?></b> <?= e($l['a']) ?><small><?= e(date('d/m/Y H:i', strtotime($l['t']))) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
<?php break; case 'fotos': ?>
  <section class="card">
    <div class="card-h"><h2>Fotos de la página</h2></div>
    <p class="muted">Sube fotos propias para reemplazar las imágenes actuales. Se ajustan solas de tamaño y se guardan fuera de public_html, así que no se pierden al actualizar desde GitHub. Formatos: JPG, PNG o WebP de hasta 8 MB.</p>
    <div class="fotos">
    <?php foreach (GJ_FOTOS as $slot => $titulo):
      $url = gj_foto_url($c, $slot);
      $esCil = str_starts_with($slot, 'cil');
      $def = ['reparto' => '../img/gasco-reparto.webp', 'camion' => '../img/gasco-camion.webp', 'gasco_logo' => '../img/gasco-logo.webp'];
      $prev = $url ? '../' . $url : ($esCil ? '../img/cil-' . substr($slot, 3) . '.webp' : ($def[$slot] ?? null));
      $ayuda = $esCil ? 'De frente, con fondo blanco o transparente y el cilindro completo.' : ['local' => 'Fachada del local con el letrero, foto horizontal.', 'local2' => 'Se muestra cuando el segundo local está activo.', 'reparto' => 'Foto vertical del repartidor. Es la primera foto de la página.', 'camion' => 'Foto horizontal del camión. Se muestra en la sección Reparto.', 'gasco_logo' => 'Logo oficial de Gasco (PNG con fondo transparente o blanco).'][$slot] ?? ''; ?>
      <article class="foto">
        <div class="fprev <?= ($esCil || $slot === 'gasco_logo') ? 'cil' : '' ?>"><?php if ($prev): ?><img src="<?= e($prev) ?>" alt="<?= e($titulo) ?>" loading="lazy"><?php else: ?><span>Sin foto</span><?php endif; ?></div>
        <div class="finfo"><b><?= e($titulo) ?></b><small><?= $url ? 'Foto propia · subida el ' . e(date('d/m/Y', (int)$c['fotos'][$slot]['v'])) : (($esCil || isset($def[$slot])) ? 'Usando la imagen original' : 'Sin foto (no se muestra)') ?></small><small class="muted"><?= e($ayuda) ?></small></div>
        <form method="post" enctype="multipart/form-data" class="fup"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="foto_subir"><input type="hidden" name="slot" value="<?= e($slot) ?>">
          <label class="btn ghost sm filebtn"><input type="file" name="foto" id="foto-<?= e($slot) ?>" accept="image/jpeg,image/png,image/webp" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"><?= $url ? 'Cambiar foto' : 'Subir foto' ?></label>
        </form>
        <?php if ($url): ?><form method="post" onsubmit="return confirmarForm(this,'¿Quitar esta foto?')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="foto_borrar"><input type="hidden" name="slot" value="<?= e($slot) ?>"><button class="linkbtn">Quitar</button></form><?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
<?php break; case 'reportes':
  $todos = gj_pedidos();
  $per = $_GET['r'] ?? '30';
  $hoyD = new DateTimeImmutable('today');
  [$desde, $hasta, $etq] = match ($per) {
      '7'      => [$hoyD->modify('-6 days'), $hoyD, 'Últimos 7 días'],
      'mes'    => [$hoyD->modify('first day of this month'), $hoyD, 'Este mes'],
      'mesant' => [$hoyD->modify('first day of last month'), $hoyD->modify('last day of last month'), 'Mes pasado'],
      'anio'   => [$hoyD->modify('first day of january this year'), $hoyD, 'Este año'],
      default  => [$hoyD->modify('-29 days'), $hoyD, 'Últimos 30 días'],
  };
  $d0 = $desde->format('Y-m-d'); $d1 = $hasta->format('Y-m-d') . ' 23:59:59';
  $enPer = array_values(array_filter($todos, fn($p) => $p['fecha'] >= $d0 && $p['fecha'] <= $d1));
  $validos = array_values(array_filter($enPer, fn($p) => $p['estado'] !== 'cancelado'));
  $cancel = count($enPer) - count($validos);
  $entreg = count(array_filter($enPer, fn($p) => $p['estado'] === 'entregado'));
  $venta = array_sum(array_column($validos, 'total'));
  $porKg = array_fill_keys(GJ_KG, 0); foreach ($validos as $p) foreach ($p['items'] as $k => $q) $porKg[(string)$k] = ($porKg[(string)$k] ?? 0) + $q;
  $cil = array_sum($porKg);
  $conTotal = array_filter($validos, fn($p) => $p['total'] > 0);
  $ticket = $conTotal ? (int)round(array_sum(array_column($conTotal, 'total')) / count($conTotal)) : 0;
  // Serie: por día (o por mes si es el año)
  $serie = [];
  if ($per === 'anio') { for ($m = 1; $m <= (int)$hasta->format('n'); $m++) $serie[sprintf('%s-%02d', $hasta->format('Y'), $m)] = ['n' => 0, 'v' => 0]; $clave = fn($f) => substr($f, 0, 7); }
  else { for ($d = $desde; $d <= $hasta; $d = $d->modify('+1 day')) $serie[$d->format('Y-m-d')] = ['n' => 0, 'v' => 0]; $clave = fn($f) => substr($f, 0, 10); }
  foreach ($validos as $p) { $k = $clave($p['fecha']); if (isset($serie[$k])) { $serie[$k]['n']++; $serie[$k]['v'] += $p['total']; } }
  $maxN = max(1, ...array_column($serie, 'n'));
  $cuenta = function (array $l, callable $fn): array { $o = []; foreach ($l as $p) { $k = $fn($p); if ($k === '' || $k === null) continue; $o[$k] = ($o[$k] ?? 0) + 1; } arsort($o); return $o; };
  $comunas = array_slice($cuenta(array_filter($validos, fn($p) => $p['modo'] === 'domicilio'), fn($p) => $p['comuna'] ?: 'Sin comuna'), 0, 8, true);
  $pagos = $cuenta($validos, fn($p) => $p['pago'] ?: 'Sin dato');
  $modos = $cuenta($validos, fn($p) => $p['modo'] === 'local' ? 'Retiro en local' : 'A domicilio');
  $horas = array_fill(0, 24, 0); foreach ($validos as $p) $horas[(int)substr($p['fecha'], 11, 2)]++;
  $maxH = max(1, ...$horas);
  $barras = function (array $datos, string $suf = '') { $mx = max(1, ...array_values($datos ?: [0])); $tot = max(1, array_sum($datos));
      $h = '<ul class="hbars">'; foreach ($datos as $k => $v) $h .= '<li><span class="hl">' . e($k) . '</span><span class="hb"><i style="width:' . round($v / $mx * 100, 1) . '%"></i></span><span class="hv">' . $v . $suf . ' <small>' . round($v / $tot * 100) . '%</small></span></li>';
      return $h . '</ul>'; };
  $mesesN = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic']; ?>
  <div class="chips per"><?php foreach (['7' => '7 días', '30' => '30 días', 'mes' => 'Este mes', 'mesant' => 'Mes pasado', 'anio' => 'Este año'] as $k => $t): ?><a class="<?= $per === (string)$k || ($k === '30' && !in_array($per, ['7', 'mes', 'mesant', 'anio'], true)) ? 'on' : '' ?>" href="?s=reportes&r=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?></div>
  <section class="kpis">
    <div class="kpi hot"><small>Venta estimada</small><b><?= e(gj_clp($venta)) ?></b><span><?= e($etq) ?></span></div>
    <div class="kpi"><small>Pedidos</small><b><?= count($validos) ?></b><span><?= $entreg ?> entregados · <?= $cancel ?> cancelados</span></div>
    <div class="kpi"><small>Cilindros</small><b><?= $cil ?></b><span><?= $d0 === $hasta->format('Y-m-d') ? 'hoy' : e($desde->format('d/m') . ' al ' . $hasta->format('d/m')) ?></span></div>
    <div class="kpi"><small>Ticket promedio</small><b><?= e(gj_clp($ticket)) ?></b><span>por pedido</span></div>
  </section>
  <?php if (!$enPer): ?><section class="card"><p class="empty">No hay pedidos en este periodo. Los reportes se arman con los pedidos que llegan desde el asistente de la página.</p></section><?php else: ?>
  <section class="card">
    <div class="card-h"><h2><?= $per === 'anio' ? 'Pedidos por mes' : 'Pedidos por día' ?></h2><span class="muted small">Sin cancelados</span></div>
    <div class="vbars" role="img" aria-label="Pedidos por <?= $per === 'anio' ? 'mes' : 'día' ?>">
      <?php $i = 0; $tot = count($serie); foreach ($serie as $k => $v): $i++;
        $lbl = $per === 'anio' ? $mesesN[(int)substr($k, 5, 2)] : (int)substr($k, 8, 2);
        $show = $per === 'anio' || $tot <= 10 || $i === 1 || $i === $tot || $i % 5 === 0; ?>
        <div class="vb" title="<?= e(($per === 'anio' ? $k : date('d/m', strtotime($k))) . ': ' . $v['n'] . ' pedidos · ' . gj_clp($v['v'])) ?>"><span class="vn"><?= $v['n'] ?: '' ?></span><i style="height:<?= round($v['n'] / $maxN * 100, 1) ?>%"></i><small><?= $show ? e((string)$lbl) : '' ?></small></div>
      <?php endforeach; ?>
    </div>
  </section>
  <div class="grid2">
    <section class="card"><div class="card-h"><h2>Cilindros vendidos</h2></div><?= $barras(array_combine(array_map(fn($k) => "$k kg", array_keys($porKg)), array_values($porKg)), ' u.') ?></section>
    <section class="card"><div class="card-h"><h2>Comunas con más pedidos</h2></div><?= $comunas ? $barras($comunas) : '<p class="empty">Sin pedidos a domicilio.</p>' ?></section>
    <section class="card"><div class="card-h"><h2>Medios de pago</h2></div><?= $barras($pagos) ?></section>
    <section class="card"><div class="card-h"><h2>Domicilio o local</h2></div><?= $barras($modos) ?></section>
  </div>
  <section class="card" style="margin-top:20px">
    <div class="card-h"><h2>Horas con más pedidos</h2><span class="muted small">Útil para organizar el reparto</span></div>
    <div class="vbars hrs" role="img" aria-label="Pedidos por hora del día">
      <?php foreach ($horas as $hh => $n): ?><div class="vb" title="<?= $hh ?>:00 – <?= $hh ?>:59 · <?= $n ?> pedidos"><span class="vn"><?= $n ?: '' ?></span><i style="height:<?= round($n / $maxH * 100, 1) ?>%"></i><small><?= $hh % 3 === 0 ? $hh . 'h' : '' ?></small></div><?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
<?php break; endswitch; ?>
</main>
<div class="scrim" onclick="document.body.classList.remove('open')"></div>
<?php endif; ?>
<div class="confirm" id="confirm" hidden><div class="confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="confirmTxt"><p id="confirmTxt"></p><div><button class="btn ghost" type="button" id="cNo">Cancelar</button><button class="btn danger" type="button" id="cSi">Sí, continuar</button></div></div></div>
<script>
let pendiente = null;
function confirmarForm(form, txt){
  if (form.dataset.ok) return true;
  pendiente = form; document.getElementById('confirmTxt').textContent = txt;
  const d = document.getElementById('confirm'); d.hidden = false; document.getElementById('cNo').focus();
  return false;
}
document.getElementById('cNo').onclick = () => { document.getElementById('confirm').hidden = true; pendiente = null; };
document.getElementById('cSi').onclick = () => { if (pendiente) { pendiente.dataset.ok = 1; pendiente.requestSubmit ? pendiente.requestSubmit() : pendiente.submit(); } };
document.addEventListener('keydown', e => { if (e.key === 'Escape') { document.getElementById('confirm').hidden = true; document.body.classList.remove('open'); } });
document.querySelectorAll('.money input').forEach(i => i.addEventListener('input', () => {
  const d = i.value.replace(/\D/g, ''); i.value = d ? Number(d).toLocaleString('es-CL') : '';
}));
const av = document.getElementById('avPrev');
if (av) {
  const t = document.getElementById('f-texto');
  const sync = () => { const k = (document.querySelector('[name=tipo]:checked') || {}).value || 'info'; av.className = 'preview aviso-' + k; av.textContent = t.value || 'Así se verá el aviso'; };
  t.addEventListener('input', sync); document.querySelectorAll('[name=tipo]').forEach(r => r.addEventListener('change', sync));
}
document.querySelectorAll('.msg.ok').forEach(m => setTimeout(() => m.classList.add('fade'), 4000));
</script>
</body>
</html>
