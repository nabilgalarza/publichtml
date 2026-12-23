<?php
$etiqueta = $sec['etiqueta'] ?? 'IMPROGYP';
$titulo = $sec['titulo'] ?? '¿Listo para tu próximo proyecto?';
$sub = $sec['subtitulo'] ?? '';
$ctaText = $sec['cta_texto'] ?? 'Ir a la tienda';
$ctaUrl = $sec['cta_url'] ?? 'productos.php';
$ctaImg = trim($sec['imagen'] ?? '');
$ctaImgUrl = $ctaImg !== '' ? improgyp_landing_img_url($ctaImg, $base_url ?? '') : '';
?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10 md:py-14">
    <a href="<?= htmlspecialchars($ctaUrl) ?>" class="rompetrafico rompetrafico--home-cta no-underline text-white <?= $ctaImgUrl ? 'rompetrafico-has-image' : 'rompetrafico-text-only' ?>" data-landing-field="url">
        <div class="rt-copy-panel">
            <div class="rt-content">
                <span class="rt-glass-pill"><i class="fa-solid fa-bolt"></i> <span data-landing-field="etiqueta"><?= htmlspecialchars($etiqueta) ?></span></span>
                <h2 class="rt-title" data-landing-field="titulo"><?= htmlspecialchars($titulo) ?></h2>
                <p class="rt-desc" data-landing-field="subtitulo"<?= $sub === '' ? ' hidden' : '' ?>><?= htmlspecialchars($sub) ?></p>
                <span class="rt-home-cta-btn">
                    <span data-landing-field="cta_texto"><?= htmlspecialchars($ctaText) ?></span> <i class="fa-solid fa-arrow-right"></i>
                </span>
            </div>
        </div>
        <div class="rt-media-panel" aria-hidden="true" data-landing-field="imagen-wrap"<?= $ctaImgUrl === '' ? ' hidden' : '' ?>>
            <img<?= $ctaImgUrl !== '' ? ' src="' . htmlspecialchars($ctaImgUrl) . '"' : '' ?> alt="" loading="lazy" data-landing-field="imagen" onerror="this.onerror=null;this.src='favicon-app.png?v=5';">
        </div>
    </a>
</section>
