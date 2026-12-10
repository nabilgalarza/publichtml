<?php
/**
 * CSV maestro: simples + variables (cabecera + medidas) — import/export simétrico.
 */
if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__));
}

require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_helpers.php';
require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';

if (!function_exists('improgyp_maestro_csv_headers')) {
    /** @return list<string> */
    function improgyp_maestro_csv_headers(): array
    {
        return [
            'Tipo',
            'Grupo',
            'Nombre',
            'Codigo',
            'Marca',
            'Categoria',
            'Medida',
            'Precio',
            'Presentaciones',
            'Descripcion',
            'Imagen',
            'Publicado',
            'ID',
        ];
    }
}

if (!function_exists('improgyp_bulk_csv_read_headers')) {
    /**
     * @return array{delim:string,headers:list<string>,idx:array<string,int>}|null
     */
    function improgyp_bulk_csv_read_headers(string $csvPath): ?array
    {
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return null;
        }
        $first = fgets($handle);
        if ($first === false) {
            fclose($handle);
            return null;
        }
        $delim = (strpos($first, ';') !== false) ? ';' : ',';
        rewind($handle);
        $headers = fgetcsv($handle, 0, $delim);
        fclose($handle);
        if (!$headers) {
            return null;
        }
        $headers = improgyp_bulk_csv_normalize_headers($headers);

        return [
            'delim' => $delim,
            'headers' => $headers,
            'idx' => improgyp_bulk_csv_header_index($headers),
        ];
    }
}

if (!function_exists('improgyp_bulk_csv_is_maestro')) {
    function improgyp_bulk_csv_is_maestro(array $idx): bool
    {
        return isset($idx['tipo']);
    }
}

if (!function_exists('improgyp_maestro_normalizar_tipo')) {
    /** @return 'simple'|'cabecera'|'medida'|'' */
    function improgyp_maestro_normalizar_tipo(string $raw): string
    {
        $t = mb_strtolower(trim($raw), 'UTF-8');
        if ($t === '' || $t === 'simple') {
            return $t === '' ? '' : 'simple';
        }
        if (strpos($t, 'cabecera') !== false || $t === 'variable') {
            return 'cabecera';
        }
        if (strpos($t, 'medida') !== false || strpos($t, 'variante') !== false) {
            return 'medida';
        }
        if ($t === 'variable (cabecera)' || $t === 'variable cabecera') {
            return 'cabecera';
        }

        return '';
    }
}

if (!function_exists('improgyp_maestro_celda')) {
    function improgyp_maestro_celda(array $data, array $idx, string $key): string
    {
        if (!isset($idx[$key])) {
            return '';
        }
        $i = $idx[$key];

        return trim((string) ($data[$i] ?? ''));
    }
}

if (!function_exists('improgyp_maestro_presentaciones_desde_fila')) {
    function improgyp_maestro_presentaciones_desde_fila(string $presentaciones, string $precio): string
    {
        $rawP = trim($presentaciones);
        if ($rawP === '' && $precio !== '') {
            $pr = preg_replace('/[^\d.]/', '', $precio);
            $rawP = 'Presentación Única: ' . $pr;
        }
        if ($rawP === '') {
            return '';
        }
        if (stripos($rawP, 'Precio:') === 0) {
            $rawP = 'Presentación Única: ' . trim(str_ireplace('Precio:', '', $rawP));
        }
        $lines = explode("\n", $rawP);
        foreach ($lines as &$line) {
            if (strpos($line, ':') !== false) {
                [$opt, $pr] = explode(':', $line, 2);
                $line = trim($opt) . ': ' . preg_replace('/[^\d.]/', '', $pr);
            }
        }
        unset($line);

        return implode("\n", $lines);
    }
}

if (!function_exists('improgyp_maestro_presentaciones_a_csv')) {
    function improgyp_maestro_presentaciones_a_csv(?string $raw): string
    {
        if ($raw === null || trim($raw) === '') {
            return '';
        }
        $lines = explode("\n", $raw);
        $out = [];
        foreach ($lines as $line) {
            if (strpos($line, ':') !== false) {
                [$opt, $pr] = explode(':', $line, 2);
                $out[] = trim($opt) . ': ' . preg_replace('/[^\d.]/', '', $pr);
            }
        }

        return implode("\n", $out);
    }
}

if (!function_exists('improgyp_bulk_csv_resumen_ids_maestro')) {
    /**
     * @return array{tiene_id: bool, filas_con_id: int, filas_datos: int}
     */
    function improgyp_bulk_csv_resumen_ids_maestro(string $csvPath): array
    {
        $res = ['tiene_id' => false, 'filas_con_id' => 0, 'filas_datos' => 0];
        $meta = improgyp_bulk_csv_read_headers($csvPath);
        if ($meta === null || !improgyp_bulk_csv_is_maestro($meta['idx'])) {
            return improgyp_bulk_csv_resumen_ids($csvPath);
        }
        $idx = $meta['idx'];
        $res['tiene_id'] = isset($idx['id']);
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return $res;
        }
        fgetcsv($handle, 0, $meta['delim']);
        while (($data = fgetcsv($handle, 0, $meta['delim'])) !== false) {
            $nombre = improgyp_maestro_celda($data, $idx, 'nombre');
            $tipo = improgyp_maestro_normalizar_tipo(improgyp_maestro_celda($data, $idx, 'tipo'));
            if ($nombre === '' && $tipo !== 'medida') {
                continue;
            }
            if ($tipo === 'medida') {
                $codigo = improgyp_maestro_celda($data, $idx, 'codigo');
                if ($codigo === '') {
                    continue;
                }
            } elseif ($nombre === '') {
                continue;
            }
            $res['filas_datos']++;
            if (isset($idx['id']) && (int) ($data[$idx['id']] ?? 0) > 0 && $tipo !== 'medida') {
                $res['filas_con_id']++;
            }
        }
        fclose($handle);

        return $res;
    }
}

if (!function_exists('improgyp_bulk_csv_import_maestro')) {
    /**
     * @return array{upd_count:int,new_count:int,err_count:int,img_ok:int,img_sin:int,var_err?:string}
     */
    function improgyp_bulk_csv_import_maestro(PDO $pdo, string $csvPath, array $mapeoImagenes = []): array
    {
        improgyp_catalogo_ensure_schema_variantes($pdo);

        $meta = improgyp_bulk_csv_read_headers($csvPath);
        if ($meta === null || !improgyp_bulk_csv_is_maestro($meta['idx'])) {
            return ['upd_count' => 0, 'new_count' => 0, 'err_count' => 1, 'img_ok' => 0, 'img_sin' => 0, 'var_err' => 'Formato maestro inválido'];
        }

        $idx = $meta['idx'];
        $delim = $meta['delim'];
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return ['upd_count' => 0, 'new_count' => 0, 'err_count' => 1, 'img_ok' => 0, 'img_sin' => 0];
        }
        fgetcsv($handle, 0, $delim);

        $cabeceras = [];
        $variantes = [];
        $simples = [];

        while (($data = fgetcsv($handle, 0, $delim)) !== false) {
            $tipoRaw = improgyp_maestro_celda($data, $idx, 'tipo');
            $tipo = improgyp_maestro_normalizar_tipo($tipoRaw);
            $grupo = improgyp_maestro_celda($data, $idx, 'grupo');
            $nombre = improgyp_maestro_celda($data, $idx, 'nombre');
            $medida = improgyp_maestro_celda($data, $idx, 'medida');

            if ($tipo === '' && $grupo !== '' && $medida !== '') {
                $tipo = 'medida';
            } elseif ($tipo === '' && $grupo !== '' && $medida === '') {
                $tipo = 'cabecera';
            } elseif ($tipo === '') {
                $tipo = 'simple';
            }

            $row = ['data' => $data, 'tipo' => $tipo, 'grupo' => $grupo, 'nombre' => $nombre];

            if ($tipo === 'cabecera') {
                if ($grupo === '' || $nombre === '') {
                    continue;
                }
                $cabeceras[$grupo] = $row;
            } elseif ($tipo === 'medida') {
                if ($grupo === '') {
                    continue;
                }
                $variantes[$grupo][] = $row;
            } else {
                if ($nombre === '') {
                    continue;
                }
                $simples[] = $row;
            }
        }
        fclose($handle);

        $upd = 0;
        $new = 0;
        $err = 0;
        $imgOk = 0;
        $imgSin = 0;

        $insCat = $pdo->prepare('INSERT IGNORE INTO categorias_admin (nombre) VALUES (?)');
        $insMarca = $pdo->prepare('INSERT IGNORE INTO marcas_admin (nombre) VALUES (?)');

        $parentIds = [];

        foreach ($cabeceras as $grupo => $row) {
            try {
                $data = $row['data'];
                $id = isset($idx['id']) ? (int) improgyp_maestro_celda($data, $idx, 'id') : 0;
                $nombre = $row['nombre'];
                $marca = improgyp_maestro_celda($data, $idx, 'marca');
                $cat = improgyp_maestro_celda($data, $idx, 'categoria');
                $desc = improgyp_maestro_celda($data, $idx, 'descripcion');
                if ($desc === '') {
                    $desc = improgyp_maestro_celda($data, $idx, 'descripcion_larga');
                }
                $img = improgyp_maestro_celda($data, $idx, 'imagen');
                if ($img === '') {
                    $img = improgyp_maestro_celda($data, $idx, 'archivo_imagen');
                }
                $pub = improgyp_maestro_celda($data, $idx, 'publicado');
                $publicado = ($pub === '' || $pub === '1') ? 1 : 0;

                $slug = preg_match('/^[a-z0-9\-]+$/', $grupo) ? $grupo : improgyp_catalogo_slugify($grupo);

                if ($id <= 0) {
                    $stmt = $pdo->prepare('SELECT id FROM improgyp_catalogo WHERE slug = ? LIMIT 1');
                    $stmt->execute([$slug]);
                    $id = (int) $stmt->fetchColumn();
                }
                if ($id <= 0) {
                    $stmt = $pdo->prepare('SELECT id FROM improgyp_catalogo WHERE nombre = ? AND tipo = ? LIMIT 1');
                    $stmt->execute([$nombre, 'variable']);
                    $id = (int) $stmt->fetchColumn();
                }

                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE improgyp_catalogo SET nombre=?, codigo=NULL, marca=?, categoria=?, presentaciones_raw=?, desc_larga=?, imagen_url=?, tipo=?, slug=?, publicado=? WHERE id=?'
                    )->execute([$nombre, $marca, $cat, '', $desc, $img, 'variable', $slug, $publicado, $id]);
                    $upd++;
                } else {
                    $pdo->prepare(
                        'INSERT INTO improgyp_catalogo (nombre, codigo, marca, categoria, presentaciones_raw, desc_larga, imagen_url, imagenes_extra, tipo, slug, publicado)
                         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$nombre, $marca, $cat, '', $desc, $img, '[]', 'variable', $slug, $publicado]);
                    $id = (int) $pdo->lastInsertId();
                    $new++;
                }
                $parentIds[$grupo] = $id;

                if ($cat !== '') {
                    $insCat->execute([$cat]);
                }
                if ($marca !== '') {
                    $insMarca->execute([$marca]);
                }
            } catch (Exception $e) {
                $err++;
            }
        }

        foreach ($variantes as $grupo => $filasVar) {
            $parentId = $parentIds[$grupo] ?? 0;
            if ($parentId <= 0) {
                $slug = preg_match('/^[a-z0-9\-]+$/', $grupo) ? $grupo : improgyp_catalogo_slugify($grupo);
                $stmt = $pdo->prepare('SELECT id FROM improgyp_catalogo WHERE slug = ? LIMIT 1');
                $stmt->execute([$slug]);
                $parentId = (int) $stmt->fetchColumn();
            }
            if ($parentId <= 0) {
                $err += count($filasVar);
                continue;
            }

            $filas = [];
            foreach ($filasVar as $i => $row) {
                $data = $row['data'];
                $etiqueta = improgyp_maestro_celda($data, $idx, 'medida');
                if ($etiqueta === '') {
                    $etiqueta = improgyp_maestro_celda($data, $idx, 'etiqueta');
                }
                $codigo = improgyp_maestro_celda($data, $idx, 'codigo');
                $precio = improgyp_maestro_celda($data, $idx, 'precio');
                $img = improgyp_maestro_celda($data, $idx, 'imagen');
                $img = improgyp_bulk_resolver_imagen_ruta($img, $codigo, $mapeoImagenes);
                if ($codigo === '' || $etiqueta === '') {
                    continue;
                }
                $filas[] = [
                    'etiqueta' => $etiqueta,
                    'codigo' => $codigo,
                    'precio' => $precio,
                    'imagen' => $img,
                    'orden' => $i,
                ];
            }

            $resVar = improgyp_catalogo_guardar_variantes_filas($pdo, $parentId, $filas, true);
            if (!$resVar['ok']) {
                $err++;
            }
        }

        foreach ($simples as $row) {
            try {
                $data = $row['data'];
                $id = isset($idx['id']) ? (int) improgyp_maestro_celda($data, $idx, 'id') : 0;
                $nombre = $row['nombre'];
                $codigo = improgyp_maestro_celda($data, $idx, 'codigo');
                $marca = improgyp_maestro_celda($data, $idx, 'marca');
                $cat = improgyp_maestro_celda($data, $idx, 'categoria');
                $precio = improgyp_maestro_celda($data, $idx, 'precio');
                $pres = improgyp_maestro_presentaciones_desde_fila(
                    improgyp_maestro_celda($data, $idx, 'presentaciones'),
                    $precio
                );
                if ($pres === '' && isset($idx['unidad_precios'])) {
                    $pres = improgyp_maestro_presentaciones_desde_fila(improgyp_maestro_celda($data, $idx, 'unidad_precios'), '');
                }
                $desc = improgyp_maestro_celda($data, $idx, 'descripcion');
                if ($desc === '') {
                    $desc = improgyp_maestro_celda($data, $idx, 'descripcion_larga');
                }
                $img = improgyp_maestro_celda($data, $idx, 'imagen');
                if ($img === '') {
                    $img = improgyp_maestro_celda($data, $idx, 'archivo_imagen');
                }
                $img = improgyp_bulk_resolver_imagen_ruta($img, $codigo, $mapeoImagenes);
                $pub = improgyp_maestro_celda($data, $idx, 'publicado');
                $publicado = ($pub === '' || $pub === '1') ? 1 : 0;

                if ($id <= 0 && $codigo !== '') {
                    $stmt = $pdo->prepare('SELECT id FROM improgyp_catalogo WHERE codigo = ? LIMIT 1');
                    $stmt->execute([$codigo]);
                    $id = (int) $stmt->fetchColumn();
                }

                if ($img !== '' && (strpos($img, 'http') === 0 || strpos($img, 'img_catalogo/') === 0)) {
                    $imgOk++;
                } elseif ($codigo !== '') {
                    $imgSin++;
                }

                if ($id > 0) {
                    $pdo->prepare(
                        'UPDATE improgyp_catalogo SET nombre=?, codigo=?, marca=?, categoria=?, presentaciones_raw=?, desc_larga=?, imagen_url=?, tipo=?, publicado=? WHERE id=?'
                    )->execute([$nombre, $codigo, $marca, $cat, $pres, $desc, $img, 'simple', $publicado, $id]);
                    $upd++;
                } else {
                    $pdo->prepare(
                        'INSERT INTO improgyp_catalogo (nombre, codigo, marca, categoria, presentaciones_raw, desc_larga, imagen_url, tipo, publicado)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([$nombre, $codigo, $marca, $cat, $pres, $desc, $img, 'simple', $publicado]);
                    $new++;
                }
                if ($cat !== '') {
                    $insCat->execute([$cat]);
                }
                if ($marca !== '') {
                    $insMarca->execute([$marca]);
                }
            } catch (Exception $e) {
                $err++;
            }
        }

        return ['upd_count' => $upd, 'new_count' => $new, 'err_count' => $err, 'img_ok' => $imgOk, 'img_sin' => $imgSin];
    }
}

if (!function_exists('improgyp_bulk_csv_export_maestro')) {
    function improgyp_bulk_csv_export_maestro(PDO $pdo, $output): void
    {
        improgyp_catalogo_ensure_schema_variantes($pdo);
        fputcsv($output, improgyp_maestro_csv_headers());

        $stmt = $pdo->query(
            "SELECT id, nombre, codigo, marca, categoria, presentaciones_raw, desc_larga, imagen_url, publicado, tipo, slug
             FROM improgyp_catalogo ORDER BY tipo ASC, id ASC"
        );

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tipo = ($row['tipo'] ?? 'simple') === 'variable' ? 'variable' : 'simple';
            $desc = (string) ($row['desc_larga'] ?? '');
            $pres = improgyp_maestro_presentaciones_a_csv($row['presentaciones_raw'] ?? '');
            $pub = (string) ((int) ($row['publicado'] ?? 1));

            if ($tipo === 'variable') {
                $grupo = trim((string) ($row['slug'] ?? ''));
                if ($grupo === '') {
                    $grupo = improgyp_catalogo_slugify((string) $row['nombre']);
                }
                fputcsv($output, [
                    'Variable (cabecera)',
                    $grupo,
                    $row['nombre'],
                    '',
                    $row['marca'],
                    $row['categoria'],
                    '',
                    '',
                    '',
                    $desc,
                    $row['imagen_url'],
                    $pub,
                    $row['id'],
                ]);

                $vars = improgyp_catalogo_variantes_listar_admin($pdo, (int) $row['id']);
                foreach ($vars as $v) {
                    $precio = $v['precio'] ?? '';
                    if ($precio !== null && $precio !== '') {
                        $precio = preg_replace('/[^\d.]/', '', (string) $precio);
                    } else {
                        $precio = '';
                    }
                    fputcsv($output, [
                        'Variable (medida)',
                        $grupo,
                        $row['nombre'],
                        $v['codigo'],
                        $row['marca'],
                        $row['categoria'],
                        $v['etiqueta'],
                        $precio,
                        '',
                        '',
                        $v['imagen_url'] ?? '',
                        $pub,
                        '',
                    ]);
                }
            } else {
                fputcsv($output, [
                    'Simple',
                    '',
                    $row['nombre'],
                    $row['codigo'],
                    $row['marca'],
                    $row['categoria'],
                    '',
                    '',
                    $pres,
                    $desc,
                    $row['imagen_url'],
                    $pub,
                    $row['id'],
                ]);
            }
        }
    }
}

if (!function_exists('improgyp_bulk_csv_export_maestro_ejemplo')) {
    function improgyp_bulk_csv_export_maestro_ejemplo($output): void
    {
        fputcsv($output, improgyp_maestro_csv_headers());
        fputcsv($output, [
            'Simple',
            '',
            'Atornillador Gypsum Inalámbrico',
            '20MDSG20V',
            'MAXXT',
            'Herramientas Drywall',
            '',
            '',
            "Presentación Única: 385.11",
            'Potencia tu productividad con el atornillador gypsum inalámbrico.',
            'img_catalogo/20MDSG20V.webp',
            '1',
            '',
        ]);
        fputcsv($output, [
            'Variable (cabecera)',
            'llave-mixta-ejemplo',
            'Llave mixta cromada',
            '',
            'IMPLED',
            'Herramientas Manuales',
            '',
            '',
            '',
            'Llave combinada cromada. Elige la medida en las filas siguientes.',
            'img_catalogo/llave_mixta.png',
            '1',
            '',
        ]);
        fputcsv($output, [
            'Variable (medida)',
            'llave-mixta-ejemplo',
            'Llave mixta cromada',
            '20LLAVMIX01',
            'IMPLED',
            'Herramientas Manuales',
            '6mm',
            '12.50',
            '',
            '',
            '',
            '1',
            '',
        ]);
        fputcsv($output, [
            'Variable (medida)',
            'llave-mixta-ejemplo',
            'Llave mixta cromada',
            '20LLAVMIX02',
            'IMPLED',
            'Herramientas Manuales',
            '7mm',
            '12.50',
            '',
            '',
            '',
            '1',
            '',
        ]);
    }
}

if (!function_exists('improgyp_objetivo_json_a_maestro_csv')) {
    /**
     * Genera filas CSV maestro desde catalogo_IMPROGYP_objetivo.json
     *
     * @return array{ok:bool,message:string,rows:int}
     */
    function improgyp_objetivo_json_a_maestro_csv(string $jsonPath, string $outPath): array
    {
        if (!file_exists($jsonPath)) {
            return ['ok' => false, 'message' => 'JSON no encontrado', 'rows' => 0];
        }
        $data = json_decode(file_get_contents($jsonPath), true);
        if (!is_array($data)) {
            return ['ok' => false, 'message' => 'JSON inválido', 'rows' => 0];
        }
        $productos = $data['productos'] ?? $data;
        if (!is_array($productos)) {
            return ['ok' => false, 'message' => 'Sin productos', 'rows' => 0];
        }

        $out = fopen($outPath, 'w');
        if ($out === false) {
            return ['ok' => false, 'message' => 'No se pudo escribir CSV', 'rows' => 0];
        }
        fputcsv($out, improgyp_maestro_csv_headers());
        $rows = 0;

        foreach ($productos as $p) {
            if (!is_array($p)) {
                continue;
            }
            $tipo = ($p['tipo'] ?? 'simple') === 'variable' ? 'variable' : 'simple';
            $nombre = (string) ($p['nombre'] ?? '');
            if ($nombre === '') {
                continue;
            }
            $marca = (string) ($p['marca'] ?? '');
            $cat = (string) ($p['categoria'] ?? '');
            $desc = (string) ($p['desc_larga'] ?? '');
            $img = (string) ($p['imagen'] ?? '');
            $pub = '1';

            if ($tipo === 'variable') {
                $grupo = (string) ($p['slug'] ?? '');
                if ($grupo === '') {
                    $grupo = improgyp_catalogo_slugify($nombre);
                }
                fputcsv($out, [
                    'Variable (cabecera)',
                    $grupo,
                    $nombre,
                    '',
                    $marca,
                    $cat,
                    '',
                    '',
                    '',
                    $desc,
                    $img,
                    $pub,
                    '',
                ]);
                $rows++;
                foreach ($p['variantes'] ?? [] as $v) {
                    if (!is_array($v)) {
                        continue;
                    }
                    $precio = (string) ($v['precio'] ?? '');
                    if ($precio !== '') {
                        $precio = preg_replace('/[^\d.]/', '', $precio);
                    }
                    fputcsv($out, [
                        'Variable (medida)',
                        $grupo,
                        $nombre,
                        (string) ($v['codigo'] ?? ''),
                        $marca,
                        $cat,
                        (string) ($v['etiqueta'] ?? ''),
                        $precio,
                        '',
                        '',
                        (string) ($v['imagen'] ?? ''),
                        $pub,
                        '',
                    ]);
                    $rows++;
                }
            } else {
                $presLines = [];
                foreach ($p['presentaciones'] ?? [] as $pr) {
                    if (!is_array($pr)) {
                        continue;
                    }
                    $opc = trim((string) ($pr['opcion'] ?? ''));
                    if ($opc === '') {
                        continue;
                    }
                    $precio = preg_replace('/[^\d.]/', '', (string) ($pr['precio'] ?? ''));
                    $presLines[] = $opc . ': ' . $precio;
                }
                fputcsv($out, [
                    'Simple',
                    '',
                    $nombre,
                    (string) ($p['codigo'] ?? ''),
                    $marca,
                    $cat,
                    '',
                    '',
                    implode("\n", $presLines),
                    $desc,
                    $img,
                    $pub,
                    '',
                ]);
                $rows++;
            }
        }
        fclose($out);

        return ['ok' => true, 'message' => 'CSV maestro generado', 'rows' => $rows];
    }
}