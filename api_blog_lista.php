<?php
/**
 * Lista de artículos publicados del blog (JSON) — permite hidratar el carrusel del Home en vivo desde Hostinger.
 */
require_once __DIR__ . '/security_headers.php';
require_once __DIR__ . '/lib/origen_publico.php';
improgyp_origen_cors();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/lib/blog_layout_view.php';

$limit = isset($_GET['limit']) ? max(1, min(24, (int) $_GET['limit'])) : (int) blog_home_fetch_limit();
$articulos = [];
try {
    $articulos = blog_fetch_public($limit, false);
} catch (Throwable $e) {
    $articulos = [];
}

echo json_encode([
    'success' => true,
    'articles' => blog_layout_map_articles($articulos, ''),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
