<?php
/** Entrega las fotos subidas desde el panel (guardadas fuera de public_html, en gasjr-data/fotos). */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$slot = (string)($_GET['f'] ?? '');
$c = gj_config();
$f = $c['fotos'][$slot] ?? null;
if (!isset(GJ_FOTOS[$slot]) || !$f) { http_response_code(404); exit; }
$path = GASJR_DATA . '/fotos/' . basename($f['archivo']);
if (!is_file($path)) { http_response_code(404); exit; }

$tipos = ['webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg'];
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$etag = '"' . md5($path . filemtime($path)) . '"';
header('Content-Type: ' . ($tipos[$ext] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=31536000, immutable');
header('ETag: ' . $etag);
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
header('Content-Length: ' . filesize($path));
readfile($path);
