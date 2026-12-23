# Plan: tienda en https://improgyp.com.ec/

Ejecutar desde el Mac, en modo Agente, sobre `/Applications/MAMP/htdocs/improgyp`.

No commitear, no publicar el worker y no cambiar DNS salvo que el usuario lo pida en ese momento.

## Resultado

- La tienda pública queda en `https://improgyp.com.ec/` y `https://improgyp.com.ec/productos`.
- Ese dominio apunta al worker de Cloudflare. El HTML ya está pensado para la raíz: no hay prefijo `/ec/` y no hay que inventar uno.
- Panel, MySQL, fotos y APIs siguen en otro host. Hoy es `https://lightpink-marten-295632.hostingersite.com`. Cuando el cliente entregue su hosting, esa URL reemplaza a Hostinger. No puede ser `https://improgyp.com.ec`, porque ese nombre lo usa el worker.
- `http://localhost:8888/improgyp/` no cambia.

## Por qué no hace falta tocar las rutas

Hoy `paginas` es `https://improgyp.marketingprovind.workers.dev` y la tienda ya vive en la raíz de ese host. Pasar a `https://improgyp.com.ec` es el mismo esquema:

- `index.php` y `productos.php` redirigen a `{paginas}/` y `{paginas}/productos`.
- El worker lee `/catalogo.json`, `/img_catalogo/` y `/productos` en la raíz.
- `js/improgyp_origin.js` marca el sitio estático cuando `location.origin` es `paginas`.
- CORS autoriza el `Origin` exacto de `paginas`, que será `https://improgyp.com.ec`.
- Panel, B2B, blog y calculadora se redirigen a `ASSET_ORIGIN`, no se sirven en el dominio público.

## Decisiones que el agente no inventa

- No apuntar `improgyp.com.ec` al hosting PHP. Si el dominio y el PHP comparten host, la tienda y el panel se pisan.
- La URL del PHP la da el usuario. Hasta entonces no cambiar `api`, `asset` ni `ASSET_ORIGIN`.
- `www.improgyp.com.ec`, si existe, redirige al ápice `https://improgyp.com.ec`. No servir la tienda en los dos.
- No hace falta Node en el hosting del cliente. El deploy del worker sale del Mac.
- Sin acceso a la zona DNS de `improgyp.com.ec` en Cloudflare, el agente deja el código y el JSON listos y se detiene antes de publicar.

## Cambiar en el corte de dominio

1. En `origen_publico.json`, `paginas` pasa a `https://improgyp.com.ec`. `api` y `asset` se quedan en el host del PHP.
2. Subir ese JSON al host del PHP. Sin eso, el navegador de `improgyp.com.ec` no puede llamar pedidos, métricas, ranking ni asesoría.
3. Exportar `index.html` y `productos.html`. El export escribe el dominio en `og:url` y en las fotos que salen de `paginas`. No editar esos HTML a mano.
4. En Cloudflare, dominio personalizado del worker `improgyp`: `improgyp.com.ec`. El SSL lo pone Cloudflare.
5. Publicar el worker desde el Mac (`npx wrangler deploy` en `cloudflare/`). `ASSET_ORIGIN` no se toca en este paso.
6. `manifest.json` se copia tal cual y trae `"start_url": "./index.php"`. En el export estático, ese arranque tiene que ser `./index.html`. Es el único ajuste de código de este corte.

## Cuando el usuario entregue la URL HTTPS del PHP

1. Sustituir `api`, `asset` y `ASSET_ORIGIN` por esa URL.
2. Subir al hosting del cliente el PHP, el `.env`, la base MySQL, `img_catalogo`, `catalogo.json` y el `origen_publico.json`. No usar `https://improgyp.com.ec` como esa URL.
3. El hosting necesita PHP con PDO MySQL, cURL y GD, y HTTPS. `.htaccess` bloquea `lib/`, `admin/`, `scripts/`, `docs/`, `cloudflare/` y `components/`. Si el servidor no es Apache, traducir esas reglas.
4. Volver a exportar el HTML y a publicar el worker.

## Verificación

- `https://improgyp.com.ec/` y `https://improgyp.com.ec/productos` muestran la tienda.
- Una ficha carga `catalogo.json` y la foto. El pedido de prueba llega a `api_pedido_publico.php` del host PHP.
- Panel, B2B, blog y calculadora abren en el host PHP.
- `http://localhost:8888/improgyp/` sigue igual.
- `https://improgyp.marketingprovind.workers.dev/` puede quedar como alias. No es la URL pública.
