<?php
/**
 * Modales del catálogo (bulk CSV, categorías, marcas).
 * Incluir fuera de <main>. Espera: $csrf_token, $categorias_maestras, $marcas_admin.
 */
?>
    <!-- MODAL ACTUALIZACIÓN MASIVA -->
    <div id="modal-bulk" class="fixed inset-0 bg-white/80 backdrop-blur-xl z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
        <div class="bg-white border border-slate-100 rounded-[2.5rem] w-full max-w-xl mx-4 overflow-hidden transform scale-95 transition-all duration-300 shadow-2xl" id="modal-bulk-content">
            <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                <div class="flex items-center gap-5">
                    <div class="w-14 h-14 rounded-2xl bg-[#1B263B]/10 text-[#1B263B] flex items-center justify-center text-3xl border border-[#1B263B]/20"><i class="fa-solid fa-file-csv"></i></div>
                    <div>
                        <h3 class="font-black text-slate-900 text-xl leading-tight uppercase tracking-tighter">Actualización Masiva</h3>
                        <p class="text-[10px] text-slate-400 uppercase tracking-widest font-black">Solo CSV — fotos en cada producto</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-wrap justify-end">
                    <form method="POST" action="dashboard.php?view=catalogo" onsubmit="return confirm('¿ESTÁS SEGURO? Se borrarán TODOS los productos del catálogo actual. Esta acción es irreversible.');" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="vaciar_catalogo">
                        <button type="submit" class="bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white px-3 py-2 rounded-xl text-[10px] font-black uppercase tracking-widest transition-all">
                            <i class="fa-solid fa-broom mr-1"></i> Vaciar Catálogo
                        </button>
                    </form>
                    <button type="button" onclick="cerrarModalBulk()" class="text-slate-300 hover:text-slate-900 transition-colors w-12 h-12 flex items-center justify-center rounded-2xl hover:bg-white border border-transparent hover:border-slate-100"><i class="fa-solid fa-xmark text-2xl"></i></button>
                </div>
            </div>
            <div class="p-10 space-y-10 max-h-[75vh] overflow-y-auto custom-scrollbar">
                <div>
                    <h4 class="text-[11px] font-black text-slate-900 uppercase tracking-widest mb-4 flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-[#1B263B] text-white flex items-center justify-center text-[10px] font-black">1</span> Paso 1: Obtener Estructura
                    </h4>
                    <p class="text-sm text-slate-500 mb-4 font-medium leading-relaxed">
                        Usa el <strong>CSV maestro</strong> (misma plantilla al exportar y al importar).
                        <strong>Simple</strong> = una fila con código.
                        <strong>Con medidas</strong> = fila <em>Variable (cabecera)</em> sin código + filas <em>Variable (medida)</em> con el mismo <strong>Grupo</strong>, medida y SKU.
                        Para altas nuevas deja <strong>ID</strong> vacío en cabeceras y simples.
                    </p>
                    <div class="grid grid-cols-2 gap-3 mb-2">
                        <a href="dashboard.php?action=exportar_csv" class="bg-white hover:bg-slate-50 text-slate-700 font-black py-4 rounded-2xl text-center transition-all flex items-center justify-center gap-2 border border-slate-100 text-[11px] uppercase tracking-widest">
                            <i class="fa-solid fa-download text-[#1B263B]"></i> Exportar maestro
                        </a>
                        <a href="dashboard.php?action=exportar_ejemplo_csv" class="bg-white hover:bg-[#0E75AE] hover:text-white text-slate-700 hover:text-white font-black py-4 rounded-2xl text-center transition-all flex items-center justify-center gap-2 border border-slate-100 text-[11px] uppercase tracking-widest">
                            <i class="fa-solid fa-file-csv"></i> Plantilla ejemplo
                        </a>
                    </div>
                </div>
                <div class="pt-6 border-t border-slate-50">
                    <form id="form-bulk-csv" method="POST" action="dashboard.php?view=catalogo" enctype="multipart/form-data" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="actualizar_masivo_csv">
                        <div>
                            <h4 class="text-[11px] font-black text-slate-900 uppercase tracking-widest mb-4 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-[#1B263B] text-white flex items-center justify-center text-[10px] font-black">2</span> Subir CSV e importar
                            </h4>
                            <div class="bg-slate-50 border-2 border-dashed border-slate-100 rounded-3xl p-8 text-center group hover:border-[#1B263B] transition-all relative cursor-pointer">
                                <input type="file" name="archivo_csv" accept=".csv" required class="absolute inset-0 opacity-0 cursor-pointer" onchange="actualizarNombreCSV(this)">
                                <div class="w-12 h-12 rounded-2xl bg-white mx-auto mb-3 flex items-center justify-center text-[#1B263B] group-hover:scale-110 transition-transform"><i class="fa-solid fa-file-invoice text-xl"></i></div>
                                <p class="text-[13px] text-slate-500 font-bold" id="txt-csv">Seleccionar archivo CSV</p>
                            </div>
                            <label id="bulk-confirm-ids-wrap" class="hidden flex items-start gap-3 mt-4 p-4 rounded-2xl bg-amber-50 border border-amber-100 cursor-pointer">
                                <input type="checkbox" id="bulk-confirm-ids-cb" class="mt-1 rounded border-amber-300">
                                <span class="text-[10px] text-amber-900 font-bold leading-relaxed">Confirmo: este CSV <strong>actualiza productos por ID</strong> (no es solo alta por código).</span>
                            </label>
                            <input type="hidden" name="bulk_confirm_ids" id="bulk-confirm-ids" value="">
                        </div>
                        <button type="submit" id="btn-bulk-sync" class="w-full bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-5 rounded-3xl transition-all active:scale-95 text-sm uppercase tracking-widest">Importar al catálogo</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="js/bulk_upload.js?v=4"></script>
    
 
    <!-- MODAL GESTIÓN CATEGORÍAS -->
    <div id="modal-cats" class="fixed inset-0 bg-white/80 backdrop-blur-xl z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
        <div class="bg-white border border-slate-100 rounded-[2.5rem] w-full max-w-md mx-4 overflow-hidden transform scale-95 transition-all duration-300 shadow-2xl" id="modal-cats-content">
            <div class="p-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-black text-slate-900 text-lg uppercase tracking-tighter italic">Gestionar Categorías</h3>
                <button type="button" onclick="cerrarModalCats()" class="text-slate-300 hover:text-slate-900 transition-colors w-10 h-10 flex items-center justify-center rounded-xl hover:bg-white border border-transparent hover:border-slate-100"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-8 space-y-6">
                <!-- Formulario Añadir -->
                <form method="POST" action="dashboard.php?view=catalogo" class="flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="crear_categoria">
                    <input type="text" name="nombre_categoria" placeholder="Nueva categoría..." required class="flex-1 premium-input rounded-xl px-4 py-3 text-sm font-bold">
                    <button type="submit" class="bg-[#1B263B] text-white w-12 h-12 rounded-xl hover:bg-[#0E75AE] transition-all flex items-center justify-center shadow-lg shadow-[#1B263B]/20"><i class="fa-solid fa-plus text-lg"></i></button>
                </form>
                
                <!-- Listado con Scroll -->
                <div class="space-y-2 max-h-[40vh] overflow-y-auto pr-2 custom-scrollbar">
                    <?php if (isset($categorias_maestras)): foreach($categorias_maestras as $c): ?>
                    <div class="flex items-center justify-between p-3 bg-slate-50/50 border border-slate-100 rounded-xl group hover:bg-white hover:shadow-sm transition-all">
                        <span class="text-sm font-bold text-slate-700"><?= $c['nombre'] ?></span>
                        <form method="POST" action="dashboard.php?view=catalogo" onsubmit="return confirm('¿Seguro? Los productos con esta categoría no se borrarán, pero la categoría no aparecerá en el listado.');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="action" value="eliminar_categoria">
                            <input type="hidden" name="id_categoria" value="<?= $c['id'] ?>">
                            <button type="submit" class="text-slate-300 hover:text-rose-500 transition-colors px-2 py-1"><i class="fa-solid fa-trash-can text-xs"></i></button>
                        </form>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL GESTIÓN MARCAS -->
    <div id="modal-marcas" class="fixed inset-0 bg-white/80 backdrop-blur-xl z-50 hidden flex items-center justify-center opacity-0 transition-opacity text-left">
        <div class="bg-white border border-slate-100 rounded-[2.5rem] w-full max-w-md mx-4 overflow-hidden transform scale-95 transition-all duration-300 shadow-2xl" id="modal-marcas-content">
            <div class="p-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-black text-slate-900 text-lg uppercase tracking-tighter italic">Gestionar Marcas</h3>
                <button type="button" onclick="cerrarModalMarcas()" class="text-slate-300 hover:text-slate-900 transition-colors w-10 h-10 flex items-center justify-center rounded-xl hover:bg-white border border-transparent hover:border-slate-100"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            <div class="p-8 space-y-6">
                <!-- Formulario Añadir -->
                <form method="POST" action="dashboard.php?view=catalogo" class="flex gap-2">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="crear_marca">
                    <input type="text" name="nombre_marca" placeholder="Nueva marca..." required class="flex-1 premium-input rounded-xl px-4 py-3 text-sm font-bold">
                    <button type="submit" class="bg-[#1B263B] text-white w-12 h-12 rounded-xl hover:bg-[#0E75AE] transition-all flex items-center justify-center shadow-lg"><i class="fa-solid fa-plus text-lg"></i></button>
                </form>
                
                <!-- Listado con Scroll -->
                <div class="space-y-2 max-h-[40vh] overflow-y-auto pr-2 custom-scrollbar">
                    <?php if (isset($marcas_admin)): foreach($marcas_admin as $m): ?>
                    <div class="flex items-center justify-between p-3 bg-slate-50/50 border border-slate-100 rounded-xl group hover:bg-white hover:shadow-sm transition-all">
                        <span class="text-sm font-bold text-slate-700"><?= $m ?></span>
                        <form method="POST" action="dashboard.php?view=catalogo" onsubmit="return confirm('¿Seguro? Los productos con esta marca no se borrarán.');">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="action" value="eliminar_marca">
                            <input type="hidden" name="nombre_marca" value="<?= $m ?>">
                            <button type="submit" class="text-slate-300 hover:text-rose-500 transition-colors px-2 py-1"><i class="fa-solid fa-trash-can text-xs"></i></button>
                        </form>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>

