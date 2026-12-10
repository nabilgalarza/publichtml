<?php
/**
 * Productos variables (padre + variantes por medida/SKU).
 */
if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__));
}

if (!defined('IMPROGYP_IMAGEN_LADO_MAX')) {
    define('IMPROGYP_IMAGEN_LADO_MAX', 1200);
}
if (!defined('IMPROGYP_IMAGEN_WEBP_CALIDAD')) {
    define('IMPROGYP_IMAGEN_WEBP_CALIDAD', 75);
}

if (!function_exists('improgyp_catalogo_slugify')) {
    function improgyp_catalogo_slugify(string $nombre): string
    {
        $s = mb_strtolower(trim($nombre), 'UTF-8');
        $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        $s = trim($s, '-');
        return $s !== '' ? $s : 'producto-' . time();
    }
}

if (!function_exists('improgyp_catalogo_slug_unico')) {
    function improgyp_catalogo_slug_unico(PDO $pdo, string $nombre, int $excluirId = 0): string
    {
        $base = improgyp_catalogo_slugify($nombre);
        $slug = $base;
        $n = 2;
        while (true) {
            $sql = 'SELECT id FROM improgyp_catalogo WHERE slug = ?';
            $params = [$slug];
            if ($excluirId > 0) {
                $sql .= ' AND id <> ?';
                $params[] = $excluirId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            if (!$stmt->fetchColumn()) {
                return $slug;
            }
            $slug = $base . '-' . $n;
            $n++;
        }
    }
}

if (!function_exists('improgyp_imagenes_extra_decode')) {
    /** @return list<string> */
    function improgyp_imagenes_extra_decode(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $out = [];
        foreach ($decoded as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $out[] = $item;
            }
        }
        return $out;
    }
}

if (!function_exists('improgyp_imagenes_extra_encode')) {
    function improgyp_imagenes_extra_encode(array $paths): string
    {
        $clean = [];
        foreach ($paths as $p) {
            $p = trim((string) $p);
            if ($p !== '') {
                $clean[] = $p;
            }
        }
        return json_encode(array_values($clean), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

if (!function_exists('improgyp_gd_escalar_lado_max')) {
    /**
     * Deja el lado mayor en $maxLado px. No agranda. Conserva transparencia.
     *
     * @param \GdImage|resource $img
     * @return \GdImage|resource|false
     */
    function improgyp_gd_escalar_lado_max($img, int $maxLado = IMPROGYP_IMAGEN_LADO_MAX)
    {
        if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $w = imagesx($img);
        $h = imagesy($img);
        if ($w < 1 || $h < 1) {
            imagedestroy($img);
            return false;
        }
        if ($w <= $maxLado && $h <= $maxLado) {
            return $img;
        }
        $scale = $maxLado / max($w, $h);
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $nw, $nh, $transparent);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        return $dst;
    }
}

if (!function_exists('improgyp_gd_guardar_webp')) {
    /**
     * Escala y guarda WebP. Destruye el recurso GD.
     *
     * @param \GdImage|resource $img
     */
    function improgyp_gd_guardar_webp($img, string $rutaAbs, int $calidad = IMPROGYP_IMAGEN_WEBP_CALIDAD, int $maxLado = IMPROGYP_IMAGEN_LADO_MAX): bool
    {
        $img = improgyp_gd_escalar_lado_max($img, $maxLado);
        if ($img === false) {
            return false;
        }
        $ok = imagewebp($img, $rutaAbs, $calidad);
        imagedestroy($img);
        return $ok && is_file($rutaAbs) && filesize($rutaAbs) > 0;
    }
}

if (!function_exists('improgyp_catalogo_subir_imagen_webp')) {
    function improgyp_catalogo_subir_imagen_webp(array $file, string $nombreBase): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = $file['tmp_name'] ?? '';
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return null;
        }
        $img_gd = @imagecreatefromstring((string) file_get_contents($tmp));
        if ($img_gd === false) {
            return null;
        }
        $dir = IMPROGYP_ROOT . '/img_catalogo';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $stem = substr(preg_replace('/[^A-Za-z0-9\-]/', '_', strtolower($nombreBase)), 0, 20);
        $nombre_archivo = 'webp_' . time() . '_' . $stem . '.webp';
        $n = 0;
        while (is_file($dir . '/' . $nombre_archivo)) {
            $n++;
            $nombre_archivo = 'webp_' . time() . '_' . $stem . '_' . $n . '.webp';
        }
        $ruta_fisica = $dir . '/' . $nombre_archivo;
        if (!improgyp_gd_guardar_webp($img_gd, $ruta_fisica)) {
            return null;
        }

        return 'img_catalogo/' . $nombre_archivo;
    }
}

if (!function_exists('improgyp_catalogo_procesar_galeria_upload')) {
    /**
     * @return list<string> rutas relativas nuevas
     */
    function improgyp_catalogo_procesar_galeria_upload(string $nombreBase): array
    {
        if (!isset($_FILES['fotos_extra'])) {
            return [];
        }
        $files = $_FILES['fotos_extra'];
        $names = $files['name'] ?? [];
        if (!is_array($names)) {
            $r = improgyp_catalogo_subir_imagen_webp($files, $nombreBase);
            return $r ? [$r] : [];
        }
        $out = [];
        $n = count($names);
        for ($i = 0; $i < $n; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $one = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i] ?? 0,
            ];
            $r = improgyp_catalogo_subir_imagen_webp($one, $nombreBase . '-' . $i);
            if ($r) {
                $out[] = $r;
            }
        }
        return $out;
    }
}

if (!function_exists('improgyp_catalogo_variantes_listar')) {
    /**
     * @return list<array<string,mixed>>
     */
    function improgyp_catalogo_variantes_listar(PDO $pdo, int $parentId): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, etiqueta, codigo, precio, imagen_url, orden, publicado
             FROM improgyp_catalogo_variantes WHERE parent_id = ? AND publicado = 1
             ORDER BY orden ASC, id ASC'
        );
        $stmt->execute([$parentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('improgyp_catalogo_variantes_listar_admin')) {
    /** @return list<array<string,mixed>> */
    function improgyp_catalogo_variantes_listar_admin(PDO $pdo, int $parentId): array
    {
        $stmt = $pdo->prepare(
            'SELECT id, etiqueta, codigo, precio, imagen_url, orden, publicado
             FROM improgyp_catalogo_variantes WHERE parent_id = ?
             ORDER BY orden ASC, id ASC'
        );
        $stmt->execute([$parentId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('improgyp_catalogo_variante_codigo_ocupado')) {
    /** @param int $excluirParentId Variantes de este padre no cuentan (edición). */
    function improgyp_catalogo_variante_codigo_ocupado(PDO $pdo, string $codigo, int $excluirParentId = 0): bool
    {
        $codigo = trim($codigo);
        if ($codigo === '') {
            return false;
        }
        $sql = 'SELECT id FROM improgyp_catalogo_variantes WHERE codigo = ?';
        $params = [$codigo];
        if ($excluirParentId > 0) {
            $sql .= ' AND parent_id <> ?';
            $params[] = $excluirParentId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetchColumn()) {
            return true;
        }
        $stmt2 = $pdo->prepare("SELECT id FROM improgyp_catalogo WHERE codigo = ? AND (tipo IS NULL OR tipo = 'simple')");
        $stmt2->execute([$codigo]);

        return (bool) $stmt2->fetchColumn();
    }
}

if (!function_exists('improgyp_catalogo_guardar_variantes_post')) {
    /**
     * Reemplaza variantes del padre desde POST var_etiqueta[], var_codigo[], var_precio[], var_orden[].
     *
     * @return array{ok:bool,error?:string}
     */
    function improgyp_catalogo_guardar_variantes_post(PDO $pdo, int $parentId, bool $esEdicion = false): array
    {
        $etiquetas = $_POST['var_etiqueta'] ?? [];
        $codigos = $_POST['var_codigo'] ?? [];
        $precios = $_POST['var_precio'] ?? [];
        $ordenes = $_POST['var_orden'] ?? [];

        if (!is_array($etiquetas)) {
            return ['ok' => false, 'error' => 'Variantes inválidas.'];
        }

        $filas = [];
        foreach ($etiquetas as $i => $etiqueta) {
            $etiqueta = trim((string) $etiqueta);
            $codigo = trim((string) ($codigos[$i] ?? ''));
            if ($etiqueta === '' && $codigo === '') {
                continue;
            }
            if ($etiqueta === '' || $codigo === '') {
                return ['ok' => false, 'error' => 'Cada variante requiere medida y código.'];
            }
            $precioRaw = trim((string) ($precios[$i] ?? ''));
            $precio = $precioRaw !== '' ? preg_replace('/[^\d.]/', '', $precioRaw) : null;
            $orden = (int) ($ordenes[$i] ?? $i);
            $filas[] = [
                'etiqueta' => $etiqueta,
                'codigo' => $codigo,
                'precio' => $precio !== '' ? $precio : null,
                'orden' => $orden,
            ];
        }

        if ($filas === []) {
            return ['ok' => false, 'error' => 'Añade al menos una variante (medida + código).'];
        }

        $codigosUsados = [];
        $excluirParent = $esEdicion ? $parentId : 0;
        foreach ($filas as $f) {
            if (isset($codigosUsados[$f['codigo']])) {
                return ['ok' => false, 'error' => 'Código duplicado en variantes: ' . $f['codigo']];
            }
            $codigosUsados[$f['codigo']] = true;
            if (improgyp_catalogo_variante_codigo_ocupado($pdo, $f['codigo'], $excluirParent)) {
                return ['ok' => false, 'error' => 'El código ya existe: ' . $f['codigo']];
            }
        }

        $pdo->prepare('DELETE FROM improgyp_catalogo_variantes WHERE parent_id = ?')->execute([$parentId]);

        $ins = $pdo->prepare(
            'INSERT INTO improgyp_catalogo_variantes (parent_id, etiqueta, codigo, precio, imagen_url, orden, publicado)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($filas as $f) {
            $ins->execute([
                $parentId,
                $f['etiqueta'],
                $f['codigo'],
                $f['precio'],
                '',
                $f['orden'],
            ]);
        }

        return ['ok' => true];
    }
}

if (!function_exists('improgyp_catalogo_guardar_variantes_filas')) {
    /**
     * Reemplaza variantes del padre desde filas estructuradas (CSV maestro, scripts).
     *
     * @param list<array{etiqueta:string,codigo:string,precio?:?string,imagen?:string,orden?:int}> $filas
     * @return array{ok:bool,error?:string}
     */
    function improgyp_catalogo_guardar_variantes_filas(PDO $pdo, int $parentId, array $filas, bool $esEdicion = true): array
    {
        if ($filas === []) {
            return ['ok' => false, 'error' => 'Añade al menos una variante (medida + código).'];
        }

        $norm = [];
        $codigosUsados = [];
        $excluirParent = $esEdicion ? $parentId : 0;
        foreach ($filas as $i => $f) {
            $etiqueta = trim((string) ($f['etiqueta'] ?? ''));
            $codigo = trim((string) ($f['codigo'] ?? ''));
            if ($etiqueta === '' || $codigo === '') {
                return ['ok' => false, 'error' => 'Cada variante requiere medida y código.'];
            }
            if (isset($codigosUsados[$codigo])) {
                return ['ok' => false, 'error' => 'Código duplicado en variantes: ' . $codigo];
            }
            $codigosUsados[$codigo] = true;
            if (improgyp_catalogo_variante_codigo_ocupado($pdo, $codigo, $excluirParent)) {
                return ['ok' => false, 'error' => 'El código ya existe: ' . $codigo];
            }
            $precioRaw = trim((string) ($f['precio'] ?? ''));
            $precio = $precioRaw !== '' ? preg_replace('/[^\d.]/', '', $precioRaw) : null;
            $norm[] = [
                'etiqueta' => $etiqueta,
                'codigo' => $codigo,
                'precio' => $precio !== '' ? $precio : null,
                'imagen' => trim((string) ($f['imagen'] ?? '')),
                'orden' => (int) ($f['orden'] ?? $i),
            ];
        }

        $pdo->prepare('DELETE FROM improgyp_catalogo_variantes WHERE parent_id = ?')->execute([$parentId]);
        $ins = $pdo->prepare(
            'INSERT INTO improgyp_catalogo_variantes (parent_id, etiqueta, codigo, precio, imagen_url, orden, publicado)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($norm as $f) {
            $ins->execute([
                $parentId,
                $f['etiqueta'],
                $f['codigo'],
                $f['precio'],
                $f['imagen'],
                $f['orden'],
            ]);
        }

        return ['ok' => true];
    }
}

if (!function_exists('improgyp_catalogo_ensure_schema_variantes')) {
    function improgyp_catalogo_ensure_schema_variantes(PDO $pdo): void
    {
        try {
            if (!$pdo->query("SHOW COLUMNS FROM improgyp_catalogo LIKE 'tipo'")->fetch()) {
                $pdo->exec("ALTER TABLE improgyp_catalogo ADD COLUMN tipo ENUM('simple','variable') NOT NULL DEFAULT 'simple' AFTER publicado");
            }
            if (!$pdo->query("SHOW COLUMNS FROM improgyp_catalogo LIKE 'slug'")->fetch()) {
                $pdo->exec('ALTER TABLE improgyp_catalogo ADD COLUMN slug VARCHAR(120) NULL AFTER tipo, ADD UNIQUE INDEX idx_slug (slug)');
            }
            if (!$pdo->query("SHOW COLUMNS FROM improgyp_catalogo LIKE 'imagenes_extra'")->fetch()) {
                $pdo->exec('ALTER TABLE improgyp_catalogo ADD COLUMN imagenes_extra TEXT NULL AFTER imagen_url');
            }
        } catch (Exception $e) {
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS improgyp_catalogo_variantes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            etiqueta VARCHAR(80) NOT NULL,
            codigo VARCHAR(100) NOT NULL,
            precio DECIMAL(10,2) NULL,
            imagen_url TEXT NULL,
            orden INT NOT NULL DEFAULT 0,
            publicado TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE INDEX idx_var_codigo (codigo),
            INDEX idx_parent (parent_id),
            CONSTRAINT fk_catalogo_variante_parent FOREIGN KEY (parent_id)
                REFERENCES improgyp_catalogo(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}