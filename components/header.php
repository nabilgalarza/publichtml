<?php
require_once __DIR__ . '/megamenu_config.php';
require_once __DIR__ . '/../lib/origen_publico.php';
if (!function_exists('improgyp_b2b_mostrar_en_tienda')) {
    require_once __DIR__ . '/../lib/b2b_config.php';
}
$b2b_publico_tienda = improgyp_b2b_mostrar_en_tienda();

$header_config_path = __DIR__ . '/../config_header.json';
$header_data = [];
if (file_exists($header_config_path)) {
    $header_data = json_decode(file_get_contents($header_config_path), true) ?? [];
}

$megamenu_layout = (($header_data['megamenu_layout'] ?? '') === 'columnas') ? 'columnas' : 'divisiones';
$megamenu_divisions = improgyp_megamenu_activo();
$megamenu_js_map = improgyp_megamenu_js_map($megamenu_divisions);
$megamenu_first_id = $megamenu_divisions[0]['id'] ?? 'drywall';

$nivel3_menu = $header_data['nivel3_menu'] ?? [];
if (!is_array($nivel3_menu) || empty($nivel3_menu)) {
    $nivel3_menu = improgyp_header_default_nivel3_menu();
}
$header_site_nav = improgyp_header_site_nav_items($nivel3_menu);
$header_current_page = basename($_SERVER['PHP_SELF'] ?? '');

$page = $improgyp_page ?? '';
$is_shop = ($page === 'tienda');
$is_catalog = ($is_shop || basename($_SERVER['PHP_SELF'] ?? '') === 'productos.php');
$logo_href = 'index.php';
?>
<style>
    #main-nav {
        --mega-nav-h: 68px;
        padding-top: env(safe-area-inset-top, 0px);
        transition: top 0.35s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s ease;
    }
    @media (min-width: 768px) {
        #main-nav { --mega-nav-h: 72px; }
    }
    .improgyp-mega-shell {
        position: fixed;
        left: 0;
        right: 0;
        z-index: 2050;
        pointer-events: none;
        isolation: isolate;
    }
    .improgyp-mega-shell.is-open {
        pointer-events: none;
    }
    @media (min-width: 768px) {
        .improgyp-mega-shell {
            top: var(--mega-nav-h, 72px);
            max-width: 1240px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }
    }
    @media (max-width: 767px) {
        .improgyp-mega-shell.is-open {
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
            max-width: none;
            padding: 0;
        }
    }
    #mega-menu-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 1;
        background: rgba(15, 23, 42, 0.5);
        pointer-events: auto;
    }
    #mega-menu-backdrop.open {
        display: block;
    }
    @media (min-width: 768px) {
        #mega-menu-backdrop { display: none !important; }
    }
    .mega-menu-panel {
        display: none;
        flex-direction: column;
        position: relative;
        z-index: 2;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(24px);
        border: 1px solid rgba(226, 232, 240, 0.9);
        box-shadow: 0 24px 48px rgba(15, 23, 42, 0.12);
        pointer-events: auto;
        overflow: hidden;
        -webkit-overflow-scrolling: touch;
        touch-action: manipulation;
    }
    .mega-menu-panel.improgyp-mega-open {
        display: flex !important;
    }
    @media (min-width: 768px) {
        .mega-menu-panel {
            position: absolute;
            top: 0;
            left: 0;
            right: auto;
            width: max-content;
            max-width: 100%;
            border-radius: 28px;
        }
        .mega-menu-panel.mega-layout-columnas,
        .mega-menu-panel.mega-panel-ancho {
            right: 0;
            width: auto;
        }
    }
    @media (max-width: 767px) {
        .mega-menu-panel {
            position: fixed !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            top: auto !important;
            max-height: 92vh;
            border-radius: 28px 28px 0 0;
            border-bottom: none;
            transform: translateY(100%);
            transition: transform 0.38s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .mega-menu-panel.improgyp-mega-open {
            transform: translateY(0);
        }
    }
    .mega-menu-scroll {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
    }
    .mega-menu-body {
        display: grid;
        grid-template-columns: 1fr;
        min-height: 0;
    }
    @media (min-width: 768px) {
        .mega-menu-scroll { flex: none; overflow: visible; }
        .mega-menu-body {
            grid-template-columns: 320px minmax(220px, 340px) 300px;
            min-height: 440px;
        }
        .mega-menu-body.mega-body-dos-listas {
            grid-template-columns: 320px minmax(0, 1fr) minmax(0, 1fr) 300px;
        }
    }
    .sidebar-tab.active {
        background: #fff;
        color: #1B263B;
        border-color: #e2e8f0;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
    }
    .submenu-item { display: block; padding: 4px 0; text-decoration: none; }
    #megamenu-content-container.mega-centro-doble {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 2rem;
        align-items: start;
    }
    .mega-site-footer {
        flex-shrink: 0;
        border-top: 1px solid rgba(226, 232, 240, 0.9);
        background: rgba(248, 250, 252, 0.95);
    }
    @media (max-width: 767px) {
        .mega-site-footer {
            position: sticky;
            bottom: 0;
            z-index: 12;
            padding: 1rem 1rem max(1rem, env(safe-area-inset-bottom));
            box-shadow: 0 -10px 28px rgba(15, 23, 42, 0.08);
        }
        .mega-site-nav-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem 1rem;
            width: 100%;
        }
        .mega-sidebar-desktop { display: none !important; }
        #megamenu-content-container { display: none !important; }
        .mega-accordion-mobile { display: block; padding: 0.75rem 1rem 0.5rem; }
        .mega-accordion-item { border-bottom: 1px solid rgba(226, 232, 240, 0.9); }
        .mega-accordion-item:last-child { border-bottom: none; }
        .mega-accordion-trigger {
            width: 100%;
            text-align: left;
            padding: 0.35rem 0.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            background: transparent;
            border: none;
            color: inherit;
        }
        .mega-acc-open,
        .mega-acc-chevron-btn {
            background: transparent;
            border: none;
            color: inherit;
            font: inherit;
            letter-spacing: inherit;
            text-transform: inherit;
            cursor: pointer;
        }
        .mega-acc-open {
            flex: 1;
            min-width: 0;
            text-align: left;
            padding: 0.5rem 0;
        }
        .mega-acc-chevron-btn {
            width: 2.25rem;
            height: 2.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .mega-accordion-trigger .mega-acc-chevron {
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            color: #94a3b8;
            font-size: 10px;
        }
        .mega-accordion-item.is-open .mega-accordion-trigger { color: #0E75AE; }
        .mega-accordion-item.is-open .mega-acc-chevron {
            transform: rotate(90deg);
            color: #0E75AE;
        }
        .mega-accordion-panel {
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: max-height 0.4s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease;
        }
        .mega-accordion-item.is-open .mega-accordion-panel { opacity: 1; }
        .mega-accordion-panel-inner {
            padding: 0 0.25rem 1rem;
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        .mega-col-aside .mega-aside-desktop { display: none !important; }
        .mega-aside-mobile {
            display: block;
            border-top: 1px solid rgba(226, 232, 240, 0.9);
            background: rgba(248, 250, 252, 0.6);
        }
        .mega-col-aside { border-left: none !important; }
    }
    .mega-columnas-desktop,
    .mega-columnas-ayuda { display: none; }
    @media (min-width: 768px) {
        .mega-accordion-mobile { display: none !important; }
        .mega-aside-mobile { display: none !important; }
    }
    @media (min-width: 768px) {
        .mega-layout-columnas .mega-sidebar-desktop,
        .mega-layout-columnas #megamenu-content-container,
        .mega-layout-columnas .mega-col-aside {
            display: none !important;
        }
        .mega-layout-columnas .mega-menu-body {
            display: block;
            min-height: 0;
        }
        .mega-layout-columnas .mega-columnas-desktop {
            display: block;
            padding: 1.5rem 1.35rem 1.1rem;
        }
        .mega-layout-columnas .mega-columnas-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.35rem 1.75rem;
        }
    }
    @media (min-width: 1280px) {
        .mega-layout-columnas .mega-columnas-desktop {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 232px;
            gap: 1.25rem;
            align-items: start;
        }
        .mega-layout-columnas .mega-columnas-grid {
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 1rem 1.15rem;
        }
    }
    .mega-col-title {
        display: flex;
        align-items: flex-start;
        gap: 0.4rem;
        margin: 0 0 0.7rem;
        padding-bottom: 0.45rem;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13px;
        font-weight: 900;
        letter-spacing: -0.01em;
        line-height: 1.25;
        color: #1B263B;
    }
    .mega-col-title i { font-size: 13px; margin-top: 1px; }
    .mega-col-link {
        display: block;
        padding: 0.34rem 0;
        font-size: 15px;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .mega-col-link:hover { color: #0E75AE; }
    .mega-columnas-aside { display: none; }
    @media (min-width: 768px) {
        .mega-layout-columnas .mega-columnas-aside {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 1.25rem;
        }
    }
    @media (min-width: 1280px) {
        .mega-layout-columnas .mega-columnas-aside { margin-top: 0; }
    }
    [data-mega-trigger].is-mega-open {
        border-color: rgba(14, 117, 174, 0.55);
        background: rgba(14, 117, 174, 0.08);
        color: #0E75AE;
        box-shadow: 0 0 0 1px rgba(14, 117, 174, 0.15);
    }
    [data-mega-trigger]:focus-visible,
    .mega-acc-open:focus-visible,
    .mega-acc-chevron-btn:focus-visible,
    .sidebar-tab-btn:focus-visible {
        outline: 2px solid #0E75AE;
        outline-offset: 2px;
    }
    .nav-tools {
        display: flex;
        align-items: center;
        gap: 0.35rem;
        margin-left: auto;
        flex-shrink: 0;
    }
    .nav-tool {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        padding: 0;
        color: #1B263B;
        background: transparent;
        border: 0;
        border-radius: 10px;
        cursor: pointer;
        text-decoration: none;
        transition: color .18s ease, background-color .18s ease;
    }
    .nav-tool svg {
        width: 22px;
        height: 22px;
        display: block;
    }
    .nav-tool:hover { color: #0E75AE; background: rgba(14, 117, 174, 0.08); }
    .nav-tool--wish:hover { color: #e11d48; background: rgba(225, 29, 72, 0.08); }
    .nav-tool.is-mega-open {
        color: #0E75AE;
        background: rgba(14, 117, 174, 0.08);
        box-shadow: none;
    }
    .nav-tool:focus-visible {
        outline: 2px solid #0E75AE;
        outline-offset: 2px;
    }
    .nav-tool-badge {
        position: absolute;
        top: 1px;
        right: 0;
        min-width: 16px;
        height: 16px;
        padding: 0 4px;
        border-radius: 999px;
        background: #1B263B;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        line-height: 16px;
        text-align: center;
        letter-spacing: -0.02em;
        box-shadow: 0 0 0 2px #fff;
        pointer-events: none;
    }
    .nav-tool-badge--rose { background: #e11d48; }
    @media (min-width: 768px) {
        .nav-tools { gap: 0.65rem; }
        .nav-tool { width: 42px; height: 42px; }
        .nav-tool svg { width: 23px; height: 23px; }
        .nav-tool-menu { display: none; }
    }
    /* Evita auto-zoom de iOS Safari al enfocar inputs en móvil sin bloquear pinch-to-zoom */
    @media (max-width: 767px) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="hidden"]):not([type="button"]):not([type="submit"]),
        textarea,
        select {
            font-size: 16px !important;
        }
    }
</style>
<nav id="main-nav" class="fixed top-0 w-full z-40 bg-white/80 backdrop-blur-xl border-b border-slate-200/60 nav-transition" data-header-profile="<?= $is_catalog ? 'catalog' : 'default' ?>">
    <div class="relative max-w-[1240px] mx-auto px-3 md:px-6">
        <div class="py-3.5 md:py-4 flex items-center gap-2 md:gap-4">
            <a href="<?= htmlspecialchars($logo_href) ?>" class="shrink-0" aria-label="IMPROGYP inicio">
                <img src="logo-oscuro.png?v=5" alt="IMPROGYP" class="h-7 md:h-8 object-contain">
            </a>

            <button id="mega-menu-trigger" type="button" data-mega-trigger onclick="window.toggleMegaMenu(event)" aria-expanded="false" aria-controls="improgyp-mega-menu" aria-label="Explorar divisiones"
                class="hidden md:flex flex-shrink-0 items-center gap-2 px-4 py-2 bg-white border border-slate-200 text-[#1B263B] font-bold rounded-xl hover:bg-slate-50 hover:border-slate-300 transition-all text-[11px] uppercase tracking-wider shadow-sm select-none active:scale-95">
                <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[#0E75AE] opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#0E75AE]"></span>
                </span>
                <span class="truncate">Explorar Divisiones</span>
                <i id="trigger-arrow" class="fa-solid fa-chevron-down text-[8px] text-slate-400 transition-transform duration-300 shrink-0" aria-hidden="true"></i>
            </button>

            <div class="hidden md:flex flex-1 max-w-lg mx-2 min-w-0">
                <?php $omnibar_variant = 'header'; include __DIR__ . '/omnibar_input.php'; ?>
        </div>

            <!-- Móvil: menú + compartir + deseos + carrito alineados a la derecha -->
            <div class="nav-tools">
                <button id="mega-menu-trigger-mobile" type="button" data-mega-trigger onclick="window.toggleMegaMenu(event)" aria-expanded="false" aria-controls="improgyp-mega-menu" aria-label="Explorar divisiones" class="nav-tool nav-tool-menu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16"></path>
                    </svg>
                </button>

                <a href="<?= htmlspecialchars(improgyp_publico_href('calculadoraprovind/')) ?>" class="nav-tool" title="Calculadora técnica" aria-label="Abrir calculadora técnica">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="5" y="3" width="14" height="18" rx="2.25"></rect>
                        <path d="M8 7.25h8"></path>
                        <path d="M8.25 12h.01M12 12h.01M15.75 12h.01M8.25 16h.01M12 16h.01M15.75 16h.01" stroke-width="2.75"></path>
                    </svg>
                </a>

                <button type="button" onclick="typeof compartirTienda==='function'&&compartirTienda()" class="nav-tool" title="Compartir tienda" aria-label="Compartir tienda">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="2.15"></circle>
                        <circle cx="6" cy="12" r="2.15"></circle>
                        <circle cx="18" cy="19" r="2.15"></circle>
                        <path d="M8.1 10.9 15.85 6.6M8.1 13.1l7.75 4.3"></path>
                    </svg>
                </button>

            <div class="relative">
                    <button type="button" onclick="typeof toggleWishlistModal==='function'&&toggleWishlistModal(event)" class="nav-tool nav-tool--wish" title="Lista de deseos" aria-label="Mis deseos">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"></path>
                        </svg>
                        <span id="wishlist-badge" class="nav-tool-badge nav-tool-badge--rose hidden" aria-hidden="true">0</span>
                </button>
                    <div id="wishlist-modal" class="wishlist-dropdown" role="dialog" aria-hidden="true">
                        <div class="wishlist-header">
                            <span>Mis Deseos</span>
                            <button type="button" onclick="typeof toggleWishlistModal==='function'&&toggleWishlistModal(event)" class="text-slate-400 hover:text-rose-500 transition-colors" aria-label="Cerrar lista de deseos">
                                <i class="fa-solid fa-xmark text-base"></i>
                            </button>
                        </div>
                    <div id="wishlist-items-container" class="wishlist-items custom-scrollbar"></div>
                        <div class="wishlist-footer">
                            <a href="productos.php?wishlist=1">Ver lista completa <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i></a>
                        </div>
                </div>
            </div>
               
                <button type="button" onclick="typeof improgypOpenCart==='function'?improgypOpenCart(event):location.href=improgypTiendaUrl()" class="nav-tool" title="Bolsa de compras" aria-label="Abrir cotización">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="8" cy="21" r="1.15" fill="currentColor" stroke="none"></circle>
                        <circle cx="19" cy="21" r="1.15" fill="currentColor" stroke="none"></circle>
                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                    </svg>
                    <span id="cart-badge" class="nav-tool-badge hidden" aria-hidden="true">0</span>
            </button>
                    </div>
                    </div>
                </div>
</nav>

<div class="improgyp-mega-shell" id="improgyp-mega-shell" aria-hidden="true">
    <div id="mega-menu-backdrop" aria-hidden="true"></div>

    <div id="improgyp-mega-menu" class="mega-menu-panel improgyp-mega-closed bg-white/95 backdrop-blur-3xl<?= $megamenu_layout === 'columnas' ? ' mega-layout-columnas' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="improgyp-mega-menu-title" aria-hidden="true">
            <div class="md:hidden flex shrink-0 items-center justify-between px-4 py-3 border-b border-slate-100 bg-white/90 z-10">
                <span id="improgyp-mega-menu-title" class="text-[13px] font-black text-[#1B263B] uppercase tracking-widest">Explorar Divisiones</span>
                <button type="button" onclick="window.hideMegaMenu()" class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-500" aria-label="Cerrar menú">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="mega-menu-scroll custom-scrollbar">
                <div class="mega-menu-body">
                    <?php if ($megamenu_layout === 'columnas'): ?>
                    <div class="mega-columnas-desktop">
                        <div class="mega-columnas-grid">
                        <?php foreach ($megamenu_divisions as $mdiv):
                            $ciconRaw = $mdiv['icon'] ?? 'fa-tag';
                            $cicon = preg_match('/^fa-[a-z0-9\-]+$/i', $ciconRaw) ? $ciconRaw : 'fa-tag';
                            $ccolor = $mdiv['iconColor'] ?? 'text-slate-400';
                        ?>
                        <div>
                            <h3 class="mega-col-title"><i class="fa-solid <?= htmlspecialchars($cicon, ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($ccolor, ENT_QUOTES, 'UTF-8') ?>"></i><span><?= htmlspecialchars($mdiv['title'], ENT_QUOTES, 'UTF-8') ?></span></h3>
                            <ul>
                                <?php foreach (array_merge($mdiv['linksLeft'] ?? [], $mdiv['linksRight'] ?? []) as $link):
                                    $lname = (string) ($link['name'] ?? '');
                                    $lval = (string) ($link['linkValue'] ?? $lname);
                                    $ltype = (($link['linkType'] ?? '') === 'search') ? 'search' : 'category';
                                ?>
                                <li><a href="<?= htmlspecialchars(improgyp_megamenu_link_href($link)) ?>" class="mega-col-link" data-link-type="<?= $ltype ?>" data-link-value="<?= htmlspecialchars($lval, ENT_QUOTES, 'UTF-8') ?>" onclick="window.filterMegaMenuLinkFromEl(this, event)"><?= htmlspecialchars($lname) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <?php endforeach; ?>
                        </div>
                        <aside class="mega-columnas-aside">
                            <div class="p-4 bg-[#0E75AE]/5 border border-[#0E75AE]/10 rounded-2xl">
                                <p class="text-[11px] font-black text-[#0E75AE] uppercase tracking-widest leading-none mb-1"><i class="fa-solid fa-compass-drafting mr-1"></i> Asesoría en proyectos</p>
                                <h5 class="text-[13px] font-bold text-[#1B263B] leading-tight">¿Necesitas ayuda técnica o una cotización a medida para tu obra?</h5>
                            </div>
                            <a href="https://wa.me/593991754887?text=Hola%20IMPROGYP%2C%20necesito%20asesor%C3%ADa%20t%C3%A9cnica" target="_blank" rel="noopener" class="flex items-center justify-between w-full p-3 rounded-xl border border-slate-200 bg-white hover:border-emerald-500 hover:bg-emerald-500/5 transition-all text-left group">
                                <span class="text-[12px] font-black text-slate-600 uppercase tracking-wider group-hover:text-emerald-600"><i class="fa-brands fa-whatsapp text-emerald-500 text-sm mr-2"></i> Asesor en línea</span>
                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-emerald-500"></i>
                            </a>
                            <button type="button" onclick="typeof abrirModalLocales==='function'&&abrirModalLocales(); window.hideMegaMenu();" class="flex items-center justify-between w-full p-3 rounded-xl border border-slate-200 bg-white hover:border-[#0E75AE] hover:bg-[#0E75AE]/5 transition-all text-left group">
                                <span class="text-[12px] font-black text-slate-600 uppercase tracking-wider group-hover:text-[#0E75AE]"><i class="fa-solid fa-map-location-dot text-[#0E75AE] text-sm mr-2"></i> Nuestras sucursales</span>
                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-[#0E75AE]"></i>
                            </button>
                            <?php if ($b2b_publico_tienda): ?>
                            <a href="<?= htmlspecialchars(improgyp_publico_href('b2b/')) ?>" class="inline-flex items-center justify-center w-full py-2.5 bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black rounded-xl uppercase tracking-widest text-[10px] transition-all">Portal B2B <i class="fa-solid fa-arrow-right-to-bracket ml-1.5"></i></a>
                            <?php endif; ?>
                        </aside>
                    </div>
                    <?php endif; ?>
                    <!-- Móvil: acordeón -->
                    <div class="mega-accordion-mobile md:hidden" role="region" aria-label="Catálogo">
                        <a href="productos.php" onclick="typeof window.hideMegaMenu==='function'&&window.hideMegaMenu()" class="inline-flex items-center gap-2 text-[15px] font-black text-[#1B263B] uppercase tracking-wider mb-1 ml-1 hover:text-[#0E75AE] transition-all">
                            Ver catálogo total <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i>
                        </a>
                        <p class="text-[10px] text-slate-400 font-medium mb-2 ml-1">Toca una división para ver sus categorías.</p>
                        <?php foreach ($megamenu_divisions as $mi => $mdiv):
                            $mid = htmlspecialchars($mdiv['id'], ENT_QUOTES, 'UTF-8');
                            $mtitle = htmlspecialchars($mdiv['title'], ENT_QUOTES, 'UTF-8');
                            $miconRaw = $mdiv['icon'] ?? 'fa-tag';
                            $micon = preg_match('/^fa-[a-z0-9\-]+$/i', $miconRaw) ? $miconRaw : 'fa-tag';
                            $micon = htmlspecialchars($micon, ENT_QUOTES, 'UTF-8');
                            $mcolor = htmlspecialchars($mdiv['iconColor'] ?? 'text-slate-400', ENT_QUOTES, 'UTF-8');
                            $accOpen = '';
                            $accExpanded = 'false';
                        ?>
                        <div class="mega-accordion-item<?= $accOpen ?>" data-division-id="<?= $mid ?>">
                            <div class="mega-accordion-trigger text-sm font-black text-slate-600 uppercase tracking-wide" id="mega-acc-trigger-<?= $mid ?>">
                                <button type="button" class="mega-acc-open" onclick="window.activarDivision('<?= $mid ?>', event)">
                                    <span class="flex items-center gap-2.5 min-w-0">
                                        <i class="fa-solid <?= $micon ?> text-[15px] <?= $mcolor ?> shrink-0"></i>
                                        <span class="truncate"><?= $mtitle ?></span>
                                    </span>
                                </button>
                                <button type="button" class="mega-acc-chevron-btn" aria-expanded="<?= $accExpanded ?>" aria-controls="mega-panel-<?= $mid ?>" aria-label="Ver categorías de <?= $mtitle ?>" onclick="window.toggleMegaAccordion('<?= $mid ?>', event)">
                                    <i class="fa-solid fa-chevron-right mega-acc-chevron shrink-0" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="mega-accordion-panel" id="mega-panel-<?= $mid ?>" role="region" aria-labelledby="mega-acc-trigger-<?= $mid ?>">
                                <div class="mega-accordion-panel-inner" data-panel-content="<?= $mid ?>"></div>
            </div>
            </div>
                        <?php endforeach; ?>
        </div>

                    <!-- Desktop: sidebar -->
                    <div class="mega-sidebar-desktop bg-slate-50/70 p-4 md:p-6 border-r border-slate-100 flex flex-col gap-1.5">
                        <a href="productos.php" class="inline-flex items-center gap-2 text-[12px] font-black text-[#1B263B] uppercase tracking-wider mb-3 ml-2 hover:text-[#0E75AE] transition-all shrink-0">
                            Ver catálogo total <i class="fa-solid fa-arrow-right-long" aria-hidden="true"></i>
                        </a>
                        <?php foreach ($megamenu_divisions as $mi => $mdiv):
                            $mid = htmlspecialchars($mdiv['id'], ENT_QUOTES, 'UTF-8');
                            $mtitle = htmlspecialchars($mdiv['title'], ENT_QUOTES, 'UTF-8');
                            $miconRaw = $mdiv['icon'] ?? 'fa-tag';
                            $micon = preg_match('/^fa-[a-z0-9\-]+$/i', $miconRaw) ? $miconRaw : 'fa-tag';
                            $micon = htmlspecialchars($micon, ENT_QUOTES, 'UTF-8');
                            $mcolor = htmlspecialchars($mdiv['iconColor'] ?? 'text-slate-400', ENT_QUOTES, 'UTF-8');
                            $activeClass = ($mi === 0) ? ' active' : '';
                        ?>
                        <button type="button" onmouseover="window.showCategoryContent('<?= $mid ?>')" onclick="window.activarDivision('<?= $mid ?>', event)" class="sidebar-tab w-full text-left px-4 py-3 md:py-3.5 rounded-xl text-sm font-black text-slate-500 flex items-center justify-between sidebar-tab-btn hybrid-tab<?= $activeClass ?>" id="tab-<?= $mid ?>">
                            <span class="flex items-center gap-2.5"><i class="fa-solid <?= $micon ?> text-[15px] <?= $mcolor ?>"></i> <?= $mtitle ?></span>
                            <i class="fa-solid fa-chevron-right text-[8px] opacity-60"></i>
                        </button>
                        <?php endforeach; ?>
        </div>

                    <div class="hidden md:block p-4 md:p-8" id="megamenu-content-container"></div>

                    <!-- Col 4 asistencia -->
                    <div class="mega-col-aside bg-slate-50/40 p-0 md:p-6 border-l border-slate-100 flex flex-col md:justify-between md:gap-5 max-md:border-l-0">
                        <div class="mega-aside-desktop hidden md:flex md:flex-col md:justify-between md:gap-5 md:flex-1 md:w-full">
            <div class="space-y-4">
                <div class="p-4 bg-[#0E75AE]/5 border border-[#0E75AE]/10 rounded-2xl">
                    <p class="text-[11px] font-black text-[#0E75AE] uppercase tracking-widest leading-none mb-1">
                                        <i class="fa-solid fa-compass-drafting mr-1"></i> Asesoría en proyectos
                                    </p>
                                    <h5 class="text-[13px] font-bold text-[#1B263B] leading-tight">¿Necesitas ayuda técnica o una cotización a medida para tu obra?</h5>
                                    <p class="text-[11px] text-slate-500 font-medium mt-1.5 leading-relaxed">Nuestros asesores te ayudan a calcular materiales y elegir el mejor sistema constructivo.</p>
                </div>
                                <div class="space-y-2.5">
                                    <a href="https://wa.me/593991754887?text=Hola%20IMPROGYP%2C%20necesito%20asesor%C3%ADa%20t%C3%A9cnica" target="_blank" rel="noopener" class="flex items-center justify-between w-full p-3 rounded-xl border border-slate-200 bg-white hover:border-emerald-500 hover:bg-emerald-500/5 transition-all text-left group">
                        <span class="text-[12px] font-black text-slate-600 uppercase tracking-wider group-hover:text-emerald-600">
                                            <i class="fa-brands fa-whatsapp text-emerald-500 text-sm mr-2"></i> Asesor en línea
                        </span>
                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-emerald-500"></i>
                    </a>
                                    <button type="button" onclick="typeof abrirModalLocales==='function'&&abrirModalLocales(); window.hideMegaMenu();" class="flex items-center justify-between w-full p-3 rounded-xl border border-slate-200 bg-white hover:border-[#0E75AE] hover:bg-[#0E75AE]/5 transition-all text-left group">
                        <span class="text-[12px] font-black text-slate-600 uppercase tracking-wider group-hover:text-[#0E75AE]">
                                            <i class="fa-solid fa-map-location-dot text-[#0E75AE] text-sm mr-2"></i> Nuestras sucursales
                        </span>
                                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-[#0E75AE]"></i>
                    </button>
                </div>
            </div>
                            <?php if ($b2b_publico_tienda): ?>
                            <div class="mega-b2b-block p-4 bg-slate-100/70 border border-slate-200/50 rounded-2xl text-center">
                                <p class="text-[11px] font-black text-slate-400 uppercase tracking-wider leading-tight">¿Compra mayorista?</p>
                                <p class="text-[11px] text-slate-500 font-bold mt-1 mb-2.5">Precios por volumen y stock en tiempo real.</p>
                                <a href="<?= htmlspecialchars(improgyp_publico_href('b2b/')) ?>" class="inline-flex items-center justify-center w-full py-2 bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black rounded-lg uppercase tracking-widest text-[10px] transition-all shadow-sm">
                    Portal B2B Exclusivo <i class="fa-solid fa-arrow-right-to-bracket ml-1.5"></i>
                </a>
            </div>
                            <?php endif; ?>
        </div>

                        <div class="mega-aside-mobile px-4 py-3">
                            <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2.5">Asistencia y tiendas</p>
                        <div class="grid grid-cols-2 gap-2">
                                <a href="https://wa.me/593991754887?text=Hola%20IMPROGYP%2C%20necesito%20asesor%C3%ADa%20t%C3%A9cnica" target="_blank" rel="noopener" class="flex flex-col items-center justify-center gap-1.5 p-2.5 rounded-xl border border-slate-200 bg-white text-center min-h-[4.5rem]">
                                    <i class="fa-brands fa-whatsapp text-emerald-500 text-lg"></i>
                                    <span class="text-[10px] font-black text-slate-600 uppercase tracking-wide leading-tight">WhatsApp</span>
                                </a>
                                <button type="button" onclick="typeof abrirModalLocales==='function'&&abrirModalLocales(); window.hideMegaMenu();" class="flex flex-col items-center justify-center gap-1.5 p-2.5 rounded-xl border border-slate-200 bg-white text-center min-h-[4.5rem]">
                                    <i class="fa-solid fa-map-location-dot text-[#0E75AE] text-base"></i>
                                    <span class="text-[10px] font-black text-slate-600 uppercase tracking-wide leading-tight">Sucursales</span>
                            </button>
                                </div>
                            <?php if ($b2b_publico_tienda): ?>
                            <a href="<?= htmlspecialchars(improgyp_publico_href('b2b/')) ?>" class="mt-2.5 flex items-center justify-center gap-2 w-full py-2.5 bg-[#1B263B] text-white font-black rounded-xl uppercase tracking-widest text-[11px] hover:bg-[#0E75AE] transition-colors">
                                <i class="fa-solid fa-arrow-right-to-bracket text-[12px]"></i> Portal B2B
                            </a>
                            <?php endif; ?>
                                </div>
                                </div>
                                </div>
                    </div>

            <div class="mega-site-footer px-4 md:px-6 py-4 md:py-3 flex flex-col md:flex-row md:items-center md:justify-center gap-4 md:gap-3">
                <?php if (!empty($header_site_nav)): ?>
                <nav class="mega-site-nav-grid md:!flex md:flex-wrap md:items-center md:justify-center md:gap-x-4 md:gap-y-2" aria-label="Menú principal">
                    <?php foreach ($header_site_nav as $item):
                        $text_lower = mb_strtolower($item['text']);
                        $link_page = basename($item['link'] ?? '');
                        $nav_active = ($header_current_page === $link_page);
                        if ($header_current_page === 'index.php' && strpos($text_lower, 'inicio') === false) {
                            $nav_active = false;
                        }
                        $nav_icon = improgyp_header_site_nav_icon($item['text']);
                    ?>
                    <a href="<?= htmlspecialchars(improgyp_publico_href((string) ($item['link'] ?? ''))) ?>" class="inline-flex items-center gap-1.5 text-[12px] font-black uppercase tracking-wider transition-colors max-md:py-1 <?= $nav_active ? 'text-[#0E75AE]' : 'text-slate-500 hover:text-[#1B263B]' ?>">
                        <i class="fa-solid <?= $nav_icon ?> text-[11px]"></i>
                        <?= htmlspecialchars($item['text']) ?>
                    </a>
                    <?php endforeach; ?>
                </nav>
                <?php endif; ?>
                        </div>
                            </div>
                        </div>
                    </div>

<script>
const categoryDivisionMap = <?= json_encode($megamenu_js_map, JSON_UNESCAPED_UNICODE) ?>;
window.categoryDivisionMap = categoryDivisionMap;
window.megamenuFirstId = <?= json_encode($megamenu_first_id) ?>;
window.improgypDivisionesListas = false;
window.improgypAliasDivision = {};

window.improgypIndiceDivisiones = function () {
    const map = window.categoryDivisionMap || {};
    const categoriaADivision = new Map();
    const categoriaOrden = new Map();
    Object.keys(map).forEach((divId, divIndex) => {
        const mapping = map[divId] || {};
        const links = [].concat(mapping.linksLeft || mapping.catsLeft || [], mapping.linksRight || mapping.catsRight || []);
        let catIndex = 0;
        links.forEach((item) => {
            let link = item;
            if (typeof link === 'string') link = { name: link, linkType: 'category', linkValue: link };
            if (!link || link.linkType === 'search') return;
            const cat = String(link.linkValue || link.name || '').trim();
            if (!cat || categoriaADivision.has(cat)) return;
            categoriaADivision.set(cat, divIndex);
            categoriaOrden.set(cat, catIndex);
            catIndex += 1;
        });
    });
    return { categoriaADivision, categoriaOrden };
};

const IMPROGYP_ACCESORIOS_ULTIMO = new Set(['accesorios', 'fijaciones', 'cintas', 'abrasivos', 'consumibles']);

window.improgypEsCategoriaAccesorio = function (cat) {
    return IMPROGYP_ACCESORIOS_ULTIMO.has(String(cat || '').trim().toLowerCase());
};

window.improgypCmpDivision = function (a, b) {
    const idx = window.improgypIndiceDivisiones();
    const catA = a && a.categoria ? a.categoria : '';
    const catB = b && b.categoria ? b.categoria : '';
    const aAcc = window.improgypEsCategoriaAccesorio(catA);
    const bAcc = window.improgypEsCategoriaAccesorio(catB);
    if (aAcc !== bAcc) return aAcc ? 1 : -1;
    const aDiv = idx.categoriaADivision.has(catA) ? idx.categoriaADivision.get(catA) : 9999;
    const bDiv = idx.categoriaADivision.has(catB) ? idx.categoriaADivision.get(catB) : 9999;
    if (aDiv !== bDiv) return aDiv - bDiv;
    const aCat = idx.categoriaOrden.has(catA) ? idx.categoriaOrden.get(catA) : 9999;
    const bCat = idx.categoriaOrden.has(catB) ? idx.categoriaOrden.get(catB) : 9999;
    if (aCat !== bCat) return aCat - bCat;
    return 0;
};

window.improgypParejasKit = {
    'Fijaciones': ['Herramientas Drywall'],
    'Herramientas Drywall': ['Fijaciones', 'Cintas'],
    'Abrasivos': ['Lijadoras Orbitales', 'Lijadoras de Paneles de Yeso', 'Amoladoras'],
    'Lijadoras Orbitales': ['Abrasivos'],
    'Lijadoras de Paneles de Yeso': ['Abrasivos', 'Limpieza al Vacío'],
    'Amoladoras': ['Abrasivos'],
    'Cortadoras': ['Abrasivos'],
    'Taladros Percutores': ['Accesorios'],
    'Accesorios': ['Taladros Percutores', 'Amoladoras'],
    'Cintas': ['Herramientas Drywall', 'Acabados'],
    'Consumibles': ['Pistolas de Silicona'],
    'Pistolas de Silicona': ['Consumibles'],
    'Pulverizadores de Pintura': ['Herramientas de Pintura', 'Acabados', 'Revestimientos'],
    'Herramientas de Pintura': ['Pulverizadores de Pintura', 'Acabados', 'Revestimientos'],
    'Acabados': ['Pulverizadores de Pintura', 'Herramientas de Pintura', 'Revestimientos'],
    'Revestimientos': ['Pulverizadores de Pintura', 'Herramientas de Pintura', 'Acabados', 'Mezclador de Paletas'],
    'Mezclador de Paletas': ['Revestimientos', 'Acabados'],
    'Sopladoras': ['Limpieza al Vacío'],
    'Limpieza al Vacío': ['Sopladoras'],
    'Línea de Concreto': ['Cortadoras'],
    'Herramientas': ['Herramientas Manuales', 'Herramientas de Medición'],
    'Herramientas Manuales': ['Herramientas', 'Herramientas de Medición'],
    'Herramientas de Medición': ['Herramientas', 'Herramientas Manuales']
};

window.improgypRelacionadosDivision = function (lista, prod, clave) {
    const key = typeof clave === 'function' ? clave : function (p) { return (p && (p.codigo || p.nombre)) || ''; };
    const cat = prod && prod.categoria ? prod.categoria : '';
    const parejas = window.improgypParejasKit[cat] || [];
    if (!prod || !parejas.length) return [];
    const norm = function (s) {
        return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    };
    const origen = norm((prod.nombre || '') + ' ' + cat);
    const puentes = [
        { cuando: ['taladro'], busca: ['taladro', 'broca', 'percutor'] },
        { cuando: ['bateria', 'inalambric'], busca: ['bateria', 'cargador'] },
        { cuando: ['lijadora', 'lija'], busca: ['lijadora', 'lija'] },
        { cuando: ['amoladora', 'pulidora'], busca: ['amoladora', 'desbaste', 'flap', 'disco de corte', 'disco corte'] },
        { cuando: ['atornillador'], busca: ['atornillador', 'tornillo'] },
        { cuando: ['clavadora'], busca: ['clavadora', 'clavo'] },
        { cuando: ['cinta'], busca: ['cinta'] },
        { cuando: ['aplicador'], busca: ['cinta de papel', 'cinta papel', 'cinta malla', 'cinta velo'] },
        { cuando: ['pulveriz'], busca: ['pulveriz'] },
        { cuando: ['silicon', 'calafateo'], busca: ['silicon'] },
        { cuando: ['sierra', 'tronzadora', 'cortador', 'cortadora'], busca: ['disco de corte', 'disco corte', 'sierra'] },
        { cuando: ['estilete'], busca: ['estilete'] },
        { cuando: ['laser'], busca: ['laser'] }
    ];
    const busca = [];
    puentes.forEach(function (puente) {
        if (!puente.cuando.some(function (w) { return origen.indexOf(w) !== -1; })) return;
        puente.busca.forEach(function (w) { if (busca.indexOf(w) === -1) busca.push(w); });
    });
    if (!busca.length) return [];
    const puntaje = function (nombre) {
        let n = 0;
        busca.forEach(function (w) {
            if (nombre.indexOf(w) === -1) return;
            n += (w === 'bateria' || w === 'cargador') ? 1 : 2;
        });
        return n;
    };
    return (lista || []).filter(function (p) {
        return key(p) !== key(prod) && parejas.indexOf(p.categoria) !== -1 && puntaje(norm(p.nombre)) > 0;
    }).sort(function (a, b) {
        const d = puntaje(norm(b.nombre)) - puntaje(norm(a.nombre));
        if (d) return d;
        return norm(a.nombre).localeCompare(norm(b.nombre), 'es');
    }).slice(0, 2);
};
const isLanding = <?= $is_shop ? 'false' : 'true' ?>;
const MEGA_LAST_DIV_KEY = 'improgyp_mega_last_div';

function isMegaMenuMobile() {
    return window.matchMedia('(max-width: 767px)').matches;
}

const MEGA_DOS_COLUMNAS_DESDE = 9;

function enlacesVisiblesDivision(mapping) {
    const links = [].concat(mapping.linksLeft || mapping.catsLeft || [], mapping.linksRight || mapping.catsRight || []);
    return links.map(item => {
        if (typeof item === 'string') return { name: item, linkType: 'category', linkValue: item };
        return item || {};
    }).filter(item => String(item.name || item.linkValue || '').trim().toLowerCase() !== 'nuevo enlace');
}

function enlaceDirectoDivision(catId) {
    const mapping = (window.categoryDivisionMap || {})[catId];
    if (!mapping) return null;
    const links = enlacesVisiblesDivision(mapping);
    if (links.length !== 1) return null;
    const item = links[0];
    const name = String(item.name || item.linkValue || '').trim().toLowerCase();
    const title = String(mapping.title || '').trim().toLowerCase();
    if (!name || name !== title) return null;
    return item;
}

function marcarTabDivision(catId) {
    document.querySelectorAll('.sidebar-tab-btn').forEach(tab => tab.classList.remove('active'));
    const activeTab = document.getElementById('tab-' + catId);
    if (activeTab) activeTab.classList.add('active');
}

function buildCategoryContentHtml(catId) {
    const mapping = (window.categoryDivisionMap || {})[catId];
    if (!mapping || enlaceDirectoDivision(catId)) return '';
    const renderLinks = (links) => links.map(item => {
        const name = item.name || item.linkValue || '';
        const lt = item.linkType === 'search' ? 'search' : 'category';
        const lv = item.linkValue || name;
        return `<li><a href="#" class="submenu-item text-[15px] font-bold text-slate-500 hover:text-[#0E75AE] transition-all" data-link-type="${lt}" data-link-value="${String(lv).replace(/"/g, '&quot;')}" onclick="window.filterMegaMenuLinkFromEl(this, event)">${name}</a></li>`;
    }).join('');
    const bloque = (title, links) => {
        if (!links.length) return '';
        const heading = title
            ? `<h5 class="text-[14px] font-black text-[#1B263B] uppercase tracking-widest pb-1 border-b border-slate-100">${title}</h5>`
            : '';
        return `<div class="space-y-3">${heading}<ul class="space-y-2">${renderLinks(links)}</ul></div>`;
    };
    const links = enlacesVisiblesDivision(mapping);
    if (links.length >= MEGA_DOS_COLUMNAS_DESDE) {
        const mid = Math.ceil(links.length / 2);
        return bloque('', links.slice(0, mid)) + bloque('', links.slice(mid));
    }
    return bloque('', links);
}

function closeMegaAccordionItem(item) {
    if (!item) return;
    const panel = item.querySelector('.mega-accordion-panel');
    const trigger = item.querySelector('.mega-acc-chevron-btn');
    item.classList.remove('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
    if (panel) {
        panel.style.maxHeight = '0';
        panel.style.opacity = '0';
    }
}

function rememberMegaDivision(catId) {
    if (catId && isMegaMenuMobile()) {
        try { sessionStorage.setItem(MEGA_LAST_DIV_KEY, catId); } catch (e) { /* ignore */ }
    }
}

function openMegaAccordionItem(item, catId) {
    if (!item) return;
    rememberMegaDivision(catId);
    const inner = item.querySelector('[data-panel-content]');
    const panel = item.querySelector('.mega-accordion-panel');
    const trigger = item.querySelector('.mega-acc-chevron-btn');
    if (inner) inner.innerHTML = buildCategoryContentHtml(catId);
    item.classList.add('is-open');
    if (trigger) trigger.setAttribute('aria-expanded', 'true');
    if (!panel) return;
    panel.style.opacity = '1';
    panel.style.maxHeight = 'none';
    const targetHeight = panel.scrollHeight;
    panel.style.maxHeight = '0';
    requestAnimationFrame(() => {
        panel.style.maxHeight = targetHeight + 'px';
    });
}

function activarDivision(catId, event) {
    const directo = enlaceDirectoDivision(catId);
    if (directo) {
        filterMegaMenuLink(directo.linkType === 'search' ? 'search' : 'category', directo.linkValue || directo.name || '', event);
        return;
    }
    if (isMegaMenuMobile()) {
        toggleMegaAccordion(catId, event);
        return;
    }
    if (event) event.preventDefault();
    showCategoryContent(catId);
}

function toggleMegaAccordion(catId, event) {
    if (event) event.stopPropagation();
    const directo = enlaceDirectoDivision(catId);
    if (directo) {
        filterMegaMenuLink(directo.linkType === 'search' ? 'search' : 'category', directo.linkValue || directo.name || '', event);
        return;
    }
    if (!isMegaMenuMobile()) {
        showCategoryContent(catId);
        return;
    }
    const item = document.getElementById('mega-panel-' + catId)?.closest('.mega-accordion-item');
    if (!item) return;
    const wasOpen = item.classList.contains('is-open');
    document.querySelectorAll('.mega-accordion-item').forEach(el => closeMegaAccordionItem(el));
    if (!wasOpen) openMegaAccordionItem(item, catId);
}

function showCategoryContent(catId) {
    const mapping = (window.categoryDivisionMap || {})[catId];
    if (!mapping) return;
    if (isMegaMenuMobile()) {
        if (enlaceDirectoDivision(catId)) return;
        document.querySelectorAll('.mega-accordion-item').forEach(el => closeMegaAccordionItem(el));
        const item = document.getElementById('mega-panel-' + catId)?.closest('.mega-accordion-item');
        if (item) openMegaAccordionItem(item, catId);
        return;
    }
    if (enlaceDirectoDivision(catId)) return;
    const container = document.getElementById('megamenu-content-container');
    if (!container) return;
    const dosListas = enlacesVisiblesDivision(mapping).length >= MEGA_DOS_COLUMNAS_DESDE;
    container.classList.toggle('mega-centro-doble', dosListas);
    container.innerHTML = buildCategoryContentHtml(catId);
    const body = container.closest('.mega-menu-body');
    const panel = document.getElementById('improgyp-mega-menu');
    if (body) body.classList.toggle('mega-body-dos-listas', dosListas);
    if (panel) panel.classList.toggle('mega-panel-ancho', dosListas);
    marcarTabDivision(catId);
}

function irADivision(divId, event) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    const id = String(divId || '').trim();
    if (!id) return;
    hideMegaMenu();
    const armar = typeof window.improgypTiendaUrl === 'function' ? window.improgypTiendaUrl : null;
    window.location.href = armar ? armar('?div=' + encodeURIComponent(id)) : ('productos.php?div=' + encodeURIComponent(id));
}

function filterMegaMenuLinkFromEl(el, event) {
    if (!el) return;
    filterMegaMenuLink(el.getAttribute('data-link-type') || 'category', el.getAttribute('data-link-value') || '', event);
}

function filterMegaMenuLink(linkType, linkValue, event) {
    if (event) event.preventDefault();
    hideMegaMenu();
    const type = linkType === 'search' ? 'search' : 'category';
    const value = (linkValue || '').trim();
    if (!value) return;
    if (type === 'category') {
        if (isLanding) {
            window.location.href = improgypTiendaUrl('?cat=' + encodeURIComponent(value));
            return;
        }
        if (typeof window.filtrarCategoria === 'function') {
            window.filtrarCategoria(value);
            try {
                const url = new URL(window.location.href);
                url.searchParams.delete('div');
                url.searchParams.delete('q');
                url.searchParams.set('cat', value);
                history.replaceState(null, '', url.pathname + url.search + url.hash);
            } catch (e) {}
            return;
        }
        window.location.href = improgypTiendaUrl('?cat=' + encodeURIComponent(value));
            return;
        }
    if (isLanding) {
        window.location.href = improgypTiendaUrl('?q=' + encodeURIComponent(value));
                return;
            }
    const input = document.querySelector('.omni-input-field');
    if (input) {
        input.value = value;
        if (typeof window.filtrarPorTexto === 'function') window.filtrarPorTexto(value);
        } else {
        window.location.href = improgypTiendaUrl('?q=' + encodeURIComponent(value));
    }
}

function setMegaTriggerState(expanded) {
    document.querySelectorAll('[data-mega-trigger]').forEach(function (trigger) {
        trigger.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        trigger.classList.toggle('is-mega-open', expanded);
    });
}

function openMegaMenuMobile() {
    let item = null;
    try {
        const lastId = sessionStorage.getItem(MEGA_LAST_DIV_KEY);
        if (lastId) {
            item = document.querySelector('.mega-accordion-item[data-division-id="' + CSS.escape(lastId) + '"]');
        }
    } catch (e) { /* ignore */ }
    if (!item) item = document.querySelector('.mega-accordion-item');
    if (!item) return;
    document.querySelectorAll('.mega-accordion-item').forEach(el => closeMegaAccordionItem(el));
    const id = item.getAttribute('data-division-id') || window.megamenuFirstId;
    openMegaAccordionItem(item, id);
}

    function toggleMegaMenu(e) {
        if (e) e.stopPropagation();
        const menu = document.getElementById('improgyp-mega-menu');
        const arrow = document.getElementById('trigger-arrow');
    const backdrop = document.getElementById('mega-menu-backdrop');
    const shell = document.getElementById('improgyp-mega-shell');
    if (!menu) return;

    const willOpen = !menu.classList.contains('improgyp-mega-open');
    if (willOpen) {
        const wishlist = document.getElementById('wishlist-modal');
        if (wishlist && wishlist.classList.contains('show')) wishlist.classList.remove('show');

        menu.classList.remove('improgyp-mega-closed');
        menu.classList.add('improgyp-mega-open');
        menu.setAttribute('aria-hidden', 'false');
        if (shell) {
            shell.setAttribute('aria-hidden', 'false');
            shell.classList.add('is-open');
        }
        if (arrow) arrow.style.transform = 'rotate(180deg)';
        if (backdrop && isMegaMenuMobile()) {
            backdrop.classList.add('open');
            backdrop.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
        setMegaTriggerState(true);

        if (isMegaMenuMobile()) {
            document.querySelectorAll('.mega-accordion-item').forEach(function (el) { closeMegaAccordionItem(el); });
        } else {
            showCategoryContent(window.megamenuFirstId);
        }
        } else {
            hideMegaMenu();
        }
    }

    function hideMegaMenu() {
        const menu = document.getElementById('improgyp-mega-menu');
        const arrow = document.getElementById('trigger-arrow');
    const backdrop = document.getElementById('mega-menu-backdrop');
    const shell = document.getElementById('improgyp-mega-shell');
        if (menu) {
        menu.classList.remove('improgyp-mega-open');
        menu.classList.add('improgyp-mega-closed');
        menu.setAttribute('aria-hidden', 'true');
    }
    if (shell) {
        shell.setAttribute('aria-hidden', 'true');
        shell.classList.remove('is-open');
        }
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    if (backdrop) {
        backdrop.classList.remove('open');
        backdrop.setAttribute('aria-hidden', 'true');
    }
    setMegaTriggerState(false);
    document.querySelectorAll('.mega-accordion-item').forEach(function (el) { closeMegaAccordionItem(el); });
    if (!document.getElementById('wishlist-modal')?.classList.contains('show')) {
        document.body.style.overflow = '';
    }
}

window.toggleMegaMenu = toggleMegaMenu;
window.hideMegaMenu = hideMegaMenu;
window.showCategoryContent = showCategoryContent;
window.toggleMegaAccordion = toggleMegaAccordion;
window.irADivision = irADivision;
window.filterMegaMenuLinkFromEl = filterMegaMenuLinkFromEl;

    document.addEventListener('click', (e) => {
        const menu = document.getElementById('improgyp-mega-menu');
    const backdrop = document.getElementById('mega-menu-backdrop');
    if (!menu || !menu.classList.contains('improgyp-mega-open')) return;
    if (menu.contains(e.target)) return;
    if (backdrop && (e.target === backdrop || backdrop.contains(e.target))) {
                hideMegaMenu();
        return;
    }
    const clickedTrigger = Array.from(document.querySelectorAll('[data-mega-trigger]')).some(function (trigger) {
        return trigger.contains(e.target);
    });
    if (!clickedTrigger) {
        hideMegaMenu();
    }
}, true);

const improgypMegaMenuEl = document.getElementById('improgyp-mega-menu');
if (improgypMegaMenuEl) {
    improgypMegaMenuEl.addEventListener('click', (e) => e.stopPropagation());
}

if (document.getElementById('mega-menu-backdrop')) {
    document.getElementById('mega-menu-backdrop').addEventListener('click', hideMegaMenu);
}

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape' && e.key !== 'Esc') return;
    const menu = document.getElementById('improgyp-mega-menu');
    if (menu && menu.classList.contains('improgyp-mega-open')) hideMegaMenu();
});
</script>
<script src="js/header_config_live.js?v=<?= @filemtime(__DIR__ . '/../js/header_config_live.js') ?: 1 ?>" defer></script>

<?php include __DIR__ . '/cart_checkout_styles.php'; ?>
<?php include __DIR__ . '/cart_drawer.php'; ?>
<?php include __DIR__ . '/checkout_modal.php'; ?>
<div id="toast-container" aria-live="polite" aria-atomic="true"></div>
