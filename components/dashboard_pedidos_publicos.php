<?php
/**
 * Vista pedidos_publicos del dashboard.
 * Espera: $csrf_token, $pedidos_publicos, $_GET.
 */
?>
            <div class="glass-card overflow-hidden flex flex-col hover:border-[#1B263B]/40 transition-colors relative z-10">
                <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                    <h2 class="text-xl font-black text-slate-900 uppercase tracking-tighter">Pedidos de la Tienda (Público)</h2>
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest bg-white px-3 py-1 rounded-full border border-slate-100">
                        Total: <?= count($pedidos_publicos) ?> registros
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-slate-500 border-b border-slate-100 bg-slate-50/50 text-xs uppercase tracking-wider font-black">
                            <tr>
                                <th class="p-4">Fecha / ID</th>
                                <th class="p-4">Origen (Marketing)</th>
                                <th class="p-4">Productos Detallados</th>
                                <th class="p-4">Total</th>
                                <th class="p-4 text-center">Estado Captura</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach($pedidos_publicos as $ped): 
                                $items = json_decode($ped['items_json'] ?? '[]', true) ?: [];
                                $is_ai = strpos($ped['source'] ?? '', 'IA:') !== false;
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="p-4 align-top">
                                    <p class="font-black text-slate-900">#<?= $ped['id'] ?></p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase"><?= date('d/m/Y H:i', strtotime($ped['fecha'] ?? 'now')) ?></p>
                                </td>
                                <td class="p-4 align-top">
                                    <?php if($is_ai): ?>
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-500 text-[9px] font-black uppercase tracking-tighter flex items-center gap-1 w-fit mb-1">
                                            <i class="fa-solid fa-brain"></i> IA Advisor
                                        </span>
                                        <p class="text-[11px] text-slate-600 font-medium leading-tight">"<?= htmlspecialchars(str_replace('IA: ', '', $ped['source'] ?? '')) ?>"</p>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-400 text-[9px] font-black uppercase tracking-tighter flex items-center gap-1 w-fit mb-1">
                                            <i class="fa-solid fa-mouse-pointer"></i> Directo
                                        </span>
                                        <p class="text-[11px] text-slate-400 italic">Navegación manual</p>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 align-top">
                                    <div class="space-y-1">
                                        <?php foreach($items as $it): ?>
                                            <div class="flex items-center gap-2 text-[11px]">
                                                <span class="w-4 h-4 rounded bg-slate-100 flex items-center justify-center font-black text-[9px]"><?= $it['cantidad'] ?? 1 ?></span>
                                                <span class="text-slate-600 font-medium"><?= htmlspecialchars($it['nombre'] ?? 'Producto') ?></span>
                                                <span class="text-slate-400 italic">($<?= number_format($it['precio'] ?? 0, 2) ?>)</span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="p-4 align-top">
                                    <p class="font-black text-[#1B263B] text-lg">$<?= number_format($ped['total'] ?? 0, 2) ?></p>
                                </td>
                                <td class="p-4 align-top text-center">
                                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-600 border border-emerald-100">
                                        <?= str_replace('_', ' ', $ped['status'] ?? 'contacto_iniciado') ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
