<?php
require_once __DIR__ . '/lib/origen_publico.php';
improgyp_origen_cors();
ini_set('display_errors', 0);
// api_pedido_publico.php - Registro de pedidos de la tienda pública
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

function cargarEnv($ruta) {
    if (!file_exists($ruta)) {
        return false;
    }
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    foreach ($lineas as $linea) {
        if (strpos(trim($linea), '#') === 0 || strpos($linea, '=') === false) {
            continue;
        }
        [$nombre, $valor] = explode('=', $linea, 2);
        $env[trim($nombre)] = trim($valor);
    }
    return $env;
}

/**
 * Asegura esquema pedidos_publicos (columna ip requerida por rate limit e INSERT).
 */
function improgyp_ensure_pedidos_publicos_schema(PDO $pdo): bool {
    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_publicos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        total DECIMAL(10,2) NOT NULL,
        items_json LONGTEXT NOT NULL,
        status ENUM('contacto_iniciado', 'completado', 'cancelado') DEFAULT 'contacto_iniciado',
        source VARCHAR(255) DEFAULT 'directo',
        ip VARCHAR(45) DEFAULT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    try {
        if (!$pdo->query("SHOW COLUMNS FROM pedidos_publicos LIKE 'ip'")->fetch()) {
            $pdo->exec("ALTER TABLE pedidos_publicos ADD COLUMN ip VARCHAR(45) DEFAULT NULL AFTER source");
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function improgyp_pedidos_publicos_has_ip(PDO $pdo): bool {
    try {
        return (bool) $pdo->query("SHOW COLUMNS FROM pedidos_publicos LIKE 'ip'")->fetch();
    } catch (Throwable $e) {
        return false;
    }
}

function improgyp_precio_catalogo(mixed $valor): ?float
{
    if (is_int($valor) || is_float($valor)) {
        return round((float) $valor, 2);
    }
    $texto = trim((string) $valor);
    if ($texto === '' || !preg_match('/^\d+(?:\.\d+)?$/', $texto)) {
        return null;
    }
    return round((float) $texto, 2);
}

/**
 * @param list<array<string,mixed>> $items
 * @return array{ok:bool,message:string,total:float,items:list<array<string,mixed>>}
 */
function improgyp_pedido_desde_catalogo(array $items): array
{
    $ruta = __DIR__ . '/catalogo.json';
    $catalogo = json_decode((string) file_get_contents($ruta), true);
    if (!is_array($catalogo)) {
        return ['ok' => false, 'message' => 'Catálogo no disponible.', 'total' => 0, 'items' => []];
    }
    $iva = 0.15;
    $cfg = json_decode((string) @file_get_contents(__DIR__ . '/config_checkout.json'), true);
    $mostrarPrecios = is_array($cfg) && !empty($cfg['mostrar_precios']);
    if (is_array($cfg) && isset($cfg['iva_rate'])) {
        $iva = (float) $cfg['iva_rate'];
    }
    $base = 0.0;
    $limpios = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            return ['ok' => false, 'message' => 'Hay un producto que no está en el catálogo.', 'total' => 0, 'items' => []];
        }
        $codigo = trim((string) ($item['codigo'] ?? ''));
        $nombre = trim((string) ($item['nombre'] ?? ''));
        $cantidad = (int) ($item['cantidad'] ?? 0);
        if ($cantidad < 1 || $cantidad > 999) {
            return ['ok' => false, 'message' => 'Cantidad no válida.', 'total' => 0, 'items' => []];
        }
        $precio = null;
        $nombreOficial = '';
        $codigoOficial = $codigo;
        foreach ($catalogo as $prod) {
            if (!is_array($prod)) {
                continue;
            }
            $variante = null;
            if ($codigo !== '' && is_array($prod['variantes'] ?? null)) {
                foreach ($prod['variantes'] as $v) {
                    if (is_array($v) && (string) ($v['codigo'] ?? '') === $codigo) {
                        $variante = $v;
                        break;
                    }
                }
            }
            $coincide = $variante !== null
                || ($codigo !== '' && (string) ($prod['codigo'] ?? '') === $codigo)
                || ($codigo === '' && $nombre !== '' && (string) ($prod['nombre'] ?? '') === $nombre);
            if (!$coincide && $codigo === '' && $nombre !== '' && is_array($prod['variantes'] ?? null)) {
                foreach ($prod['variantes'] as $v) {
                    if (!is_array($v)) {
                        continue;
                    }
                    $compuesto = trim((string) ($prod['nombre'] ?? '') . ' — ' . (string) ($v['etiqueta'] ?? ''));
                    if ($compuesto === $nombre) {
                        $variante = $v;
                        $coincide = true;
                        break;
                    }
                }
            }
            if (!$coincide) {
                continue;
            }
            $nombreOficial = $variante
                ? trim((string) ($prod['nombre'] ?? '') . (($variante['etiqueta'] ?? '') !== '' ? ' — ' . $variante['etiqueta'] : ''))
                : (string) ($prod['nombre'] ?? $nombre);
            if ($variante) {
                $codigoOficial = (string) ($variante['codigo'] ?? $codigo);
                $precio = improgyp_precio_catalogo($variante['precio'] ?? null);
            }
            if ($precio === null && (string) ($prod['codigo'] ?? '') === $codigo) {
                $codigoOficial = (string) $prod['codigo'];
            }
            if ($precio === null && is_array($prod['presentaciones'] ?? null)) {
                foreach ($prod['presentaciones'] as $pres) {
                    if (!is_array($pres)) {
                        continue;
                    }
                    $precio = improgyp_precio_catalogo($pres['precio'] ?? null);
                    if ($precio !== null) {
                        break;
                    }
                }
            }
            if (!$mostrarPrecios) {
                $precio = null;
            }
            break;
        }
        if ($nombreOficial === '') {
            return ['ok' => false, 'message' => 'Hay un producto que no está en el catálogo.', 'total' => 0, 'items' => []];
        }
        $base += ($precio ?? 0) * $cantidad;
        $limpios[] = [
            'nombre' => $nombreOficial,
            'codigo' => $codigoOficial,
            'cantidad' => $cantidad,
            'precio' => $precio,
        ];
    }
    $total = $mostrarPrecios ? round($base * (1 + $iva), 2) : 0;
    return ['ok' => true, 'message' => '', 'total' => $total, 'items' => $limpios];
}

$env = cargarEnv(__DIR__ . '/.env');
$db_host = $env['DB_HOST'] ?? 'localhost';
$db_port = $env['DB_PORT'] ?? '3306';
$db_name = $env['DB_NAME'] ?? '';
$db_user = $env['DB_USER'] ?? 'root';
$db_pass = $env['DB_PASS'] ?? 'root';

if (strpos($db_host, ':') !== false) {
    [$h, $p] = explode(':', $db_host);
    $dsn = "mysql:host=$h;port=$p;dbname=$db_name;charset=utf8mb4";
} else {
    $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);

if (!$input || empty($input['items']) || !is_array($input['items'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos de orden incompletos.']);
    exit;
}

try {
    $pdo = new PDO($dsn, $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    improgyp_ensure_pedidos_publicos_schema($pdo);
    $hasIp = improgyp_pedidos_publicos_has_ip($pdo);

    require_once __DIR__ . '/lib/cupo_publico.php';
    $ip = improgyp_ip_cliente();

    if ($hasIp) {
        $stmtLimit = $pdo->prepare(
            "SELECT COUNT(*) FROM pedidos_publicos WHERE ip = ? AND fecha > (NOW() - INTERVAL 1 MINUTE)"
        );
        $stmtLimit->execute([$ip]);
        if ((int) $stmtLimit->fetchColumn() >= 5) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Demasiados intentos. Por favor espere un momento.']);
            exit;
        }
    }

    $cotizado = improgyp_pedido_desde_catalogo($input['items']);
    if (!$cotizado['ok']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => $cotizado['message']]);
        exit;
    }
    $total = $cotizado['total'];
    $itemsJson = json_encode($cotizado['items'], JSON_UNESCAPED_UNICODE);
    $source = substr((string) ($input['source'] ?? 'directo'), 0, 255);

    if ($hasIp) {
        $stmt = $pdo->prepare(
            "INSERT INTO pedidos_publicos (total, items_json, source, status, ip) VALUES (?, ?, ?, 'contacto_iniciado', ?)"
        );
        $stmt->execute([$total, $itemsJson, $source, $ip]);
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO pedidos_publicos (total, items_json, source, status) VALUES (?, ?, ?, 'contacto_iniciado')"
        );
        $stmt->execute([$total, $itemsJson, $source]);
    }

    echo json_encode(['success' => true, 'order_id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al procesar el pedido. Por favor intente más tarde.']);
}
