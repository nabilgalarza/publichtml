# Complementa tu kit — requerimiento de implementación

Documento para implementar en local (MAMP) y luego desplegar: **panel + MySQL + `catalogo.json` en Hostinger**, HTML estático en **Cloudflare**.

**Estado al redactar:** no implementado. La tienda sigue usando heurística (`improgypParejasKit` + puentes por nombre) en `components/header.php`.

---

## Objetivo

Mostrar en el modal de producto (tienda y home) una sección **«Complementa tu kit»** con hasta **4** productos definidos **explícitamente** en el panel **Subir producto**.

- Solo SKUs marcados en catálogo; **sin** fallback por categoría, parejas de categorías ni heurística por nombre.
- Si el kit está vacío, **no** se muestra el bloque.
- Se guardan **códigos SKU** (simples o variantes), en **orden** de alta en el panel.

### Ejemplo de negocio

- Estilete `20EST04` → complemento repuestos cuchillas `20RCUCH03`.
- Hoy la heurística puede sugerir cualquier «Accesorio»; el modelo nuevo debe mostrar solo lo configurado.

---

## UX en panel (Catálogo → formulario producto)

Ubicación: bloque **después de «Descripción larga»**, antes de fotos (`components/dashboard_catalogo.php`).

| Elemento | Comportamiento |
|----------|----------------|
| Título | Complementa tu kit |
| Ayuda | «Estos productos se muestran al abrir el modal de este artículo en la tienda.» |
| Buscar producto | Filtra por **nombre o código** sobre el índice del catálogo publicado |
| Añadir al kit | Añade SKU; máximo **4**; sin duplicados; no el propio SKU (ni variantes del mismo producto variable) |
| Lista visible | Chips con código + nombre; quitar ítem; orden = orden de añadir |
| Envío | Hidden inputs `kit_codigos[]` por cada SKU |

**Productos variables:** el kit vive en la fila **padre** (`improgyp_catalogo`), no por variante.

---

## Modelo de datos

### MySQL

- Tabla: `improgyp_catalogo`
- Columna nueva: `kit_codigos` `TEXT NULL`
- Contenido: JSON array de strings, ej. `["20RCUCH03","20OTRO01"]` (máx. 4, mayúsculas recomendadas al guardar).

Creación vía `ALTER` automático (mismo patrón que columnas de variantes), en `lib/catalogo_kit.php` + enganche desde `improgyp_catalogo_ensure_schema_variantes` en `lib/catalogo_variantes.php`.

### `catalogo.json` (tienda)

Cada producto publicado (simple o variable) incluye:

```json
"kit": ["20RCUCH03"]
```

- Array vacío `[]` si no hay kit.
- **No** incluir `kit` en `catalogo_ia.json`.

### CSV / actualización masiva

- Las rutas CSV (`admin/actions/_all_actions.php`, `lib/bulk_catalogo_maestro.php`) **no** deben actualizar `kit_codigos`.
- El kit solo cambia al **guardar el formulario** crear/editar producto.
- Verificar en prueba que un CSV que actualiza nombre/precio **no borra** el kit existente.

---

## Módulo PHP propuesto: `lib/catalogo_kit.php`

Funciones sugeridas:

| Función | Rol |
|---------|-----|
| `improgyp_catalogo_ensure_schema_kit($pdo)` | Crea columna si falta |
| `improgyp_kit_decode(?string $raw)` | DB → array de SKUs (máx. 4) |
| `improgyp_kit_encode(array $codes)` | array → JSON para DB |
| `improgyp_kit_catalogo_codigos_validos($pdo)` | Set de SKUs publicados (simples + variantes) |
| `improgyp_kit_codigos_excluidos_producto($pdo, $id, $codigo, $tipo)` | Auto-exclusión |
| `improgyp_kit_sanitize_from_post($raw, $pdo, $id, …)` | Validación al guardar |
| `improgyp_kit_build_picker_index($pdo)` | Índice `{ code, name, categoria }` para el buscador del panel |

Constante: `IMPROGYP_KIT_MAX = 4`.

---

## Cambios por archivo

### `admin/actions/_all_actions.php`

En `crear_producto` / `editar_producto`:

1. Incluir `catalogo_kit.php`.
2. Leer `$_POST['kit_codigos']`, sanitizar, persistir en `kit_codigos` en INSERT y UPDATE.

### `lib/catalogo_export.php` — `regenerarJSON()`

- Añadir `kit_codigos` al `SELECT`.
- Añadir `'kit' => improgyp_kit_decode(...)` en entradas simple y variable de `$catalogoOficial`.
- Sin cambios en `$catalogoIa`.

### `components/dashboard_catalogo.php`

- UI del bloque kit.
- `window.IMPROGYP_KIT_PICKER` desde `improgyp_kit_build_picker_index`.
- En `$js_prod`: `kitCodigos` para `editarProducto()`.
- Listado/catálogo local: incluir `kit_codigos` en la consulta si hace falta.

### `components/header.php`

- **Eliminar** `window.improgypParejasKit` y la heurística actual de `improgypRelacionadosDivision`.
- **Reemplazar** por resolución de `prod.kit` contra `lista` (catálogo completo):
  - Resolver SKU → producto (slug, código simple, código de variante).
  - Etiqueta: nombre simple o `padre — etiqueta` para variante.
  - Excluir el producto abierto.
  - Devolver hasta **4** ítems para tarjetas.

### `components/tienda_scripts.php`

- `normalizarProductoCatalogo`: asegurar `p.kit` array.
- Modal «Complementa tu kit»: usa `improgypRelacionadosDivision` (nueva versión).
- Fallback si no existe la función: `[]` (no categoría aleatoria).
- Clic en ítem: `abrirModalProducto(codigoDelKit)`.

### `js/landing_products.js`

- Misma lógica que el modal; sin kit → no renderizar sección.

### Estático (después de implementar)

- Regenerar `catalogo.json` (automático al guardar producto o CLI).
- Export HTML: `php scripts/exportar_tienda_estatica.php index` y `productos` (**un proceso por página**).
- Desplegar Cloudflare cuando el usuario lo pida.

---

## Lógica tienda (contrato JS)

```
improgypRelacionadosDivision(lista, prod, clave):
  codes = prod.kit || []
  si codes vacío → return []
  para cada code (max 4):
    resolver producto en lista
    si es el mismo que prod (clave) → omitir
    añadir a resultados con nombre, imagen, identificador = código SKU
  return resultados
```

---

## Plan de pruebas (local MAMP)

Base: `http://localhost:8888/improgyp/`

| # | Caso | Esperado |
|---|------|----------|
| 1 | Primera carga panel catálogo | Columna `kit_codigos` sin error |
| 2 | Editar `20EST04`, añadir `20RCUCH03`, guardar | `catalogo.json` con `"kit": ["20RCUCH03"]` |
| 3 | Modal del estilete en tienda | Bloque con repuesto |
| 4 | Kit vacío | Sin bloque modal/home |
| 5 | Reeditar producto | Chips cargan igual |
| 6 | CSV masivo sin tocar kit | `kit_codigos` intacto |
| 7 | Producto variable | Kit en padre; picker excluye sus variantes |

PHP CLI (ajustar ruta de bootstrap si aplica):

```bash
/Applications/MAMP/bin/php/php8.3.30/bin/php -r "
require '/Applications/MAMP/htdocs/improgyp/config.php';
require '/Applications/MAMP/htdocs/improgyp/lib/catalogo_export.php';
regenerarJSON(\$pdo);
"
```

---

## Orden de implementación recomendado

1. `lib/catalogo_kit.php` + hook en `catalogo_variantes.php`
2. Guardado en `_all_actions.php`
3. Export en `catalogo_export.php`
4. UI en `dashboard_catalogo.php`
5. Tienda: `header.php`, `tienda_scripts.php`, `landing_products.js`
6. Prueba 20EST04 / 20RCUCH03
7. (Opcional) sembrar kits para productos clave
8. Export estático / deploy solo si se pide

---

## Despliegue producción (checklist)

| Destino | Qué subir |
|---------|-----------|
| **Hostinger** | PHP (`lib/`, `admin/`, `components/`), migración implícita al abrir catálogo, `catalogo.json` regenerado |
| **Cloudflare** | `index.html`, `productos.html` tras export estático |

**No** desplegar hasta validar en local. Commits y deploy según petición explícita del equipo.

---

## Referencias en código (estado previo a implementar)

| Área | Archivo | Notas |
|------|---------|--------|
| Heurística actual | `components/header.php` ~616–687 | Eliminar al implementar |
| Modal relacionados | `components/tienda_scripts.php` ~1170–1201 | Fallback categoría random |
| Home | `js/landing_products.js` ~450 |
| Guardado producto | `admin/actions/_all_actions.php` ~684–816 |
| Export JSON | `lib/catalogo_export.php` `regenerarJSON()` |
| Formulario panel | `components/dashboard_catalogo.php` ~209+ |

---

## Fuera de alcance (esta entrega)

- Columna `Kit` en CSV maestro (futuro si se necesita edición masiva de kits).
- Sugerencias automáticas de kit por IA o por categoría.
- Kits distintos por variante del mismo producto padre.