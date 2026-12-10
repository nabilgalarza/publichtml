<?php
/**
 * Vista pedidos del dashboard.
 * Espera: $csrf_token, $pedidos, $_GET.
 */
?>
            <div class="glass-card overflow-hidden flex flex-col hover:border-[#1B263B]/40 transition-colors relative z-10">
                <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                    <h2 class="text-xl font-black text-slate-900 uppercase tracking-tighter">Listado de Órdenes Recientes</h2>
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest bg-white px-3 py-1 rounded-full border border-slate-100">
                        Total: <?= count($pedidos) ?> pedidos
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-slate-500 border-b border-slate-100 bg-slate-50/50 text-xs uppercase tracking-wider font-black">
                            <tr>
                                <th class="p-4">Fecha / ID</th>
                                <th class="p-4">Cliente / RUC</th>
                                <th class="p-4">Productos Detallados</th>
                                <th class="p-4">Total</th>
                                <th class="p-4 text-center">Estado</th>
                                <th class="p-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach($pedidos as $ped): 
                                $items = json_decode($ped['items_json'], true) ?: [];
                                $status_colors = [
                                    'pendiente' => 'bg-amber-100 text-amber-600',
                                    'confirmado' => 'bg-blue-100 text-blue-600',
                                    'despachado' => 'bg-emerald-100 text-emerald-600',
                                    'cancelado' => 'bg-rose-100 text-rose-600'
                                ];
                                $color = $status_colors[$ped['status']] ?? 'bg-slate-100 text-slate-600';
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="p-4 align-top">
                                    <p class="font-black text-slate-900">#<?= $ped['id'] ?></p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase"><?= date('d/m/Y H:i', strtotime($ped['fecha'])) ?></p>
                                </td>
                                <td class="p-4 align-top">
                                    <p class="font-black text-slate-900"><?= htmlspecialchars((string) $ped['nombre_cliente'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest"><?= htmlspecialchars((string) $ped['ruc_cliente'], ENT_QUOTES, 'UTF-8') ?></p>
                                </td>
                                <td class="p-4 align-top">
                                    <div class="space-y-1">
                                        <?php foreach($items as $it): ?>
                                            <div class="flex items-center gap-2 text-[11px]">
                                                <span class="w-4 h-4 rounded bg-slate-100 flex items-center justify-center font-black text-[9px]"><?= htmlspecialchars((string) ($it['cantidad'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="text-slate-600 font-medium"><?= htmlspecialchars((string) ($it['producto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="text-slate-400 italic">(<?= htmlspecialchars((string) ($it['precio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="p-4 align-top">
                                    <p class="font-black text-[#1B263B] text-lg">$<?= number_format((float) $ped['total'], 2) ?></p>
                                </td>
                                <td class="p-4 align-top text-center">
                                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $color ?>">
                                        <?= htmlspecialchars((string) $ped['status'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="p-4 align-top text-right">
                                    <form method="POST" action="dashboard.php?view=pedidos" class="flex flex-col gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="action" value="actualizar_status_pedido">
                                        <input type="hidden" name="id_pedido" value="<?= $ped['id'] ?>">
                                        <select name="nuevo_status" onchange="this.form.submit()" class="text-[10px] font-black uppercase tracking-widest border border-slate-200 rounded-lg px-2 py-1.5 focus:border-[#1B263B] outline-none bg-white shadow-sm">
                                            <option value="pendiente" <?= $ped['status'] == 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="confirmado" <?= $ped['status'] == 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                                            <option value="despachado" <?= $ped['status'] == 'despachado' ? 'selected' : '' ?>>Despachado</option>
                                            <option value="cancelado" <?= $ped['status'] == 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
