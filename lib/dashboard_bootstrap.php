<?php
/**
 * Bootstrap del dashboard IMPROGYP: helpers, .env, PDO y schema.
 * Usado por dashboard.php (Fase 1 modular).
 */

if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__));
}

function getCleanImgUrl($ruta)
{
    if (!$ruta) {
        return 'favicon-app.png?v=5';
    }
    if (strpos($ruta, 'http') === 0) {
        return $ruta;
    }
    return ltrim(str_replace('./', '', $ruta), '/');
}

/**
 * Borra físicamente un archivo de imagen si existe y no es la imagen por defecto.
 */
function borrarFotoFisica($ruta)
{
    if (!is_string($ruta) || $ruta === '' || strpos($ruta, 'http') === 0 || $ruta === 'favicon-app.png' || $ruta === 'favicon-app.png?v=5') {
        return;
    }
    $limpia = ltrim(str_replace('\\', '/', $ruta), '/');
    if (strpos($limpia, '..') !== false) {
        return;
    }
    $ruta_absoluta = realpath(IMPROGYP_ROOT . '/' . $limpia);
    if ($ruta_absoluta === false || !is_file($ruta_absoluta)) {
        return;
    }
    $permitidos = ['img_catalogo', 'ads_media', 'uploads', 'img_seo'];
    $enPermitido = false;
    foreach ($permitidos as $dir) {
        $base = realpath(IMPROGYP_ROOT . '/' . $dir);
        if ($base !== false && strpos($ruta_absoluta, $base . DIRECTORY_SEPARATOR) === 0) {
            $enPermitido = true;
            break;
        }
    }
    if ($enPermitido) {
        @unlink($ruta_absoluta);
    }
}

function cargarEnv($ruta)
{
    if (!file_exists($ruta)) {
        return false;
    }
    $lineas = file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $env = [];
    foreach ($lineas as $linea) {
        if (strpos(trim($linea), '#') === 0 || strpos($linea, '=') === false) {
            continue;
        }
        list($nombre, $valor) = explode('=', $linea, 2);
        $env[trim($nombre)] = trim($valor);
    }
    return $env;
}

/**
 * @return array{env:array,pdo:PDO,csrf_token:string}
 */
function improgyp_dashboard_boot(): array
{
    $env = cargarEnv(IMPROGYP_ROOT . '/.env');
    if (!is_array($env)) {
        $env = [];
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['csrf_token'];

    $db_host = $env['DB_HOST'] ?? 'localhost';
    $db_port = $env['DB_PORT'] ?? '3306';
    $db_name = $env['DB_NAME'] ?? '';
    $db_user = $env['DB_USER'] ?? '';
    $db_pass = $env['DB_PASS'] ?? '';

    if (strpos($db_host, ':') !== false) {
        list($h, $p) = explode(':', $db_host);
        $dsn = "mysql:host=$h;port=$p;dbname=$db_name;charset=utf8mb4";
    } else {
        $dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";
    }

    try {
        $pdo = new PDO($dsn, $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        improgyp_dashboard_ensure_schema($pdo, $env);
    } catch (PDOException $e) {
        error_log('[IMPROGYP] Error de conexión BD: ' . $e->getMessage());
        http_response_code(500);
        die('Error de conexión con la base de datos.');
    }

    return [
        'env' => $env,
        'pdo' => $pdo,
        'csrf_token' => $csrf_token,
    ];
}

function improgyp_dashboard_ensure_schema(PDO $pdo, array $env): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios_admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        rol ENUM('master', 'gestor') DEFAULT 'gestor',
        activo TINYINT(1) DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    if ($pdo->query('SELECT COUNT(*) FROM usuarios_admin')->fetchColumn() == 0) {
        $admin_pass = $env['ADMIN_PASSWORD'] ?? null;
        if (!$admin_pass) {
            die('Configuración incompleta: ADMIN_PASSWORD no definido en .env');
        }
        $pass_inicial = password_hash($admin_pass, PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO usuarios_admin (usuario, password_hash, nombre, rol) VALUES (?, ?, ?, 'master')")
            ->execute(['admin', $pass_inicial, 'Administrador Maestro']);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS metricas_b2c (id INT AUTO_INCREMENT PRIMARY KEY, evento VARCHAR(50) NOT NULL, valor VARCHAR(255) NOT NULL, categoria VARCHAR(50) DEFAULT 'General', ip VARCHAR(45) DEFAULT NULL, region VARCHAR(100) DEFAULT 'Desconocida', fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_evento (evento), INDEX idx_categoria (categoria), INDEX idx_fecha (fecha))");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_b2b (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ruc_cliente VARCHAR(50) NOT NULL,
        nombre_cliente VARCHAR(100) NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        items_json LONGTEXT NOT NULL,
        status ENUM('pendiente', 'confirmado', 'despachado', 'cancelado') DEFAULT 'pendiente',
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS pedidos_publicos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        total DECIMAL(10,2) NOT NULL,
        items_json LONGTEXT NOT NULL,
        status ENUM('contacto_iniciado', 'completado', 'cancelado') DEFAULT 'contacto_iniciado',
        source VARCHAR(255) DEFAULT 'directo',
        ip VARCHAR(45) DEFAULT NULL,
        fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_pedidos_publicos_fecha (fecha),
        INDEX idx_pedidos_publicos_ip (ip)
    )");

    try {
        if (!$pdo->query("SHOW COLUMNS FROM pedidos_publicos LIKE 'ip'")->fetch()) {
            $pdo->exec("ALTER TABLE pedidos_publicos ADD COLUMN ip VARCHAR(45) DEFAULT NULL AFTER source");
        }
    } catch (Exception $e) {
    }
    try {
        if (!$pdo->query("SHOW INDEX FROM pedidos_publicos WHERE Key_name = 'idx_pedidos_publicos_fecha'")->fetch()) {
            $pdo->exec('ALTER TABLE pedidos_publicos ADD INDEX idx_pedidos_publicos_fecha (fecha)');
        }
    } catch (Exception $e) {
    }

    foreach (['categoria' => "VARCHAR(50) DEFAULT 'General' AFTER valor", 'ip' => 'VARCHAR(45) DEFAULT NULL AFTER categoria', 'region' => "VARCHAR(100) DEFAULT 'Desconocida' AFTER ip"] as $col => $def) {
        try {
            if (!$pdo->query("SHOW COLUMNS FROM metricas_b2c LIKE '$col'")->fetch()) {
                $pdo->exec("ALTER TABLE metricas_b2c ADD COLUMN $col $def");
            }
        } catch (Exception $e) {
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS b2b_historial_chat (id INT AUTO_INCREMENT PRIMARY KEY, ruc_cliente VARCHAR(50) NOT NULL, mensaje TEXT NOT NULL, remitente ENUM('cliente', 'ia') NOT NULL, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_ruc (ruc_cliente))");

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS sesiones_b2b (
            session_id VARCHAR(128) PRIMARY KEY,
            ruc_cliente VARCHAR(50),
            clic_whatsapp TINYINT(1) DEFAULT 0,
            gestionado_admin TINYINT(1) DEFAULT 0,
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $checkCol = $pdo->query("SHOW COLUMNS FROM sesiones_b2b LIKE 'gestionado_admin'")->fetch();
        if (!$checkCol) {
            $pdo->exec('ALTER TABLE sesiones_b2b ADD COLUMN gestionado_admin TINYINT(1) DEFAULT 0 AFTER clic_whatsapp');
        }
    } catch (Exception $e) {
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS metricas_cotizaciones (id INT AUTO_INCREMENT PRIMARY KEY, session_id VARCHAR(128), ruc_cliente VARCHAR(50), producto_nombre VARCHAR(255), cantidad INT, precio_unitario DECIMAL(10,2), subtotal DECIMAL(10,2), fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_session (session_id), INDEX idx_ruc (ruc_cliente))");

    try {
        if (!$pdo->query("SHOW COLUMNS FROM metricas_cotizaciones LIKE 'ruc_cliente'")->fetch()) {
            $pdo->exec('ALTER TABLE metricas_cotizaciones ADD COLUMN ruc_cliente VARCHAR(50) AFTER session_id, ADD INDEX idx_ruc (ruc_cliente)');
        }
    } catch (Exception $e) {
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS productos_impulsados (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre_producto VARCHAR(255) NOT NULL,
        fecha_limite DATETIME NOT NULL,
        UNIQUE KEY idx_nombre_unique (nombre_producto)
    )");
    try {
        if (!$pdo->query("SHOW INDEX FROM productos_impulsados WHERE Key_name = 'idx_nombre_unique'")->fetch()) {
            $pdo->exec('ALTER TABLE productos_impulsados ADD UNIQUE KEY idx_nombre_unique (nombre_producto)');
        }
    } catch (Exception $e) {
    }
    try {
        if (!$pdo->query("SHOW COLUMNS FROM metricas_b2c LIKE 'visitor_id'")->fetch()) {
            $pdo->exec('ALTER TABLE metricas_b2c ADD COLUMN visitor_id VARCHAR(36) DEFAULT NULL AFTER region, ADD INDEX idx_visitor_id (visitor_id)');
        }
    } catch (Exception $e) {
    }

    require_once IMPROGYP_ROOT . '/lib/blog_helpers.php';
    blog_ensure_table($pdo);
    blog_seed_if_empty($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS categorias_admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) UNIQUE NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS marcas_admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) UNIQUE NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS improgyp_catalogo (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(255) NOT NULL,
        codigo VARCHAR(100),
        marca VARCHAR(100),
        categoria VARCHAR(100),
        presentaciones_raw TEXT,
        desc_larga TEXT,
        imagen_url TEXT,
        publicado TINYINT(1) DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_categoria (categoria),
        INDEX idx_marca (marca),
        INDEX idx_codigo (codigo)
    )");
    try {
        if (!$pdo->query("SHOW COLUMNS FROM improgyp_catalogo LIKE 'codigo'")->fetch()) {
            $pdo->exec('ALTER TABLE improgyp_catalogo ADD COLUMN codigo VARCHAR(100) AFTER nombre, ADD INDEX idx_codigo (codigo)');
        }
        if (!$pdo->query("SHOW COLUMNS FROM improgyp_catalogo LIKE 'marca'")->fetch()) {
            $pdo->exec('ALTER TABLE improgyp_catalogo ADD COLUMN marca VARCHAR(100) AFTER codigo, ADD INDEX idx_marca (marca)');
        }
    } catch (Exception $e) {
    }

    require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';
    improgyp_catalogo_ensure_schema_variantes($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios_b2b (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ruc VARCHAR(50) UNIQUE NOT NULL,
        nombre VARCHAR(100) NOT NULL,
        pin VARCHAR(255) NOT NULL,
        descuento INT DEFAULT 0,
        telefono VARCHAR(20),
        activo TINYINT(1) DEFAULT 1,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ruc (ruc)
    )");

    if ($pdo->query('SELECT COUNT(*) FROM categorias_admin')->fetchColumn() == 0) {
        $db_cats = $pdo->query("SELECT DISTINCT categoria FROM improgyp_catalogo WHERE categoria != '' AND categoria IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
        $stmt_ins = $pdo->prepare('INSERT IGNORE INTO categorias_admin (nombre) VALUES (?)');
        foreach ($db_cats as $c) {
            $c = trim((string) $c);
            if ($c !== '') {
                $stmt_ins->execute([$c]);
            }
        }
    }

    $junk_cats = [
        'Balance y Equilibrio',
        'Entrenamiento',
        'Construcción Deportiva',
        'Salud Integral',
        'Salud cardiovascular y cerebrovascular',
        'Minerales',
        'Salud hepática',
        'Belleza y Cuidado Personal',
        'Aminos',
        'Vitaminas',
        'Salud digestiva',
        'Multivitaminas',
        'Otros',
    ];
    $stmt_del = $pdo->prepare('DELETE FROM categorias_admin WHERE nombre = ?');
    foreach ($junk_cats as $jc) {
        $stmt_del->execute([$jc]);
    }
}
