<?php
/**
 * Despacha POST actions del dashboard IMPROGYP.
 * Contexto: $pdo, $csrf_token, $env, sesión admin.
 */
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}
if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__, 2));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['action'])) {
    return;
}

require_once IMPROGYP_ROOT . '/lib/catalogo_export.php';

$action = (string) $_POST['action'];

$map = [
    'actualizar_masivo_csv' => 'catalogo.php',
    'sync_catalogo_json' => 'catalogo.php',
    'toggle_publicado' => 'catalogo.php',
    'crear_producto' => 'catalogo.php',
    'editar_producto' => 'catalogo.php',
    'crear_categoria' => 'catalogo.php',
    'eliminar_categoria' => 'catalogo.php',
    'eliminar_producto' => 'catalogo.php',
    'eliminar_masivo' => 'catalogo.php',
    'vaciar_catalogo' => 'catalogo.php',
    'crear_marca' => 'catalogo.php',
    'eliminar_marca' => 'catalogo.php',
    'guardar_mostrar_precios' => 'catalogo.php',
    'eliminar_impulso_ad' => 'ads.php',
    'guardar_ad' => 'ads.php',
    'guardar_seo' => 'seo.php',
    'guardar_megamenu' => 'apariencia.php',
    'guardar_home_landing' => 'apariencia.php',
    'guardar_landing' => 'apariencia.php',
    'guardar_secciones_landing' => 'apariencia.php',
    'guardar_redes_sociales' => 'apariencia.php',
    'guardar_apariencia_blog' => 'apariencia.php',
    'blog_guardar' => 'blog.php',
    'blog_eliminar' => 'blog.php',
    'guardar_local' => 'locales.php',
    'eliminar_local' => 'locales.php',
    'guardar_textos_ia' => 'marketing.php',
    'limpiar_historial_b2b' => 'b2b.php',
    'crear_usuario_b2b' => 'b2b.php',
    'toggle_usuario_b2b' => 'b2b.php',
    'eliminar_usuario_b2b' => 'b2b.php',
    'guardar_mantenimiento' => 'sistema.php',
    'guardar_b2b_estado' => 'sistema.php',
    'actualizar_status_pedido' => 'pedidos.php',
    'crear_usuario_admin' => 'usuarios.php',
    'editar_usuario_admin' => 'usuarios.php',
    'toggle_usuario_admin' => 'usuarios.php',
    'eliminar_usuario_admin' => 'usuarios.php',
];

$file = $map[$action] ?? null;
if ($file === null) {
    return;
}

if (!hash_equals($csrf_token ?? '', $_POST['csrf_token'] ?? '')) {
    die('Error CSRF.');
}

require_once __DIR__ . '/' . $file;
