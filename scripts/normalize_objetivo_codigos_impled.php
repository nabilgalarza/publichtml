#!/usr/bin/env php
<?php
/**
 * Alinea codigos en catalogo_IMPROGYP_objetivo.json con IMPLED-Tabla 1.csv.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('IMPROGYP_ROOT', dirname(__DIR__));
require_once IMPROGYP_ROOT . '/lib/catalogo_codigos_impled_map.php';

$jsonPath = $argv[1] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_objetivo.json';
$data = json_decode(file_get_contents($jsonPath), true);
if (!is_array($data)) {
    fwrite(STDERR, "JSON inválido: $jsonPath\n");
    exit(1);
}

$renames = improgyp_catalogo_codigos_impled_renames();
$used = [];

foreach ($data['productos'] ?? [] as $p) {
    if (!is_array($p)) {
        continue;
    }
    $c = trim((string) ($p['codigo'] ?? ''));
    if ($c !== '') {
        $used[$c] = true;
    }
    if (($p['tipo'] ?? '') === 'variable') {
        foreach ($p['variantes'] ?? [] as $v) {
            $vc = trim((string) ($v['codigo'] ?? ''));
            if ($vc !== '') {
                $used[$vc] = true;
            }
        }
    }
}

$applyRename = static function (string $codigo) use ($renames, &$used): string {
    if ($codigo === '' || !isset($renames[$codigo])) {
        return $codigo;
    }
    $new = $renames[$codigo];
    if ($new === $codigo) {
        return $codigo;
    }
    if (isset($used[$new])) {
        fwrite(STDERR, "Omitido renombrar $codigo → $new (destino ya existe)\n");
        return $codigo;
    }
    unset($used[$codigo]);
    $used[$new] = true;

    return $new;
};

$renamed = 0;
foreach ($data['productos'] as &$p) {
    if (!is_array($p)) {
        continue;
    }
    $c = trim((string) ($p['codigo'] ?? ''));
    if ($c !== '') {
        $nc = $applyRename($c);
        if ($nc !== $c) {
            $p['codigo'] = $nc;
            $renamed++;
            echo "Simple renombrado: $c → $nc ({$p['nombre']})\n";
        }
    }
    if (($p['tipo'] ?? '') === 'variable') {
        foreach ($p['variantes'] ?? [] as &$v) {
            $vc = trim((string) ($v['codigo'] ?? ''));
            if ($vc === '') {
                continue;
            }
            $nvc = $applyRename($vc);
            if ($nvc !== $vc) {
                $v['codigo'] = $nvc;
                $renamed++;
                echo "Variante renombrada: $vc → $nvc ({$p['slug']})\n";
            }
        }
        unset($v);
    }
}
unset($p);

// IMPLED: 20LIJ08 = manual, 20LIJ06 = con mango (en web estaban cruzados).
$idx08 = null;
$idx06 = null;
foreach ($data['productos'] as $i => $p) {
    if (!is_array($p) || ($p['tipo'] ?? '') !== 'simple') {
        continue;
    }
    $c = $p['codigo'] ?? '';
    if ($c === '20LIJ08') {
        $idx08 = $i;
    }
    if ($c === '20LIJ06') {
        $idx06 = $i;
    }
}
if ($idx08 !== null && $idx06 !== null) {
    $a = $data['productos'][$idx08];
    $b = $data['productos'][$idx06];
    $swapFields = ['nombre', 'imagen', 'desc_larga', 'presentaciones'];
    foreach ($swapFields as $f) {
        $tmp = $a[$f] ?? null;
        $a[$f] = $b[$f] ?? null;
        $b[$f] = $tmp;
    }
    $a['nombre'] = 'Lijadora manual';
    $b['nombre'] = 'Lijadora manual con mango';
    $data['productos'][$idx08] = $a;
    $data['productos'][$idx06] = $b;
    echo "Corregido cruce LIJ08/LIJ06 según IMPLED (nombres + datos)\n";
}

if (!isset($used['20LIJ22'])) {
    $data['productos'][] = [
        'tipo' => 'simple',
        'slug' => '',
        'nombre' => 'Lija redonda 9" 6 huecos #150',
        'codigo' => '20LIJ22',
        'marca' => 'IMPLED',
        'categoria' => 'Abrasivos',
        'imagen' => 'img_catalogo/20LIJ21.png',
        'imagenes' => [],
        'presentaciones' => [['opcion' => '150', 'precio' => '']],
        'variantes' => [],
        'desc_larga' => 'Lija redonda 9" con 6 perforaciones, grano #150. Repuesto para lijadoras eléctricas.',
        '_origen' => ['notas' => 'alta_desde_IMPLED_Tabla_1'],
    ];
    $used['20LIJ22'] = true;
    echo "Añadido SKU faltante 20LIJ22\n";
}

file_put_contents(
    $jsonPath,
    json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
);
echo "Renombres aplicados: $renamed. JSON guardado: $jsonPath\n";