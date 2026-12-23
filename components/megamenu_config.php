<?php
/**
 * Configuración y normalización del megamenú B2C (compartido header + dashboard).
 */

/**
 * Vista en columnas (todas a la vez). Para volver al menú por divisiones,
 * en config_header.json pon "megamenu_layout": "divisiones".
 */
function improgyp_megamenu_columnas() {
    $col = static function (string $id, string $title, string $icon, string $iconColor, array $links): array {
        $items = [];
        foreach ($links as $name => $value) {
            $items[] = ['name' => $name, 'linkType' => 'category', 'linkValue' => $value];
        }
        return [
            'id' => $id,
            'title' => $title,
            'icon' => $icon,
            'iconColor' => $iconColor,
            'titleLeft' => '',
            'titleRight' => '',
            'linksLeft' => $items,
            'linksRight' => [],
        ];
    };
    return [
        $col('manuales', 'Herramientas Generales', 'fa-tools', 'text-rose-500', [
            'Herramientas manuales' => 'Herramientas Manuales',
            'Medición' => 'Herramientas de Medición',
            'Herramientas' => 'Herramientas',
            'Herramientas varias' => 'Herramientas Varias',
        ]),
        $col('drywall', 'Drywall & Yeso', 'fa-trowel-bricks', 'text-[#0E75AE]', [
            'Herramientas drywall' => 'Herramientas Drywall',
            'Lijadoras de paneles' => 'Lijadoras de Paneles de Yeso',
            'Lijadoras orbitales' => 'Lijadoras Orbitales',
        ]),
        $col('potencia', 'Línea de Potencia', 'fa-bolt', 'text-amber-500', [
            'Taladros percutores' => 'Taladros Percutores',
            'Amoladoras' => 'Amoladoras',
            'Mezcladores' => 'Mezclador de Paletas',
            'Cortadoras' => 'Cortadoras',
            'Línea de concreto' => 'Línea de Concreto',
        ]),
        $col('aplicacion', 'Aplicación & Limpieza', 'fa-spray-can-sparkles', 'text-[#0E75AE]', [
            'Pintura' => 'Herramientas de Pintura',
            'Pulverizadores' => 'Pulverizadores de Pintura',
            'Pistolas de silicona' => 'Pistolas de Silicona',
            'Aire caliente' => 'Pistolas de Aire Caliente',
            'Sopladoras' => 'Sopladoras',
            'Aspiradoras' => 'Limpieza al Vacío',
            'Acabados' => 'Acabados',
            'Revestimientos' => 'Revestimientos',
        ]),
        $col('consumo', 'Accesorios & Kits', 'fa-gears', 'text-slate-400', [
            'Fijaciones' => 'Fijaciones',
            'Abrasivos' => 'Abrasivos',
            'Accesorios' => 'Accesorios',
            'Cintas' => 'Cintas',
            'Consumibles' => 'Consumibles',
        ]),
        $col('seguridad', 'Seguridad Industrial', 'fa-user-shield', 'text-emerald-500', [
            'Seguridad industrial' => 'Seguridad Industrial',
        ]),
    ];
}

/** Menú que ve la tienda: columnas o el guardado en config_header.json. */
function improgyp_megamenu_activo(): array {
    $path = dirname(__DIR__) . '/config_header.json';
    $cfg = [];
    if (is_file($path)) {
        $decoded = json_decode((string) file_get_contents($path), true);
        if (is_array($decoded)) {
            $cfg = $decoded;
        }
    }
    if (($cfg['megamenu_layout'] ?? '') === 'columnas') {
        return improgyp_megamenu_columnas();
    }
    return improgyp_normalize_megamenu($cfg['megamenu'] ?? null);
}

function improgyp_megamenu_defaults() {
    return [
        [
            'id' => 'drywall',
            'title' => 'Drywall & Yeso',
            'icon' => 'fa-trowel-bricks',
            'iconColor' => 'text-[#0E75AE]',
            'titleLeft' => 'SISTEMAS CONSTRUCTIVOS',
            'titleRight' => 'HERRAMIENTAS MASTER',
            'linksLeft' => [
                ['name' => 'Herramientas Drywall', 'linkType' => 'category', 'linkValue' => 'Herramientas Drywall'],
                ['name' => 'Accesorios de obra', 'linkType' => 'category', 'linkValue' => 'Accesorios'],
            ],
            'linksRight' => [
                ['name' => 'Lijadoras de paneles', 'linkType' => 'category', 'linkValue' => 'Lijadoras de Paneles de Yeso'],
                ['name' => 'Lijadoras orbitales', 'linkType' => 'category', 'linkValue' => 'Lijadoras Orbitales'],
            ],
        ],
        [
            'id' => 'potencia',
            'title' => 'Línea de Potencia',
            'icon' => 'fa-bolt',
            'iconColor' => 'text-amber-500',
            'titleLeft' => 'HERRAMIENTAS ELÉCTRICAS',
            'titleRight' => 'LÍNEA CONCRETO Y OBRA',
            'linksLeft' => [
                ['name' => 'Taladros percutores', 'linkType' => 'category', 'linkValue' => 'Taladros Percutores'],
                ['name' => 'Amoladoras', 'linkType' => 'category', 'linkValue' => 'Amoladoras'],
                ['name' => 'Mezcladores', 'linkType' => 'category', 'linkValue' => 'Mezclador de Paletas'],
            ],
            'linksRight' => [
                ['name' => 'Línea de concreto', 'linkType' => 'category', 'linkValue' => 'Línea de Concreto'],
                ['name' => 'Cortadoras', 'linkType' => 'category', 'linkValue' => 'Cortadoras'],
                ['name' => 'Herramientas varias', 'linkType' => 'category', 'linkValue' => 'Herramientas Varias'],
            ],
        ],
        [
            'id' => 'aplicacion',
            'title' => 'Aplicación & Limpieza',
            'icon' => 'fa-spray-can-sparkles',
            'iconColor' => 'text-[#0E75AE]',
            'titleLeft' => 'SISTEMAS DE APLICACIÓN',
            'titleRight' => 'TRATAMIENTO Y LIMPIEZA',
            'linksLeft' => [
                ['name' => 'Pulverizadores', 'linkType' => 'category', 'linkValue' => 'Pulverizadores de Pintura'],
                ['name' => 'Pistolas de silicona', 'linkType' => 'category', 'linkValue' => 'Pistolas de Silicona'],
            ],
            'linksRight' => [
                ['name' => 'Pistolas de aire caliente', 'linkType' => 'category', 'linkValue' => 'Pistolas de Aire Caliente'],
                ['name' => 'Sopladoras', 'linkType' => 'category', 'linkValue' => 'Sopladoras'],
                ['name' => 'Aspiradoras', 'linkType' => 'category', 'linkValue' => 'Limpieza al Vacío'],
            ],
        ],
        [
            'id' => 'accesorios',
            'title' => 'Accesorios & Kits',
            'icon' => 'fa-gears',
            'iconColor' => 'text-slate-400',
            'titleLeft' => 'CONSUMIBLES PRO',
            'titleRight' => 'MÁS CATEGORÍAS',
            'linksLeft' => [
                ['name' => 'Accesorios', 'linkType' => 'category', 'linkValue' => 'Accesorios'],
            ],
            'linksRight' => [
                ['name' => 'Buscar tornillos', 'linkType' => 'search', 'linkValue' => 'tornillo'],
                ['name' => 'Buscar MAXXT', 'linkType' => 'search', 'linkValue' => 'maxxt'],
            ],
        ],
    ];
}

function improgyp_megamenu_migrate_link($item) {
    if (is_string($item)) {
        return ['name' => $item, 'linkType' => 'category', 'linkValue' => $item];
    }
    if (!is_array($item)) {
        return ['name' => 'Enlace', 'linkType' => 'category', 'linkValue' => ''];
    }
    return [
        'name' => $item['name'] ?? 'Enlace',
        'linkType' => ($item['linkType'] ?? '') === 'search' ? 'search' : 'category',
        'linkValue' => $item['linkValue'] ?? ($item['name'] ?? ''),
    ];
}

function improgyp_normalize_megamenu($raw) {
    if (!is_array($raw) || empty($raw)) {
        return improgyp_megamenu_defaults();
    }

    $out = [];
    foreach ($raw as $idx => $div) {
        if (!is_array($div)) continue;
        $title = trim($div['title'] ?? 'División');
        $id = trim($div['id'] ?? '');
        if ($id === '') {
            $id = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $title));
            $id = trim($id, '_') ?: 'division';
        }
        $linksLeft = $div['linksLeft'] ?? $div['catsLeft'] ?? [];
        $linksRight = $div['linksRight'] ?? $div['catsRight'] ?? [];
        $out[] = [
            'id' => $id,
            'title' => $title,
            'icon' => $div['icon'] ?? 'fa-tag',
            'iconColor' => $div['iconColor'] ?? 'text-slate-400',
            'titleLeft' => $div['titleLeft'] ?? 'COLUMNA IZQUIERDA',
            'titleRight' => $div['titleRight'] ?? 'COLUMNA DERECHA',
            'linksLeft' => array_values(array_map('improgyp_megamenu_migrate_link', is_array($linksLeft) ? $linksLeft : [])),
            'linksRight' => array_values(array_map('improgyp_megamenu_migrate_link', is_array($linksRight) ? $linksRight : [])),
        ];
    }

    return !empty($out) ? $out : improgyp_megamenu_defaults();
}

/** Mapa para JS (categoryDivisionMap) */
function improgyp_megamenu_js_map(array $divisions) {
    $map = [];
    foreach ($divisions as $div) {
        $map[$div['id']] = [
            'title' => $div['title'],
            'icon' => $div['icon'],
            'titleLeft' => $div['titleLeft'],
            'titleRight' => $div['titleRight'],
            'linksLeft' => $div['linksLeft'],
            'linksRight' => $div['linksRight'],
        ];
    }
    return $map;
}

function improgyp_megamenu_link_href(array $link) {
    $type = ($link['linkType'] ?? '') === 'search' ? 'search' : 'category';
    if ($type === 'search') {
        return 'productos.php?q=' . rawurlencode($link['linkValue'] ?? '');
    }
    return 'productos.php?cat=' . rawurlencode($link['linkValue'] ?? '');
}

function improgyp_megamenu_categorias_from_catalogo() {
    $path = __DIR__ . '/../catalogo.json';
    if (!file_exists($path)) return [];
    $data = json_decode(file_get_contents($path), true);
    if (!is_array($data)) return [];
    $cats = array_unique(array_filter(array_column($data, 'categoria')));
    sort($cats, SORT_LOCALE_STRING);
    return array_values($cats);
}

/** Enlaces de sitio para el pie del megamenú (sin Productos/Catálogo). */
function improgyp_header_site_nav_items(array $menu): array {
    $skip = ['producto', 'productos', 'catálogo', 'catalogo', 'catalog'];
    $out = [];
    foreach ($menu as $item) {
        if (!is_array($item) || trim($item['text'] ?? '') === '') {
            continue;
        }
        $t = mb_strtolower($item['text']);
        $skipItem = false;
        foreach ($skip as $needle) {
            if (strpos($t, $needle) !== false) {
                $skipItem = true;
                break;
            }
        }
        if ($skipItem) {
            continue;
        }
        $out[] = $item;
    }
    return $out;
}

function improgyp_header_site_nav_icon(string $text): string {
    $t = mb_strtolower($text);
    if (strpos($t, 'inicio') !== false) {
        return 'fa-house';
    }
    if (strpos($t, 'nosotros') !== false) {
        return 'fa-circle-info';
    }
    if (strpos($t, 'servicios') !== false) {
        return 'fa-handshake-angle';
    }
    if (strpos($t, 'blog') !== false) {
        return 'fa-newspaper';
    }
    if (strpos($t, 'contacto') !== false) {
        return 'fa-envelope';
    }
    return 'fa-link';
}

function improgyp_header_default_nivel3_menu(): array {
    return [
        ['text' => 'Inicio', 'link' => 'index.php'],
        ['text' => 'Nosotros', 'link' => 'index.php#nosotros'],
        ['text' => 'Blog', 'link' => 'blog.php'],
        ['text' => 'Contacto', 'link' => 'index.php#contacto'],
    ];
}

/** true si en JSON no hay megamenu guardado (la tienda usa defaults en runtime). */
function improgyp_megamenu_is_stored_empty($raw): bool {
    return !is_array($raw) || count($raw) === 0;
}

function improgyp_normalize_nivel3_menu($raw): array {
    if (!is_array($raw) || empty($raw)) {
        return improgyp_header_default_nivel3_menu();
    }
    $out = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }
        $text = trim($item['text'] ?? '');
        if ($text === '') {
            continue;
        }
        $link = trim($item['link'] ?? '');
        $out[] = ['text' => $text, 'link' => $link !== '' ? $link : '#'];
    }
    return !empty($out) ? $out : improgyp_header_default_nivel3_menu();
}

/** Categorías enlazadas en el megamenú (linkType category). */
function improgyp_megamenu_linked_categories(array $divisions): array {
    $linked = [];
    foreach ($divisions as $div) {
        if (!is_array($div)) {
            continue;
        }
        foreach (['linksLeft', 'linksRight'] as $key) {
            $links = $div[$key] ?? [];
            if (!is_array($links)) {
                continue;
            }
            foreach ($links as $link) {
                if (!is_array($link)) {
                    continue;
                }
                if (($link['linkType'] ?? 'category') !== 'category') {
                    continue;
                }
                $v = trim($link['linkValue'] ?? '');
                if ($v !== '') {
                    $linked[$v] = true;
                }
            }
        }
    }
    return array_keys($linked);
}

/** Categorías del catálogo que no aparecen en ningún enlace del menú. */
function improgyp_megamenu_orphan_categories(array $divisions, ?array $catalogCategories = null): array {
    if ($catalogCategories === null) {
        $catalogCategories = improgyp_megamenu_categorias_from_catalogo();
    }
    $linked = improgyp_megamenu_linked_categories($divisions);
    return array_values(array_filter($catalogCategories, static function ($c) use ($linked) {
        return !in_array($c, $linked, true);
    }));
}

function improgyp_megamenu_normalize_match(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    return preg_replace('/\s+/', ' ', $text) ?? $text;
}

/**
 * Sugiere división del megamenú para una categoría del catálogo.
 */
function improgyp_megamenu_guess_division_id(string $categoria): string {
    $n = improgyp_megamenu_normalize_match($categoria);
    $rules = [
        'drywall' => ['lijador', 'lija', 'drywall', 'yeso', 'gypsum', 'atornill', 'zanco', 'panel de yeso', 'herramientas drywall', 'revestimiento'],
        'potencia' => ['taladro', 'amoladora', 'mezclador', 'concreto', 'cortadora', 'sierra', 'rotomart', 'percutor', 'esmeril', 'demolición'],
        'aplicacion' => ['pulveriz', 'silicona', 'pistola', 'soplador', 'aspiradora', 'limpieza', 'vacío', 'vacio', 'aire caliente', 'estirado'],
        'accesorios' => ['accesorio', 'abrasivo', 'consumible', 'bater', 'cargador', 'tornillo', 'kit', 'repuesto'],
    ];
    foreach ($rules as $id => $needles) {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($n, $needle)) {
                return $id;
            }
        }
    }
    return 'accesorios';
}

/**
 * Añade enlaces de categoría a una división/columna (sin duplicar linkValue).
 *
 * @param array<int, array<string, mixed>> $divisions
 * @param list<string> $categories
 * @return array{0: array, 1: int} [divisions actualizadas, cantidad añadida]
 */
function improgyp_megamenu_append_category_links(array $divisions, string $divisionId, string $column, array $categories): array {
    $linksKey = ($column === 'right') ? 'linksRight' : 'linksLeft';
    $linked = array_flip(improgyp_megamenu_linked_categories($divisions));
    $added = 0;
    foreach ($divisions as $idx => $div) {
        if (!is_array($div) || ($div['id'] ?? '') !== $divisionId) {
            continue;
        }
        if (!isset($divisions[$idx][$linksKey]) || !is_array($divisions[$idx][$linksKey])) {
            $divisions[$idx][$linksKey] = [];
        }
        foreach ($categories as $cat) {
            $cat = trim((string) $cat);
            if ($cat === '' || isset($linked[$cat])) {
                continue;
            }
            $divisions[$idx][$linksKey][] = [
                'name' => $cat,
                'linkType' => 'category',
                'linkValue' => $cat,
            ];
            $linked[$cat] = true;
            $added++;
        }
        break;
    }
    return [$divisions, $added];
}

/**
 * Distribuye huérfanas por división sugerida (columna izquierda).
 *
 * @param array<int, array<string, mixed>> $divisions
 * @param list<string> $categories
 * @return array{0: array, 1: int}
 */
function improgyp_megamenu_auto_distribute_orphans(array $divisions, array $categories): array {
    $byDiv = [];
    foreach ($categories as $cat) {
        $cat = trim((string) $cat);
        if ($cat === '') {
            continue;
        }
        $divId = improgyp_megamenu_guess_division_id($cat);
        $byDiv[$divId][] = $cat;
    }
    $total = 0;
    foreach ($byDiv as $divId => $cats) {
        [$divisions, $n] = improgyp_megamenu_append_category_links($divisions, $divId, 'left', $cats);
        $total += $n;
    }
    return [$divisions, $total];
}

/** Carga megamenú guardado + huérfanas actuales del catálogo. */
function improgyp_megamenu_load_with_orphans(): array {
    $path = dirname(__DIR__) . '/config_header.json';
    $header = [];
    if (is_file($path)) {
        $header = json_decode((string) file_get_contents($path), true) ?? [];
    }
    if (!is_array($header)) {
        $header = [];
    }
    $divisions = improgyp_normalize_megamenu($header['megamenu'] ?? null);
    $orphans = improgyp_megamenu_orphan_categories($divisions);
    return ['divisions' => $divisions, 'orphans' => $orphans];
}

/** Actualiza contador de huérfanas en sesión (tras regenerar catálogo o guardar menú). */
function improgyp_megamenu_refresh_orphan_session(): void {
    $data = improgyp_megamenu_load_with_orphans();
    $_SESSION['megamenu_orphan_count'] = count($data['orphans']);
    $_SESSION['megamenu_orphan_list'] = array_slice($data['orphans'], 0, 30);
}
