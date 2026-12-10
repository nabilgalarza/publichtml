# Bitácora — Calculadora PROVIND (`calculadora/`)

## Estado actual (2026-07-31)

- Motor + UI en esta carpeta (`index.html`, `app.js`, `app.css`, `motor.js`).
- Lector plano: **Gemini** (`api_lector_plano.php` + `lector_prompt.php`); preprocess opcional desactivado.
- Plano: disclaimer obra, tip RH / Aquapanel, **una** altura libre (paso 2) + bloqueo al aplicar, prompt anti–cruce H/V.
- **Revertido** el lote agresivo del plan de mejora (filtro vanos/cadena + rango 6–9.5 en PHP/prompt). Depurar tramos = versión anterior.
- Manual: sin cambios.

## Calibración vs app original

- **Hecho (10–50):** `muestras/` — base inicial.
- **Hecho (100–1000):** `muestras 02/` (~217 capturas) — Gypsum, F47, Modular, Pared una/doble, Revoque, F60, Aquapanel, Empaste.
- **Aplicado en `motor.js` (OK usuario 2026-07-29):**
  - Placas `0.345` / doble `0.69`
  - Principal `0.225`
  - Track pared `0.287` + clavo pared = `track × 4`
  - Stud `0.552 / 0.828 / 1.104`
  - Masilla `0.022`, cinta `0.029`, banda `0.0235`; doble `0.043` / `0.058`
  - F60 soporte `ceil(perfil × 4.1)`; perfil 0.407 → `0.675`; empalme 0.61 → `0.18`
  - F47 empalme `ceil(Principal × 1.2)`
  - Modular T12 `0.224`, T4 `1.346`
  - **Clavo impacto tumbado `round(a × 1.10)`** (opción B)
  - **Barr. Agua Aquapanel `max(1, ceil(a / 75))`** (opción B)
- **Nota @50 m²:** clavo tumbado puede ser 55 vs 56 Provind (−1 aceptado).

## Radar / siguientes fases

1. QA visual en UI con 100 / 200 / 500.
2. Afinar Aqua masilla/mallas si aparece desvío fino en 500–1000.
3. ~~Módulo subir planos~~ → **hecho (v1):** dropzone → `api_lector_plano.php` (preproceso + Gemini) → sugiere área → **solo `motor.js` calcula**.
4. Soft launch / beta.

## Lector de planos (regla)

```
PDF/imagen → preprocess (opcional) → Gemini JSON cotas → usuario confirma
→ ProvindCalc / motor.js (ÚNICA fuente de despiece)
```

- API: `calculadora/api_lector_plano.php` + `lector_prompt.php` + `lector_lib.php`.
- UI: Manual | Plano; PDF o imagen.
- Python opcional: `LECTOR_PREPROCESS_URL` (tiles). Si no hay servicio, fallback a disparo único.

## Producción (checklist)

**Subir:** `calculadora/` con `index.html`, `app.css`, `app.js`, `motor.js`, `api_lector_plano.php`, `lector_prompt.php`, `lector_lib.php`.
**Raíz sitio:** `.env` con `GEMINI_CALC_API_KEY` (+ `GEMINI_CALC_MODEL` opcional).
**No subir:** `muestras/`, docs de calibración, `test-motor.js` (dev).
**PHP:** extensión `curl` habilitada.

**Seguridad lector:** CSRF (`api_csrf.php` + `csrf_token`) y rate limit 8/min por sesión (`lector_security.php`). Subir también `app.js` + `api_lector_plano.php`.

## Cómo abrir la UI

`http://localhost:8888/improgyp/calculadora/` (ajustar puerto MAMP).

## Tests

`test-motor.js` y carpetas `muestras*` se retiraron al preparar producción.
La lógica queda documentada en `LOGICA-ORIGINAL.md`; el despiece en vivo es `motor.js`.
