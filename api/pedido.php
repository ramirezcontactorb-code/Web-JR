<?php
/** Recibe los pedidos del asistente de la página y los guarda en gasjr-data/pedidos.json. */
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function salir(int $code, array $body): void { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') salir(405, ['ok' => false, 'error' => 'Método no permitido']);
$c = gj_config();
if (empty($c['pedidos']['registrar'])) salir(200, ['ok' => true, 'registrado' => false]);

$raw = file_get_contents('php://input', false, null, 0, 6000) ?: '';
$in = json_decode($raw, true);
if (!is_array($in)) salir(400, ['ok' => false, 'error' => 'Datos inválidos']);

$txt = fn($v, int $max) => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($v ?? ''))), 0, $max);

$modo = ($in['modo'] ?? '') === 'local' ? 'local' : 'domicilio';
$items = [];
foreach (GJ_KG as $kg) { $q = (int)($in['items'][$kg] ?? 0); if ($q > 0) $items[$kg] = min($q, 20); }
if (!$items) salir(422, ['ok' => false, 'error' => 'Pedido sin cilindros']);

// Total recalculado en el servidor con los precios vigentes
$total = 0; $pend = false;
foreach ($items as $kg => $q) { $p = $c['precios']['items'][$kg][$modo] ?? null; if ($p === null) $pend = true; else $total += $p * $q; }

$pedido = [
    'id'     => date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
    'fecha'  => date('Y-m-d H:i:s'),
    'estado' => 'nuevo',
    'modo'   => $modo,
    'items'  => $items,
    'comuna' => $modo === 'domicilio' ? $txt($in['comuna'] ?? '', 60) : '',
    'dir'    => $modo === 'domicilio' ? $txt($in['dir'] ?? '', 160) : '',
    'local'  => $modo === 'local' ? $txt($in['local'] ?? '', 80) : '',
    'pago'   => $txt($in['pago'] ?? '', 30),
    'nombre' => $txt($in['nombre'] ?? '', 60),
    'total'  => $total,
    'precio_pendiente' => $pend,
    'nota'   => '',
    'ip'     => hash('sha256', gj_ip() . 'gasjr'),
];

try {
    $ok = gj_pedidos_update(function (array &$list) use ($pedido) {
        // Límite anti abuso: máximo 15 pedidos por hora desde un mismo dispositivo
        $hace1h = date('Y-m-d H:i:s', time() - 3600); $n = 0;
        foreach ($list as $p) if (($p['ip'] ?? '') === $pedido['ip'] && $p['fecha'] >= $hace1h) $n++;
        if ($n >= 15) return false;
        $limite = date('Y-m-d H:i:s', strtotime('-' . max(1, (int)($GLOBALS['c']['pedidos']['meses_guardado'] ?? 12)) . ' months'));
        $list = array_values(array_filter($list, fn($p) => ($p['fecha'] ?? '') >= $limite)); // Política de privacidad: se guardan solo por el plazo indicado
        $list[] = $pedido;
        if (count($list) > 3000) $list = array_slice($list, -3000);
        return true;
    });
} catch (Throwable $ex) { salir(500, ['ok' => false, 'error' => 'No se pudo guardar']); }

if (!$ok) salir(429, ['ok' => false, 'error' => 'Demasiados pedidos seguidos']);
salir(201, ['ok' => true, 'id' => $pedido['id']]);
