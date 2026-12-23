<?php
require_once __DIR__ . '/lib/origen_publico.php';
if (!defined('IMPROGYP_STATIC_EXPORT')) {
    if (improgyp_peticion_desde_edge()) {
        improgyp_preparar_vista_edge('/productos.php');
    } else {
        $improgyp_paginas = improgyp_origen_publico()['paginas'];
        if ($improgyp_paginas !== '' && !improgyp_host_es_local()) {
            $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
            header('Location: ' . $improgyp_paginas . '/productos' . ($qs !== '' ? '?' . $qs : ''), true, 302);
            exit;
        }
    }
}
$improgyp_page = 'tienda';
require_once __DIR__ . '/core_init.php';
include __DIR__ . '/components/head_store.php';
?>
<body class="antialiased">
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/tienda_body.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.0.6/purify.min.js"></script>
<script src="js/improgyp_origin.js?v=<?= @filemtime(__DIR__ . '/js/improgyp_origin.js') ?: 1 ?>"></script>
<script>window.IMPROGYP_METRICS_PAGE = 'tienda';</script>
<script src="js/improgyp_metrics.js?v=<?= @filemtime(__DIR__ . '/js/improgyp_metrics.js') ?: 1 ?>"></script>
<script src="js/omnibar.js?v=<?= @filemtime(__DIR__ . '/js/omnibar.js') ?: 1 ?>"></script>
<script src="js/header_actions.js?v=<?= @filemtime(__DIR__ . '/js/header_actions.js') ?: 1 ?>"></script>
<script src="js/wishlist_dropdown.js?v=<?= @filemtime(__DIR__ . '/js/wishlist_dropdown.js') ?: 1 ?>"></script>
<script src="js/locales_showroom.js?v=<?= @filemtime(__DIR__ . '/js/locales_showroom.js') ?: 1 ?>"></script>
<?php include __DIR__ . '/components/tienda_scripts.php'; ?>
<?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>
