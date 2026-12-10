# Lógica de la Calculadora Original PROVIND

**Fuente de verdad:** capturas en `calculadora/muestras/` (10–50) + `calculadora/muestras 02/` (100–1000).  
**Regla:** `qty = ceil(área × factor − ε)` salvo donde se indique `round` o producto exacto.  
**ε** = `1e-12` (evitar errores de punto flotante).  
**No usar** factores de la demo PHP/Python IMPROGYP: esta es la lógica de la app original.

Áreas de calibración: **10, 20, 30, 50** y **100, 200, 300, 500, 1000**.

---

## Módulos identificados

| # | Módulo | Inputs |
|---|--------|--------|
| 1 | Tumbado Gypsum | Área + formato lana |
| 2 | Tumbado Gypsum F47 | Área + formato lana |
| 3 | Tumbado Modular | Área + medida placa |
| 4 | Pared Una Cara | Área + stud a medida* + lana + distancia stud |
| 5 | Pared Doble Cara | Igual que una cara |
| 6 | Revoque en Seco | Solo área |
| 7 | Revestimiento F60 | Área + distancia stud + lana |
| 8 | Sistema Aquapanel | Área + stud a medida* + lana + distancia stud |
| 9 | Empaste y Pintura | Solo área (dos grupos de salida) |

\* En todas las muestras `Stud a Medida de Pared = 3` (m). Nota UI: *FABRICAMOS STUD A MEDIDA EN PEDIDOS MÍNIMOS DE 400 UNDS.*

**Lana de Vidrio Formato:** `35,70 m²` | `18,85 m²`  
**Distancia entre Stud:** `0,610 m` | `0,407 m` | `0,305 m`  
**Medida Placa Modular:** `1,21 × 0,605` | `0,605 × 0,605`

---

## Función común: Lana de Vidrio

```
lana = ceil(área / formato)
```

La lana **no** altera el resto de materiales (salvo en Empaste, donde no aplica).

---

## 1. Tumbado Gypsum

Disclaimer: *ESTE CALCULO NO INCLUYE MATERIAL PARA CUELGAS O TIRANTES.*

| Material | Fórmula | 10/20/30/50 | 100/200/300/500 |
|----------|---------|-------------|-----------------|
| Placas Knauf | `ceil(a × 0.345)` | 4 / 7 / 11 / 18 | 35 / 69 / 104 / 173 |
| Ángulo Provind | `ceil(a × 0.46)` | 5 / 10 / 14 / 23 | 46 / 92 / 138 / 230 |
| Principal Provind | `ceil(a × 0.225)` | 3 / 5 / 7 / 12 | 23 / 45 / 68 / 113 |
| Secundario Provind | `ceil(a × 0.45)` | 5 / 9 / 14 / 23 | 45 / 90 / 135 / 225 |
| Clavo de Impacto | `round(a × 1.10)` | 11 / 22 / 33 / **55**† | 110 / 220 / 330 / 550 |
| Clavo 2×20 | `round(a × 6.9)` | 69 / 138 / 207 / 345 | 690 / 1380 / … |
| Tornillo Estructura | `a × 4.5` | 45 / 90 / 135 / 225 | 450 / 900 / … |
| Tornillo de Plancha | `placas × 40` | — | — |
| Masilla Readymas 28kg | `ceil(a × 0.022)` | 1 / 1 / 1 / 2 | 3 / 5 / 7 / 11 |
| Cinta Papel 250' | `ceil(a × 0.029)` | 1 / 1 / 1 / 2 | 3 / 6 / 9 / 15 |
| Lana de Vidrio | `ceil(a / formato)` | — | — |

† A 50 m² Provind original mostraba **56** (`×1.11`); se adoptó **1.10** (OK usuario) para paridad en 300–1000 (−1 @ 50).

---

## 2. Tumbado Gypsum F47

Misma base que Gypsum **excepto**:

| Material | Fórmula |
|----------|---------|
| Principal F47 | `ceil(a × 0.225)` |
| Secundario F47 | `ceil(a × 0.45)` |
| Caballete Largo F47 | si `a ≤ 20`: `a × 2`; si no: `ceil(a × 1.84)` |
| Empalme F47 | `max(4, ceil(Principal × 1.2))` |
| Tornillo Estructura | `a × 0.5` |

---

## 3. Tumbado Modular

### Opción A — placa `1,21 × 0,605`

| Material | Fórmula |
|----------|---------|
| Placas Provind | `ceil(a × 1.39)` |
| Ángulo Provind | `ceil(a × 0.30)` |
| T12 Provind | `ceil(a × 0.224)` |
| T4 Provind | `ceil(a × 1.346)` |
| T2 Provind | **0** |
| Taco / Cuelgas | `round(a × 1.10)` |
| Clavo 2×20 | `round(a × 6.9)` |

### Opción B — placa `0,605 × 0,605`

| Material | Fórmula |
|----------|---------|
| Placas Provind | `ceil(a × 2.78)` |
| T2 Provind | igual que T4 |
| Resto | igual que opción A |

---

## 4. Pared Una Cara

`Stud a Medida = 3` (fijo en muestras).

### Factores según distancia entre stud

| Distancia | Stud | Torn. Estructura | Torn. Plancha |
|-----------|------|------------------|---------------|
| 0,610 m | `ceil(a × 0.552)` | `a × 4.5` | `placas × 40` |
| 0,407 m | `ceil(a × 0.828)` | `a × 6.0` | `placas × 52` |
| 0,305 m | `ceil(a × 1.104)` | `a × 9.0` | `placas × 64` |

### Comunes

| Material | Fórmula |
|----------|---------|
| Placas Knauf | `ceil(a × 0.345)` |
| Track Provind | `ceil(a × 0.287)` |
| Clavo de Impacto | **`Track × 4`** |
| Banda Acústica Knauf | `ceil(a × 0.0235)` |
| Masilla Readymas 28kg | `ceil(a × 0.022)` |
| Cinta Papel 250' | `ceil(a × 0.029)` |
| Lana de Vidrio | `ceil(a / formato)` |

---

## 5. Pared Doble Cara

Estructura (Stud, Track, Clavo, Torn. Estructura, Banda, Lana): **igual que Una Cara**.

| Material | Fórmula |
|----------|---------|
| Placas Knauf | `ceil(a × 0.69)` |
| Tornillo de Plancha | `placas × (40\|52\|64)` |
| Masilla Readymas 28kg | `ceil(a × 0.043)` |
| Cinta Papel 250' | `ceil(a × 0.058)` |

---

## 6. Revoque en Seco

| Material | Fórmula |
|----------|---------|
| Placas Knauf | `ceil(a × 0.345)` |
| Pegamento Perlfix 25kg | `ceil(a × 0.10)` |
| Masilla / Cinta | `ceil(a × 0.022)` / `ceil(a × 0.029)` |

---

## 7. Revestimiento F60

| Material | 0,610 | 0,407 | 0,305 |
|----------|-------|-------|-------|
| Perfil F60 | `ceil(a×0.45)` | `ceil(a×0.675)` | `ceil(a×0.90)` |
| Empalme F60 | `ceil(a×0.18)` | `ceil(a×0.28)` | `ceil(a×0.36)` |
| Tornillo Estructura | `perfil × 12` | igual | igual |
| Tornillo Plancha | `placas×40` | `×52` | `×64` |

| Material | Fórmula |
|----------|---------|
| Placas / Ángulo / Clavo 2×20 | igual Gypsum (`0.345` / `0.46` / `round×6.9`) |
| Masilla / Cinta | `0.022` / `0.029` |
| **Soporte Directo** | **`ceil(Perfil × 4.1)`** |
| Taco Golpe | `2 × Soporte Directo` |

---

## 8. Sistema Aquapanel

| Material | Fórmula |
|----------|---------|
| Placas Aquapanel | `ceil(a × 0.345)` |
| Barr. Agua 1,5×50MT | **`max(1, ceil(a / 75))`** (rollo = 75 m²) |
| Tornillo Plancha Aqua | `placas × (40\|52\|64)` |
| Masilla Basecoat 25kg | `ceil(a × 0.13)` |
| C. Malla Junta 104×35 | `ceil(a × 0.065)` |
| C. Malla Ref. 1×50 | `ceil(a × 0.03)` |
| Stud Exterior | igual Pared (`0.552/0.828/1.104`) |
| Track Exterior | `ceil(a × 0.28)` |
| Tornillo Estructura | igual Pared (`4.5/6/9`) |
| Clavo de Impacto | **`Track × 4`** |
| Banda Acústica | `ceil(a × 0.0235)` |
| Lana | `ceil(a / formato)` |

---

## 9. Empaste y Pintura

### Grupo Readyfinish

| Material | Fórmula |
|----------|---------|
| Empaste Caneca Readyfinish 28kg | `ceil(a × 0.022)` |
| Pintura Unacapa 1 gl | `ceil(a × 0.029)` |
| Lijas | `ceil(a / 20)` |

### Grupo Polvo

| Material | Fórmula |
|----------|---------|
| Empaste Polvo 20 kg | `ceil(a × 0.05)` |
| Pintura 1 gl | `ceil(a × 0.04)` |
| Lijas | `ceil(a / 20)` |

---

## Cheatsheet

```
ceil_f(a, f)  = ceil(a * f - 1e-12)
round_f(a, f) = round(a * f)

PLACA = 0.345
PLACA_DOBLE = 0.69
PRINCIPAL = 0.225
TRACK_PARED = 0.287
TRACK_AQUA = 0.28
CLAVO_TUMBADO = 1.10
MASILLA = 0.022
CINTA = 0.029
BANDA = 0.0235
MASILLA_DOBLE = 0.043
CINTA_DOBLE = 0.058
BARR_AGUA_M2 = 75

TP = {0.610: 40, 0.407: 52, 0.305: 64}
STUD = {0.610: 0.552, 0.407: 0.828, 0.305: 1.104}
TE_PARED = {0.610: 4.5, 0.407: 6.0, 0.305: 9.0}
F60_PERFIL = {0.610: 0.45, 0.407: 0.675, 0.305: 0.9}
F60_EMPALME = {0.610: 0.18, 0.407: 0.28, 0.305: 0.36}
SOPORTE_F60 = ceil(perfil * 4.1)
CLAVO_PARED = track * 4
LANA_FMT = [35.70, 18.85]
```

---

## Notas de calibración (2026-07-29)

1. Factores afinados con `muestras 02` (100–1000); se mantienen equivalentes en 10–50 salvo notas †.  
2. Clavo tumbado: OK explícito a `1.10` (prioridad obras grandes).  
3. Barr. Agua Aquapanel: escala con área (`ceil(a/75)`).  
4. Pendiente menor: Aqua masilla/mallas en áreas muy altas (posible afinado fino).  
5. Stud a Medida ≠ 3 — sin capturas.
