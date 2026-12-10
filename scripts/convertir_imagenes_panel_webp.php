#!/usr/bin/env php
<?php
/**
 * Pasa a WebP de panel (webp_*.webp, lado mayor 1200, calidad 75) las fotos
 * del catálogo que no se subieron por el panel:
 * - PNG / JPG / GIF referenciados
 * - WebP sueltos de más de 200 KB o de más de 1200 px
 *
 * Respalda los originales, actualiza MySQL, regenera catalogo.json y borra
 * el archivo viejo solo cuando ya nadie lo referencia.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

define('IMPROGYP_ROOT', dirname(__DIR__));
require_once IMPROGYP_ROOT . '/lib/catalogo_export.php';

const IMPROGYP_CONV_PESO_WEBP = 200 * 1024;

function conv_env(): array
{
    $env = [];
    $ruta = IMPROGYP_ROOT . '/.env';
    if (!is_file($ruta)) {
        fwrite(STDERR, "Falta .env\n");
        exit(1);
    }
    foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
        $linea = trim($linea);
        if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $linea, 2);
        $env[trim($k)] = trim($v);
    }
    return $env;
}

function conv_pdo(array $env): PDO
{
    $host = $env['DB_HOST'] ?? '127.0.0.1';
    $port = $env['DB_PORT'] ?? '3306';
    $name = $env['DB_NAME'] ?? '';
    if (strpos($host, ':') !== false) {
        [$host, $port] = explode(':', $host, 2);
    }
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $env['DB_USER'] ?? 'root',
        $env['DB_PASS'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    return $pdo;
}

function conv_norm(string $ruta): string
{
    $ruta = trim(str_replace('\\', '/', $ruta));
    if (strpos($ruta, 'http://') === 0 || strpos($ruta, 'https://') === 0) {
        return '';
    }
    $ruta = preg_replace('#^\./#', '', $ruta) ?? $ruta;
    return ltrim($ruta, '/');
}

function conv_debe(string $rel): bool
{
    $base = basename($rel);
    if ($base === '' || strpos($base, 'webp_') === 0) {
        return false;
    }
    $abs = IMPROGYP_ROOT . '/' . $rel;
    if (!is_file($abs)) {
        return false;
    }
    $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif'], true)) {
        return true;
    }
    if ($ext !== 'webp') {
        return false;
    }
    if (filesize($abs) > IMPROGYP_CONV_PESO_WEBP) {
        return true;
    }
    $info = @getimagesize($abs);
    return is_array($info) && max((int) $info[0], (int) $info[1]) > IMPROGYP_IMAGEN_LADO_MAX;
}

function conv_nombre(string $rel): string
{
    $stem = pathinfo(basename($rel), PATHINFO_FILENAME);
    $stem = strtolower($stem);
    $stem = preg_replace('/[^a-z0-9\-]/', '_', $stem) ?? 'foto';
    $stem = substr($stem, 0, 20);
    if ($stem === '') {
        $stem = 'foto';
    }
    $dir = IMPROGYP_ROOT . '/img_catalogo';
    $nombre = 'webp_' . time() . '_' . $stem . '.webp';
    $n = 0;
    while (is_file($dir . '/' . $nombre)) {
        $n++;
        $nombre = 'webp_' . time() . '_' . $stem . '_' . $n . '.webp';
    }
    return 'img_catalogo/' . $nombre;
}

/**
 * @return array<string, list<array{tabla:string,id:int,campo:string}>>
 */
function conv_referencias(PDO $pdo): array
{
    $refs = [];
    $add = static function (string $rel, string $tabla, int $id, string $campo) use (&$refs): void {
        $rel = conv_norm($rel);
        if ($rel === '' || strpos($rel, 'img_catalogo/') !== 0) {
            return;
        }
        $refs[$rel][] = ['tabla' => $tabla, 'id' => $id, 'campo' => $campo];
    };

    $rows = $pdo->query('SELECT id, imagen_url, imagenes_extra FROM improgyp_catalogo')->fetchAll();
    foreach ($rows as $row) {
        $add((string) ($row['imagen_url'] ?? ''), 'improgyp_catalogo', (int) $row['id'], 'imagen_url');
        $extra = improgyp_imagenes_extra_decode($row['imagenes_extra'] ?? null);
        foreach ($extra as $path) {
            $add((string) $path, 'improgyp_catalogo', (int) $row['id'], 'imagenes_extra');
        }
    }

    $hasVar = (bool) $pdo->query("SHOW TABLES LIKE 'improgyp_catalogo_variantes'")->fetch();
    if ($hasVar) {
        $vars = $pdo->query('SELECT id, imagen_url FROM improgyp_catalogo_variantes')->fetchAll();
        foreach ($vars as $row) {
            $add((string) ($row['imagen_url'] ?? ''), 'improgyp_catalogo_variantes', (int) $row['id'], 'imagen_url');
        }
    }

    return $refs;
}

$env = conv_env();
$pdo = conv_pdo($env);
ini_set('memory_limit', '1024M');
set_time_limit(0);

$refs = conv_referencias($pdo);
$candidatos = [];
$omitidosLivianos = 0;
$ausentes = 0;
foreach ($refs as $rel => $uso) {
    $base = basename($rel);
    if (strpos($base, 'webp_') === 0) {
        continue;
    }
    $abs = IMPROGYP_ROOT . '/' . $rel;
    if (!is_file($abs)) {
        $ausentes++;
        continue;
    }
    if (!conv_debe($rel)) {
        $omitidosLivianos++;
        continue;
    }
    $candidatos[$rel] = $uso;
}

echo 'Candidatos: ' . count($candidatos) . PHP_EOL;
echo 'WebP sueltos livianos (se quedan): ' . $omitidosLivianos . PHP_EOL;
echo 'Rutas sin archivo: ' . $ausentes . PHP_EOL;

if ($candidatos === []) {
    echo "Nada que convertir.\n";
    exit(0);
}

$backupDir = IMPROGYP_ROOT . '/copia_seguridad_imagenes';
if (!is_dir($backupDir) && !mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
    fwrite(STDERR, "No se pudo crear el respaldo\n");
    exit(1);
}
$zipPath = $backupDir . '/origen_' . date('Ymd_His') . '.zip';
$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "No se pudo abrir el ZIP\n");
    exit(1);
}
foreach (array_keys($candidatos) as $rel) {
    $zip->addFile(IMPROGYP_ROOT . '/' . $rel, $rel);
}
$zip->close();
echo 'Respaldo: ' . $zipPath . ' (' . round(filesize($zipPath) / 1048576, 1) . " MB)\n";

$map = [];
$fallos = [];
$pesoAntes = 0;
$pesoDespues = 0;
$i = 0;
$total = count($candidatos);
foreach ($candidatos as $rel => $uso) {
    $i++;
    $abs = IMPROGYP_ROOT . '/' . $rel;
    $antes = filesize($abs);
    $img = @imagecreatefromstring((string) file_get_contents($abs));
    if ($img === false) {
        $fallos[] = $rel . ' (no se pudo leer)';
        echo "[{$i}/{$total}] FALLO {$rel}\n";
        continue;
    }
    $nuevo = conv_nombre($rel);
    $dest = IMPROGYP_ROOT . '/' . $nuevo;
    if (!improgyp_gd_guardar_webp($img, $dest)) {
        $fallos[] = $rel . ' (no se pudo guardar)';
        echo "[{$i}/{$total}] FALLO {$rel}\n";
        continue;
    }
    $despues = filesize($dest);
    $map[$rel] = $nuevo;
    $pesoAntes += $antes;
    $pesoDespues += $despues;
    echo "[{$i}/{$total}] " . round($antes / 1024) . ' KB -> ' . round($despues / 1024) . " KB  {$rel}\n";
}

if ($map === []) {
    fwrite(STDERR, "No se convirtió ninguna imagen.\n");
    exit(1);
}

$pdo->beginTransaction();
try {
    $updCat = $pdo->prepare('UPDATE improgyp_catalogo SET imagen_url = ? WHERE id = ? AND (imagen_url = ? OR imagen_url = ?)');
    $hayVar = (bool) $pdo->query("SHOW TABLES LIKE 'improgyp_catalogo_variantes'")->fetch();
    $updVar = $hayVar
        ? $pdo->prepare('UPDATE improgyp_catalogo_variantes SET imagen_url = ? WHERE id = ? AND (imagen_url = ? OR imagen_url = ?)')
        : null;
    $selExtra = $pdo->prepare('SELECT imagenes_extra FROM improgyp_catalogo WHERE id = ?');
    $updExtra = $pdo->prepare('UPDATE improgyp_catalogo SET imagenes_extra = ? WHERE id = ?');
    $tocadosExtra = [];

    foreach ($map as $viejo => $nuevo) {
        foreach ($candidatos[$viejo] as $uso) {
            if ($uso['campo'] === 'imagen_url' && $uso['tabla'] === 'improgyp_catalogo') {
                $updCat->execute([$nuevo, $uso['id'], $viejo, './' . $viejo]);
            } elseif ($updVar && $uso['campo'] === 'imagen_url' && $uso['tabla'] === 'improgyp_catalogo_variantes') {
                $updVar->execute([$nuevo, $uso['id'], $viejo, './' . $viejo]);
            } elseif ($uso['campo'] === 'imagenes_extra') {
                $tocadosExtra[$uso['id']] = true;
            }
        }
    }

    foreach (array_keys($tocadosExtra) as $id) {
        $selExtra->execute([$id]);
        $raw = $selExtra->fetchColumn();
        $lista = improgyp_imagenes_extra_decode(is_string($raw) ? $raw : null);
        $cambio = false;
        foreach ($lista as $k => $path) {
            $norm = conv_norm((string) $path);
            if (isset($map[$norm])) {
                $lista[$k] = $map[$norm];
                $cambio = true;
            }
        }
        if ($cambio) {
            $updExtra->execute([improgyp_imagenes_extra_encode($lista), $id]);
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Error al actualizar la base: ' . $e->getMessage() . "\n");
    exit(1);
}

ini_set('session.save_path', sys_get_temp_dir());
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
regenerarJSON($pdo);

$reemplazos = $map;
uksort($reemplazos, static function (string $a, string $b): int {
    return strlen($b) <=> strlen($a);
});

$csvPath = IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_maestro.csv';
if (is_file($csvPath)) {
    $csv = (string) file_get_contents($csvPath);
    foreach ($reemplazos as $viejo => $nuevo) {
        $csv = str_replace(',' . $viejo . ',', ',' . $nuevo . ',', $csv);
        $csv = str_replace('"' . $viejo . '"', '"' . $nuevo . '"', $csv);
    }
    file_put_contents($csvPath, $csv);
}

$objPath = IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_objetivo.json';
if (is_file($objPath)) {
    $obj = (string) file_get_contents($objPath);
    foreach ($reemplazos as $viejo => $nuevo) {
        $obj = str_replace($viejo, $nuevo, $obj);
    }
    file_put_contents($objPath, $obj);
}

$sql = [];
$sql[] = '-- Rutas de foto después de convertir a WebP de panel. Ejecutar en la BD de producción.';
$sql[] = 'START TRANSACTION;';
foreach ($reemplazos as $viejo => $nuevo) {
    $v = str_replace("'", "''", $viejo);
    $n = str_replace("'", "''", $nuevo);
    $sql[] = "UPDATE improgyp_catalogo SET imagen_url = '{$n}' WHERE imagen_url IN ('{$v}', './{$v}');";
    $sql[] = "UPDATE improgyp_catalogo_variantes SET imagen_url = '{$n}' WHERE imagen_url IN ('{$v}', './{$v}');";
    $sql[] = "UPDATE improgyp_catalogo SET imagenes_extra = REPLACE(imagenes_extra, '{$v}', '{$n}') WHERE imagenes_extra LIKE '%{$v}%';";
}
$sql[] = 'COMMIT;';
$sqlPath = IMPROGYP_ROOT . '/scripts/imagenes_panel_webp.sql';
file_put_contents($sqlPath, implode("\n", $sql) . "\n");

$borrados = [];
$refsFin = conv_referencias($pdo);
foreach ($map as $viejo => $nuevo) {
    if (isset($refsFin[$viejo])) {
        continue;
    }
    $abs = IMPROGYP_ROOT . '/' . $viejo;
    if (is_file($abs) && @unlink($abs)) {
        $borrados[] = $viejo;
    }
}

$lineas = [];
$lineas[] = 'Convertidas: ' . count($map);
$lineas[] = 'Fallos: ' . count($fallos);
$lineas[] = 'Peso antes: ' . round($pesoAntes / 1048576, 1) . ' MB';
$lineas[] = 'Peso después: ' . round($pesoDespues / 1048576, 1) . ' MB';
$lineas[] = 'Borrados: ' . count($borrados);
$lineas[] = 'Respaldo: ' . $zipPath;
$lineas[] = '';
$lineas[] = 'SUBIR a public_html/img_catalogo/:';
foreach ($map as $nuevo) {
    $lineas[] = basename($nuevo);
}
$lineas[] = '';
$lineas[] = 'BORRAR en public_html (ya no se usan):';
foreach ($borrados as $viejo) {
    $lineas[] = basename($viejo);
}
if ($fallos !== []) {
    $lineas[] = '';
    $lineas[] = 'FALLOS:';
    foreach ($fallos as $f) {
        $lineas[] = $f;
    }
}
$manifiesto = IMPROGYP_ROOT . '/scripts/imagenes_panel_webp_manifiesto.txt';
file_put_contents($manifiesto, implode("\n", $lineas) . "\n");

echo implode("\n", array_slice($lineas, 0, 6)) . "\n";
echo "Manifiesto: {$manifiesto}\n";
echo "SQL: {$sqlPath}\n";
