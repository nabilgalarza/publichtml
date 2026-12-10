<?php
/**
 * Calculadora — Lector de planos (solo cotas).
 * Preproceso Python opcional (LECTOR_PREPROCESS_URL) + Gemini.
 * NO calcula materiales: eso lo hace únicamente motor.js en el cliente.
 */
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lector_security.php';

improgyp_calc_lector_boot_session();

$root = dirname(__DIR__);
$envPath = $root . '/.env';

if (!file_exists($envPath)) {
    echo json_encode(['ok' => false, 'error' => 'No se encontró .env.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$env = [];
foreach (explode("\n", file_get_contents($envPath)) as $line) {
    if (strpos($line, '=') !== false) {
        list($k, $v) = explode('=', $line, 2);
        $env[trim($k)] = trim(trim($v), "\"'");
    }
}

require_once __DIR__ . '/lector_prompt.php';
require_once __DIR__ . '/lector_lib.php';
require_once __DIR__ . '/lector_models.php';

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$csrf = isset($data['csrf_token']) ? (string) $data['csrf_token'] : '';
if (!improgyp_calc_lector_csrf_ok($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesión inválida. Recarga la página e inténtalo de nuevo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$resolved = improgyp_calc_lector_resolve_preset($env, isset($data['lector_preset']) ? (string) $data['lector_preset'] : null);
if (empty($resolved['ok'])) {
    echo json_encode(['ok' => false, 'error' => $resolved['error'] ?? 'Preset de modelo inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$apiKey = $resolved['api_key'];
$model = $resolved['model'];
$provider = $resolved['provider'];
$presetId = $resolved['preset'];

$mensaje = trim((string) ($data['mensaje'] ?? ''));
if (mb_strlen($mensaje) > 400) {
    $mensaje = mb_substr($mensaje, 0, 400);
}
$imagenB64 = $data['imagen_base64'] ?? null;
$imagenMime = $data['imagen_mime'] ?? 'image/jpeg';
$moduloHint = trim((string) ($data['modulo'] ?? ''));

if (empty($imagenB64) || !is_string($imagenB64)) {
    echo json_encode(['ok' => false, 'error' => 'Adjunta una imagen o PDF del plano.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = preg_replace('#^data:[^;]+;base64,#', '', $imagenB64);
$raw = preg_replace('/\s+/', '', $raw);
if (strlen($raw) > IMPROGYP_CALC_IMG_PLANO_B64_MAX) {
    echo json_encode(['ok' => false, 'error' => 'Archivo demasiado grande (máx. ~4.5 MB).'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rate = improgyp_calc_lector_rate_limit(IMPROGYP_CALC_LECTURA_PER_MIN, 60, $presetId);
if (empty($rate['ok'])) {
    http_response_code(429);
    if (!empty($rate['retry_after'])) {
        header('Retry-After: ' . (int) $rate['retry_after']);
    }
    $outRate = [
        'ok' => false,
        'error' => $rate['error'] ?? 'Demasiadas lecturas. Espera un momento.',
        'retry_after' => $rate['retry_after'] ?? 60,
    ];
    if (!empty($rate['code'])) {
        $outRate['code'] = (string) $rate['code'];
    }
    echo json_encode($outRate, JSON_UNESCAPED_UNICODE);
    exit;
}

$mime = 'image/jpeg';
$filename = 'plano.jpg';
if (preg_match('#^image/(jpeg|png|webp|gif)$#', (string) $imagenMime)) {
    $mime = $imagenMime;
    $filename = 'plano.' . explode('/', $mime)[1];
} elseif ($imagenMime === 'application/pdf') {
    $mime = 'application/pdf';
    $filename = 'plano.pdf';
}

$userTextBase = $mensaje !== ''
    ? $mensaje
    : 'Lee las cotas del plano adjunto. Responde solo con el JSON del esquema.';

@set_time_limit(300);

$preprocessMeta = [
    'used' => false,
    'job_id' => null,
    'tiles' => 0,
    'fallback' => false,
    'error' => null,
    'ml_geom' => null,
    'fuente' => null,
];
$attemptsTotal = 0;
$out = null;
$wallPassMeta = [
    'used' => false,
    'ok' => false,
    'error' => null,
];

$focusWall = improgyp_calc_es_modulo_pared($moduloHint);

$pre = improgyp_da_preprocess_tiles($env, $raw, $mime, $filename);

if (!empty($pre['ok']) && !empty($pre['tiles'])) {
    $preprocessMeta['used'] = true;
    $preprocessMeta['job_id'] = $pre['job_id'] ?? null;
    $preprocessMeta['tiles'] = count($pre['tiles']);
    $preprocessMeta['fuente'] = (string) ($pre['fuente'] ?? 'raster');
    if (isset($pre['ml_geom']) && is_numeric($pre['ml_geom']) && (float) $pre['ml_geom'] > 0) {
        $preprocessMeta['ml_geom'] = round((float) $pre['ml_geom'], 2);
    }

    $lecturasNorm = [];
    $tileErrors = 0;
    foreach ($pre['tiles'] as $tile) {
        $tileB64 = (string) ($tile['data_base64'] ?? '');
        if ($tileB64 === '') {
            $tileErrors++;
            continue;
        }
        $row = (int) ($tile['row'] ?? 0);
        $col = (int) ($tile['col'] ?? 0);
        $page = (int) ($tile['page'] ?? 0);
        $userText = $userTextBase . "\n\n"
            . "Contexto: fragmento (tile) del plano — página {$page}, fila {$row}, col {$col}. "
            . 'Lee SOLO las cotas visibles en este fragmento. No inventes tramos fuera de lo visible.';

        $res = improgyp_calc_vision_leer($resolved, 'image/png', $tileB64, $userText);
        $attemptsTotal += (int) ($res['attempts'] ?? 1);
        if (empty($res['ok']) || empty($res['lectura'])) {
            $tileErrors++;
            continue;
        }
        $lecturasNorm[] = improgyp_da_normalizar_lectura($res['lectura']);
    }

    $extraAdv = is_array($pre['advertencias'] ?? null) ? $pre['advertencias'] : [];
    if ($tileErrors > 0) {
        $extraAdv[] = "Tiles sin lectura útil: {$tileErrors}.";
    }

    if (count($lecturasNorm) > 0) {
        $out = improgyp_da_merge_lecturas($lecturasNorm, $extraAdv);
    } else {
        $preprocessMeta['fallback'] = true;
        $preprocessMeta['error'] = 'Tiles sin lectura; se usó disparo único.';
    }
} elseif (empty($pre['skipped'])) {
    $preprocessMeta['fallback'] = true;
    $preprocessMeta['error'] = (string) ($pre['error'] ?? 'Preproceso falló');
}

if ($out === null) {
    $res = improgyp_calc_vision_leer($resolved, $mime, $raw, $userTextBase);
    $attemptsTotal += (int) ($res['attempts'] ?? 1);
    if (empty($res['ok'])) {
        echo json_encode([
            'ok' => false,
            'error' => $res['error'] ?? 'Error del lector',
            'preprocess' => $preprocessMeta,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $out = improgyp_da_normalizar_lectura($res['lectura']);
    if ($preprocessMeta['fallback'] && !empty($preprocessMeta['error'])) {
        $out['advertencias'][] = 'Preproceso Python no usado: ' . $preprocessMeta['error'];
    }
}

// Pase 2 muros (Gemini).
if ($focusWall && is_array($out)) {
    $largoPass = isset($out['largo_m']) && $out['largo_m'] !== null ? (float) $out['largo_m'] : 0.0;
    $anchoPass = isset($out['ancho_m']) && $out['ancho_m'] !== null ? (float) $out['ancho_m'] : 0.0;
    $perimPass = 0.0;
    if ($largoPass > 0 && $anchoPass > 0) {
        $perimPass = round(2 * ($largoPass + $anchoPass), 2);
    } elseif (isset($out['perimetro_estimado_m']) && $out['perimetro_estimado_m'] !== null) {
        $perimPass = (float) $out['perimetro_estimado_m'];
    }

    $alturaPass = 0.0;
    if (preg_match('/altura[^\d]{0,12}(\d+(?:[.,]\d+)?)/iu', $mensaje, $hm)) {
        $alturaPass = (float) str_replace(',', '.', $hm[1]);
    }

    $userMuros = improgyp_calc_usertext_pase_muros([
        'largo' => $largoPass > 0 ? $largoPass : null,
        'ancho' => $anchoPass > 0 ? $anchoPass : null,
        'perimetro' => $perimPass > 0 ? $perimPass : null,
        'ml_geom' => $preprocessMeta['ml_geom'],
        'altura' => $alturaPass > 0 ? $alturaPass : null,
    ]);

    $wallPassMeta['used'] = true;
    $resMuros = improgyp_calc_vision_leer(
        $resolved,
        $mime,
        $raw,
        $userMuros,
        improgyp_doble_agente_lector_prompt_muros()
    );
    $attemptsTotal += (int) ($resMuros['attempts'] ?? 1);

    if (!empty($resMuros['ok']) && !empty($resMuros['lectura'])) {
        $murosNorm = improgyp_da_normalizar_lectura($resMuros['lectura']);
        $out = improgyp_calc_aplicar_pase_muros($out, $murosNorm);
        if ($largoPass > 0 && (empty($out['largo_m']) || !(float) $out['largo_m'])) {
            $out['largo_m'] = $largoPass;
        }
        if ($anchoPass > 0 && (empty($out['ancho_m']) || !(float) $out['ancho_m'])) {
            $out['ancho_m'] = $anchoPass;
        }
        if ($perimPass > 0 && empty($out['perimetro_estimado_m'])) {
            $out['perimetro_estimado_m'] = $perimPass;
        }
        if ($largoPass > 0 && $anchoPass > 0) {
            $out['area_m2'] = round($largoPass * $anchoPass, 2);
        }
        $wallPassMeta['ok'] = true;
    } else {
        $wallPassMeta['error'] = (string) ($resMuros['error'] ?? 'Pase muros sin lectura');
        $adv = is_array($out['advertencias'] ?? null) ? $out['advertencias'] : [];
        $adv[] = 'Pase 2 (muros) no disponible; se usó la lectura inicial. Confirma ml a mano.';
        $out['advertencias'] = $adv;
    }
}

$sugerencia = improgyp_calc_sugerencia_desde_lectura($out, $moduloHint);

// Alinear lectura con correcciones de ml (fachada ≠ interiores).
if (!empty($sugerencia['ml_corregida']) && empty($sugerencia['ml_estimado'])) {
    $out['total_ml_interiores'] = null;
    if (!empty($sugerencia['fachada_ml'])) {
        $out['fachada_ml'] = $sugerencia['fachada_ml'];
    }
    if (!empty($sugerencia['aviso_ml'])) {
        $out['advertencias'][] = $sugerencia['aviso_ml'];
    }
    $out['tramos'] = [];
} elseif (!empty($sugerencia['ml_estimado']) && !empty($sugerencia['ml_interiores'])) {
    $out['total_ml_interiores'] = $sugerencia['ml_interiores'];
    $out['tramos'] = [];
    if (!empty($sugerencia['fachada_ml'])) {
        $out['fachada_ml'] = $sugerencia['fachada_ml'];
    }
    if (!empty($sugerencia['aviso_ml'])) {
        $out['advertencias'][] = $sugerencia['aviso_ml'];
    }
} elseif (!empty($sugerencia['ml_interiores']) && is_array($sugerencia['tramos'] ?? null)) {
    $out['total_ml_interiores'] = $sugerencia['ml_interiores'];
    $out['tramos'] = $sugerencia['tramos'];
}
if (!empty($sugerencia['ml_dudosa']) && !empty($sugerencia['aviso_ml'])) {
    $out['advertencias'][] = $sugerencia['aviso_ml'];
}
if (!empty($sugerencia['fachada_ml'])) {
    $out['fachada_ml'] = $sugerencia['fachada_ml'];
}
if (!empty($sugerencia['aviso_fachada'])) {
    $out['advertencias'][] = $sugerencia['aviso_fachada'];
}
if (!empty($sugerencia['perimetro_estimado_m'])) {
    $out['perimetro_estimado_m'] = $sugerencia['perimetro_estimado_m'];
}

echo json_encode([
    'ok' => true,
    'lectura' => $out,
    'sugerencia' => $sugerencia,
    'rol' => 'lector_ia',
    'modelo' => $model,
    'provider' => $provider,
    'lector_preset' => $presetId,
    'debug_attempts' => $attemptsTotal,
    'preprocess' => $preprocessMeta,
    'wall_pass' => $wallPassMeta,
    'fuente_calculo' => 'calculadora/motor.js',
    'nota' => 'El despiece lo calcula solo el motor de la calculadora tras confirmar medidas.',
], JSON_UNESCAPED_UNICODE);

/**
 * Mapea la lectura a campos útiles para la UI de calculadora (área m²).
 * No calcula materiales.
 *
 * @param array $lectura
 * @param string $moduloHint reservado (compat); el sistema lo elige el usuario en UI
 */
function improgyp_calc_sugerencia_desde_lectura(array $lectura, string $moduloHint = ''): array
{
    $tipo = strtolower((string) ($lectura['tipo_plano'] ?? ''));
    $areaGemini = isset($lectura['area_m2']) && $lectura['area_m2'] !== null
        ? (float) $lectura['area_m2']
        : null;
    $largo = isset($lectura['largo_m']) && $lectura['largo_m'] !== null
        ? (float) $lectura['largo_m']
        : null;
    $ancho = isset($lectura['ancho_m']) && $lectura['ancho_m'] !== null
        ? (float) $lectura['ancho_m']
        : null;
    $altura = isset($lectura['altura_m']) && $lectura['altura_m'] !== null
        ? (float) $lectura['altura_m']
        : null;
    $ml = isset($lectura['total_ml_interiores']) && $lectura['total_ml_interiores'] !== null
        ? (float) $lectura['total_ml_interiores']
        : null;
    $fachadaMl = isset($lectura['fachada_ml']) && $lectura['fachada_ml'] !== null
        ? (float) $lectura['fachada_ml']
        : null;

    $wallModules = ['pared-una', 'pared-doble', 'aquapanel', 'revestimiento-f60'];
    $focusWall = $moduloHint !== '' && in_array($moduloHint, $wallModules, true);
    $focusFloor = $moduloHint !== '' && !$focusWall;

    $isTumbadoTipo = in_array($tipo, ['tumbado', 'cielorraso', 'cielo'], true) || $focusFloor;
    $isPlantaTipo = in_array($tipo, ['planta', 'pared', 'corte', 'fachada'], true);

    // Área de piso/tumbado: si hay largo×ancho, esa cota gana sobre area_m2 inventada.
    // DEMO: sanear caja si Lite dobla un lado (p. ej. 14×11=154 vs área ~77).
    $areaPiso = null;
    $areaCorregida = false;
    $avisoArea = null;
    $cajaConfiable = false;

    if ($largo > 0 && $ancho > 0 && $areaGemini !== null && $areaGemini > 0) {
        $prod = $largo * $ancho;
        $diffPctCaja = abs($prod - $areaGemini) / max($areaGemini, 0.01) * 100;
        if ($diffPctCaja > 12) {
            $fixed = false;
            $candidatos = [
                [$largo / 2.0, $ancho],
                [$largo, $ancho / 2.0],
                [$ancho, $largo],
                [$ancho / 2.0, $largo],
                [$largo / 2.0, $ancho / 2.0],
            ];
            foreach ($candidatos as $par) {
                $a = (float) $par[0];
                $b = (float) $par[1];
                if ($a < 1.0 || $b < 1.0) {
                    continue;
                }
                $p = $a * $b;
                if (abs($p - $areaGemini) / max($areaGemini, 0.01) * 100 <= 12) {
                    $avisoArea = sprintf(
                        'Caja leída %.2f×%.2f no cuadra con área %.2f m²; se usa %.2f×%.2f = %.2f m².',
                        $largo,
                        $ancho,
                        $areaGemini,
                        $a,
                        $b,
                        round($p, 2)
                    );
                    $largo = round($a, 2);
                    $ancho = round($b, 2);
                    $areaPiso = round($p, 2);
                    $areaCorregida = true;
                    $cajaConfiable = true;
                    $fixed = true;
                    break;
                }
            }
            if (!$fixed) {
                // No confiar en L×A para perímetro/fachada; conservar área Gemini.
                $areaPiso = round($areaGemini, 2);
                $areaCorregida = true;
                $avisoArea = sprintf(
                    'Largo/ancho (%.2f×%.2f) no cuadra con área %.2f m²; se usa el área y no se fuerza fachada desde esa caja.',
                    $largo,
                    $ancho,
                    $areaGemini
                );
                $largo = null;
                $ancho = null;
                $cajaConfiable = false;
            }
        } else {
            $areaPiso = round($prod, 2);
            $cajaConfiable = true;
            if ($diffPctCaja > 8) {
                $areaCorregida = true;
                $avisoArea = sprintf(
                    'El modelo propuso %.2f m²; se usa largo×ancho (%.2f × %.2f = %.2f m²). Revisa y confirma.',
                    $areaGemini,
                    $largo,
                    $ancho,
                    $areaPiso
                );
            }
        }
    } elseif ($largo > 0 && $ancho > 0) {
        $areaPiso = round($largo * $ancho, 2);
        $periTmp = round(2 * ($largo + $ancho), 2);
        // DEMO: sin area_m2, Lite a veces dobla un lado (14×11→154 / peri 50).
        if ($areaPiso > 95 || $periTmp > 42) {
            $fixed = false;
            $candidatos = [
                [$largo / 2.0, $ancho],
                [$largo, $ancho / 2.0],
                [$ancho / 2.0, $largo],
                [$largo / 2.0, $ancho / 2.0],
            ];
            foreach ($candidatos as $par) {
                $a = (float) $par[0];
                $b = (float) $par[1];
                if ($a < 2.0 || $b < 2.0) {
                    continue;
                }
                $p = $a * $b;
                $periC = 2 * ($a + $b);
                if ($p >= 25 && $p <= 95 && $periC >= 18 && $periC <= 42) {
                    $avisoArea = sprintf(
                        'Caja leída %.2f×%.2f (peri %.0f) fuera de rango típico; se usa %.2f×%.2f = %.2f m² (peri %.0f).',
                        $largo,
                        $ancho,
                        $periTmp,
                        $a,
                        $b,
                        round($p, 2),
                        round($periC, 0)
                    );
                    $largo = round($a, 2);
                    $ancho = round($b, 2);
                    $areaPiso = round($p, 2);
                    $areaCorregida = true;
                    $cajaConfiable = true;
                    $fixed = true;
                    break;
                }
            }
            if (!$fixed) {
                $cajaConfiable = false;
                $avisoArea = sprintf(
                    'Caja %.2f×%.2f parece inconsistente (área %.0f / peri %.0f); no se fuerza fachada desde ella.',
                    $largo,
                    $ancho,
                    $areaPiso,
                    $periTmp
                );
                $largo = null;
                $ancho = null;
                $areaPiso = ($areaGemini !== null && $areaGemini > 0) ? round($areaGemini, 2) : null;
            }
        } else {
            $cajaConfiable = true;
        }
    } elseif ($areaGemini !== null && $areaGemini > 0) {
        $areaPiso = round($areaGemini, 2);
        $cajaConfiable = false;
    }

    // Ml interiores vs perímetro: fachada o inflado no van como divisiones.
    $perimetroEst = null;
    $mlGemini = $ml;
    $mlCorregida = false;
    $mlDudosa = false;
    $avisoMl = null;
    if ($cajaConfiable && $largo > 0 && $ancho > 0) {
        $perimetroEst = round(2 * ($largo + $ancho), 2);
    } elseif (isset($lectura['perimetro_estimado_m']) && $lectura['perimetro_estimado_m'] !== null) {
        // Solo si no hay caja fiable; el perímetro suelto del modelo puede mentir.
        $perimetroEst = (float) $lectura['perimetro_estimado_m'];
    }

    // DEMO A/B: fachada incompleta O excesiva respecto al perímetro de caja fiable.
    $avisoFachada = null;
    if ($cajaConfiable && $perimetroEst !== null && $perimetroEst > 0) {
        $perimetroEst = round($perimetroEst, 2);
        if ($fachadaMl !== null && $fachadaMl > 0) {
            $ratioF = $fachadaMl / $perimetroEst;
            $diffPctF = abs($fachadaMl - $perimetroEst) / $perimetroEst * 100;
            $pareceMedia = ($ratioF >= 0.35 && $ratioF <= 0.68) || ($diffPctF >= 28 && $ratioF < 0.90);
            $pareceAlta = $fachadaMl > $perimetroEst * 1.12;
            if ($pareceMedia || $pareceAlta) {
                $avisoFachada = sprintf(
                    'Fachada leída %.2f ml no cuadra con perímetro de caja %.2f; se corrige al perímetro completo.',
                    $fachadaMl,
                    $perimetroEst
                );
                $fachadaMl = $perimetroEst;
            } elseif ($diffPctF <= 12) {
                $fachadaMl = $perimetroEst;
            }
        } elseif (!($fachadaMl > 0)) {
            $fachadaMl = $perimetroEst;
        }
    } elseif ($fachadaMl !== null && $fachadaMl > 0 && $perimetroEst !== null && $perimetroEst > 0) {
        $ratioF = $fachadaMl / $perimetroEst;
        if ($ratioF >= 0.35 && $ratioF <= 0.68) {
            $avisoFachada = sprintf(
                'Fachada %.2f ml parece incompleta; sin caja largo×ancho fiable no se fuerza a %.2f. Confirma a mano.',
                $fachadaMl,
                $perimetroEst
            );
        } elseif ($fachadaMl > $perimetroEst * 1.12) {
            $avisoFachada = sprintf(
                'Fachada %.2f ml > perímetro estimado %.2f; sin caja fiable, se deja en %.2f. Confirma a mano.',
                $fachadaMl,
                $perimetroEst,
                $perimetroEst
            );
            $fachadaMl = round($perimetroEst, 2);
        }
    }

    $tramosUi = [];
    if (!empty($lectura['tramos']) && is_array($lectura['tramos'])) {
        foreach ($lectura['tramos'] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $tml = isset($t['ml']) ? (float) $t['ml'] : 0.0;
            if ($tml <= 0) {
                continue;
            }
            $tramosUi[] = [
                'desde' => (string) ($t['desde'] ?? ''),
                'hasta' => (string) ($t['hasta'] ?? ''),
                'ml' => round($tml, 2),
                'humedo' => !empty($t['humedo']),
                'confianza' => (string) ($t['confianza'] ?? 'media'),
            ];
        }
    }

    // Depurar ejes: quitar fachada mal etiquetada y duplicados A↔B
    $dep = improgyp_calc_depurar_tramos_interiores(
        $tramosUi,
        $largo > 0 ? $largo : null,
        $ancho > 0 ? $ancho : null
    );
    $tramosUi = $dep['tramos'];
    $mlDepurado = $dep['ml'];
    if ($mlDepurado !== null && $mlDepurado > 0) {
        // Preferir suma depurada sobre total crudo del modelo
        if ($ml === null || $ml <= 0 || abs($ml - $mlDepurado) > 0.15) {
            $ml = $mlDepurado;
        } else {
            $ml = $mlDepurado;
        }
    } elseif ($tramosUi === [] && $ml !== null) {
        // Sin tramos útiles: el total suelto del modelo es poco fiable → se valida abajo
    }

    if ($ml !== null && $ml > 0 && $perimetroEst !== null && $perimetroEst > 0) {
        $ratio = $ml / $perimetroEst;
        $diffPct = abs($ml - $perimetroEst) / $perimetroEst * 100;
        $nTramos = count($tramosUi);
        // Solo descartar si es casi una copia del perímetro (fachada pura).
        // Plantas densas pueden tener 50–75% del perímetro en divisiones+terraza.
        $pareceCopiaPerimetro = $diffPct <= 12 || $ratio >= 0.90;
        $pareceDensoOk = $nTramos >= 2 && $ratio < 0.90;
        $pareceAlto = !$pareceCopiaPerimetro && !$pareceDensoOk && $ratio >= 0.40;

        if ($pareceCopiaPerimetro) {
            $mlCorregida = true;
            if (!($fachadaMl > 0)) {
                $fachadaMl = round((float) $mlGemini, 2);
            }
            $avisoMl = sprintf(
                'La IA propuso %.2f ml ≈ perímetro %.2f (fachada). No se usó como divisiones.',
                (float) $mlGemini,
                $perimetroEst
            );
            $ml = null;
            $tramosUi = [];
        } elseif ($pareceDensoOk && $ratio >= 0.45) {
            $mlDudosa = true;
            // DEMO: >70% del perímetro en casa abierta (sala/comedor) suele ir alto (Lite ~27 vs ~21).
            if ($ratio >= 0.70) {
                $avisoMl = sprintf(
                    'Ml divisiones %.2f es alto (%.0f%% del perímetro %.2f). Revisa si contó zona social abierta; referencia típica ~55–65%%.',
                    $ml,
                    $ratio * 100,
                    $perimetroEst
                );
            } else {
                $avisoMl = sprintf(
                    'Ml divisiones %.2f (%.0f%% del perímetro ≈ %.2f). Planta densa: confirma; usa terraza/fachada aparte si aplica.',
                    $ml,
                    $ratio * 100,
                    $perimetroEst
                );
            }
        } elseif ($pareceAlto) {
            $mlDudosa = true;
            $avisoMl = sprintf(
                'Ml %.2f a confirmar frente al perímetro ≈ %.2f.',
                $ml,
                $perimetroEst
            );
        }
    } elseif ($ml !== null && $ml > 0 && count($tramosUi) >= 1) {
        if (count($tramosUi) >= 6) {
            $mlDudosa = true;
        }
    }

    // Terraza desde lectura
    $terrazaMl = isset($lectura['terraza_ml']) && $lectura['terraza_ml'] !== null
        ? (float) $lectura['terraza_ml']
        : null;
    if ($terrazaMl !== null && $terrazaMl <= 0) {
        $terrazaMl = null;
    }

    // Si el usuario ya eligió tumbado, priorizar área y no empujar ml.
    if ($focusFloor) {
        $ml = null;
        $mlCorregida = false;
        $mlDudosa = false;
        $avisoMl = null;
        $tramosUi = [];
        $terrazaMl = null;
    }

    // Paredes: estimado ~1/3 solo si NO hubo ml útiles (no pisar lecturas densas).
    $mlEstimado = false;
    if (
        $focusWall
        && $perimetroEst !== null
        && $perimetroEst > 0
        && ($mlCorregida || !($ml > 0))
    ) {
        $est = round($perimetroEst * 0.33, 1);
        $cap = round($perimetroEst * 0.45, 1);
        if ($est < 4.0) {
            $est = 4.0;
        }
        if ($cap > 0 && $est > $cap) {
            $est = $cap;
        }
        if ($est > 18.0) {
            $est = 18.0;
        }
        $ml = $est;
        $mlEstimado = true;
        $mlDudosa = true;
        if ($mlCorregida) {
            $avisoMl = sprintf(
                'Caja leída. La IA propuso %.1f ml ≈ fachada/perímetro %.1f — no se usó. ' .
                'Estimamos ≈ %.1f ml de divisiones. Confirma; activa terraza/fachada si van en seco.',
                (float) ($mlGemini > 0 ? $mlGemini : $fachadaMl),
                $perimetroEst,
                $est
            );
        } else {
            $mlCorregida = true;
            $avisoMl = sprintf(
                'Caja leída (perímetro ≈ %.1f). Sin ml de divisiones fiables. ' .
                'Estimamos ≈ %.1f ml. Confirma o edita.',
                $perimetroEst,
                $est
            );
        }
    }

    // Si hay perímetro y no hay fachada_ml, sugerir perímetro como fachada (opcional en UI)
    if ($focusWall && $perimetroEst > 0 && !($fachadaMl > 0)) {
        $fachadaMl = $perimetroEst;
    }

    $areaSugerida = null;
    $modo = 'manual';
    $detalle = '';

    if ($focusFloor && $areaPiso > 0) {
        $areaSugerida = $areaPiso;
        $modo = 'area_directa';
        $detalle = $areaCorregida ? $avisoArea : 'Área de piso leída del plano.';
    } elseif ($focusWall && $ml > 0 && $altura > 0) {
        $areaSugerida = round($ml * $altura, 2);
        $modo = 'ml_x_altura';
        $detalle = sprintf('Pared: %.2f ml × %.2f m = %.2f m².', $ml, $altura, $areaSugerida);
    } elseif ($focusWall && $ml > 0) {
        $modo = 'ml_sin_altura';
        $detalle = sprintf('Ml paredes leídos: %.2f. Indica altura.', $ml);
    } elseif ($ml > 0 && $altura > 0 && !$focusFloor) {
        $areaSugerida = round($ml * $altura, 2);
        $modo = 'ml_x_altura';
        $detalle = sprintf('Interiores %.2f ml × altura %.2f m = %.2f m² de pared.', $ml, $altura, $areaSugerida);
        if ($areaPiso > 0) {
            $detalle .= sprintf(' Área de piso (referencia): %.2f m².', $areaPiso);
        }
    } elseif ($ml > 0 && !$focusFloor) {
        $modo = 'ml_sin_altura';
        $detalle = sprintf(
            'Se leyeron %.2f ml de interiores. Indica altura libre para m² de pared (ml × altura).',
            $ml
        );
        if ($areaPiso > 0) {
            $detalle .= sprintf(' Área de piso leída: %.2f m² (para tumbado).', $areaPiso);
        }
    } elseif ($mlCorregida && $areaPiso > 0 && !$focusWall) {
        $areaSugerida = $areaPiso;
        $modo = 'area_directa';
        $detalle = $avisoMl;
        if ($areaCorregida && $avisoArea) {
            $detalle .= ' ' . $avisoArea;
        } else {
            $detalle .= sprintf(' Área de piso: %.2f m² (para tumbado).', $areaPiso);
        }
    } elseif ($isTumbadoTipo && $areaPiso > 0) {
        $areaSugerida = $areaPiso;
        $modo = 'area_directa';
        $detalle = $areaCorregida
            ? $avisoArea
            : 'Área de tumbado/superficie = largo × ancho del plano.';
    } elseif ($areaPiso > 0) {
        $areaSugerida = $areaPiso;
        $modo = 'area_directa';
        $detalle = $areaCorregida
            ? $avisoArea
            : 'Área de piso/superficie = largo × ancho del plano.';
    }

    if ($avisoArea && empty($detalle)) {
        $detalle = $avisoArea;
    } elseif ($avisoArea && ($modo === 'ml_sin_altura' || $modo === 'ml_x_altura') && !$focusFloor) {
        $detalle .= ' ' . $avisoArea;
    }
    if ($avisoMl && $modo !== 'area_directa' && $focusWall) {
        $detalle = trim(($detalle ? $detalle . ' ' : '') . $avisoMl);
    }

    $moduloSugerido = null;
    if ($moduloHint !== '') {
        $moduloSugerido = $moduloHint;
    } elseif ($isTumbadoTipo) {
        $moduloSugerido = 'tumbado-gypsum';
    } elseif ($ml > 0 || ($isPlantaTipo && !$mlCorregida)) {
        $moduloSugerido = 'pared-una';
    } elseif ($modo === 'area_directa') {
        $moduloSugerido = 'tumbado-gypsum';
    }

    return [
        'area_m2' => $areaSugerida,
        'area_piso_m2' => $areaPiso,
        'area_gemini_m2' => $areaGemini,
        'area_corregida' => $areaCorregida,
        'largo_m' => $largo > 0 ? round($largo, 2) : null,
        'ancho_m' => $ancho > 0 ? round($ancho, 2) : null,
        'ml_interiores' => $ml !== null && $ml > 0 ? round($ml, 2) : null,
        'ml_gemini' => $mlGemini !== null && $mlGemini > 0 ? round($mlGemini, 2) : null,
        'ml_corregida' => $mlCorregida,
        'ml_dudosa' => $mlDudosa,
        'ml_estimado' => $mlEstimado,
        'terraza_ml' => $terrazaMl !== null && $terrazaMl > 0 ? round($terrazaMl, 2) : null,
        'fachada_ml' => $fachadaMl !== null && $fachadaMl > 0 ? round($fachadaMl, 2) : null,
        'perimetro_estimado_m' => $perimetroEst !== null && $perimetroEst > 0 ? round($perimetroEst, 2) : null,
        'aviso_ml' => $avisoMl,
        'aviso_fachada' => $avisoFachada,
        'tramos' => $tramosUi,
        'altura_m' => $altura,
        'modo' => $modo,
        'detalle' => $detalle,
        'modulo_sugerido' => $moduloSugerido,
        'legible' => !empty($lectura['legible']),
    ];
}
