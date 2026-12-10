<?php
if (!defined('IMPROGYP_STATIC_EXPORT')) {
    require_once __DIR__ . '/lib/origen_publico.php';
    $improgyp_paginas = improgyp_origen_publico()['paginas'];
    if ($improgyp_paginas !== '') {
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . $improgyp_paginas . '/' . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }
}
$improgyp_page = 'home';
require_once __DIR__ . '/core_init.php';
require_once __DIR__ . '/lib/landing_helpers.php';

improgyp_landing_ensure_ranking_cache();
$landing_cfg = improgyp_landing_config();
$hero = $landing_cfg['hero'];
$secciones = $landing_cfg['secciones'];
?>
<!DOCTYPE html>
<html lang="es" prefix="og: http://ogp.me/ns#">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= htmlspecialchars($seo_titulo) ?></title>
    <meta name="description" content="<?= htmlspecialchars($seo_desc) ?>">
    <?php include __DIR__ . '/components/seo_meta_og.php'; ?>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1B263B">
    <link rel="icon" type="image/png" href="favicon-app.png?v=5">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>var IMPROGYP_BASE_URL = <?= json_encode($base_url ?? '', JSON_UNESCAPED_SLASHES) ?>;</script>
    <script>window.IMPROGYP_ORIGIN = <?= json_encode(improgyp_origen_publico(), JSON_UNESCAPED_SLASHES) ?>;</script>
    <script src="js/improgyp_origin.js?v=<?= @filemtime(__DIR__ . '/js/improgyp_origin.js') ?: time() ?>"></script>
    <?php require_once __DIR__ . '/lib/checkout_helpers.php'; ?>
    <script>
        window.IMPROGYP_MOSTRAR_PRECIOS = <?= json_encode(improgyp_mostrar_precios()) ?>;
        window.improgypMostrarPrecios = function () { return window.IMPROGYP_MOSTRAR_PRECIOS === true; };
        window.improgypPrecioNumero = function (valor) {
            if (valor == null || valor === '') return 0;
            var n = parseFloat(String(valor).split('|')[0].replace(/[^0-9.]/g, ''));
            return (!isNaN(n) && n > 0) ? n : 0;
        };
    </script>
    <?php include __DIR__ . '/components/landing_styles.php'; ?>
</head>
<body class="antialiased landing-page">
<?php include __DIR__ . '/components/header.php'; ?>

<main class="landing-main pt-28 md:pt-36 pb-28 md:pb-0">
    <?php if (!empty($hero['activo'])): ?>
    <?php include __DIR__ . '/components/landing_hero.php'; ?>
                            <?php endif; ?>
    <?php include __DIR__ . '/components/landing_sections.php'; ?>
    </main>

<?php include __DIR__ . '/components/product_modal.php'; ?>
    <?php include __DIR__ . '/components/footer.php'; ?>
<?php if (!empty($prod_compartido)):
    $openIdent = !empty($prod_compartido['codigo']) ? $prod_compartido['codigo'] : ($prod_compartido['nombre'] ?? '');
?>
<script>window.IMPROGYP_OPEN_PRODUCT = <?= json_encode($openIdent, JSON_UNESCAPED_UNICODE) ?>;</script>
                                <?php endif; ?>
<script>window.IMPROGYP_METRICS_PAGE = 'home';</script>
<script src="js/improgyp_metrics.js?v=<?= @filemtime(__DIR__ . '/js/improgyp_metrics.js') ?: 1 ?>"></script>
<script src="js/header_actions.js?v=<?= @filemtime(__DIR__ . '/js/header_actions.js') ?: 1 ?>"></script>
<script src="js/wishlist_dropdown.js?v=<?= @filemtime(__DIR__ . '/js/wishlist_dropdown.js') ?: 1 ?>"></script>
<script src="js/omnibar.js?v=<?= @filemtime(__DIR__ . '/js/omnibar.js') ?: 1 ?>"></script>
<script src="js/landing_header.js?v=<?= @filemtime(__DIR__ . '/js/landing_header.js') ?: 1 ?>"></script>
<script src="js/locales_showroom.js?v=<?= @filemtime(__DIR__ . '/js/locales_showroom.js') ?: 1 ?>"></script>
<script src="js/landing_home.js?v=<?= @filemtime(__DIR__ . '/js/landing_home.js') ?: 1 ?>"></script>
<script src="js/landing_products.js?v=<?= @filemtime(__DIR__ . '/js/landing_products.js') ?: 1 ?>"></script>
<script src="js/landing_carousel.js?v=<?= @filemtime(__DIR__ . '/js/landing_carousel.js') ?: 1 ?>"></script>
</body>
</html>
