<?php
/** @var array $sec */
/** @var string $base_url */
$cats = improgyp_landing_categorias_vitrina($sec);
if (empty($cats)) {
    return;
}
?>
<section class="max-w-[1200px] mx-auto px-6 pb-16">
    <?php include __DIR__ . '/landing_section_heading.php'; ?>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4" data-landing-cats>
        <?php foreach ($cats as $cat): ?>
        <a href="<?= htmlspecialchars($cat['href']) ?>" class="glass-card-landing cat-tile group" data-cat="<?= htmlspecialchars($cat['nombre_canonico'], ENT_QUOTES, 'UTF-8') ?>" data-count="<?= (int) $cat['count'] ?>"<?= empty($cat['en_vitrina']) ? ' hidden' : '' ?>>
            <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> group-hover:scale-110 transition-transform" data-landing-cat="icon"></i>
            <span class="text-[14px] md:text-[15px] font-black text-slate-800 leading-tight line-clamp-2" data-landing-cat="nombre"><?= htmlspecialchars($cat['nombre']) ?></span>
            <span class="text-xs md:text-[13px] font-bold text-slate-400 mt-1" data-landing-cat="count"><?= (int) $cat['count'] ?> productos</span>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="text-center mt-8">
        <a href="productos.php" class="inline-flex items-center gap-2 text-[15px] md:text-base font-black text-[#1B263B] hover:text-[#0E75AE] transition-colors">
            Ver catálogo completo <i class="fa-solid fa-arrow-right-long"></i>
        </a>
    </div>
</section>
