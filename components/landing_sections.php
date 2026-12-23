<?php
/** @var array $secciones */
/** @var string $base_url */

echo '<div id="landing-blocks">';
foreach ($secciones as $sec) {
    $tipo = $sec['tipo'] ?? '';
    if ($tipo === 'destacados') {
        $tipo = 'mas_vendidos';
    }
    if ($tipo === '') {
        continue;
    }
    $activo = !isset($sec['activo']) || $sec['activo'] !== false;
    echo '<div data-landing-block="' . htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') . '"' . ($activo ? '' : ' hidden') . '>';
    switch ($tipo) {
        case 'slider':
            include __DIR__ . '/landing_section_slider.php';
            break;
        case 'categorias':
            include __DIR__ . '/landing_section_categorias.php';
            break;
        case 'tendencias':
            include __DIR__ . '/landing_section_tendencias.php';
            break;
        case 'mas_vendidos':
        case 'destacados':
            include __DIR__ . '/landing_section_mas_vendidos.php';
            break;
        case 'cta':
            include __DIR__ . '/landing_section_cta.php';
            break;
        case 'nosotros':
            include __DIR__ . '/landing_section_nosotros.php';
            break;
        case 'blog':
            include __DIR__ . '/home_blog_section.php';
            break;
        case 'logos':
            include __DIR__ . '/landing_section_logos.php';
            break;
        case 'locales':
            include __DIR__ . '/landing_section_locales.php';
            break;
        case 'features':
            include __DIR__ . '/landing_section_features.php';
            break;
    }
    echo '</div>';
}
echo '</div>';
