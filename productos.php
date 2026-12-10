<?php
if (!defined('IMPROGYP_STATIC_EXPORT')) {
    require_once __DIR__ . '/lib/origen_publico.php';
    $improgyp_paginas = improgyp_origen_publico()['paginas'];
    if ($improgyp_paginas !== '') {
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . $improgyp_paginas . '/productos' . ($qs !== '' ? '?' . $qs : ''), true, 302);
        exit;
    }
}
$improgyp_page = 'tienda';
require_once __DIR__ . '/core_init.php';
include __DIR__ . '/components/head_store.php';
?>
<body class="antialiased">
<?php include __DIR__ . '/components/header.php'; ?>
<?php include __DIR__ . '/components/tienda_body.php'; ?>
<script>window.IMPROGYP_METRICS_PAGE = 'tienda';</script>
<script src="js/improgyp_metrics.js?v=<?= time() ?>"></script>
<script src="js/omnibar.js?v=<?= time() ?>"></script>
<script src="js/header_actions.js?v=<?= time() ?>"></script>
<script src="js/wishlist_dropdown.js?v=<?= time() ?>"></script>
<script src="js/locales_showroom.js?v=<?= time() ?>"></script>
<?php include __DIR__ . '/components/tienda_scripts.php'; ?>
<?php include __DIR__ . '/components/footer.php'; ?>
</body>
</html>
