/**
 * Pie de página: redes (config_footer.json), enlaces de sitio (config_header.json)
 * y contacto de la matriz (locales.json) leídos del panel.
 */
(function () {
    const BRANDS = new Set([
        'fa-whatsapp', 'fa-instagram', 'fa-facebook', 'fa-facebook-f', 'fa-tiktok',
        'fa-youtube', 'fa-linkedin', 'fa-x-twitter', 'fa-telegram', 'fa-pinterest',
        'fa-threads', 'fa-snapchat', 'fa-spotify',
    ]);
    const COLORS = {
        'fa-whatsapp': 'hover:bg-emerald-500/20 text-emerald-400',
        'fa-instagram': 'hover:bg-pink-500/20 text-pink-400',
        'fa-facebook': 'hover:bg-blue-500/20 text-blue-400',
        'fa-facebook-f': 'hover:bg-blue-500/20 text-blue-400',
        'fa-tiktok': 'hover:bg-slate-300/20 text-slate-200',
        'fa-youtube': 'hover:bg-red-500/20 text-red-400',
        'fa-linkedin': 'hover:bg-sky-500/20 text-sky-400',
        'fa-x-twitter': 'hover:bg-slate-300/20 text-slate-200',
        'fa-telegram': 'hover:bg-sky-400/20 text-sky-300',
        'fa-pinterest': 'hover:bg-rose-500/20 text-rose-400',
    };

    function iconClass(raw) {
        let value = String(raw || '').trim().toLowerCase();
        if (!value) return 'fa-link';
        if (!/^fa-[a-z0-9-]+$/.test(value)) {
            value = /^[a-z0-9-]+$/.test(value) ? 'fa-' + value : 'fa-link';
        }
        return value;
    }

    function httpsUrl(raw) {
        let url = String(raw || '').trim();
        if (!url) return '';
        if (!/^https?:\/\//i.test(url)) url = 'https://' + url.replace(/^\//, '');
        return url;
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
        if (estatico && (base === 'index.php' || base === 'index.html' || base === '')) return 'index.html' + query + hash;
        if (estatico && (base === 'productos.php' || base === 'productos.html')) return 'productos.html' + query + hash;
        return path;
    }

    function skipNav(text) {
        const t = String(text || '').toLowerCase();
        return ['producto', 'productos', 'catálogo', 'catalogo', 'catalog'].some((needle) => t.includes(needle));
    }

    function applySocial(list) {
        const box = document.querySelector('[data-footer-social]');
        if (!box || !Array.isArray(list)) return;
        const rows = list.map((row, index) => {
            const url = httpsUrl(row && row.url);
            if (!url) return null;
            const activo = !row || row.activo === undefined || row.activo;
            if (!activo) return null;
            const icono = iconClass(row.icono);
            return {
                url: url,
                etiqueta: String((row && row.etiqueta) || 'Enlace').trim() || 'Enlace',
                icono: icono,
                familia: BRANDS.has(icono) ? 'fa-brands' : 'fa-solid',
                orden: Number(row && row.orden) || index + 1,
            };
        }).filter(Boolean).sort((a, b) => a.orden - b.orden);
        if (!rows.length) return;
        box.replaceChildren();
        rows.forEach((row) => {
            const a = document.createElement('a');
            a.href = row.url;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.className = 'w-9 h-9 rounded-full bg-white/10 flex items-center justify-center transition-colors ' + (COLORS[row.icono] || 'hover:bg-white/20 text-slate-300');
            a.setAttribute('aria-label', row.etiqueta);
            const icon = document.createElement('i');
            icon.className = row.familia + ' ' + row.icono + ' ' + (row.icono === 'fa-whatsapp' ? 'text-lg' : 'text-sm');
            icon.setAttribute('aria-hidden', 'true');
            a.appendChild(icon);
            box.appendChild(a);
        });
    }

    function applyNav(menu) {
        const list = document.querySelector('[data-footer-nav]');
        if (!list || !Array.isArray(menu)) return;
        const items = menu.filter((item) => item && String(item.text || '').trim() && !skipNav(item.text));
        if (!items.length) return;
        const page = (location.pathname.split('/').pop() || 'index.html').toLowerCase();
        list.replaceChildren();
        items.forEach((item) => {
            const text = String(item.text).trim();
            const href = publicHref(String(item.link || '#'));
            const file = href.split('#')[0].split('?')[0].split('/').pop().toLowerCase();
            let active = file !== '' && page === file && text.toLowerCase().includes('inicio');
            if (page === 'blog.php' || page.endsWith('blog.php')) active = file === 'blog.php';
            else if (page === 'index.html' || page === 'index.php' || page === '') active = text.toLowerCase().includes('inicio') && (file === 'index.html' || file === 'index.php');
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = href;
            a.className = 'inline-flex items-center gap-2 ' + (active ? 'text-[#0E75AE] hover:text-[#0E75AE] transition-colors' : 'hover:text-white transition-colors');
            const icon = document.createElement('i');
            icon.className = 'fa-solid ' + navIcon(text) + ' text-[10px] opacity-70';
            a.appendChild(icon);
            a.appendChild(document.createTextNode(' ' + text));
            li.appendChild(a);
            list.appendChild(li);
        });
    }

    function applyContact(locales) {
        if (!Array.isArray(locales) || !locales.length) return;
        const matriz = locales.find((loc) => loc && loc.id === 'gye-matriz') || locales[0];
        const telefono = String(matriz.telefono || '').trim();
        const ciudad = String(matriz.ciudad || '').trim();
        const email = String(matriz.email || '').trim();
        const wa = String(matriz.whatsapp || '593991754887').replace(/\D/g, '') || '593991754887';
        const waUrl = 'https://wa.me/' + wa + '?text=' + encodeURIComponent('Hola IMPROGYP, necesito asesoría.');
        const phone = document.querySelector('[data-footer-phone]');
        const phoneRow = document.querySelector('[data-footer-phone-row]');
        if (phone) phone.textContent = telefono ? (telefono + (ciudad ? ' · Matriz ' + ciudad : '')) : '';
        if (phoneRow) phoneRow.hidden = telefono === '';
        const mail = document.querySelector('[data-footer-email]');
        const mailRow = document.querySelector('[data-footer-email-row]');
        if (mail) {
            mail.textContent = email;
            mail.href = email ? 'mailto:' + email : '#';
        }
        if (mailRow) mailRow.hidden = email === '';
        document.querySelectorAll('[data-footer-wa]').forEach((link) => {
            link.href = waUrl;
        });
    }

    function load(path) {
        return fetch(path + '?v=' + Date.now(), { cache: 'no-store' })
            .then((res) => (res.ok ? res.json() : null))
            .catch(() => null);
    }

    Promise.all([
        load('config_footer.json'),
        load('config_header.json'),
        load('locales.json'),
    ]).then(([footer, header, locales]) => {
        if (footer && Array.isArray(footer.redes_sociales)) applySocial(footer.redes_sociales);
        if (header && Array.isArray(header.nivel3_menu)) applyNav(header.nivel3_menu);
        applyContact(locales);
    });
})();
