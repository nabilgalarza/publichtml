<?php
/**
 * Modal de producto compartido (tienda + home).
 * Home: mismo layout que tienda + botón "Ver en la tienda".
 */
$modal_home = ($improgyp_page ?? '') === 'home';
?>
<div class="modal-overlay<?= $modal_home ? ' hidden' : '' ?>" id="product-modal" onclick="typeof cerrarModalProducto==='function'?cerrarModalProducto(event):(typeof cerrarModalProductoLanding==='function'&&cerrarModalProductoLanding(event))" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-hidden="true">
    <div class="product-modal-content improgyp-product-modal flex flex-col md:flex-row gap-0 md:gap-6 px-4 py-5 sm:p-5 relative bg-white w-full max-w-3xl mx-2 sm:mx-4 rounded-2xl shadow-2xl custom-scrollbar" onclick="event.stopPropagation()">
        <button type="button" class="absolute top-3 right-3 md:top-4 md:right-4 text-slate-400 hover:text-rose-500 text-xl z-20 w-8 h-8 flex items-center justify-center bg-slate-100 md:bg-transparent rounded-full transition-colors" onclick="typeof cerrarModalProducto==='function'?cerrarModalProducto():(typeof cerrarModalProductoLanding==='function'&&cerrarModalProductoLanding())" aria-label="Cerrar">&times;</button>
        <div class="improgyp-modal-photo w-full md:w-5/12 bg-[#f8fafc] rounded-xl p-3 md:p-4 flex flex-col justify-center items-center relative mb-3 md:mb-0 border border-slate-100 flex-shrink-0">
            <div id="modal-ranking-badge" class="hidden absolute top-3 left-3 z-20 pointer-events-none"></div>
            <div class="improgyp-modal-img-wrap relative w-full">
                <div id="modal-img-stage" class="w-full max-h-48 sm:max-h-56 md:max-h-64 flex items-center justify-center overflow-hidden rounded-lg">
                    <img id="modal-img" src="" alt="" class="w-full max-h-48 sm:max-h-56 md:max-h-64 object-contain" onerror="this.onerror=null; this.src='favicon-app.png?v=5';">
                </div>
                <button type="button" id="modal-img-zoom-btn" class="improgyp-photo-zoom-hint absolute bottom-1.5 right-1.5 z-20 inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-white/90 hover:bg-[#1B263B] text-slate-600 hover:text-white border border-slate-200/80 shadow-sm text-[11px] font-bold backdrop-blur-sm transition-colors cursor-zoom-in" aria-label="Ampliar foto del producto" title="Ampliar foto">
                    <i class="fa-solid fa-magnifying-glass-plus text-[11px]" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Ampliar</span>
                </button>
            </div>
            <div id="modal-gallery-thumbs" class="hidden flex flex-wrap gap-1.5 mt-3 justify-center w-full"></div>
        </div>
        <div class="improgyp-modal-copy w-full md:w-7/12 flex flex-col pt-1 min-h-0 flex-1">
            <div class="improgyp-modal-body">
                <div class="improgyp-modal-scroll custom-scrollbar">
                    <span id="modal-marca-label" class="brand-label"></span>
                    <h2 id="modal-title" class="text-xl md:text-2xl font-black text-slate-800 mb-1 leading-tight"></h2>
                    <span id="modal-cat" class="block text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1.5 leading-tight"></span>
                    <span id="modal-sku-label" class="sku-label self-start mb-2 md:mb-4"></span>
                    <p id="modal-desc" class="text-[13px] text-slate-500 mb-3 md:mb-4 whitespace-pre-line"></p>
                    <div class="mb-3 md:mb-4 flex-shrink-0">
                        <p id="modal-options-label" class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-2">Presentaciones disponibles</p>
                        <div id="modal-presentations" class="flex flex-wrap gap-2"></div>
                    </div>
                    <div id="modal-related-container"></div>
                </div>
                <div class="improgyp-modal-scroll-fade" aria-hidden="true"></div>
            </div>
            <?php if ($modal_home): ?>
            <div class="improgyp-modal-footer improgyp-modal-footer--home mt-auto pt-4 border-t border-slate-100 flex-shrink-0 flex flex-col gap-3">
                <div class="improgyp-modal-footer__actions flex gap-2 w-full justify-end">
                    <button type="button" id="modal-btn-share" class="w-10 h-10 shrink-0 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-slate-400 hover:text-[#1B263B] hover:border-[#1B263B]/30" title="Compartir producto"><i class="fa-solid fa-share-nodes"></i></button>
                    <button type="button" id="modal-btn-wishlist" class="w-10 h-10 shrink-0 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm" title="Lista de deseos"></button>
                    <div id="modal-btn-add-wrapper" class="flex-1 min-w-0 max-w-[200px] sm:max-w-[220px]">
                        <button type="button" id="modal-btn-add" class="btn-IMPROGYP w-full h-10 text-[13px] px-4"><i class="fa-solid fa-cart-plus"></i> <span class="ml-1">Añadir</span></button>
                    </div>
                </div>
                <div class="improgyp-modal-footer__bottom flex items-end justify-between gap-3 w-full">
                    <div id="modal-price-block" class="hidden min-w-0 flex-shrink">
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mb-1">Precio</p>
                        <span id="modal-price" class="text-xl sm:text-2xl font-black text-slate-800 tabular-nums leading-tight break-words"></span>
                    </div>
                    <a id="modal-btn-shop" href="productos.php" class="h-10 inline-flex items-center justify-center gap-2 px-3 sm:px-4 rounded-lg border-2 border-[#1B263B] text-[#1B263B] font-black text-[10px] sm:text-[11px] uppercase tracking-wide hover:bg-[#1B263B] hover:text-white transition-colors shrink-0 whitespace-nowrap" title="Ver en la tienda">
                        Ver en la tienda <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="improgyp-modal-footer mt-auto pt-4 border-t border-slate-100 flex-shrink-0 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div id="modal-price-block" class="hidden min-w-0 flex-shrink-0">
                    <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest mb-1">Precio</p>
                    <span id="modal-price" class="text-xl sm:text-2xl font-black text-slate-800 tabular-nums leading-tight break-words"></span>
                </div>
                <div class="flex gap-2 w-full md:w-auto md:flex-shrink-0">
                    <button type="button" id="modal-btn-share" class="w-10 h-10 shrink-0 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-slate-400 hover:text-[#1B263B] hover:border-[#1B263B]/30" title="Compartir producto"><i class="fa-solid fa-share-nodes"></i></button>
                    <button type="button" id="modal-btn-wishlist" class="w-10 h-10 shrink-0 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm" title="Lista de deseos"></button>
                    <div id="modal-btn-add-wrapper" class="flex-1 min-w-0 md:flex-none">
                        <button type="button" id="modal-btn-add" class="btn-IMPROGYP w-full md:w-28 h-10 text-[13px] px-4"><i class="fa-solid fa-cart-plus"></i> <span class="ml-1">Añadir</span></button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<style>
    #modal-img-stage { cursor: zoom-in; }
    #improgyp-photo-lightbox {
        position: fixed;
        inset: 0;
        z-index: 3500;
        display: flex;
        flex-direction: column;
        background: rgba(15, 23, 42, 0.94);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.22s ease, visibility 0.22s ease;
    }
    #improgyp-photo-lightbox.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }
    .improgyp-lb-stage {
        flex: 1 1 auto;
        min-height: 0;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        touch-action: none;
        user-select: none;
        -webkit-user-select: none;
        cursor: zoom-in;
    }
    .improgyp-lb-stage.is-zoomed { cursor: grab; }
    .improgyp-lb-stage.is-dragging { cursor: grabbing; }
    #improgyp-lb-img {
        max-width: min(92vw, 920px);
        max-height: min(76dvh, 76vh);
        width: auto;
        height: auto;
        object-fit: contain;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 24px 64px rgba(0, 0, 0, 0.45);
        transform-origin: center center;
        will-change: transform;
        user-select: none;
        -webkit-user-drag: none;
    }
    .improgyp-lb-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 20;
        width: 42px;
        height: 42px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        backdrop-filter: blur(6px);
        transition: background-color 0.18s ease, transform 0.18s ease;
    }
    .improgyp-lb-nav:hover { background: rgba(255, 255, 255, 0.28); }
    .improgyp-lb-nav.hidden { display: none; }
    .improgyp-lb-nav--prev { left: 12px; }
    .improgyp-lb-nav--next { right: 12px; }
    .improgyp-lb-ctrl-btn {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        background: rgba(255, 255, 255, 0.12);
        transition: background-color 0.16s ease, opacity 0.16s ease;
        cursor: pointer;
    }
    .improgyp-lb-ctrl-btn:hover:not(:disabled) { background: rgba(255, 255, 255, 0.25); }
    .improgyp-lb-ctrl-btn:disabled { opacity: 0.35; cursor: not-allowed; }
</style>
<div id="improgyp-photo-lightbox" role="dialog" aria-modal="true" aria-label="Vista ampliada del producto" aria-hidden="true">
    <div class="flex items-center justify-between gap-3 px-4 pt-3 pb-2 text-white shrink-0" style="padding-top: max(12px, env(safe-area-inset-top));">
        <div class="min-w-0 flex items-center gap-2.5">
            <span id="improgyp-lb-title" class="text-xs sm:text-sm font-bold text-white/95 truncate"></span>
            <span id="improgyp-lb-counter" class="hidden shrink-0 text-[11px] font-bold px-2 py-0.5 rounded-full bg-white/15 text-white/90"></span>
        </div>
        <button type="button" id="improgyp-lb-close" class="w-10 h-10 shrink-0 rounded-full bg-white/15 hover:bg-white/25 text-white text-xl flex items-center justify-center transition-colors cursor-pointer" aria-label="Cerrar vista ampliada" title="Cerrar">&times;</button>
    </div>
    <div id="improgyp-lb-stage" class="improgyp-lb-stage">
        <button type="button" id="improgyp-lb-prev" class="improgyp-lb-nav improgyp-lb-nav--prev hidden" aria-label="Foto anterior"><i class="fa-solid fa-chevron-left text-sm"></i></button>
        <img id="improgyp-lb-img" src="" alt="" draggable="false">
        <button type="button" id="improgyp-lb-next" class="improgyp-lb-nav improgyp-lb-nav--next hidden" aria-label="Foto siguiente"><i class="fa-solid fa-chevron-right text-sm"></i></button>
    </div>
    <div class="flex flex-col items-center gap-1.5 px-4 pt-2 pb-4 shrink-0" style="padding-bottom: max(16px, env(safe-area-inset-bottom));">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-white/10 border border-white/15 backdrop-blur-md">
            <button type="button" id="improgyp-lb-zoom-out" class="improgyp-lb-ctrl-btn" aria-label="Alejar" title="Alejar"><i class="fa-solid fa-minus text-xs"></i></button>
            <button type="button" id="improgyp-lb-zoom-reset" class="px-2.5 h-9 rounded-full text-xs font-extrabold text-white/95 hover:bg-white/15 tabular-nums transition-colors cursor-pointer" title="Restablecer zoom">100%</button>
            <button type="button" id="improgyp-lb-zoom-in" class="improgyp-lb-ctrl-btn" aria-label="Acercar" title="Acercar"><i class="fa-solid fa-plus text-xs"></i></button>
        </div>
        <p id="improgyp-lb-hint" class="text-[11px] text-white/65 transition-opacity duration-200 select-none">Pellizca con dos dedos o toca dos veces para acercar</p>
    </div>
</div>
<script src="js/product_photo_zoom.js?v=<?= @filemtime(dirname(__DIR__) . '/js/product_photo_zoom.js') ?: time() ?>"></script>
