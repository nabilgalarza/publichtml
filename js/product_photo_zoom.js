/**
 * Visor de foto ampliable (lightbox) para #product-modal (Home + Tienda).
 * Soporta: pinch-to-zoom (2 dedos), doble toque / doble clic, arrastre, rueda y controles +/-.
 */
(function () {
    'use strict';

    const MIN_SCALE = 1;
    const MAX_SCALE = 4;
    const DOUBLE_TAP_SCALE = 2.5;

    let isOpen = false;
    let images = [];
    let currentIndex = 0;

    let scale = 1;
    let tx = 0;
    let ty = 0;

    let pinchActive = false;
    let pinchStartDist = 0;
    let pinchStartScale = 1;
    let pinchStartTx = 0;
    let pinchStartTy = 0;
    let pinchStartMidX = 0;
    let pinchStartMidY = 0;

    let panActive = false;
    let panMoved = false;
    let panStartX = 0;
    let panStartY = 0;
    let panStartTx = 0;
    let panStartTy = 0;

    let lastTapTime = 0;
    let lastTapX = 0;
    let lastTapY = 0;
    let lastTouchEndTime = 0;

    let mouseDragging = false;
    let mouseMoved = false;
    let mouseStartX = 0;
    let mouseStartY = 0;
    let mouseStartTx = 0;
    let mouseStartTy = 0;

    function getEls() {
        return {
            lb: document.getElementById('improgyp-photo-lightbox'),
            stage: document.getElementById('improgyp-lb-stage'),
            img: document.getElementById('improgyp-lb-img'),
            title: document.getElementById('improgyp-lb-title'),
            counter: document.getElementById('improgyp-lb-counter'),
            hint: document.getElementById('improgyp-lb-hint'),
            prev: document.getElementById('improgyp-lb-prev'),
            next: document.getElementById('improgyp-lb-next'),
            close: document.getElementById('improgyp-lb-close'),
            zoomOut: document.getElementById('improgyp-lb-zoom-out'),
            zoomReset: document.getElementById('improgyp-lb-zoom-reset'),
            zoomIn: document.getElementById('improgyp-lb-zoom-in'),
            modalImg: document.getElementById('modal-img'),
            modalStage: document.getElementById('modal-img-stage'),
            modalZoomBtn: document.getElementById('modal-img-zoom-btn'),
            modalTitle: document.getElementById('modal-title'),
            modalThumbs: document.getElementById('modal-gallery-thumbs'),
        };
    }

    function clamp(val, min, max) {
        return Math.max(min, Math.min(max, val));
    }

    function getMaxOffsets(els, s) {
        if (!els.stage || !els.img || s <= 1.001) return { maxX: 0, maxY: 0 };
        const stageW = els.stage.clientWidth || window.innerWidth;
        const stageH = els.stage.clientHeight || window.innerHeight;
        const baseW = els.img.offsetWidth || stageW * 0.8;
        const baseH = els.img.offsetHeight || stageH * 0.8;
        const scaledW = baseW * s;
        const scaledH = baseH * s;
        const maxX = Math.max(0, (scaledW - stageW) / 2 + 24);
        const maxY = Math.max(0, (scaledH - stageH) / 2 + 24);
        return { maxX, maxY };
    }

    function applyTransform(animate) {
        const els = getEls();
        if (!els.img) return;
        scale = clamp(scale, MIN_SCALE, MAX_SCALE);
        if (scale <= 1.01) {
            scale = 1;
            tx = 0;
            ty = 0;
        } else {
            const bounds = getMaxOffsets(els, scale);
            tx = clamp(tx, -bounds.maxX, bounds.maxX);
            ty = clamp(ty, -bounds.maxY, bounds.maxY);
        }

        els.img.style.transition = animate ? 'transform 0.22s cubic-bezier(0.22, 1, 0.36, 1)' : 'none';
        els.img.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${scale})`;

        if (els.stage) {
            els.stage.classList.toggle('is-zoomed', scale > 1.02);
        }
        if (els.zoomReset) {
            els.zoomReset.textContent = `${Math.round(scale * 100)}%`;
        }
        if (els.zoomOut) {
            els.zoomOut.disabled = scale <= MIN_SCALE + 0.01;
        }
        if (els.zoomIn) {
            els.zoomIn.disabled = scale >= MAX_SCALE - 0.01;
        }
        if (els.hint) {
            els.hint.style.opacity = scale > 1.05 ? '0' : '1';
        }
    }

    function zoomToPoint(newScale, clientX, clientY, animate) {
        const els = getEls();
        if (!els.stage) return;
        const clamped = clamp(newScale, MIN_SCALE, MAX_SCALE);
        if (clamped <= 1.01) {
            scale = 1;
            tx = 0;
            ty = 0;
            applyTransform(animate);
            return;
        }
        const rect = els.stage.getBoundingClientRect();
        const cx = clientX - (rect.left + rect.width / 2);
        const cy = clientY - (rect.top + rect.height / 2);
        const ratio = clamped / scale;
        tx = cx - (cx - tx) * ratio;
        ty = cy - (cy - ty) * ratio;
        scale = clamped;
        applyTransform(animate);
    }

    function zoomByStep(delta) {
        const els = getEls();
        if (!els.stage) return;
        const rect = els.stage.getBoundingClientRect();
        zoomToPoint(scale + delta, rect.left + rect.width / 2, rect.top + rect.height / 2, true);
    }

    function resetZoom(animate) {
        scale = 1;
        tx = 0;
        ty = 0;
        applyTransform(!!animate);
    }

    function collectGallery(els) {
        const currentSrc = els.modalImg ? String(els.modalImg.currentSrc || els.modalImg.getAttribute('src') || '').trim() : '';
        const list = [];
        if (els.modalThumbs && !els.modalThumbs.classList.contains('hidden')) {
            els.modalThumbs.querySelectorAll('button[data-modal-img] img').forEach((thumbImg) => {
                const s = String(thumbImg.currentSrc || thumbImg.getAttribute('src') || '').trim();
                if (s && !list.includes(s)) list.push(s);
            });
        }
        if (!list.length && currentSrc) {
            list.push(currentSrc);
        }
        let idx = list.indexOf(currentSrc);
        if (idx < 0 && currentSrc) {
            list.unshift(currentSrc);
            idx = 0;
        }
        return { list, idx: Math.max(0, idx) };
    }

    function showImageAt(index) {
        const els = getEls();
        if (!els.img || !images.length) return;
        currentIndex = ((index % images.length) + images.length) % images.length;
        const src = images[currentIndex];
        els.img.src = src;
        els.img.alt = els.modalTitle ? els.modalTitle.textContent.trim() : 'Foto de producto';
        resetZoom(false);

        const multi = images.length > 1;
        if (els.prev) els.prev.classList.toggle('hidden', !multi);
        if (els.next) els.next.classList.toggle('hidden', !multi);
        if (els.counter) {
            els.counter.textContent = multi ? `${currentIndex + 1} / ${images.length}` : '';
            els.counter.classList.toggle('hidden', !multi);
        }
    }

    function openLightbox(evt) {
        if (evt) evt.stopPropagation();
        const els = getEls();
        if (!els.lb || !els.modalImg) return;
        const src = String(els.modalImg.getAttribute('src') || '').trim();
        if (!src || /favicon-app\.png/i.test(src)) return;

        const gal = collectGallery(els);
        if (!gal.list.length) return;
        images = gal.list;
        currentIndex = gal.idx;

        if (els.title) {
            els.title.textContent = els.modalTitle ? els.modalTitle.textContent.trim() : '';
        }

        showImageAt(currentIndex);
        isOpen = true;
        els.lb.classList.add('is-open');
        els.lb.setAttribute('aria-hidden', 'false');
        if (els.close) {
            try { els.close.focus({ preventScroll: true }); } catch (_) {}
        }
    }

    function closeLightbox(evt) {
        if (evt) evt.stopPropagation();
        const els = getEls();
        if (!els.lb || !isOpen) return;
        isOpen = false;
        pinchActive = false;
        panActive = false;
        mouseDragging = false;
        els.lb.classList.remove('is-open');
        els.lb.setAttribute('aria-hidden', 'true');
        resetZoom(false);
    }

    function touchDist(t1, t2) {
        const dx = t2.clientX - t1.clientX;
        const dy = t2.clientY - t1.clientY;
        return Math.hypot(dx, dy);
    }

    function init() {
        const els = getEls();
        if (!els.lb || !els.stage || !els.img) return;
        if (els.lb.dataset.zoomBound === '1') return;
        els.lb.dataset.zoomBound = '1';

        if (els.modalStage) {
            els.modalStage.addEventListener('click', openLightbox);
        }
        if (els.modalZoomBtn) {
            els.modalZoomBtn.addEventListener('click', openLightbox);
        }

        if (els.close) els.close.addEventListener('click', closeLightbox);
        if (els.prev) els.prev.addEventListener('click', (e) => { e.stopPropagation(); showImageAt(currentIndex - 1); });
        if (els.next) els.next.addEventListener('click', (e) => { e.stopPropagation(); showImageAt(currentIndex + 1); });
        if (els.zoomIn) els.zoomIn.addEventListener('click', (e) => { e.stopPropagation(); zoomByStep(0.6); });
        if (els.zoomOut) els.zoomOut.addEventListener('click', (e) => { e.stopPropagation(); zoomByStep(-0.6); });
        if (els.zoomReset) els.zoomReset.addEventListener('click', (e) => { e.stopPropagation(); resetZoom(true); });

        // Cerrar al tocar fondo oscuro (solo si no hubo arrastre/pellizco)
        els.stage.addEventListener('click', (e) => {
            if (mouseMoved || panMoved) {
                mouseMoved = false;
                panMoved = false;
                return;
            }
            if (e.target === els.stage) {
                closeLightbox(e);
            }
        });

        // Doble clic en escritorio
        els.stage.addEventListener('dblclick', (e) => {
            if (Date.now() - lastTouchEndTime < 450) return;
            if (e.target !== els.img && e.target !== els.stage) return;
            e.preventDefault();
            if (scale > 1.2) {
                resetZoom(true);
            } else {
                zoomToPoint(DOUBLE_TAP_SCALE, e.clientX, e.clientY, true);
            }
        });

        // Rueda del mouse en escritorio
        els.stage.addEventListener('wheel', (e) => {
            if (!isOpen) return;
            e.preventDefault();
            const delta = e.deltaY < 0 ? 0.35 : -0.35;
            zoomToPoint(scale + delta, e.clientX, e.clientY, false);
        }, { passive: false });

        // Arrastre con mouse cuando está ampliado
        els.stage.addEventListener('mousedown', (e) => {
            if (!isOpen || e.button !== 0 || scale <= 1.02) return;
            if (e.target.closest('button')) return;
            e.preventDefault();
            mouseDragging = true;
            mouseMoved = false;
            mouseStartX = e.clientX;
            mouseStartY = e.clientY;
            mouseStartTx = tx;
            mouseStartTy = ty;
            els.stage.classList.add('is-dragging');
        });

        window.addEventListener('mousemove', (e) => {
            if (!mouseDragging) return;
            const dx = e.clientX - mouseStartX;
            const dy = e.clientY - mouseStartY;
            if (Math.hypot(dx, dy) > 4) mouseMoved = true;
            tx = mouseStartTx + dx;
            ty = mouseStartTy + dy;
            applyTransform(false);
        });

        window.addEventListener('mouseup', () => {
            if (!mouseDragging) return;
            mouseDragging = false;
            els.stage.classList.remove('is-dragging');
            setTimeout(() => { mouseMoved = false; }, 60);
        });

        // Gestos táctiles: pinch-to-zoom (2 dedos), pan (1 dedo ampliado), swipe galería y doble toque
        els.stage.addEventListener('touchstart', (e) => {
            if (!isOpen) return;
            if (e.target.closest('button')) return;

            if (e.touches.length === 2) {
                e.preventDefault();
                pinchActive = true;
                panActive = false;
                pinchStartDist = touchDist(e.touches[0], e.touches[1]) || 1;
                pinchStartScale = scale;
                pinchStartTx = tx;
                pinchStartTy = ty;
                const rect = els.stage.getBoundingClientRect();
                pinchStartMidX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - (rect.left + rect.width / 2);
                pinchStartMidY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - (rect.top + rect.height / 2);
            } else if (e.touches.length === 1) {
                pinchActive = false;
                panActive = true;
                panMoved = false;
                panStartX = e.touches[0].clientX;
                panStartY = e.touches[0].clientY;
                panStartTx = tx;
                panStartTy = ty;
            }
        }, { passive: false });

        els.stage.addEventListener('touchmove', (e) => {
            if (!isOpen) return;
            if (pinchActive && e.touches.length === 2) {
                e.preventDefault();
                const dist = touchDist(e.touches[0], e.touches[1]);
                const nextScale = clamp(pinchStartScale * (dist / pinchStartDist), MIN_SCALE, MAX_SCALE);
                const rect = els.stage.getBoundingClientRect();
                const curMidX = ((e.touches[0].clientX + e.touches[1].clientX) / 2) - (rect.left + rect.width / 2);
                const curMidY = ((e.touches[0].clientY + e.touches[1].clientY) / 2) - (rect.top + rect.height / 2);
                const ratio = nextScale / pinchStartScale;
                scale = nextScale;
                tx = curMidX - (pinchStartMidX - pinchStartTx) * ratio;
                ty = curMidY - (pinchStartMidY - pinchStartTy) * ratio;
                applyTransform(false);
            } else if (panActive && e.touches.length === 1) {
                const dx = e.touches[0].clientX - panStartX;
                const dy = e.touches[0].clientY - panStartY;
                if (Math.hypot(dx, dy) > 6) panMoved = true;
                if (scale > 1.02) {
                    e.preventDefault();
                    tx = panStartTx + dx;
                    ty = panStartTy + dy;
                    applyTransform(false);
                }
            }
        }, { passive: false });

        els.stage.addEventListener('touchend', (e) => {
            if (!isOpen) return;
            lastTouchEndTime = Date.now();

            if (pinchActive && e.touches.length < 2) {
                pinchActive = false;
                if (scale < 1.06) resetZoom(true);
                if (e.touches.length === 1) {
                    panActive = true;
                    panMoved = true;
                    panStartX = e.touches[0].clientX;
                    panStartY = e.touches[0].clientY;
                    panStartTx = tx;
                    panStartTy = ty;
                }
                return;
            }

            if (panActive && e.touches.length === 0) {
                const touch = e.changedTouches && e.changedTouches[0];
                const dx = touch ? touch.clientX - panStartX : 0;
                const dy = touch ? touch.clientY - panStartY : 0;
                panActive = false;

                // Swipe lateral entre fotos cuando no está ampliada
                if (scale <= 1.02 && images.length > 1 && Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.4) {
                    showImageAt(currentIndex + (dx < 0 ? 1 : -1));
                    return;
                }

                // Doble toque para acercar/restaurar
                if (!panMoved && touch && (e.target === els.img || e.target === els.stage)) {
                    const now = Date.now();
                    const dt = now - lastTapTime;
                    const dd = Math.hypot(touch.clientX - lastTapX, touch.clientY - lastTapY);
                    if (dt < 300 && dd < 30) {
                        e.preventDefault();
                        lastTapTime = 0;
                        if (scale > 1.2) {
                            resetZoom(true);
                        } else {
                            zoomToPoint(DOUBLE_TAP_SCALE, touch.clientX, touch.clientY, true);
                        }
                        return;
                    }
                    lastTapTime = now;
                    lastTapX = touch.clientX;
                    lastTapY = touch.clientY;
                }
            }
        }, { passive: false });

        // Escape cierra SOLO el lightbox (fase capture antes que el modal de producto)
        window.addEventListener('keydown', (e) => {
            if (!isOpen) return;
            if (e.key === 'Escape') {
                e.preventDefault();
                e.stopImmediatePropagation();
                closeLightbox();
            } else if (e.key === 'ArrowLeft' && images.length > 1) {
                e.preventDefault();
                showImageAt(currentIndex - 1);
            } else if (e.key === 'ArrowRight' && images.length > 1) {
                e.preventDefault();
                showImageAt(currentIndex + 1);
            } else if (e.key === '+' || e.key === '=') {
                e.preventDefault();
                zoomByStep(0.5);
            } else if (e.key === '-') {
                e.preventDefault();
                zoomByStep(-0.5);
            } else if (e.key === '0') {
                e.preventDefault();
                resetZoom(true);
            }
        }, true);

        window.addEventListener('resize', () => {
            if (isOpen && scale > 1.01) applyTransform(false);
        });

        window.improgypAbrirZoomFoto = openLightbox;
        window.improgypCerrarZoomFoto = closeLightbox;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
