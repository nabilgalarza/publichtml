<?php
/**
 * Vista locales del dashboard.
 * Espera: $csrf_token, locales.json, $_GET.
 */
$locales_path = (defined('IMPROGYP_ROOT') ? IMPROGYP_ROOT : dirname(__DIR__)) . '/locales.json';
$locales = file_exists($locales_path) ? json_decode(file_get_contents($locales_path), true) : [];
if (!is_array($locales)) {
    $locales = [];
}
?>
            <div class="flex justify-between items-center mb-8 relative z-10">
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Puntos de Distribución Geográfica</p>
                <button onclick="abrirModalLocal()" class="bg-[#1B263B] hover:bg-[#0E75AE] text-white px-5 py-2.5 rounded-xl text-sm font-black flex items-center gap-2 transition-all active:scale-95 shadow-lg shadow-[#1B263B]/20">
                    <i class="fa-solid fa-plus"></i> Nueva Sucursal
                </button>
            </div>

            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'local_guardado'): ?>
                <div class="bg-[#1B263B]/20 border border-[#1B263B]/50 text-[#1B263B] p-4 rounded-xl mb-6 text-sm font-bold flex items-center gap-2 relative z-10 animate-fade-in">
                    <i class="fa-solid fa-circle-check"></i> Sucursal guardada correctamente.
                </div>
            <?php endif; ?>

            <div class="glass-card overflow-hidden relative z-10">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 border-b border-slate-100">
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest w-16">Foto</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Nombre / Ciudad</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest font-black uppercase">Dirección</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Contacto</th>
                            <th class="px-6 py-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach($locales as $l): ?>
                        <tr class="hover:bg-slate-50/30 transition-colors">
                            <td class="px-6 py-4">
                                <?php
                                $thumbLoc = !empty($l['imagen']) ? getCleanImgUrl($l['imagen']) : '';
                                ?>
                                <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-100 overflow-hidden flex items-center justify-center">
                                    <?php if ($thumbLoc): ?>
                                    <img src="<?= htmlspecialchars($thumbLoc) ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                                    <?php else: ?>
                                    <i class="fa-solid fa-store text-slate-300 text-sm"></i>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-black text-slate-900"><?= htmlspecialchars($l['nombre']) ?></div>
                                <div class="text-[10px] text-[#0E75AE] font-black uppercase tracking-widest mt-0.5"><?= htmlspecialchars($l['ciudad']) ?></div>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500 font-medium max-w-xs truncate" title="<?= htmlspecialchars($l['direccion']) ?>">
                                <?= htmlspecialchars($l['direccion']) ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <a href="https://wa.me/<?= $l['whatsapp'] ?>" target="_blank" class="w-7 h-7 bg-emerald-50 text-emerald-500 rounded-lg flex items-center justify-center hover:bg-emerald-500 hover:text-white transition-all"><i class="fa-brands fa-whatsapp"></i></a>
                                    <div class="text-xs font-bold text-slate-400"><?= $l['telefono'] ?></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2 text-slate-300">
                                    <?php
                                    $lJson = $l;
                                    if (!empty($l['imagen'])) {
                                        $lJson['imagen_preview'] = getCleanImgUrl($l['imagen']);
                                    }
                                    ?>
                                    <button onclick='editarLocal(<?= json_encode($lJson, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="w-8 h-8 rounded-lg hover:bg-[#1B263B]/10 hover:text-[#1B263B] transition-all flex items-center justify-center"><i class="fa-solid fa-pen-to-square"></i></button>
                                    <button onclick="confirmarEliminarLocal('<?= $l['id'] ?>')" class="w-8 h-8 rounded-lg hover:bg-rose-50 hover:text-rose-500 transition-all flex items-center justify-center"><i class="fa-solid fa-trash-can"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($locales)): ?>
                        <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400 italic">No hay sucursales configuradas.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- MODAL LOCALES -->
            <div id="modal-local" class="fixed inset-0 bg-[#1B263B]/60 backdrop-blur-md z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
                <div class="bg-white rounded-[2.5rem] w-full max-w-2xl mx-4 overflow-hidden transform scale-95 transition-all shadow-2xl" id="modal-local-content">
                    <form method="POST" action="dashboard.php?view=locales" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="guardar_local">
                        <input type="hidden" name="id" id="local-id">
                        <input type="hidden" name="imagen_actual" id="local-imagen-actual" value="">

                        <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                            <h3 class="font-black text-slate-900 text-xl uppercase tracking-tighter" id="modal-local-titulo">Nueva Sucursal</h3>
                            <button type="button" onclick="cerrarModalLocal()" class="text-slate-300 hover:text-slate-900"><i class="fa-solid fa-xmark text-2xl"></i></button>
                        </div>

                        <div class="p-8 grid grid-cols-2 gap-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
                            <div class="col-span-2 sm:col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Nombre sucursal</label>
                                <input type="text" name="nombre" id="local-nombre" required placeholder="Ej: Sucursal Quito Norte" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Ciudad sede</label>
                                <input type="text" name="ciudad" id="local-ciudad" required placeholder="Ej: Quito" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2 border border-slate-100 rounded-2xl p-4 bg-slate-50/50">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2"><i class="fa-solid fa-image mr-1"></i> Foto de la sucursal (home y modal)</label>
                                <p class="text-[9px] text-slate-400 mb-3">Recomendado: horizontal 1200×675 px (16:9). JPG, PNG o WebP.</p>
                                <div class="flex flex-wrap gap-4 items-start">
                                    <div id="local-imagen-preview-wrap" class="w-32 h-20 rounded-xl bg-slate-200 border border-slate-100 overflow-hidden hidden">
                                        <img id="local-imagen-preview" src="" alt="" class="w-full h-full object-cover">
                                    </div>
                                    <div class="flex-1 min-w-[200px] space-y-2">
                                        <input type="file" name="imagen" id="local-imagen-file" accept="image/jpeg,image/png,image/webp,image/gif" class="w-full text-xs file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-black file:bg-[#1B263B]/10 file:text-[#1B263B]">
                                        <label class="flex items-center gap-2 text-[10px] font-bold text-slate-500 cursor-pointer">
                                            <input type="checkbox" name="quitar_imagen" id="local-quitar-imagen" value="1" class="rounded border-slate-300">
                                            Quitar foto (usará imagen genérica por ciudad)
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-emerald-600 uppercase tracking-widest mb-2"><i class="fa-solid fa-truck-fast mr-1"></i> Cobertura domicilio (ciudades, separadas por coma)</label>
                                <textarea name="cobertura" id="local-cobertura" rows="2" placeholder="Ej: Manta, Portoviejo, Jipijapa" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-emerald-100 bg-emerald-50/20"></textarea>
                                <p class="text-[9px] text-slate-400 mt-1">Checkout domicilio enruta el WhatsApp a la sucursal que cubra la ciudad escrita.</p>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Dirección Completa</label>
                                <input type="text" name="direccion" id="local-direccion" required placeholder="Av. Principal N23..." class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">WhatsApp (Solo números)</label>
                                <input type="text" name="whatsapp" id="local-whatsapp" placeholder="593..." class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Teléfono fijo / Alterno</label>
                                <input type="text" name="telefono" id="local-telefono" placeholder="(02) 222..." class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Correo Electrónico</label>
                                <input type="email" name="email" id="local-email" placeholder="sucursal@improgyp.com" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2 border-t border-slate-50 pt-4">
                                <h4 class="text-[10px] font-black text-[#1B263B] uppercase tracking-widest mb-4"><i class="fa-solid fa-location-crosshairs mr-1"></i> Geolocalización Técnica</h4>
                            </div>
                            <div class="col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Latitud</label>
                                <input type="text" name="lat" id="local-lat" required step="any" placeholder="-0.12345" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Longitud</label>
                                <input type="text" name="lng" id="local-lng" required step="any" placeholder="-78.12345" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2">
                                <p class="text-[9px] text-slate-400 font-bold mb-4 uppercase leading-tight italic">Puedes obtener estas coordenadas buscando tu local en <a href="https://www.google.com/maps" target="_blank" class="text-[#0E75AE] hover:underline">Google Maps</a> y copiando los números de la URL o haciendo clic derecho en el mapa.</p>
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Google Maps URL</label>
                                <input type="text" name="maps" id="local-maps" placeholder="https://goo.gl/maps/..." class="premium-input w-full px-5 py-3 rounded-2xl text-xs font-bold border border-slate-100">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-emerald-600 uppercase tracking-widest mb-2"><i class="fa-brands fa-whatsapp"></i> Mensaje predefinido de WhatsApp</label>
                                <textarea name="whatsapp_msj" id="local-whatsapp-msj" rows="2" placeholder="Ej: Hola, deseo información de la sucursal..." class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-emerald-100 bg-emerald-50/20"></textarea>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Horario de atención</label>
                                <textarea name="horario" id="local-horario" rows="2" placeholder="Lunes a Viernes: 08:30 - 18:00 / Sábados: 08:30 - 13:00" class="premium-input w-full px-5 py-3 rounded-2xl text-sm font-bold border border-slate-100"></textarea>
                            </div>
                        </div>

                        <div class="p-8 flex gap-4">
                            <button type="submit" class="flex-1 bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 rounded-xl transition-all shadow-lg shadow-[#1B263B]/20 uppercase tracking-widest text-xs">Guardar Sucursal</button>
                            <button type="button" onclick="cerrarModalLocal()" class="px-6 py-4 rounded-xl border border-slate-100 text-slate-400 font-bold hover:bg-slate-50 transition-all text-xs">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>

            <form id="form-eliminar-local" method="POST" action="dashboard.php?view=locales">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="eliminar_local">
                <input type="hidden" name="id" id="input-eliminar-local">
            </form>
