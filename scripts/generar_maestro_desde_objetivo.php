#!/usr/bin/env php
<?php
/**
 * Genera catalogo_IMPROGYP_maestro.csv desde catalogo_IMPROGYP_objetivo.json
 *
 * Uso:
 *   php scripts/generar_maestro_desde_objetivo.php [ruta.json] [ruta_salida.csv]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('IMPROGYP_ROOT', dirname(__DIR__));
require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_maestro.php';

$jsonIn = $argv[1] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_objetivo.json';
$csvOut = $argv[2] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_maestro.csv';

$result = improgyp_objetivo_json_a_maestro_csv($jsonIn, $csvOut);
if (!$result['ok']) {
    fwrite(STDERR, $result['message'] . "\n");
    exit(1);
}
echo $result['message'] . ": {$result['rows']} filas → $csvOut\n";