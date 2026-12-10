# Catálogo CSV maestro (cliente)

Un solo archivo para **importar** y **exportar**: `catalogo_IMPROGYP_maestro.csv`.

## Columnas

`Tipo`, `Grupo`, `Nombre`, `Codigo`, `Marca`, `Categoria`, `Medida`, `Precio`, `Presentaciones`, `Descripcion`, `Imagen`, `Publicado`, `ID`

## Reglas

1. **Simple** — una fila, con `Codigo`. Precios en `Presentaciones` (`Opción: 12.50`, una por línea) o un solo `Precio`.
2. **Con medidas** — una fila `Variable (cabecera)` (sin código) y filas `Variable (medida)` con el mismo `Grupo`, `Medida` y `Codigo`.
3. No repitas en simples los SKU que ya están en medidas de un grupo.
4. **ID** — déjalo vacío para productos nuevos; el panel lo rellena al exportar para actualizar sin duplicar.
5. Guarda el CSV en UTF-8 (Excel: “CSV UTF-8”).

## En el panel

**Catálogo → Actualización masiva →** descargar plantilla o exportar maestro, editar, subir.

Plantilla de catálogo completo (referencia): `docs/catalogo_IMPROGYP_maestro.csv` (generado desde `catalogo_IMPROGYP_objetivo.json`).

Regenerar tras cambiar familias variable:

```bash
php scripts/rebuild_objetivo_catalogo.php
```

Catálogo objetivo actual: **21 familias** con medidas + **236 simples** (~257 fichas en tienda).