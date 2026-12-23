<?php
/**
 * Vista ads del dashboard.
 * Espera: $csrf_token, ads data vars, $_GET.
 */
?>
            <?php include __DIR__ . '/dashboard_pub_flash.php'; ?>
            <?php if(isset($_GET['msg'])): ?>
                <?php if($_GET['msg'] == 'ad_guardado'): ?>
                    <div class="bg-[#1B263B]/20 border border-[#1B263B]/50 text-[#1B263B] p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-2 relative z-10 animate-fade-in">
                        <i class="fa-solid fa-circle-check"></i> Guardado. La tienda lee este archivo al momento. Papelera y sincronizar quita la pauta del catálogo.
                    </div>
                <?php endif; ?>
                <?php if($_GET['msg'] == 'impulso_eliminado'): ?>
                    <div class="bg-rose-50 border border-rose-100 text-rose-500 p-4 rounded-2xl mb-6 text-sm font-bold flex items-center gap-2 relative z-10 animate-fade-in">
                        <i class="fa-solid fa-trash-can"></i> Impulso eliminado del panel.
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="POST" action="dashboard.php?view=ads" enctype="multipart/form-data" class="space-y-8">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="guardar_ad">

                <!-- GESTIÓN DE IMPULSOS -->
                <div class="relative z-10">
                    <div class="glass-card p-6 overflow-hidden border-l-4 border-l-amber-500">
                        <h3 class="text-sm font-black text-slate-900 uppercase tracking-widest mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-bolt-lightning text-amber-500"></i> Productos Impulsados (TOP)
                        </h3>
                        <div class="max-h-32 overflow-y-auto custom-scrollbar">
                            <?php if(empty($productos_impulsados)): ?>
                                <p class="text-xs text-slate-400 italic py-2 text-center">No hay productos impulsados actualmente.</p>
                            <?php else: ?>
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-2">
                                    <?php foreach($productos_impulsados as $imp): ?>
                                        <div class="flex items-center justify-between bg-slate-50 border border-slate-100 p-2 rounded-xl">
                                            <div class="flex items-center gap-2 truncate">
                                                <div class="w-2 h-2 rounded-full bg-[#1B263B] animate-pulse"></div>
                                                <span class="text-xs font-bold text-slate-700 truncate"><?= htmlspecialchars($imp['nombre_producto']) ?></span>
                                            </div>
                                            <button type="button" onclick="confirmarEliminarImpulso('<?= htmlspecialchars($imp['nombre_producto']) ?>')" class="text-slate-300 hover:text-rose-500 transition-colors p-1">
                                                <i class="fa-solid fa-circle-xmark"></i>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- REPEATER: VIDEOS PROMOCIONALES -->
                <div class="glass-card p-8 relative z-10">
                    <div class="flex items-center justify-between mb-8 border-b border-slate-100 pb-6">
                        <div>
                            <h2 class="text-lg font-black text-slate-900 flex items-center gap-3 uppercase tracking-tighter">
                                <i class="fa-solid fa-film text-[#1B263B] text-2xl"></i> Biblioteca de Videos (Máx 6)
                            </h2>
                            <p class="text-[11px] text-slate-400 uppercase font-black tracking-widest mt-1">Discovery Ads & Reels Mode</p>
                        </div>
                        <button type="button" onclick="agregarFilaVideo()" class="bg-[#1B263B]/10 text-[#1B263B] hover:bg-[#1B263B] hover:text-white px-4 py-2 rounded-xl text-xs font-black transition-all flex items-center gap-2">
                            <i class="fa-solid fa-plus"></i> Añadir Video
                        </button>
                    </div>

                    <div id="contenedor-videos" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php
                        $videos = $ad_guardado['videos'] ?? [];
                        if (empty($videos)):
                        ?>
                        <p class="col-span-full text-center text-xs text-slate-400 font-medium py-6">Sin videos en catálogo. Pulsa «Añadir Video».</p>
                        <?php
                        endif;
                        foreach ($videos as $index => $v):
                        ?>
                            <div class="bg-slate-50 border border-slate-100 rounded-[2rem] p-6 relative group hover:border-[#1B263B]/30 transition-all video-row">
                                <div class="absolute top-4 right-4 flex gap-2">
                                    <label class="relative inline-flex items-center cursor-pointer scale-75">
                                        <input type="checkbox" name="video_activo[<?= $index ?>]" class="sr-only peer" <?= (isset($v['activo']) && !$v['activo']) ? '' : 'checked' ?>>
                                        <div class="w-9 h-5 bg-slate-200 rounded-full peer peer-checked:bg-[#1B263B] after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                                    </label>
                                    <button type="button" onclick="this.closest('.video-row').remove()" class="text-slate-300 hover:text-rose-500 transition-colors"><i class="fa-solid fa-trash"></i></button>
                                </div>

                                <div class="space-y-4 pt-2">
                                    <input type="hidden" name="video_url_actual[<?= $index ?>]" value="<?= htmlspecialchars($v['url'] ?? '') ?>">
                                    <?php if(!empty($v['url'])): ?>
                                        <div class="aspect-video bg-black rounded-2xl overflow-hidden relative mb-4 shadow-inner">
                                            <video src="<?= $v['url'] ?>" class="w-full h-full object-cover opacity-60"></video>
                                            <div class="absolute inset-0 flex items-center justify-center">
                                                <a href="<?= $v['url'] ?>" target="_blank" class="w-10 h-10 bg-white/20 backdrop-blur-md rounded-full flex items-center justify-center text-white hover:bg-[#1B263B] transition-all"><i class="fa-solid fa-play"></i></a>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="aspect-video bg-slate-100 border-2 border-dashed border-slate-200 rounded-2xl flex flex-col items-center justify-center text-slate-300 gap-2 mb-4">
                                            <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                                            <span class="text-[10px] font-bold uppercase tracking-widest">Sin video</span>
                                        </div>
                                    <?php endif; ?>

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Archivo MP4/WebM</label>
                                        <input type="file" name="video_archivo[<?= $index ?>]" accept="video/mp4, video/webm" class="w-full text-[10px] file:bg-[#1B263B]/10 file:text-[#1B263B] file:border-0 file:rounded-lg file:px-3 file:py-1 file:font-black cursor-pointer">
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Posición (Card #)</label>
                                            <input type="number" name="video_pos[<?= $index ?>]" value="<?= htmlspecialchars($v['pos'] ?? '') ?>" placeholder="Ej: 4" class="w-full premium-input rounded-xl px-4 py-2 text-xs font-black">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Link de Destino</label>
                                            <input type="text" name="video_link[<?= $index ?>]" value="<?= htmlspecialchars($v['link'] ?? '') ?>" list="productos_lista" placeholder="Producto o URL" class="w-full premium-input rounded-xl px-4 py-2 text-xs">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- OTRAS PAUTAS (B2B) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 relative z-10">
                    <div class="glass-card p-8 flex flex-col h-full hover:border-amber-500/40 transition-colors">
                        <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                            <h2 class="text-base font-black text-slate-900 flex items-center gap-2"><i class="fa-solid fa-crown text-amber-500"></i> Tarjeta Mayoristas VIP</h2>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="b2b_activo" class="sr-only peer" <?= (isset($ad_guardado['b2b_activo']) && !$ad_guardado['b2b_activo']) ? '' : 'checked' ?>>
                                <div class="w-9 h-5 bg-slate-600 rounded-full peer peer-checked:bg-amber-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                            </label>
                        </div>
                        <input type="hidden" name="b2b_img_url_actual" value="<?= htmlspecialchars($ad_guardado['b2b_img_url'] ?? '') ?>">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Posición Estática</label>
                                    <input type="number" name="b2b_pos" value="<?= htmlspecialchars($ad_guardado['b2b_pos'] ?? 25) ?>" class="w-full premium-input rounded-xl px-4 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Etiqueta Corona</label>
                                    <input type="text" name="b2b_etiqueta" value="<?= htmlspecialchars($ad_guardado['b2b_etiqueta'] ?? 'MAYORISTAS') ?>" class="w-full premium-input rounded-xl px-4 py-2 text-amber-600 text-sm font-black">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Texto del Botón</label>
                                <input type="text" name="b2b_btn" value="<?= htmlspecialchars($ad_guardado['b2b_btn'] ?? 'Acceder al Portal') ?>" class="w-full premium-input rounded-xl px-4 py-2 text-sm font-bold">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Imagen de Fondo</label>
                                <input type="file" name="b2b_img" accept="image/*" class="w-full premium-input rounded-xl px-3 py-2 text-xs">
                                <?php if(!empty($ad_guardado['b2b_img_url'])): ?>
                                    <p class="text-[9px] text-[#1B263B] font-black mt-1 uppercase"><i class="fa-solid fa-check"></i> Imagen cargada</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="glass-card p-8 flex flex-col h-full hover:border-purple-400/40 transition-colors">
                        <div class="flex items-center justify-between mb-6 border-b border-slate-100 pb-4">
                            <h2 class="text-base font-black text-slate-900 flex items-center gap-2"><i class="fa-solid fa-robot text-purple-600"></i> Banner Animado IA</h2>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="ia_activo" class="sr-only peer" <?= (isset($ad_guardado['ia_activo']) && !$ad_guardado['ia_activo']) ? '' : 'checked' ?>>
                                <div class="w-9 h-5 bg-slate-600 rounded-full peer peer-checked:bg-purple-500 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-full"></div>
                            </label>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Etiqueta Superior</label>
                                <input type="text" name="ia_etiqueta" value="<?= htmlspecialchars($ad_guardado['ia_etiqueta'] ?? 'Asesoría Gratuita') ?>" class="w-full premium-input rounded-xl px-4 py-2 text-purple-700 text-sm font-black">
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Título Láser</label>
                                    <input type="text" name="ia_titulo" value="<?= htmlspecialchars($ad_guardado['ia_titulo'] ?? '') ?>" class="w-full premium-input rounded-xl px-4 py-2 text-sm font-black">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Texto del Botón</label>
                                    <input type="text" name="ia_btn" value="<?= htmlspecialchars($ad_guardado['ia_btn'] ?? 'Consultar a la IA') ?>" class="w-full premium-input rounded-xl px-4 py-2 text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-1">Descripción</label>
                                <textarea name="ia_desc" rows="2" class="w-full premium-input rounded-2xl px-4 py-3 text-xs leading-relaxed"><?= htmlspecialchars($ad_guardado['ia_desc'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="fixed bottom-8 right-8 z-50">
                    <button type="submit" class="bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-5 px-10 rounded-3xl transition-all flex items-center gap-4 text-sm hover:scale-105 shadow-2xl shadow-[#1B263B]/30 active:scale-95">
                        <i class="fa-solid fa-cloud-arrow-up text-xl"></i> Sincronizar Todas las Pautas
                    </button>
                </div>

                <datalist id="productos_lista">
                    <option value="https://wa.me/593991754887">🔗 WhatsApp IMPROGYP Directo</option>
                    <?php if(isset($catalogo_local)): foreach($catalogo_local as $prod): ?>
                        <option value="<?= htmlspecialchars($prod['codigo'] ?? $prod['nombre']) ?>">📦 [<?= htmlspecialchars($prod['codigo'] ?? 'S/C') ?>] <?= htmlspecialchars($prod['nombre']) ?></option>
                    <?php endforeach; endif; ?>
                </datalist>
            </form>

            <form id="form-eliminar-impulso" method="POST" action="dashboard.php?view=ads">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="action" value="eliminar_impulso_ad">
                <input type="hidden" name="nombre_producto" id="input-eliminar-impulso">
            </form>
