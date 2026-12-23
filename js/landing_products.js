/**
 * Home: cards y modal idénticos a productos.php + botón "Ver en la tienda" en el modal.
 */
(function () {
    const CART_KEY = 'improgyp_carrito';
    const WISH_KEY = 'improgyp_wishlist';

    let catalogoLanding = [];
    let catalogoReady = false;
    let datosRankingLanding = { impulsados: [], tendencias: [] };
    let currentIdent = null;
    let modalVariantIndex = 0;

    function getBaseUrl() {
        return typeof IMPROGYP_BASE_URL === 'string' ? IMPROGYP_BASE_URL : '';
    }

    function getAbsoluteImgUrl(ruta) {
        if (!ruta) return 'favicon-app.png?v=5';
        if (String(ruta).startsWith('http')) return ruta;
        const limpia = String(ruta).replace(/^\.\//, '').replace(/^\//, '');
        if (window.IMPROGYP_ASSET_ORIGIN && typeof improgypAssetUrl === 'function') {
            return improgypAssetUrl(limpia);
        }
        return getBaseUrl() + limpia;
    }

    function readJson(key) {
        try {
            return JSON.parse(localStorage.getItem(key)) || [];
        } catch (e) {
            return [];
        }
    }

    function writeCart(carrito) {
        localStorage.setItem(CART_KEY, JSON.stringify(carrito));
        if (typeof window.improgypOnCartUpdated === 'function') {
            window.improgypOnCartUpdated();
        }
        if (typeof window.syncCheckoutCartItems === 'function') {
            window.syncCheckoutCartItems(carrito);
        }
    }

    function normalizeIdent(str) {
        return String(str || '').trim();
    }

    function isProductVariable(prod) {
        return !!(prod && prod.tipo === 'variable' && Array.isArray(prod.variantes) && prod.variantes.length);
    }

    function productIdent(prod) {
        if (isProductVariable(prod) && prod.slug) return String(prod.slug).trim();
        return (prod.codigo && String(prod.codigo).trim()) || prod.nombre;
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function activeVariant(prod) {
        if (!isProductVariable(prod)) return null;
        return prod.variantes[modalVariantIndex] || prod.variantes[0] || null;
    }

    function cartIdentFor(prod) {
        const variante = activeVariant(prod);
        if (variante && variante.codigo) return String(variante.codigo).trim();
        return productIdent(prod);
    }

    function findProduct(identificador) {
        const id = normalizeIdent(identificador);
        if (!id) return null;
        for (const p of catalogoLanding) {
            if (p.slug && normalizeIdent(p.slug) === id) return p;
            if (isProductVariable(p) && p.variantes.some((v) => normalizeIdent(v.codigo) === id)) return p;
        }
        const byCodigo = catalogoLanding.find((p) => p.codigo && normalizeIdent(p.codigo) === id);
        if (byCodigo) return byCodigo;
        const byNombre = catalogoLanding.filter((p) => p.nombre === id);
        if (byNombre.length === 1) return byNombre[0];
        return null;
    }

    function cartMatchesIdent(cartItem, identificador) {
        const id = normalizeIdent(identificador);
        if (!id || !cartItem) return false;
        if (cartItem.codigo && normalizeIdent(cartItem.codigo) === id) return true;
        if (!cartItem.codigo && cartItem.nombre === id) return true;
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

    function migrateLandingCartWishlist() {
        if (!catalogoLanding.length) return;
        let cart = readJson(CART_KEY);
        let wish = readJson(WISH_KEY);
        let cartCh = false;
        let wishCh = false;
        cart = cart.map((item) => {
            if (item.codigo) return item;
            const matches = catalogoLanding.filter((p) => p.nombre === item.nombre);
            if (matches.length === 1) {
                cartCh = true;
                return { ...item, codigo: matches[0].codigo || '' };
            }
            return item;
        });
        wish = wish.map((item) => {
            if (item.codigo) return item;
            const matches = catalogoLanding.filter((p) => p.nombre === item.nombre);
            if (matches.length === 1) {
                wishCh = true;
                return { ...item, codigo: matches[0].codigo || '' };
            }
            return item;
        });
        if (cartCh) localStorage.setItem(CART_KEY, JSON.stringify(cart));
        if (wishCh) localStorage.setItem(WISH_KEY, JSON.stringify(wish));
    }

    function buildProductosShopUrl(prod) {
        const ident = productIdent(prod);
        const params = new URLSearchParams();
        params.set('p', ident);
        if (prod.categoria) {
            params.set('cat', prod.categoria);
        }
        const page = typeof improgypTiendaUrl === 'function' ? improgypTiendaUrl() : 'productos.php';
        return page + '?' + params.toString();
    }

    function formatModalPrice(precio) {
        if (precio === 'Consultar' || precio === null || precio === undefined) {
            return 'Consultar';
        }
        const s = String(precio);
        if (s.includes('$')) return s;
        return '$' + s;
    }

    function parsePrecio(pres) {
        if (!pres || !pres.precio) return 'Consultar';
        let p = String(pres.precio).split('|')[0].trim();
        if (!p || p === 'Consultar') return 'Consultar';
        return p;
    }

    function precioNumFromProd(prod) {
        if (prod.presentaciones && prod.presentaciones.length) {
            const raw = String(prod.presentaciones[0].precio || '').split('|')[0].trim().replace(/[^0-9.]/g, '');
            const n = parseFloat(raw);
            return isNaN(n) ? 0 : n;
        }
        return 0;
    }

    async function loadCatalogo() {
        if (catalogoReady) return catalogoLanding;
        const cached = typeof window.improgypCatalogoLeer === 'function' ? window.improgypCatalogoLeer() : null;
        if (Array.isArray(cached)) {
            catalogoLanding = cached;
            catalogoReady = true;
            migrateLandingCartWishlist();
            refreshCardWishlistButtons();
            return catalogoLanding;
        }
        if (Array.isArray(window.IMPROGYP_CATALOGO)) {
            catalogoLanding = window.IMPROGYP_CATALOGO;
            catalogoReady = true;
            migrateLandingCartWishlist();
            refreshCardWishlistButtons();
            return catalogoLanding;
        }
        try {
            const res = await fetch('catalogo.json?v=' + Date.now());
            const data = await res.json();
            catalogoLanding = Array.isArray(data) ? data : [];
            if (typeof window.improgypCatalogoGuardar === 'function') window.improgypCatalogoGuardar(catalogoLanding);
        } catch (e) {
            catalogoLanding = [];
        }
        catalogoReady = true;
        migrateLandingCartWishlist();
        refreshCardWishlistButtons();
        return catalogoLanding;
    }

    function getRankingBadgeType(prod) {
        if (!prod) return '';
        const impulsados = datosRankingLanding.impulsados || [];
        if (impulsados.includes(prod.nombre)) return 'top';
        const trend = (datosRankingLanding.tendencias || []).find((t) => t && t.nombre === prod.nombre);
        if (trend && Number(trend.clics) > 0) return 'tendencia';
        return '';
    }

    function cardBadgeHtml(badge) {
        if (badge === 'top') {
            return '<div data-fomo="1" title="TOP" aria-label="TOP" class="absolute top-[10px] left-[10px] bg-[#0f78b6] backdrop-blur-md text-white text-xs font-black w-7 h-7 rounded-lg shadow-lg z-10 flex items-center justify-center border border-[#3d9fd4]"><i class="fa-solid fa-crown text-white" aria-hidden="true"></i></div>';
        }
        if (badge === 'tendencia') {
            return '<div data-fomo="1" title="TENDENCIA" aria-label="TENDENCIA" class="absolute top-[10px] left-[10px] bg-rose-500/90 backdrop-blur-md text-white text-xs font-black w-7 h-7 rounded-lg shadow-lg z-10 flex items-center justify-center border border-rose-400"><i class="fa-solid fa-fire text-yellow-300" aria-hidden="true"></i></div>';
        }
        return '';
    }

    function modalBadgeHtml(badge) {
        if (badge === 'top') {
            return '<div class="bg-[#0f78b6] backdrop-blur-md text-white text-[10px] font-black px-2.5 py-1 rounded-md shadow-lg inline-flex items-center gap-1 border border-[#3d9fd4]"><i class="fa-solid fa-crown text-white" aria-hidden="true"></i> TOP</div>';
        }
        if (badge === 'tendencia') {
            return '<div class="bg-rose-500/90 backdrop-blur-md text-white text-[10px] font-black px-2.5 py-1 rounded-md shadow-lg inline-flex items-center gap-1 border border-rose-400"><i class="fa-solid fa-fire text-yellow-300" aria-hidden="true"></i> TENDENCIA</div>';
        }
        return '';
    }

    function dedupCatalogoOrdenado() {
        const seen = new Set();
        const unicos = [];
        for (const p of catalogoLanding) {
            if (!p) continue;
            const key = (p.codigo && String(p.codigo).trim()) || p.nombre || '';
            if (!key || seen.has(key)) continue;
            seen.add(key);
            unicos.push(p);
        }
        if (typeof window.improgypCmpDivision === 'function') {
            unicos.sort(window.improgypCmpDivision);
        }
        return unicos;
    }

    function renderHomeCardSlideHtml(prod, badge) {
        const ident = productIdent(prod);
        const safeIdent = escapeHtml(ident);
        const safeJs = ident.replace(/\\/g, '\\\\').replace(/'/g, "\\'");
        const img = getAbsoluteImgUrl(prod.imagen || prod.imagen_url || '');
        const esVar = isProductVariable(prod);
        let codigoCard = (prod.codigo && String(prod.codigo).trim()) || '';
        if (!codigoCard && esVar) {
            const firstCod = prod.variantes.find((v) => v && v.codigo && String(v.codigo).trim());
            if (firstCod) codigoCard = String(firstCod.codigo).trim();
        }
        let precioHtml = '';
        if (typeof window.improgypMostrarPrecios === 'function' && window.improgypMostrarPrecios()) {
            if (esVar) {
                const nums = prod.variantes
                    .map((v) => parseFloat(String((v && v.precio) || '').replace(/[^\d.]/g, '')))
                    .filter((n) => !isNaN(n) && n > 0);
                if (nums.length) precioHtml = 'Desde $' + Math.min(...nums);
            } else if (prod.presentaciones && prod.presentaciones[0] && prod.presentaciones[0].precio) {
                const pRaw = String(prod.presentaciones[0].precio).split('|')[0].trim();
                const n = parseFloat(pRaw.replace(/[^\d.]/g, ''));
                if (!isNaN(n) && n > 0) precioHtml = pRaw.includes('$') ? pRaw : '$' + pRaw;
            }
        }
        const descRaw = prod.desc_larga ? String(prod.desc_larga) : '';
        const descCorta = descRaw ? (descRaw.substring(0, 65) + '...') : 'Herramienta profesional.';
        return `
        <div class="improgyp-carousel-slide">
            <article class="glass-card improgyp-home-product-card h-full">
                <div class="product-img-wrapper" data-open-product="${safeIdent}">
                    ${cardBadgeHtml(badge)}
                    <button type="button" class="btn-wishlist improgyp-home-wishlist-btn" data-wishlist-id="${safeIdent}" title="Añadir a deseos" onclick="event.stopPropagation(); typeof toggleWishlistLanding==='function'&&toggleWishlistLanding('${safeJs}')"><i class="fa-regular fa-heart"></i></button>
                    <img src="${escapeHtml(img)}" alt="${escapeHtml(prod.nombre || '')}" class="product-img cursor-pointer" loading="lazy" onerror="this.onerror=null;this.src='favicon-app.png?v=5';">
                </div>
                <div class="flex flex-col flex-grow cursor-pointer improgyp-home-card-body" data-open-product="${safeIdent}">
                    <span class="brand-label">${escapeHtml(prod.marca || 'IMPROGYP')}</span>
                    <h4 class="text-slate-900 font-bold mb-1 text-base md:text-lg leading-tight line-clamp-2 min-h-[40px] flex items-center md:h-auto">${escapeHtml(prod.nombre || '')}</h4>
                    ${prod.categoria ? `<span class="block text-xs md:text-[13px] font-bold uppercase tracking-wide text-slate-400 mb-1.5 leading-tight">${escapeHtml(prod.categoria)}</span>` : ''}
                    ${codigoCard ? `<span class="sku-label self-start mb-2">${escapeHtml(codigoCard)}</span>` : ''}
                    <p class="hidden md:block text-base text-slate-500 mb-3 flex-grow leading-relaxed">${escapeHtml(descCorta)}</p>
                    ${precioHtml ? `<div class="flex justify-between items-end mt-auto mb-3"><div><p class="text-[11px] md:text-xs text-slate-400 font-bold uppercase mb-0.5">Precio</p><span class="text-lg md:text-xl font-black text-slate-800">${escapeHtml(precioHtml)}</span></div></div>` : ''}
                </div>
                <button type="button" class="btn-IMPROGYP w-full text-[15px] md:text-sm py-2.5 h-11 md:h-10 mt-auto improgyp-home-card-detail-btn" data-open-product="${safeIdent}">
                    <i class="fa-solid fa-eye"></i> <span class="ml-1">Ver detalle</span>
                </button>
            </article>
        </div>`;
    }

    async function hydrateHomeRankingSections() {
        if (!catalogoLanding.length) return;
        const secTend = document.querySelector('[data-home-ranking-section="tendencias"]');
        const secTop = document.querySelector('[data-home-ranking-section="mas_vendidos"]');
        if (!secTend && !secTop) return;

        const aplicarRanking = (data) => {
            if (!data || typeof data !== 'object') return;
            datosRankingLanding = {
                impulsados: Array.isArray(data.impulsados) ? data.impulsados : [],
                tendencias: Array.isArray(data.tendencias) ? data.tendencias : []
            };
            if (typeof window.improgypRankingGuardar === 'function') window.improgypRankingGuardar(datosRankingLanding);
        };
        const cachedRank = typeof window.improgypRankingLeer === 'function' ? window.improgypRankingLeer() : null;
        if (!cachedRank) {
            try {
                const rankUrl = (typeof improgypApiUrl === 'function' ? improgypApiUrl('api_ranking.php') : 'api_ranking.php') + '?v=' + Date.now();
                const res = await fetch(rankUrl);
                if (res.ok) aplicarRanking(await res.json());
            } catch (e) {
                /* mantener orden estático inicial si api_ranking no responde */
            }
        } else {
            aplicarRanking(cachedRank);
        }

        const ordenado = dedupCatalogoOrdenado();
        const porNombre = new Map();
        ordenado.forEach((p) => {
            if (p.nombre && !porNombre.has(p.nombre)) porNombre.set(p.nombre, p);
        });

        if (secTend) {
            const limite = Math.max(1, parseInt(secTend.getAttribute('data-limite') || '8', 10) || 8);
            const viewport = secTend.querySelector('.improgyp-carousel-viewport');
            if (viewport) {
                const trends = (datosRankingLanding.tendencias || [])
                    .filter((t) => t && t.nombre && Number(t.clics) > 0)
                    .sort((a, b) => Number(b.clics) - Number(a.clics));
                const elegidos = [];
                const usados = new Set();
                for (const row of trends) {
                    const prod = porNombre.get(row.nombre);
                    if (!prod) continue;
                    const key = (prod.codigo && String(prod.codigo).trim()) || prod.nombre;
                    if (usados.has(key)) continue;
                    usados.add(key);
                    const badge = (datosRankingLanding.impulsados || []).includes(prod.nombre) ? 'top' : 'tendencia';
                    elegidos.push({ prod, badge });
                    if (elegidos.length >= limite) break;
                }
                if (elegidos.length < limite) {
                    for (const prod of ordenado) {
                        const key = (prod.codigo && String(prod.codigo).trim()) || prod.nombre;
                        if (usados.has(key)) continue;
                        usados.add(key);
                        elegidos.push({ prod, badge: '' });
                        if (elegidos.length >= limite) break;
                    }
                }
                if (elegidos.length) {
                    viewport.innerHTML = elegidos.map((x) => renderHomeCardSlideHtml(x.prod, x.badge)).join('');
                }
            }
        }

        if (secTop) {
            const limite = Math.max(1, parseInt(secTop.getAttribute('data-limite') || '8', 10) || 8);
            const viewport = secTop.querySelector('.improgyp-carousel-viewport');
            if (viewport) {
                const impulsados = datosRankingLanding.impulsados || [];
                const elegidos = [];
                const usados = new Set();
                for (const nombre of impulsados) {
                    const prod = porNombre.get(nombre);
                    if (!prod) continue;
                    const key = (prod.codigo && String(prod.codigo).trim()) || prod.nombre;
                    if (usados.has(key)) continue;
                    usados.add(key);
                    elegidos.push({ prod, badge: 'top' });
                    if (elegidos.length >= limite) break;
                }
                if (elegidos.length) {
                    viewport.innerHTML = elegidos.map((x) => renderHomeCardSlideHtml(x.prod, x.badge)).join('');
                    secTop.classList.remove('hidden');
                } else {
                    viewport.innerHTML = '';
                    secTop.classList.add('hidden');
                }
            }
        }

        refreshCardWishlistButtons();
        if (typeof window.improgypRefreshCarousels === 'function') {
            window.improgypRefreshCarousels();
        }
    }

    function refreshCardWishlistButtons() {
        const wishlist = readJson(WISH_KEY);
        document.querySelectorAll('.improgyp-home-wishlist-btn').forEach((btn) => {
            const id = btn.dataset.wishlistId;
            const prod = findProduct(id);
            if (!prod) return;
            const en = wishlist.some((w) => wishlistMatchesProduct(w, prod));
            btn.classList.toggle('active', en);
            btn.innerHTML = en
                ? '<i class="fa-solid fa-heart"></i>'
                : '<i class="fa-regular fa-heart"></i>';
        });
    }

    function setModalPrice(text) {
        const block = document.getElementById('modal-price-block');
        const el = document.getElementById('modal-price');
        const n = (typeof improgypPrecioNumero === 'function') ? improgypPrecioNumero(text) : 0;
        const visible = (typeof improgypMostrarPrecios === 'function') && improgypMostrarPrecios() && n > 0;
        if (block) block.classList.toggle('hidden', !visible);
        if (el) el.textContent = visible ? formatModalPrice(text) : '';
    }

    window.cambiarPrecioModalLanding = function (precio, btn) {
        setModalPrice(precio);
        const wrap = document.getElementById('modal-presentations');
        if (!wrap) return;
        wrap.querySelectorAll('button').forEach((b) => {
            b.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
        });
        if (btn) {
            btn.className = 'px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors bg-[#1B263B] text-white border-[#1B263B]';
        }
    };

    window.toggleRelacionadosLanding = function () {
        const content = document.getElementById('modal-related-content');
        const icon = document.getElementById('icon-toggle-related');
        if (!content || !icon) return;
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
    };

    function buildRelatedHTML(prod) {
        const relacionados = (typeof window.improgypRelacionadosDivision === 'function')
            ? window.improgypRelacionadosDivision(catalogoLanding, prod, productIdent)
            : catalogoLanding
                .filter((p) => p.categoria === prod.categoria && productIdent(p) !== productIdent(prod))
                .sort(() => 0.5 - Math.random())
                .slice(0, 2);

        if (!relacionados.length) return '';

        const items = relacionados.map((r) => {
            const rIdentificador = productIdent(r).replace(/'/g, "\\'").replace(/"/g, '&quot;');
            const rImg = getAbsoluteImgUrl(r.imagen);
            return `
                <div class="group cursor-pointer" onclick="abrirModalProductoLanding('${rIdentificador}')">
                    <div class="aspect-square bg-slate-50 rounded-xl p-2 mb-2 border border-slate-100 group-hover:border-[#1B263B]/30 transition-all">
                        <img src="${rImg}" alt="" class="w-full h-full object-contain group-hover:scale-110 transition-transform" onerror="this.onerror=null; this.src='favicon-app.png?v=5';">
                    </div>
                    <p class="text-[12px] font-bold text-slate-800 line-clamp-2 leading-snug">${r.nombre}</p>
                </div>`;
        }).join('');

        return `
            <div class="mt-4 pt-4 border-t border-slate-100">
                <button type="button" id="btn-toggle-related" onclick="toggleRelacionadosLanding()" aria-expanded="false" class="w-full py-1 flex items-center justify-between gap-3 text-left text-[13px] font-bold text-[#1B263B] group">
                    <span>Complementa tu kit</span>
                    <i id="icon-toggle-related" class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform"></i>
                </button>
                <div id="modal-related-content" class="hidden mt-3 fade-in">
                    <div class="grid grid-cols-2 gap-3">${items}</div>
                </div>
            </div>`;
    }

    function updateModalWishlistBtn(prod) {
        const btn = document.getElementById('modal-btn-wishlist');
        if (!btn) return;
        const wishlist = readJson(WISH_KEY);
        const en = wishlist.some((w) => wishlistMatchesProduct(w, prod));
        const ident = productIdent(prod).replace(/'/g, "\\'").replace(/"/g, '&quot;');
        if (en) {
            btn.className = 'w-10 h-10 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-rose-500 bg-rose-50';
            btn.innerHTML = '<i class="fa-solid fa-heart"></i>';
        } else {
            btn.className = 'w-10 h-10 rounded-lg flex items-center justify-center text-lg transition-colors border border-slate-200 shadow-sm text-slate-400 bg-white hover:text-rose-400 hover:border-rose-200';
            btn.innerHTML = '<i class="fa-regular fa-heart"></i>';
        }
        btn.onclick = () => toggleWishlistLanding(ident);
    }

    function updateModalAddBtn(identificador) {
        const wrapper = document.getElementById('modal-btn-add-wrapper');
        if (!wrapper) return;
        const carrito = readJson(CART_KEY);
        const item = carrito.find((c) => cartMatchesIdent(c, identificador));
        const safe = identificador.replace(/'/g, "\\'").replace(/"/g, '&quot;');

        if (item) {
            wrapper.innerHTML = `<div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-1 h-10 w-full shadow-inner">
                <button type="button" onclick="improgypModificarCantidadLanding('${safe}', -1)" class="w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-rose-500 font-black text-base active:scale-95">-</button>
                <span class="font-black text-[14px] text-slate-800 flex-grow text-center select-none">${item.cantidad}</span>
                <button type="button" onclick="improgypModificarCantidadLanding('${safe}', 1)" class="w-8 h-full rounded-lg bg-white text-slate-500 shadow-sm hover:text-[#1B263B] font-black text-base active:scale-95">+</button>
            </div>`;
        } else {
            wrapper.innerHTML = `<button type="button" class="btn-IMPROGYP w-full px-4 h-10 text-[13px]" onclick="agregarAlCarritoLanding('${safe}')"><i class="fa-solid fa-cart-plus"></i> <span class="ml-1">Añadir</span></button>`;
        }
    }

    window.improgypModificarCantidadLanding = function (identificador, delta) {
        let carrito = readJson(CART_KEY);
        const idx = carrito.findIndex((c) => cartMatchesIdent(c, identificador));
        if (idx === -1) return;
        carrito[idx].cantidad += delta;
        if (carrito[idx].cantidad <= 0) carrito.splice(idx, 1);
        writeCart(carrito);
        updateModalAddBtn(identificador);
    };

    window.toggleWishlistLanding = function (identificador) {
        const prod = findProduct(identificador);
        if (!prod) return;
        let wishlist = readJson(WISH_KEY);
        const idx = wishlist.findIndex((w) => wishlistMatchesProduct(w, prod));
        if (idx > -1) {
            wishlist.splice(idx, 1);
        } else {
            wishlist.push({
                nombre: prod.nombre,
                codigo: prod.codigo || '',
                imagen: prod.imagen,
                categoria: prod.categoria,
                presentaciones: prod.presentaciones,
                precioNum: precioNumFromProd(prod),
            });
        }
        localStorage.setItem(WISH_KEY, JSON.stringify(wishlist));
        refreshCardWishlistButtons();
        if (currentIdent) {
            const p = findProduct(currentIdent);
            if (p) updateModalWishlistBtn(p);
        }
        if (typeof window.improgypHeaderRefreshWishlist === 'function') {
            window.improgypHeaderRefreshWishlist();
        }
    };

    window.seleccionarVarianteLanding = function (index) {
        modalVariantIndex = index;
        const prod = findProduct(currentIdent);
        if (!prod) return;
        pintarOpcionesModal(prod);
    };

    window.agregarAlCarritoLanding = function (identificador) {
        const prod = findProduct(identificador || currentIdent);
        if (!prod) return;
        const variantePedida = isProductVariable(prod)
            ? prod.variantes.find((v) => normalizeIdent(v.codigo) === normalizeIdent(identificador))
            : null;
        const variante = variantePedida || activeVariant(prod);
        const id = (variante && variante.codigo) ? String(variante.codigo).trim() : productIdent(prod);
        let carrito = readJson(CART_KEY);
        const idx = carrito.findIndex((c) => cartMatchesIdent(c, id));
        if (idx > -1) {
            carrito[idx].cantidad += 1;
        } else {
            const precioVar = variante ? parsePrecio({ precio: variante.precio }) : 'Consultar';
            const precioNum = precioVar !== 'Consultar'
                ? (parseFloat(String(precioVar).replace(/[^0-9.]/g, '')) || 0)
                : precioNumFromProd(prod);
            carrito.push({
                nombre: (variante && variante.etiqueta) ? `${prod.nombre} — ${variante.etiqueta}` : prod.nombre,
                codigo: (variante && variante.codigo) ? variante.codigo : (prod.codigo || ''),
                imagen: (variante && variante.imagen) ? variante.imagen : prod.imagen,
                precioNum: precioNum,
                cantidad: 1,
            });
        }
        writeCart(carrito);
        const badge = document.getElementById('cart-badge');
        if (badge && badge.parentElement) {
            badge.parentElement.classList.add('scale-110', 'border-slate-900');
            setTimeout(() => badge.parentElement.classList.remove('scale-110', 'border-slate-900'), 200);
        }
        if (navigator.vibrate) navigator.vibrate(50);
        updateModalAddBtn(id);
        if (prod.nombre && typeof showToastNotification === 'function') {
            showToastNotification(prod.nombre, 'cart');
        }
    };

    function setupModalShare(prod, shopUrl) {
        const btnShare = document.getElementById('modal-btn-share');
        if (!btnShare) return;
        const fullShopUrl = window.location.origin + getBaseUrl().replace(/\/?$/, '/') + shopUrl;
        btnShare.onclick = () => {
            const data = {
                title: `${prod.nombre} | IMPROGYP`,
                text: `¡Mira esta herramienta en IMPROGYP: ${prod.nombre}!`,
                url: fullShopUrl,
            };
            if (navigator.share) {
                navigator.share(data).catch(() => {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(fullShopUrl);
            }
        };
    }

    window.abrirModalProductoLanding = async function (identificador) {
        await loadCatalogo();
        const prod = findProduct(identificador);
        if (!prod) {
            window.location.href = (typeof improgypTiendaUrl === 'function' ? improgypTiendaUrl('?p=' + encodeURIComponent(identificador)) : 'productos.php?p=' + encodeURIComponent(identificador));
            return;
        }

        const shopUrl = buildProductosShopUrl(prod);
        currentIdent = productIdent(prod);
        if (isProductVariable(prod)) {
            const vi = prod.variantes.findIndex((v) => normalizeIdent(v.codigo) === normalizeIdent(identificador));
            modalVariantIndex = vi >= 0 ? vi : 0;
        } else {
            modalVariantIndex = 0;
        }
        if (typeof window.improgypTrackEvent === 'function') {
            window.improgypTrackEvent('Ver Producto', prod.nombre, prod.categoria || 'General');
        }
        const modal = document.getElementById('product-modal');
        if (!modal) return;

        document.getElementById('modal-title').textContent = prod.nombre;
        const catEl = document.getElementById('modal-cat');
        if (catEl) {
            catEl.textContent = prod.categoria || '';
            catEl.classList.toggle('hidden', !prod.categoria);
        }
        document.getElementById('modal-marca-label').textContent = prod.marca || 'IMPROGYP';
        const modalBadgeEl = document.getElementById('modal-ranking-badge');
        if (modalBadgeEl) {
            const badgeHtml = modalBadgeHtml(getRankingBadgeType(prod));
            modalBadgeEl.innerHTML = badgeHtml;
            modalBadgeEl.classList.toggle('hidden', !badgeHtml);
        }

        const descEl = document.getElementById('modal-desc');
        if (descEl) {
            descEl.textContent = prod.desc_larga ? prod.desc_larga : 'Sin descripción adicional.';
        }

        pintarOpcionesModal(prod);

        const shopBtn = document.getElementById('modal-btn-shop');
        if (shopBtn) {
            shopBtn.href = shopUrl;
        }

        setupModalShare(prod, shopUrl);
        updateModalWishlistBtn(prod);
        updateModalAddBtn(cartIdentFor(prod));

        const relatedContainer = document.getElementById('modal-related-container');
        if (relatedContainer) {
            relatedContainer.innerHTML = buildRelatedHTML(prod);
        }

        if (!history.state || !history.state.modal) {
            history.pushState({ modal: true, productName: currentIdent }, '');
        }

        modal.classList.remove('hidden');
        void modal.offsetWidth;
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };

    window.cerrarModalProductoLanding = function (e, fromPopState) {
        if (e && e.target && e.target.id !== 'product-modal') {
            const closeBtn = e.target.closest('button[aria-label="Cerrar"]');
            if (!closeBtn && e.target.innerHTML !== '×' && e.target.innerHTML !== '&times;') {
                return;
            }
        }
        if (!fromPopState && history.state && history.state.modal) {
            history.back();
            return;
        }
        const modal = document.getElementById('product-modal');
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }, 300);
        currentIdent = null;
        modalVariantIndex = 0;
    };

    function pintarOpcionesModal(prod) {
        const label = document.getElementById('modal-options-label');
        const skuEl = document.getElementById('modal-sku-label');
        const imgEl = document.getElementById('modal-img');
        let presHTML = '';
        let precioInicial = 'Consultar';
        let imagen = prod.imagen;
        let codigo = prod.codigo || '';

        if (isProductVariable(prod)) {
            if (label) label.textContent = 'Medidas disponibles';
            const variante = activeVariant(prod);
            prod.variantes.forEach((v, index) => {
                const activeClass = index === modalVariantIndex
                    ? 'bg-[#1B263B] text-white border-[#1B263B]'
                    : 'bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
                presHTML += `<button type="button" class="px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors ${activeClass}" onclick="seleccionarVarianteLanding(${index})">${escapeHtml(v.etiqueta || v.codigo || '')}</button>`;
            });
            if (variante) {
                precioInicial = parsePrecio({ precio: variante.precio });
                if (variante.imagen) imagen = variante.imagen;
                codigo = variante.codigo || '';
            }
        } else if (prod.presentaciones && prod.presentaciones.length) {
            if (label) label.textContent = 'Presentaciones disponibles';
            prod.presentaciones.forEach((pres, index) => {
                const precioLimpio = parsePrecio(pres);
                if (index === 0) precioInicial = precioLimpio;
                const activeClass = index === 0
                    ? 'bg-[#1B263B] text-white border-[#1B263B]'
                    : 'bg-white text-slate-500 border-slate-200 hover:border-[#1B263B] hover:text-[#1B263B]';
                const safePrecio = precioLimpio.replace(/'/g, "\\'");
                presHTML += `<button type="button" class="px-3 py-1.5 border rounded-lg text-[11px] font-bold transition-colors ${activeClass}" onclick="cambiarPrecioModalLanding('${safePrecio}', this)">${escapeHtml(pres.opcion)}</button>`;
            });
        } else {
            if (label) label.textContent = 'Presentaciones disponibles';
            presHTML = '<span class="text-[11px] text-slate-400 italic">Presentación única</span>';
        }

        const presEl = document.getElementById('modal-presentations');
        if (presEl) presEl.innerHTML = presHTML;
        if (skuEl) {
            if (codigo) {
                skuEl.textContent = 'REF: ' + codigo;
                skuEl.classList.remove('hidden');
            } else {
                skuEl.textContent = '';
                skuEl.classList.add('hidden');
            }
        }
        if (imgEl) imgEl.src = getAbsoluteImgUrl(imagen);
        setModalPrice(precioInicial);
        updateModalAddBtn(cartIdentFor(prod));
    }

    window.abrirModalProducto = window.abrirModalProductoLanding;
    window.cerrarModalProducto = window.cerrarModalProductoLanding;
    window.toggleRelacionados = window.toggleRelacionadosLanding;

    function bindHomeProductCards() {
        document.body.addEventListener('click', (e) => {
            const wishBtn = e.target.closest('.improgyp-home-wishlist-btn');
            if (wishBtn) return;

            const openEl = e.target.closest('[data-open-product]');
            if (!openEl) return;
            const id = openEl.getAttribute('data-open-product');
            if (!id) return;
            e.preventDefault();
            abrirModalProductoLanding(id);
        });
    }

    window.addEventListener('popstate', (e) => {
        if (!e.state || !e.state.modal) {
            cerrarModalProductoLanding(null, true);
        } else if (e.state.productName) {
            abrirModalProductoLanding(e.state.productName);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') cerrarModalProductoLanding();
    });

    document.addEventListener('DOMContentLoaded', async () => {
        bindHomeProductCards();
        const cfgP = typeof window.improgypCargarConfigCheckout === 'function'
            ? window.improgypCargarConfigCheckout()
            : Promise.resolve(null);
        await loadCatalogo();
        hydrateHomeRankingSections();
        cfgP.catch(() => {});
        const openId = window.IMPROGYP_OPEN_PRODUCT;
        if (openId) {
            setTimeout(() => abrirModalProductoLanding(openId), 300);
        }
    });
})();
