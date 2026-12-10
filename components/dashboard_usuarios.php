<?php
/**
 * Vista usuarios del dashboard.
 * Espera: $csrf_token, $usuarios_admin, $_SESSION, $_GET.
 */
?>
            <?php 
                if ($_SESSION['admin_rol'] !== 'master') { echo "<script>window.location='dashboard.php';</script>"; exit; }
                $usuarios_db = $pdo->query("SELECT * FROM usuarios_admin ORDER BY rol DESC, usuario ASC")->fetchAll(PDO::FETCH_ASSOC);
                $cupos_restantes = 4 - count($usuarios_db);
            ?>
            <div class="grid grid-cols-1 gap-8 relative z-10">
                <div class="glass-card p-8">
                    <div class="flex justify-between items-center mb-8 border-b border-slate-100 pb-6">
                        <div>
                            <h2 class="text-xl font-black text-slate-900 uppercase">Personal Administrativo</h2>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">
                                <span class="text-[#1B263B]"><?= count($usuarios_db) ?> de 4</span> Cupos Utilizados
                            </p>
                        </div>
                        <?php if ($cupos_restantes > 0): ?>
                            <button onclick="document.getElementById('modal-usuario').classList.remove('hidden'); document.getElementById('form-u-action').value='crear_usuario_admin'; document.getElementById('titulo-modal-u').innerText='Nuevo Gestor'; document.getElementById('form-u-id').value=''; document.getElementById('form-u-nombre').value=''; document.getElementById('form-u-user').value=''; document.getElementById('form-u-pass').required=true;" class="bg-[#1B263B] hover:bg-[#0E75AE] text-white px-5 py-2.5 rounded-xl text-xs font-black flex items-center gap-2 uppercase tracking-widest transition-all">
                                <i class="fa-solid fa-user-plus"></i> Crear Gestor
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                    <th class="px-4 py-4">Usuario / Nombre</th>
                                    <th class="px-4 py-4">Rol / Rango</th>
                                    <th class="px-4 py-4 text-center">Estado</th>
                                    <th class="px-4 py-4 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php foreach($usuarios_db as $u): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors group">
                                        <td class="px-4 py-5">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 font-black text-xs uppercase">
                                                    <?= substr($u['usuario'], 0, 2) ?>
                                                </div>
                                                <div>
                                                    <p class="text-sm font-black text-slate-900"><?= $u['usuario'] ?></p>
                                                    <p class="text-[10px] text-slate-400 font-bold uppercase"><?= $u['nombre'] ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4 py-5">
                                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider <?= $u['rol'] === 'master' ? 'bg-amber-100 text-amber-600' : 'bg-blue-100 text-blue-600' ?>">
                                                <?= $u['rol'] === 'master' ? 'Master Admin' : 'Gestor' ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-5 text-center">
                                            <?php if($u['rol'] !== 'master'): ?>
                                                <label class="relative inline-flex items-center cursor-pointer">
                                                    <input type="checkbox" value="" class="sr-only peer" <?= $u['activo'] ? 'checked' : '' ?> onchange="toggleUsuario(<?= $u['id'] ?>, this.checked ? 1 : 0)">
                                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#1B263B]"></div>
                                                </label>
                                            <?php else: ?>
                                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center justify-center gap-1">
                                                    <i class="fa-solid fa-shield-halved text-[#1B263B]"></i> Activo
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 py-5 text-right">
                                            <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <button onclick="editarUsuarioAdmin(<?= $u['id'] ?>, '<?= $u['usuario'] ?>', '<?= $u['nombre'] ?>')" class="w-8 h-8 rounded-lg bg-white border border-slate-100 text-slate-400 hover:border-blue-500 hover:text-blue-500 transition-all flex items-center justify-center"><i class="fa-solid fa-pen text-[10px]"></i></button>
                                                <?php if($u['rol'] !== 'master'): ?>
                                                    <a href="dashboard.php?view=usuarios&action=eliminar_usuario_admin&id_usuario=<?= $u['id'] ?>" onclick="return confirm('¿Eliminar cuenta?')" class="w-8 h-8 rounded-lg bg-white border border-slate-100 text-slate-400 hover:border-rose-500 hover:text-rose-500 transition-all flex items-center justify-center"><i class="fa-solid fa-trash text-[10px]"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- MODAL GESTIÓN USUARIO -->
            <div id="modal-usuario" class="fixed inset-0 bg-slate-900/60 backdrop-blur-md z-[100] hidden flex items-center justify-center">
                <div class="bg-white rounded-[2.5rem] w-full max-w-md p-10 relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-[#1B263B] blur-[80px] opacity-10"></div>
                    <form method="POST" action="dashboard.php?view=usuarios">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="action" id="form-u-action" value="crear_usuario_admin">
                        <input type="hidden" name="id_usuario" id="form-u-id">
                        
                        <h3 id="titulo-modal-u" class="text-2xl font-black text-slate-900 uppercase tracking-tighter mb-8 italic">Nuevo Gestor</h3>
                        
                        <div class="space-y-6">
                            <div>
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-1 block mb-2">Nombre Completo</label>
                                <input type="text" name="nombre" id="form-u-nombre" required class="w-full bg-slate-50 border border-slate-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:border-[#1B263B] outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-1 block mb-2">Usuario / Nickname</label>
                                <input type="text" name="usuario" id="form-u-user" required class="w-full bg-slate-50 border border-slate-100 rounded-2xl px-5 py-4 text-sm font-bold focus:bg-white focus:border-[#1B263B] outline-none transition-all">
                            </div>
                            <div>
                                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-1 block mb-2">Contraseña (Dejar vacío para mantener)</label>
                                <input type="password" name="password" id="form-u-pass" class="w-full bg-slate-50 border border-slate-100 rounded-2xl px-5 py-4 text-sm font-mono focus:bg-white focus:border-[#1B263B] outline-none transition-all">
                            </div>

                            <div class="flex gap-4 pt-4">
                                <button type="button" onclick="document.getElementById('modal-usuario').classList.add('hidden')" class="flex-1 bg-slate-100 text-slate-400 font-black py-4 rounded-2xl text-xs uppercase tracking-widest hover:bg-slate-200 transition-all">Cancelar</button>
                                <button type="submit" class="flex-1 bg-slate-900 text-white font-black py-4 rounded-2xl text-xs uppercase tracking-widest hover:bg-[#1B263B] transition-all shadow-xl shadow-slate-900/10">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <script>
                function toggleUsuario(id, estado) {
                    const fd = new FormData(); fd.append('action', 'toggle_usuario_admin'); fd.append('id_usuario', id); fd.append('estado', estado); fd.append('csrf_token', '<?= $csrf_token ?>');
                    fetch('dashboard.php', { method: 'POST', body: fd });
                }
                function editarUsuarioAdmin(id, user, nombre) {
                    document.getElementById('form-u-id').value = id;
                    document.getElementById('form-u-user').value = user;
                    document.getElementById('form-u-nombre').value = nombre;
                    document.getElementById('form-u-action').value = 'editar_usuario_admin';
                    document.getElementById('titulo-modal-u').innerText = 'Editar Usuario';
                    document.getElementById('form-u-pass').required = false;
                    document.getElementById('modal-usuario').classList.remove('hidden');
                }
            </script>
