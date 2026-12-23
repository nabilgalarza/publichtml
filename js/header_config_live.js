/**
 * Megamenú y enlaces del header leen config_header.json del panel
 * (Hostinger, vía el worker) sin un deploy nuevo.
 */
(function () {
    function iconClass(raw) {
        const value = String(raw || '').trim().toLowerCase();
        return /^fa-[a-z0-9-]+$/.test(value) ? value : 'fa-tag';
    }

    function colorClass(raw) {
        const value = String(raw || '').trim();
        return /^text-[a-z0-9[\]#%_-]+$/i.test(value) ? value : 'text-slate-400';
    }

    function slug(title, idx) {
        const value = String(title || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
        return value || ('division_' + idx);
    }

    function linkOf(item) {
        if (typeof item === 'string') {
            return { name: item, linkType: 'category', linkValue: item };
        }
        if (!item || typeof item !== 'object') {
            return { name: 'Enlace', linkType: 'category', linkValue: '' };
        }
        return {
            name: String(item.name || 'Enlace'),
            linkType: item.linkType === 'search' ? 'search' : 'category',
            linkValue: String(item.linkValue || item.name || ''),
        };
    }

    function enlaceVisible(link) {
        return String(link && link.name || '').trim().toLowerCase() !== 'nuevo enlace';
    }

    function normalizeDivisions(raw) {
        if (!Array.isArray(raw) || !raw.length) return null;
        const out = [];
        raw.forEach((div, idx) => {
            if (!div || typeof div !== 'object') return;
            const title = String(div.title || 'División').trim() || 'División';
            let id = String(div.id || '').trim();
            if (!/^[a-z0-9_-]+$/i.test(id)) id = slug(title, idx);
            const left = Array.isArray(div.linksLeft) ? div.linksLeft : (Array.isArray(div.catsLeft) ? div.catsLeft : []);
            const right = Array.isArray(div.linksRight) ? div.linksRight : (Array.isArray(div.catsRight) ? div.catsRight : []);
            out.push({
                id: id,
                title: title,
                icon: iconClass(div.icon),
                iconColor: colorClass(div.iconColor),
                titleLeft: div.titleLeft == null ? '' : String(div.titleLeft),
                titleRight: div.titleRight == null ? '' : String(div.titleRight),
                linksLeft: left.map(linkOf).filter(enlaceVisible),
                linksRight: right.map(linkOf).filter(enlaceVisible),
            });
        });
        return out.length ? out : null;
    }

    function navIcon(text) {
        const t = String(text || '').toLowerCase();
        if (t.includes('inicio')) return 'fa-house';
        if (t.includes('nosotros')) return 'fa-circle-info';
        if (t.includes('servicios')) return 'fa-handshake-angle';
        if (t.includes('blog')) return 'fa-newspaper';
        if (t.includes('contacto')) return 'fa-envelope';
        return 'fa-link';
    }

    function publicHref(path) {
        path = String(path || '').trim();
        if (!path || /^(https?:)?\/\//i.test(path) || path.startsWith('mailto:') || path.startsWith('#')) {
            return path || '#';
        }
        const estatico = typeof window.improgypSitioEstatico === 'function' && window.improgypSitioEstatico();
        const hashAt = path.indexOf('#');
        const hash = hashAt >= 0 ? path.slice(hashAt) : '';
        const beforeHash = hashAt >= 0 ? path.slice(0, hashAt) : path;
        const queryAt = beforeHash.indexOf('?');
        const query = queryAt >= 0 ? beforeHash.slice(queryAt) : '';
        const file = (queryAt >= 0 ? beforeHash.slice(0, queryAt) : beforeHash).replace(/^\//, '');
        const base = file.toLowerCase();
        const apiPrefixes = ['b2b', 'calculadoraprovind', 'blog.php', 'dashboard.php', 'api_'];
        if (apiPrefixes.some((prefix) => base === prefix || base.startsWith(prefix))) {
            return typeof window.improgypApiUrl === 'function' ? window.improgypApiUrl(path) : path;
        }
        if (estatico && (base === 'index.php' || base === 'index.html' || base === '')) {
            return 'index.html' + query + hash;
        }
        if (estatico && (base === 'productos.php' || base === 'productos.html')) {
            return 'productos.html' + query + hash;
        }
        return path;
    }

    function skipNav(text) {
        const t = String(text || '').toLowerCase();
        return ['producto', 'productos', 'catálogo', 'catalogo', 'catalog'].some((needle) => t.includes(needle));
    }

    function node(tag, attrs, children) {
        const el = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([key, value]) => {
            if (key === 'class') el.className = value;
            else if (key === 'text') el.textContent = value;
            else el.setAttribute(key, value);
        });
        (children || []).forEach((child) => {
            if (child) el.appendChild(child);
        });
        return el;
    }

    function accordionItem(div) {
        const icon = node('i', { class: 'fa-solid ' + div.icon + ' text-[15px] ' + div.iconColor + ' shrink-0' });
        const label = node('span', { class: 'truncate', text: div.title });
        const left = node('span', { class: 'flex items-center gap-2.5 min-w-0' }, [icon, label]);
        const open = node('button', { type: 'button', class: 'mega-acc-open' }, [left]);
        open.addEventListener('click', (event) => {
            if (typeof window.activarDivision === 'function') window.activarDivision(div.id, event);
            else if (typeof window.toggleMegaAccordion === 'function') window.toggleMegaAccordion(div.id, event);
        });
        const chevron = node('i', { class: 'fa-solid fa-chevron-right mega-acc-chevron shrink-0', 'aria-hidden': 'true' });
        const toggle = node('button', {
            type: 'button',
            class: 'mega-acc-chevron-btn',
            'aria-expanded': 'false',
            'aria-controls': 'mega-panel-' + div.id,
            'aria-label': 'Ver categorías de ' + div.title,
        }, [chevron]);
        toggle.addEventListener('click', (event) => {
            if (typeof window.toggleMegaAccordion === 'function') window.toggleMegaAccordion(div.id, event);
        });
        const button = node('div', {
            class: 'mega-accordion-trigger text-sm font-black text-slate-600 uppercase tracking-wide',
            id: 'mega-acc-trigger-' + div.id,
        }, [open, toggle]);
        const inner = node('div', { class: 'mega-accordion-panel-inner', 'data-panel-content': div.id });
        const panel = node('div', {
            class: 'mega-accordion-panel',
            id: 'mega-panel-' + div.id,
            role: 'region',
            'aria-labelledby': 'mega-acc-trigger-' + div.id,
        }, [inner]);
        return node('div', { class: 'mega-accordion-item', 'data-division-id': div.id }, [button, panel]);
    }

    function sidebarButton(div, active) {
        const icon = node('i', { class: 'fa-solid ' + div.icon + ' text-[15px] ' + div.iconColor });
        const label = node('span', { class: 'flex items-center gap-2.5' }, [icon]);
        label.appendChild(document.createTextNode(' ' + div.title));
        const chevron = node('i', { class: 'fa-solid fa-chevron-right text-[8px] opacity-60' });
        const button = node('button', {
            type: 'button',
            class: 'sidebar-tab w-full text-left px-4 py-3 md:py-3.5 rounded-xl text-sm font-black text-slate-500 flex items-center justify-between sidebar-tab-btn hybrid-tab' + (active ? ' active' : ''),
            id: 'tab-' + div.id,
        }, [label, chevron]);
        button.addEventListener('mouseover', () => {
            if (typeof window.showCategoryContent === 'function') window.showCategoryContent(div.id);
        });
        button.addEventListener('click', (event) => {
            if (typeof window.activarDivision === 'function') window.activarDivision(div.id, event);
            else if (typeof window.showCategoryContent === 'function') window.showCategoryContent(div.id);
        });
        return button;
    }

    function normId(value) {
        return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
    }

    function marcarDivisionesListas() {
        window.improgypDivisionesListas = true;
        window.dispatchEvent(new CustomEvent('improgyp:divisiones'));
    }

    function rebuildDivisions(divisions) {
        const map = window.categoryDivisionMap;
        if (!map) return;
        const previos = {};
        Object.keys(map).forEach((key) => {
            previos[key] = String((map[key] && map[key].title) || '');
            delete map[key];
        });
        divisions.forEach((div) => {
            map[div.id] = {
                title: div.title,
                icon: div.icon,
                titleLeft: div.titleLeft,
                titleRight: div.titleRight,
                linksLeft: div.linksLeft,
                linksRight: div.linksRight,
            };
        });
        const alias = {};
        Object.keys(previos).forEach((oldId) => {
            if (Object.prototype.hasOwnProperty.call(map, oldId)) return;
            const titulo = normId(previos[oldId]);
            const match = Object.keys(map).find((id) => normId(map[id].title) === titulo || normId(id) === normId(oldId));
            if (match) alias[oldId] = match;
        });
        Object.keys(map).forEach((id) => {
            const titulo = normId(map[id].title);
            if (titulo && titulo !== normId(id)) alias[titulo] = id;
        });
        window.improgypAliasDivision = alias;
        window.megamenuFirstId = divisions[0].id;

        const accordion = document.querySelector('.mega-accordion-mobile');
        if (accordion) {
            accordion.querySelectorAll('.mega-accordion-item').forEach((el) => el.remove());
            divisions.forEach((div) => accordion.appendChild(accordionItem(div)));
        }
        const sidebar = document.querySelector('.mega-sidebar-desktop');
        if (sidebar) {
            sidebar.querySelectorAll('.sidebar-tab-btn').forEach((el) => el.remove());
            divisions.forEach((div, index) => sidebar.appendChild(sidebarButton(div, index === 0)));
        }
        marcarDivisionesListas();
    }

    function rebuildNav(menu) {
        const nav = document.querySelector('.mega-site-nav-grid');
        if (!nav || !Array.isArray(menu)) return;
        const items = menu.filter((item) => item && String(item.text || '').trim() && !skipNav(item.text));
        nav.replaceChildren();
        const page = (location.pathname.split('/').pop() || 'index.html').toLowerCase();
        items.forEach((item) => {
            const text = String(item.text).trim();
            const href = publicHref(String(item.link || '#'));
            const file = href.split('#')[0].split('?')[0].split('/').pop().toLowerCase();
            let active = file !== '' && page === file;
            if ((page === 'index.html' || page === 'index.php' || page === '') && !text.toLowerCase().includes('inicio')) {
                active = false;
            }
            const icon = node('i', { class: 'fa-solid ' + navIcon(text) + ' text-[11px]' });
            const link = node('a', {
                href: href,
                class: 'inline-flex items-center gap-1.5 text-[12px] font-black uppercase tracking-wider transition-colors max-md:py-1 ' + (active ? 'text-[#0E75AE]' : 'text-slate-500 hover:text-[#1B263B]'),
            }, [icon]);
            link.appendChild(document.createTextNode(' ' + text));
            nav.appendChild(link);
        });
    }

    fetch('config_header.json?v=' + Date.now(), { cache: 'no-store' })
        .then((res) => (res.ok ? res.json() : null))
        .then((cfg) => {
            if (!cfg || typeof cfg !== 'object') {
                marcarDivisionesListas();
                return;
            }
            if (cfg.megamenu_layout === 'columnas') {
                marcarDivisionesListas();
            } else {
                const divisions = normalizeDivisions(cfg.megamenu);
                if (divisions) rebuildDivisions(divisions);
                else marcarDivisionesListas();
            }
            if (Array.isArray(cfg.nivel3_menu)) rebuildNav(cfg.nivel3_menu);
        })
        .catch(() => { marcarDivisionesListas(); });
})();
