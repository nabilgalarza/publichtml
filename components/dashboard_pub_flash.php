<?php
/** Aviso tras guardar pautas/home + publicación Cloudflare (sesión). */
if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['improgyp_pub_escaparate'])) {
    return;
}
$pubFlash = $_SESSION['improgyp_pub_escaparate'];
unset($_SESSION['improgyp_pub_escaparate']);
$pubOk = !empty($pubFlash['ok']);
$pubMotivo = trim((string) ($pubFlash['motivo'] ?? ''));
if ($pubMotivo === '' && $pubOk) {
    $pubMotivo = 'Publicado en Cloudflare.';
}
?>
<?php if ($pubOk): ?>
<div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl mb-6 text-sm font-bold flex items-start gap-2 relative z-10">
    <i class="fa-solid fa-cloud-arrow-up mt-0.5"></i>
    <span>Tienda pública actualizada. <?= htmlspecialchars($pubMotivo) ?></span>
</div>
<?php else: ?>
<div class="bg-amber-50 border border-amber-200 text-amber-900 p-4 rounded-2xl mb-6 text-sm font-bold flex items-start gap-2 relative z-10">
    <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
    <span>Guardado en el panel, pero <strong>no se publicó</strong> en Cloudflare. <?= htmlspecialchars($pubMotivo) ?> Ejecuta <code class="text-xs bg-white/80 px-1 rounded">php scripts/exportar_tienda_estatica.php</code> desde este proyecto (MAMP).</span>
</div>
<?php endif; ?>