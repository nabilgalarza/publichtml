<?php
// b2b/api_pedido.php - Registro de Órdenes Formales B2B
require_once dirname(__DIR__) . '/lib/b2b_config.php';
session_start();
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

function cargarEnv($ruta) {
    if (!file_exists($ruta)) return false;
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    foreach ($lineas as $linea) {
        if (strpos(trim($linea), '#') === 0 || strpos($linea, '=') === false) continue;
        list($nombre, $valor) = explode('=', $linea, 2);
        $env[trim($nombre)] = trim($valor);
    }
    return $env;
}

$env = cargarEnv(dirname(__DIR__) . '/.env');
$db_host = $env['DB_HOST'] ?? '127.0.0.1';
$db_port = $env['DB_PORT'] ?? '3306';
$db_name = $env['DB_NAME'] ?? '';
$db_user = $env['DB_USER'] ?? 'root';
$db_pass = $env['DB_PASS'] ?? '';

if (strpos($db_host, ':') !== false) { 
    list($h, $p) = explode(':', $db_host); 
    $dsn = "mysql:host=$h;port=$p;dbname=$db_name;charset=utf8mb4"; 
} else { 
    $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4"; 
}

if (!isset($_SESSION['b2b_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no autorizada.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Datos de orden incompletos.']);
    exit;
}

$ruc_cliente = $_SESSION['b2b_user']['ruc'];
$nombre_cliente = $_SESSION['b2b_user']['nombre'];
$descuento_cliente = max(0.0, min(100.0, (float) ($_SESSION['b2b_user']['descuento'] ?? 0)));

if (!improgyp_b2b_ruc_permitido($ruc_cliente)) {
    improgyp_b2b_api_denegado_respuesta();
}

function improgyp_b2b_precio_num(mixed $valor): ?float {
    if (is_int($valor) || is_float($valor)) {
        return round((float) $valor, 2);
    }
    $texto = trim((string) $valor);
    if ($texto === '' || !preg_match('/^\d+(?:\.\d+)?$/', $texto)) {
        return null;
    }
    return round((float) $texto, 2);
}

function improgyp_b2b_norm(string $txt): string {
    $txt = mb_strtolower(trim($txt), 'UTF-8');
    return preg_replace('/\s+/', ' ', $txt) ?? $txt;
}

/**
 * Recalcula precios y total en servidor desde catalogo.json aplicando el descuento B2B de sesión.
 *
 * @param array<int,mixed> $rawItems
 * @return array{total:float,items:list<array{producto:string,cantidad:int,precio:string}>}
 */
function improgyp_b2b_cotizar_items(array $rawItems, float $descuentoPct): array {
    $catalogo = json_decode((string) @file_get_contents(dirname(__DIR__) . '/catalogo.json'), true);
    if (!is_array($catalogo)) {
        $catalogo = [];
    }
    $factor = max(0.0, min(1.0, 1.0 - ($descuentoPct / 100.0)));
    $total = 0.0;
    $limpios = [];

    foreach ($rawItems as $item) {
        if (!is_array($item)) {
            continue;
        }
        $prodTxt = mb_substr(trim(strip_tags((string) ($item['producto'] ?? $item['nombre'] ?? ''))), 0, 200);
        if ($prodTxt === '') {
            continue;
        }
        $cantidad = (int) preg_replace('/[^\d]/', '', (string) ($item['cantidad'] ?? '1'));
        $cantidad = max(1, min(9999, $cantidad));

        $needle = improgyp_b2b_norm($prodTxt);
        $precioBase = null;
        $nombreOficial = $prodTxt;

        foreach ($catalogo as $prod) {
            if (!is_array($prod)) {
                continue;
            }
            $nomProd = (string) ($prod['nombre'] ?? '');
            $codProd = (string) ($prod['codigo'] ?? '');
            if (is_array($prod['variantes'] ?? null)) {
                foreach ($prod['variantes'] as $v) {
                    if (!is_array($v)) {
                        continue;
                    }
                    $codVar = (string) ($v['codigo'] ?? '');
                    $comp = trim($nomProd . ' — ' . (string) ($v['etiqueta'] ?? ''));
                    if (
                        ($codVar !== '' && improgyp_b2b_norm($codVar) === $needle)
                        || improgyp_b2b_norm($comp) === $needle
                    ) {
                        $nombreOficial = $comp;
                        $precioBase = improgyp_b2b_precio_num($v['precio'] ?? null);
                        break 2;
                    }
                }
            }
            if (
                improgyp_b2b_norm($nomProd) === $needle
                || ($codProd !== '' && improgyp_b2b_norm($codProd) === $needle)
            ) {
                $nombreOficial = $nomProd;
                if (is_array($prod['presentaciones'] ?? null)) {
                    foreach ($prod['presentaciones'] as $pres) {
                        if (!is_array($pres)) {
                            continue;
                        }
                        $precioBase = improgyp_b2b_precio_num($pres['precio'] ?? null);
                        if ($precioBase !== null) {
                            break;
                        }
                    }
                }
                break;
            }
        }

        if ($precioBase !== null && $precioBase > 0) {
            $precioNeto = round($precioBase * $factor, 2);
            $total += $precioNeto * $cantidad;
            $precioLabel = '$' . number_format($precioNeto, 2);
        } else {
            $precioLabel = 'Por confirmar';
        }

        $limpios[] = [
            'producto' => $nombreOficial,
            'cantidad' => $cantidad,
            'precio' => $precioLabel,
        ];
    }

    return [
        'total' => round($total, 2),
        'items' => $limpios,
    ];
}

$cotizado = improgyp_b2b_cotizar_items(is_array($input['items']) ? $input['items'] : [], $descuento_cliente);
if ($cotizado['items'] === []) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos de orden incompletos.']);
    exit;
}

try {
    $pdo = new PDO($dsn, $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("INSERT INTO pedidos_b2b (ruc_cliente, nombre_cliente, total, items_json, status) VALUES (?, ?, ?, ?, 'pendiente')");
    $stmt->execute([
        $ruc_cliente,
        $nombre_cliente,
        $cotizado['total'],
        json_encode($cotizado['items'], JSON_UNESCAPED_UNICODE)
    ]);

    echo json_encode(['success' => true, 'order_id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    error_log('[IMPROGYP B2B] Error al registrar pedido: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al registrar pedido. Por favor intente más tarde.']);
}
