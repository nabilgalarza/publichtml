<?php
/**
 * Helpers del lector de planos (calculadora):
 * - Preproceso Python opcional (normalize + tiling)
 * - Llamadas Gemini por tile
 * - Merge / normalización del JSON de lectura
 */

require_once __DIR__ . '/lector_security.php';
require_once __DIR__ . '/lector_json.php';

/**
 * @return array{ok:bool,tiles?:array,job_id?:string,advertencias?:array,error?:string,skipped?:bool}
 */
function improgyp_da_preprocess_tiles(array $env, string $rawB64, string $mime, string $filename = 'plano.bin'): array
{
    $baseUrl = rtrim(trim((string) ($env['LECTOR_PREPROCESS_URL'] ?? '')), '/');
    if ($baseUrl === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'LECTOR_PREPROCESS_URL no configurada'];
    }

    $maxTiles = (int) ($env['LECTOR_PREPROCESS_MAX_TILES'] ?? 6);
    if ($maxTiles < 1) {
        $maxTiles = 6;
    }
    if ($maxTiles > 16) {
        $maxTiles = 16;
    }

    $payload = json_encode([
        'data_base64' => $rawB64,
        'mime' => $mime,
        'filename' => $filename,
        'max_tiles' => $maxTiles,
        'tile_size' => 1536,
        'overlap' => 0.15,
        'dpi' => 300,
    ]);

    $ch = curl_init($baseUrl . '/preprocess');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $response = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = (string) curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        return ['ok' => false, 'error' => 'Preproceso no disponible: ' . ($err ?: 'sin conexión a Python')];
    }

    $json = json_decode($response, true);
    if (!is_array($json) || $http >= 400) {
        $detail = is_array($json) ? (string) ($json['detail'] ?? $json['error'] ?? '') : '';
        return [
            'ok' => false,
            'error' => 'Preproceso HTTP ' . $http . ($detail !== '' ? (': ' . mb_substr($detail, 0, 200)) : ''),
        ];
    }

    $tiles = $json['tiles'] ?? [];
    $hasLectura = !empty($json['lectura']) && is_array($json['lectura']);
    if ((!is_array($tiles) || count($tiles) === 0) && !$hasLectura) {
        return ['ok' => false, 'error' => 'Preproceso no devolvió tiles ni lectura'];
    }

    return [
        'ok' => true,
        'job_id' => (string) ($json['job_id'] ?? ''),
        'pages' => (int) ($json['pages'] ?? 1),
        'tiles' => is_array($tiles) ? $tiles : [],
        'ml_geom' => isset($json['ml_geom']) && is_numeric($json['ml_geom'])
            ? round((float) $json['ml_geom'], 2)
            : null,
        'lectura' => $hasLectura ? $json['lectura'] : null,
        'muros' => is_array($json['muros'] ?? null) ? $json['muros'] : null,
        'fuente' => (string) ($json['fuente'] ?? 'preprocess'),
        'skip_gemini' => !empty($json['skip_gemini']),
        'advertencias' => is_array($json['advertencias'] ?? null) ? $json['advertencias'] : [],
    ];
}

/**
 * @return array{ok:bool,lectura?:array,raw?:string,error?:string,http?:int,attempts?:int}
 */
function improgyp_da_gemini_leer(
    string $apiKey,
    string $model,
    string $mime,
    string $rawB64,
    string $userText,
    ?string $systemPrompt = null
): array {
    $sys = $systemPrompt !== null && $systemPrompt !== ''
        ? $systemPrompt
        : improgyp_doble_agente_lector_prompt();

    $isSlow = (bool) preg_match('/pro|thinking/i', $model);
    $maxOut = $isSlow ? 8192 : 4096;
    $curlTimeout = $isSlow ? 150 : 90;

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

    $maxAttempts = $isSlow ? 4 : 3;
    $backoffSeconds = [1, 2, 4];
    $response = false;
    $http = 0;
    $err = '';
    $attemptsUsed = 0;
    $lastRawText = '';
    $parseNudge = "\n\nIMPORTANTE: Tu respuesta anterior no era JSON válido. "
        . 'Responde ÚNICAMENTE con un objeto JSON del esquema de lectura. Sin markdown ni prosa.';

    for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
        $attemptsUsed = $attempt;
        $bud = improgyp_calc_llm_budget_ensure(1);
        if (empty($bud['ok'])) {
            return [
                'ok' => false,
                'error' => $bud['error'] ?? 'Cupo diario agotado.',
                'attempts' => $attemptsUsed,
            ];
        }

        $textForModel = $userText;
        if ($attempt > 1) {
            $textForModel .= $parseNudge;
        }

        $payload = [
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $textForModel],
                    [
                        'inlineData' => [
                            'mimeType' => $mime,
                            'data' => $rawB64,
                        ],
                    ],
                ],
            ]],
            'systemInstruction' => [
                'parts' => [['text' => $sys]],
            ],
            'generationConfig' => [
                'temperature' => $attempt > 1 ? 0.0 : 0.05,
                'maxOutputTokens' => $maxOut,
                'responseMimeType' => 'application/json',
            ],
        ];
        $payloadJson = json_encode($payload);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_TIMEOUT => $curlTimeout,
        ]);
        $response = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string) curl_error($ch);
        curl_close($ch);
        // Cada disparo a Gemini cuenta (Google RPD + cupo app), aunque el JSON falle.
        improgyp_calc_llm_budget_consume(1);

        if ($response === false) {
            if ($attempt >= $maxAttempts) {
                return [
                    'ok' => false,
                    'error' => 'Error de red al llamar a Gemini: ' . ($err ?: 'sin detalle'),
                    'attempts' => $attemptsUsed,
                ];
            }
            usleep((int) (($backoffSeconds[$attempt - 1] ?? 4) * 1000000));
            continue;
        }

        $json = json_decode($response, true);
        if (!is_array($json)) {
            $json = [];
        }

        $apiStatus = (string) ($json['error']['status'] ?? '');
        $networkRetry = (
            $http === 429
            || $http === 500
            || $http === 503
            || stripos($apiStatus, 'RESOURCE_EXHAUSTED') !== false
            || stripos($apiStatus, 'UNAVAILABLE') !== false
        );

        if ($http >= 400) {
            if ($networkRetry && $attempt < $maxAttempts) {
                usleep((int) (($backoffSeconds[$attempt - 1] ?? 4) * 1000000));
                continue;
            }
            $apiMsg = (string) ($json['error']['message'] ?? '');
            $msg = 'Gemini HTTP ' . $http;
            if ($http === 429) {
                $msg = 'Cuota o saturación (429). Espera e intenta de nuevo.';
            } elseif ($http === 404) {
                $msg = 'Modelo no encontrado. Revisa GEMINI_CALC_MODEL (' . $model . ').';
            }
            if ($apiMsg !== '') {
                $msg .= ' ' . mb_substr($apiMsg, 0, 240);
            }
            return ['ok' => false, 'error' => $msg, 'http' => $http, 'attempts' => $attemptsUsed];
        }

        $rawText = improgyp_calc_gemini_collect_text($json);
        $lastRawText = $rawText;
        if ($rawText === '') {
            if ($attempt >= $maxAttempts) {
                return [
                    'ok' => false,
                    'error' => 'El lector no devolvió texto.',
                    'attempts' => $attemptsUsed,
                ];
            }
            usleep((int) (($backoffSeconds[$attempt - 1] ?? 4) * 1000000));
            continue;
        }

        $lectura = improgyp_calc_extract_json_object($rawText);
        if (is_array($lectura)) {
            return [
                'ok' => true,
                'lectura' => $lectura,
                'attempts' => $attemptsUsed,
            ];
        }

        if ($attempt >= $maxAttempts) {
            break;
        }
        usleep((int) (($backoffSeconds[$attempt - 1] ?? 4) * 1000000));
    }

    return [
        'ok' => false,
        'error' => 'No pude parsear el JSON del lector. Reintenta el plano.',
        'raw' => mb_substr($lastRawText, 0, 500),
        'attempts' => $attemptsUsed,
    ];
}

/**
 * Normaliza una lectura cruda de Gemini al contrato de la demo.
 *
 * @return array
 */
function improgyp_da_normalizar_lectura(array $lectura): array
{
    $legible = !empty($lectura['legible']);
    $tramos = [];
    $fachadaExtra = 0.0;
    $terrazaExtra = 0.0;

    if (!empty($lectura['tramos']) && is_array($lectura['tramos'])) {
        $i = 1;
        foreach ($lectura['tramos'] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $ml = isset($t['ml']) ? (float) $t['ml'] : 0.0;
            if ($ml <= 0) {
                continue;
            }
            $cara = strtoupper((string) ($t['cara'] ?? 'P2')) === 'P1' ? 'P1' : 'P2';
            $tipo = strtolower(trim((string) ($t['tipo'] ?? '')));
            $desde = (string) ($t['desde'] ?? '');
            $hasta = (string) ($t['hasta'] ?? '');
            $label = mb_strtolower($desde . ' ' . $hasta);

            if ($cara === 'P1' || $tipo === 'fachada') {
                $fachadaExtra += $ml;
                continue;
            }
            if (
                $tipo === 'terraza'
                || preg_match('/terraza|patio|balc[oó]n|balcon/u', $label)
            ) {
                $terrazaExtra += $ml;
                continue;
            }

            $tramos[] = [
                'id' => (string) ($t['id'] ?? ('t' . $i)),
                'desde' => $desde,
                'hasta' => $hasta,
                'ml' => $ml,
                'cara' => 'P2',
                'humedo' => !empty($t['humedo']),
                'confianza' => (string) ($t['confianza'] ?? 'media'),
            ];
            $i++;
        }
    }

    $fachadaMl = isset($lectura['fachada_ml']) && $lectura['fachada_ml'] !== null && $lectura['fachada_ml'] !== ''
        ? (float) $lectura['fachada_ml']
        : null;
    if ($fachadaExtra > 0) {
        $fachadaMl = ($fachadaMl !== null ? $fachadaMl : 0.0) + $fachadaExtra;
    }

    $terrazaMl = isset($lectura['terraza_ml']) && $lectura['terraza_ml'] !== null && $lectura['terraza_ml'] !== ''
        ? (float) $lectura['terraza_ml']
        : null;
    if ($terrazaExtra > 0) {
        $terrazaMl = ($terrazaMl !== null ? $terrazaMl : 0.0) + $terrazaExtra;
    }

    $perimetroEst = isset($lectura['perimetro_estimado_m']) && $lectura['perimetro_estimado_m'] !== null && $lectura['perimetro_estimado_m'] !== ''
        ? (float) $lectura['perimetro_estimado_m']
        : null;

    $out = [
        'legible' => $legible,
        'tipo_plano' => $lectura['tipo_plano'] ?? null,
        'altura_m' => isset($lectura['altura_m']) && $lectura['altura_m'] !== null && $lectura['altura_m'] !== ''
            ? (float) $lectura['altura_m']
            : null,
        'tramos' => $tramos,
        'total_ml_interiores' => null,
        'terraza_ml' => $terrazaMl !== null && $terrazaMl > 0 ? round($terrazaMl, 2) : null,
        'fachada_ml' => $fachadaMl !== null && $fachadaMl > 0 ? round($fachadaMl, 2) : null,
        'perimetro_estimado_m' => $perimetroEst,
        'area_m2' => isset($lectura['area_m2']) && $lectura['area_m2'] !== null ? (float) $lectura['area_m2'] : null,
        'largo_m' => isset($lectura['largo_m']) && $lectura['largo_m'] !== null ? (float) $lectura['largo_m'] : null,
        'ancho_m' => isset($lectura['ancho_m']) && $lectura['ancho_m'] !== null ? (float) $lectura['ancho_m'] : null,
        'advertencias' => is_array($lectura['advertencias'] ?? null) ? $lectura['advertencias'] : [],
        'mensaje_usuario' => (string) ($lectura['mensaje_usuario'] ?? ''),
    ];

    $sum = 0.0;
    foreach ($tramos as $t) {
        $sum += (float) $t['ml'];
    }
    if ($tramos) {
        $out['total_ml_interiores'] = round($sum, 2);
    } elseif (isset($lectura['total_ml_interiores']) && $lectura['total_ml_interiores'] !== null) {
        $out['total_ml_interiores'] = (float) $lectura['total_ml_interiores'];
    }

    if ($fachadaExtra > 0) {
        $out['advertencias'][] = 'Se separó perímetro/P1 a fachada_ml. Activa “Incluir fachada” solo si es construcción en seco.';
    }
    if ($terrazaExtra > 0) {
        $out['advertencias'][] = 'Se separaron muros a terraza/patio (terraza_ml). Activa “Incluir terraza” si van en drywall.';
    }

    if (!$legible && $out['mensaje_usuario'] === '') {
        $out['mensaje_usuario'] = 'El plano no es lo suficientemente legible. Sube o toma una mejor imagen del plano.';
    }
    if ($legible && $out['mensaje_usuario'] === '') {
        $out['mensaje_usuario'] = 'Cotas por capas listas. Confirma divisiones / terraza / fachada antes del cálculo.';
    }

    return $out;
}

function improgyp_da_confianza_rank(string $c): int
{
    $c = strtolower(trim($c));
    if ($c === 'alta') {
        return 3;
    }
    if ($c === 'media') {
        return 2;
    }
    if ($c === 'baja') {
        return 1;
    }
    return 0;
}

function improgyp_da_tramo_key(array $t): string
{
    $a = mb_strtolower(trim((string) ($t['desde'] ?? '')));
    $b = mb_strtolower(trim((string) ($t['hasta'] ?? '')));
    $ml = round((float) ($t['ml'] ?? 0), 2);
    // Ordenar extremos para deduplicar A→B vs B→A
    $pair = [$a, $b];
    sort($pair, SORT_STRING);
    return $pair[0] . '|' . $pair[1] . '|' . $ml;
}

/**
 * Fusiona lecturas de varios tiles en una sola (contrato demo).
 *
 * @param array<int,array> $lecturasNormalizadas
 */
function improgyp_da_merge_lecturas(array $lecturasNormalizadas, array $extraAdvertencias = []): array
{
    if (count($lecturasNormalizadas) === 0) {
        return improgyp_da_normalizar_lectura([
            'legible' => false,
            'tramos' => [],
            'advertencias' => array_merge($extraAdvertencias, ['Sin lecturas de tiles']),
            'mensaje_usuario' => 'No se pudo leer el plano.',
        ]);
    }

    if (count($lecturasNormalizadas) === 1) {
        $one = $lecturasNormalizadas[0];
        $one['advertencias'] = array_values(array_unique(array_merge(
            $one['advertencias'] ?? [],
            $extraAdvertencias
        )));
        return $one;
    }

    $tramosByKey = [];
    $advertencias = $extraAdvertencias;
    $tipo = null;
    $altura = null;
    $fachada = null;
    $terraza = null;
    $perimetro = null;
    $area = null;
    $largo = null;
    $ancho = null;
    $anyLegible = false;
    $mensaje = '';

    foreach ($lecturasNormalizadas as $lec) {
        if (!empty($lec['legible'])) {
            $anyLegible = true;
        }
        foreach (($lec['advertencias'] ?? []) as $adv) {
            if (is_string($adv) && $adv !== '') {
                $advertencias[] = $adv;
            }
        }
        if ($tipo === null && !empty($lec['tipo_plano'])) {
            $tipo = $lec['tipo_plano'];
        }
        if ($altura === null && isset($lec['altura_m']) && $lec['altura_m'] !== null) {
            $altura = (float) $lec['altura_m'];
        }
        if ($fachada === null && isset($lec['fachada_ml']) && $lec['fachada_ml'] !== null) {
            $fachada = (float) $lec['fachada_ml'];
        } elseif ($fachada !== null && isset($lec['fachada_ml']) && $lec['fachada_ml'] !== null) {
            $fachada = max($fachada, (float) $lec['fachada_ml']);
        }
        if ($terraza === null && isset($lec['terraza_ml']) && $lec['terraza_ml'] !== null) {
            $terraza = (float) $lec['terraza_ml'];
        } elseif ($terraza !== null && isset($lec['terraza_ml']) && $lec['terraza_ml'] !== null) {
            $terraza = max($terraza, (float) $lec['terraza_ml']);
        }
        if ($perimetro === null && isset($lec['perimetro_estimado_m']) && $lec['perimetro_estimado_m'] !== null) {
            $perimetro = (float) $lec['perimetro_estimado_m'];
        }
        if ($area === null && isset($lec['area_m2']) && $lec['area_m2'] !== null) {
            $area = (float) $lec['area_m2'];
        }
        if ($largo === null && isset($lec['largo_m']) && $lec['largo_m'] !== null) {
            $largo = (float) $lec['largo_m'];
        }
        if ($ancho === null && isset($lec['ancho_m']) && $lec['ancho_m'] !== null) {
            $ancho = (float) $lec['ancho_m'];
        }
        if ($mensaje === '' && !empty($lec['mensaje_usuario'])) {
            $mensaje = (string) $lec['mensaje_usuario'];
        }

        foreach (($lec['tramos'] ?? []) as $t) {
            if (!is_array($t)) {
                continue;
            }
            $key = improgyp_da_tramo_key($t);
            if ($key === '||0' || (float) ($t['ml'] ?? 0) <= 0) {
                continue;
            }
            if (!isset($tramosByKey[$key])) {
                $tramosByKey[$key] = $t;
                continue;
            }
            $prev = $tramosByKey[$key];
            if (improgyp_da_confianza_rank((string) ($t['confianza'] ?? ''))
                > improgyp_da_confianza_rank((string) ($prev['confianza'] ?? ''))
            ) {
                $tramosByKey[$key] = $t;
            } elseif (!empty($t['humedo'])) {
                $prev['humedo'] = true;
                $tramosByKey[$key] = $prev;
            }
        }
    }

    $tramos = array_values($tramosByKey);
    // Reasignar ids estables
    foreach ($tramos as $i => &$t) {
        $t['id'] = 't' . ($i + 1);
    }
    unset($t);

    $sum = 0.0;
    foreach ($tramos as $t) {
        $sum += (float) $t['ml'];
    }

    $advertencias = array_values(array_unique($advertencias));
    $advertencias[] = 'Lectura fusionada desde ' . count($lecturasNormalizadas) . ' tiles (preproceso Python).';

    $out = [
        'legible' => $anyLegible && (count($tramos) > 0 || $area !== null),
        'tipo_plano' => $tipo,
        'altura_m' => $altura,
        'tramos' => $tramos,
        'total_ml_interiores' => $tramos ? round($sum, 2) : null,
        'terraza_ml' => $terraza,
        'fachada_ml' => $fachada,
        'perimetro_estimado_m' => $perimetro,
        'area_m2' => $area,
        'largo_m' => $largo,
        'ancho_m' => $ancho,
        'advertencias' => $advertencias,
        'mensaje_usuario' => $mensaje !== ''
            ? $mensaje
            : ($anyLegible
                ? 'Cotas interiores listas (multi-tile). Confirma o edita antes del cálculo.'
                : 'El plano no es lo suficientemente legible. Sube o toma una mejor imagen del plano.'),
    ];

    // Si es tumbado con área, legible aunque no haya tramos
    if ($tipo === 'tumbado' && $area !== null && $area > 0) {
        $out['legible'] = true;
    }

    return $out;
}

/**
 * Normaliza nombre de ambiente para deduplicar tramos.
 */
function improgyp_calc_norm_ambiente(string $s): string
{
    $s = mb_strtolower(trim($s));
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    if (preg_match('/^(.+?)\s*[-–\/|]\s+.+$/u', $s, $m)) {
        $s = trim($m[1]);
    }
    $aliases = [
        'bano' => 'baño',
        'bathroom' => 'baño',
        'sshh' => 'baño',
        'ss.hh' => 'baño',
        'ss.hh.' => 'baño',
        'bedroom' => 'dormitorio',
        'dorm' => 'dormitorio',
        'kitchen' => 'cocina',
        'living' => 'sala',
        'living room' => 'sala',
        'sala living room' => 'sala',
        'estar' => 'sala',
    ];
    if (isset($aliases[$s])) {
        return $aliases[$s];
    }
    foreach ($aliases as $k => $v) {
        if (str_contains($s, $k)) {
            return $v;
        }
    }
    return $s;
}

/**
 * Depura tramos de divisiones: deduplica ejes, quita lados de fachada.
 *
 * @param array<int,array<string,mixed>> $tramos
 * @return array{tramos: array<int,array<string,mixed>>, ml: float|null, descartados: int}
 */
function improgyp_calc_depurar_tramos_interiores(array $tramos, ?float $largo, ?float $ancho): array
{
    $ladoA = ($largo !== null && $largo > 0) ? $largo : null;
    $ladoB = ($ancho !== null && $ancho > 0) ? $ancho : null;

    $byKey = [];
    $descartados = 0;

    foreach ($tramos as $t) {
        if (!is_array($t)) {
            continue;
        }
        $ml = isset($t['ml']) ? (float) $t['ml'] : 0.0;
        if ($ml <= 0.05) {
            $descartados++;
            continue;
        }

        if ($ladoA !== null && abs($ml - $ladoA) / max($ladoA, 0.01) <= 0.08) {
            $descartados++;
            continue;
        }
        if ($ladoB !== null && abs($ml - $ladoB) / max($ladoB, 0.01) <= 0.08) {
            $descartados++;
            continue;
        }

        $a = improgyp_calc_norm_ambiente((string) ($t['desde'] ?? ''));
        $b = improgyp_calc_norm_ambiente((string) ($t['hasta'] ?? ''));
        if ($a === '' && $b === '') {
            $key = 'anon|' . round($ml, 1);
        } else {
            $pair = [$a !== '' ? $a : '?', $b !== '' ? $b : '?'];
            sort($pair, SORT_STRING);
            $key = $pair[0] . '|' . $pair[1];
        }

        $mlR = round($ml, 2);
        if (!isset($byKey[$key])) {
            $byKey[$key] = [
                'desde' => (string) ($t['desde'] ?? $a),
                'hasta' => (string) ($t['hasta'] ?? $b),
                'ml' => $mlR,
                'humedo' => !empty($t['humedo']),
                'confianza' => (string) ($t['confianza'] ?? 'media'),
            ];
            continue;
        }

        $prev = $byKey[$key]['ml'];
        if (abs($mlR - $prev) <= 0.35) {
            $byKey[$key]['ml'] = round(($mlR + $prev) / 2, 2);
        } elseif ($mlR < $prev) {
            $byKey[$key]['ml'] = $mlR;
        }
        if (!empty($t['humedo'])) {
            $byKey[$key]['humedo'] = true;
        }
        $descartados++;
    }

    $outTramos = array_values($byKey);
    $sum = 0.0;
    foreach ($outTramos as $t) {
        $sum += (float) $t['ml'];
    }

    return [
        'tramos' => $outTramos,
        'ml' => $outTramos ? round($sum, 2) : null,
        'descartados' => $descartados,
    ];
}

/**
 * ¿El módulo elegido pide ml de paredes?
 */
function improgyp_calc_es_modulo_pared(string $moduloHint): bool
{
    static $wall = ['pared-una', 'pared-doble', 'aquapanel', 'revestimiento-f60'];
    return $moduloHint !== '' && in_array($moduloHint, $wall, true);
}

/**
 * Texto de usuario para el 2º pase de muros (caja y perímetro fijados).
 *
 * @param array{largo?:float|null,ancho?:float|null,perimetro?:float|null,ml_geom?:float|null,altura?:float|null} $caja
 */
function improgyp_calc_usertext_pase_muros(array $caja, string $extra = ''): string
{
    $largo = isset($caja['largo']) ? (float) $caja['largo'] : 0.0;
    $ancho = isset($caja['ancho']) ? (float) $caja['ancho'] : 0.0;
    $perim = isset($caja['perimetro']) ? (float) $caja['perimetro'] : 0.0;
    $mlGeom = isset($caja['ml_geom']) ? (float) $caja['ml_geom'] : 0.0;
    $altura = isset($caja['altura']) ? (float) $caja['altura'] : 0.0;

    if ($perim <= 0 && $largo > 0 && $ancho > 0) {
        $perim = round(2 * ($largo + $ancho), 2);
    }

    $lines = [
        'PASE ESPECIALIZADO: solo ejes de división interiores (muros compartidos entre ambientes).',
        'Responde solo con el JSON del esquema de muros.',
    ];

    if ($largo > 0 && $ancho > 0) {
        $lines[] = sprintf(
            'CAJA CONOCIDA (no la discutas): largo_m=%.2f, ancho_m=%.2f, area_piso=%.2f m².',
            $largo,
            $ancho,
            round($largo * $ancho, 2)
        );
    }
    if ($perim > 0) {
        $techo = round($perim * 0.45, 2);
        $lines[] = sprintf(
            'PERÍMETRO EXTERIOR ≈ %.2f ml → es FACHADA. PROHIBIDO usarlo como total_ml_interiores. ' .
            'En viviendas chicas total_ml_interiores suele ser ≤ %.2f ml (≤45%% del perímetro).',
            $perim,
            $techo
        );
    }
    if ($mlGeom > 0) {
        $lines[] = sprintf(
            'Pista geométrica del preproceso: ml interiores estimados ≈ %.2f. ' .
            'Alinea tus tramos a ese orden de magnitud; no inventes de más.',
            $mlGeom
        );
    }
    if ($altura > 0) {
        $lines[] = sprintf('Altura libre del usuario: %.2f m (no es ml de muro).', $altura);
    }

    $lines[] = 'Separa capas: tramos/total_ml_interiores = divisiones; terraza_ml = living–terraza/patio; '
        . 'fachada_ml = perímetro COMPLETO 2×(largo+ancho). Prohibido media fachada.';
    $lines[] = 'Lista tramos con evidencia breve. Si no estás seguro de un eje, omítelo.';
    if ($extra !== '') {
        $lines[] = $extra;
    }

    return implode("\n", $lines);
}

/**
 * Sustituye tramos/ml de la lectura base con el resultado del pase de muros.
 *
 * @return array lectura fusionada
 */
function improgyp_calc_aplicar_pase_muros(array $base, array $murosNorm): array
{
    $out = $base;
    $tramos = is_array($murosNorm['tramos'] ?? null) ? $murosNorm['tramos'] : [];
    $out['tramos'] = $tramos;

    $sum = 0.0;
    foreach ($tramos as $t) {
        $sum += isset($t['ml']) ? (float) $t['ml'] : 0.0;
    }
    if ($tramos && $sum > 0) {
        $out['total_ml_interiores'] = round($sum, 2);
    } elseif (isset($murosNorm['total_ml_interiores']) && $murosNorm['total_ml_interiores'] !== null) {
        $out['total_ml_interiores'] = (float) $murosNorm['total_ml_interiores'];
    } else {
        $out['total_ml_interiores'] = null;
    }

    if (!empty($murosNorm['fachada_ml'])) {
        $out['fachada_ml'] = $murosNorm['fachada_ml'];
    } elseif (!empty($base['fachada_ml'])) {
        $out['fachada_ml'] = $base['fachada_ml'];
    }
    if (!empty($murosNorm['terraza_ml'])) {
        $out['terraza_ml'] = $murosNorm['terraza_ml'];
    } elseif (!empty($base['terraza_ml'])) {
        $out['terraza_ml'] = $base['terraza_ml'];
    }

    $adv = is_array($out['advertencias'] ?? null) ? $out['advertencias'] : [];
    $adv[] = 'Pase 2 (muros): capas re-leídas con caja fijada.';
    if (!empty($murosNorm['advertencias']) && is_array($murosNorm['advertencias'])) {
        foreach ($murosNorm['advertencias'] as $a) {
            if (is_string($a) && $a !== '') {
                $adv[] = $a;
            }
        }
    }
    $out['advertencias'] = array_values(array_unique($adv));

    if (!empty($murosNorm['mensaje_usuario'])) {
        $out['mensaje_usuario'] = $murosNorm['mensaje_usuario'];
    }

    return $out;
}
