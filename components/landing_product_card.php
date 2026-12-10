<?php
/**
 * Card de producto home (una unidad).
 * @var array $prod
 * @var string $base_url
 */
$esVariable = (($prod['tipo'] ?? '') === 'variable') && !empty($prod['variantes']) && is_array($prod['variantes']);
if ($esVariable && !empty($prod['slug'])) {
    $ident = $prod['slug'];
} elseif (!empty($prod['codigo'])) {
    $ident = $prod['codigo'];
} else {
    $ident = $prod['nombre'] ?? '';
}
$safeIdent = htmlspecialchars($ident, ENT_QUOTES, 'UTF-8');
$safeJs = htmlspecialchars($ident, ENT_QUOTES, 'UTF-8');
$img = improgyp_landing_img_url($prod['imagen'] ?? $prod['imagen_url'] ?? '', $base_url ?? '');
$badge = $prod['_badge'] ?? '';
$badgeHtml = improgyp_landing_card_badge_html($badge);
$codigoCard = trim((string) ($prod['codigo'] ?? ''));
if ($codigoCard === '' && $esVariable) {
    foreach ($prod['variantes'] as $variante) {
        $vc = trim((string) ($variante['codigo'] ?? ''));
        if ($vc !== '') {
            $codigoCard = $vc;
            break;
        }
    }
}
require_once dirname(__DIR__) . '/lib/checkout_helpers.php';
$precioHtml = '';
if (improgyp_mostrar_precios()) {
    if ($esVariable) {
        $nums = [];
        foreach ($prod['variantes'] as $variante) {
            $n = (float) preg_replace('/[^\d.]/', '', (string) ($variante['precio'] ?? ''));
            if ($n > 0) {
                $nums[] = $n;
            }
        }
        if ($nums) {
            $precioHtml = 'Desde $' . min($nums);
        }
    } elseif (!empty($prod['presentaciones'][0]['precio'])) {
        $p = trim(explode('|', (string) $prod['presentaciones'][0]['precio'])[0]);
        $n = (float) preg_replace('/[^\d.]/', '', $p);
        if ($n > 0) {
            $precioHtml = strpos($p, '$') !== false ? $p : '$' . $p;
        }
    }
}
$descCorta = 'Herramienta profesional.';
if (!empty($prod['desc_larga'])) {
    $snippet = function_exists('mb_substr')
        ? mb_substr($prod['desc_larga'], 0, 65)
        : substr($prod['desc_larga'], 0, 65);
    $descCorta = $snippet . '...';
}
?>
<article class="glass-card improgyp-home-product-card h-full">
    <div class="product-img-wrapper" data-open-product="<?= $safeIdent ?>">
        <?= $badgeHtml ?>
        <button type="button" class="btn-wishlist improgyp-home-wishlist-btn" data-wishlist-id="<?= $safeIdent ?>" title="Añadir a deseos" onclick="event.stopPropagation(); typeof toggleWishlistLanding==='function'&&toggleWishlistLanding('<?= $safeJs ?>')"><i class="fa-regular fa-heart"></i></button>
        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($prod['nombre'] ?? '') ?>" class="product-img cursor-pointer" loading="lazy" onerror="this.onerror=null;this.src='favicon-app.png?v=5';">
    </div>
    <div class="flex flex-col flex-grow cursor-pointer improgyp-home-card-body" data-open-product="<?= $safeIdent ?>">
        <span class="brand-label"><?= htmlspecialchars($prod['marca'] ?? 'IMPROGYP') ?></span>
        <h4 class="text-slate-900 font-bold mb-1 text-base md:text-lg leading-tight line-clamp-2 min-h-[40px] flex items-center md:h-auto"><?= htmlspecialchars($prod['nombre'] ?? '') ?></h4>
        <?php if (!empty($prod['categoria'])): ?>
        <span class="block text-xs md:text-[13px] font-bold uppercase tracking-wide text-slate-400 mb-1.5 leading-tight"><?= htmlspecialchars($prod['categoria']) ?></span>
        <?php endif; ?>
        <?php if ($codigoCard !== ''): ?>
        <span class="sku-label self-start mb-2"><?= htmlspecialchars($codigoCard) ?></span>
        <?php endif; ?>
        <p class="hidden md:block text-base text-slate-500 mb-3 flex-grow leading-relaxed"><?= htmlspecialchars($descCorta, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($precioHtml !== ''): ?>
        <div class="flex justify-between items-end mt-auto mb-3">
            <div>
                <p class="text-[11px] md:text-xs text-slate-400 font-bold uppercase mb-0.5">Precio</p>
                <span class="text-lg md:text-xl font-black text-slate-800"><?= htmlspecialchars($precioHtml) ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <button type="button" class="btn-IMPROGYP w-full text-[15px] md:text-sm py-2.5 h-11 md:h-10 mt-auto improgyp-home-card-detail-btn" data-open-product="<?= $safeIdent ?>">
        <i class="fa-solid fa-eye"></i> <span class="ml-1">Ver detalle</span>
    </button>
</article>
