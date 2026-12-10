<?php
/**
 * Vista sistema del dashboard.
 * Espera: $csrf_token, improgyp_b2b_* helpers, $_GET.
 */
$est_data = improgyp_b2b_estado_load();
$mantenimiento_activo = !empty($est_data['mantenimiento']);
$b2b_publico_activo_ui = improgyp_b2b_publico_activo();
$b2b_pilot_rucs_ui = is_array($est_data['b2b_pilot_rucs'] ?? null)
    ? implode(', ', $est_data['b2b_pilot_rucs'])
    : (string)($est_data['b2b_pilot_rucs'] ?? '');
?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'estado_actualizado'): ?>
                <div class="bg-[#1B263B]/20 border border-[#1B263B]/50 text-[#1B263B] p-4 rounded-lg mb-6 text-sm font-bold flex items-center gap-2 relative z-10">
                    <i class="fa-solid fa-circle-check"></i> Estado de la tienda actualizado.
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'b2b_estado'): ?>
                <div class="bg-indigo-50 border border-indigo-200 text-indigo-800 p-4 rounded-lg mb-6 text-sm font-bold flex items-center gap-2 relative z-10">
                    <i class="fa-solid fa-briefcase"></i> Configuración del portal mayoristas actualizada.
                </div>
            <?php endif; ?>

            <div class="glass-card p-10 max-w-2xl relative z-10 border-slate-200 mb-8">
                <div class="mb-8 flex items-center gap-5">
                    <div class="w-16 h-16 rounded-full flex items-center justify-center text-3xl <?= $b2b_publico_activo_ui ? 'bg-[#1B263B]/10 text-[#1B263B]' : 'bg-amber-50 text-amber-600' ?>">
                        <i class="fa-solid <?= $b2b_publico_activo_ui ? 'fa-briefcase' : 'fa-eye-slash' ?>"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 leading-tight uppercase tracking-tighter">Portal mayoristas (B2B)</h2>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-1">Visibilidad pública y acceso al cotizador IA</p>
                    </div>
                </div>
                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 mb-6">
                    <p class="text-sm text-slate-500 leading-relaxed font-medium mb-3">
                        Con el módulo <strong>apagado</strong>, se ocultan enlaces en la tienda y el portal muestra “en preparación”. Las métricas y el directorio VIP siguen disponibles para <strong>master</strong>. Los RUC en lista piloto pueden probar el portal aunque esté apagado para el público.
                    </p>
                    <p class="text-[11px] text-slate-400 font-bold uppercase tracking-wider">Estado actual: <?= $b2b_publico_activo_ui ? 'Público activo' : 'Solo preparación / piloto' ?></p>
                </div>
                <form method="POST" action="dashboard.php?view=sistema" class="space-y-5">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="guardar_b2b_estado">
                    <label class="flex items-center gap-3 cursor-pointer group">
                        <input type="checkbox" name="b2b_publico_activo" value="1" class="w-5 h-5 rounded border-slate-300 text-[#1B263B]" <?= $b2b_publico_activo_ui ? 'checked' : '' ?>>
                        <span class="text-sm font-bold text-slate-700">Portal B2B visible y accesible para todos los mayoristas activos</span>
                    </label>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-2">RUC piloto (opcional, separados por coma)</label>
                        <input type="text" name="b2b_pilot_rucs" value="<?= htmlspecialchars($b2b_pilot_rucs_ui) ?>" placeholder="1790012345001, 1790099999001" class="w-full premium-input rounded-xl px-4 py-3 text-sm border border-slate-100">
                    </div>
                    <button type="submit" class="w-full bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 rounded-xl transition-transform active:scale-95 flex justify-center items-center gap-2 text-sm uppercase tracking-widest">
                        <i class="fa-solid fa-floppy-disk"></i> Guardar módulo B2B
                    </button>
                </form>
            </div>

            <div class="glass-card p-10 max-w-2xl relative z-10 border-slate-200">
                <div class="mb-8 flex items-center gap-5">
                    <div class="w-16 h-16 rounded-full flex items-center justify-center text-3xl <?= $mantenimiento_activo ? 'bg-rose-50 text-rose-500' : 'bg-[#1B263B]/10 text-[#1B263B]' ?>">
                        <i class="fa-solid <?= $mantenimiento_activo ? 'fa-lock' : 'fa-globe' ?>"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 leading-tight uppercase tracking-tighter">Acceso Directo B2C</h2>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-1">Control maestro de disponibilidad</p>
                    </div>
                </div>

                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 mb-8">
                    <p class="text-sm text-slate-500 leading-relaxed font-medium">
                        Al activar el modo mantenimiento, la tienda pública quedará **offline**. Solo los accesos administrativos y VIP podrán operar con normalidad.
                    </p>
                </div>

                <form method="POST" action="dashboard.php?view=sistema" class="flex flex-col sm:flex-row gap-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="guardar_mantenimiento">
                    
                    <?php if($mantenimiento_activo): ?>
                        <input type="hidden" name="estado" value="0">
                        <button type="submit" class="w-full bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 rounded-xl transition-transform active:scale-95 flex justify-center items-center gap-2 text-base">
                            <i class="fa-solid fa-unlock"></i> Abrir Tienda (Desactivar Mantenimiento)
                        </button>
                    <?php else: ?>
                        <input type="hidden" name="estado" value="1">
                        <button type="submit" class="w-full bg-rose-600 hover:bg-rose-500 text-white font-black py-4 rounded-xl transition-transform active:scale-95 flex justify-center items-center gap-2 text-base">
                            <i class="fa-solid fa-lock"></i> Cerrar Tienda (Activar Mantenimiento)
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="glass-card p-10 max-w-2xl relative z-10 mt-8 border-slate-200">
                <div class="mb-8 flex items-center gap-5">
                    <div class="w-16 h-16 rounded-full bg-blue-50 text-blue-500 flex items-center justify-center text-3xl">
                        <i class="fa-solid fa-broom"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-black text-slate-900 leading-tight uppercase tracking-tighter">Memoria del Sistema</h2>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-1">Gestión de caché y ranking</p>
                    </div>
                </div>

                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 mb-8">
                    <p class="text-sm text-slate-500 leading-relaxed font-medium">
                        Limpia los archivos temporales para forzar al sistema a reconstruir el catálogo y los rankings inteligentes de IA.
                    </p>
                </div>

                <div id="cache-status-msg" class="hidden mb-4 p-3 rounded-lg text-sm font-bold bg-blue-500/20 text-blue-400 border border-blue-500/50"></div>

                <button type="button" onclick="ejecutarLimpiarCache(this)" class="w-full bg-white hover:bg-slate-200 text-slate-900 font-black py-4 rounded-xl transition-transform active:scale-95 flex justify-center items-center gap-2 text-base">
                    <i class="fa-solid fa-trash-can"></i> Limpiar toda la Caché (IA y Ranking)
                </button>
            </div>

            <script>
                async function ejecutarLimpiarCache(btn) {
                    const originalHtml = btn.innerHTML;
                    const msgDiv = document.getElementById('cache-status-msg');
                    
                    btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Limpiando...';
                    btn.disabled = true;
                    
                    try {
                        const response = await fetch('dashboard.php?ajax=limpiar_cache', {
                            method: 'POST',
                            headers: { 'X-CSRF-Token': window.IMPROGYP_CSRF_TOKEN || '' }
                        });
                        const data = await response.json();
                        
                        if (data.status === 'success') {
                            msgDiv.innerHTML = `<i class="fa-solid fa-circle-check"></i> ¡Éxito! Se han eliminado ${data.borrados} archivos de caché. La tienda ahora mostrará datos 100% frescos.`;
                            msgDiv.classList.remove('hidden');
                            btn.innerHTML = '<i class="fa-solid fa-check"></i> Caché Limpia';
                            btn.classList.replace('bg-white', 'bg-blue-500');
                            btn.classList.add('text-white');
                            setTimeout(() => {
                                msgDiv.classList.add('hidden');
                                btn.innerHTML = originalHtml;
                                btn.classList.replace('bg-blue-500', 'bg-white');
                                btn.classList.remove('text-white');
                                btn.disabled = false;
                            }, 4000);
                        }
                    } catch (e) {
                        alert("Error al limpiar caché");
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }
                }
            </script>
