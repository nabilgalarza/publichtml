<?php
/** @var array $sec */
/** @var string $base_url */
$slides = $sec['slides'] ?? [];
if (empty($slides)) return;
$autoplay = ($sec['autoplay'] ?? true) !== false;
$interval = max(3000, (int) ($sec['intervalo_ms'] ?? 6000));
$multi = count($slides) > 1;
?>
<section class="max-w-[1200px] mx-auto px-6 pb-16">
    <div class="landing-slider-shell relative rounded-[2rem] overflow-hidden shadow-2xl border border-slate-200/80 bg-[#0f172a] min-h-[280px] md:min-h-[360px]" id="landing-slider" data-autoplay="<?= $autoplay ? '1' : '0' ?>" data-interval="<?= (int) $interval ?>">
        <div class="landing-slider-viewport h-full min-h-[280px] md:min-h-[360px]" id="landing-slider-viewport" <?= $multi ? 'tabindex="0" role="region" aria-roledescription="carrusel" aria-label="Promociones destacadas"' : '' ?>>
            <div class="landing-slider-track">
                <?php foreach ($slides as $i => $slide):
                    $img = improgyp_landing_img_url($slide['imagen'] ?? '', $base_url);
                    $ctaUrl = $slide['cta_url'] ?? 'productos.php';
                    $ctaText = $slide['cta_texto'] ?? 'Ver más';
                ?>
                <article class="landing-slide relative min-h-[280px] md:min-h-[360px] shrink-0" data-slide="<?= $i ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
                    <img<?= $img !== '' ? ' src="' . htmlspecialchars($img) . '"' : '' ?> alt="" class="absolute inset-0 w-full h-full object-cover" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>" data-landing-slide="imagen"<?= $img === '' ? ' hidden' : '' ?>>
                    <div class="absolute inset-0 bg-gradient-to-r from-[#0f172a]/95 via-[#0f172a]/70 to-transparent z-10 pointer-events-none" aria-hidden="true"></div>
                    <div class="relative z-20 flex flex-col justify-center h-full min-h-[280px] md:min-h-[360px] p-8 md:p-14 max-w-xl">
                        <span class="inline-block text-[10px] font-black uppercase tracking-widest text-[#0E75AE] mb-3" data-landing-slide="etiqueta"<?= empty($slide['etiqueta']) ? ' hidden' : '' ?>><?= htmlspecialchars($slide['etiqueta'] ?? '') ?></span>
                        <h2 class="text-2xl md:text-4xl font-black text-white leading-tight mb-3" data-landing-slide="titulo"><?= htmlspecialchars($slide['titulo'] ?? '') ?></h2>
                        <p class="text-slate-300 text-sm md:text-base mb-6 font-medium" data-landing-slide="subtitulo"<?= empty($slide['subtitulo']) ? ' hidden' : '' ?>><?= htmlspecialchars($slide['subtitulo'] ?? '') ?></p>
                        <a href="<?= htmlspecialchars($ctaUrl) ?>" class="inline-flex items-center gap-2 bg-[#0E75AE] hover:bg-white hover:text-[#1B263B] text-white font-black px-6 py-3 rounded-xl transition-colors text-sm w-fit" data-landing-slide="cta">
                            <span data-landing-slide="cta-texto"><?= htmlspecialchars($ctaText) ?></span> <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
        <button type="button" class="landing-slider-nav landing-slider-prev" aria-label="Banner anterior" id="landing-slider-prev"<?= $multi ? '' : ' hidden' ?>>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        <button type="button" class="landing-slider-nav landing-slider-next" aria-label="Banner siguiente" id="landing-slider-next"<?= $multi ? '' : ' hidden' ?>>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
        <span class="sr-only" aria-live="polite" id="landing-slider-status"></span>
        <div class="landing-slider-dots-wrap absolute bottom-4 left-0 right-0 z-30 flex justify-center gap-2 pointer-events-none" id="slider-dots-wrap"<?= $multi ? '' : ' hidden' ?>>
            <div class="flex justify-center gap-2 pointer-events-auto" id="slider-dots">
                <?php foreach ($slides as $i => $slide): ?>
                <button type="button" class="w-2 h-2 rounded-full bg-white/40 hover:bg-white transition-all slider-dot <?= $i === 0 ? '!w-6 !bg-white' : '' ?>" data-goto="<?= $i ?>" aria-label="Slide <?= $i + 1 ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<script>
(function(){
    const shell = document.getElementById('landing-slider');
    const viewport = document.getElementById('landing-slider-viewport');
    const prevBtn = document.getElementById('landing-slider-prev');
    const nextBtn = document.getElementById('landing-slider-next');
    const statusEl = document.getElementById('landing-slider-status');
    function slideNodes() {
        return viewport ? [...viewport.querySelectorAll('.landing-slide')].filter((s) => !s.hidden) : [];
    }
    function dotNodes() {
        return [...document.querySelectorAll('#slider-dots .slider-dot')];
    }
    if (!shell || !viewport || !slideNodes().length) return;

    function autoplayOn() { return shell.dataset.autoplay !== '0'; }
    function intervalMs() { return Math.max(3000, parseInt(shell.dataset.interval || '6000', 10) || 6000); }
    let cur = 0;
    let autoplayTimer = null;
    let skipScrollSync = false;
    let scrollSyncTimer = null;

    function slideTitle(idx) {
        const nodes = slideNodes();
        const h = nodes[idx]?.querySelector('h2');
        return h ? h.textContent.trim() : ('Diapositiva ' + (idx + 1));
    }

    function slideScrollLeft(index) {
        const slide = slideNodes()[index];
        return slide ? slide.offsetLeft : 0;
    }

    function syncDotsAndA11y() {
        const slides = slideNodes();
        const dots = dotNodes();
        slides.forEach((s, j) => s.setAttribute('aria-hidden', j === cur ? 'false' : 'true'));
        dots.forEach((d, j) => {
            d.classList.toggle('!w-6', j === cur);
            d.classList.toggle('!bg-white', j === cur);
            d.classList.toggle('bg-white/40', j !== cur);
            d.setAttribute('aria-current', j === cur ? 'true' : 'false');
        });
        if (statusEl) statusEl.textContent = slideTitle(cur);
    }

    function indexFromScroll() {
        const slides = slideNodes();
        const w = viewport.clientWidth || 1;
        return Math.max(0, Math.min(slides.length - 1, Math.round(viewport.scrollLeft / w)));
    }

    function show(i, fromUser) {
        const slides = slideNodes();
        if (!slides.length) return;
        const next = (i + slides.length) % slides.length;
        skipScrollSync = true;
        cur = next;
        syncDotsAndA11y();
        viewport.scrollTo({
            left: slideScrollLeft(next),
            behavior: 'smooth',
        });
        window.setTimeout(() => { skipScrollSync = false; }, fromUser ? 450 : 50);
        if (fromUser) restartAutoplay();
    }

    function onScrollEnd() {
        if (skipScrollSync) return;
        const idx = indexFromScroll();
        if (idx === cur) return;
        cur = idx;
        syncDotsAndA11y();
        restartAutoplay();
    }

    function stopAutoplay() {
        if (autoplayTimer) {
            clearInterval(autoplayTimer);
            autoplayTimer = null;
        }
    }

    function startAutoplay() {
        if (!autoplayOn()) return;
        stopAutoplay();
        autoplayTimer = setInterval(() => show(cur + 1, false), intervalMs());
    }

    function restartAutoplay() {
        if (!autoplayOn()) return;
        startAutoplay();
    }

    document.getElementById('slider-dots')?.addEventListener('click', (e) => {
        const dot = e.target.closest('.slider-dot');
        if (!dot) return;
        show(parseInt(dot.dataset.goto, 10), true);
    });
    window.addEventListener('improgyp-slider-refresh', () => {
        cur = 0;
        syncDotsAndA11y();
        viewport.scrollTo({ left: 0, behavior: 'auto' });
        restartAutoplay();
    });
    prevBtn?.addEventListener('click', () => show(cur - 1, true));
    nextBtn?.addEventListener('click', () => show(cur + 1, true));

    shell.addEventListener('mouseenter', stopAutoplay);
    shell.addEventListener('mouseleave', startAutoplay);
    shell.addEventListener('focusin', stopAutoplay);
    shell.addEventListener('focusout', (e) => {
        if (!shell.contains(e.relatedTarget)) startAutoplay();
    });

    viewport.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') { e.preventDefault(); show(cur - 1, true); }
        if (e.key === 'ArrowRight') { e.preventDefault(); show(cur + 1, true); }
    });

    viewport.addEventListener('scroll', () => {
        window.clearTimeout(scrollSyncTimer);
        scrollSyncTimer = window.setTimeout(onScrollEnd, 80);
    }, { passive: true });

    if ('onscrollend' in viewport) {
        viewport.addEventListener('scrollend', onScrollEnd, { passive: true });
    }

    const onResize = () => {
        skipScrollSync = true;
        viewport.scrollTo({ left: slideScrollLeft(cur), behavior: 'auto' });
        window.setTimeout(() => { skipScrollSync = false; }, 50);
    };
    window.addEventListener('resize', onResize, { passive: true });

    syncDotsAndA11y();
    onResize();
    startAutoplay();
})();
</script>