<?php
/**
 * Vista distribuidores del dashboard.
 * Espera: $csrf_token, B2B vars/lists, improgyp_b2b_* , $_GET.
 */
$b2b_solo_lectura = !improgyp_b2b_admin_puede_gestionar();
?>
            <?php if (!improgyp_b2b_publico_activo()): ?>
                <div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-xl mb-6 text-sm font-bold flex flex-wrap items-center gap-3 relative z-10">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Portal B2B <strong>apagado</strong> para el público. Aquí sigues viendo métricas y mayoristas. Actívalo en <a href="?view=sistema" class="underline text-[#1B263B]">Estado del Sistema</a>.</span>
                </div>
            <?php endif; ?>
            <?php if ($b2b_solo_lectura): ?>
                <div class="bg-slate-100 border border-slate-200 text-slate-600 p-4 rounded-xl mb-6 text-xs font-bold relative z-10">
                    <i class="fa-solid fa-lock"></i> Modo solo lectura: el módulo está en preparación. Solo master puede crear o editar mayoristas.
                </div>
            <?php endif; ?>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8 relative z-10">
                <div>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tighter uppercase italic">Directorio VIP <span class="text-[#1B263B]">B2B</span></h1>
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Inteligencia de Datos y Gestión de Mayoristas</p>
                </div>
                <div class="flex gap-3">
                    <a href="dashboard.php?action=exportar_b2b" class="bg-white hover:bg-[#1B263B] hover:text-white text-[#1B263B] px-6 py-3 rounded-2xl text-xs font-black transition-all duration-300 flex items-center gap-3 border border-slate-100 shadow-sm hover:shadow-xl group" title="Descargar historial de cotizaciones B2B en Excel">
                        <i class="fa-solid fa-file-csv text-lg group-hover:scale-110 transition-transform"></i> Descargar Informe B2B
                    </a>
                </div>
            </div>

            <!-- DASHBOARD DE INTELIGENCIA B2B (NUEVO) -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 relative z-10 mb-8">
                
                <!-- RECUADRO 1: RESCATE B2B (Movido de Radar) -->
                <div class="glass-card p-6 flex flex-col hover:border-amber-400/40 transition-all duration-300">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-50">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg border border-amber-100">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 leading-tight uppercase tracking-tighter">Rescate B2B</h2>
                            <p class="text-[9px] text-slate-400 uppercase font-bold tracking-widest">Mesa de Dinero Abandonada</p>
                        </div>
                    </div>
                    <div class="flex-1 flex flex-col gap-3 overflow-y-auto custom-scrollbar max-h-[320px] pr-2">
                        <?php if(empty($dinero_mesa)): ?>
                            <div class="text-center py-10 opacity-40">
                                <i class="fa-solid fa-check-double text-2xl mb-2 text-[#1B263B]"></i>
                                <p class="text-[10px] font-black uppercase tracking-widest">Cartera al día</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($dinero_mesa as $cot): 
                                $nombre_cliente = !empty($cot['cliente_nombre']) ? htmlspecialchars($cot['cliente_nombre']) : 'Postulante VIP';
                                $telefono = !empty($cot['cliente_telefono']) ? $cot['cliente_telefono'] : '';
                                $descuento = !empty($cot['cliente_descuento']) ? $cot['cliente_descuento'] : '0';
                                $mensaje_wa = "Hola {$nombre_cliente}, notamos que estuviste cotizando en nuestro portal mayorista. Recuerda que tienes un {$descuento}% de descuento esperándote. ¿Deseas que terminemos de procesar tu pedido?";
                                $link_wa = $telefono ? "https://wa.me/593" . ltrim($telefono, '0') . "?text=" . urlencode($mensaje_wa) : "#";
                            ?>
                                <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-100 hover:border-amber-500/30 transition-all group">
                                    <div class="flex justify-between items-start mb-2">
                                        <div class="flex-1 pr-2">
                                            <p class="text-slate-900 font-black text-xs truncate max-w-[140px]"><?= $nombre_cliente ?></p>
                                            <p class="text-[9px] text-slate-400 font-bold uppercase tracking-tighter italic"><?= date('d M, h:i A', strtotime($cot['fecha_cot'])) ?></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-amber-600 font-black text-sm">$<?= number_format($cot['total_cotizado'], 0) ?></p>
                                            <p class="text-[8px] text-slate-400 uppercase font-black"><?= $cot['items'] ?> Unidades</p>
                                        </div>
                                    </div>
                                    <?php if($telefono): ?>
                                        <div class="flex gap-1.5 mt-1">
                                            <a href="<?= $link_wa ?>" target="_blank" class="flex-1 bg-[#25D366]/10 hover:bg-[#25D366] hover:text-white text-[#25D366] text-[10px] font-black py-1.5 rounded-lg text-center transition-all flex items-center justify-center gap-1.5 uppercase tracking-widest">
                                                <i class="fa-brands fa-whatsapp"></i> Impulsar
                                            </a>
                                            <button type="button" onclick="resolverB2B('<?= $cot['main_sess'] ?>', this)" class="bg-slate-100 hover:bg-[#1B263B] hover:text-white text-slate-400 text-[10px] font-black px-3 py-1.5 rounded-lg transition-all" title="Marcar como Gestionado">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- RECUADRO 2: FIDELIDAD VIP (TOP VIPS) -->
                <div class="glass-card p-6 flex flex-col hover:border-indigo-400/40 transition-all duration-300">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-50">
                        <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg border border-indigo-100">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 leading-tight uppercase tracking-tighter">Fidelidad VIP</h2>
                            <p class="text-[9px] text-slate-400 uppercase font-bold tracking-widest">Mayores tasas de conversión</p>
                        </div>
                    </div>
                    <div class="flex-1 space-y-5 py-2">
                        <?php if(empty($top_vips_conversion)): ?>
                            <p class="text-[10px] text-slate-400 text-center py-10 uppercase tracking-widest font-black">Esperando interacciones...</p>
                        <?php else: ?>
                            <?php foreach($top_vips_conversion as $idx => $vip): 
                                $tasa = $vip['total_cotizaciones'] > 0 ? ($vip['convertidas'] / $vip['total_cotizaciones']) * 100 : 0;
                            ?>
                                <div>
                                    <div class="flex justify-between items-center mb-1.5">
                                        <span class="text-xs font-black text-slate-800 flex items-center gap-2">
                                            <span class="w-4 h-4 rounded bg-slate-100 text-[9px] flex items-center justify-center text-slate-400"><?= $idx+1 ?></span>
                                            <?= htmlspecialchars($vip['nombre']) ?>
                                        </span>
                                        <span class="text-[10px] font-black <?= $tasa > 50 ? 'text-[#1B263B]' : 'text-indigo-500' ?>"><?= round($tasa) ?>% Conv.</span>
                                    </div>
                                    <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-indigo-500 to-[#1B263B] transition-all duration-1000" style="width: <?= $tasa ?>% shadow-sm"></div>
                                    </div>
                                    <div class="flex justify-between mt-1 opacity-60">
                                        <span class="text-[8px] uppercase font-bold tracking-wider text-slate-400"><?= $vip['total_cotizaciones'] ?> Cotizados</span>
                                        <span class="text-[8px] uppercase font-bold tracking-wider text-slate-400"><?= $vip['convertidas'] ?> Cerrados</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4 pt-4 border-t border-slate-50 flex items-center justify-between">
                        <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Ticket Promedio B2B:</span>
                        <span class="text-xs font-black text-slate-900 bg-slate-50 px-2 py-1 rounded-lg">$<?= number_format($ticket_promedio_b2b, 0) ?></span>
                    </div>
                </div>

                <!-- RECUADRO 3: PRODUCTOS ESTRELLA B2B -->
                <div class="glass-card p-6 flex flex-col hover:border-[#1B263B]/40 transition-all duration-300">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-50">
                        <div class="w-10 h-10 rounded-xl bg-[#1B263B]/10 text-[#1B263B] flex items-center justify-center text-lg border border-[#1B263B]/20">
                            <i class="fa-solid fa-star"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 leading-tight uppercase tracking-tighter">Estrellas VIP</h2>
                            <p class="text-[9px] text-slate-400 uppercase font-bold tracking-widest">Lo más solicitado por mayoristas</p>
                        </div>
                    </div>
                    <div class="flex-1 space-y-4">
                        <?php if(empty($productos_estrella_b2b)): ?>
                             <p class="text-[10px] text-slate-400 text-center py-10 uppercase tracking-widest font-black">Sin datos de volumen...</p>
                        <?php else: ?>
                            <?php foreach($productos_estrella_b2b as $p): ?>
                                <div class="flex items-center gap-3 bg-slate-50/50 p-2.5 rounded-xl border border-slate-100">
                                    <div class="w-8 h-8 rounded-lg bg-white flex items-center justify-center text-[#1B263B] text-xs font-black border border-slate-200">
                                        <?= $p['total'] ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[11px] font-black text-slate-800 truncate"><?= htmlspecialchars($p['producto_nombre']) ?></p>
                                        <p class="text-[8px] text-slate-400 uppercase font-bold tracking-wider">Unidades Cotizadas</p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="mt-6 p-4 rounded-2xl bg-gradient-to-br from-[#1B263B]/20 to-indigo-500/10 border border-[#1B263B]/20">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-bolt-lightning text-[#1B263B] animate-bounce"></i>
                            <div>
                                <p class="text-[9px] font-black text-slate-800 uppercase tracking-tighter">Oportunidad VIP</p>
                                <p class="text-[8px] text-slate-500 leading-tight">Sugiere packs basados en interés real.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <?php if (!empty($pedidos_b2b_recientes)): ?>
            <div class="glass-card p-6 mb-8 relative z-10 border-[#1B263B]/20">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-black text-slate-900 uppercase tracking-tight flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice-dollar text-[#1B263B]"></i> Últimos pedidos formales B2B
                    </h3>
                    <a href="?view=pedidos" class="text-[10px] font-black uppercase tracking-widest text-[#1B263B] hover:underline">Ver todos</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-[10px] font-black text-slate-400 uppercase">
                            <tr><th class="py-2 pr-4">#</th><th class="py-2 pr-4">Cliente</th><th class="py-2 pr-4">Total</th><th class="py-2">Estado</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($pedidos_b2b_recientes as $pb): ?>
                            <tr>
                                <td class="py-2 font-mono text-xs">#<?= (int)$pb['id'] ?></td>
                                <td class="py-2"><span class="font-bold text-slate-800"><?= htmlspecialchars($pb['nombre_cliente']) ?></span><br><span class="text-[10px] text-slate-400"><?= htmlspecialchars($pb['ruc_cliente']) ?></span></td>
                                <td class="py-2 font-black text-[#1B263B]">$<?= number_format((float)$pb['total'], 2) ?></td>
                                <td class="py-2"><span class="text-[10px] font-black uppercase px-2 py-0.5 rounded bg-slate-100"><?= htmlspecialchars($pb['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_b2b_pin'])): $fb = $_SESSION['flash_b2b_pin']; unset($_SESSION['flash_b2b_pin']); ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 p-4 rounded-xl mb-6 text-sm relative z-10">
                    <p class="font-black mb-1"><i class="fa-solid fa-key"></i> Mayorista creado — copia el PIN ahora (no se volverá a mostrar)</p>
                    <p class="font-mono text-xs mt-2"><strong><?= htmlspecialchars($fb['nombre']) ?></strong> · RUC <?= htmlspecialchars($fb['ruc']) ?> · PIN <span class="text-lg font-black"><?= htmlspecialchars($fb['pin']) ?></span></p>
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'historial_limpio'): ?>
                <div class="bg-[#1B263B]/20 border border-[#1B263B]/50 text-[#1B263B] p-4 rounded-lg mb-6 text-sm font-bold flex items-center gap-2 relative z-10">
                    <i class="fa-solid fa-broom"></i> Historial del cliente limpiado con éxito.
                </div>
            <?php endif; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'b2b_estado_usuario'): ?>
                <div class="bg-[#1B263B]/10 border border-[#1B263B]/30 text-[#1B263B] p-4 rounded-lg mb-6 text-sm font-bold relative z-10"><i class="fa-solid fa-toggle-on"></i> Estado del mayorista actualizado.</div>
            <?php endif; ?>
            <?php if(isset($_GET['err']) && $_GET['err'] === 'b2b_solo_lectura'): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-lg mb-6 text-sm font-bold relative z-10">No tienes permiso para modificar mayoristas mientras el módulo está en preparación.</div>
            <?php endif; ?>
            <?php if(isset($_GET['err']) && $_GET['err'] === 'pin_requerido'): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 p-4 rounded-lg mb-6 text-sm font-bold relative z-10">El PIN es obligatorio al crear un mayorista nuevo.</div>
            <?php endif; ?>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 relative z-10">
                
                <?php if (!$b2b_solo_lectura): ?>
                <div class="glass-card p-6 h-fit hover:border-[#1B263B]/40 transition-colors" id="panel-form-b2b">
                    <h2 id="titulo-form-b2b" class="text-lg font-black text-slate-900 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-user-plus text-[#1B263B]"></i> Nuevo Mayorista
                    </h2>
                    <form method="POST" action="dashboard.php?view=distribuidores" class="space-y-4" autocomplete="off">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" value="crear_usuario_b2b">
                        
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">RUC / ID</label>
                            <input type="text" name="ruc" id="b2b_ruc" required autocomplete="off" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Nombre Negocio</label>
                            <input type="text" name="nombre" id="b2b_nombre" required autocomplete="off" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">PIN Clave</label>
                                <input type="password" name="pin" id="b2b_pin" autocomplete="new-password" placeholder="Obligatorio al crear" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm font-mono">
                            </div>
                            <div>
                                <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Dscto (%)</label>
                                <input type="number" step="0.01" name="descuento" id="b2b_descuento" required class="w-full premium-input rounded-lg px-3 py-2.5 text-[#1B263B] text-sm font-black">
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-black text-slate-500 uppercase tracking-wider mb-1 block">Teléfono WP</label>
                            <input type="text" name="telefono" id="b2b_telefono" required placeholder="099..." autocomplete="off" class="w-full premium-input rounded-lg px-3 py-2.5 text-sm">
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="submit" id="btn-submit-b2b" class="flex-1 bg-[#1B263B] text-white hover:bg-[#0E75AE] font-black py-3 rounded-xl transition-all shadow-lg shadow-[#1B263B]/20 uppercase tracking-widest text-xs">Generar Acceso B2B</button>
                            <button type="button" id="btn-cancel-b2b" onclick="limpiarFormB2B()" class="hidden bg-slate-100 text-slate-500 hover:bg-slate-200 font-bold py-3 px-4 rounded-xl transition-colors border border-slate-200" title="Cancelar">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                <div class="glass-card p-6 h-fit border-slate-200 text-center text-slate-400">
                    <i class="fa-solid fa-lock text-2xl mb-3"></i>
                    <p class="text-xs font-black uppercase tracking-widest">Alta de mayoristas deshabilitada</p>
                </div>
                <?php endif; ?>

                <div class="<?= $b2b_solo_lectura ? 'xl:col-span-3' : 'xl:col-span-2' ?> glass-card overflow-hidden flex flex-col hover:border-[#1B263B]/40 transition-colors">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-slate-500 border-b border-slate-100 bg-slate-50/50 text-xs uppercase tracking-wider font-black">
                                <tr>
                                    <th class="p-4">Cliente VIP</th>
                                    <th class="p-4">Credenciales</th>
                                    <th class="p-4 text-center">Beneficio</th>
                                    <th class="p-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach($usuarios_b2b as $u): 
                                    $tel_wa = preg_replace('/[^0-9]/', '', $u['telefono']); 
                                    if (strpos($tel_wa, '09') === 0) { $tel_wa = '593' . substr($tel_wa, 1); } 
                                    $link_app = $base_url . "/b2b/"; 
                                    $mensaje_wp = rawurlencode("¡Hola *{$u['nombre']}*! Bienvenido al Club VIP de IMPROGYP.\n\n📱 Accede a tu cotizador IA:\n{$link_app}\n\n*Usuario (RUC):* {$u['ruc']}\n*Beneficio:* {$u['descuento']}% OFF\n\nTu PIN te lo compartimos por este medio de forma segura."); 
                                ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="p-4 align-middle">
                                        <p class="font-black text-slate-900 text-[15px]"><?= htmlspecialchars($u['nombre']) ?></p>
                                        <p class="text-[11px] text-slate-500 font-bold uppercase tracking-tight"><i class="fa-brands fa-whatsapp text-[#25D366]"></i> <?= $u['telefono'] ?></p>
                                    </td>
                                    <td class="p-4 align-middle font-mono text-slate-600 text-xs">
                                        <span class="text-slate-400">ID:</span> <?= htmlspecialchars($u['ruc']) ?><br>
                                        <span class="text-slate-400">PIN:</span> <span class="tracking-widest">••••••</span>
                                    </td>
                                    <td class="p-4 align-middle text-center">
                                        <span class="bg-[#1B263B]/10 text-[#1B263B] px-2.5 py-1 rounded-lg font-black text-xs border border-[#1B263B]/20"><?= floatval($u['descuento']) ?>%</span>
                                        <?php if ((int)($u['activo'] ?? 1) === 0): ?>
                                            <span class="block mt-1 text-[9px] font-black uppercase text-rose-500">Suspendido</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 align-middle text-right space-x-1 whitespace-nowrap">
                                        <button type="button" onclick="abrirChatB2B('<?= htmlspecialchars($u['ruc'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['nombre'], ENT_QUOTES) ?>')" class="w-8 h-8 bg-indigo-500/10 text-indigo-400 rounded-lg hover:bg-indigo-500 hover:text-white transition-colors" title="Ver Historial de Chat IA">
                                            <i class="fa-solid fa-comments"></i>
                                        </button>
                                        <form method="POST" action="dashboard.php?view=distribuidores" onsubmit="return confirm('¿Seguro que deseas vaciar el historial de chat de este cliente?');" class="inline-block">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="action" value="limpiar_historial_b2b">
                                            <input type="hidden" name="ruc_cliente" value="<?= htmlspecialchars($u['ruc']) ?>">
                                            <button type="submit" class="w-8 h-8 bg-amber-500/10 text-amber-500 rounded-lg flex items-center justify-center hover:bg-amber-500 hover:text-white transition-colors" title="Limpiar Historial de Chat">
                                                <i class="fa-solid fa-broom"></i>
                                            </button>
                                        </form>
                                        <?php if (!$b2b_solo_lectura): ?>
                                        <a href="https://wa.me/<?= htmlspecialchars($tel_wa) ?>?text=<?= $mensaje_wp ?>" target="_blank" class="inline-flex w-8 h-8 bg-[#25D366]/10 text-[#25D366] rounded-lg items-center justify-center hover:bg-[#25D366] hover:text-white transition-colors" title="Enviar credenciales (incluye PIN actual)">
                                            <i class="fa-brands fa-whatsapp"></i>
                                        </a>
                                        <form method="POST" action="dashboard.php?view=distribuidores" class="inline-block" title="<?= (int)($u['activo'] ?? 1) ? 'Suspender acceso' : 'Reactivar' ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="action" value="toggle_usuario_b2b">
                                            <input type="hidden" name="id_b2b" value="<?= $u['id'] ?>">
                                            <input type="hidden" name="activo" value="<?= (int)($u['activo'] ?? 1) ? 0 : 1 ?>">
                                            <button type="submit" class="w-8 h-8 <?= (int)($u['activo'] ?? 1) ? 'bg-slate-100 text-slate-500' : 'bg-emerald-500/10 text-emerald-600' ?> rounded-lg hover:bg-[#1B263B] hover:text-white transition-colors">
                                                <i class="fa-solid <?= (int)($u['activo'] ?? 1) ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                            </button>
                                        </form>
                                        <button type="button" onclick="editarB2B('<?= htmlspecialchars($u['ruc'], ENT_QUOTES) ?>', '<?= htmlspecialchars($u['nombre'], ENT_QUOTES) ?>', <?= $u['descuento'] ?>, '<?= htmlspecialchars($u['telefono'], ENT_QUOTES) ?>')" class="w-8 h-8 bg-blue-500/10 text-blue-400 rounded-lg hover:bg-blue-500 hover:text-white transition-colors">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                        <form method="POST" action="dashboard.php?view=distribuidores" onsubmit="return confirm('¿Revocar acceso?');" class="inline-block">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="action" value="eliminar_usuario_b2b">
                                            <input type="hidden" name="id_b2b" value="<?= $u['id'] ?>">
                                            <button type="submit" class="w-8 h-8 bg-rose-500/10 text-rose-500 rounded-lg flex items-center justify-center hover:bg-rose-500 hover:text-white transition-colors">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="modal-chat-b2b" class="fixed inset-0 bg-slate-900/15 backdrop-blur-sm z-50 hidden flex items-center justify-center opacity-0 transition-opacity">
                    <div class="bg-white rounded-2xl w-full max-w-lg mx-4 flex flex-col h-[600px] max-h-[85vh] transform scale-95 transition-transform border border-slate-200 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.28)]" id="modal-chat-content">
                        <div class="p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50 rounded-t-2xl">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-500 flex items-center justify-center"><i class="fa-solid fa-robot"></i></div>
                                <div>
                                    <h3 class="font-black text-slate-800 text-sm" id="chat-b2b-nombre">Cliente VIP</h3>
                                    <p class="text-[10px] text-slate-500 uppercase tracking-widest" id="chat-b2b-ruc">RUC</p>
                                </div>
                            </div>
                            <button type="button" onclick="cerrarChatB2B()" class="text-slate-400 hover:text-rose-500 transition-colors w-8 h-8 flex items-center justify-center rounded-full hover:bg-rose-50"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                        <div id="chat-b2b-messages" class="flex-1 overflow-y-auto p-4 bg-slate-50/50 custom-scrollbar">
                        </div>
                        <div class="p-3 border-t border-slate-100 bg-white rounded-b-2xl text-center">
                            <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><i class="fa-solid fa-lock text-[#1B263B] mr-1"></i> Historial Encriptado</span>
                        </div>
                    </div>
                </div>

                </div>

            <style>
                .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
                .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
                .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
            </style>

            <script>
                function editarB2B(ruc, nombre, descuento, telefono) { 
                    document.getElementById('b2b_ruc').value = ruc; document.getElementById('b2b_ruc').readOnly = true; document.getElementById('b2b_ruc').classList.add('opacity-50'); 
                    document.getElementById('b2b_nombre').value = nombre; 
                    document.getElementById('b2b_pin').value = ''; 
                    document.getElementById('b2b_pin').placeholder = 'Dejar vacío para mantener';
                    document.getElementById('b2b_descuento').value = descuento; 
                    document.getElementById('b2b_telefono').value = telefono; 
                    document.getElementById('titulo-form-b2b').innerHTML = '<i class="fa-solid fa-pen text-blue-400"></i> Editando Cliente'; 
                    document.getElementById('btn-submit-b2b').innerText = 'Actualizar Datos'; 
                    document.getElementById('btn-cancel-b2b').classList.remove('hidden'); 
                    document.getElementById('panel-form-b2b').scrollIntoView({behavior: 'smooth'}); 
                } 
                function limpiarFormB2B() { 
                    document.getElementById('b2b_ruc').value = ''; document.getElementById('b2b_ruc').readOnly = false; document.getElementById('b2b_ruc').classList.remove('opacity-50'); 
                    document.getElementById('b2b_nombre').value = ''; 
                    document.getElementById('b2b_pin').value = ''; 
                    document.getElementById('b2b_descuento').value = ''; 
                    document.getElementById('b2b_telefono').value = ''; 
                    document.getElementById('titulo-form-b2b').innerHTML = '<i class="fa-solid fa-user-plus text-[#1B263B]"></i> Nuevo Mayorista'; 
                    document.getElementById('btn-submit-b2b').innerText = 'Generar Acceso B2B'; 
                    document.getElementById('btn-cancel-b2b').classList.add('hidden'); 
                }

                async function resolverB2B(sessionId, btn) {
                    if(!confirm('¿Marcar esta cotización como gestionada?')) return;
                    const card = btn.closest('.group');
                    card.style.opacity = '0.5';
                    card.style.pointerEvents = 'none';
                    try {
                        const response = await fetch('dashboard.php?ajax=marcar_gestionado_b2b', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': window.IMPROGYP_CSRF_TOKEN || ''
                            },
                            body: JSON.stringify({session_id: sessionId})
                        });
                        const res = await response.json();
                        if (res.status === 'success') {
                            card.style.transform = 'scale(0.8)';
                            card.style.opacity = '0';
                            setTimeout(() => card.remove(), 300);
                        }
                    } catch (e) { 
                        card.style.opacity = '1'; 
                        card.style.pointerEvents = 'all';
                    }
                }

                async function abrirChatB2B(ruc, nombre) {
                    document.getElementById('chat-b2b-nombre').innerText = nombre;
                    document.getElementById('chat-b2b-ruc').innerText = 'RUC: ' + ruc;
                    const container = document.getElementById('chat-b2b-messages');
                    container.innerHTML = '<div class="text-center text-slate-400 py-10"><i class="fa-solid fa-circle-notch fa-spin text-2xl mb-2"></i><br><span class="text-xs">Cargando historial...</span></div>';
                    
                    const modal = document.getElementById('modal-chat-b2b');
                    modal.classList.remove('hidden');
                    setTimeout(() => {
                        modal.classList.remove('opacity-0');
                        document.getElementById('modal-chat-content').classList.remove('scale-95');
                    }, 10);

                    try {
                        const response = await fetch(`dashboard.php?ajax=cargar_chat_b2b&ruc=${ruc}`);
                        const mensajes = await response.json();
                        
                        if (mensajes.length === 0) {
                            container.innerHTML = '<div class="text-center text-slate-400 py-10"><i class="fa-regular fa-comments text-3xl mb-3 opacity-50"></i><br><span class="text-sm">No hay mensajes registrados con la IA.</span></div>';
                            return;
                        }

                        let html = '';
                        mensajes.forEach(msg => {
                            const isIA = msg.remitente === 'ia';
                            const time = new Date(msg.fecha).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                            
                            let formattedMsg = msg.mensaje
                                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                                .replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" class="text-blue-500 underline font-bold">$1</a>');
                                
                            const hasTable = formattedMsg.includes('|---|') || formattedMsg.includes('| Img |');
                            const alignClass = isIA ? 'justify-start' : 'justify-end';
                            const flexDir = isIA ? 'items-start' : 'items-end';
                            const bubbleColor = isIA ? 'bg-white border border-slate-200 text-slate-700 rounded-tr-xl' : 'bg-[#1B263B]/10 text-slate-900 rounded-tl-xl border border-[#1B263B]/20';
                            const textStyle = hasTable ? 'whitespace-pre overflow-x-auto custom-scrollbar font-mono text-[11px]' : 'whitespace-pre-wrap text-[13px] break-words';

                            html += `
                            <div class="flex ${alignClass} mb-4">
                                <div class="max-w-[85%] flex flex-col ${flexDir}">
                                    <div class="px-4 py-3 rounded-b-xl ${bubbleColor} leading-relaxed w-fit max-w-full ${textStyle}">${formattedMsg.trim()}</div>
                                    <div class="text-[9px] text-slate-400 mt-1 flex gap-1 items-center font-bold">
                                        ${isIA ? '<i class="fa-solid fa-robot text-indigo-400"></i> IA' : 'Cliente'} • ${time}
                                    </div>
                                </div>
                            </div>`;
                        });
                        container.innerHTML = html;
                        container.scrollTop = container.scrollHeight;
                    } catch (error) {
                        container.innerHTML = '<div class="text-center text-rose-500 py-10"><i class="fa-solid fa-triangle-exclamation text-2xl mb-2"></i><br><span class="text-xs">Error al cargar el historial.</span></div>';
                    }
                }

                function cerrarChatB2B() {
                    const modal = document.getElementById('modal-chat-b2b');
                    modal.classList.add('opacity-0');
                    document.getElementById('modal-chat-content').classList.add('scale-95');
                    setTimeout(() => {
                        modal.classList.add('hidden');
                    }, 300);
                }
            </script>
