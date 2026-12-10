<?php
/**
 * Contrato catálogo IMPROGYP:
 * - MySQL improgyp_catalogo = verdad (escritura en admin)
 * - catalogo.json = tienda / megamenu / omnibar filtro
 * - catalogo_ia.json = chats IA (omnibar api_tienda + B2B), shape reducido
 */
if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__));
}

require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';

if (!function_exists('improgyp_catalogo_ia_path')) {
    function improgyp_catalogo_ia_path(): string
    {
        return IMPROGYP_ROOT . '/catalogo_ia.json';
    }
}

if (!function_exists('improgyp_parse_presentaciones_raw')) {
    /**
     * @return list<array{opcion:string,precio:string}>
     */
    function improgyp_parse_presentaciones_raw(?string $raw, bool $allowEmpty = false): array
    {
        $presentaciones = [];
        $lineas = explode("\n", $raw ?? '');
        foreach ($lineas as $l) {
            if (trim($l) === '') {
                continue;
            }
            $p = explode(':', $l, 2);
            $presentaciones[] = [
                'opcion' => trim($p[0]),
                'precio' => trim($p[1] ?? ''),
            ];
        }
        if ($presentaciones === [] && !$allowEmpty) {
            $presentaciones[] = ['opcion' => 'Presentación Única', 'precio' => ''];
        }
        return $presentaciones;
    }
}

if (!function_exists('improgyp_precios_compactos')) {
    function improgyp_precios_compactos(array $presentaciones): string
    {
        $parts = [];
        foreach ($presentaciones as $p) {
            $opt = trim((string) ($p['opcion'] ?? ''));
            if ($opt === '') {
                continue;
            }
            $prc = trim((string) ($p['precio'] ?? ''));
            $parts[] = $prc !== '' ? "{$opt}: {$prc}" : $opt;
        }
        return implode(' | ', $parts);
    }
}

if (!function_exists('improgyp_variantes_a_json')) {
    /**
     * @param list<array<string,mixed>> $rows
     * @return list<array{etiqueta:string,codigo:string,precio:string,imagen:string}>
     */
    function improgyp_variantes_a_json(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $precio = $row['precio'] ?? null;
            $precioStr = ($precio !== null && $precio !== '') ? (string) $precio : '';
            $out[] = [
                'etiqueta' => (string) ($row['etiqueta'] ?? ''),
                'codigo' => (string) ($row['codigo'] ?? ''),
                'precio' => $precioStr,
                'imagen' => (string) ($row['imagen_url'] ?? ''),
            ];
        }
        return $out;
    }
}

if (!function_exists('regenerarJSON')) {
    function regenerarJSON($pdo)
    {
        $stmt = $pdo->query(
            "SELECT id, nombre, codigo, marca, categoria, imagen_url as imagen, imagenes_extra,
                    presentaciones_raw, desc_larga, tipo, slug
             FROM improgyp_catalogo WHERE publicado = 1 ORDER BY id DESC"
        );
        $productos_db = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $catalogoOficial = [];
        $catalogoIa = [];

        foreach ($productos_db as $row) {
            $tipo = ($row['tipo'] ?? '') === 'variable' ? 'variable' : 'simple';
            $imagenes = improgyp_imagenes_extra_decode($row['imagenes_extra'] ?? null);

            if ($tipo === 'variable') {
                $variantes = improgyp_variantes_a_json(
                    improgyp_catalogo_variantes_listar($pdo, (int) $row['id'])
                );
                $presentaciones = [];
                $entry = [
                    'tipo' => 'variable',
                    'slug' => (string) ($row['slug'] ?? ''),
                    'nombre' => $row['nombre'],
                    'codigo' => '',
                    'marca' => $row['marca'],
                    'categoria' => $row['categoria'],
                    'imagen' => $row['imagen'],
                    'imagenes' => $imagenes,
                    'presentaciones' => $presentaciones,
                    'variantes' => $variantes,
                    'desc_larga' => $row['desc_larga'],
                ];
                $catalogoOficial[] = $entry;

                foreach ($variantes as $v) {
                    $nomVar = trim($row['nombre'] . ' — ' . ($v['etiqueta'] ?? ''));
                    $preciosVar = ($v['precio'] ?? '') !== ''
                        ? ($v['etiqueta'] . ': ' . $v['precio'])
                        : (string) ($v['etiqueta'] ?? '');
                    $imgVar = ($v['imagen'] ?? '') !== '' ? $v['imagen'] : (string) ($row['imagen'] ?? '');
                    $catalogoIa[] = [
                        'nombre' => $nomVar,
                        'codigo' => (string) ($v['codigo'] ?? ''),
                        'marca' => (string) (($row['marca'] ?? '') !== '' ? $row['marca'] : 'Genérica'),
                        'categoria' => (string) ($row['categoria'] ?? ''),
                        'imagen' => $imgVar,
                        'precios' => $preciosVar,
                    ];
                }
                continue;
            }

            $presentaciones = improgyp_parse_presentaciones_raw($row['presentaciones_raw'] ?? '');
            $catalogoOficial[] = [
                'tipo' => 'simple',
                'slug' => (string) ($row['slug'] ?? ''),
                'nombre' => $row['nombre'],
                'codigo' => $row['codigo'],
                'marca' => $row['marca'],
                'categoria' => $row['categoria'],
                'imagen' => $row['imagen'],
                'imagenes' => $imagenes,
                'presentaciones' => $presentaciones,
                'variantes' => [],
                'desc_larga' => $row['desc_larga'],
            ];
            $catalogoIa[] = [
                'nombre' => (string) ($row['nombre'] ?? ''),
                'codigo' => (string) ($row['codigo'] ?? ''),
                'marca' => (string) (($row['marca'] ?? '') !== '' ? $row['marca'] : 'Genérica'),
                'categoria' => (string) ($row['categoria'] ?? ''),
                'imagen' => (string) ($row['imagen'] ?? ''),
                'precios' => improgyp_precios_compactos($presentaciones),
            ];
        }

        file_put_contents(
            IMPROGYP_ROOT . '/catalogo.json',
            json_encode($catalogoOficial, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $payloadIa = [
            'generated_at' => date('c'),
            'count' => count($catalogoIa),
            'productos' => $catalogoIa,
        ];
        file_put_contents(
            improgyp_catalogo_ia_path(),
            json_encode($payloadIa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        require_once IMPROGYP_ROOT . '/components/megamenu_config.php';
        improgyp_megamenu_refresh_orphan_session();

        require_once IMPROGYP_ROOT . '/lib/estatico_export.php';
        improgyp_exportar_estatico_en_segundo_plano();
    }
}

if (!function_exists('improgyp_catalogo_ia_load')) {
    /**
     * @return array{generated_at?:string,count?:int,productos:list<array<string,string>>}
     */
    function improgyp_catalogo_ia_load(?PDO $pdo = null): array
    {
        $path = improgyp_catalogo_ia_path();
        if (!is_file($path) && $pdo instanceof PDO) {
            regenerarJSON($pdo);
        }
        if (!is_file($path)) {
            return ['productos' => [], 'count' => 0];
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data) || !isset($data['productos']) || !is_array($data['productos'])) {
            return ['productos' => [], 'count' => 0];
        }
        return $data;
    }
}

if (!function_exists('improgyp_catalogo_ia_reporte_tienda')) {
    function improgyp_catalogo_ia_reporte_tienda(?PDO $pdo = null): array
    {
        $data = improgyp_catalogo_ia_load($pdo);
        $stamp = $data['generated_at'] ?? date('c');
        $md = "REPORTE DE INVENTARIO [{$stamp}]\n";
        $nombres = [];
        foreach ($data['productos'] as $row) {
            $nombre = (string) ($row['nombre'] ?? '');
            if ($nombre === '') {
                continue;
            }
            $marca = (string) ($row['marca'] ?? 'Genérica');
            $codigo = (string) (($row['codigo'] ?? '') !== '' ? $row['codigo'] : 'S/C');
            $cat = (string) ($row['categoria'] ?? '');
            $md .= "- {$nombre} | {$marca} | {$codigo} | {$cat}\n";
            $nombres[] = $nombre;
        }
        return [
            'markdown' => $md,
            'nombres' => $nombres,
            'count' => count($nombres),
        ];
    }
}

if (!function_exists('improgyp_catalogo_ia_reporte_b2b')) {
    function improgyp_catalogo_ia_reporte_b2b(string $dominioBase = '../', ?PDO $pdo = null): string
    {
        $data = improgyp_catalogo_ia_load($pdo);
        $stamp = $data['generated_at'] ?? date('c');
        $md = "REPORTE DE INVENTARIO [{$stamp}]\n";
        $md .= "CUALQUIER DATO AQUÍ SOBREESCRIBE TU MEMORIA ANTERIOR:\n\n";
        foreach ($data['productos'] as $row) {
            $nombre = (string) ($row['nombre'] ?? '');
            if ($nombre === '') {
                continue;
            }
            $marca = (string) ($row['marca'] ?? 'Genérica');
            $codigo = (string) (($row['codigo'] ?? '') !== '' ? $row['codigo'] : 'S/C');
            $cat = (string) ($row['categoria'] ?? '');
            $precios = (string) ($row['precios'] ?? '');
            $img = (string) ($row['imagen'] ?? '');
            if ($img !== '' && strpos($img, 'http') !== 0) {
                $img = $dominioBase . ltrim($img, './');
            }
            $md .= "- PRODUCTO: {$nombre} | MARCA: {$marca} | CÓDIGO: {$codigo} | CATEGORIA: {$cat} | IMAGEN: {$img} | PRECIOS: {$precios}\n";
        }
        return $md;
    }
}