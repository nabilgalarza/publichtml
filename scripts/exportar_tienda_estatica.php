#!/usr/bin/env php
<?php
/**
 * Genera index.html y productos.html, arma pages_public y
 * publica el worker improgyp con wrangler.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('IMPROGYP_STATIC_EXPORT', true);
ini_set('session.save_path', sys_get_temp_dir());

$root = dirname(__DIR__);
require_once $root . '/lib/estatico_export.php';
chdir($root);

$paginas = [
    'index' => ['index.php', '/', 'index.html'],
    'productos' => ['productos.php', '/productos', 'productos.html'],
];
$una = $argv[1] ?? '';
if ($una !== '' && isset($paginas[$una])) {
    [$php, $uri, $destName] = $paginas[$una];
    $html = improgyp_estatico_render($php, $uri);
    if ($html === '' || !preg_match('#<title>[^<\\s][^<]*</title>#', $html)) {
        fwrite(STDERR, "No se pudo renderizar {$php}\n");
        exit(1);
    }
    $dest = $root . '/' . $destName;
    file_put_contents($dest, $html);
    echo 'Escrito ' . $dest . ' (' . filesize($dest) . " bytes)\n";
    exit(0);
}

$php = PHP_BINARY ?: 'php';
foreach (array_keys($paginas) as $nombre) {
    passthru(escapeshellarg($php) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($nombre), $code);
    if ($code !== 0) {
        exit($code);
    }
}

$pub = improgyp_publicar_pages();
echo $pub['motivo'] . "\n";
exit($pub['ok'] || str_contains($pub['motivo'], 'no se envía') || str_contains($pub['motivo'], 'npx') ? 0 : 1);
