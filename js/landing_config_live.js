/**
 * La portada exportada lee config_landing.json del panel (Hostinger, vía el worker)
 * y aplica títulos, visibilidad, límites y vitrina sin un deploy nuevo.
 */
(function () {
    const CONTROLADOS = new Set([
        'slider', 'categorias', 'tendencias', 'mas_vendidos', 'cta',
        'nosotros', 'blog', 'logos', 'locales'
    ]);

    function domReady() {
        if (document.readyState !== 'loading') return Promise.resolve();
        return new Promise((resolve) => document.addEventListener('DOMContentLoaded', resolve, { once: true }));
    }

    function show(el, on) {
        if (el) el.hidden = !on;
    }

    function setText(el, value) {
        if (el) el.textContent = value == null ? '' : String(value);
    }

    function setMultiline(el, value) {
        if (!el) return;
        el.replaceChildren();
        String(value || '').split('\n').forEach((line, i) => {
            if (i) el.appendChild(document.createElement('br'));
            el.appendChild(document.createTextNode(line));
        });
    }

    function assetUrl(path) {
        path = String(path || '').trim();
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        if (typeof window.improgypAssetUrl === 'function') return window.improgypAssetUrl(path);
        return path.replace(/^\.\//, '').replace(/^\//, '');
    }

    function iconClass(raw) {
        let value = String(raw || '').trim().toLowerCase().replace(/^fa-solid\s+/, '').replace(/^fas\s+/, '');
        if (!value) return 'fa-tag';
        if (!/^fa-[a-z0-9-]+$/.test(value)) {
            value = /^[a-z0-9-]+$/.test(value) ? 'fa-' + value : 'fa-tag';
        }
        return value;
    }

    function tipoDe(sec) {
        const tipo = sec && sec.tipo;
        return tipo === 'destacados' ? 'mas_vendidos' : (tipo || '');
    }

    function applyTitles(root, sec) {
        const normal = String(sec.titulo_normal || sec.titulo || '').trim();
        const resalt = String(sec.titulo_resaltado || '').trim();
        const sub = String(sec.subtitulo || '').trim();
        const nEl = root.querySelector('[data-landing-title="normal"]');
        const rEl = root.querySelector('[data-landing-title="resalt"]');
        const sEl = root.querySelector('[data-landing-title="sub"]');
        if (nEl) setText(nEl, normal);
        if (rEl) {
            setText(rEl, resalt);
            show(rEl, resalt !== '');
        }
        if (sEl) {
            setText(sEl, sub);
            show(sEl, sub !== '');
        }
        const box = root.querySelector('[data-landing-heading]');
        if (box) show(box, normal !== '' || resalt !== '' || sub !== '');
        return { normal, resalt, sub };
    }

    function applyHero(hero) {
        const block = document.querySelector('[data-landing-block="hero"]');
        if (!block) return;
        show(block, hero.activo !== false);
        applyTitles(block, hero);
        const badgeText = String(hero.badge || '').trim();
        setText(block.querySelector('[data-landing-field="badge-text"]'), badgeText);
        show(block.querySelector('[data-landing-field="badge"]'), badgeText !== '');
        if (hero.cta_tienda) setText(block.querySelector('[data-landing-field="cta_tienda"]'), hero.cta_tienda);
        if (hero.cta_b2b) setText(block.querySelector('[data-landing-field="cta_b2b"]'), hero.cta_b2b);
        const url = assetUrl(hero.imagen || '');
        const img = block.querySelector('[data-landing-field="imagen"]');
        if (img && url) img.src = url;
        show(block.querySelector('[data-landing-field="imagen-wrap"]'), url !== '');
    }

    function tiendaQuery(query) {
        return typeof window.improgypTiendaUrl === 'function' ? window.improgypTiendaUrl(query) : ('productos.php' + query);
    }

    function makeDivisionTile(div) {
        const link = document.createElement('a');
        link.href = tiendaQuery('?div=' + encodeURIComponent(div.id));
        link.className = 'glass-card-landing cat-tile group';
        link.dataset.cat = div.id;
        link.dataset.count = String(div.count);
        const icon = document.createElement('i');
        icon.className = 'fa-solid ' + iconClass(div.icon) + ' group-hover:scale-110 transition-transform';
        icon.dataset.landingCat = 'icon';
        const nombre = document.createElement('span');
        nombre.className = 'text-[14px] md:text-[15px] font-black text-slate-800 leading-tight line-clamp-2';
        nombre.dataset.landingCat = 'nombre';
        nombre.textContent = div.title;
        const meta = document.createElement('span');
        meta.className = 'text-xs md:text-[13px] font-bold text-slate-400 mt-1';
        meta.dataset.landingCat = 'count';
        meta.textContent = div.count + ' productos';
        link.append(icon, nombre, meta);
        return link;
    }

    function divisionesConConteo(megamenu, catalogo) {
        const counts = {};
        (Array.isArray(catalogo) ? catalogo : []).forEach((prod) => {
            const cat = String(prod && prod.categoria || '').trim();
            if (!cat) return;
            counts[cat] = (counts[cat] || 0) + 1;
        });
        return (Array.isArray(megamenu) ? megamenu : []).map((div) => {
            if (!div || typeof div !== 'object') return null;
            const title = String(div.title || '').trim();
            const id = String(div.id || '').trim();
            if (!title || !id) return null;
            const links = [].concat(div.linksLeft || [], div.linksRight || []);
            const vistas = new Set();
            let total = 0;
            links.forEach((item) => {
                const link = typeof item === 'string' ? { linkType: 'category', linkValue: item } : item;
                if (!link || link.linkType === 'search') return;
                if (String(link.name || '').trim().toLowerCase() === 'nuevo enlace') return;
                const cat = String(link.linkValue || link.name || '').trim();
                if (!cat || vistas.has(cat)) return;
                vistas.add(cat);
                total += counts[cat] || 0;
            });
            return { id: id, title: title, icon: div.icon || 'fa-tag', count: total };
        }).filter(Boolean);
    }

    function applyCats(block, sec, catalogo) {
        const grid = block.querySelector('[data-landing-cats]');
        if (!grid) return;
        const pintar = (divisiones) => {
            if (!divisiones.length) return;
            grid.replaceChildren();
            divisiones.forEach((div) => grid.appendChild(makeDivisionTile(div)));
        };
        const headerUrl = (typeof window.improgypApiUrl === 'function' ? window.improgypApiUrl('config_header.json') : 'config_header.json');
        fetch(headerUrl + (headerUrl.indexOf('?') >= 0 ? '&' : '?') + 'v=' + Date.now(), { cache: 'no-store' })
            .then((res) => (res.ok ? res.json() : null))
            .then((cfg) => {
                const layout = cfg && cfg.megamenu_layout === 'columnas';
                const mapa = window.categoryDivisionMap || null;
                const desdeMapa = layout && mapa
                    ? Object.keys(mapa).map((id) => Object.assign({ id: id }, mapa[id]))
                    : null;
                pintar(divisionesConConteo(desdeMapa || (cfg && cfg.megamenu), catalogo));
            })
            .catch(() => {});
    }

    function fillSlide(article, slide, index) {
        article.hidden = false;
        article.dataset.slide = String(index);
        const etiqueta = String(slide.etiqueta || '').trim();
        const sub = String(slide.subtitulo || '').trim();
        const etq = article.querySelector('[data-landing-slide="etiqueta"]');
        const subEl = article.querySelector('[data-landing-slide="subtitulo"]');
        setText(etq, etiqueta);
        show(etq, etiqueta !== '');
        setText(article.querySelector('[data-landing-slide="titulo"]'), slide.titulo || '');
        setText(subEl, sub);
        show(subEl, sub !== '');
        const cta = article.querySelector('[data-landing-slide="cta"]');
        if (cta && slide.cta_url) cta.setAttribute('href', slide.cta_url);
        setText(article.querySelector('[data-landing-slide="cta-texto"]'), slide.cta_texto || 'Ver más');
        const img = article.querySelector('[data-landing-slide="imagen"]');
        const url = assetUrl(slide.imagen || '');
        if (img) {
            if (url) img.src = url;
            img.hidden = url === '';
        }
    }

    function applySlider(block, sec) {
        const slides = (Array.isArray(sec.slides) ? sec.slides : []).filter((slide) => String(slide && slide.titulo || '').trim() !== '');
        const track = block.querySelector('.landing-slider-track');
        if (!track || !slides.length) return;
        let articles = [...track.querySelectorAll('.landing-slide')];
        const proto = articles[0];
        if (!proto) return;
        while (articles.length < slides.length) {
            const clone = proto.cloneNode(true);
            track.appendChild(clone);
            articles.push(clone);
        }
        articles.forEach((article, i) => {
            if (!slides[i]) {
                article.hidden = true;
                return;
            }
            fillSlide(article, slides[i], i);
        });
        const dots = block.querySelector('#slider-dots');
        if (dots) {
            dots.replaceChildren();
            slides.forEach((_, i) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'w-2 h-2 rounded-full bg-white/40 hover:bg-white transition-all slider-dot' + (i === 0 ? ' !w-6 !bg-white' : '');
                button.dataset.goto = String(i);
                button.setAttribute('aria-label', 'Slide ' + (i + 1));
                button.setAttribute('aria-current', i === 0 ? 'true' : 'false');
                dots.appendChild(button);
            });
        }
        const multi = slides.length > 1;
        block.querySelectorAll('.landing-slider-nav, #slider-dots-wrap').forEach((el) => {
            el.hidden = !multi;
        });
        const shell = block.querySelector('#landing-slider');
        if (shell) {
            shell.dataset.autoplay = sec.autoplay === false ? '0' : '1';
            shell.dataset.interval = String(Math.max(3000, parseInt(sec.intervalo_ms, 10) || 6000));
        }
        window.dispatchEvent(new CustomEvent('improgyp-slider-refresh'));
    }

    function applyCta(block, sec) {
        const link = block.querySelector('[data-landing-field="url"]');
        if (link && sec.cta_url) link.setAttribute('href', sec.cta_url);
        setText(block.querySelector('[data-landing-field="etiqueta"]'), sec.etiqueta || '');
        setText(block.querySelector('[data-landing-field="titulo"]'), sec.titulo || '');
        const sub = String(sec.subtitulo || '').trim();
        const subEl = block.querySelector('[data-landing-field="subtitulo"]');
        setText(subEl, sub);
        show(subEl, sub !== '');
        setText(block.querySelector('[data-landing-field="cta_texto"]'), sec.cta_texto || '');
        const url = assetUrl(sec.imagen || '');
        const img = block.querySelector('[data-landing-field="imagen"]');
        if (img && url) img.src = url;
        show(block.querySelector('[data-landing-field="imagen-wrap"]'), url !== '');
        if (link) {
            link.classList.toggle('rompetrafico-has-image', url !== '');
            link.classList.toggle('rompetrafico-text-only', url === '');
        }
    }

    function applyNosotros(block, sec) {
        const eyebrow = String(sec.eyebrow || '').trim();
        const eyebrowEl = block.querySelector('[data-landing-field="eyebrow"]');
        setText(eyebrowEl, eyebrow);
        show(eyebrowEl, eyebrow !== '');
        const titles = applyTitles(block, sec);
        show(block.querySelector('h2'), titles.normal !== '' || titles.resalt !== '');
        const texto = String(sec.texto || '').trim();
        const textoEl = block.querySelector('[data-landing-field="texto"]');
        setMultiline(textoEl, sec.texto || '');
        show(textoEl, texto !== '');
        [['1', 'stat1_valor', 'stat1_etiqueta'], ['2', 'stat2_valor', 'stat2_etiqueta']].forEach(([n, valorKey, etiquetaKey]) => {
            const valor = String(sec[valorKey] || '').trim();
            const etiqueta = String(sec[etiquetaKey] || '').trim();
            setText(block.querySelector('[data-landing-field="' + valorKey + '"]'), valor);
            setText(block.querySelector('[data-landing-field="' + etiquetaKey + '"]'), etiqueta);
            show(block.querySelector('[data-landing-stat="' + n + '"]'), valor !== '' && etiqueta !== '');
        });
        const alguna = block.querySelector('[data-landing-stat="1"]:not([hidden]), [data-landing-stat="2"]:not([hidden])');
        show(block.querySelector('[data-landing-stats]'), !!alguna);
        const url = assetUrl(sec.imagen || '');
        const img = block.querySelector('[data-landing-field="imagen"]');
        if (img && url) img.src = url;
        show(block.querySelector('[data-landing-field="imagen-wrap"]'), url !== '');
    }

    function applyLogos(block, sec) {
        const limite = Math.max(4, Math.min(20, parseInt(sec.limite, 10) || 10));
        block.querySelectorAll('.marcas-marquee-group').forEach((group) => {
            group.querySelectorAll('.marcas-marquee-item').forEach((item, i) => {
                item.hidden = i >= limite;
            });
        });
    }

    function applyLimite(block, sec) {
        const lim = Math.max(4, Math.min(12, parseInt(sec.limite, 10) || 8));
        const target = block.querySelector('[data-home-ranking-section]') || block;
        target.setAttribute('data-limite', String(lim));
    }

    function apply(cfg, catalogo) {
        applyHero(cfg.hero || {});
        const host = document.getElementById('landing-blocks');
        if (!host || !Array.isArray(cfg.secciones)) return;
        const presentes = new Set();
        cfg.secciones.forEach((sec) => {
            const tipo = tipoDe(sec);
            if (!tipo) return;
            presentes.add(tipo);
            const block = host.querySelector('[data-landing-block="' + CSS.escape(tipo) + '"]');
            if (!block) return;
            show(block, sec.activo !== false);
            if (tipo === 'slider') applySlider(block, sec);
            else if (tipo === 'categorias') {
                applyTitles(block, sec);
                applyCats(block, sec, catalogo);
            } else if (tipo === 'tendencias' || tipo === 'mas_vendidos') {
                applyTitles(block, sec);
                applyLimite(block, sec);
            } else if (tipo === 'cta') applyCta(block, sec);
            else if (tipo === 'nosotros') applyNosotros(block, sec);
            else if (tipo === 'logos') {
                applyTitles(block, sec);
                applyLogos(block, sec);
            } else applyTitles(block, sec);
            host.appendChild(block);
        });
        host.querySelectorAll('[data-landing-block]').forEach((block) => {
            const tipo = block.getAttribute('data-landing-block');
            if (CONTROLADOS.has(tipo) && !presentes.has(tipo)) show(block, false);
        });
    }

    window.IMPROGYP_LANDING_LIVE = (async () => {
        let cfg = null;
        const cached = typeof window.improgypCatalogoLeer === 'function' ? window.improgypCatalogoLeer() : null;
        let catalogo = Array.isArray(cached) ? cached : [];
        const desdeCache = catalogo.length > 0;
        try {
            const pedidos = [
                fetch('config_landing.json?v=' + Date.now(), { cache: 'no-store' }),
            ];
            if (!desdeCache) pedidos.push(fetch('catalogo.json?v=' + Date.now(), { cache: 'no-store' }));
            const respuestas = await Promise.all(pedidos);
            const res = respuestas[0];
            const catRes = respuestas[1];
            if (res.ok) {
                const data = await res.json();
                if (data && Array.isArray(data.secciones)) cfg = data;
            }
            if (catRes && catRes.ok) {
                const data = await catRes.json();
                if (Array.isArray(data)) {
                    catalogo = data;
                    if (typeof window.improgypCatalogoGuardar === 'function') window.improgypCatalogoGuardar(data);
                }
            }
        } catch (e) {
            cfg = cfg || null;
        }
        if (desdeCache) {
            fetch('catalogo.json?v=' + Date.now(), { cache: 'no-store' })
                .then((r) => (r.ok ? r.json() : null))
                .then((data) => {
                    if (Array.isArray(data) && typeof window.improgypCatalogoGuardar === 'function') window.improgypCatalogoGuardar(data);
                })
                .catch(() => {});
        }
        await domReady();
        if (cfg) apply(cfg, catalogo);
        return cfg;
    })();
})();
