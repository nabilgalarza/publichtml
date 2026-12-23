/**
 * Responde a WhatsApp y al resto de crawlers cuando el enlace trae ?p=
 * El visitante normal sigue a la página estática.
 */
const BOT = /whatsapp|facebookexternalhit|facebot|twitterbot|linkedinbot|slackbot|telegrambot|discordbot|embedly|pinterest|vkshare|w3c_validator/i;

function esc(value) {
  return String(value || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function encontrar(catalogo, id) {
  const needle = String(id || '').trim();
  if (!needle || !Array.isArray(catalogo)) return null;
  for (const prod of catalogo) {
    if (prod.slug && prod.slug === needle) return prod;
    if (prod.codigo && prod.codigo === needle) return prod;
    if (prod.nombre === needle) return prod;
    if (Array.isArray(prod.variantes)) {
      for (const v of prod.variantes) {
        if (v.codigo === needle) return prod;
      }
    }
  }
  return null;
}

function imagenAbsoluta(ruta, origenPagina, origenAsset) {
  if (!ruta) return origenPagina + '/favicon-app.png';
  if (/^https?:\/\//i.test(ruta)) return ruta;
  const limpia = String(ruta).replace(/^\.\//, '').replace(/^\//, '');
  const base = (origenAsset || origenPagina).replace(/\/$/, '');
  return base + '/' + limpia;
}

function pasar(request, env) {
  if (env.ASSETS && typeof env.ASSETS.fetch === 'function') {
    return env.ASSETS.fetch(request);
  }
  return fetch(request);
}

const JSONS_VIVOS = new Set([
  '/ads.json',
  '/catalogo.json',
  '/textos_tienda.json',
  '/locales.json',
  '/estado_tienda.json',
  '/config_checkout.json',
  '/config_landing.json',
  '/config_header.json',
  '/config_footer.json',
  '/seo.json',
]);

const MEDIOS_VIVOS = ['/ads_media/', '/uploads/', '/img_catalogo/', '/img_seo/'];

function conOrigen(response, origen) {
  const headers = new Headers(response.headers);
  headers.set('x-improgyp-source', origen);
  return new Response(response.body, { status: response.status, headers });
}

/** Datos y medios vivos: el panel escribe en Hostinger. La tienda lee en vivo sin usar copias congeladas del deploy. */
async function datosVivosDesdePanel(request, env) {
  if (request.method !== 'GET' && request.method !== 'HEAD') return null;
  const url = new URL(request.url);
  const path = url.pathname;
  if (path.includes('..')) return null;
  const esJsonVivo = JSONS_VIVOS.has(path);
  const esMedioVivo = !esJsonVivo && MEDIOS_VIVOS.some((prefix) => path.startsWith(prefix));
  if (!esJsonVivo && !esMedioVivo) return null;
  if (path.startsWith('/ads_media/') && /\.webp$/i.test(path) && env.ASSETS && typeof env.ASSETS.fetch === 'function') {
    try {
      const local = await env.ASSETS.fetch(request);
      const type = (local.headers.get('content-type') || '').toLowerCase();
      if (local.ok && type.includes('image')) {
        const headers = new Headers(local.headers);
        headers.set('cache-control', 'public, max-age=86400');
        headers.delete('set-cookie');
        return new Response(local.body, { status: 200, headers });
      }
    } catch (e) {}
  }
  const base = String(env.ASSET_ORIGIN || '').replace(/\/$/, '');
  if (!base) return null;
  try {
    const upstream = await fetch(base + path, { cache: 'no-store' });
    if (!upstream.ok) return null;
    const headers = new Headers(upstream.headers);
    headers.set('cache-control', esJsonVivo ? 'no-store' : 'public, max-age=3600');
    headers.delete('set-cookie');
    return new Response(upstream.body, { status: upstream.status, headers });
  } catch (e) {
    return null;
  }
}

function replaceMeta(html, attr, key, value) {
  const safeKey = key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const re = new RegExp('(<meta\\s+' + attr + '="' + safeKey + '"\\s+content=")[^"]*(")', 'i');
  if (!re.test(html)) return html;
  return html.replace(re, '$1' + esc(value) + '$2');
}

/** Título y descripción del panel, también para crawlers que no ejecutan JavaScript. */
async function htmlConSeoVivo(request, env, preloaded) {
  const url = new URL(request.url);
  const path = url.pathname.replace(/\/$/, '') || '/';
  const esPortada = path === '/' || path === '/index.html' || path === '/index.php' || path === '/productos' || path === '/productos.html' || path === '/productos.php';
  const assetRes = preloaded || await pasar(request, env);
  if (!esPortada || url.searchParams.get('p')) return assetRes;
  const type = assetRes.headers.get('content-type') || '';
  if (!type.includes('text/html')) return assetRes;
  const base = String(env.ASSET_ORIGIN || '').replace(/\/$/, '');
  if (!base) return assetRes;
  let seo = null;
  try {
    const live = await fetch(base + '/seo.json', { cache: 'no-store' });
    if (live.ok) seo = await live.json();
  } catch (e) {
    seo = null;
  }
  if (!seo || typeof seo !== 'object') return assetRes;
  let html = await assetRes.text();
  const titulo = String(seo.titulo || '').trim();
  const desc = String(seo.descripcion || '').trim();
  const imagen = String(seo.imagen_url || '').trim();
  if (titulo) {
    html = html.replace(/<title>[^<]*<\/title>/i, '<title>' + esc(titulo) + '</title>');
    html = replaceMeta(html, 'property', 'og:title', titulo);
    html = replaceMeta(html, 'name', 'twitter:title', titulo);
    html = replaceMeta(html, 'property', 'og:image:alt', titulo);
  }
  if (desc) {
    html = replaceMeta(html, 'name', 'description', desc);
    html = replaceMeta(html, 'property', 'og:description', desc);
    html = replaceMeta(html, 'name', 'twitter:description', desc);
  }
  if (imagen) {
    const abs = imagenAbsoluta(imagen, url.origin, env.ASSET_ORIGIN || '');
    html = replaceMeta(html, 'property', 'og:image', abs);
    html = replaceMeta(html, 'name', 'twitter:image', abs);
  }
  const headers = new Headers(assetRes.headers);
  headers.set('cache-control', 'public, max-age=60');
  headers.set('content-type', 'text/html; charset=utf-8');
  headers.delete('content-length');
  return new Response(html, { status: assetRes.status, headers });
}

function destinoPhp(url, env) {
  const base = String(env.ASSET_ORIGIN || '').replace(/\/$/, '');
  if (!base) return '';
  const path = url.pathname;
  if (/^\/calculadora(\/|$)/i.test(path)) {
    return base + '/calculadoraprovind/' + url.search;
  }
  const pasa = /^\/b2b(\/|$)/i.test(path)
    || /^\/calculadoraprovind(\/|$)/i.test(path)
    || /^\/blog\.php$/i.test(path)
    || /^\/dashboard\.php$/i.test(path);
  if (!pasa) return '';
  return base + path + url.search;
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const php = destinoPhp(url, env);
    if (php) {
      return Response.redirect(php, 302);
    }
    const vivo = await datosVivosDesdePanel(request, env);
    if (vivo) return vivo;
    const id = url.searchParams.get('p');
    const ua = request.headers.get('user-agent') || '';
    if (!id || !BOT.test(ua)) {
      return conOrigen(await htmlConSeoVivo(request, env), 'asset');
    }

    let catalogo = [];
    try {
      const base = String(env.ASSET_ORIGIN || '').replace(/\/$/, '');
      let res = null;
      if (base) {
        try {
          const liveRes = await fetch(base + '/catalogo.json', { cache: 'no-store' });
          if (liveRes.ok) res = liveRes;
        } catch (e) {}
      }
      if (!res) {
        res = await pasar(new Request(new URL('/catalogo.json', url.origin).toString()), env);
      }
      if (res && res.ok) catalogo = await res.json();
    } catch (e) {
      return pasar(request, env);
    }

    const prod = encontrar(catalogo, id);
    if (!prod) return pasar(request, env);

    const titulo = (prod.nombre || 'IMPROGYP') + ' | IMPROGYP';
    const desc = String(prod.desc_larga || 'Herramienta profesional IMPROGYP').replace(/\s+/g, ' ').slice(0, 160);
    const imagen = imagenAbsoluta(prod.imagen, url.origin, env.ASSET_ORIGIN || '');
    const html = `<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">
<title>${esc(titulo)}</title>
<meta property="og:type" content="website">
<meta property="og:site_name" content="IMPROGYP">
<meta property="og:locale" content="es_EC">
<meta property="og:url" content="${esc(url.toString())}">
<meta property="og:title" content="${esc(titulo)}">
<meta property="og:description" content="${esc(desc)}">
<meta property="og:image" content="${esc(imagen)}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="${esc(titulo)}">
<meta name="twitter:description" content="${esc(desc)}">
<meta name="twitter:image" content="${esc(imagen)}">
</head><body><p><a href="${esc(url.toString())}">${esc(prod.nombre || 'Ver producto')}</a></p></body></html>`;

    return new Response(html, {
      headers: {
        'content-type': 'text/html; charset=utf-8',
        'cache-control': 'public, max-age=300',
      },
    });
  },
};
