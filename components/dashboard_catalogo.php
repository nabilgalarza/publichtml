<?php
/**
 * Vista Catálogo del dashboard.
 * Espera: $pdo, $csrf_token, $catalogo_local, $categorias_maestras, $marcas_admin,
 *         $categorias_admin, $_SESSION, $_GET, helpers getCleanImgUrl.
 */
require_once dirname(__DIR__) . '/lib/catalogo_variantes.php';
require_once dirname(__DIR__) . '/lib/checkout_helpers.php';
$mostrar_precios_tienda = improgyp_mostrar_precios();
?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'csv_procesado'): 
                $upd = (int)($_GET['upd'] ?? 0);
                $new = (int)($_GET['new'] ?? 0);
                $err = (int)($_GET['err'] ?? 0);
                $img_ok = (int)($_GET['img_ok'] ?? 0);
                $img_sin = (int)($_GET['img_sin'] ?? 0);
                $img_staged = (int)($_GET['img_staged'] ?? 0);
            ?>
                <div class="bg-[#1B263B]/10 border border-[#1B263B]/30 text-[#1B263B] p-5 rounded-2xl mb-6 text-sm font-bold flex items-center gap-4 relative z-10 w-full animate-in fade-in slide-in-from-top-4 duration-500 shadow-sm">
                    <div class="w-10 h-10 rounded-full bg-[#1B263B]/20 flex items-center justify-center text-[#1B263B] text-lg shadow-inner"><i class="fa-solid fa-circle-check"></i></div>
                    <div>
                        <p class="text-slate-900">Sincronización de Catálogo Completa</p>
                        <p class="text-[10px] uppercase tracking-widest text-[#1B263B]/70 font-black mt-0.5">
                            <?= $upd ?> Actualizados | <?= $new ?> Nuevos | <span class="<?= $err > 0 ? 'text-rose-500' : '' ?>"><?= $err ?> Errores</span>
                        </p>
                        <?php if ($img_staged > 0 || $img_ok > 0 || $img_sin > 0): ?>
                        <p class="text-[10px] uppercase tracking-widest text-slate-500 font-bold mt-1">
                            Fotos subidas: <?= $img_staged ?> · Con imagen en CSV: <?= $img_ok ?><?php if ($img_sin > 0): ?> · <span class="text-amber-600">Sin imagen: <?= $img_sin ?></span><?php endif; ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'bulk_csv_confirm'):
                $bulkConfirm = $_SESSION['bulk_csv_needs_confirm'] ?? ['filas_con_id' => 0, 'filas_datos' => 0];
            ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-900 p-5 rounded-2xl mb-6 text-sm font-bold relative z-10 w-full">
                    <p class="font-black">Importación detenida: el CSV trae columna ID</p>
                    <p class="text-[11px] mt-1 font-medium">Hay <?= (int) ($bulkConfirm['filas_con_id'] ?? 0) ?> filas con ID &gt; 0 (de <?= (int) ($bulkConfirm['filas_datos'] ?? 0) ?> productos). Eso <strong>actualiza</strong> productos existentes, no crea productos nuevos. Abre «Actualización masiva», marca la casilla de confirmación y vuelve a importar — o quita la columna ID para solo altas por código.</p>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'eliminado_masivo'): ?>
                <div class="bg-rose-50 border border-rose-100 text-rose-500 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-2 relative z-10 w-full animate-in fade-in slide-in-from-top-4 duration-500">
                    <i class="fa-solid fa-trash-can"></i> Los productos seleccionados han sido eliminados del catálogo.
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'precios'): ?>
                <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-3 relative z-10 w-full">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span><?= improgyp_mostrar_precios() ? 'Los precios vuelven a verse en la tienda. Hay que volver a publicar para que el cambio salga en el sitio público.' : 'Precios ocultos en la tienda. Siguen guardados en cada producto.' ?></span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'guardado'): ?>
                <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-3 relative z-10 w-full">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span>Producto guardado y catálogo público actualizado.</span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['err']) && ($_GET['err'] === 'variantes' || $_GET['err'] === 'producto')): ?>
                <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-3 relative z-10 w-full">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= htmlspecialchars($_GET['detail'] ?? 'No se pudo guardar el producto.') ?></span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'sync_json'): ?>
                <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-3 relative z-10 w-full">
                    <i class="fa-solid fa-database text-emerald-600"></i>
                    <span>Catálogo importado desde catalogo.json — <?= (int) ($_GET['ins'] ?? 0) ?> nuevos, <?= (int) ($_GET['upd'] ?? 0) ?> actualizados. IA y panel listos.</span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['err']) && $_GET['err'] === 'sync_json'): ?>
                <div class="bg-rose-50 border border-rose-100 text-rose-700 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-3 relative z-10 w-full">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= htmlspecialchars($_GET['detail'] ?? 'No se pudo importar catalogo.json') ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($mostrar_banner_sync_json)): ?>
                <div class="bg-[#0E75AE]/10 border border-[#0E75AE]/25 text-slate-800 p-5 rounded-2xl mb-6 text-sm relative z-10 w-full flex flex-col md:flex-row md:items-center gap-4">
                    <div class="flex-1">
                        <p class="font-black flex items-center gap-2 text-[#1B263B]">
                            <i class="fa-solid fa-cloud-arrow-up text-[#0E75AE]"></i>
                            Despliegue Hostinger: importar catálogo a la base de datos
                        </p>
                        <p class="text-[11px] mt-1 text-slate-600 font-medium">
                            Hay <strong><?= (int) $catalogo_json_count ?></strong> productos en <code class="text-[10px] bg-white/80 px-1 rounded">catalogo.json</code> (la tienda ya los muestra).
                            Importa una vez para activar el asesor IA, el panel y los pedidos sin dump SQL.
                        </p>
                    </div>
                    <form method="POST" action="dashboard.php?view=catalogo" class="shrink-0">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="sync_catalogo_json">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#0E75AE] hover:bg-[#1B263B] text-white font-black text-[11px] uppercase tracking-wide rounded-xl transition-colors">
                            <i class="fa-solid fa-file-import"></i> Importar desde catalogo.json
                        </button>
                    </form>
                </div>
            <?php endif; ?>
            <?php
                $megamenu_orphan_n = (int) ($_SESSION['megamenu_orphan_count'] ?? 0);
                if ($megamenu_orphan_n > 0):
                    $megamenu_orphan_sample = $_SESSION['megamenu_orphan_list'] ?? [];
            ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-950 p-5 rounded-2xl mb-6 text-sm relative z-10 w-full flex flex-col md:flex-row md:items-center gap-4">
                    <div class="flex-1">
                        <p class="font-black flex items-center gap-2">
                            <i class="fa-solid fa-sitemap text-amber-600"></i>
                            <?= $megamenu_orphan_n ?> categoría<?= $megamenu_orphan_n === 1 ? '' : 's' ?> no aparecen en «Explorar Divisiones»
                        </p>
                        <p class="text-[11px] mt-1 text-amber-900/90 font-medium">
                            Los productos ya están en la tienda; el megamenú es independiente. Enlázalas en un clic y luego guarda el menú.
                            <?php if (!empty($megamenu_orphan_sample)): ?>
                                <span class="block mt-1 text-[10px] text-amber-800/80">Ej.: <?= htmlspecialchars(implode(', ', array_slice($megamenu_orphan_sample, 0, 4)), ENT_QUOTES, 'UTF-8') ?><?= count($megamenu_orphan_sample) > 4 ? '…' : '' ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <a href="dashboard.php?view=apariencia&sub=megamenu#mm-orphans-panel" class="shrink-0 inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-black text-[11px] uppercase tracking-wide rounded-xl transition-colors">
                        <i class="fa-solid fa-wand-magic-sparkles"></i> Sincronizar menú
                    </a>
                </div>
            <?php endif; ?>
            <form method="POST" action="dashboard.php?view=catalogo" class="glass-card p-4 mb-6 relative z-10 flex flex-col sm:flex-row sm:items-center gap-3">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="guardar_mostrar_precios">
                <label class="flex items-center gap-3 cursor-pointer">
                    <input type="checkbox" name="mostrar_precios" value="1" class="w-4 h-4 accent-[#1B263B]" onchange="this.form.submit()" <?= $mostrar_precios_tienda ? 'checked' : '' ?>>
                    <span class="text-sm font-black text-slate-800">Mostrar precios en la tienda</span>
                </label>
                <p class="text-[11px] text-slate-500 font-medium sm:ml-auto">Apagado para toda la tienda. Cada precio sigue guardado en su producto.</p>
            </form>
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 relative z-10">
                
                <div class="glass-card p-6 h-fit xl:sticky xl:top-6 xl:self-start xl:max-h-[calc(100dvh-7rem)] xl:overflow-y-auto custom-scrollbar hover:border-[#1B263B]/40 transition-colors" id="panel-form-producto">
                    <h2 id="titulo-form-prod" class="text-lg font-black text-slate-900 mb-1 flex items-center gap-2">
                        <i class="fa-solid fa-plus text-[#1B263B]"></i> Subir Producto
                    </h2>
                    <p class="text-[10px] text-slate-500 font-medium mb-4 leading-relaxed">Piloto <strong>Llave mixta cromada</strong>: elige <em>Con medidas</em>, carga variantes (medida + código) y galería de uso en el padre.</p>
                    
                    <form method="POST" action="dashboard.php?view=catalogo" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" id="form-action" value="crear_producto">
                        <input type="hidden" name="id_producto" id="form-id-prod" value="0">
                        <input type="hidden" name="imagen_actual" id="form-imagen-actual" value="">
                        <input type="hidden" name="imagenes_extra_actual" id="form-imagenes-extra" value="[]">
                        
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Tipo de producto</label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer has-[:checked]:border-[#1B263B] has-[:checked]:bg-[#1B263B]/5">
                                    <input type="radio" name="tipo_producto" value="simple" id="tipo-simple" class="text-[#1B263B]" checked onchange="toggleTipoProductoForm()">
                                    <span class="text-[11px] font-black uppercase">Simple</span>
                                </label>
                                <label class="flex items-center gap-2 p-3 rounded-xl border border-slate-200 cursor-pointer has-[:checked]:border-[#1B263B] has-[:checked]:bg-[#1B263B]/5">
                                    <input type="radio" name="tipo_producto" value="variable" id="tipo-variable" class="text-[#1B263B]" onchange="toggleTipoProductoForm()">
                                    <span class="text-[11px] font-black uppercase">Con medidas</span>
                                </label>
                            </div>
                            <p class="text-[10px] text-slate-400 mt-1 font-medium">Ej. llave mixta: una ficha, muchos códigos por medida.</p>
                        </div>

                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Nombre del Producto</label>
                            <input type="text" name="nombre" id="form-nombre" required class="w-full premium-input rounded-lg px-3 py-2.5 text-sm" placeholder="Ej: Atornillador Gypsum...">
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div id="wrap-form-codigo">
                                <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Código (SKU)</label>
                                <input type="text" name="codigo" id="form-codigo" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm" placeholder="Ej: 20MDSG20V">
                            </div>
                            <div>
                                <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Marca</label>
                                <input type="text" name="marca" id="form-marca" list="marca-list" autocomplete="off" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm" placeholder="Ej: MAXXT">
                                <datalist id="marca-list">
                                    <?php foreach($marcas_admin as $m): ?>
                                        <option value="<?= $m ?>">
                                    <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>
                        
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Categoría (Selecciona o Escribe una Nueva)</label>
                            <input type="text" name="categoria" id="form-categoria" list="cat-list" required autocomplete="off" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm" placeholder="Escribe o selecciona...">
                            <datalist id="cat-list">
                                <?php foreach($nombres_categorias as $cat): ?>
                                    <option value="<?= $cat ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div id="bloque-presentaciones">
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Presentaciones y Precios</label>
                            <div id="contenedor-presentaciones" class="space-y-2 mb-2">
                                <!-- Filas dinámicas aquí -->
                            </div>
                            <button type="button" onclick="agregarFilaPresentacion()" class="w-full py-2 border-2 border-dashed border-slate-200 rounded-lg text-slate-400 hover:border-[#1B263B] hover:text-[#1B263B] transition-all text-[11px] font-black uppercase tracking-widest flex items-center justify-center gap-2">
                                <i class="fa-solid fa-plus text-[10px]"></i> Añadir Opción
                            </button>
                        </div>

                        <div id="bloque-variantes" class="hidden">
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Variantes (medida + código)</label>
                            <div id="contenedor-variantes" class="space-y-2 mb-2"></div>
                            <button type="button" onclick="agregarFilaVariante()" class="w-full py-2 border-2 border-dashed border-slate-200 rounded-lg text-slate-400 hover:border-[#0E75AE] hover:text-[#0E75AE] transition-all text-[11px] font-black uppercase tracking-widest flex items-center justify-center gap-2">
                                <i class="fa-solid fa-plus text-[10px]"></i> Añadir medida
                            </button>
                        </div>

                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Descripción Larga</label>
                            <textarea name="desc_larga" id="form-desc" rows="3" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm"></textarea>
                        </div>

                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Foto principal</label>
                            <input type="file" name="foto" accept="image/*" class="w-full premium-input rounded-lg px-3 py-2 text-slate-500 text-xs file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-black file:bg-[#1B263B]/10 file:text-[#1B263B] hover:file:bg-[#1B263B]/20">
                        </div>
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Galería (fotos de uso)</label>
                            <input type="file" name="fotos_extra[]" accept="image/*" multiple class="w-full premium-input rounded-lg px-3 py-2 text-slate-500 text-xs file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-black file:bg-[#0E75AE]/10 file:text-[#0E75AE] hover:file:bg-[#0E75AE]/20">
                            <div id="preview-imagenes-extra" class="flex flex-wrap gap-2 mt-2"></div>
                        </div>

                        <div class="flex gap-2 pt-2">
                            <button type="submit" id="btn-submit-prod" class="flex-1 bg-[#1B263B] text-white hover:bg-[#0E75AE] font-bold py-3 rounded-xl transition-colors">Guardar Producto</button>
                            <button type="button" id="btn-cancel-prod" onclick="limpiarFormProd()" class="hidden bg-slate-700 text-white hover:bg-slate-600 font-bold py-3 px-4 rounded-xl transition-colors" title="Cancelar">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="xl:col-span-2 glass-card overflow-hidden flex flex-col hover:border-[#1B263B]/40 transition-colors">
                    <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex flex-col md:flex-row gap-4 items-center relative">
                        <!-- Barra de Acciones Masivas (Oculta por defecto) -->
                        <div id="bulk-actions-bar" class="absolute inset-0 bg-white z-20 px-6 flex items-center justify-between transition-all opacity-0 pointer-events-none translate-y-2">
                            <div class="flex items-center gap-4">
                                <span class="text-xs font-black text-slate-400 uppercase tracking-widest"><span id="selected-count" class="text-[#1B263B]">0</span> Seleccionados</span>
                                <button type="button" onclick="deseleccionarTodo()" class="text-[10px] font-bold text-slate-400 hover:text-slate-600 uppercase tracking-widest">Deshacer</button>
                            </div>
                            <form method="POST" action="dashboard.php?view=catalogo" id="form-bulk-delete" onsubmit="return confirm('¿Eliminar todos los productos seleccionados? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                <input type="hidden" name="action" value="eliminar_masivo">
                                <div id="bulk-ids-container"></div>
                                <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white px-4 py-2 rounded-lg text-xs font-black flex items-center gap-2 transition-all active:scale-95">
                                    <i class="fa-solid fa-trash-can"></i> Eliminar en Lote
                                </button>
                            </form>
                        </div>

                        <div class="relative flex-1 w-full">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                <i class="fa-solid fa-magnifying-glass text-slate-400"></i>
                            </div>
                            <input type="text" id="buscador-inventario" onkeyup="filtrarInventario()" class="w-full bg-white border border-slate-200 rounded-lg pl-10 pr-4 py-2.5 text-slate-700 text-sm focus:border-[#1B263B] outline-none transition-colors" placeholder="Buscar producto por nombre o categoría...">
                        </div>
                        <button type="button" onclick="abrirModalCats()" class="whitespace-nowrap bg-white border border-slate-200 text-slate-600 hover:text-[#1B263B] hover:border-[#1B263B] px-4 py-2.5 rounded-lg text-xs font-black uppercase tracking-widest transition-all flex items-center gap-2 shadow-sm">
                            <i class="fa-solid fa-tags text-[#1B263B]"></i> Gestionar Categorías
                        </button>
                        <button type="button" onclick="abrirModalMarcas()" class="whitespace-nowrap bg-white border border-slate-200 text-slate-600 hover:text-[#1B263B] hover:border-[#1B263B] px-4 py-2.5 rounded-lg text-xs font-black uppercase tracking-widest transition-all flex items-center gap-2 shadow-sm">
                            <i class="fa-solid fa-copyright text-[#1B263B]"></i> Gestionar Marcas
                        </button>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left" id="tabla-inventario">
                            <thead class="text-slate-500 border-b border-slate-100 bg-slate-50/50 text-xs uppercase tracking-wider font-black">
                                <tr>
                                    <th class="p-4 w-12 text-center">
                                        <input type="checkbox" id="check-all" onchange="seleccionarTodos(this.checked)" class="w-4 h-4 rounded border-slate-300 text-[#1B263B] focus:ring-[#1B263B]">
                                    </th>
                                    <th class="p-4 w-20 text-center">Estado</th>
                                    <th class="p-4 w-24">Imagen</th>
                                    <th class="p-4">Información del Producto</th>
                                    <th class="p-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach($catalogo_local as $p): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="p-4 text-center align-middle">
                                        <input type="checkbox" name="select_prod" value="<?= $p['id'] ?>" onchange="actualizarSeleccion()" class="check-prod w-4 h-4 rounded border-slate-300 text-[#1B263B] focus:ring-[#1B263B]">
                                    </td>
                                    <td class="p-4 text-center align-middle">
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" class="sr-only peer" <?= $p['publicado'] ? 'checked' : '' ?> onchange="togglePublicado(<?= $p['id'] ?>, this.checked ? 1 : 0)">
                                            <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-[#1B263B] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                                        </label>
                                    </td>
                                    <td class="p-4 align-middle">
                                        <div class="w-12 h-12 bg-white rounded-lg flex items-center justify-center p-1 border border-slate-100">
                                            <img src="<?= getCleanImgUrl($p['imagen_url']) ?>" class="max-h-full max-w-full object-contain" onerror="this.onerror=null; this.src='favicon-app.png';">
                                        </div>
                                    </td>
                                    <td class="p-4 align-middle">
                                        <p class="font-black text-slate-900 text-[15px] flex items-center gap-2 flex-wrap">
                                            <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (($p['tipo'] ?? 'simple') === 'variable'): ?>
                                                <span class="text-[9px] font-black uppercase tracking-widest bg-[#0E75AE]/10 text-[#0E75AE] px-2 py-0.5 rounded-full">Con medidas</span>
                                            <?php endif; ?>
                                        </p>
                                        <p class="text-xs text-slate-500 font-bold uppercase tracking-tight">
                                            <?= htmlspecialchars($p['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            <?php
                                                if (($p['tipo'] ?? 'simple') === 'variable') {
                                                    $nv = count(improgyp_catalogo_variantes_listar_admin($pdo, (int) $p['id']));
                                                    echo " <span class='text-[#1B263B]/60 ml-2'>· {$nv} variantes</span>";
                                                } elseif (!empty($p['codigo'])) {
                                                    echo " <span class='text-[#1B263B]/60 ml-2'>· ID: " . htmlspecialchars($p['codigo'], ENT_QUOTES, 'UTF-8') . "</span>";
                                                }
                                            ?>
                                        </p>
                                    </td>
                                    <td class="p-4 align-middle text-right space-x-2 whitespace-nowrap">
                                        <?php 
                                            // Lógica segura para pasar datos a JS sin romper el template
                                            $varsAdmin = [];
                                            if (($p['tipo'] ?? 'simple') === 'variable') {
                                                foreach (improgyp_catalogo_variantes_listar_admin($pdo, (int) $p['id']) as $vr) {
                                                    $varsAdmin[] = [
                                                        'etiqueta' => $vr['etiqueta'],
                                                        'codigo' => $vr['codigo'],
                                                        'precio' => $vr['precio'] !== null ? (string) $vr['precio'] : '',
                                                        'orden' => (int) $vr['orden'],
                                                    ];
                                                }
                                            }
                                            $js_prod = [
                                                'id' => $p['id'],
                                                'tipo' => $p['tipo'] ?? 'simple',
                                                'nombre' => $p['nombre'],
                                                'codigo' => $p['codigo'],
                                                'marca' => $p['marca'],
                                                'categoria' => $p['categoria'],
                                                'presRaw' => $p['presentaciones_raw'],
                                                'desc' => $p['desc_larga'],
                                                'imagen' => $p['imagen_url'],
                                                'imagenesExtra' => improgyp_imagenes_extra_decode($p['imagenes_extra'] ?? null),
                                                'variantes' => $varsAdmin,
                                            ];
                                            $json_prod = htmlspecialchars(json_encode($js_prod), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <button type="button" 
                                                 onclick="editarProductoDesdeJSON(this.dataset.prod)" 
                                                 data-prod='<?= $json_prod ?>'
                                                 class="w-8 h-8 bg-blue-500/10 text-blue-400 rounded-lg hover:bg-blue-500 hover:text-white transition-colors">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form method="POST" action="dashboard.php?view=catalogo" onsubmit="return confirm('¿Eliminar producto permanentemente?');" class="inline-block">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="action" value="eliminar_producto">
                                            <input type="hidden" name="id_producto" value="<?= $p['id'] ?>">
                                            <button type="submit" class="w-8 h-8 bg-rose-500/10 text-rose-400 rounded-lg hover:bg-rose-500 hover:text-white transition-colors">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <script>
                function filtrarInventario() {
                    let input = document.getElementById("buscador-inventario");
                    // Normalizar: eliminar tildes y convertir a minúsculas
                    let filter = input.value.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
                    let rows = document.querySelectorAll("#tabla-inventario tbody tr");
                    rows.forEach(row => {
                        let text = row.innerText.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
                        row.style.display = text.includes(filter) ? "" : "none";
                    });
                }

                function seleccionarTodos(checked) {
                    const checks = document.querySelectorAll('.check-prod');
                    checks.forEach(c => {
                        if (c.closest('tr').style.display !== 'none') {
                            c.checked = checked;
                        }
                    });
                    actualizarSeleccion();
                }

                function deseleccionarTodo() {
                    document.getElementById('check-all').checked = false;
                    seleccionarTodos(false);
                }

                function actualizarSeleccion() {
                    const checks = document.querySelectorAll('.check-prod:checked');
                    const bar = document.getElementById('bulk-actions-bar');
                    const count = document.getElementById('selected-count');
                    const container = document.getElementById('bulk-ids-container');
                    
                    count.innerText = checks.length;
                    container.innerHTML = '';
                    
                    if (checks.length > 0) {
                        bar.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-2');
                        checks.forEach(c => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'ids_productos[]';
                            input.value = c.value;
                            container.appendChild(input);
                        });
                    } else {
                        bar.classList.add('opacity-0', 'pointer-events-none', 'translate-y-2');
                    }
                }

                async function togglePublicado(id, estado) { 
                    const formData = new URLSearchParams(); 
                    formData.append('action', 'toggle_publicado'); 
                    formData.append('csrf_token', '<?= $csrf_token ?>'); 
                    formData.append('id_producto', id); 
                    formData.append('estado', estado); 
                    
                    try {
                        let response = await fetch('dashboard.php?view=catalogo', { method: 'POST', body: formData });
                        if (!response.ok) throw new Error('Error en red');
                    } catch (e) {
                        console.error("Falla de sincronización:", e);
                    }
                } 

                function parseLineaPresentacion(linea) {
                    const i = linea.indexOf(':');
                    if (i === -1) {
                        return { opcion: linea.trim(), precio: '' };
                    }
                    return {
                        opcion: linea.slice(0, i).trim(),
                        precio: linea.slice(i + 1).trim()
                    };
                }

                function agregarFilaPresentacion(opcion = '', precio = '') {
                    const cont = document.getElementById('contenedor-presentaciones');
                    const div = document.createElement('div');
                    div.className = 'flex gap-2 animate-in fade-in slide-in-from-left-2 duration-300';

                    const inputOpcion = document.createElement('input');
                    inputOpcion.type = 'text';
                    inputOpcion.name = 'pres_opcion[]';
                    inputOpcion.value = opcion;
                    inputOpcion.placeholder = 'Ej. Presentación única, Sin maleta o 18"';
                    inputOpcion.required = !document.getElementById('tipo-variable').checked;
                    inputOpcion.className = 'flex-1 premium-input rounded-lg px-3 py-2 text-xs font-bold';

                    const wrapPrecio = document.createElement('div');
                    wrapPrecio.className = 'relative w-20';
                    const spanPrecio = document.createElement('span');
                    spanPrecio.className = 'absolute left-2 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]';
                    spanPrecio.textContent = '$';
                    const inputPrecio = document.createElement('input');
                    inputPrecio.type = 'text';
                    inputPrecio.name = 'pres_precio[]';
                    inputPrecio.value = precio;
                    inputPrecio.placeholder = '0.00';
                    inputPrecio.className = 'w-full premium-input rounded-lg pl-5 pr-2 py-2 text-xs font-bold';
                    wrapPrecio.appendChild(spanPrecio);
                    wrapPrecio.appendChild(inputPrecio);

                    const btnEliminar = document.createElement('button');
                    btnEliminar.type = 'button';
                    btnEliminar.className = 'w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-400 hover:bg-rose-500 hover:text-white rounded-lg transition-all border border-rose-100';
                    btnEliminar.addEventListener('click', () => eliminarFilaPresentacion(btnEliminar));
                    btnEliminar.innerHTML = '<i class="fa-solid fa-trash-can text-[10px]"></i>';

                    div.appendChild(inputOpcion);
                    div.appendChild(wrapPrecio);
                    div.appendChild(btnEliminar);
                    cont.appendChild(div);
                }

                function eliminarFilaPresentacion(btn) {
                    btn.closest('div').remove();
                }

                function toggleTipoProductoForm() {
                    const esVar = document.getElementById('tipo-variable').checked;
                    document.getElementById('bloque-presentaciones').classList.toggle('hidden', esVar);
                    document.getElementById('bloque-variantes').classList.toggle('hidden', !esVar);
                    const wrapCodigo = document.getElementById('wrap-form-codigo');
                    if (wrapCodigo) {
                        wrapCodigo.classList.toggle('hidden', esVar);
                        if (esVar) document.getElementById('form-codigo').value = '';
                    }
                    document.querySelectorAll('#contenedor-presentaciones input[name="pres_opcion[]"]').forEach((inp) => {
                        inp.required = !esVar;
                    });
                    if (!esVar && document.getElementById('contenedor-presentaciones').children.length === 0) {
                        agregarFilaPresentacion();
                    }
                    if (esVar && document.getElementById('contenedor-variantes').children.length === 0) {
                        agregarFilaVariante();
                    }
                }

                function agregarFilaVariante(etiqueta = '', codigo = '', precio = '', orden = '') {
                    const cont = document.getElementById('contenedor-variantes');
                    const div = document.createElement('div');
                    div.className = 'grid grid-cols-12 gap-1 items-center';
                    const ord = orden !== '' ? orden : cont.children.length;
                    div.innerHTML = `
                        <input type="hidden" name="var_orden[]" value="${ord}">
                        <input type="text" name="var_etiqueta[]" value="${etiqueta.replace(/"/g, '&quot;')}" placeholder="8 mm" required class="col-span-3 premium-input rounded-lg px-2 py-1.5 text-[11px] font-bold">
                        <input type="text" name="var_codigo[]" value="${codigo.replace(/"/g, '&quot;')}" placeholder="20LLAVMIX08" required class="col-span-5 premium-input rounded-lg px-2 py-1.5 text-[11px] font-bold">
                        <div class="col-span-3 relative">
                            <span class="absolute left-2 top-1/2 -translate-y-1/2 text-slate-300 text-[9px]">$</span>
                            <input type="text" name="var_precio[]" value="${precio.replace(/"/g, '&quot;')}" placeholder="0.00" class="w-full premium-input rounded-lg pl-4 pr-1 py-1.5 text-[11px] font-bold">
                        </div>
                        <button type="button" class="col-span-1 w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-400 rounded-lg border border-rose-100" title="Quitar"><i class="fa-solid fa-trash-can text-[9px]"></i></button>
                    `;
                    div.querySelector('button').addEventListener('click', () => div.remove());
                    cont.appendChild(div);
                }

                function renderPreviewImagenesExtra(paths) {
                    const wrap = document.getElementById('preview-imagenes-extra');
                    if (!wrap) return;
                    wrap.innerHTML = '';
                    (paths || []).forEach((path, idx) => {
                        const chip = document.createElement('div');
                        chip.className = 'relative group';
                        chip.innerHTML = `
                            <img src="${path}" class="w-12 h-12 object-cover rounded-lg border border-slate-200" onerror="this.src='favicon-app.png'">
                            <button type="button" class="absolute -top-1 -right-1 w-5 h-5 bg-rose-500 text-white rounded-full text-[9px] opacity-0 group-hover:opacity-100" title="Quitar">&times;</button>
                        `;
                        chip.querySelector('button').addEventListener('click', () => {
                            paths.splice(idx, 1);
                            document.getElementById('form-imagenes-extra').value = JSON.stringify(paths);
                            renderPreviewImagenesExtra(paths);
                        });
                        wrap.appendChild(chip);
                    });
                }

                function limpiarFormProd() {
                    document.getElementById('form-action').value = 'crear_producto';
                    document.getElementById('form-id-prod').value = 0;
                    document.getElementById('form-nombre').value = '';
                    document.getElementById('form-codigo').value = '';
                    document.getElementById('form-marca').value = '';
                    document.getElementById('form-categoria').value = '';
                    document.getElementById('form-desc').value = '';
                    document.getElementById('contenedor-presentaciones').innerHTML = '';
                    document.getElementById('contenedor-variantes').innerHTML = '';
                    agregarFilaPresentacion();
                    document.getElementById('tipo-simple').checked = true;
                    toggleTipoProductoForm();
                    document.getElementById('btn-submit-prod').innerText = 'Guardar Producto';
                    document.getElementById('btn-cancel-prod').classList.add('hidden');
                    document.getElementById('form-imagen-actual').value = '';
                    document.getElementById('form-imagenes-extra').value = '[]';
                    renderPreviewImagenesExtra([]);
                }

                function editarProductoDesdeJSON(jsonStr) {
                    try {
                        if (!jsonStr) return;
                        const p = JSON.parse(jsonStr);
                        editarProducto(p);
                    } catch(e) { 
                        console.error("Error al cargar producto para editar:", e, jsonStr); 
                        alert("Error al cargar los datos del producto."); 
                    }
                }

                function editarProducto(p) { 
                    document.getElementById('form-action').value = 'editar_producto'; 
                    document.getElementById('form-id-prod').value = p.id; 
                    document.getElementById('form-nombre').value = p.nombre || '';
                    document.getElementById('form-codigo').value = p.tipo === 'variable' ? '' : (p.codigo || '');
                    document.getElementById('form-marca').value = p.marca || '';
                    document.getElementById('form-categoria').value = p.categoria || '';
                    document.getElementById('form-desc').value = p.desc || '';
                    document.getElementById('form-imagen-actual').value = p.imagen || '';
                    const extra = Array.isArray(p.imagenesExtra) ? p.imagenesExtra : [];
                    document.getElementById('form-imagenes-extra').value = JSON.stringify(extra);
                    renderPreviewImagenesExtra(extra);

                    const esVar = p.tipo === 'variable';
                    document.getElementById(esVar ? 'tipo-variable' : 'tipo-simple').checked = true;
                    toggleTipoProductoForm();

                    const cont = document.getElementById('contenedor-presentaciones');
                    cont.innerHTML = '';
                    if (p.presRaw) {
                        p.presRaw.split('\n').forEach(linea => {
                            if (linea.trim()) {
                                const { opcion, precio } = parseLineaPresentacion(linea);
                                agregarFilaPresentacion(opcion, precio);
                            }
                        });
                    }
                    if (!esVar && cont.innerHTML === '') agregarFilaPresentacion();

                    const contV = document.getElementById('contenedor-variantes');
                    contV.innerHTML = '';
                    if (esVar && Array.isArray(p.variantes)) {
                        p.variantes.forEach((v, i) => {
                            agregarFilaVariante(v.etiqueta || '', v.codigo || '', v.precio || '', v.orden ?? i);
                        });
                    }
                    if (esVar && contV.children.length === 0) agregarFilaVariante();

                    document.getElementById('btn-submit-prod').innerText = 'Actualizar Producto';
                    document.getElementById('btn-cancel-prod').classList.remove('hidden');
                    document.getElementById('panel-form-producto').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }

                document.addEventListener('DOMContentLoaded', () => {
                    if (document.getElementById('contenedor-presentaciones') && document.getElementById('contenedor-presentaciones').innerHTML === '') {
                        agregarFilaPresentacion();
                    }
                    toggleTipoProductoForm();
                });
            </script>
        
