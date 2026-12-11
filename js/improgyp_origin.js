/**
 * Orígenes del escaparate. Vacío = misma carpeta que la página.
 * window.IMPROGYP_ORIGIN lo imprime PHP desde origen_publico.json.
 */
(function () {
    var cfg = window.IMPROGYP_ORIGIN || {};
    var esLocal = /^(localhost|127\.0\.0\.1)$/i.test(location.hostname || '');
    window.IMPROGYP_API_ORIGIN = esLocal ? '' : String(cfg.api || '').replace(/\/$/, '');
    window.IMPROGYP_ASSET_ORIGIN = esLocal ? '' : String(cfg.asset || '').replace(/\/$/, '');

    function join(origin, path) {
        path = String(path || '');
        if (!path || /^(https?:)?\/\//i.test(path) || path.indexOf('data:') === 0 || path.indexOf('mailto:') === 0 || path.charAt(0) === '#') {
            return path;
        }
        var clean = path.replace(/^\.\//, '').replace(/^\//, '');
        if (!origin) return clean;
        return origin + '/' + clean;
    }

    window.improgypApiUrl = function (path) {
        return join(window.IMPROGYP_API_ORIGIN, path);
    };
    window.improgypAssetUrl = function (path) {
        return join(window.IMPROGYP_ASSET_ORIGIN, path);
    };
    window.improgypSitioEstatico = function () {
        if (cfg.estatico === true) return true;
        var pages = String(cfg.paginas || '').replace(/\/$/, '');
        if (pages && location.origin === pages) return true;
        return /\/(index|productos)(\.html)?$/i.test(location.pathname);
    };
    window.improgypTiendaUrl = function (search) {
        var file = window.improgypSitioEstatico() ? 'productos.html' : 'productos.php';
        search = search || '';
        if (!search) return file;
        if (search.charAt(0) !== '?' && search.charAt(0) !== '#') search = '?' + search;
        return file + search;
    };
    window.improgypHomeUrl = function () {
        return window.improgypSitioEstatico() ? 'index.html' : 'index.php';
    };

    var checkoutCfgPromise = null;
    window.improgypCargarConfigCheckout = function () {
        if (checkoutCfgPromise) return checkoutCfgPromise;
        checkoutCfgPromise = fetch('config_checkout.json?v=' + Date.now())
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (data && typeof data === 'object' && typeof data.mostrar_precios === 'boolean') {
                    window.IMPROGYP_MOSTRAR_PRECIOS = data.mostrar_precios;
                }
                return data;
            })
            .catch(function () { return null; });
        return checkoutCfgPromise;
    };

    window.improgypGuardMantenimiento = function () {
        fetch('estado_tienda.json?v=' + Date.now())
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || data.mantenimiento !== true) return;
                document.body.innerHTML = '<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:#0F172A;color:#fff;font-family:Inter,sans-serif;text-align:center;padding:24px"><div style="max-width:28rem"><h1 style="font-size:1.5rem;margin-bottom:12px">Actualizando catálogo</h1><p style="color:#94a3b8;margin-bottom:24px">La tienda está en mantenimiento. Volvemos en unos minutos.</p><a href="https://wa.me/593991754887" style="display:inline-block;background:#25D366;color:#000;font-weight:800;padding:14px 22px;border-radius:12px;text-decoration:none">WhatsApp</a></div></div>';
            })
            .catch(function () {});
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', window.improgypGuardMantenimiento);
    } else {
        window.improgypGuardMantenimiento();
    }
})();
