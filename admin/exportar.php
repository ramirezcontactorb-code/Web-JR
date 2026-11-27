<?php
/** Descarga los pedidos en CSV (se abre en Excel). */
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';
$yo = gj_user();
if (!$yo) { header('Location: ./'); exit; }
gj_log($yo['usuario'], 'Descargó pedidos (CSV)');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pedidos-gasjr-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea tildes
$cell = fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v; // evita fórmulas
fputcsv($out, ['N°', 'Fecha', 'Estado', 'Entrega', '5 kg', '11 kg', '15 kg', '45 kg', 'Comuna', 'Dirección / Local', 'Pago', 'Cliente', 'Total estimado', 'Nota'], ';');
foreach (array_reverse(gj_pedidos()) as $p) {
    fputcsv($out, array_map($cell, [
        $p['id'], $p['fecha'], GJ_ESTADOS[$p['estado']] ?? $p['estado'], $p['modo'] === 'local' ? 'Retiro en local' : 'Domicilio',
        $p['items']['5'] ?? 0, $p['items']['11'] ?? 0, $p['items']['15'] ?? 0, $p['items']['45'] ?? 0,
        $p['comuna'], $p['modo'] === 'local' ? $p['local'] : $p['dir'], $p['pago'], $p['nombre'], $p['total'], $p['nota'] ?? '',
    ]), ';');
}
fclose($out);
