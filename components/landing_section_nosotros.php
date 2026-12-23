<?php
/** @var array $sec */
/** @var string $base_url */
$eyebrow = trim($sec['eyebrow'] ?? '');
$tNormal = trim($sec['titulo_normal'] ?? '');
$tResalt = trim($sec['titulo_resaltado'] ?? '');
$texto = trim($sec['texto'] ?? '');
$s1v = trim($sec['stat1_valor'] ?? '');
$s1l = trim($sec['stat1_etiqueta'] ?? '');
$s2v = trim($sec['stat2_valor'] ?? '');
$s2l = trim($sec['stat2_etiqueta'] ?? '');
$img = trim($sec['imagen'] ?? '');
$imgUrl = $img !== '' ? improgyp_landing_img_url($img, $base_url ?? '') : '';
$hasStats = ($s1v !== '' && $s1l !== '') || ($s2v !== '' && $s2l !== '');
?>
<section id="nosotros" class="landing-nosotros-section max-w-[1200px] mx-auto px-6 py-14 md:py-20 scroll-mt-24">
    <div class="landing-nosotros-grid">
        <div class="landing-nosotros-copy">
            <p class="text-[10px] font-black uppercase tracking-[0.25em] text-[#0E75AE] mb-4" data-landing-field="eyebrow"<?= $eyebrow === '' ? ' hidden' : '' ?>><?= htmlspecialchars($eyebrow) ?></p>
            <h2 class="text-2xl sm:text-3xl md:text-4xl font-black text-[#1B263B] tracking-tight leading-[1.12] mb-5 uppercase"<?= ($tNormal === '' && $tResalt === '') ? ' hidden' : '' ?>>
                <span class="block sm:inline" data-landing-title="normal"><?= htmlspecialchars($tNormal) ?></span>
                <span class="block sm:inline <?= $tNormal !== '' ? 'sm:ml-1' : '' ?>"><span class="laser-text normal-case" data-landing-title="resalt"<?= $tResalt === '' ? ' hidden' : '' ?>><?= htmlspecialchars($tResalt) ?></span></span>
            </h2>
            <p class="text-slate-600 text-base md:text-lg leading-relaxed font-medium max-w-xl" data-landing-field="texto"<?= $texto === '' ? ' hidden' : '' ?>><?= nl2br(htmlspecialchars($texto)) ?></p>
            <div class="landing-nosotros-stats mt-8 md:mt-10" data-landing-stats<?= $hasStats ? '' : ' hidden' ?>>
                <div class="landing-nosotros-stat" data-landing-stat="1"<?= ($s1v === '' || $s1l === '') ? ' hidden' : '' ?>>
                    <p class="text-2xl md:text-3xl font-black text-[#1B263B] leading-none" data-landing-field="stat1_valor"><?= htmlspecialchars($s1v) ?></p>
                    <p class="text-sm font-bold text-slate-500 mt-1.5 uppercase tracking-wide" data-landing-field="stat1_etiqueta"><?= htmlspecialchars($s1l) ?></p>
                </div>
                <div class="landing-nosotros-stat" data-landing-stat="2"<?= ($s2v === '' || $s2l === '') ? ' hidden' : '' ?>>
                    <p class="text-2xl md:text-3xl font-black text-[#1B263B] leading-none" data-landing-field="stat2_valor"><?= htmlspecialchars($s2v) ?></p>
                    <p class="text-sm font-bold text-slate-500 mt-1.5 uppercase tracking-wide" data-landing-field="stat2_etiqueta"><?= htmlspecialchars($s2l) ?></p>
                </div>
            </div>
        </div>
        <div class="landing-nosotros-media" data-landing-field="imagen-wrap"<?= $imgUrl === '' ? ' hidden' : '' ?>>
            <div class="landing-nosotros-media-frame">
                <img<?= $imgUrl !== '' ? ' src="' . htmlspecialchars($imgUrl) . '"' : '' ?> alt="IMPROGYP — Quiénes somos" loading="lazy" class="landing-nosotros-img" data-landing-field="imagen" onerror="this.onerror=null;this.src='favicon-app.png?v=5';">
            </div>
        </div>
    </div>
</section>
