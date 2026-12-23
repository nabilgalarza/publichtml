<?php
/** @var array $sec */
/** @var string $eyebrow opcional */
$h = improgyp_landing_section_heading($sec);
$headingVacio = $h['normal'] === '' && $h['resalt'] === '' && $h['sub'] === '';
?>
<div class="text-center mb-12" data-landing-heading<?= $headingVacio ? ' hidden' : '' ?>>
    <?php if (!empty($eyebrow)): ?>
    <p class="text-[10px] font-black uppercase tracking-[0.25em] text-[#0E75AE] mb-3"><?= htmlspecialchars($eyebrow) ?></p>
    <?php endif; ?>
    <h2 class="text-3xl md:text-4xl lg:text-5xl font-black text-slate-900 tracking-tight leading-tight">
        <span data-landing-title="normal"><?= htmlspecialchars($h['normal']) ?></span>
        <span class="laser-text block sm:inline" data-landing-title="resalt"<?= $h['resalt'] === '' ? ' hidden' : '' ?>><?= htmlspecialchars($h['resalt']) ?></span>
    </h2>
    <p class="text-slate-500 text-base md:text-lg mt-3 max-w-2xl mx-auto font-medium leading-relaxed" data-landing-title="sub"<?= $h['sub'] === '' ? ' hidden' : '' ?>><?= htmlspecialchars($h['sub']) ?></p>
</div>
