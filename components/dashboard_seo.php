<?php
/**
 * Vista seo del dashboard.
 * Espera: $csrf_token, $seo_guardado, $base_url, $_GET.
 */
?>
            <?php
            $seo_host = parse_url($base_url, PHP_URL_HOST) ?: '';
            $seo_es_local = (bool) preg_match('/^(localhost|127\.0\.0\.1)$/i', $seo_host);
            $seo_url_publica = rtrim($base_url, '/');
            $seo_fb_debug_href = $seo_es_local
                ? 'https://developers.facebook.com/tools/debug/'
                : 'https://developers.facebook.com/tools/debug/?q=' . rawurlencode($seo_url_publica);
            $seo_preview_img = '';
            if (!empty($seo_guardado['imagen_url'])) {
                $raw_img = $seo_guardado['imagen_url'];
                $seo_preview_img = preg_match('~^https?://~i', $raw_img)
                    ? $raw_img
                    : rtrim($base_url, '/') . '/' . ltrim($raw_img, '/');
            }
            ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'seo_guardado'): ?>
                <div class="bg-[#1B263B]/20 border border-[#1B263B]/50 text-[#1B263B] p-4 rounded-lg mb-6 text-sm font-bold flex items-center gap-2 relative z-10">
                    <i class="fa-solid fa-circle-check"></i> SEO y Metadatos actualizados con éxito.
                </div>
            <?php endif; ?>

            <div class="mb-6 p-4 rounded-2xl border text-sm leading-relaxed relative z-10 <?= $seo_es_local ? 'bg-amber-50 border-amber-200 text-amber-950' : 'bg-blue-50 border-blue-200 text-slate-700' ?>">
                <p class="font-black flex items-center gap-2 mb-2">
                    <i class="fa-brands fa-whatsapp text-lg"></i> Vista previa en WhatsApp / Facebook
                </p>
                <?php if ($seo_es_local): ?>
                    <p>En <strong>localhost</strong> los servidores de WhatsApp <strong>no pueden descargar</strong> tu imagen OG ni previsualizar el enlace como en producción. Aquí solo validas título, descripción y que la foto exista en el servidor.</p>
                    <p class="mt-2 text-[12px]">Al publicar en tu dominio con <strong>HTTPS</strong>, usa el depurador de Meta con la URL real del sitio.</p>
                <?php else: ?>
                    <p>Tras guardar cambios, abre el depurador de Meta con tu URL pública y pulsa <strong>Scrape Again</strong> para refrescar la miniatura en WhatsApp.</p>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($seo_fb_debug_href) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 mt-3 text-[11px] font-black uppercase tracking-wider text-[#1B263B] hover:text-[#0E75AE]">
                    <i class="fa-brands fa-facebook"></i> Abrir Sharing Debugger
                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 relative z-10">
                <div class="glass-card p-10 h-fit hover:border-[#1B263B]/40 transition-all duration-300">
                    <h2 class="text-xl font-black text-slate-900 mb-2 flex items-center gap-2">
                        <i class="fa-solid fa-magnifying-glass-chart text-[#1B263B]"></i> Metadatos Públicos
                    </h2>
                    <p class="text-sm text-slate-500 mb-8 font-medium">Configura cómo se verá tu tienda en Google, WhatsApp y Facebook.</p>
                    
                    <form method="POST" action="dashboard.php?view=seo" enctype="multipart/form-data" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="guardar_seo">
                        
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Título del Sitio Web</label>
                            <input type="text" name="titulo_seo" value="<?= htmlspecialchars($seo_guardado['titulo'] ?? 'IMPROGYP | E-commerce Inteligente') ?>" required class="w-full premium-input rounded-xl px-4 py-3.5 text-slate-900 text-sm font-bold">
                            <p class="text-[10px] text-slate-400 mt-2 font-medium italic">Ideal entre 50 y 60 caracteres.</p>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Descripción Meta</label>
                            <textarea name="desc_seo" required rows="4" class="w-full premium-input rounded-xl px-4 py-3.5 text-slate-900 text-sm font-medium leading-relaxed"><?= htmlspecialchars($seo_guardado['descripcion'] ?? 'La mejor selección de herramientas técnicas y profesionales. Compra fácil, rápido y seguro.') ?></textarea>
                            <p class="text-[10px] text-slate-400 mt-2 font-medium italic">Breve resumen para convencer a los clientes de hacer clic.</p>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2">Imagen de Portada (OG:Image)</label>
                            <div class="relative group">
                                <input type="file" name="foto_seo" accept="image/*" class="w-full bg-slate-50 border border-slate-100 rounded-xl px-4 py-3 text-slate-500 text-xs file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-[10px] file:font-black file:bg-[#1B263B]/10 file:text-[#1B263B] hover:file:bg-[#1B263B] hover:file:text-white transition-all cursor-pointer">
                            </div>
                            <p class="text-[10px] text-slate-400 mt-2 font-medium">Recomendado 1200×630 px, JPG horizontal. Se publica en <code class="text-[9px] bg-slate-100 px-1 rounded">index.php</code> y <code class="text-[9px] bg-slate-100 px-1 rounded">productos.php</code>.</p>
                        </div>

                        <button type="submit" class="w-full bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 rounded-2xl transition-all active:scale-95 mt-4 flex justify-center items-center gap-3 text-sm uppercase tracking-widest">
                            <i class="fa-solid fa-cloud-arrow-up text-lg"></i> Actualizar SEO
                        </button>
                    </form>
                </div>

                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-100 transition-shadow">
                        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-4 border-b pb-2">Vista previa en Google</h3>
                        <div class="mb-1">
                            <span class="text-[13px] text-slate-800 bg-slate-100 px-2 py-0.5 rounded-full">Patrocinado</span> 
                            <span class="text-[13px] text-slate-500 ml-1"><?= $base_url ?></span>
                        </div>
                        <h4 class="text-[20px] text-[#1a0dab] font-medium leading-tight hover:underline cursor-pointer mb-1"><?= htmlspecialchars($seo_guardado['titulo'] ?? 'IMPROGYP | E-commerce Inteligente') ?></h4>
                        <p class="text-[14px] text-[#4d5156] leading-snug"><?= htmlspecialchars($seo_guardado['descripcion'] ?? 'La mejor selección de herramientas técnicas y profesionales. Compra fácil, rápido y seguro.') ?></p>
                    </div>

                    <div class="bg-[#e5ddd5] p-6 rounded-2xl flex justify-center items-center bg-[url('https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png')] relative overflow-hidden transition-shadow">
                        <div class="bg-white p-1 rounded-xl w-full max-w-[320px] ml-auto">
                            <?php if($seo_preview_img !== ''): ?>
                                <div class="w-full h-[160px] bg-slate-200 rounded-t-lg bg-cover bg-center" style="background-image: url('<?= htmlspecialchars($seo_preview_img, ENT_QUOTES, 'UTF-8') ?>');"></div>
                            <?php else: ?>
                                <div class="w-full h-[160px] bg-slate-200 rounded-t-lg flex items-center justify-center text-slate-400 text-xs">
                                    <i class="fa-regular fa-image text-3xl"></i>
                                </div>
                            <?php endif; ?>
                            <div class="p-3 bg-[#f0f2f5] rounded-b-lg">
                                <h4 class="text-[15px] text-[#111b21] font-semibold leading-tight truncate"><?= htmlspecialchars($seo_guardado['titulo'] ?? 'IMPROGYP') ?></h4>
                                <p class="text-[13px] text-[#667781] leading-tight line-clamp-1 mt-0.5"><?= htmlspecialchars($seo_guardado['descripcion'] ?? 'La mejor selección de herramientas...') ?></p>
                                <span class="text-[11px] text-[#667781] mt-1 block uppercase"><?= parse_url($base_url, PHP_URL_HOST) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
