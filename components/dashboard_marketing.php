<?php
/**
 * Vista marketing del dashboard.
 * Espera: $csrf_token, $textos_guardados, extraerTextos(), $_GET.
 */
?>
            <?php list($tit_todos_normal, $tit_todos_resaltado) = extraerTextos($textos_guardados['Todos']['tit'] ?? ""); if(empty($tit_todos_normal)) { $tit_todos_normal = "Herramientas profesionales para"; $tit_todos_resaltado = "tu obra."; } ?>
            <div class="glass-card p-8 relative z-10 hover:border-[#1B263B]/40 transition-colors">
                <h2 class="text-xl font-black text-slate-900 mb-2 flex items-center gap-2"><i class="fa-solid fa-wand-magic-sparkles text-[#1B263B]"></i> Textos Persuasivos (IA)</h2>
                <p class="text-sm text-slate-500 mb-2">Publica en <strong>productos.php</strong> vía <code class="text-xs bg-slate-100 px-1 rounded">textos_tienda.json</code>. Los encabezados del <strong>home</strong> (index) se editan en <a href="?view=apariencia&sub=home" class="text-[#0E75AE] font-bold underline">Editor del Home</a>.</p>
                <?php include __DIR__ . '/gemini_status_badge.php'; ?>
                <p class="text-[11px] text-slate-400 mb-6">Tras usar IA, pulsa <strong>Guardar y Sincronizar Tienda</strong> para que se vea en el catálogo. Un botón IA a la vez.</p>
                <form method="POST" action="dashboard.php?view=marketing" id="form-marketing-ia">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="action" value="guardar_textos_ia">
                    
                    <div class="bg-slate-50 p-6 rounded-xl border border-slate-100 mb-8 hover:border-[#1B263B]/30 transition-colors">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                            <div>
                                <h3 class="font-black text-[#1B263B] uppercase tracking-wider text-xs">Catálogo — vista «Todos»</h3>
                                <p class="text-[10px] text-slate-400 mt-1">No es el home (index); solo el encabezado al ver todo el catálogo.</p>
                            </div>
                            <button type="button" onclick="generarCopyIA('Todos', 'tit_norm_todos', 'tit_resal_todos', 'sub_todos', this)" class="btn-copy-ia-marketing shrink-0 bg-[#1B263B]/10 text-[#1B263B] border border-[#1B263B]/30 rounded-lg py-2.5 px-4 text-xs font-black hover:bg-[#1B263B] hover:text-white transition-colors flex items-center justify-center gap-2">
                                <i class="fa-solid fa-robot"></i> <span class="btn-text">IA</span>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1.5">Texto Principal</label>
                                <input type="text" id="tit_norm_todos" name="tit_todos_normal" value="<?= htmlspecialchars($tit_todos_normal) ?>" class="w-full premium-input rounded-lg px-4 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-[#1B263B] uppercase tracking-widest mb-1.5">Texto Destacado (Efecto Láser)</label>
                                <input type="text" id="tit_resal_todos" name="tit_todos_resaltado" value="<?= htmlspecialchars($tit_todos_resaltado) ?>" class="w-full bg-[#1B263B]/5 border border-[#1B263B]/20 rounded-lg px-4 py-2.5 text-[#1B263B] font-black text-sm focus:border-[#1B263B] outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1.5">Subtítulo Descriptivo</label>
                            <input type="text" id="sub_todos" name="sub_todos" value="<?= htmlspecialchars($textos_guardados['Todos']['sub'] ?? "Explora nuestro catálogo completo o utiliza la consola IA.") ?>" class="w-full premium-input rounded-lg px-4 py-2.5 text-sm">
                        </div>
                    </div>
                    
                    <div class="space-y-4">
                        <?php foreach($categorias_maestras as $c): $cat = $c['nombre']; 
                            list($tit_cat_norm, $tit_cat_resal) = extraerTextos($textos_guardados[$cat]['tit'] ?? ""); 
                            $sub_cat = $textos_guardados[$cat]['sub'] ?? ""; 
                        ?>
                        <div class="bg-white p-5 rounded-xl border border-slate-100 flex flex-col xl:flex-row gap-4 items-start xl:items-center hover:border-[#1B263B]/40 transition-colors">
                            <div class="w-full xl:w-2/12">
                                <span class="bg-slate-100 px-3 py-1.5 rounded-lg text-[11px] font-black text-slate-700 border border-slate-200 block text-center truncate uppercase tracking-wider"><?= $cat ?></span>
                            </div>
                            <div class="w-full xl:w-8/12 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block xl:hidden text-[10px] text-slate-500 mb-1">Texto Principal</label>
                                    <input type="text" id="tit_norm_<?= md5($cat) ?>" name="tit_normal[<?= $cat ?>]" value="<?= htmlspecialchars($tit_cat_norm) ?>" placeholder="Ej: Lo mejor en" class="w-full premium-input rounded-lg px-3 py-2 text-xs">
                                </div>
                                <div>
                                    <label class="block xl:hidden text-[10px] text-[#1B263B] mb-1">Texto Láser</label>
                                    <input type="text" id="tit_resal_<?= md5($cat) ?>" name="tit_resaltado[<?= $cat ?>]" value="<?= htmlspecialchars($tit_cat_resal) ?>" placeholder="Ej: drywall, potencia o acabados" class="w-full bg-[#1B263B]/5 border border-[#1B263B]/20 rounded-lg px-3 py-2 text-xs text-[#1B263B] font-black focus:border-[#1B263B] outline-none">
                                </div>
                                <div>
                                    <label class="block xl:hidden text-[10px] text-slate-500 mb-1">Subtítulo</label>
                                    <input type="text" id="sub_<?= md5($cat) ?>" name="subtitulos[<?= $cat ?>]" value="<?= htmlspecialchars($sub_cat) ?>" placeholder="Subtítulo corto" class="w-full premium-input rounded-lg px-3 py-2 text-xs">
                                </div>
                            </div>
                            <div class="w-full xl:w-2/12 flex justify-end">
                                <button type="button" onclick="generarCopyIA('<?= $cat ?>', 'tit_norm_<?= md5($cat) ?>', 'tit_resal_<?= md5($cat) ?>', 'sub_<?= md5($cat) ?>', this)" class="btn-copy-ia-marketing w-full xl:w-auto bg-[#1B263B]/10 text-[#1B263B] border border-[#1B263B]/30 rounded-lg py-2.5 px-4 text-xs font-black hover:bg-[#1B263B] hover:text-white transition-colors flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-robot"></i> <span class="btn-text">IA</span>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-8 sticky bottom-4 flex justify-end z-20">
                        <button type="submit" class="bg-[#1B263B] hover:bg-[#0E75AE] text-white font-black py-4 px-10 rounded-2xl transition-all flex items-center gap-3 text-sm hover:scale-105 transition-transform">
                            <i class="fa-solid fa-cloud-arrow-up text-lg"></i> Guardar y Sincronizar Tienda
                        </button>
                    </div>
                </form>
            </div>
            <script>
                window.iaCopyEnCurso = window.iaCopyEnCurso || false;
                function setEstadoBotonesCopyMarketing(disabled) {
                    document.querySelectorAll('.btn-copy-ia-marketing').forEach(btn => {
                        btn.disabled = disabled;
                        btn.classList.toggle('opacity-40', disabled);
                        btn.classList.toggle('pointer-events-none', disabled);
                    });
                }
                async function generarCopyIA(categoria, idNorm, idResal, idSub, btnElement) {
                    if (window.iaCopyEnCurso) {
                        alert('Espera a que termine la generación anterior (un IA a la vez).');
                        return;
                    }
                    window.iaCopyEnCurso = true;
                    setEstadoBotonesCopyMarketing(true);
                    const icon = btnElement.querySelector('i');
                    const textSpan = btnElement.querySelector('.btn-text');
                    const normEl = document.getElementById(idNorm);
                    const resalEl = document.getElementById(idResal);
                    const subEl = document.getElementById(idSub);
                    icon.className = 'fa-solid fa-circle-notch fa-spin';
                    textSpan.innerText = '...';
                    btnElement.classList.add('bg-[#1B263B]', 'text-white');
                    try {
                        const response = await fetch('dashboard.php?ajax=generar_copy', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': window.IMPROGYP_CSRF_TOKEN || ''
                            },
                            body: JSON.stringify({
                                categoria: categoria,
                                tit_actual: normEl?.value || '',
                                resal_actual: resalEl?.value || '',
                                sub_actual: subEl?.value || '',
                                regenerar: true
                            })
                        });
                        const data = await response.json();
                        if (data.error) {
                            alert('Error IA: ' + data.error);
                        } else if (data.tit_normal && data.sub) {
                            normEl.value = data.tit_normal;
                            resalEl.value = data.tit_resaltado || '';
                            subEl.value = data.sub;
                            icon.className = 'fa-solid fa-check';
                            textSpan.innerText = 'Ok';
                        } else {
                            alert('Formato devuelto incorrecto. Reintenta.');
                        }
                    } catch (error) {
                        console.error('AJAX Error:', error);
                        alert('Error de conexión técnica. Verifica el servidor.');
                    } finally {
                        setTimeout(() => {
                            icon.className = 'fa-solid fa-robot';
                            textSpan.innerText = 'IA';
                            btnElement.classList.remove('bg-[#1B263B]', 'text-white');
                            window.iaCopyEnCurso = false;
                            setEstadoBotonesCopyMarketing(false);
                        }, 2000);
                    }
                }
            </script>
