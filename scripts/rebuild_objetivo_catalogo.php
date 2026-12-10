#!/usr/bin/env php
<?php
/**
 * Reconstruye catalogo_IMPROGYP_objetivo.json y maestro.csv según familias variable.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('IMPROGYP_ROOT', dirname(__DIR__));
require_once IMPROGYP_ROOT . '/lib/catalogo_objetivo_variables_config.php';
require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_maestro.php';
require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';

$jsonIn = $argv[1] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_objetivo.json';
$jsonOut = $argv[2] ?? $jsonIn;
$csvOut = $argv[3] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_maestro.csv';

if (!file_exists($jsonIn)) {
    fwrite(STDERR, "No encontrado: $jsonIn\n");
    exit(1);
}

$data = json_decode(file_get_contents($jsonIn), true);
if (!is_array($data)) {
    fwrite(STDERR, "JSON inválido\n");
    exit(1);
}

$byCodigo = [];
foreach ($data['productos'] ?? [] as $p) {
    if (!is_array($p) || ($p['tipo'] ?? '') === 'variable') {
        continue;
    }
    $c = trim((string) ($p['codigo'] ?? ''));
    if ($c === '') {
        continue;
    }
    if (!isset($byCodigo[$c])) {
        $byCodigo[$c] = $p;
    }
}

$variantCodigos = [];
$families = improgyp_catalogo_familias_variable_def();
$variablesOut = [];

foreach ($families as $fam) {
    $slug = $fam['slug'];
    $nombrePadre = $fam['nombre'];
    $imgCode = $fam['imagen_codigo'] ?? ($fam['variantes'][0]['codigo'] ?? '');
    $ref = $byCodigo[$imgCode] ?? null;

    $variantes = [];
    $marca = 'IMPLED';
    $categoria = '';
    $desc = '';
    $imagen = '';

    foreach ($fam['variantes'] as $ord => $v) {
        $cod = $v['codigo'];
        $variantCodigos[$cod] = true;
        $src = $byCodigo[$cod] ?? null;
        if ($src) {
            if ($marca === 'IMPLED' && ($src['marca'] ?? '') !== '') {
                $marca = (string) $src['marca'];
            }
            if ($categoria === '' && ($src['categoria'] ?? '') !== '') {
                $categoria = (string) $src['categoria'];
            }
        }
        $precio = '';
        if ($src && !empty($src['presentaciones'][0]['precio'])) {
            $precio = preg_replace('/[^\d.]/', '', (string) $src['presentaciones'][0]['precio']);
        }
        $variantes[] = [
            'etiqueta' => $v['etiqueta'],
            'codigo' => $cod,
            'precio' => $precio,
            'imagen' => '',
            'nombre_csv' => $nombrePadre . ' ' . $v['etiqueta'],
        ];
    }

    if ($ref) {
        $imagen = (string) ($ref['imagen'] ?? '');
        $desc = trim((string) ($ref['desc_larga'] ?? ''));
        if ($marca === 'IMPLED' && ($ref['marca'] ?? '') !== '') {
            $marca = (string) $ref['marca'];
        }
        if ($categoria === '' && ($ref['categoria'] ?? '') !== '') {
            $categoria = (string) $ref['categoria'];
        }
    }
  // Descripciones padre por slug (fallback)
    $descPorSlug = [
        'cizalla-alta-calidad' => 'Cizalla de alta calidad para chapa y barras. Palancas largas según medida. Elige 18" o 30".',
        'llave-francesa' => 'Llave francesa ajustable cromada. Tamaños 8", 10" y 12" para taller y obra.',
        'llave-francesa-mango-caucho' => 'Llave francesa con mango de caucho antideslizante. Medidas 8", 10" y 12".',
        'llave-para-tubos' => 'Llave Stillson para tubería. Acero de alta resistencia. Tamaños 10" y 12".',
        'nivel-de-burbuja' => 'Nivel de burbuja de aluminio. Longitudes de 30 cm a 80 cm para albañilería y carpintería.',
        'martillo-combo-metal-serie-a' => 'Martillo combo de metal con mango de fibra (serie A). Pesos 1000 g, 2000 g y mango largo 5 kg.',
        'martillo-combo-metal-serie-b' => 'Martillo combo de metal serie industrial (acabado distinto). 1 kg, 2 kg y mango largo 5 kg.',
        'martillo-de-goma' => 'Martillo de goma negro para asentar piezas sin marcar. 12 oz y 24 oz.',
        'martillo-goma-silicona' => 'Martillo de goma silicona translúcido. 310 g y 410 g.',
        'lija-agua-pliego' => 'Lija de agua en pliego 230×280 mm. Granos #80 a #180.',
        'lija-normal-rollo' => 'Lija en rollo 29 cm × 50 m. Granos #80, #100, #120 y #150.',
        'lija-redonda-9-sin-huecos' => 'Lija redonda 9" sin perforaciones, para lijadoras eléctricas. Granos #80, #100 y #150.',
        'lija-redonda-9-6-huecos' => 'Lija redonda 9" con 6 perforaciones, ideal para lijadoras eléctricas. Granos #100, #120 y #150.',
        'lija-redonda-7-8-huecos' => 'Lija redonda 7" con 8 perforaciones. Granos #100, #120 y #150.',
        'lija-redonda-9-8-huecos' => 'Lija redonda 9" con 8 perforaciones. Granos #100, #120 y #150.',
        'guantes-dg-anti-corte' => 'Guantes anticorte DG. Tallas L y XL.',
        'cepillo-copa-alambre' => 'Cepillo copa de alambre trenzado para amoladora.',
        'boquilla-pulverizadora' => 'Boquillas repuesto para pulverizadora airless. Códigos 515, 517 y 519.',
        'cinta-malla-junta-exterior-provind' => 'Cinta malla para juntas exteriores de placas. Refuerzo autoadhesivo Provind.',
        'cinta-transparente-45mic' => 'Cinta transparente 45 mic. 100 % clear. 80 y 100 yardas.',
    ];
    if ($desc === '' && isset($descPorSlug[$slug])) {
        $desc = $descPorSlug[$slug];
    }

    // Mantener desc de piloto si ya existía en JSON anterior
    foreach ($data['productos'] ?? [] as $old) {
        if (($old['tipo'] ?? '') === 'variable' && ($old['slug'] ?? '') === $slug) {
            $d = trim((string) ($old['desc_larga'] ?? ''));
            if ($d !== '') {
                $desc = $d;
            }
            if (($old['imagen'] ?? '') !== '') {
                $imagen = (string) $old['imagen'];
            }
            break;
        }
    }

    if (isset($descPorSlug[$slug]) && str_starts_with($slug, 'lija-redonda-')) {
        $desc = $descPorSlug[$slug];
    }

    $catPorSlug = [
        'llave-mixta-cromada' => 'Herramientas Manuales',
        'llave-mixta-con-ratchet' => 'Herramientas Manuales',
        'llave-francesa' => 'Herramientas Manuales',
        'llave-francesa-mango-caucho' => 'Herramientas Manuales',
        'llave-para-tubos' => 'Herramientas Manuales',
        'cizalla-alta-calidad' => 'Herramientas Manuales',
        'martillo-combo-metal-serie-a' => 'Herramientas Manuales',
        'martillo-combo-metal-serie-b' => 'Herramientas Manuales',
        'martillo-de-goma' => 'Herramientas Manuales',
        'martillo-goma-silicona' => 'Herramientas Manuales',
        'espatula-profesional' => 'Herramientas Drywall',
        'nivel-de-burbuja' => 'Herramientas de Medición',
        'flexometro-cinta-metrica-bf' => 'Herramientas de Medición',
        'flexometro-cinta-metrica-km' => 'Herramientas de Medición',
        'lija-agua-pliego' => 'Abrasivos',
        'lija-normal-rollo' => 'Abrasivos',
        'lija-redonda-9-sin-huecos' => 'Abrasivos',
        'lija-redonda-9-6-huecos' => 'Abrasivos',
        'lija-redonda-7-8-huecos' => 'Abrasivos',
        'lija-redonda-9-8-huecos' => 'Abrasivos',
        'guantes-dg-anti-corte' => 'Seguridad Industrial',
        'cepillo-copa-alambre' => 'Accesorios',
        'boquilla-pulverizadora' => 'Accesorios',
        'cinta-malla-junta-exterior-provind' => 'Cintas',
        'cinta-transparente-45mic' => 'Cintas',
    ];
    if (isset($catPorSlug[$slug])) {
        $categoria = $catPorSlug[$slug];
    }

    $variablesOut[] = [
        'tipo' => 'variable',
        'slug' => $slug,
        'nombre' => $nombrePadre,
        'codigo' => '',
        'marca' => $marca,
        'categoria' => $categoria,
        'imagen' => $imagen,
        'imagenes' => [],
        'presentaciones' => [],
        'variantes' => $variantes,
        'desc_larga' => $desc,
        '_origen' => ['grupo' => $slug, 'variantes' => count($variantes)],
    ];
}

$simplesOut = [];
foreach ($data['productos'] ?? [] as $p) {
    if (!is_array($p) || ($p['tipo'] ?? '') === 'variable') {
        continue;
    }
    $c = trim((string) ($p['codigo'] ?? ''));
    if ($c === '' || isset($variantCodigos[$c])) {
        continue;
    }
    $simplesOut[] = $p;
}

usort($simplesOut, static function ($a, $b) {
    return strcmp($a['codigo'] ?? '', $b['codigo'] ?? '');
});

$productos = array_merge($variablesOut, $simplesOut);
$nv = count($variablesOut);
$varCount = 0;
foreach ($variablesOut as $v) {
    $varCount += count($v['variantes'] ?? []);
}

$data['productos'] = $productos;
$data['_meta']['productos_tienda'] = count($productos);
$data['_meta']['productos_variables_padre'] = $nv;
$data['_meta']['productos_simples'] = count($simplesOut);
$data['_meta']['variantes_total'] = $varCount;
$data['_meta']['import_csv_actual'] = 'CSV maestro v2 (Tipo + Grupo + medidas)';
$data['_meta']['familias_variable'] = array_column($families, 'slug');

file_put_contents(
    $jsonOut,
    json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);

$res = improgyp_objetivo_json_a_maestro_csv($jsonOut, $csvOut);
echo "JSON: {$nv} padres, {$varCount} variantes, " . count($simplesOut) . " simples → $jsonOut\n";
echo $res['message'] . ": {$res['rows']} filas → $csvOut\n";