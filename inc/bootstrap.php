<?php
/**
 * Núcleo de Gas JR: configuración, usuarios, sesión, pedidos y respaldos.
 * Los datos viven FUERA de public_html, en la carpeta gasjr-data (hermana de public_html),
 * para que un deploy de GitHub o una reinstalación no borre la configuración del panel.
 */
declare(strict_types=1);

if (!defined('GASJR_DATA')) {
    $envData = getenv('GASJR_DATA');
    define('GASJR_DATA', $envData ? rtrim($envData, '/') : dirname(__DIR__, 2) . '/gasjr-data');
}
const GJ_KG             = ['5', '11', '15', '45'];
const GJ_FOTOS         = [
    'cil5' => 'Cilindro 5 kg', 'cil11' => 'Cilindro 11 kg', 'cil15' => 'Cilindro 15 kg', 'cil45' => 'Cilindro 45 kg',
    'local' => 'Fachada del local principal', 'local2' => 'Fachada del segundo local',
    'reparto' => 'Foto de portada (repartidor)', 'camion' => 'Foto del camión (sección Reparto)', 'gasco_logo' => 'Logo Gasco',
];
const GJ_ESTADOS        = ['nuevo' => 'Nuevo', 'confirmado' => 'Confirmado', 'en_camino' => 'En camino', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];

date_default_timezone_set('America/Santiago');

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function gj_clp($n): string { return '$' . number_format((int)$n, 0, ',', '.'); }

/* ---------- Archivos ---------- */
function gj_ensure_data(): void {
    foreach ([GASJR_DATA, GASJR_DATA . '/respaldos'] as $d) {
        if (!is_dir($d) && !@mkdir($d, 0750, true)) {
            throw new RuntimeException('No se pudo crear la carpeta de datos: ' . $d . '. Créala a mano junto a public_html.');
        }
    }
    if (!is_file(GASJR_DATA . '/.htaccess')) @file_put_contents(GASJR_DATA . '/.htaccess', "Require all denied\n");
}

function gj_write_php(string $file, array $data): void {
    gj_ensure_data();
    $code = "<?php\n// Generado por el panel de Gas JR el " . date('Y-m-d H:i:s') . ". No lo borres.\nreturn " . var_export($data, true) . ";\n";
    $tmp = $file . '.tmp' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $code, LOCK_EX) === false) throw new RuntimeException('No se pudo escribir ' . basename($file));
    @chmod($tmp, 0640);
    if (!rename($tmp, $file)) { @unlink($tmp); throw new RuntimeException('No se pudo guardar ' . basename($file)); }
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
}

function gj_read_php(string $file): array {
    if (!is_file($file)) return [];
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    $d = include $file;
    return is_array($d) ? $d : [];
}

/* ---------- Configuración del sitio ---------- */
function gj_defaults(): array { return require __DIR__ . '/defaults.php'; }

function gj_merge(array $def, array $cur): array {
    foreach ($def as $k => $v) {
        if (!array_key_exists($k, $cur)) $cur[$k] = $v;
        elseif (is_array($v) && is_array($cur[$k]) && $v && !array_is_list($v)) $cur[$k] = gj_merge($v, $cur[$k]);
    }
    return $cur;
}

function gj_config(bool $fresh = false): array {
    static $c = null;
    if ($c !== null && !$fresh) return $c;
    $cur = gj_read_php(GASJR_DATA . '/config.php');
    // Migración: antes cada cilindro tenía un solo precio por entrega (que era el precio con descuento).
    foreach (($cur['precios']['items'] ?? []) as $kg => $it) {
        if (is_array($it) && !array_key_exists('domicilio_qr', $it)) {
            $cur['precios']['items'][$kg] = $it = ['domicilio' => null, 'domicilio_qr' => $it['domicilio'] ?? null, 'local' => null, 'local_qr' => $it['local'] ?? null];
        }
        if (is_array($it) && !array_key_exists('qr_activo', $it)) {
            $cur['precios']['items'][$kg]['qr_activo'] = ($it['domicilio_qr'] ?? null) !== null || ($it['local_qr'] ?? null) !== null;
        }
    }
    return $c = gj_merge(gj_defaults(), $cur);
}

function gj_save_config(array $c, string $quien, string $que): void {
    $f = GASJR_DATA . '/config.php';
    gj_ensure_data();
    if (is_file($f)) {
        @copy($f, GASJR_DATA . '/respaldos/config-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.php');
        gj_prune_backups();
    }
    gj_write_php($f, $c);
    gj_config(true);
    gj_log($quien, $que);
}

function gj_backups(): array {
    $l = glob(GASJR_DATA . '/respaldos/config-*.php') ?: [];
    rsort($l);
    return $l;
}
function gj_prune_backups(int $keep = 40): void { foreach (array_slice(gj_backups(), $keep) as $f) @unlink($f); }

/* ---------- Registro de actividad ---------- */
function gj_log(string $quien, string $que): void {
    gj_ensure_data();
    $line = json_encode(['t' => date('Y-m-d H:i:s'), 'u' => $quien, 'a' => $que, 'ip' => gj_ip()], JSON_UNESCAPED_UNICODE) . "\n";
    @file_put_contents(GASJR_DATA . '/actividad.log', $line, FILE_APPEND | LOCK_EX);
}
function gj_read_log(int $n = 60): array {
    $f = GASJR_DATA . '/actividad.log';
    if (!is_file($f)) return [];
    $lines = array_slice(file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$n);
    return array_reverse(array_filter(array_map(fn($l) => json_decode($l, true), $lines)));
}
function gj_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45); }

/* ---------- Usuarios ---------- */
function gj_users(): array {
    // Los usuarios se crean con instalar.php (no está en GitHub). Aquí nunca hay claves por defecto.
    return gj_read_php(GASJR_DATA . '/usuarios.php');
}
function gj_hay_admin(): bool { foreach (gj_users() as $u) if (($u['rol'] ?? '') === 'admin') return true; return false; }
function gj_save_users(array $u): void { gj_write_php(GASJR_DATA . '/usuarios.php', $u); }

/* ---------- Sesión y seguridad ---------- */
function gj_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('gasjr_panel');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
    session_start();
}
function gj_csrf(): string {
    gj_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function gj_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(gj_csrf()) . '">'; }
function gj_check_csrf(): bool { return hash_equals(gj_csrf(), (string)($_POST['csrf'] ?? '')); }

function gj_attempts(): array { return gj_read_php(GASJR_DATA . '/intentos.php'); }
function gj_blocked(): int {
    $a = gj_attempts()[gj_ip()] ?? null;
    if (!$a || $a['n'] < 5) return 0;
    $left = $a['t'] + 900 - time();
    return max(0, $left);
}
function gj_fail(): void {
    $all = gj_attempts(); $ip = gj_ip(); $now = time();
    foreach ($all as $k => $v) if ($v['t'] + 900 < $now) unset($all[$k]);
    $all[$ip] = ['n' => ($all[$ip]['n'] ?? 0) + 1, 't' => $now];
    gj_write_php(GASJR_DATA . '/intentos.php', $all);
}
function gj_clear_fail(): void { $all = gj_attempts(); unset($all[gj_ip()]); gj_write_php(GASJR_DATA . '/intentos.php', $all); }

function gj_login(string $user, string $pass): bool {
    $users = gj_users();
    $u = $users[$user] ?? null;
    if (!$u || !password_verify($pass, $u['hash'])) { gj_fail(); gj_log($user ?: '?', 'Intento de acceso fallido'); return false; }
    gj_clear_fail();
    session_regenerate_id(true);
    $_SESSION['u'] = $user; $_SESSION['t'] = time();
    if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT)) { $users[$user]['hash'] = password_hash($pass, PASSWORD_DEFAULT); gj_save_users($users); }
    gj_log($user, 'Inició sesión');
    return true;
}
function gj_user(): ?array {
    gj_session();
    if (empty($_SESSION['u'])) return null;
    if (time() - (int)($_SESSION['t'] ?? 0) > 7200) { gj_logout(); return null; }
    $_SESSION['t'] = time();
    $u = gj_users()[$_SESSION['u']] ?? null;
    return $u ? $u + ['usuario' => $_SESSION['u']] : null;
}
function gj_logout(): void {
    gj_session(); $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'], '', $p['secure'], $p['httponly']); }
    session_destroy();
}

/* ---------- Pedidos ---------- */
function gj_pedidos_file(): string { return GASJR_DATA . '/pedidos.json'; }
function gj_pedidos(): array {
    $f = gj_pedidos_file();
    if (!is_file($f)) return [];
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : [];
}
/** Modifica la lista de pedidos con bloqueo de archivo para evitar choques. */
function gj_pedidos_update(callable $fn) {
    gj_ensure_data();
    $h = fopen(gj_pedidos_file(), 'c+');
    if (!$h) throw new RuntimeException('No se pudo abrir pedidos.json');
    flock($h, LOCK_EX);
    $raw = stream_get_contents($h);
    $list = json_decode($raw ?: '[]', true) ?: [];
    $res = $fn($list);
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($h); flock($h, LOCK_UN); fclose($h);
    return $res;
}

/* ---------- Horario estructurado ---------- */
/** Convierte "9:00 a 19:30" en [540, 1170] (minutos). "Cerrado" o texto sin horas → null. */
function gj_rango(string $t): ?array {
    if (!preg_match('/(\d{1,2})[:.](\d{2})\s*(?:a|-|–|—|hasta)\s*(\d{1,2})[:.](\d{2})/iu', $t, $m)) return null;
    $a = (int)$m[1] * 60 + (int)$m[2]; $b = (int)$m[3] * 60 + (int)$m[4];
    return ($b > $a && $b <= 1440) ? [$a, $b] : null;
}
function gj_horario_js(array $c): ?array {
    $h = $c['horario']; $sem = gj_rango($h['semana_horas']);
    if (!$sem) return null; // sin un horario legible no se muestra “abierto/cerrado”
    return ['semana' => $sem, 'domingo' => gj_rango($h['domingo_horas']), 'feriados' => array_values($h['feriados'] ?? [])];
}

/* ---------- Fotos ---------- */
function gj_foto_url(array $c, string $slot): ?string {
    $f = $c['fotos'][$slot] ?? null;
    if (!$f || !is_file(GASJR_DATA . '/fotos/' . $f['archivo'])) return null;
    return 'foto.php?f=' . rawurlencode($slot) . '&v=' . (int)$f['v'];
}
function gj_fotos_cilindros(array $c): array {
    $o = [];
    foreach (GJ_KG as $kg) $o[$kg] = gj_foto_url($c, 'cil' . $kg) ?? ('img/cil-' . $kg . '.webp');
    return $o;
}

/* ---------- Precios ---------- */
/** Precio normal y precio QR de un cilindro. 'final' es el que se cobra/estima: QR si los descuentos están activos y hay precio QR. */
function gj_precio_info(array $c, string $kg, string $modo): array {
    $it = $c['precios']['items'][$kg] ?? [];
    $n = $it[$modo] ?? null; $q = $it[$modo . '_qr'] ?? null;
    $desc = !empty($c['precios']['descuento']) && !empty($it['qr_activo']);
    if ($desc && $q !== null) return ['normal' => $n, 'qr' => $q, 'final' => $q];
    return ['normal' => $n ?? $q, 'qr' => null, 'final' => $n ?? $q];
}
function gj_precio(array $c, string $kg, string $modo): ?int { $f = gj_precio_info($c, $kg, $modo)['final']; return $f === null ? null : (int)$f; }

/* ---------- Datos públicos para la página ---------- */
function gj_wa_digits(string $n): string { return preg_replace('/\D/', '', $n); }

function gj_public(array $c): array {
    $p = ['domicilio' => [], 'local' => []];
    $info = ['domicilio' => [], 'local' => []];
    foreach (GJ_KG as $kg) foreach (['domicilio', 'local'] as $m) {
        $i = gj_precio_info($c, $kg, $m); $p[$m][$kg] = $i['final'];
        $info[$m][$kg] = ['n' => $i['normal'], 'q' => $i['qr']];
    }
    $locales = [['n' => $c['local']['nombre'], 'd' => $c['local']['direccion']]];
    if ($c['local2']['activo'] && $c['local2']['direccion']) $locales[] = ['n' => $c['local2']['nombre'], 'd' => $c['local2']['direccion']];
    $t = $c['pagos']['transferencia'];
    return [
        'telefono'  => $c['contacto']['telefono'],
        'whatsapp'  => gj_wa_digits($c['contacto']['whatsapp'] ?: $c['contacto']['telefono']),
        'redes'     => $c['redes'],
        'precios'   => $p,
        'comunas'   => array_values($c['reparto']['comunas']),
        'locales'   => $locales,
        'pagos'     => array_values($c['pagos']['medios']),
        'notas'     => [
            'domicilio' => 'Precio a domicilio en ' . $c['reparto']['resumen'] . '. Pide por WhatsApp, llamada o con el asistente.',
            'local'     => 'Precio especial retirando en nuestro local, ' . $c['local']['direccion'] . '.',
        ],
        'transferencia' => ($t['activo'] && $t['numero']) ? array_intersect_key($t, array_flip(['banco', 'tipo', 'numero', 'titular', 'rut', 'email'])) : null,
        'registrar' => (bool)$c['pedidos']['registrar'],
        'descuento' => !empty($c['precios']['descuento']),
        'pinfo'     => $info,
        'texto_qr'  => $c['precios']['texto_qr'] ?: 'con el uso de descuento QR',
        'horario'   => gj_horario_js($c),
        'fotos'     => gj_fotos_cilindros($c),
    ];
}

function gj_maps_url(string $dir, string $comuna): string {
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($dir . ', ' . ($comuna ?: 'Santiago') . ', Chile'));
}
function gj_maps_embed(string $dir, string $comuna): string {
    return 'https://www.google.com/maps?q=' . rawurlencode(trim($dir . ', ' . ($comuna ?: 'Santiago') . ', Chile')) . '&output=embed';
}

/* ---------- Procesar fotos subidas ---------- */
/** Valida, endereza, achica y guarda la imagen como WebP en gasjr-data/fotos. Devuelve el nombre del archivo. */
function gj_procesar_foto(string $tmp, string $slot): string {
    if (!isset(GJ_FOTOS[$slot])) throw new RuntimeException('Espacio de foto no válido.');
    $info = @getimagesize($tmp);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipos[$info[2]])) throw new RuntimeException('El archivo debe ser una foto JPG, PNG o WebP.');
    if ($info[0] * $info[1] > 40_000_000) throw new RuntimeException('La foto es demasiado grande.');
    gj_ensure_data();
    $dir = GASJR_DATA . '/fotos';
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('No se pudo crear la carpeta de fotos.');
    foreach (glob($dir . '/' . $slot . '.*') ?: [] as $viejo) @unlink($viejo);

    if (!function_exists('imagecreatetruecolor')) { // sin GD: se guarda tal cual
        $nombre = $slot . '.' . $tipos[$info[2]];
        if (!move_uploaded_file($tmp, $dir . '/' . $nombre) && !copy($tmp, $dir . '/' . $nombre)) throw new RuntimeException('No se pudo guardar la foto.');
        return $nombre;
    }
    $img = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp), IMAGETYPE_PNG => @imagecreatefrompng($tmp), IMAGETYPE_WEBP => @imagecreatefromwebp($tmp) };
    if (!$img) throw new RuntimeException('No se pudo leer la foto.');
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { // fotos de celular giradas
        $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
        if ($o === 3) $img = imagerotate($img, 180, 0); elseif ($o === 6) $img = imagerotate($img, -90, 0); elseif ($o === 8) $img = imagerotate($img, 90, 0);
    }
    $w = imagesx($img); $h = imagesy($img);
    $esCil = str_starts_with($slot, 'cil') || $slot === 'gasco_logo';
    $max = $esCil ? 700 : 1600; // alto máximo para cilindros, ancho máximo para locales
    $k = $esCil ? min(1, $max / $h) : min(1, $max / $w);
    $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($h * $k));
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false); imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (function_exists('imagewebp')) { $nombre = $slot . '.webp'; $ok = imagewebp($out, $dir . '/' . $nombre, 82); }
    else { $nombre = $slot . '.png'; $ok = imagepng($out, $dir . '/' . $nombre, 7); }
    imagedestroy($img); imagedestroy($out);
    if (!$ok) throw new RuntimeException('No se pudo guardar la foto.');
    @chmod($dir . '/' . $nombre, 0640);
    return $nombre;
}


/* ---------- Teléfonos adicionales ---------- */
function gj_tel_href(string $n): string {
    $d = preg_replace('/\D/', '', $n);
    return 'tel:' . (str_starts_with(trim($n), '+') ? '+' : '') . $d;
}
/** Lista HTML de números adicionales (para pie de página y tarjetas de local). */
function gj_extras_html(array $c, string $clase = 'tels'): string {
    $ex = array_filter($c['contacto']['extras'] ?? [], fn($x) => trim($x['numero'] ?? '') !== '');
    if (!$ex) return '';
    $ic = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>';
    $wa = '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>';
    $h = '<ul class="' . e($clase) . '">';
    foreach ($ex as $x) {
        $tipo = ($x['tipo'] ?? '') === 'fijo' ? 'Fijo' : 'Celular';
        $h .= '<li><span class="tl">' . e(($x['etiqueta'] ?? '') ?: $tipo) . '</span><a class="tn" href="' . e(gj_tel_href($x['numero'])) . '">' . $ic . e($x['numero']) . '</a>';
        if (!empty($x['wa']) && $tipo === 'Celular') $h .= '<a class="tw" href="https://wa.me/' . e(gj_wa_digits($x['numero'])) . '" target="_blank" rel="noopener" aria-label="WhatsApp ' . e($x['numero']) . '">' . $wa . '</a>';
        $h .= '</li>';
    }
    return $h . '</ul>';
}
