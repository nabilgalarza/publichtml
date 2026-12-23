    <script>
        let catalogoCompleto = [];
        let adData = {};
        let textosMarketing = {};
        let listaLocales = [];
        let carrito = [];
        let wishlist = [];
        let datosRanking = { impulsados: [], tendencias: [] };
        let marcaActiva = 'Todas';
        let ultimosProductosRenderizados = [];
        let improgypGridMode = 'catalog';
        let improgypModalIdent = null;
        let improgypModalVariantIndex = 0;
        let improgypModalPresentacionIndex = 0;
        let improgypPendingVariantCodigo = '';
        let improgypModalProdRef = null;
        let divisionUrlAplicada = '';
        let scrollResultadosTimer = null;
        let divisionPendienteTimer = null;

        (function prepararScrollDestino() {
            try {
                const params = new URLSearchParams(window.location.search);
                if (params.get('div') || params.get('cat') || params.get('q') || params.get('p') || params.get('wishlist')) {
                    if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
                    window.scrollTo(0, 0);
                }
            } catch (e) {}
        })();

        (function marcarDemoMovil() {
            const demo = new URLSearchParams(window.location.search).get('demo');
            const grid = document.getElementById('grid-productos');
            if (!grid) return;
            if (demo === 'horizontal') grid.classList.add('demo-movil-horizontal');
            else if (demo === 'una') grid.classList.add('demo-movil-una');
        })();

        try { carrito = JSON.parse(localStorage.getItem('improgyp_carrito')) || []; } catch(e) { console.error("Error cargando carrito"); }
        try { wishlist = JSON.parse(localStorage.getItem('improgyp_wishlist')) || []; } catch(e) { console.error("Error cargando wishlist"); }

        function getAbsoluteImgUrl(ruta) {
    if (!ruta) return 'favicon-app.png?v=5';
    if (String(ruta).startsWith('http')) return ruta;
    const rutaLimpia = String(ruta).replace(/^\.\//, '').replace(/^\//, '');
    if (window.IMPROGYP_ASSET_ORIGIN && typeof improgypAssetUrl === 'function') {
        return improgypAssetUrl(rutaLimpia);
    }
    const base = typeof IMPROGYP_BASE_URL === 'string' ? IMPROGYP_BASE_URL : '';
    return base + rutaLimpia;
}
        // =====================================================================

        (function initCatalogHeaderScroll() {
            const navBar = document.getElementById('main-nav');
            const stickyBar = document.getElementById('sticky-cat-bar');
            if (!navBar || !stickyBar || navBar.dataset.headerProfile !== 'catalog') return;

            let lastScrollY = window.scrollY;
            let tickingScroll = false;
            const navHeight = () => navBar.offsetHeight || 72;

            const setCatBarCollapsed = (collapsed) => {
                if (collapsed) {
                    stickyBar.classList.add('cat-bar-up');
                    stickyBar.style.top = '0px';
                } else {
                    stickyBar.classList.remove('cat-bar-up');
                    stickyBar.style.top = navHeight() + 'px';
                }
            };

            window.addEventListener('scroll', () => {
                if (!tickingScroll) {
                    window.requestAnimationFrame(() => {
                        if (window.scrollY > 80) {
                            if (window.scrollY > lastScrollY) {
                                navBar.classList.add('nav-hidden');
                                setCatBarCollapsed(true);
                            } else {
                                navBar.classList.remove('nav-hidden');
                                setCatBarCollapsed(false);
                            }
                        } else {
                            navBar.classList.remove('nav-hidden');
                            setCatBarCollapsed(false);
                        }
                        lastScrollY = window.scrollY;
                        tickingScroll = false;
                    });
                    tickingScroll = true;
                }
            }, { passive: true });

            setCatBarCollapsed(false);
        })();

        function radarNinja(evento, valor, categoria = 'General') {
            if (typeof window.improgypTrackEvent === 'function') {
                window.improgypTrackEvent(evento, valor, categoria);
                return;
            }
            if (navigator.sendBeacon) {
                navigator.sendBeacon(improgypApiUrl('api_metricas.php'), JSON.stringify({ e: evento, v: valor, c: categoria }));
            }
        }

        function getSafeId(str) { return 'item-' + String(str || '').replace(/[^a-zA-Z0-9]/g, '-'); }

        function isProductVariable(prod) {
            return !!(prod && prod.tipo === 'variable' && Array.isArray(prod.variantes) && prod.variantes.length > 0);
        }

        function normalizarProductoCatalogo(p) {
            if (!p || typeof p !== 'object') return p;
            if (!p.tipo) p.tipo = 'simple';
            if (!Array.isArray(p.variantes)) p.variantes = [];
            if (!Array.isArray(p.imagenes)) p.imagenes = [];
            return p;
        }

        function precioDesdeVariantes(variantes) {
            const nums = (variantes || []).map((v) => parseFloat(String(v.precio || '').replace(/[^\d.]/g, ''))).filter((n) => !isNaN(n) && n > 0);
            if (!nums.length) return 'Consultar';
            return String(Math.min(...nums));
        }

        function getVarianteActiva(prod) {
            if (!isProductVariable(prod)) return null;
            if (improgypPendingVariantCodigo) {
                const idx = prod.variantes.findIndex((v) => normalizeIdent(v.codigo) === normalizeIdent(improgypPendingVariantCodigo));
                if (idx >= 0) return prod.variantes[idx];
            }
            const idx = improgypModalProdRef === prod ? improgypModalVariantIndex : 0;
            return prod.variantes[idx] || prod.variantes[0];
        }

        function resolveCartIdent(identificador) {
            const prod = findProductByIdent(identificador);
            if (prod && isProductVariable(prod)) {
                const v = getVarianteActiva(prod);
                if (v && v.codigo) return v.codigo;
            }
            return identificador;
        }

        function productIdent(prod) {
            if (!prod) return '';
            if (isProductVariable(prod) && prod.slug) return String(prod.slug).trim();
            return (prod.codigo && String(prod.codigo).trim()) || prod.nombre || '';
        }

        function codigoVisibleCard(prod) {
            const propio = prod && prod.codigo ? String(prod.codigo).trim() : '';
            if (propio) return propio;
            if (!isProductVariable(prod)) return '';
            const v = prod.variantes.find((item) => item && String(item.codigo || '').trim());
            return v ? String(v.codigo).trim() : '';
        }

        function productUniqueKey(prod) {
            return productIdent(prod);
        }

        function normalizeIdent(str) {
            return String(str || '').trim();
        }

        /** Busca producto por código, slug, variante o nombre único. */
        function findProductByIdent(identificador) {
            const id = normalizeIdent(identificador);
            if (!id) return null;
            for (const p of catalogoCompleto) {
                if (p.slug && normalizeIdent(p.slug) === id) return p;
                if (isProductVariable(p)) {
                    const hit = p.variantes.find((v) => normalizeIdent(v.codigo) === id);
                    if (hit) return p;
                }
            }
            const byCodigo = catalogoCompleto.find((p) => p.codigo && normalizeIdent(p.codigo) === id);
            if (byCodigo) return byCodigo;
            const byNombre = catalogoCompleto.filter((p) => p.nombre === id);
            if (byNombre.length === 1) return byNombre[0];
            return null;
        }

        function cartMatchesIdent(cartItem, identificador) {
            const cartKey = resolveCartIdent(identificador);
            const id = normalizeIdent(cartKey);
            if (!id || !cartItem) return false;
            if (cartItem.codigo && normalizeIdent(cartItem.codigo) === id) return true;
            if (!cartItem.codigo && cartItem.nombre === id) return true;
            const prod = findProductByIdent(identificador);
            if (prod && cartItem.codigo && isProductVariable(prod)) {
                return prod.variantes.some((v) => normalizeIdent(v.codigo) === normalizeIdent(cartItem.codigo));
            }
            return false;
        }

        function cartMatchesProduct(cartItem, prod) {
            return cartMatchesIdent(cartItem, productIdent(prod));
        }

        function wishlistMatchesProduct(wishItem, prod) {
            if (!wishItem || !prod) return false;
            const pc = prod.codigo && normalizeIdent(prod.codigo);
            const wc = wishItem.codigo && normalizeIdent(wishItem.codigo);
            if (pc && wc) return pc === wc;
            if (!pc && !wc && wishItem.nombre === prod.nombre) return true;
            return false;
        }

        function wishlistMatchesIdent(wishItem, identificador) {
            const prod = findProductByIdent(identificador);
            if (prod) return wishlistMatchesProduct(wishItem, prod);
            const id = normalizeIdent(identificador);
            if (!id || !wishItem) return false;
            if (wishItem.codigo && normalizeIdent(wishItem.codigo) === id) return true;
            if (!wishItem.codigo && wishItem.nombre === id) return true;
            return false;
        }

        function migrateCartAndWishlistIds() {
            if (!catalogoCompleto.length) return;
            let cartChanged = false;
            let wishChanged = false;
            carrito = carrito.map((item) => {
                if (item.codigo) return item;
                const matches = catalogoCompleto.filter((p) => p.nombre === item.nombre);
                if (matches.length === 1) {
                    cartChanged = true;
                    return { ...item, codigo: matches[0].codigo || '' };
                }
                return item;
            });
            wishlist = wishlist.map((item) => {
                if (item.codigo) return item;
                const matches = catalogoCompleto.filter((p) => p.nombre === item.nombre);
                if (matches.length === 1) {
                    wishChanged = true;
                    return { ...item, codigo: matches[0].codigo || '' };
                }
                return item;
            });
            if (cartChanged) localStorage.setItem('improgyp_carrito', JSON.stringify(carrito));
            if (wishChanged) localStorage.setItem('improgyp_wishlist', JSON.stringify(wishlist));
        }

        function escapeJsString(str) {
            return String(str || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        }

        function escapeHtml(str) {
            return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function parsePrecioPresentacion(pres) {
            if (!pres || pres.precio == null || pres.precio === '') return 'Consultar';
            const p = String(pres.precio).split('|')[0].trim();
            return p || 'Consultar';
        }

        function pintarPrecioModal(precio) {
            const block = document.getElementById('modal-price-block');
            const el = document.getElementById('modal-price');
            const n = (typeof improgypPrecioNumero === 'function') ? improgypPrecioNumero(precio) : 0;
            const visible = (typeof improgypMostrarPrecios === 'function') && improgypMostrarPrecios() && n > 0;
            if (block) block.classList.toggle('hidden', !visible);
            if (!el) return;
            if (!visible) {
                el.innerText = '';
                return;
            }
            el.innerText = (precio !== 'Consultar' && !String(precio).includes('$')) ? `$${precio}` : precio;
        }

        function htmlBloquePrecioCard(precioBase) {
            if (typeof improgypMostrarPrecios !== 'function' || !improgypMostrarPrecios()) return '';
            if (!precioBase || precioBase === 'Consultar' || precioBase === 'Varias medidas') return '';
            const esDesde = String(precioBase).startsWith('Desde');
            const n = (typeof improgypPrecioNumero === 'function') ? improgypPrecioNumero(String(precioBase).replace(/^Desde\s*/, '')) : 0;
            if (!esDesde && n <= 0) return '';
            if (esDesde && n <= 0) return '';
            const texto = (esDesde || String(precioBase).includes('$')) ? precioBase : ('$' + precioBase);
            return `<div class="flex justify-between items-end mt-auto mb-3"><div><p class="text-[9px] md:text-[10px] text-slate-400 font-bold uppercase mb-0.5">Precio</p><span class="text-[15px] md:text-[17px] font-black text-slate-800">${texto}</span></div></div>`;
        }

        function altoNavTienda() {
            const nav = document.getElementById('main-nav');
            if (!nav) return 72;
            return Math.ceil(nav.getBoundingClientRect().height) || 72;
        }

        function resultadosEnVista() {
            const grid = document.getElementById('grid-productos');
            if (!grid) return false;
            const rect = grid.getBoundingClientRect();
            const limite = altoNavTienda() + 8;
            return rect.top >= limite - 80 && rect.bottom > limite + 80 && rect.top < window.innerHeight * 0.85;
        }

        function scrollAResultados() {
            const grid = document.getElementById('grid-productos');
            const bar = document.getElementById('sticky-cat-bar');
            const ancla = grid || document.getElementById('titulo-principal');
            if (!ancla) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            const barH = grid && bar ? bar.offsetHeight : 0;
            const top = ancla.getBoundingClientRect().top + window.scrollY - altoNavTienda() - barH - 8;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }

        function scrollAEncabezado() {
            const ancla = document.getElementById('titulo-principal');
            if (!ancla) {
                scrollAResultados();
                return;
            }
            const top = ancla.getBoundingClientRect().top + window.scrollY - altoNavTienda() - 12;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        }

        function solicitarScrollResultados(forzar) {
            if (scrollResultadosTimer) clearTimeout(scrollResultadosTimer);
            scrollResultadosTimer = setTimeout(() => {
                scrollResultadosTimer = null;
                if (forzar || !resultadosEnVista()) scrollAResultados();
            }, forzar ? 30 : 160);
        }

        function scrollToProductInGrid(identificador) {
            if (!identificador) return;
            const grid = document.getElementById('grid-productos');
            if (!grid) return;
            const cards = grid.querySelectorAll('article[data-product-ident]');
            const prod = findProductByIdent(identificador);
            const keys = new Set([identificador]);
            if (prod) keys.add(productIdent(prod));
            for (const card of cards) {
                const attr = card.getAttribute('data-product-ident');
                if (attr && keys.has(attr)) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
            }
        }

        function aplicarDatosRanking(rankRes) {
            if (!rankRes || typeof rankRes !== 'object') return;
            datosRanking = {
                impulsados: Array.isArray(rankRes.impulsados) ? rankRes.impulsados : [],
                tendencias: Array.isArray(rankRes.tendencias) ? rankRes.tendencias : []
            };
        }

        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const v = Date.now();
                const catP = fetch('catalogo.json?v=' + v).then(r => r.ok ? r.json() : []).then((data) => {
                    if (typeof window.improgypCatalogoGuardar === 'function') window.improgypCatalogoGuardar(data);
                    return data;
                }).catch(() => []);
                const rankP = fetch(improgypApiUrl('api_ranking.php?v=' + v)).then(r => r.ok ? r.json() : {}).then((data) => {
                    if (typeof window.improgypRankingGuardar === 'function') window.improgypRankingGuardar(data);
                    return data;
                }).catch(() => ({}));
                const adsP = fetch('ads.json?v=' + v).then(r => r.ok ? r.json() : {}).catch(() => ({}));
                const textosP = fetch('textos_tienda.json?v=' + v).then(r => r.ok ? r.json() : {}).catch(() => ({}));
                const checkoutCfgP = typeof window.improgypCargarConfigCheckout === 'function'
                    ? window.improgypCargarConfigCheckout()
                    : Promise.resolve(null);

                const [catRes] = await Promise.all([catP, checkoutCfgP]);
                catalogoCompleto = (Array.isArray(catRes) ? catRes : []).map(normalizarProductoCatalogo);
                migrateCartAndWishlistIds();

                const rankConTope = Promise.race([
                    rankP,
                    new Promise((resolve) => setTimeout(() => resolve(null), 1000))
                ]);
                const [rankRes, adsRes, textosRes] = await Promise.all([rankConTope, adsP, textosP]);
                adData = (adsRes && typeof adsRes === 'object') ? adsRes : {};
                textosMarketing = (textosRes && typeof textosRes === 'object') ? textosRes : {};
                aplicarDatosRanking(rankRes);

                window.improgypOmniShopHandlers = {
                    ready: true,
                    filtrarPorTexto: filtrarPorTexto,
                    buscarConIA: buscarConIA,
                    cerrarBurbujaIA: cerrarBurbujaIA
                };

                initLocales();

                if (Array.isArray(catalogoCompleto) && catalogoCompleto.length > 0) {
                    try { localStorage.removeItem('improgyp_ai_cat'); } catch (e) {}
                    inicializarCategoriasYMarcas();
                    aplicarDestinoDeLaUrl({ ia: true });
                }

                if (rankRes === null) {
                    rankP.then((tarde) => {
                        aplicarDatosRanking(tarde);
                        aplicarRankingSinRecargar();
                    });
                }

                try { actualizarUIWishlist(); } catch(e) {}
                try { actualizarUICarrito(); } catch(e) {}
                makeDraggable('category-pills');
            } catch(e) { 
                console.error("Error global de inicialización:", e);
                const grid = document.getElementById('grid-productos');
                if (grid) grid.innerHTML = `<div class="col-span-full text-center py-10 bg-rose-50 text-rose-600 font-bold">Error de sincronización. Por favor recarga la página.</div>`; 
            }
        });

        function normDivisionId(value) {
            return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        }

        function resolverIdDivision(divId) {
            const mapa = window.categoryDivisionMap || {};
            const pedido = String(divId || '').trim();
            if (!pedido) return '';
            if (Object.prototype.hasOwnProperty.call(mapa, pedido)) return pedido;
            const alias = window.improgypAliasDivision || {};
            if (alias[pedido] && Object.prototype.hasOwnProperty.call(mapa, alias[pedido])) return alias[pedido];
            const norm = normDivisionId(pedido);
            const keys = Object.keys(mapa);
            const exacto = keys.find((key) => normDivisionId(key) === norm);
            if (exacto) return exacto;
            const porTitulo = keys.filter((key) => {
                const titulo = normDivisionId((mapa[key] || {}).title);
                return titulo === norm || (norm && titulo.indexOf(norm + '_') === 0);
            });
            return porTitulo.length === 1 ? porTitulo[0] : '';
        }

        function mostrarDivisionDesconocida() {
            const grid = document.getElementById('grid-productos');
            const titulo = document.getElementById('titulo-principal');
            const sub = document.getElementById('subtitulo-principal');
            if (titulo) titulo.textContent = 'División';
            if (sub) sub.textContent = 'No encontramos esta división en el catálogo.';
            if (grid) grid.innerHTML = '<div class="col-span-full text-center py-16 text-slate-500 font-medium">No hay productos para esta división.</div>';
        }

        function aplicarDivisionDesdeUrl(divId, opciones) {
            if (divisionPendienteTimer) {
                clearTimeout(divisionPendienteTimer);
                divisionPendienteTimer = null;
            }
            const canonico = resolverIdDivision(divId);
            const hacerScroll = !(opciones && opciones.scroll === false) && divisionUrlAplicada !== canonico;
            if (canonico && filtrarDivision(canonico, { scroll: hacerScroll })) {
                if (canonico !== divId) {
                    try {
                        const url = new URL(window.location.href);
                        url.searchParams.set('div', canonico);
                        history.replaceState(null, '', url.pathname + url.search + url.hash);
                    } catch (e) {}
                }
                return;
            }
            if (!window.improgypDivisionesListas) {
                divisionPendienteTimer = setTimeout(() => {
                    divisionPendienteTimer = null;
                    window.improgypDivisionesListas = true;
                    aplicarDivisionDesdeUrl(divId, { scroll: true });
                }, 4000);
                return;
            }
            const escribiendo = Array.from(document.querySelectorAll('.omni-input-field')).some((el) => (el.value || '').trim() !== '');
            if (escribiendo) return;
            mostrarDivisionDesconocida();
        }

        function aplicarDestinoDeLaUrl(opciones) {
            const relanzarIa = !opciones || opciones.ia !== false;
            const urlParams = new URLSearchParams(window.location.search);
            const prodName = urlParams.get('p');
            const catDeep = urlParams.get('cat');
            const divDeep = urlParams.get('div');
            const qDeep = urlParams.get('q');
            const iaqDeep = urlParams.get('iaq') || (relanzarIa ? sessionStorage.getItem('improgyp_pending_ia') : '');
            const isWishlistDeep = urlParams.get('wishlist');
            const productoDeep = prodName ? findProductByIdent(decodeURIComponent(prodName)) : null;

            if (isWishlistDeep === '1' && typeof mostrarWishlistCompleta === 'function') {
                mostrarWishlistCompleta();
            } else if (divDeep) {
                aplicarDivisionDesdeUrl(decodeURIComponent(divDeep), { scroll: true });
            } else if (qDeep) {
                filtrarPorTexto(decodeURIComponent(qDeep), { confirmar: true });
            } else if (catDeep) {
                filtrarCategoria(decodeURIComponent(catDeep), { scroll: true });
            } else if (productoDeep && productoDeep.categoria && productoDeep.categoria !== 'Todos') {
                filtrarCategoria(productoDeep.categoria, { scroll: false });
            } else if (!iaqDeep) {
                const catMemoria = localStorage.getItem('improgyp_memoria_cat') || 'Todos';
                filtrarCategoria(catMemoria, { scroll: false });
            }

            if (productoDeep && isWishlistDeep !== '1' && !qDeep && !divDeep) {
                const prodIdentDeep = productIdent(productoDeep);
                scrollToProductInGrid(prodIdentDeep);
                abrirModalProducto(prodIdentDeep);
            }

            if (relanzarIa && iaqDeep) {
                sessionStorage.removeItem('improgyp_pending_ia');
                buscarConIA(decodeURIComponent(iaqDeep));
            }
        }

        function alActualizarDivisiones() {
            if (!Array.isArray(catalogoCompleto) || catalogoCompleto.length === 0) return;
            const div = new URLSearchParams(window.location.search).get('div');
            if (!div) return;
            const escribiendo = Array.from(document.querySelectorAll('.omni-input-field')).some((el) => (el.value || '').trim() !== '');
            if (escribiendo) return;
            aplicarDivisionDesdeUrl(decodeURIComponent(div), { scroll: true });
        }

        window.addEventListener('improgyp:divisiones', alActualizarDivisiones);
        window.addEventListener('pageshow', (ev) => {
            if (!ev.persisted) return;
            if (!Array.isArray(catalogoCompleto) || !catalogoCompleto.length) return;
            aplicarDestinoDeLaUrl({ ia: false });
        });

        function inicializarCategoriasYMarcas() {
            const categoriasUnicas = [...new Set(catalogoCompleto.map(item => item.categoria))].filter(Boolean)
                .sort((a, b) => a.localeCompare(b, 'es', { sensitivity: 'base' }));
            const pillsContainer = document.getElementById('category-pills'); 
            const sheetContainer = document.getElementById('mobile-category-list');
            const catMemoria = localStorage.getItem('improgyp_memoria_cat') || 'Todos';

            let pillsHTML = `<button data-cat="Todos" class="cat-pill ${catMemoria==='Todos'?'active':''} px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer transition-all border border-transparent bg-white text-slate-500 hover:border-[#1B263B] hover:text-[#1B263B] whitespace-nowrap" onclick="filtrarCategoria('Todos')">Todos</button>`;
            let sheetHTML = `<button data-cat="Todos" class="bs-cat-btn ${catMemoria==='Todos'?'active':''}" onclick="filtrarCategoria('Todos')"><span>Todos los productos</span><i class="fa-solid fa-check bs-icon"></i></button>`;

            categoriasUnicas.forEach(cat => {
                const isActive = cat === catMemoria;
                const catJs = escapeJsString(cat);
                const catHtml = escapeHtml(cat);
                pillsHTML += `<button data-cat="${catHtml}" class="cat-pill ${isActive?'active':''} px-4 py-1.5 rounded-full text-[13px] font-bold cursor-pointer transition-all border border-slate-200 bg-white text-slate-500 hover:border-[#1B263B] hover:text-[#1B263B] whitespace-nowrap" onclick="filtrarCategoria('${catJs}')">${catHtml}</button>`;
                sheetHTML += `<button data-cat="${catHtml}" class="bs-cat-btn ${isActive?'active':''}" onclick="filtrarCategoria('${catJs}')"><span>${catHtml}</span><i class="fa-solid fa-check bs-icon"></i></button>`;
            });
            
            if(pillsContainer) pillsContainer.innerHTML = pillsHTML; 
            if(sheetContainer) sheetContainer.innerHTML = sheetHTML;

            const marcasUnicas = [...new Set(catalogoCompleto.map(item => item.marca))].filter(Boolean).sort();
            const sidebarBrandPillsContainer = document.getElementById('sidebar-brand-pills');
            const mobileBrandPillsContainer = document.getElementById('mobile-brands-list');
            
            if (marcasUnicas.length > 0) {
                let brandHTML = `<button type="button" onclick="filtrarMarca('Todas')" class="brand-pill active" data-brand="Todas">Todas</button>`;
                marcasUnicas.forEach(m => {
                    const mJs = escapeJsString(m);
                    const mHtml = escapeHtml(m);
                    brandHTML += `<button type="button" onclick="filtrarMarca('${mJs}')" class="brand-pill" data-brand="${mHtml}">${mHtml}</button>`;
                });
                if(sidebarBrandPillsContainer) sidebarBrandPillsContainer.innerHTML = brandHTML;
                if(mobileBrandPillsContainer) mobileBrandPillsContainer.innerHTML = brandHTML;
            }
        }

        /* LÓGICA DE LOCALES Y GEOLOCALIZACIÓN */
        async function initLocales() {
            try {
                const res = await fetch('locales.json?v=' + Date.now());
                listaLocales = await res.json();
                
                // 1. Intentar obtener ubicación del navegador (Precisión)
                if (navigator.geolocation) {
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            renderizarLocalesCercanos(pos.coords.latitude, pos.coords.longitude);
                        },
                        () => {
                            // Fallback: Si el usuario deniega, usar ciudad por IP si es posible
                            renderizarLocalesCercanos(null, null);
                        }
                    );
                } else {
                    renderizarLocalesCercanos(null, null);
                }
            } catch(e) { console.error("Error cargando locales:", e); }
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radio de la Tierra en km
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                      Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * 
                      Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function renderizarLocalesCercanos(userLat, userLng) {
            if (!listaLocales.length) return;

            let localesProcesados = [...listaLocales];

            if (userLat && userLng) {
                localesProcesados.forEach(l => {
                    l.distancia = calculateDistance(userLat, userLng, l.lat, l.lng);
                });
                localesProcesados.sort((a, b) => a.distancia - b.distancia);
            }

            const masCercano = localesProcesados[0];
            const widget = document.getElementById('nearest-location-widget');
            const container = document.getElementById('sidebar-location-container');

            if (masCercano) {
                const distText = masCercano.distancia ? `<span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded-full ml-auto">A ${masCercano.distancia.toFixed(1)} km</span>` : '';
                const cardHTML = `
                    <div class="location-card border-[#1B263B]/20" onclick="abrirModalLocales()">
                        <div class="flex items-start justify-between mb-3">
                            <h4 class="text-[14px] font-black text-slate-800 leading-tight">${masCercano.nombre}</h4>
                            ${distText}
                        </div>
                        <p class="text-[11px] text-slate-500 leading-relaxed mb-4">${masCercano.direccion}</p>
                        <div class="flex gap-2">
                            <a href="${masCercano.maps}" target="_blank" class="btn-location-action w-full" onclick="event.stopPropagation()"><i class="fa-solid fa-location-dot"></i> Ver en Google Maps</a>
                        </div>
                    </div>
                `;
                
                if (widget) widget.innerHTML = cardHTML;
                if (container) container.classList.remove('hidden');

            }

            const grid = document.getElementById('locations-grid');
            const Showroom = window.ImprogypLocalesShowroom;
            if (grid && Showroom) {
                grid.innerHTML = Showroom.modalGridHtml(localesProcesados);
            }
        }

        function abrirModalLocales() { document.getElementById('locations-modal').classList.add('show'); document.body.style.overflow = 'hidden'; }
        function cerrarModalLocales(e) { if(!e || e.target.classList.contains('modal-overlay') || e.target.innerHTML === '&times;') { document.getElementById('locations-modal').classList.remove('show'); document.body.style.overflow = 'auto'; } }

        const bsPanel = document.getElementById('bs-panel'); const bsOverlay = document.getElementById('category-bottom-sheet');
        let startY = 0, currentY = 0, deltaY = 0, isDragging = false;
        bsPanel.addEventListener('touchstart', (e) => { const scrollArea = e.target.closest('#mobile-category-list'); if(scrollArea && scrollArea.scrollTop > 0) return; startY = e.touches[0].clientY; isDragging = true; bsPanel.style.transition = 'none'; }, {passive: true});
        bsPanel.addEventListener('touchmove', (e) => { if(!isDragging) return; currentY = e.touches[0].clientY; deltaY = currentY - startY; if(deltaY > 0) { bsPanel.style.transform = `translateY(${deltaY}px)`; } }, {passive: true});
        bsPanel.addEventListener('touchend', (e) => { if(!isDragging) return; isDragging = false; bsPanel.style.transition = 'transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275)'; if(deltaY > 80) { toggleBottomSheet(); setTimeout(() => bsPanel.style.transform = '', 300); } else { bsPanel.style.transform = ''; } deltaY = 0; });
        function toggleBottomSheet() { bsOverlay.classList.toggle('show'); document.body.style.overflow = bsOverlay.classList.contains('show') ? 'hidden' : 'auto'; }
        function toggleCartDrawer() { const drawer = document.getElementById('cart-drawer-overlay'); drawer.classList.toggle('show'); document.body.style.overflow = drawer.classList.contains('show') ? 'hidden' : 'auto'; if(drawer.classList.contains('show')) actualizarUICarrito(); }
        
        function makeDraggable(containerId) {
            const slider = document.getElementById(containerId);
            if (!slider) return;

            let isDown = false;
            let startX;
            let scrollLeft;

            slider.addEventListener('mousedown', (e) => {
                isDown = true;
                startX = e.pageX - slider.offsetLeft;
                scrollLeft = slider.scrollLeft;
            });

            slider.addEventListener('mouseleave', () => { isDown = false; });
            slider.addEventListener('mouseup', () => { isDown = false; });

            slider.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - slider.offsetLeft;
                const walk = (x - startX) * 2; 
                slider.scrollLeft = scrollLeft - walk;
            });
        }

        function actualizarBotonesGrid() {
            // OPTIMIZACIÓN: Solo iterar sobre los productos que están actualmente en el grid
            const targetList = ultimosProductosRenderizados.length > 0 ? ultimosProductosRenderizados : catalogoCompleto;
            targetList.forEach(prod => {
                const actionContainer = document.getElementById(getSafeId(productIdent(prod))); if(!actionContainer) return; 
                const pid = productIdent(prod);
                const itemEnCarrito = carrito.find((c) => cartMatchesProduct(c, prod)); 
                const safeIdentificador = escapeJsString(pid);
                if(itemEnCarrito) {
                    actionContainer.innerHTML = `<div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-1 h-10 md:h-9 mt-auto shadow-inner" onclick="event.stopPropagation()"><button onclick="modificarCantidad('${safeIdentificador}', -1)" class="w-9 md:w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-rose-500 font-black text-base active:scale-95">-</button><span class="font-black text-[13px] text-slate-800 w-6 text-center select-none">${itemEnCarrito.cantidad}</span><button onclick="modificarCantidad('${safeIdentificador}', 1)" class="w-9 md:w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-[#1B263B] font-black text-base active:scale-95">+</button></div>`;
                } else { actionContainer.innerHTML = `<button class="btn-IMPROGYP w-full text-[13px] md:text-[12px] py-2 h-10 md:h-9 mt-auto" onclick="agregarAlCarrito('${safeIdentificador}'); event.stopPropagation();"><i class="fa-solid fa-cart-plus"></i> <span class="ml-1">Añadir</span></button>`; }
            });
            if (improgypModalIdent) {
                const identificadorModal = improgypModalIdent;
                const itemModal = carrito.find((c) => cartMatchesIdent(c, identificadorModal));
                const btnModalWrapper = document.getElementById('modal-btn-add-wrapper'); 
                const safeIdentificadorModal = identificadorModal.replace(/'/g, "\\'");
                if(btnModalWrapper) {
                    if(itemModal) { btnModalWrapper.innerHTML = `<div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-1 h-10 w-full md:w-28 shadow-inner"><button onclick="modificarCantidad('${safeIdentificadorModal}', -1)" class="w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-rose-500 font-black text-base active:scale-95">-</button><span class="font-black text-[14px] text-slate-800 flex-grow text-center select-none">${itemModal.cantidad}</span><button onclick="modificarCantidad('${safeIdentificadorModal}', 1)" class="w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-[#1B263B] font-black text-base active:scale-95">+</button></div>`;
                    } else { btnModalWrapper.innerHTML = `<button class="btn-IMPROGYP w-full md:w-28 px-4 h-10 text-[13px]" onclick="agregarAlCarrito('${safeIdentificadorModal}')"><i class="fa-solid fa-cart-plus"></i> <span class="ml-1">Añadir</span></button>`; }
                }
            }
        }

        function agregarAlCarrito(identificador) {
            const prodIndex = carrito.findIndex((c) => cartMatchesIdent(c, identificador));
            let nombreToast = null;
            if (prodIndex > -1) {
                carrito[prodIndex].cantidad += 1;
                nombreToast = carrito[prodIndex].nombre;
            } else {
                const prodReal = findProductByIdent(identificador);
                if (prodReal) {
                    let precioBase = '0.00';
                    let codigoLinea = prodReal.codigo || '';
                    let nombreLinea = prodReal.nombre;
                    let imagenLinea = prodReal.imagen;

                    if (isProductVariable(prodReal)) {
                        const v = getVarianteActiva(prodReal);
                        if (v) {
                            codigoLinea = v.codigo || '';
                            nombreLinea = v.etiqueta ? `${prodReal.nombre} — ${v.etiqueta}` : prodReal.nombre;
                            const pr = parsePrecioPresentacion({ precio: v.precio });
                            precioBase = pr !== 'Consultar' ? String(pr).replace(/[^0-9.]/g, '') : '0.00';
                            if (v.imagen) imagenLinea = v.imagen;
                        }
                    } else if (prodReal.presentaciones && prodReal.presentaciones.length > 0) {
                        const pres = prodReal.presentaciones[improgypModalPresentacionIndex] || prodReal.presentaciones[0];
                        const raw = parsePrecioPresentacion(pres);
                        precioBase = raw !== 'Consultar' ? String(raw).replace(/[^0-9.]/g, '') : '0.00';
                    }
                    carrito.push({
                        nombre: nombreLinea,
                        codigo: codigoLinea,
                        imagen: imagenLinea,
                        precioNum: parseFloat(precioBase) || 0,
                        cantidad: 1,
                    });
                    nombreToast = nombreLinea;
                    radarNinja('Añadir a Carrito', prodReal.nombre, prodReal.categoria);
                }
            }
            localStorage.setItem('improgyp_carrito', JSON.stringify(carrito)); actualizarUICarrito();
            const badge = document.getElementById('cart-badge'); badge.parentElement.classList.add('scale-110', 'border-slate-900'); setTimeout(() => { badge.parentElement.classList.remove('scale-110', 'border-slate-900'); }, 200);
            if (navigator.vibrate) navigator.vibrate(50);
            if (nombreToast && typeof showToastNotification === 'function') {
                showToastNotification(nombreToast, 'cart');
            }
        }

        function modificarCantidad(identificador, delta) { 
            const prodIndex = carrito.findIndex((c) => cartMatchesIdent(c, identificador)); 
            if (prodIndex > -1) { 
                carrito[prodIndex].cantidad += delta; 
                if(carrito[prodIndex].cantidad <= 0) carrito.splice(prodIndex, 1); 
                localStorage.setItem('improgyp_carrito', JSON.stringify(carrito)); 
                actualizarUICarrito(); 
            } 
        }
        function eliminarDelCarrito(identificador) { 
            const prodIndex = carrito.findIndex((c) => cartMatchesIdent(c, identificador)); 
            if (prodIndex > -1) { 
                carrito.splice(prodIndex, 1); 
                localStorage.setItem('improgyp_carrito', JSON.stringify(carrito)); 
                actualizarUICarrito(); 
            } 
        }

        function actualizarUICarrito() {
            const container = document.getElementById('cart-items-container'); const badge = document.getElementById('cart-badge'); const totalElement = document.getElementById('cart-subtotal');
            let html = ''; let totalQty = 0; let subtotal = 0;
            const totalRow = document.getElementById('cart-total-row');
            const mostrarPrecios = typeof improgypMostrarPrecios === 'function' && improgypMostrarPrecios();
            if(carrito.length === 0) { badge.classList.add('hidden'); container.innerHTML = `<div class="h-full flex flex-col items-center justify-center p-6 text-center text-slate-400"><i class="fa-solid fa-box-open text-4xl mb-3 text-slate-200"></i><p class="text-[13px] font-medium">Tu bolsa de compras está vacía.</p></div>`; totalElement.innerText = "$0.00"; if (totalRow) totalRow.classList.add('hidden'); } 
            else { badge.classList.remove('hidden');
                [...carrito].reverse().forEach(item => {
                    totalQty += item.cantidad; subtotal += (item.precioNum * item.cantidad); 
                    
                    // --- IMPLEMENTACIÓN DE DOMINIO ABSOLUTO ---
                    const imgUrl = getAbsoluteImgUrl(item.imagen); 
                    const safeIdentificador = (item.codigo || item.nombre).replace(/'/g, "\\'").replace(/"/g, "&quot;");
                    html += `
                    <div class="cart-item bg-white rounded-xl mb-2 mx-2 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
                        <img src="${imgUrl}" class="cart-item-img" onerror="this.onerror=null; this.src='favicon-app.png?v=5';" onclick="abrirModalProducto('${safeIdentificador}'); toggleCartDrawer();">
                        <div class="flex-grow min-w-0 pr-2">
                            <h4 class="text-[11px] font-bold text-slate-800 leading-tight mb-0.5 truncate">${item.nombre}</h4>
                            <div class="text-[9px] text-slate-400 font-bold mb-1">${item.codigo ? 'REF: ' + item.codigo : ''}</div>
                            ${(mostrarPrecios && item.precioNum > 0) ? `<div class="text-[11px] text-[#1B263B] font-black">$${item.precioNum.toFixed(2)}</div>` : ''}
                        </div>
                        <div class="flex items-center gap-1 flex-shrink-0">
                            <div class="flex items-center gap-1 bg-slate-50 border border-slate-100 rounded-md p-1">
                                <button class="cart-qty-btn h-6 w-6" onclick="modificarCantidad('${safeIdentificador}', -1)"><i class="fa-solid fa-minus text-[9px]"></i></button>
                                <span class="text-[11px] font-black text-slate-700 w-3 text-center">${item.cantidad}</span>
                                <button class="cart-qty-btn h-6 w-6" onclick="modificarCantidad('${safeIdentificador}', 1)"><i class="fa-solid fa-plus text-[9px]"></i></button>
                            </div>
                            <button class="w-7 h-7 rounded-md text-slate-400 hover:text-rose-500 hover:bg-rose-50 flex items-center justify-center transition-colors ml-1" onclick="eliminarDelCarrito('${safeIdentificador}')" title="Eliminar"><i class="fa-solid fa-trash-can text-[11px]"></i></button>
                        </div>
                    </div>`;
                }); badge.innerText = totalQty; container.innerHTML = html; totalElement.innerText = `$${subtotal.toFixed(2)}`;
                if (totalRow) totalRow.classList.toggle('hidden', !(mostrarPrecios && subtotal > 0));
            }
            if (typeof window.syncCheckoutCartItems === 'function') window.syncCheckoutCartItems(carrito);
            if (typeof window.improgypOnCartUpdated === 'function') window.improgypOnCartUpdated();
            else if (typeof renderCheckoutList === 'function') renderCheckoutList();
            actualizarBotonesGrid();
        }

        async function enviarPedidoWhatsApp() {
            if (typeof toggleCheckoutModal === 'function') { toggleCheckoutModal(); return; }
            if(carrito.length === 0) return alert("Agrega herramientas para iniciar la compra.");
            let texto = "Hola IMPROGYP, deseo realizar el siguiente pedido:\n\n"; let subtotal = 0;
            const mostrarPrecios = typeof improgypMostrarPrecios === 'function' && improgypMostrarPrecios();
            const itemsSimplificados = carrito.map(item => {
                subtotal += (item.cantidad * item.precioNum);
                texto += (mostrarPrecios && item.precioNum > 0)
                    ? `🔹 ${item.cantidad}x ${item.nombre} ($${item.precioNum.toFixed(2)})\n`
                    : `🔹 ${item.cantidad}x ${item.nombre}\n`;
                return { nombre: item.nombre, cantidad: item.cantidad, precio: item.precioNum };
            });
            if (mostrarPrecios && subtotal > 0) texto += `\n*TOTAL ESTIMADO:* $${subtotal.toFixed(2)}\n`;
            texto += `_Solicito asistencia para coordinar el pago y envío._`;
            const catPrincipal = carrito.length > 0 ? carrito[0].categoria : 'General';
            
            // Registro silencioso del pedido en la base de datos
            try {
                const source = window.lastSearchSource || 'directo';
                fetch(improgypApiUrl('api_pedido_publico.php'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        total: subtotal,
                        items: itemsSimplificados,
                        source: source
                    })
                });
            } catch(e) { console.error("Error al registrar métrica de pedido:", e); }

            radarNinja('Checkout Iniciado', `$${subtotal.toFixed(2)}`, catPrincipal);
            const url = `https://wa.me/593991754887?text=${encodeURIComponent(texto)}`;
            window.open(url, '_blank');
        }

        function compartirTienda() {
            const data = {
                title: 'IMPROGYP | E-commerce Inteligente',
                text: '¡Mira la mejor selección de herramientas en IMPROGYP! Compra fácil por WhatsApp.',
                url: new URL(improgypTiendaUrl(), window.location.href).href
            };
            if (navigator.share) {
                navigator.share(data).catch(() => {});
            } else {
                navigator.clipboard.writeText(data.url);
                alert("Enlace copiado al portapapeles");
            }
        }

        function compartirProducto(identificador, categoria, nombreDisplay) {
            const baseUrl = new URL(improgypTiendaUrl(), window.location.href).href;
            const params = new URLSearchParams();
            params.set('p', identificador);
            if (categoria) params.set('cat', categoria);
            const shareUrl = `${baseUrl}?${params.toString()}`;
            const titulo = nombreDisplay || identificador;
            const data = {
                title: `${titulo} | IMPROGYP`,
                text: `¡Mira esta herramienta en IMPROGYP: ${titulo}!`,
                url: shareUrl
            };
            if (navigator.share) {
                navigator.share(data).catch(() => {});
            } else {
                navigator.clipboard.writeText(shareUrl);
                alert("Enlace del producto copiado");
            }
        }

        function filtrarPorTexto(query, opciones) {
            improgypGridMode = 'catalog';
            const texto = String(query || '');
            const normalize = (str) => str.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            const q = normalize(texto.trim());
            const mantenerBurbuja = !!(opciones && opciones.mantenerBurbuja);
            const confirmar = !!(opciones && opciones.confirmar);
            
            document.querySelectorAll('.omni-input-field').forEach(el => { if(el.value !== texto) el.value = texto; });
            
            if (q.length === 0) {
                const catActiva = localStorage.getItem('improgyp_memoria_cat') || 'Todos';
                let base = catActiva === 'Todos' ? catalogoCompleto : catalogoCompleto.filter(p => p.categoria === catActiva);
                renderizarGrid(base);
                if (!mantenerBurbuja) cerrarBurbujaIA();
                solicitarScrollResultados(confirmar);
                return;
            }

            const filtrados = catalogoCompleto.filter(p => 
                normalize(p.nombre).includes(q) || 
                normalize(p.categoria).includes(q) ||
                (p.marca && normalize(p.marca).includes(q)) ||
                (p.codigo && normalize(p.codigo).includes(q))
            );
            
            renderizarGrid(filtrados);
            if(q.length > 2) {
                if(window.liveSearchTimer) clearTimeout(window.liveSearchTimer);
                window.liveSearchTimer = setTimeout(() => {
                    radarNinja('Búsqueda Live', texto, 'Live');
                }, 1500);
            }
            if(q.length > 2 && !mantenerBurbuja) cerrarBurbujaIA();
            solicitarScrollResultados(confirmar);
        }

        async function buscarConIA(queryDirecto = null, specificInput = null) {
            const inputField = specificInput || document.querySelector('.omni-input-field');
            const mensajeUsuario = String(queryDirecto || (inputField && inputField.value) || '').trim();
            if (!mensajeUsuario) return;
            window.lastSearchSource = 'IA: ' + mensajeUsuario;
            radarNinja('Búsqueda IA', mensajeUsuario, 'AI');

            document.querySelectorAll('.omni-input-field').forEach(el => { if (el.value !== mensajeUsuario) el.value = mensajeUsuario; });

            const iconBtns = document.querySelectorAll('.btn-send-icon');
            const bubble = document.getElementById('ai-bubble');
            const bubbleText = document.getElementById('ai-bubble-text');
            if (inputField) inputField.disabled = true;
            iconBtns.forEach(btn => {
                const size = btn.classList.contains('text-xs') ? 'text-xs' : 'text-sm';
                btn.className = 'btn-send-icon fa-solid fa-circle-notch fa-spin ' + size;
            });
            if (bubble && bubbleText) {
                bubble.classList.add('show');
                bubble.setAttribute('aria-hidden', 'false');
                bubbleText.innerHTML = '<span class="text-slate-400"><i class="fa-solid fa-brain fa-pulse mr-2"></i>Analizando el catálogo...</span>';
            }
            const dejarCoincidencias = (nota) => {
                filtrarPorTexto(mensajeUsuario, { confirmar: true, mantenerBurbuja: true });
                if (bubbleText && nota) bubbleText.innerHTML += nota;
            };
            try {
                const response = await fetch(improgypApiUrl('api_tienda.php'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ mensaje: mensajeUsuario }) });
                const data = await response.json();
                const mensajeLimpio = DOMPurify.sanitize(data.mensaje_voz || '', { ALLOWED_TAGS: ['b', 'i', 'strong', 'br', 'span'], ALLOWED_ATTR: ['class'] });
                if (bubbleText) bubbleText.innerHTML = mensajeLimpio;
                const skus = Array.isArray(data.skus_recomendados) ? data.skus_recomendados : [];
                const productosRecomendados = skus.length ? catalogoCompleto.filter(p =>
                    skus.includes(p.nombre)
                    || (p.codigo && skus.includes(p.codigo))
                    || (isProductVariable(p) && p.variantes.some((v) => skus.includes(v.codigo)))
                ) : [];
                if (productosRecomendados.length > 0) {
                    improgypGridMode = 'ai';
                    const tituloH1 = document.getElementById('titulo-principal');
                    tituloH1.classList.remove('fade-in'); void tituloH1.offsetWidth; tituloH1.classList.add('fade-in');
                    tituloH1.innerHTML = `Selección <br class="hidden md:block"> <span class="laser-text">Inteligente.</span>`;
                    document.getElementById('subtitulo-principal').innerHTML = `Resultados recomendados específicamente para ti.`;
                    document.querySelectorAll('.cat-pill').forEach(btn => { btn.classList.remove('active', 'border-transparent'); btn.classList.add('border-slate-200'); });
                    document.querySelectorAll('.bs-cat-btn').forEach(btn => btn.classList.remove('active'));
                    document.getElementById('mobile-cat-label').innerText = "Selección de la IA";
                    renderizarGrid(productosRecomendados);
                    scrollAResultados();
                } else {
                    dejarCoincidencias("<br><span class='text-[11px] text-slate-500 font-bold mt-2 block'>Te dejo lo que coincide con tu búsqueda en el catálogo.</span>");
                }
            } catch(error) {
                if (bubbleText) bubbleText.innerHTML = "Hubo una desconexión temporal. Intenta de nuevo.";
                dejarCoincidencias('');
            } finally {
                iconBtns.forEach(btn => {
                    const size = btn.classList.contains('text-xs') ? 'text-xs' : 'text-sm';
                    btn.className = 'btn-send-icon fa-solid fa-wand-magic-sparkles ' + size;
                });
                if (inputField) {
                    inputField.disabled = false;
                    inputField.focus();
                }
            }
        }
        function cerrarBurbujaIA() {
            const bubble = document.getElementById('ai-bubble');
            if (!bubble) return;
            bubble.classList.remove('show');
            bubble.setAttribute('aria-hidden', 'true');
        }

        function esImagenPackshotProd(prod, rutaRel) {
            const main = (prod && prod.imagen) ? String(prod.imagen).trim() : '';
            const ruta = String(rutaRel || '').trim();
            if (!ruta) return true;
            return ruta === main;
        }

        function setModalImagen(rutaRel, prod) {
            const img = document.getElementById('modal-img');
            const stage = document.getElementById('modal-img-stage');
            if (!img) return;
            const esPack = esImagenPackshotProd(prod, rutaRel);
            img.src = getAbsoluteImgUrl(rutaRel);
            img.onerror = function () { this.onerror = null; this.src = 'favicon-app.png?v=5'; };
            if (esPack) {
                if (stage) {
                    stage.className = 'w-full max-h-48 sm:max-h-56 md:max-h-64 flex items-center justify-center overflow-hidden rounded-lg';
                }
                img.className = 'w-full max-h-48 sm:max-h-56 md:max-h-64 object-contain';
            } else {
                if (stage) {
                    stage.className = 'w-full aspect-[4/3] max-h-52 sm:max-h-60 md:max-h-64 overflow-hidden rounded-lg bg-slate-200/90 shadow-inner';
                }
                img.className = 'w-full h-full min-h-full object-cover object-center';
            }
        }

        window.improgypModalElegirImagen = function (rutaRel) {
            const prod = improgypModalProdRef;
            if (!prod) return;
            setModalImagen(rutaRel, prod);
            const wrap = document.getElementById('modal-gallery-thumbs');
            if (!wrap) return;
            wrap.querySelectorAll('button[data-modal-img]').forEach((btn) => {
                const isActive = btn.getAttribute('data-modal-img') === String(rutaRel || '').trim();
                btn.className = `w-11 h-11 rounded-lg border-2 ${isActive ? 'border-[#1B263B]' : 'border-slate-200'} overflow-hidden p-0 bg-white shrink-0`;
            });
        };

        function renderModalGaleria(prod, imagenPrincipal) {
            const wrap = document.getElementById('modal-gallery-thumbs');
            if (!wrap) return;
            const main = (prod.imagen || '').trim();
            const urls = [];
            if (main) urls.push(main);
            (prod.imagenes || []).forEach((u) => {
                const t = String(u || '').trim();
                if (t && !urls.includes(t)) urls.push(t);
            });
            if (urls.length <= 1) {
                wrap.classList.add('hidden');
                wrap.innerHTML = '';
                setModalImagen(imagenPrincipal || main, prod);
                return;
            }
            wrap.classList.remove('hidden');
            const activeRuta = (imagenPrincipal || main).trim();
            wrap.innerHTML = urls.map((u) => {
                const abs = getAbsoluteImgUrl(u);
                const isPack = esImagenPackshotProd(prod, u);
                const thumbFit = isPack ? 'object-contain' : 'object-cover';
                const active = u === activeRuta ? 'border-[#1B263B]' : 'border-slate-200';
                const safeRuta = escapeJsString(u);
                return `<button type="button" data-modal-img="${escapeHtml(u)}" class="w-11 h-11 rounded-lg border-2 ${active} overflow-hidden p-0 bg-white shrink-0" onclick="improgypModalElegirImagen('${safeRuta}')"><img src="${abs}" class="w-full h-full ${thumbFit}" alt=""></button>`;
            }).join('');
            setModalImagen(activeRuta, prod);
        }

        function actualizarModalVarianteUI(prod) {
            const v = getVarianteActiva(prod);
            const skuEl = document.getElementById('modal-sku-label');
            if (v && v.codigo) {
                skuEl.innerText = `REF: ${v.codigo}`;
                skuEl.classList.remove('hidden');
            } else if (prod.codigo) {
                skuEl.innerText = `REF: ${prod.codigo}`;
                skuEl.classList.remove('hidden');
            } else {
                skuEl.classList.add('hidden');
            }
            let precio = 'Consultar';
            if (v) {
                precio = parsePrecioPresentacion({ precio: v.precio });
            }
            pintarPrecioModal(precio);
            const img = (v && v.imagen) ? v.imagen : prod.imagen;
            renderModalGaleria(prod, img);
        }

        window.seleccionarVarianteModal = function (index, btn) {
            improgypModalVariantIndex = index;
            if (!improgypModalProdRef) return;
            const contenedor = btn.parentElement;
            contenedor.querySelectorAll('button').forEach((b) => {
                b.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
            });
            btn.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-[#1B263B] text-white border-[#1B263B]';
            actualizarModalVarianteUI(improgypModalProdRef);
            actualizarBotonesGrid();
        };

        function abrirModalProducto(identificador) {
            const prod = findProductByIdent(identificador); if(!prod) return;
            const idIn = normalizeIdent(identificador);
            improgypModalProdRef = prod;
            improgypModalPresentacionIndex = 0;
            if (isProductVariable(prod)) {
                const vi = prod.variantes.findIndex((v) => normalizeIdent(v.codigo) === idIn);
                improgypModalVariantIndex = vi >= 0 ? vi : 0;
            } else {
                improgypModalVariantIndex = 0;
            }
            improgypPendingVariantCodigo = '';
            const ident = productIdent(prod);
            improgypModalIdent = ident;
            radarNinja('Ver Producto', prod.nombre, prod.categoria); 
            
            if (!history.state || !history.state.modal) {
                history.pushState({modal: true, productName: ident}, "");
            }

            document.getElementById('modal-title').innerText = prod.nombre;
            const catEl = document.getElementById('modal-cat');
            catEl.innerText = prod.categoria || '';
            catEl.classList.toggle('hidden', !prod.categoria); 
            document.getElementById('modal-marca-label').innerText = prod.marca || 'IMPROGYP';
            const modalBadgeEl = document.getElementById('modal-ranking-badge');
            if (modalBadgeEl) {
                const badgeModalHtml = htmlBadgeRankingModal(prod);
                modalBadgeEl.innerHTML = badgeModalHtml;
                modalBadgeEl.classList.toggle('hidden', !badgeModalHtml);
            }
            document.getElementById('modal-desc').innerHTML = prod.desc_larga ? prod.desc_larga : "Sin descripción adicional.";

            const labelOpts = document.getElementById('modal-options-label');
            let presHTML = '';
            let precioInicial = 'Consultar';

            if (isProductVariable(prod)) {
                if (labelOpts) labelOpts.innerText = 'Medidas disponibles';
                prod.variantes.forEach((v, index) => {
                    const activeClass = index === improgypModalVariantIndex ? 'bg-[#1B263B] text-white border-[#1B263B]' : 'bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
                    presHTML += `<button type="button" class="px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors ${activeClass}" onclick="seleccionarVarianteModal(${index}, this)">${escapeHtml(v.etiqueta)}</button>`;
                });
                document.getElementById('modal-presentations').innerHTML = presHTML;
                actualizarModalVarianteUI(prod);
            } else {
                if (labelOpts) labelOpts.innerText = 'Presentaciones disponibles';
                if (prod.presentaciones && prod.presentaciones.length > 0) {
                    prod.presentaciones.forEach((pres, index) => {
                        let precioLimpio = parsePrecioPresentacion(pres);
                        if (index === 0) precioInicial = precioLimpio;
                        let activeClass = index === 0 ? 'bg-[#1B263B] text-white border-[#1B263B]' : 'bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
                        const safePrecio = escapeJsString(precioLimpio);
                        presHTML += `<button type="button" class="px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors ${activeClass}" onclick="cambiarPrecioModal('${safePrecio}', this, ${index})">${escapeHtml(pres.opcion)}</button>`;
                    });
                } else {
                    presHTML = `<span class="text-[11px] text-slate-400 italic">Presentación única</span>`;
                }
                document.getElementById('modal-presentations').innerHTML = presHTML;
                document.getElementById('modal-sku-label').innerText = prod.codigo ? `REF: ${prod.codigo}` : '';
                if (!prod.codigo) document.getElementById('modal-sku-label').classList.add('hidden');
                else document.getElementById('modal-sku-label').classList.remove('hidden');
                renderModalGaleria(prod, prod.imagen);
                pintarPrecioModal(precioInicial);
            }
            const safeIdent = escapeJsString(ident);
            const btnWishlist = document.getElementById('modal-btn-wishlist');
            const enWishlist = wishlist.some((w) => wishlistMatchesProduct(w, prod));
            if(enWishlist) { btnWishlist.className = 'w-10 h-10 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-rose-500 bg-rose-50'; btnWishlist.innerHTML = '<i class="fa-solid fa-heart"></i>'; } 
            else { btnWishlist.className = 'w-10 h-10 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-slate-400 bg-white hover:text-rose-400 hover:border-rose-200'; btnWishlist.innerHTML = '<i class="fa-regular fa-heart"></i>'; }
            btnWishlist.setAttribute('onclick', `toggleWishlist('${safeIdent}', null, true)`); 

            const btnShare = document.getElementById('modal-btn-share');
            const safeCategory = escapeJsString(prod.categoria || '');
            const safeNombre = escapeJsString(prod.nombre);
            btnShare.setAttribute('onclick', `compartirProducto('${safeIdent}', '${safeCategory}', '${safeNombre}')`);

            const relacionados = (typeof window.improgypRelacionadosDivision === 'function')
                ? window.improgypRelacionadosDivision(catalogoCompleto, prod, productUniqueKey)
                : catalogoCompleto
                    .filter(p => p.categoria === prod.categoria && productUniqueKey(p) !== productUniqueKey(prod))
                    .sort(() => 0.5 - Math.random())
                    .slice(0, 2);

            let relatedHTML = '';
            if (relacionados.length > 0) {
                relatedHTML = `
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <button type="button" id="btn-toggle-related" onclick="toggleRelacionados()" aria-expanded="false" class="w-full py-1 flex items-center justify-between gap-3 text-left text-[13px] font-bold text-[#1B263B] group">
                        <span>Complementa tu kit</span>
                        <i id="icon-toggle-related" class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform"></i>
                    </button>
                    <div id="modal-related-content" class="hidden mt-3 fade-in">
                        <div class="grid grid-cols-2 gap-3">
                            ${relacionados.map(r => {
                                const rIdentificador = escapeJsString(productIdent(r));
                                const rImg = getAbsoluteImgUrl(r.imagen);
                                return `
                                <div class="group cursor-pointer" onclick="abrirModalProducto('${rIdentificador}')">
                                    <div class="aspect-square bg-slate-50 rounded-xl p-2 mb-2 border border-slate-100 group-hover:border-[#1B263B]/30 transition-all">
                                        <img src="${rImg}" alt="" class="w-full h-full object-contain group-hover:scale-110 transition-transform" onerror="this.onerror=null; this.src='favicon-app.png?v=5';">
                                    </div>
                                    <p class="text-[12px] font-bold text-slate-800 line-clamp-2 leading-snug">${r.nombre}</p>
                                </div>`;
                            }).join('')}
                        </div>
                    </div>
                </div>`;
            }
            document.getElementById('modal-related-container').innerHTML = relatedHTML;

            actualizarBotonesGrid(); 
            const modal = document.getElementById('product-modal'); modal.classList.remove('hidden'); void modal.offsetWidth; modal.classList.add('show'); document.body.style.overflow = 'hidden'; 
        }

        window.addEventListener('popstate', (e) => {
            if (!e.state || !e.state.modal) {
                cerrarModalProducto(null, true);
            } else if (e.state.productName) {
                abrirModalProducto(e.state.productName);
            }
        });

        function cerrarModalProducto(e, fromPopState = false) { 
            if (!fromPopState && history.state && history.state.modal) {
                history.back();
                return;
            }
            const modal = document.getElementById('product-modal'); modal.classList.remove('show'); setTimeout(() => { modal.classList.add('hidden'); document.body.style.overflow = 'auto'; improgypModalIdent = null; improgypModalProdRef = null; }, 300); 
        }

        function toggleRelacionados() {
            const content = document.getElementById('modal-related-content');
            const icon = document.getElementById('icon-toggle-related');
            const btn = document.getElementById('btn-toggle-related');
            const isHidden = content.classList.contains('hidden');

            if (isHidden) {
                content.classList.remove('hidden');
                icon.classList.add('rotate-180');
                if (btn) btn.setAttribute('aria-expanded', 'true');
            } else {
                content.classList.add('hidden');
                icon.classList.remove('rotate-180');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        }
        function cambiarPrecioModal(precioNuevo, btnSeleccionado, presIndex) { 
            if (typeof presIndex === 'number') improgypModalPresentacionIndex = presIndex;
            pintarPrecioModal(precioNuevo);
            const contenedor = btnSeleccionado.parentElement; 
            contenedor.querySelectorAll('button').forEach(b => { 
                b.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]'; 
            }); 
            btnSeleccionado.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-[#1B263B] text-white border-[#1B263B]'; 
        }

        function toggleWishlist(identificador, btnElement, desdeModal = false) {
            const index = wishlist.findIndex((w) => wishlistMatchesIdent(w, identificador)); 
            if (index > -1) { wishlist.splice(index, 1); } 
            else { 
                const prod = findProductByIdent(identificador); 
                if (prod) { wishlist.push(prod); radarNinja('Añadir a Wishlist', prod.nombre, prod.categoria); } 
            }
            localStorage.setItem('improgyp_wishlist', JSON.stringify(wishlist)); actualizarUIWishlist(); if(desdeModal) { abrirModalProducto(identificador); }
            if (improgypGridMode === 'ai') return;
            let prodFilt = catalogoCompleto;
            if (improgypGridMode === 'wishlist') {
                prodFilt = wishlist;
            } else if (divisionUrlAplicada) {
                const info = categoriasDeDivision(divisionUrlAplicada);
                const permitidas = new Set(info.cats);
                prodFilt = catalogoCompleto.filter((p) => permitidas.has(String(p.categoria || '').trim()));
            } else {
                const catActiva = document.querySelector('.cat-pill.active') ? document.querySelector('.cat-pill.active').getAttribute('data-cat') : 'Todos';
                if (catActiva !== 'Todos') prodFilt = catalogoCompleto.filter(p => p.categoria === catActiva);
            }
            renderizarGrid(prodFilt);
        }
        function actualizarUIWishlist() {
            if (typeof window.improgypRenderWishlistDropdown === 'function') {
                window.improgypRenderWishlistDropdown();
            }
        }

        function actualizarTextos(categoria) {
            const data = textosMarketing[categoria] || textosMarketing['Todos'] || {};
            const tituloEl = document.getElementById('titulo-principal');
            const subtituloEl = document.getElementById('subtitulo-principal');
            if (data.tit && tituloEl) tituloEl.innerHTML = data.tit;
            if (data.sub && subtituloEl) subtituloEl.textContent = data.sub;
            
            const mobileLabel = document.getElementById('mobile-cat-label');
            if(mobileLabel) mobileLabel.textContent = categoria === 'Todos' ? 'Todos los productos' : categoria;
        }
        function mostrarWishlistCompleta() {
            improgypGridMode = 'wishlist';
            document.getElementById('wishlist-modal').classList.remove('show'); document.getElementById('titulo-principal').innerHTML = `Tus herramientas <br class="hidden md:block"> <span class="laser-text">Deseados.</span>`; document.getElementById('subtitulo-principal').innerHTML = 'Tu selección personal lista para comprar.';
            document.querySelectorAll('.cat-pill').forEach(btn => { btn.classList.remove('active', 'border-transparent'); btn.classList.add('border-slate-200'); }); document.querySelectorAll('.bs-cat-btn').forEach(btn => btn.classList.remove('active')); document.getElementById('mobile-cat-label').innerText = "Deseados";
            renderizarGrid(wishlist); window.scrollTo({ top: 0, behavior: 'smooth' }); cerrarBurbujaIA();
        }

        function categoriasDeDivision(divId) {
            const mapping = (window.categoryDivisionMap || {})[divId] || {};
            const links = [].concat(mapping.linksLeft || [], mapping.linksRight || []);
            const cats = [];
            links.forEach((item) => {
                const link = typeof item === 'string' ? { linkType: 'category', linkValue: item } : item;
                if (!link || link.linkType === 'search') return;
                if (String(link.name || '').trim().toLowerCase() === 'nuevo enlace') return;
                const cat = String(link.linkValue || link.name || '').trim();
                if (cat && cats.indexOf(cat) === -1) cats.push(cat);
            });
            return { title: String(mapping.title || '').trim(), cats: cats };
        }

        function filtrarDivision(divId, opciones) {
            const mapa = window.categoryDivisionMap || {};
            if (!Object.prototype.hasOwnProperty.call(mapa, divId)) return false;
            const hacerScroll = !opciones || opciones.scroll !== false;
            const info = categoriasDeDivision(divId);
            const titulo = info.title || 'División';
            improgypGridMode = 'catalog';
            cerrarBurbujaIA();
            try { localStorage.removeItem('improgyp_ai_cat'); } catch (e) {}
            divisionUrlAplicada = divId;
            document.querySelectorAll('.omni-input-field').forEach(el => { el.value = ''; });
            const permitidas = new Set(info.cats);
            document.querySelectorAll('.cat-pill, .bs-cat-btn').forEach((btn) => {
                const activa = permitidas.has(btn.getAttribute('data-cat'));
                btn.classList.toggle('active', activa);
                if (btn.classList.contains('cat-pill')) {
                    btn.classList.toggle('border-transparent', activa);
                    btn.classList.toggle('border-slate-200', !activa);
                }
            });
            const etiqueta = document.getElementById('mobile-cat-label');
            if (etiqueta) {
                if (info.cats.length === 1) etiqueta.innerText = info.cats[0];
                else if (info.cats.length > 1) etiqueta.innerText = info.cats.length + ' categorías';
                else etiqueta.innerText = 'Todos';
            }
            marcaActiva = 'Todas';
            document.querySelectorAll('.brand-pill').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-brand') === 'Todas');
            });
            const tituloH1 = document.getElementById('titulo-principal');
            const subtitulo = document.getElementById('subtitulo-principal');
            if (tituloH1) tituloH1.textContent = titulo;
            if (subtitulo) subtitulo.textContent = 'Productos de esta división.';
            renderizarGrid(catalogoCompleto.filter((p) => permitidas.has(String(p.categoria || '').trim())));
            if (hacerScroll) scrollAEncabezado();
            return true;
        }

        function filtrarCategoria(categoriaSeleccionada, opciones) {
            const hacerScroll = !opciones || opciones.scroll !== false;
            divisionUrlAplicada = '';
            improgypGridMode = 'catalog';
            cerrarBurbujaIA(); localStorage.setItem('improgyp_memoria_cat', categoriaSeleccionada); 
            // Limpiar buscadores al cambiar de categoría
            document.querySelectorAll('.omni-input-field').forEach(el => el.value = ''); 
            document.getElementById('mobile-cat-label').innerText = categoriaSeleccionada === 'Todos' ? 'Todos los productos' : categoriaSeleccionada;
            document.querySelectorAll('.cat-pill').forEach(btn => {
                if(btn.getAttribute('data-cat') === categoriaSeleccionada) { btn.classList.add('active', 'border-transparent'); btn.classList.remove('border-slate-200'); btn.scrollIntoView({ behavior: "smooth", block: "nearest", inline: "center" }); } 
                else { btn.classList.remove('active', 'border-transparent'); btn.classList.add('border-slate-200'); }
            });
            document.querySelectorAll('.bs-cat-btn').forEach(btn => { if(btn.getAttribute('data-cat') === categoriaSeleccionada) { btn.classList.add('active'); } else { btn.classList.remove('active'); } });
            
            // RESET MARCAS (Filtro Único)
            marcaActiva = 'Todas';
            document.querySelectorAll('.brand-pill').forEach(btn => {
                if(btn.getAttribute('data-brand') === 'Todas') btn.classList.add('active');
                else btn.classList.remove('active');
            });

            const sheet = document.getElementById('category-bottom-sheet'); if(sheet && sheet.classList.contains('show')) { toggleBottomSheet(); }
            const tituloH1 = document.getElementById('titulo-principal'); const subtitulo = document.getElementById('subtitulo-principal'); tituloH1.classList.remove('fade-in'); void tituloH1.offsetWidth; tituloH1.classList.add('fade-in');
            const textData = textosMarketing[categoriaSeleccionada]; const fallbackData = textosMarketing['Todos'];
            if(textData && textData.tit) { tituloH1.innerHTML = textData.tit; subtitulo.innerHTML = textData.sub; } else if(fallbackData && fallbackData.tit) { tituloH1.innerHTML = fallbackData.tit; subtitulo.innerHTML = fallbackData.sub; } 
            else { tituloH1.innerHTML = `Lo mejor en ${categoriaSeleccionada} <br class="hidden md:block"> para <span class="laser-text">resultados reales.</span>`; subtitulo.innerHTML = `Explora nuestra selección especializada de ${categoriaSeleccionada}.`; }
            if(categoriaSeleccionada !== 'Todos') {
                localStorage.removeItem('improgyp_ai_cat'); // Al navegar manual, bajamos prioridad de IA
            }
            let prodFilt = categoriaSeleccionada !== 'Todos' ? catalogoCompleto.filter(p => p.categoria === categoriaSeleccionada) : catalogoCompleto;
            renderizarGrid(prodFilt);
            if (hacerScroll) scrollAEncabezado();
        }

        function filtrarMarca(marca) {
            improgypGridMode = 'catalog';
            cerrarBurbujaIA();
            marcaActiva = marca;
            
            // UI Update Marcas
            document.querySelectorAll('.brand-pill').forEach(btn => {
                if(btn.getAttribute('data-brand') === marca) btn.classList.add('active');
                else btn.classList.remove('active');
            });

            // UI Update Categorías (Reset to Todos - Filtro Único)
            if(marca !== 'Todas') {
                document.querySelectorAll('.cat-pill').forEach(btn => {
                    if(btn.getAttribute('data-cat') === 'Todos') { btn.classList.add('active', 'border-transparent'); btn.classList.remove('border-slate-200'); }
                    else { btn.classList.remove('active', 'border-transparent'); btn.classList.add('border-slate-200'); }
                });
                document.querySelectorAll('.bs-cat-btn').forEach(btn => {
                    if(btn.getAttribute('data-cat') === 'Todos') btn.classList.add('active');
                    else btn.classList.remove('active');
                });
                document.getElementById('mobile-cat-label').innerText = 'Todos';
                localStorage.setItem('improgyp_memoria_cat', 'Todos');
            }

            let prodFilt = marca !== 'Todas' ? catalogoCompleto.filter(p => p.marca === marca) : catalogoCompleto;
            renderizarGrid(prodFilt);
            window.scrollTo({ top: 0, behavior: 'smooth' });

            radarNinja('Filtrar Marca', marca);
        }

        function clickAdCard(linkAd) {
            if(!linkAd) return;
            if(linkAd.startsWith('http')) { window.open(linkAd, '_blank'); }
            else { abrirModalProducto(linkAd); }
        }

        /** Resumen para tarjeta: evita “DATOS TÉCNICOS” como único texto visible. */
        function improgypSnippetDesc(desc) {
            if (!desc || !String(desc).trim()) return '';
            let t = String(desc).trim();
            const idx = t.indexOf('\n\nDATOS TÉCNICOS:\n');
            if (idx > 0) {
                const antes = t.slice(0, idx).trim();
                if (antes.length >= 8) t = antes;
            } else if (/^DATOS TÉCNICOS:/i.test(t)) {
                t = t.replace(/^DATOS TÉCNICOS:\s*/i, '').trim();
            }
            if (t.length <= 65) return t;
            return t.substring(0, 65) + '...';
        }

        function htmlBadgeRanking(prod) {
            const impulsado = (datosRanking.impulsados || []).includes(prod.nombre);
            const tendenciaData = (datosRanking.tendencias || []).find(t => t.nombre === prod.nombre);
            if (impulsado) {
                return `<div data-fomo="1" title="TOP" aria-label="TOP" class="absolute top-[10px] left-[10px] bg-[#0f78b6] backdrop-blur-md text-white text-xs font-black w-7 h-7 rounded-lg shadow-lg z-10 flex items-center justify-center border border-[#3d9fd4]"><i class="fa-solid fa-crown text-white" aria-hidden="true"></i></div>`;
            }
            if (tendenciaData && Number(tendenciaData.clics) > 0) {
                return `<div data-fomo="1" title="TENDENCIA" aria-label="TENDENCIA" class="absolute top-[10px] left-[10px] bg-rose-500/90 backdrop-blur-md text-white text-xs font-black w-7 h-7 rounded-lg shadow-lg z-10 flex items-center justify-center border border-rose-400"><i class="fa-solid fa-fire text-yellow-300" aria-hidden="true"></i></div>`;
            }
            return '';
        }

        function htmlBadgeRankingModal(prod) {
            const impulsado = (datosRanking.impulsados || []).includes(prod.nombre);
            const tendenciaData = (datosRanking.tendencias || []).find(t => t.nombre === prod.nombre);
            if (impulsado) {
                return `<div class="bg-[#0f78b6] backdrop-blur-md text-white text-[10px] font-black px-2.5 py-1 rounded-md shadow-lg inline-flex items-center gap-1 border border-[#3d9fd4]"><i class="fa-solid fa-crown text-white" aria-hidden="true"></i> TOP</div>`;
            }
            if (tendenciaData && Number(tendenciaData.clics) > 0) {
                return `<div class="bg-rose-500/90 backdrop-blur-md text-white text-[10px] font-black px-2.5 py-1 rounded-md shadow-lg inline-flex items-center gap-1 border border-rose-400"><i class="fa-solid fa-fire text-yellow-300" aria-hidden="true"></i> TENDENCIA</div>`;
            }
            return '';
        }

        function aplicarRankingSinRecargar() {
            const grid = document.getElementById('grid-productos');
            if (!grid || improgypGridMode !== 'catalog') return;
            const cards = [...grid.querySelectorAll(':scope > article.glass-card[data-product-ident]')];
            const impulsados = new Set(datosRanking.impulsados || []);
            const destacados = [];
            cards.forEach((card) => {
                const prod = findProductByIdent(card.getAttribute('data-product-ident'));
                if (!prod) return;
                if (impulsados.has(prod.nombre)) destacados.push(card);
                const wrapper = card.querySelector('.product-img-wrapper');
                if (!wrapper || wrapper.querySelector('[data-fomo]')) return;
                const badge = htmlBadgeRanking(prod);
                if (badge) wrapper.insertAdjacentHTML('afterbegin', badge);
            });
            if (!destacados.length) return;
            const ancla = grid.firstChild;
            destacados.forEach((card) => grid.insertBefore(card, ancla));
        }

        // ==========================================
        // RENDERIZADO DEL CATÁLOGO Y PAUTAS
        // ==========================================
        function renderizarGrid(arrayProductos) {
            ultimosProductosRenderizados = arrayProductos;
            const productosUnicos = arrayProductos.filter((prod, index, self) => {
                const key = (prod.codigo && String(prod.codigo).trim()) || prod.nombre;
                return index === self.findIndex((p) => {
                    const k2 = (p.codigo && String(p.codigo).trim()) || p.nombre;
                    return k2 === key;
                });
            });

            productosUnicos.sort((a, b) => {
                const aBoost = (datosRanking.impulsados || []).includes(a.nombre) ? 1 : 0;
                const bBoost = (datosRanking.impulsados || []).includes(b.nombre) ? 1 : 0;
                if (aBoost !== bBoost) return bBoost - aBoost;
                const aTrend = (datosRanking.tendencias || []).find(t => t.nombre === a.nombre)?.clics || 0;
                const bTrend = (datosRanking.tendencias || []).find(t => t.nombre === b.nombre)?.clics || 0;
                const aEnTendencia = aTrend > 0;
                const bEnTendencia = bTrend > 0;
                if (aEnTendencia !== bEnTendencia) return aEnTendencia ? -1 : 1;
                if (aEnTendencia && aTrend !== bTrend) return bTrend - aTrend;
                if (typeof window.improgypCmpDivision === 'function') {
                    const porDivision = window.improgypCmpDivision(a, b);
                    if (porDivision !== 0) return porDivision;
                }
                return 0;
            });

            const grid = document.getElementById('grid-productos');
            if (productosUnicos.length === 0) { grid.innerHTML = `<div class="col-span-full text-center py-16 text-slate-500 font-medium">No hay productos para mostrar.</div>`; return; }

            // POOL DE ANUNCIOS (videos + B2B por posición de card)
            let activeVideos = (adData.videos || []).filter(v => v.activo && v.pos);
            let b2bInyectado = false;
            const posB2b = (adData && adData.b2b_pos) ? parseInt(adData.b2b_pos) : 0;

            let htmlBuffer = '';
            if (grid.classList.contains('demo-movil-horizontal') || grid.classList.contains('demo-movil-una')) {
                const textoDemo = grid.classList.contains('demo-movil-horizontal')
                    ? 'Demo móvil: tarjeta horizontal. El modal y el escritorio siguen igual.'
                    : 'Demo móvil: una columna. El modal y el escritorio siguen igual.';
                htmlBuffer += `<p class="demo-movil-nota col-span-full text-[12px] font-bold text-[#1B263B] bg-white border border-slate-200 rounded-xl px-3 py-2">${textoDemo}</p>`;
            }
            let totalItemsEnGrid = 0;

            const renderVideoCard = (data) => {
                const textoDestino = data.link ? "Ver Promoción" : "Saber Más";
                const safeLink = data.link ? data.link.replace(/'/g, "\\'") : '';
                const videoUrl = getAbsoluteImgUrl(data.url);
                return `
                <article class="flex flex-col h-full relative overflow-hidden cursor-pointer group shadow-lg rounded-[20px] transition-all duration-300 hover:-translate-y-[5px] hover:shadow-2xl border border-slate-700 hover:border-[#1B263B]/50 bg-black min-h-[320px]" onclick="clickAdCard('${safeLink}')">
                    <video src="${videoUrl}" autoplay loop muted playsinline preload="lazy" class="absolute inset-0 w-full h-full object-cover transition-transform duration-700 group-hover:scale-105 pointer-events-none z-0"></video>
                    <div title="DESTACADO" aria-label="DESTACADO" class="absolute top-3 left-3 bg-[#1B263B] text-white text-xs font-black w-7 h-7 rounded-lg shadow-lg z-20 flex items-center justify-center border border-slate-700/70">
                        <i class="fa-solid fa-star" aria-hidden="true"></i>
                    </div>
                    <div class="absolute inset-x-0 bottom-0 p-4 z-20 flex flex-col justify-end">
                        <button class="w-full bg-slate-900/90 backdrop-blur-sm text-white hover:bg-[#1B263B] hover:text-slate-900 font-bold text-[13px] py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 h-10 md:h-9">
                            <i class="fa-solid fa-bolt text-current text-sm"></i> <span>${textoDestino}</span>
                        </button>
                    </div>
                </article>`;
            };

            const renderB2BCard = () => {
                const etiqueta = adData.b2b_etiqueta || 'MAYORISTAS';
                const btnText = adData.b2b_btn || 'Acceder al Portal';
                const bgImg = adData.b2b_img_url ? getAbsoluteImgUrl(adData.b2b_img_url) : 'favicon-app.png?v=5';
                return `
                <article class="flex flex-col h-full relative overflow-hidden cursor-pointer group shadow-lg rounded-[20px] transition-all duration-300 hover:-translate-y-[5px] hover:shadow-2xl border border-slate-200 bg-slate-900 min-h-[320px]" onclick="window.location.href='b2b/'">
                    <div class="absolute inset-0 bg-cover bg-center transition-transform duration-700 group-hover:scale-105 z-0" style="background-image: url('${bgImg}');"></div>
                    <div class="absolute top-4 left-4 bg-amber-500 text-slate-900 text-[10px] font-black px-3 py-1 rounded-md shadow-lg z-20 uppercase tracking-widest flex items-center gap-1">
                        <i class="fa-solid fa-crown"></i> ${etiqueta}
                    </div>
                    <div class="absolute inset-x-0 bottom-0 p-4 z-20 flex flex-col justify-end">
                        <button class="w-full bg-slate-900/90 backdrop-blur-sm text-white hover:bg-[#1B263B] hover:text-slate-900 font-bold text-[13px] py-2.5 rounded-xl transition-all flex items-center justify-center gap-1.5 h-10 md:h-9 shadow-lg">
                            <i class="fa-solid fa-right-to-bracket text-sm"></i> <span>${btnText}</span>
                        </button>
                    </div>
                </article>`;
            };

            // PROCESAR PRODUCTOS
            productosUnicos.forEach((prod, index) => {
                // 1. Verificar Inyección de VIDEOS y B2B por posición absoluta de CARD
                let adInyectadoEnEsteSlot = false;
                do {
                    adInyectadoEnEsteSlot = false;
                    const cardActual = totalItemsEnGrid + 1;
                    const vAd = activeVideos.find(v => parseInt(v.pos) === cardActual);
                    if (vAd) {
                        htmlBuffer += renderVideoCard(vAd);
                        totalItemsEnGrid++;
                        adInyectadoEnEsteSlot = true;
                        activeVideos = activeVideos.filter(v => v !== vAd);
                    }
                    if (adData && adData.b2b_activo && window.IMPROGYP_B2B_PUBLICO !== false && !b2bInyectado && posB2b === cardActual) {
                        htmlBuffer += renderB2BCard();
                        totalItemsEnGrid++;
                        b2bInyectado = true;
                        adInyectadoEnEsteSlot = true;
                    }
                } while (adInyectadoEnEsteSlot);

                // 2. Inyectar el PRODUCTO actual
                let precioBase = "Consultar";
                if (isProductVariable(prod)) {
                    const minP = precioDesdeVariantes(prod.variantes);
                    if (minP !== 'Consultar') precioBase = `Desde $${minP}`;
                    else precioBase = 'Varias medidas';
                } else if (prod.presentaciones && prod.presentaciones.length > 0 && prod.presentaciones[0].precio) {
                    const p = prod.presentaciones[0].precio.split('|')[0].trim();
                    if (p) precioBase = p;
                }
                const imgUrl = getAbsoluteImgUrl(prod.imagen); 
                const descCorta = improgypSnippetDesc(prod.desc_larga) || 'Herramienta profesional.';
                const safeIdentificador = escapeJsString(productIdent(prod));
                const enWishlist = wishlist.some((w) => wishlistMatchesProduct(w, prod));
                const btnClass = enWishlist ? 'active' : ''; const iconClass = enWishlist ? 'fa-solid' : 'fa-regular';
                const idGridBtn = getSafeId(productIdent(prod));
                const fomoBadgeHTML = htmlBadgeRanking(prod);
                const loadingAttr = index < 6 ? 'eager' : 'lazy';

                const attrIdent = escapeHtml(productIdent(prod));
                const codigoCard = escapeHtml(codigoVisibleCard(prod));
                htmlBuffer += `
                    <article class="glass-card" data-product-ident="${attrIdent}">
                        <div class="product-img-wrapper" onclick="abrirModalProducto('${safeIdentificador}')">
                            ${fomoBadgeHTML}
                            <button class="btn-wishlist ${btnClass}" onclick="event.stopPropagation(); toggleWishlist('${safeIdentificador}', this)" title="Añadir a deseos"><i class="${iconClass} fa-heart"></i></button>
                            <img src="${imgUrl}" alt="${escapeHtml(prod.nombre)}" class="product-img cursor-pointer" loading="${loadingAttr}" decoding="async" onerror="this.onerror=null; this.src='favicon-app.png?v=5';">
                        </div>
                        <div class="flex flex-col flex-grow cursor-pointer" onclick="abrirModalProducto('${safeIdentificador}')">
                            <span class="brand-label">${prod.marca || 'IMPROGYP'}</span>
                            <h4 class="text-slate-900 font-bold mb-1 text-[14px] md:text-base leading-tight line-clamp-2 min-h-[36px] flex items-center md:h-auto">${prod.nombre}</h4>
                            ${prod.categoria ? `<span class="block text-[10px] font-bold uppercase tracking-wide text-slate-400 mb-1.5 leading-tight">${escapeHtml(prod.categoria)}</span>` : ''}
                            ${codigoCard ? `<span class="sku-label self-start mb-2">${codigoCard}</span>` : ''}
                            <p class="hidden md:block text-[14px] text-slate-500 mb-3 flex-grow leading-relaxed">${descCorta}</p>
                            ${htmlBloquePrecioCard(precioBase)}
                        </div>
                        <div id="${idGridBtn}" class="w-full mt-auto"></div>
                    </article>`;
                
                totalItemsEnGrid++;
            });

            // 4. Fallback B2B / videos pendientes
            if (adData && adData.b2b_activo && window.IMPROGYP_B2B_PUBLICO !== false && !b2bInyectado) {
                htmlBuffer += renderB2BCard();
                totalItemsEnGrid++;
            }
            if (activeVideos.length > 0) {
                activeVideos.sort((a, b) => (parseInt(a.pos, 10) || 999) - (parseInt(b.pos, 10) || 999));
                htmlBuffer += renderVideoCard(activeVideos[0]);
                totalItemsEnGrid++;
            }

            // 5. BANNER IA AL FINAL
            if (adData && adData.ia_activo) {
                const etiqueta = adData.ia_etiqueta || 'Asesoría Gratuita';
                const titulo = adData.ia_titulo || '¿No encuentras lo que buscas?';
                const desc = adData.ia_desc || 'Deja que nuestro Asesor IA analice tus objetivos y te recomiende el combo perfecto en segundos.';
                const btnText = adData.ia_btn || 'Consultar a la IA';
                htmlBuffer += `
                <div class="col-span-full mt-8 mb-6 cursor-pointer" onclick="window.scrollTo({top: 0, behavior: 'smooth'}); setTimeout(()=>{ const el = document.querySelector('.omni-input-field'); if (el) el.focus(); }, 500);">
                    <div class="glass-panel p-8 rounded-3xl text-center border border-[#1B263B]/30 shadow-[0_15px_40px_rgba(122,193,66,0.1)] relative overflow-hidden group">
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent via-[#1B263B]/5 to-transparent translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000"></div>
                        <span class="inline-block bg-[#1B263B]/10 text-[#1B263B] text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-widest mb-4 border border-[#1B263B]/20"><i class="fa-solid fa-robot"></i> ${etiqueta}</span>
                        <h3 class="text-2xl md:text-3xl font-black text-slate-900 mb-3"><span class="laser-text">${titulo}</span></h3>
                        <p class="text-slate-500 text-sm max-w-lg mx-auto mb-6">${desc}</p>
                        <button class="bg-slate-900 text-white hover:bg-[#1B263B] hover:text-slate-900 font-bold py-3.5 px-8 rounded-xl transition-all inline-flex items-center gap-2 shadow-lg">
                            <i class="fa-solid fa-magnifying-glass-chart"></i> ${btnText}
                        </button>
                    </div>
                </div>`;
            }

            grid.innerHTML = htmlBuffer; actualizarBotonesGrid(); 
        }
    </script>