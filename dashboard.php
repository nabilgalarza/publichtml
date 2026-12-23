<?php
// 1. Bloquear cualquier caché (Navegador, Proxy y CDN)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, no-transform');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Wed, 11 Jan 1984 05:00:00 GMT'); // Fecha en el pasado

// 2. Prohibir modificaciones en el cuerpo de la respuesta (Evita que la CDN aplique zstd/gzip)
header('X-Content-Type-Options: nosniff');

// 3. Desactivar el buffering en proxies (útil para Nginx/LiteSpeed)
header('X-Accel-Buffering: no');

// 4. Asegurar que el tipo de contenido sea explícito
header('Content-Type: text/html; charset=utf-8');

// (Opcional) Si el servidor lo permite, forzar la codificación de identidad (sin compresión)
// header('Content-Encoding: identity');

// dashboard.php - IMPROGYP OS
ini_set('memory_limit', '512M'); // Aumento Global de Memoria para Procesamiento de Imágenes
date_default_timezone_set('America/Guayaquil');
require_once __DIR__ . '/security_headers.php';
require_once __DIR__ . '/lib/b2b_config.php';
require_once __DIR__ . '/lib/dashboard_bootstrap.php';

$__boot = improgyp_dashboard_boot();
$env = $__boot['env'];
$pdo = $__boot['pdo'];
$csrf_token = $__boot['csrf_token'];
unset($__boot);

$RECOVERY_KEY = trim((string) ($env['MASTER_RECOVERY_KEY'] ?? ''));
require_once __DIR__ . '/lib/cupo_publico.php';
$login_ip = improgyp_ip_cliente();
$login_bloqueo = improgyp_login_bloqueado($login_ip);

if (isset($_GET['logout'])) { session_destroy(); header("Location: dashboard.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    $user_input = trim($_POST['usuario'] ?? '');
    $pass_input = $_POST['password'];

    if ($login_bloqueo['bloqueado']) {
        $error_login = "Demasiados intentos. Espera " . ceil($login_bloqueo['espera'] / 60) . " min.";
    } elseif (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) { 
        $error_login = "Error de seguridad (CSRF)."; 
    } else {
        // 1. Verificar contra Recovery Key (Acceso de Emergencia). Vacía = desactivada.
        if ($RECOVERY_KEY !== '' && hash_equals($RECOVERY_KEY, (string) $pass_input)) {
            improgyp_login_ok($login_ip);
            session_regenerate_id(true);
            $_SESSION['admin_logueado'] = true;
            $_SESSION['admin_id'] = 0;
            $_SESSION['admin_user'] = 'recovery_master';
            $_SESSION['admin_nombre'] = 'Recuperación Maestra';
            $_SESSION['admin_rol'] = 'master';
            header("Location: dashboard.php"); exit;
        }

        // 2. Verificar contra Base de Datos
        $stmt_u = $pdo->prepare("SELECT * FROM usuarios_admin WHERE usuario = ?");
        $stmt_u->execute([$user_input]);
        $user_db = $stmt_u->fetch(PDO::FETCH_ASSOC);

        if ($user_db && password_verify($pass_input, $user_db['password_hash'])) {
            if ($user_db['activo'] == 0) {
                $error_login = "Tu cuenta ha sido desactivada temporalmente.";
            } else {
                improgyp_login_ok($login_ip);
                session_regenerate_id(true);
                $_SESSION['admin_logueado'] = true;
                $_SESSION['admin_id'] = $user_db['id'];
                $_SESSION['admin_user'] = $user_db['usuario'];
                $_SESSION['admin_nombre'] = $user_db['nombre'];
                $_SESSION['admin_rol'] = $user_db['rol'];
                header("Location: dashboard.php"); exit;
            }
        } else {
            improgyp_login_fallo($login_ip);
            $bloqueo = improgyp_login_bloqueado($login_ip);
            $error_login = $bloqueo['bloqueado']
                ? "Demasiados intentos. Espera " . ceil($bloqueo['espera'] / 60) . " min."
                : "Acceso denegado.";
        }
    }
}

if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | IMPROGYP OS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 h-screen flex items-center justify-center font-sans">
    <div class="bg-white p-10 rounded-[2.5rem] w-full max-w-sm border border-slate-100 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-32 h-32 bg-[#1B263B] blur-[80px] opacity-10"></div>
        <div class="text-center mb-10 relative z-10">
            <h2 class="text-3xl font-black text-slate-900 tracking-tighter uppercase">IMPROGYP <span class="text-[#1B263B] font-light italic">OS</span></h2>
            <p class="text-slate-400 text-xs mt-2 font-bold uppercase tracking-widest">Acceso Administrativo</p>
        </div>
        <?php if(isset($error_login)): ?>
            <div class="bg-rose-50 text-rose-500 p-4 rounded-2xl text-xs mb-6 text-center font-black border border-rose-100 italic animate-pulse">
                <i class="fa-solid fa-circle-exclamation mr-1"></i> <?= $error_login ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="" class="relative z-10 space-y-5">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <div class="relative">
                <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-sm"></i>
                <input type="text" name="usuario" placeholder="Usuario" class="w-full pl-11 pr-4 py-4 rounded-2xl bg-slate-50 border border-slate-100 text-slate-900 focus:bg-white focus:border-[#1B263B] focus:ring-4 focus:ring-[#1B263B]/10 outline-none transition-all placeholder:text-slate-300 text-sm font-bold" required autofocus>
            </div>
            <div class="relative">
                <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-sm"></i>
                <input type="password" name="password" placeholder="••••••••" class="w-full pl-11 pr-4 py-4 rounded-2xl bg-slate-50 border border-slate-100 text-slate-900 focus:bg-white focus:border-[#1B263B] focus:ring-4 focus:ring-[#1B263B]/10 outline-none transition-all placeholder:text-slate-300 font-mono" required>
            </div>
            <button type="submit" class="w-full bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 rounded-2xl transition-all active:scale-[0.98] uppercase tracking-widest text-sm shadow-lg shadow-[#1B263B]/20">Entrar al Sistema</button>
        </form>
    </div>

</body>
</html>
<?php exit; }

$vista = $_GET['view'] ?? 'catalogo';
if (in_array($vista, ['social', 'importacion'], true)) {
    header('Location: dashboard.php?view=catalogo');
    exit;
}

$sub_vista = $_GET['sub'] ?? '';
$menu_apariencia_abierto = ($vista === 'apariencia' || $vista === 'blog');

if (in_array($vista, ['distribuidores', 'pedidos'], true) && !improgyp_b2b_admin_ver_modulo()) {
    header('Location: dashboard.php?view=catalogo&msg=b2b_oculto');
    exit;
}

if ($vista === 'apariencia' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    if ($sub_vista === '') {
        header('Location: dashboard.php?view=apariencia&sub=home');
        exit;
    }
    if (in_array($sub_vista, ['portada', 'secciones'], true)) {
        $hash = $sub_vista === 'secciones' ? '#bloque-categorias' : '';
        header('Location: dashboard.php?view=apariencia&sub=home' . $hash);
        exit;
    }
}

$db_host = $env['DB_HOST'] ?? 'localhost'; 
$db_name = $env['DB_NAME'] ?? ''; 
$db_user = $env['DB_USER'] ?? ''; 
$db_pass = $env['DB_PASS'] ?? '';

$protocolo = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$base_url = $protocolo . "://" . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');

    // --- FUNCIONALIDAD CSV + MULTI-IMAGEN ---
    if (isset($_GET['action']) && $_GET['action'] === 'exportar_ejemplo_csv') {
        require_once __DIR__ . '/lib/bulk_catalogo_maestro.php';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=ejemplo_catalogo_IMPROGYP_maestro.csv');
        $output = fopen('php://output', 'w');
        improgyp_bulk_csv_export_maestro_ejemplo($output);
        fclose($output); exit;
    }
    if (isset($_GET['action']) && $_GET['action'] === 'exportar_csv') {
        require_once __DIR__ . '/lib/bulk_catalogo_maestro.php';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=catalogo_IMPROGYP_maestro.csv');
        $output = fopen('php://output', 'w');
        improgyp_bulk_csv_export_maestro($pdo, $output);
        fclose($output); exit;
    }

    // NUEVO: EXPORTAR INFORME B2B
    if (isset($_GET['action']) && $_GET['action'] === 'exportar_b2b') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=informe_cotizaciones_b2b.csv');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Fecha', 'RUC Cliente', 'Cliente', 'Producto', 'Cantidad', 'Precio Unit.', 'Subtotal', 'Sesion ID']);
        
        $stmt = $pdo->query("SELECT c.fecha, c.ruc_cliente, u.nombre as cliente, c.producto_nombre, c.cantidad, c.precio_unitario, c.subtotal, c.session_id 
                             FROM metricas_cotizaciones c 
                             LEFT JOIN usuarios_b2b u ON c.ruc_cliente = u.ruc 
                             ORDER BY c.fecha DESC");
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { fputcsv($output, $row); }
        fclose($output); exit;
    }

require_once __DIR__ . '/lib/catalogo_export.php';

require_once __DIR__ . '/lib/copy_ia_helpers.php';

function improgyp_dashboard_ajax_csrf_ok(string $csrf_token, array $jsonData = []): bool {
    $provided = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? ($jsonData['csrf_token'] ?? ''));
    return $csrf_token !== '' && $provided !== '' && hash_equals($csrf_token, $provided);
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'generar_copy') {
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !improgyp_dashboard_ajax_csrf_ok($csrf_token, $data)) {
        http_response_code(403);
        echo json_encode(['error' => 'Error de seguridad (CSRF). Recarga la página.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $categoria = trim($data['categoria'] ?? '');
    $seccion = trim($data['seccion'] ?? '');

    if ($categoria === '' && $seccion === '') {
        echo json_encode(['error' => 'Parámetros vacíos'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $prompt = improgyp_construir_prompt_copy($data);
    $resultado = improgyp_gemini_generar_copy($prompt, $env, true);
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'cargar_chat_b2b') {
    header('Content-Type: application/json');
    $ruc = $_GET['ruc'] ?? '';
    if(!$ruc) { echo json_encode([]); exit; }
    $stmt = $pdo->prepare("SELECT * FROM b2b_historial_chat WHERE ruc_cliente = ? ORDER BY fecha ASC");
    $stmt->execute([$ruc]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

require_once __DIR__ . '/lib/bulk_catalogo_helpers.php';

if (isset($_GET['ajax']) && $_GET['ajax'] === 'bulk_staging_reset') {
    header('Content-Type: application/json; charset=utf-8');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !improgyp_dashboard_ajax_csrf_ok($csrf_token, $data)) {
        http_response_code(403);
        echo json_encode(['error' => 'Error de seguridad (CSRF).'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    improgyp_bulk_imagen_map_clear();
    $payload = improgyp_bulk_staging_json_payload();
    $payload['status'] = 'success';
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'bulk_staging_count') {
    header('Content-Type: application/json; charset=utf-8');
    $payload = improgyp_bulk_staging_json_payload();
    $payload['status'] = 'success';
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'bulk_imagen_lote') {
    header('Content-Type: application/json; charset=utf-8');
    if (!hash_equals($csrf_token, $_POST['csrf_token'] ?? '')) {
        echo json_encode(['error' => 'Error de seguridad (CSRF).'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $files = $_FILES['fotos'] ?? $_FILES['fotos_lote'] ?? null;
    if (!$files || !isset($files['tmp_name'])) {
        echo json_encode(['error' => 'No se recibieron archivos.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $count = is_array($files['tmp_name']) ? count($files['tmp_name']) : 1;
    if ($count > IMPROGYP_BULK_LOTE_MAX) {
        echo json_encode([
            'error' => 'Máximo ' . IMPROGYP_BULK_LOTE_MAX . ' fotos por lote. El sistema sube automáticamente en varias tandas.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $res = improgyp_bulk_procesar_files_array($files);
    if ($res['ok'] === 0 && $res['skip'] > 0) {
        $payload = improgyp_bulk_staging_json_payload(0, $res['skip'], $res['warnings']);
        $payload['error'] = 'Ninguna imagen del lote se pudo guardar. Revisa formato (JPG/PNG/WebP/GIF) y que GD/WebP esté activo en PHP.';
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
    $payload = improgyp_bulk_staging_json_payload($res['ok'], $res['skip'], $res['warnings']);
    $payload['status'] = 'success';
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'impulsar_producto') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !improgyp_dashboard_ajax_csrf_ok($csrf_token, $data)) {
        http_response_code(403);
        echo json_encode(['error' => 'Error de seguridad (CSRF). Recarga la página.']);
        exit;
    }
    $nombre = trim((string) ($data['nombre'] ?? ''));
    if ($nombre === '') {
        echo json_encode(['error' => 'Nombre de producto vacío']);
        exit;
    }

    $activos = (int) $pdo->query("SELECT COUNT(*) FROM productos_impulsados WHERE fecha_limite > NOW()")->fetchColumn();
    $chk = $pdo->prepare("SELECT id FROM productos_impulsados WHERE nombre_producto = ? LIMIT 1");
    $chk->execute([$nombre]);
    $ya_existe = (bool) $chk->fetchColumn();

    if ($activos >= 8 && !$ya_existe) {
        echo json_encode(['error' => 'Máximo 8 productos impulsados activos. Espera a que expire alguno.']);
        exit;
    }

    $fecha_limite = date('Y-m-d H:i:s', strtotime('+24 hours'));
    $stmt = $pdo->prepare("INSERT INTO productos_impulsados (nombre_producto, fecha_limite) VALUES (?, ?) ON DUPLICATE KEY UPDATE fecha_limite = ?");
    $stmt->execute([$nombre, $fecha_limite, $fecha_limite]);
    if (is_file(__DIR__ . '/cache_ranking.json')) {
        @unlink(__DIR__ . '/cache_ranking.json');
    }

    echo json_encode(['status' => 'success', 'fecha_limite' => $fecha_limite]);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'marcar_gestionado_b2b') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !improgyp_dashboard_ajax_csrf_ok($csrf_token, $data)) {
        http_response_code(403);
        echo json_encode(['error' => 'Error de seguridad (CSRF).']);
        exit;
    }
    $session_id = $data['session_id'] ?? '';
    if (!$session_id) { echo json_encode(['error' => 'ID de sesión vacío']); exit; }
    $stmt = $pdo->prepare("UPDATE sesiones_b2b SET gestionado_admin = 1 WHERE session_id = ?");
    $stmt->execute([$session_id]);
    echo json_encode(['status' => 'success']);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'limpiar_cache') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true) ?: [];
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !improgyp_dashboard_ajax_csrf_ok($csrf_token, $data)) {
        http_response_code(403);
        echo json_encode(['error' => 'Error de seguridad (CSRF).']);
        exit;
    }
    $archivos = [
        __DIR__ . '/cache_ranking.json',
        __DIR__ . '/cache_catalogo_lite.json',
        __DIR__ . '/b2b/cache_b2b_catalogo.json'
    ];
    $borrados = 0;
    foreach ($archivos as $f) {
        if (file_exists($f)) {
            unlink($f);
            $borrados++;
        }
    }
    echo json_encode(['status' => 'success', 'borrados' => $borrados]);
    exit;
}

require_once __DIR__ . '/admin/actions/_dispatch.php';

// LÓGICA DE VISTAS
function menuFila(bool $activo, string $tono): array {
    $tonos = [
        'indigo'  => ['bg-indigo-50 text-indigo-700 border-indigo-400',  'text-indigo-500',  'hover:bg-indigo-50 hover:text-indigo-700'],
        'sky'     => ['bg-sky-50 text-sky-700 border-sky-400',           'text-sky-500',     'hover:bg-sky-50 hover:text-sky-700'],
        'blue'    => ['bg-blue-50 text-blue-700 border-blue-400',        'text-blue-500',    'hover:bg-blue-50 hover:text-blue-700'],
        'amber'   => ['bg-amber-50 text-amber-700 border-amber-400',     'text-amber-500',   'hover:bg-amber-50 hover:text-amber-700'],
        'fuchsia' => ['bg-fuchsia-50 text-fuchsia-700 border-fuchsia-400','text-fuchsia-500', 'hover:bg-fuchsia-50 hover:text-fuchsia-700'],
        'emerald' => ['bg-emerald-50 text-emerald-700 border-emerald-400','text-emerald-500', 'hover:bg-emerald-50 hover:text-emerald-700'],
        'violet'  => ['bg-violet-50 text-violet-700 border-violet-400',  'text-violet-500',  'hover:bg-violet-50 hover:text-violet-700'],
        'orange'  => ['bg-orange-50 text-orange-700 border-orange-400',  'text-orange-500',  'hover:bg-orange-50 hover:text-orange-700'],
        'rose'    => ['bg-rose-50 text-rose-700 border-rose-400',        'text-rose-500',    'hover:bg-rose-50 hover:text-rose-700'],
        'cyan'    => ['bg-cyan-50 text-cyan-700 border-cyan-400',        'text-cyan-500',    'hover:bg-cyan-50 hover:text-cyan-700'],
        'teal'    => ['bg-teal-50 text-teal-700 border-teal-400',        'text-teal-500',    'hover:bg-teal-50 hover:text-teal-700'],
    ];
    [$on, $icono, $hover] = $tonos[$tono];
    return [
        'row' => $activo ? $on : ('nav-idle border-transparent ' . $hover),
        'icono' => $icono,
    ];
}

// Obtener categorías centralizadas de la DB
$stmtCats = $pdo->query("SELECT nombre FROM categorias_admin ORDER BY nombre ASC");
$categorias_admin = $stmtCats->fetchAll(PDO::FETCH_COLUMN) ?: [];

// Obtener marcas centralizadas de la DB
$stmtMarcas = $pdo->query("SELECT nombre FROM marcas_admin ORDER BY nombre ASC");
$marcas_admin = $stmtMarcas->fetchAll(PDO::FETCH_COLUMN) ?: [];

$categorias_maestras = $pdo->query("SELECT * FROM categorias_admin ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
$nombres_categorias = array_column($categorias_maestras, 'nombre');

if ($vista === 'blog' && isset($_GET['ajax']) && $_GET['ajax'] === 'articulo') {
    header('Content-Type: application/json; charset=utf-8');
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM improgyp_blog WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => (bool) $row, 'data' => $row], JSON_UNESCAPED_UNICODE);
    exit;
}

elseif ($vista === 'catalogo') { 
    $catalogo_local = $pdo->query("SELECT * FROM improgyp_catalogo ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    require_once __DIR__ . '/components/megamenu_config.php';
    improgyp_megamenu_refresh_orphan_session();
}
elseif ($vista === 'seo') { 
    $seo_guardado = []; 
    if (file_exists(__DIR__ . '/seo.json')) { $seo_guardado = json_decode(file_get_contents(__DIR__ . '/seo.json'), true); } 
}
elseif ($vista === 'ads') { 
    $ad_guardado = []; 
    if (file_exists(__DIR__ . '/ads.json')) { $ad_guardado = json_decode(file_get_contents(__DIR__ . '/ads.json'), true); } 
    $catalogo_local = $pdo->query("SELECT nombre FROM improgyp_catalogo WHERE publicado = 1 ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
    $productos_impulsados = $pdo->query("SELECT * FROM productos_impulsados WHERE fecha_limite > NOW() ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
}
elseif ($vista === 'radar') {
    require_once __DIR__ . '/lib/radar_helpers.php';
    $periodo = improgyp_radar_periodo_valido($_GET['periodo'] ?? '7d');
    extract(improgyp_radar_load($pdo, $periodo), EXTR_OVERWRITE);
    $radar_q = trim((string) ($_GET['q'] ?? ''));
    $radar_q_total = 0;
    if ($radar_q !== '') {
        $radarBusqueda = improgyp_productos_fantasma_fetch($pdo, 20, 0, $radar_q, $periodo);
        $productos_fantasma = $radarBusqueda['items'];
        $radar_q_total = $radarBusqueda['total'];
    }
}
elseif ($vista === 'inventario_fantasma') {
    require_once __DIR__ . '/lib/radar_helpers.php';
    $periodo = improgyp_radar_periodo_valido($_GET['periodo'] ?? '7d');
    $fantasma_q = trim((string) ($_GET['q'] ?? ''));
    $fantasma_page = max(1, (int) ($_GET['page'] ?? 1));
    $fantasma_per_page = IMPROGYP_FANTASMA_PAGE_SIZE;
    $fantasma_offset = ($fantasma_page - 1) * $fantasma_per_page;
    $fantasmaPack = improgyp_productos_fantasma_fetch($pdo, $fantasma_per_page, $fantasma_offset, $fantasma_q, $periodo);
    $productos_fantasma = $fantasmaPack['items'];
    $productos_fantasma_total = $fantasmaPack['total'];
    $fantasma_pages = max(1, (int) ceil($productos_fantasma_total / $fantasma_per_page));
    if ($fantasma_page > $fantasma_pages && $productos_fantasma_total > 0) {
        header('Location: dashboard.php?' . http_build_query([
            'view' => 'inventario_fantasma',
            'periodo' => $periodo,
            'page' => $fantasma_pages,
            'q' => $fantasma_q,
        ]));
        exit;
    }
}

// LÓGICA COMPARTIDA B2B (Mesa de Dinero y KPIs VIP)
$pedidos_b2b_recientes = [];
if ($vista === 'radar' || $vista === 'distribuidores') {
    $dinero_mesa = []; $top_vips_conversion = []; $ticket_promedio_b2b = 0; $productos_estrella_b2b = [];
    try {
        // Agrupamos por session_id para detectar cotizaciones coherentes
        // COALESCE asegura que si no hay sesión linkera (clic_whatsapp), igual se cuente como 0
        // Usamos MAX() para compatibilidad con ONLY_FULL_GROUP_BY
        $dinero_mesa = $pdo->query("SELECT MAX(c.ruc_cliente) as ruc_cliente, SUM(c.subtotal) as total_cotizado, SUM(c.cantidad) as items, MAX(c.fecha) as fecha_cot, MAX(COALESCE(s.clic_whatsapp, 0)) as convertido, MAX(COALESCE(s.gestionado_admin, 0)) as gestionado, c.session_id as main_sess, MAX(u.nombre) as cliente_nombre, MAX(u.telefono) as cliente_telefono, MAX(u.descuento) as cliente_descuento 
                                    FROM metricas_cotizaciones c 
                                    LEFT JOIN sesiones_b2b s ON c.session_id = s.session_id 
                                    LEFT JOIN usuarios_b2b u ON c.ruc_cliente = u.ruc 
                                    GROUP BY c.session_id 
                                    HAVING convertido = 0 AND gestionado = 0 
                                    ORDER BY fecha_cot DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

        $top_vips_conversion = $pdo->query("SELECT MAX(u.nombre) as nombre, COUNT(DISTINCT c.session_id) as total_cotizaciones,
                                            COUNT(DISTINCT CASE WHEN COALESCE(s.clic_whatsapp,0) = 1 THEN c.session_id END) as convertidas
                                            FROM usuarios_b2b u 
                                            LEFT JOIN metricas_cotizaciones c ON u.ruc = c.ruc_cliente 
                                            LEFT JOIN sesiones_b2b s ON c.session_id = s.session_id 
                                            GROUP BY u.ruc 
                                            HAVING total_cotizaciones > 0
                                            ORDER BY convertidas DESC, total_cotizaciones DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

        // Ticket Promedio: Filtramos los que tengan 0 para no sesgar la media de ventas reales
        $ticket_promedio_b2b = $pdo->query("SELECT AVG(total_pedido) FROM (SELECT SUM(subtotal) as total_pedido FROM metricas_cotizaciones GROUP BY session_id HAVING total_pedido > 1) as sub")->fetchColumn() ?: 0;
        
        $productos_estrella_b2b = $pdo->query("SELECT producto_nombre, SUM(cantidad) as total FROM metricas_cotizaciones GROUP BY producto_nombre ORDER BY total DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);

        if ($vista === 'distribuidores') {
            $pedidos_b2b_recientes = $pdo->query("SELECT id, ruc_cliente, nombre_cliente, total, status, fecha FROM pedidos_b2b ORDER BY fecha DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) { 
        // Debug temporal si falla algo (se puede comentar después)
        error_log("Dash B2B Error: " . $e->getMessage());
    }
}

// INICIALIZACIÓN DE VARIABLES DE VISTA (Evitar Undefined Variable)
$pedidos = []; $pedidos_publicos = []; $usuarios_b2b = []; $catalogo_local = []; 
$seo_guardado = []; $ad_guardado = [];

if ($vista === 'distribuidores') { 
    try { $usuarios_b2b = $pdo->query("SELECT * FROM usuarios_b2b ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e) {}
}
elseif ($vista === 'marketing') {
    $textos_guardados = []; 
    if (file_exists(__DIR__ . '/textos_tienda.json')) { $textos_guardados = json_decode(file_get_contents(__DIR__ . '/textos_tienda.json'), true); }
}
elseif ($vista === 'catalogo') { 
    try { $catalogo_local = $pdo->query("SELECT * FROM improgyp_catalogo ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e) {}
    require_once __DIR__ . '/lib/sync_catalogo_json_to_db.php';
    $catalogo_json_count = improgyp_catalogo_json_count();
    $catalogo_db_count = count($catalogo_local);
    $mostrar_banner_sync_json = $catalogo_json_count > 0 && $catalogo_db_count === 0;
}
elseif ($vista === 'seo') { 
    if (file_exists(__DIR__ . '/seo.json')) { $seo_guardado = json_decode(file_get_contents(__DIR__ . '/seo.json'), true); } 
}
elseif ($vista === 'ads') { 
    if (file_exists(__DIR__ . '/ads.json')) { $ad_guardado = json_decode(file_get_contents(__DIR__ . '/ads.json'), true); }
    if (!is_array($ad_guardado)) $ad_guardado = [];
    if (!isset($ad_guardado['splits']) || !is_array($ad_guardado['splits'])) $ad_guardado['splits'] = [];
    if (!isset($ad_guardado['banners']) || !is_array($ad_guardado['banners'])) $ad_guardado['banners'] = [];

    // Migrar: Glass/Marquee fuera; Split legado en banners → splits; pos card → cada_n_filas
    $adsDirty = false;
    $bannersNew = [];
    foreach ($ad_guardado['banners'] as $b) {
        $estilo = $b['estilo'] ?? '';
        if ($estilo === 'glass' || $estilo === 'marquee') {
            $adsDirty = true;
            continue;
        }
        if ($estilo === 'split') {
            $cada = (int) ($b['cada_n_filas'] ?? 0);
            if ($cada < 1) {
                $pos = (int) ($b['pos'] ?? 0);
                $cada = $pos >= 1 ? max(1, (int) ceil($pos / 3)) : 4;
            }
            $ad_guardado['splits'][] = [
                'etiqueta'     => $b['etiqueta'] ?? 'PROMO',
                'titulo'       => $b['titulo'] ?? '',
                'desc'         => $b['desc'] ?? '',
                'extra'        => $b['extra'] ?? '',
                'img_url'      => $b['img_url'] ?? '',
                'link'         => $b['link'] ?? '',
                'activo'       => $b['activo'] ?? true,
                'cada_n_filas' => max(1, min(20, $cada)),
            ];
            $adsDirty = true;
            continue;
        }
        $bannersNew[] = $b;
    }
    // Splits con `pos` (modelo viejo) → cada_n_filas
    foreach ($ad_guardado['splits'] as $si => $s) {
        $cada = (int) ($s['cada_n_filas'] ?? 0);
        if ($cada < 1) {
            $pos = (int) ($s['pos'] ?? 0);
            $cada = $pos >= 1 ? max(1, (int) ceil($pos / 3)) : 4;
            $ad_guardado['splits'][$si]['cada_n_filas'] = max(1, min(20, $cada));
            unset($ad_guardado['splits'][$si]['pos']);
            $adsDirty = true;
        } elseif (isset($s['pos'])) {
            unset($ad_guardado['splits'][$si]['pos']);
            $adsDirty = true;
        }
    }
    if ($adsDirty) {
        $ad_guardado['banners'] = array_values($bannersNew);
        $ad_guardado['splits'] = array_values($ad_guardado['splits']);
        file_put_contents(
            __DIR__ . '/ads.json',
            json_encode($ad_guardado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }
    try { $catalogo_local = $pdo->query("SELECT DISTINCT nombre, codigo FROM improgyp_catalogo WHERE publicado = 1 ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e) {}
}
elseif ($vista === 'pedidos') {
    try { $pedidos = $pdo->query("SELECT * FROM pedidos_b2b ORDER BY fecha DESC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e) {}
}
elseif ($vista === 'pedidos_publicos') {
    try { $pedidos_publicos = $pdo->query("SELECT * FROM pedidos_publicos ORDER BY fecha DESC")->fetchAll(PDO::FETCH_ASSOC); } catch(Exception $e) {}
}
function extraerTextos($html) {
    if (empty($html)) return ['', ''];
    preg_match('/<span[^>]*>(.*?)<\/span>/i', $html, $matches); 
    $resaltado = $matches[1] ?? '';
    $normal = trim(preg_replace('/<span[^>]*>.*?<\/span>/i', '', $html));
    $normal = trim(str_replace(["<br class='hidden md:block'>", '<br class="hidden md:block">', '<br>'], '', $normal));
    return [$normal, $resaltado];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMPROGYP OS | Central de Comando</title>
    <link rel="icon" type="image/png" href="favicon-app.png?v=5">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="components/documentacion/assets/doc.css">
    <script>window.IMPROGYP_CSRF_TOKEN = <?= json_encode($csrf_token) ?>;</script>
    <style>
        :root {
            --bg-body: #F1F5F9;
            --bg-aside: #FFFFFF;
            --bg-card: #FFFFFF;
            --border-base: #E2E8F0;
            --text-title: #0F172A;
            --text-body: #475569;
            --accent: #1B263B;
        }

        body { background-color: var(--bg-body); color: var(--text-body); }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 10px; }

        /* Estilos Globales Elite */
        .glass-card {
            background: #FFFFFF;
            border: 1px solid #F1F5F9;
            border-radius: 2rem;
            position: relative;
            overflow: hidden;
        }

        .premium-input {
            background-color: #F8FAFC !important;
            border: 1px solid #E2E8F0 !important;
            color: #0F172A !important;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .premium-input:focus {
            background-color: #FFFFFF !important;
            border-color: #1B263B !important;
            box-shadow: 0 0 0 4px rgba(27, 38, 59, 0.08) !important;
            outline: none;
        }

        /* Overrides para asegurar pureza del diseño */
        .text-slate-900 { color: #0F172A !important; }
        .text-slate-800 { color: #1E293B !important; }
        .text-slate-700 { color: #334155 !important; }
        .text-slate-600 { color: #475569 !important; }
        .text-slate-500 { color: #64748B !important; }
        .text-slate-400 { color: #94A3B8 !important; }

        /* Forzar texto blanco en botones verdes */
        button[class*="bg-[#1B263B]"], 
        .bg-[#1B263B] { color: white !important; }

        .nav-collapse-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0.75rem 1rem;
            border-radius: 0.5rem;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.15s, color 0.15s;
        }
        .nav-collapse-trigger:hover { background: #f8fafc; color: #1B263B; }
        .nav-collapse.is-open .nav-collapse-chevron { transform: rotate(180deg); }
        .nav-collapse-chevron {
            color: #94a3b8;
            font-size: 10px;
            transition: transform 0.2s ease;
            flex-shrink: 0;
        }
        .nav-collapse-panel {
            display: grid;
            grid-template-rows: 0fr;
            transition: grid-template-rows 0.22s ease;
        }
        .nav-collapse.is-open .nav-collapse-panel { grid-template-rows: 1fr; }
        .nav-collapse-panel-inner {
            overflow: hidden;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            min-height: 0;
            padding-top: 0.125rem;
        }
        .nav-collapse-panel-inner a { margin-left: 18px; }
        a.nav-idle { color: #64748b; }
    </style>
</head>
<body class="bg-slate-50 text-slate-700 font-sans flex h-screen overflow-hidden selection:bg-[#1B263B] selection:text-white">

    <aside class="w-64 bg-white text-slate-700 flex flex-col border-r border-slate-200 z-20">
        <div class="p-6 border-b border-slate-100 flex items-center justify-center">
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">IMPROGYP <span class="text-[#1B263B] font-light">OS</span></h2>
        </div>
        <nav class="p-4 flex flex-col gap-2 flex-1 overflow-y-auto custom-scrollbar">
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest px-4 mt-2 mb-1">Público (B2C)</p>
            <?php $fila = menuFila(in_array($vista, ['radar', 'inventario_fantasma'], true), 'indigo'); ?>
            <a href="?view=radar" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-chart-pie w-4 <?= $fila['icono'] ?>"></i> Radar de ventas
            </a>
            <?php $fila = menuFila($vista === 'pedidos_publicos', 'sky'); ?>
            <a href="?view=pedidos_publicos" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-cart-shopping w-4 <?= $fila['icono'] ?>"></i> Pedidos públicos <span class="text-[9px] bg-sky-100 text-sky-700 px-1.5 py-0.5 rounded ml-auto">IA</span>
            </a>
            <?php $fila = menuFila($vista === 'catalogo', 'blue'); ?>
            <a href="?view=catalogo" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-boxes-stacked w-4 <?= $fila['icono'] ?>"></i> Productos
            </a>
            <?php $fila = menuFila($vista === 'ads', 'amber'); ?>
            <a href="?view=ads" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-bullhorn w-4 <?= $fila['icono'] ?>"></i> Gestor de pautas
            </a>
            <?php $fila = menuFila($vista === 'marketing', 'fuchsia'); ?>
            <a href="?view=marketing" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-wand-magic-sparkles w-4 <?= $fila['icono'] ?>"></i> Marketing IA
            </a>
            <?php $fila = menuFila($vista === 'seo', 'emerald'); ?>
            <a href="?view=seo" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-magnifying-glass-chart w-4 <?= $fila['icono'] ?>"></i> SEO dinámico
            </a>
            <div class="nav-collapse<?= $menu_apariencia_abierto ? ' is-open' : '' ?>" data-nav-collapse="improgyp_nav_apariencia">
                <button type="button" class="nav-collapse-trigger" aria-expanded="<?= $menu_apariencia_abierto ? 'true' : 'false' ?>" aria-controls="nav-panel-apariencia">
                    <span class="flex items-center gap-3">
                        <i class="fa-solid fa-palette w-4 text-violet-500"></i>
                        Apariencia web
                    </span>
                    <i class="fa-solid fa-chevron-down nav-collapse-chevron" aria-hidden="true"></i>
                </button>
                <div id="nav-panel-apariencia" class="nav-collapse-panel">
                    <div class="nav-collapse-panel-inner">
                        <?php $fila = menuFila($vista === 'apariencia' && in_array($sub_vista, ['home', 'portada', 'secciones'], true), 'violet'); ?>
                        <a href="?view=apariencia&sub=home" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                            <i class="fa-solid fa-house-chimney w-4 <?= $fila['icono'] ?>"></i> Editor del home
                        </a>
                        <?php $fila = menuFila($vista === 'apariencia' && $sub_vista === 'megamenu', 'violet'); ?>
                        <a href="?view=apariencia&sub=megamenu" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                            <i class="fa-solid fa-bars-staggered w-4 <?= $fila['icono'] ?>"></i> Megamenú B2C
                        </a>
                        <?php $fila = menuFila($vista === 'apariencia' && $sub_vista === 'blog', 'orange'); ?>
                        <a href="?view=apariencia&sub=blog" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                            <i class="fa-solid fa-square-rss w-4 <?= $fila['icono'] ?>"></i> Apariencia blog
                        </a>
                        <?php $fila = menuFila($vista === 'apariencia' && $sub_vista === 'redes', 'rose'); ?>
                        <a href="?view=apariencia&sub=redes" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                            <i class="fa-solid fa-share-nodes w-4 <?= $fila['icono'] ?>"></i> Redes sociales
                        </a>
                        <?php $fila = menuFila($vista === 'blog', 'orange'); ?>
                        <a href="?view=blog" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                            <i class="fa-solid fa-pen-nib w-4 <?= $fila['icono'] ?>"></i> Gestor de blog
                        </a>
                    </div>
                </div>
            </div>
            <?php $fila = menuFila($vista === 'locales', 'cyan'); ?>
            <a href="?view=locales" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-map-location-dot w-4 <?= $fila['icono'] ?>"></i> Red de sucursales
            </a>
            
            <?php if (improgyp_b2b_admin_ver_modulo()): ?>
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest px-4 mt-6 mb-1">Mayoristas (B2B)<?php if (!improgyp_b2b_publico_activo()): ?> <span class="text-amber-500">· OFF</span><?php endif; ?></p>
            <?php $fila = menuFila($vista === 'distribuidores', 'emerald'); ?>
            <a href="?view=distribuidores" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-users-gear w-4 <?= $fila['icono'] ?>"></i> Clientes VIP
            </a>
            <?php $fila = menuFila($vista === 'pedidos', 'sky'); ?>
            <a href="?view=pedidos" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 text-sm transition-colors">
                <i class="fa-solid fa-file-invoice-dollar w-4 <?= $fila['icono'] ?>"></i> Pedidos B2B <span class="text-[9px] uppercase bg-sky-100 text-sky-700 px-1.5 py-0.5 rounded ml-auto">Nuevo</span>
            </a>
            <?php endif; ?>
            
            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1 px-4 mt-6">Sala de Máquinas</p>
            <?php $fila = menuFila($vista === 'sistema', 'teal'); ?>
            <a href="?view=sistema" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 transition-colors text-sm">
                <i class="fa-solid fa-toggle-on w-4 <?= $fila['icono'] ?>"></i> Estado del sistema
            </a>
            <?php $fila = menuFila($vista === 'ayuda', 'indigo'); ?>
            <a href="?view=ayuda" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 transition-colors text-sm">
                <i class="fa-solid fa-book-open-reader w-4 <?= $fila['icono'] ?>"></i> Documentación <span class="text-[9px] uppercase bg-indigo-50 text-indigo-600 px-1.5 py-0.5 rounded ml-auto">Ayuda</span>
            </a>
            <?php if (isset($_SESSION['admin_rol']) && $_SESSION['admin_rol'] === 'master'): ?>
                <?php $fila = menuFila($vista === 'usuarios', 'amber'); ?>
                <a href="?view=usuarios" class="<?= $fila['row'] ?> px-4 py-3 rounded-lg font-medium border-l-2 flex items-center gap-3 transition-colors text-sm">
                    <i class="fa-solid fa-user-shield w-4 <?= $fila['icono'] ?>"></i> Gestión de usuarios
                </a>
            <?php endif; ?>
        </nav>
        <div class="p-4 border-t border-slate-100 flex flex-col gap-3">
            <a href="?logout=1" class="w-full flex items-center justify-center gap-2 text-slate-400 hover:text-rose-500 text-sm font-semibold transition-colors py-2">
                <i class="fa-solid fa-power-off"></i> Salir
            </a>
        </div>
    </aside>

    <main class="flex-1 p-8 overflow-y-auto relative custom-scrollbar pb-32">
        <div class="absolute top-0 left-1/4 w-96 h-96 bg-[#1B263B] rounded-full mix-blend-screen filter blur-[128px] opacity-5 pointer-events-none"></div>

        <?php if ($vista !== 'ayuda'): ?>
        <header class="mb-10 border-b border-slate-100 pb-8 flex justify-between items-end relative z-10">
            <div>
                <h1 class="text-4xl font-black text-slate-900 tracking-tighter uppercase">
                    <?php 
                        if($vista=='marketing') echo 'Marketing <span class="text-[#1B263B] font-light">IA</span>'; 
                        elseif($vista=='seo') echo 'SEO <span class="text-[#1B263B] font-light">Dinámico</span>'; 
                        elseif($vista=='radar') echo 'Radar de <span class="text-[#1B263B] font-light">Ventas</span>';
                        elseif($vista=='inventario_fantasma') echo 'Limpieza de <span class="text-[#1B263B] font-light">Inventario</span>';
                        elseif($vista=='distribuidores') echo 'Directorio <span class="text-[#1B263B] font-light">VIP</span>'; 
                        elseif($vista=='sistema') echo 'Estado del <span class="text-[#1B263B] font-light">Sistema</span>'; 
                        elseif($vista=='ads') echo 'Gestor de <span class="text-[#1B263B] font-light">Pautas</span>'; 
                        elseif($vista=='usuarios') echo 'Gestión de <span class="text-[#1B263B] font-light">Usuarios</span>';
                        elseif($vista=='pedidos') echo 'Gestión de <span class="text-[#1B263B] font-light">Pedidos B2B</span>';
                        elseif($vista=='pedidos_publicos') echo 'Gestión de <span class="text-[#1B263B] font-light">Pedidos Públicos</span>';
                        elseif($vista=='locales') echo 'Red de <span class="text-[#1B263B] font-light">Sucursales</span>';
                        else echo 'Inventario <span class="text-[#1B263B] font-light">Web</span>'; 
                    ?>
                </h1>
            </div>
            <div class="flex gap-3">
                <?php if ($vista === 'catalogo' || $vista === ''): ?>
                    <button type="button" onclick="abrirModalBulk()" class="bg-[#1B263B] hover:bg-[#0E75AE] text-white px-4 py-2 rounded-lg text-sm font-black flex items-center gap-2 transition-all active:scale-95 group">
                        <i class="fa-solid fa-file-csv"></i> Actualización masiva (CSV)
                    </button>
                <?php endif; ?>
                <a href="index.php" target="_blank" class="bg-white hover:bg-slate-50 text-slate-400 hover:text-slate-900 px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-widest flex items-center gap-3 border border-slate-100 transition-all">
                    <i class="fa-solid fa-store text-[#1B263B] text-sm"></i> Ver Tienda
                </a>
            </div>
        </header>
        <?php endif; ?>

        <?php if($vista === 'ads'): ?>
            <?php include __DIR__ . '/components/dashboard_ads.php'; ?>

        <?php elseif($vista === 'sistema'): ?>
            <?php include __DIR__ . '/components/dashboard_sistema.php'; ?>

        <?php elseif($vista === 'locales'): ?>
            <?php include __DIR__ . '/components/dashboard_locales.php'; ?>

        <?php elseif($vista === 'radar'): ?>
            <?php include __DIR__ . '/components/dashboard_radar.php'; ?>

        <?php elseif($vista === 'inventario_fantasma'): ?>
            <?php include __DIR__ . '/components/dashboard_inventario_fantasma.php'; ?>

        <?php elseif($vista === 'apariencia'): ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] === 'guardado'): ?>
                <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 p-4 rounded-lg mb-6 text-sm font-bold"><i class="fa-solid fa-circle-check"></i> Megamenú guardado.</div>
            <?php endif; ?>
            <?php if ($sub_vista === 'home' || $sub_vista === 'portada' || $sub_vista === 'secciones'): ?>
                <?php include __DIR__ . '/components/apariencia_home.php'; ?>
            <?php elseif ($sub_vista === 'megamenu'): ?>
                <?php include __DIR__ . '/components/apariencia_megamenu.php'; ?>
            <?php elseif ($sub_vista === 'blog'): ?>
                <?php include __DIR__ . '/components/apariencia_blog.php'; ?>
            <?php elseif ($sub_vista === 'redes'): ?>
                <?php include __DIR__ . '/components/apariencia_redes.php'; ?>
            <?php endif; ?>

        <?php elseif($vista === 'blog'): ?>
            <?php include __DIR__ . '/components/dashboard_blog.php'; ?>

        <?php elseif($vista === 'seo'): ?>
            <?php include __DIR__ . '/components/dashboard_seo.php'; ?>

        <?php elseif($vista === 'catalogo'): ?>
            <?php include __DIR__ . '/components/dashboard_catalogo.php'; ?>

        <?php elseif($vista === 'distribuidores'): ?>
            <?php include __DIR__ . '/components/dashboard_distribuidores.php'; ?>

        <?php elseif($vista === 'marketing'): ?>
            <?php include __DIR__ . '/components/dashboard_marketing.php'; ?>

        <?php elseif($vista === 'usuarios'): ?>
            <?php include __DIR__ . '/components/dashboard_usuarios.php'; ?>

        <?php elseif($vista === 'pedidos'): ?>
            <?php include __DIR__ . '/components/dashboard_pedidos.php'; ?>

        <?php elseif ($vista === 'ayuda'): ?>
            <?php include __DIR__ . '/components/documentacion/vista.php'; ?>

        <?php elseif($vista === 'pedidos_publicos'): ?>
            <?php include __DIR__ . '/components/dashboard_pedidos_publicos.php'; ?>

        <?php endif; ?>
    </main>

    <?php if ($vista === 'catalogo' || $vista === ''): ?>
        <?php include __DIR__ . '/components/dashboard_catalogo_modals.php'; ?>
    <?php endif; ?>

    <script>
        /* GESTIÓN DE LOCALES */
        function localImagenPreview(url) {
            const wrap = document.getElementById('local-imagen-preview-wrap');
            const img = document.getElementById('local-imagen-preview');
            const quitar = document.getElementById('local-quitar-imagen');
            if (!wrap || !img) return;
            if (url) {
                img.src = url;
                wrap.classList.remove('hidden');
            } else {
                img.removeAttribute('src');
                wrap.classList.add('hidden');
            }
            if (quitar) quitar.checked = false;
        }
        function abrirModalLocal() { 
            document.getElementById('modal-local-titulo').innerText = 'Nueva Sucursal';
            document.getElementById('local-id').value = '';
            document.getElementById('local-imagen-actual').value = '';
            document.getElementById('modal-local').querySelector('form').reset();
            localImagenPreview('');
            const fileIn = document.getElementById('local-imagen-file');
            if (fileIn) fileIn.value = '';
            const m = document.getElementById('modal-local'); 
            m.classList.remove('hidden'); 
            setTimeout(()=> { m.classList.remove('opacity-0'); document.getElementById('modal-local-content').classList.remove('scale-95'); }, 10); 
        }
        function cerrarModalLocal() { 
            const m = document.getElementById('modal-local'); 
            m.classList.add('opacity-0'); 
            document.getElementById('modal-local-content').classList.add('scale-95'); 
            setTimeout(()=> m.classList.add('hidden'), 300); 
        }
        function editarLocal(data) {
            document.getElementById('modal-local-titulo').innerText = 'Editar Sucursal';
            document.getElementById('local-id').value = data.id || '';
            document.getElementById('local-nombre').value = data.nombre || '';
            document.getElementById('local-ciudad').value = data.ciudad || '';
            const covEl = document.getElementById('local-cobertura');
            if (covEl) covEl.value = Array.isArray(data.cobertura) ? data.cobertura.join(', ') : (data.cobertura || '');
            document.getElementById('local-direccion').value = data.direccion || '';
            document.getElementById('local-whatsapp').value = data.whatsapp || '';
            document.getElementById('local-telefono').value = data.telefono || '';
            document.getElementById('local-email').value = data.email || '';
            document.getElementById('local-lat').value = data.lat || '';
            document.getElementById('local-lng').value = data.lng || '';
            document.getElementById('local-maps').value = data.maps || '';
            document.getElementById('local-whatsapp-msj').value = data.whatsapp_msj || '';
            document.getElementById('local-horario').value = data.horario || '';
            document.getElementById('local-imagen-actual').value = data.imagen || '';
            localImagenPreview(data.imagen_preview || data.imagen || '');
            const fileIn = document.getElementById('local-imagen-file');
            if (fileIn) fileIn.value = '';
            const quitar = document.getElementById('local-quitar-imagen');
            if (quitar) quitar.checked = false;

            const m = document.getElementById('modal-local'); 
            m.classList.remove('hidden'); 
            setTimeout(()=> { m.classList.remove('opacity-0'); document.getElementById('modal-local-content').classList.remove('scale-95'); }, 10); 
        }
        (function () {
            const fileIn = document.getElementById('local-imagen-file');
            if (fileIn) {
                fileIn.addEventListener('change', function () {
                    const f = fileIn.files && fileIn.files[0];
                    if (!f) return;
                    localImagenPreview(URL.createObjectURL(f));
                    const q = document.getElementById('local-quitar-imagen');
                    if (q) q.checked = false;
                });
            }
        })();
        function confirmarEliminarLocal(id) {
            if (confirm('¿Estás seguro de eliminar esta sucursal? Esta acción no se puede deshacer.')) {
                document.getElementById('input-eliminar-local').value = id;
                document.getElementById('form-eliminar-local').submit();
            }
        }

        function abrirModalCats() { const m = document.getElementById('modal-cats'); m.classList.remove('hidden'); setTimeout(()=> { m.classList.remove('opacity-0'); document.getElementById('modal-cats-content').classList.remove('scale-95'); }, 10); }
        function cerrarModalCats() { const m = document.getElementById('modal-cats'); m.classList.add('opacity-0'); document.getElementById('modal-cats-content').classList.add('scale-95'); setTimeout(()=> m.classList.add('hidden'), 300); }
        
        function abrirModalMarcas() { const m = document.getElementById('modal-marcas'); m.classList.remove('hidden'); setTimeout(()=> { m.classList.remove('opacity-0'); document.getElementById('modal-marcas-content').classList.remove('scale-95'); }, 10); }
        function cerrarModalMarcas() { const m = document.getElementById('modal-marcas'); m.classList.add('opacity-0'); document.getElementById('modal-marcas-content').classList.add('scale-95'); setTimeout(()=> m.classList.add('hidden'), 300); }

        // --- GESTIÓN DE PAUTAS (REPEATER) ---
        let videoCounter = <?= isset($videos) && is_array($videos) ? count($videos) : 1 ?>;
        let splitCounter = <?= isset($splits) && is_array($splits) ? count($splits) : 1 ?>;
        let bannerCounter = <?= (isset($banners) && is_array($banners)) ? count($banners) : 1 ?>;

        function agregarFilaVideo() {
            const contenedor = document.getElementById('contenedor-videos');
            const totalActual = contenedor.querySelectorAll('.video-row').length;
            if (totalActual >= 6) { alert('Máximo 6 videos permitidos.'); return; }

            const html = `
                <div class="bg-slate-50 border border-slate-100 rounded-[2rem] p-6 relative group hover:border-[#1B263B]/30 transition-all video-row animate-fade-in shadow-sm hover:shadow-md">
                    <div class="absolute top-4 right-4 flex gap-2">
                        <label class="relative inline-flex items-center cursor-pointer scale-75">
                            <input type="checkbox" name="video_activo[${videoCounter}]" class="sr-only peer" checked>
                            <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-[#1B263B] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                        <button type="button" onclick="this.closest('.video-row').remove()" class="text-slate-300 hover:text-rose-500 transition-colors"><i class="fa-solid fa-trash"></i></button>
                    </div>
                    <div class="space-y-4 pt-2">
                        <div class="aspect-video bg-slate-100 border-2 border-dashed border-slate-200 rounded-2xl flex flex-col items-center justify-center text-slate-300 gap-2 mb-4">
                            <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                            <span class="text-[10px] font-bold uppercase tracking-widest">Nuevo Video</span>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Archivo MP4/WebM</label>
                            <input type="file" name="video_archivo[${videoCounter}]" accept="video/mp4, video/webm" class="w-full text-[10px] file:bg-[#1B263B]/10 file:text-[#1B263B] file:border-0 file:rounded-lg file:px-3 file:py-1 file:font-black cursor-pointer">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Posición (Card #)</label>
                                <input type="number" name="video_pos[${videoCounter}]" placeholder="Ej: 4" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Link de Destino</label>
                                <input type="text" name="video_link[${videoCounter}]" list="productos_lista" placeholder="Producto o URL" class="w-full premium-input rounded-xl px-4 py-2 text-xs">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            contenedor.insertAdjacentHTML('beforeend', html);
            videoCounter++;
        }

        function agregarFilaSplit() {
            const contenedor = document.getElementById('contenedor-splits');
            const totalActual = contenedor.querySelectorAll('.split-row').length;
            if (totalActual >= 6) { alert('Máximo 6 splits permitidos.'); return; }

            const html = `
                <div class="bg-slate-50 border border-slate-100 rounded-[2rem] p-6 relative group hover:border-indigo-400/30 transition-all split-row animate-fade-in shadow-sm hover:shadow-md">
                    <div class="absolute top-4 right-4 flex gap-2 z-10">
                        <label class="relative inline-flex items-center cursor-pointer scale-75">
                            <input type="checkbox" name="split_activo[${splitCounter}]" class="sr-only peer" checked>
                            <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-indigo-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                        <button type="button" onclick="this.closest('.split-row').remove()" class="text-slate-300 hover:text-rose-500 transition-colors"><i class="fa-solid fa-trash"></i></button>
                    </div>
                    <input type="hidden" name="split_img_actual[${splitCounter}]" value="">
                    <div class="space-y-3 pt-2">
                        <div class="aspect-[4/3] bg-slate-100 border-2 border-dashed border-slate-200 rounded-2xl flex flex-col items-center justify-center text-slate-300 gap-2 mb-2">
                            <i class="fa-solid fa-image text-2xl"></i>
                            <span class="text-[10px] font-bold uppercase tracking-widest">Nuevo Split</span>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Imagen</label>
                            <input type="file" name="split_img[${splitCounter}]" accept="image/*" class="w-full text-[10px] file:bg-indigo-50 file:text-indigo-700 file:border-0 file:rounded-lg file:px-3 file:py-1 file:font-black cursor-pointer">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">En la fila N</label>
                                <input type="number" name="split_cada_n_filas[${splitCounter}]" min="1" max="20" value="4" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Etiqueta</label>
                                <input type="text" name="split_etiqueta[${splitCounter}]" value="PROMO" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black text-indigo-600">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Título</label>
                            <input type="text" name="split_titulo[${splitCounter}]" class="w-full premium-input rounded-xl px-4 py-2 text-sm font-black">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Descripción</label>
                            <textarea name="split_desc[${splitCounter}]" rows="2" class="w-full premium-input rounded-xl px-3 py-2 text-xs"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">CTA</label>
                                <input type="text" name="split_extra[${splitCounter}]" placeholder="Ver más" class="w-full premium-input rounded-xl px-3 py-2 text-xs font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Link</label>
                                <input type="text" name="split_link[${splitCounter}]" value="https://wa.me/593991754887" class="w-full premium-input rounded-xl px-3 py-2 text-xs">
                            </div>
                        </div>
                    </div>
                </div>
            `;
            contenedor.insertAdjacentHTML('beforeend', html);
            splitCounter++;
        }

        function agregarFilaBanner() {
            const contenedor = document.getElementById('contenedor-banners');
            const totalActual = contenedor.querySelectorAll('.banner-row').length;
            if (totalActual >= 6) { alert('Máximo 6 banners permitidos.'); return; }

            const html = `
                <div class="bg-slate-50 border border-slate-100 rounded-[2.5rem] p-8 relative group hover:border-blue-400/30 transition-all banner-row animate-fade-in shadow-sm hover:shadow-md">
                    <div class="absolute top-6 right-8 flex gap-3">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="banner_activo[${bannerCounter}]" class="sr-only peer" checked>
                            <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-blue-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                        </label>
                        <button type="button" onclick="this.closest('.banner-row').remove()" class="text-slate-300 hover:text-rose-500 transition-colors"><i class="fa-solid fa-trash-can shadow-sm"></i></button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <input type="hidden" name="banner_estilo[${bannerCounter}]" value="respiracion">
                        <div class="lg:col-span-1">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Cada N filas</label>
                            <input type="number" name="banner_cada_n_filas[${bannerCounter}]" min="1" max="20" value="4" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black">
                        </div>
                        <div class="lg:col-span-3">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1 italic">Etiqueta (Pill)</label>
                            <input type="text" name="banner_etiqueta[${bannerCounter}]" value="PROMO" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black text-blue-600">
                        </div>
                        <div class="lg:col-span-4 banner-field-group">
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                <div class="lg:col-span-2">
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Título Principal</label>
                                    <input type="text" name="banner_titulo[${bannerCounter}]" class="w-full premium-input rounded-xl px-4 py-2 text-sm font-black text-slate-900">
                                </div>
                                <div class="lg:col-span-2">
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Texto del botón (CTA)</label>
                                    <input type="text" name="banner_extra[${bannerCounter}]" placeholder="Ej: Consultar envíos" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-bold">
                                </div>
                                <div class="lg:col-span-2">
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Link o WhatsApp</label>
                                    <input type="text" name="banner_link[${bannerCounter}]" value="https://wa.me/593991754887" class="w-full premium-input rounded-xl px-4 py-2 text-xs">
                                </div>
                                <div class="lg:col-span-4">
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Descripción</label>
                                    <textarea name="banner_desc[${bannerCounter}]" rows="2" class="w-full premium-input rounded-2xl px-4 py-3 text-xs leading-relaxed"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            contenedor.insertAdjacentHTML('beforeend', html);
            bannerCounter++;
        }

        function confirmarEliminarImpulso(nombre) {
            if (confirm('¿Seguro que deseas quitar el impulso a "' + nombre + '"? Esto hará que deje de aparecer como sugerencia TOP.')) {
                document.getElementById('input-eliminar-impulso').value = nombre;
                document.getElementById('form-eliminar-impulso').submit();
            }
        }

        document.querySelectorAll('[data-nav-collapse]').forEach((group) => {
            const key = group.getAttribute('data-nav-collapse');
            const trigger = group.querySelector('.nav-collapse-trigger');
            const panel = group.querySelector('.nav-collapse-panel');
            if (!trigger || !panel) return;

            const forzarAbierto = group.classList.contains('is-open');
            if (!forzarAbierto && key) {
                const stored = localStorage.getItem(key);
                if (stored === 'open') group.classList.add('is-open');
                if (stored === 'closed') group.classList.remove('is-open');
            }

            const syncAria = () => {
                const abierto = group.classList.contains('is-open');
                trigger.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            };
            syncAria();

            trigger.addEventListener('click', () => {
                group.classList.toggle('is-open');
                syncAria();
                if (key) {
                    localStorage.setItem(key, group.classList.contains('is-open') ? 'open' : 'closed');
                }
            });
        });
    </script>

    <?php if (in_array($vista, ['radar', 'inventario_fantasma'], true)): ?>
        <?php include __DIR__ . '/components/inventario_fantasma_script.php'; ?>
    <?php endif; ?>

</body>
</html>