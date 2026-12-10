# Solicitud Hostinger — Excluir CDN / caché en `dashboard.php`

**Sitio / dominio:** [TU_DOMINIO.com]  
**Ruta afectada:** `/dashboard.php` (y subrutas con query, p. ej. `dashboard.php?view=ads`)  
**Fecha:** [DD/MM/AAAA]  
**Contacto:** [email / ticket]

---

## Resumen

Necesitamos que el **panel de administración** (`dashboard.php`) **no pase por CDN ni caché de borde** (Hostinger CDN / proxy / LiteSpeed cache). El resto del sitio público **sí** puede seguir con CDN activo.

Es un panel privado con formularios POST, subida de imágenes y respuestas dinámicas. Cachear o transformar esa respuesta provoca errores al guardar/editar y contenido desactualizado.

---

## Qué pedimos (acción concreta)

1. **Cache Bypass / Exclude from CDN** para:
   - `/dashboard.php`
   - `/dashboard.php*` (cualquier query string: `?view=`, `?msg=`, etc.)

2. Si aplica en el plan:
   - Desactivar **caché de página** (LiteSpeed Cache / “Cache HTML”) solo para esa URL.
   - No aplicar **recompresión / transformación** agresiva (gzip/zstd en edge) que altere el body del admin.

3. **No** desactivar el CDN de todo el dominio — solo el admin.

---

## Por qué

- `dashboard.php` es un monolito PHP de admin (~300 KB, muchas vistas y POSTs).
- Ya enviamos headers anti-caché desde la app (`Cache-Control: no-store`, etc.), pero el **CDN de borde** a veces igual cachea o transforma la respuesta.
- El catálogo público (`/`, productos, assets) **sí** se beneficia del CDN; el admin **no**.

---

## Criterio de éxito (cómo verificar)

Tras el cambio, con CDN del sitio **encendido**:

1. Abrir `https://[TU_DOMINIO]/dashboard.php` (logueado) → carga normal.
2. Guardar un cambio en Ads / Apariencia / Catálogo → el POST responde OK (sin 403/413/HTML de error del proxy).
3. Recargar el admin → se ve el cambio reciente (no HTML viejo cacheado).
4. El resto del sitio sigue sirviendo assets por CDN con normalidad.

---

## Notas técnicas (si soporte las pide)

- Método: GET (UI) y POST (guardados, uploads).
- Content-Type respuestas: `text/html; charset=utf-8`.
- Headers deseados en origen (ya los enviamos):
  - `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`
  - `Pragma: no-cache`
  - `X-Accel-Buffering: no` (cuando aplica)

Si usan Cloudflare delante: Page Rule / Cache Rule  
`URL Path equals /dashboard.php` **or** `starts with /dashboard.php` → **Bypass cache**.

---

## Texto corto para pegar en el ticket

> Hola, en el dominio **[TU_DOMINIO.com]** necesito excluir del CDN/caché de borde únicamente la URL del panel admin: `/dashboard.php` (incluyendo query strings). El sitio público puede mantener CDN activo. El admin hace POST y no debe cachearse ni transformarse en el edge. ¿Pueden configurar Cache Bypass / Exclude solo para esa ruta? Gracias.

---

## Checklist interno (antes de abrir el ticket)

- [ ] Dominio apuntando y HTTPS OK
- [ ] CDN del hosting/Cloudflare activo en el sitio
- [ ] Probar síntoma actual (captura de error si hay)
- [ ] Tras el bypass, re-probar guardado en Ads y Catálogo
