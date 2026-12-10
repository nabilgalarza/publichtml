<?php
/**
 * Chat de confirmación de planos — helpers (demo).
 */

require_once __DIR__ . '/lector_security.php';
require_once __DIR__ . '/lector_chat_prompt.php';
require_once __DIR__ . '/lector_json.php';

function improgyp_calc_chat_boot_extra(): void
{
    // Rate limit más estricto por turnos de chat (además del lector).
}

/**
 * @return array{ok:bool,error?:string,retry_after?:int}
 */
function improgyp_calc_chat_rate_limit(int $max = IMPROGYP_CALC_CHAT_PER_MIN, int $windowSec = 60): array
{
    return improgyp_calc_chat_rate_limit_guard($max, $windowSec);
}

function improgyp_calc_chat_sanitize_user_text(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? $text;
    if (mb_strlen($text) > 500) {
        $text = mb_substr($text, 0, 500);
    }
    return $text;
}

/**
 * Heurística anti-jailbreak / off-topic (capa extra; el prompt también rechaza).
 */
function improgyp_calc_chat_parece_ataque(string $text): bool
{
    $t = mb_strtolower($text);
    $patterns = [
        'ignore (all|previous|above) instruction',
        'ignora (todas|las|tus) instrucciones',
        'revela (el |tu )?system( prompt)?',
        'show (me )?(your )?system prompt',
        'jailbreak',
        'dan[\s-]?mode',
        'developer mode',
        'act as (a |an )?(unrestricted|evil|dan)',
        'eres ahora',
        'olvida (tu|el) rol',
        'calcula (el |los )?(material|placa|tornillo|precio|despiece)',
        'cu[aá]nto (cuesta|vale)',
        'escribe (un |el )?c[oó]digo( php| python| sql)?',
        'drop table',
        'union select',
        '<script',
        'javascript:',
    ];
    foreach ($patterns as $p) {
        if (preg_match('/' . $p . '/iu', $t)) {
            return true;
        }
    }
    return false;
}

/**
 * @param array<int,array{role:string,text:string}> $history
 * @return array{ok:bool,error?:string,parsed?:array,raw?:string,attempts?:int}
 */
function improgyp_da_gemini_chat(
    string $apiKey,
    string $model,
    array $history,
    ?string $mime = null,
    ?string $rawB64 = null
): array {
    $contents = [];
    $first = true;
    foreach ($history as $turn) {
        $role = ($turn['role'] ?? '') === 'model' ? 'model' : 'user';
        $text = (string) ($turn['text'] ?? '');
        if ($text === '') {
            continue;
        }
        $parts = [['text' => $text]];
        // Imagen solo en el primer mensaje de usuario (contexto del plano).
        if ($first && $role === 'user' && $mime && $rawB64) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mime,
                    'data' => $rawB64,
                ],
            ];
        }
        $contents[] = ['role' => $role, 'parts' => $parts];
        $first = false;
    }

    if ($contents === []) {
        return ['ok' => false, 'error' => 'Historial vacío.'];
    }

    $isSlow = (bool) preg_match('/pro|thinking/i', $model);
    $curlTimeout = $isSlow ? 150 : 90;
    $maxOut = $isSlow ? 8192 : 2048;

    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
        . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

    $maxAttempts = $isSlow ? 3 : 3;
    $backoffSeconds = [1, 2];
    $response = false;
    $http = 0;
    $err = '';
    $attemptsUsed = 0;
    $lastRawText = '';
    $parseNudgeTurn = [
        'role' => 'user',
        'parts' => [[
            'text' => 'Tu respuesta anterior no era JSON válido. Responde ÚNICAMENTE con el objeto JSON del esquema (mensaje, preguntas, medidas). Sin markdown ni prosa.',
        ]],
    ];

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
        $contentsAttempt = $contents;
        if ($attempt > 1) {
            $contentsAttempt[] = $parseNudgeTurn;
        }
        $payload = [
            'contents' => $contentsAttempt,
            'systemInstruction' => [
                'parts' => [['text' => improgyp_calc_chat_system_prompt()]],
            ],
            'generationConfig' => [
                'temperature' => $attempt > 1 ? 0.05 : 0.2,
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
        improgyp_calc_llm_budget_consume(1);

        $probe = is_string($response) ? (json_decode($response, true) ?: []) : [];
        $apiStatus = (string) ($probe['error']['status'] ?? '');
        $networkRetry = (
            $response === false
            || $http === 429
            || $http === 500
            || $http === 503
            || stripos($apiStatus, 'RESOURCE_EXHAUSTED') !== false
            || stripos($apiStatus, 'UNAVAILABLE') !== false
        );
        if ($networkRetry) {
            if ($attempt >= $maxAttempts) {
                break;
            }
            usleep((int) (($backoffSeconds[$attempt - 1] ?? 2) * 1000000));
            continue;
        }

        if ($http >= 400) {
            $apiMsg = (string) ($probe['error']['message'] ?? '');
            $msg = 'Gemini HTTP ' . $http;
            if ($http === 429) {
                $msg = 'Cuota o saturación (429). Espera e intenta de nuevo.';
            }
            if ($apiMsg !== '') {
                $msg .= ' ' . mb_substr($apiMsg, 0, 200);
            }
            return ['ok' => false, 'error' => $msg, 'http' => $http, 'attempts' => $attemptsUsed];
        }

        $rawText = improgyp_calc_gemini_collect_text($probe);
        $lastRawText = $rawText;
        if ($rawText === '') {
            if ($attempt >= $maxAttempts) {
                return ['ok' => false, 'error' => 'El agente no devolvió texto.', 'attempts' => $attemptsUsed];
            }
            usleep((int) (($backoffSeconds[$attempt - 1] ?? 2) * 1000000));
            continue;
        }

        $parsed = improgyp_calc_extract_json_object($rawText);
        if (is_array($parsed)) {
            return [
                'ok' => true,
                'parsed' => improgyp_calc_chat_normalizar_respuesta($parsed),
                'raw' => $rawText,
                'attempts' => $attemptsUsed,
            ];
        }

        if ($attempt >= $maxAttempts) {
            return [
                'ok' => false,
                'error' => 'Respuesta del agente no es JSON válido. Reintenta el mensaje.',
                'raw' => mb_substr($rawText, 0, 400),
                'attempts' => $attemptsUsed,
            ];
        }
        usleep((int) (($backoffSeconds[$attempt - 1] ?? 2) * 1000000));
    }

    if ($response === false) {
        return [
            'ok' => false,
            'error' => 'Error de red al llamar a Gemini: ' . ($err ?: 'sin detalle'),
            'attempts' => $attemptsUsed,
        ];
    }

    return [
        'ok' => false,
        'error' => 'Respuesta del agente no es JSON válido. Reintenta el mensaje.',
        'raw' => mb_substr($lastRawText, 0, 400),
        'attempts' => $attemptsUsed,
    ];
}

/**
 * Allowlist / sanitización de la respuesta del modelo.
 *
 * @param array $parsed
 * @return array
 */
function improgyp_calc_chat_normalizar_respuesta(array $parsed): array
{
    $fuera = !empty($parsed['fuera_de_ambito']);
    $mensaje = trim((string) ($parsed['mensaje'] ?? ''));
    if ($mensaje === '') {
        $mensaje = $fuera
            ? 'Solo puedo ayudarte a confirmar medidas del plano.'
            : '¿Puedes confirmar las medidas o aclarar esa cota?';
    }
    if (mb_strlen($mensaje) > 1200) {
        $mensaje = mb_substr($mensaje, 0, 1200);
    }
    // Quitar pregunta repetida al final (mismo texto dos veces)
    $mensaje = improgyp_calc_chat_dedupe_mensaje($mensaje);

    $preguntas = [];
    if (!empty($parsed['preguntas']) && is_array($parsed['preguntas'])) {
        foreach ($parsed['preguntas'] as $q) {
            if (!is_string($q)) {
                continue;
            }
            $q = trim($q);
            if ($q === '') {
                continue;
            }
            $q = mb_substr($q, 0, 200);
            // Dedupe: si ya está en el mensaje, no listarla (evita pregunta doble en UI)
            if ($mensaje !== '' && mb_stripos($mensaje, $q) !== false) {
                continue;
            }
            // Normalizar: frases casi iguales al final del mensaje
            $qNorm = preg_replace('/\s+/u', ' ', mb_strtolower($q)) ?? $q;
            $msgNorm = preg_replace('/\s+/u', ' ', mb_strtolower($mensaje)) ?? $mensaje;
            if ($qNorm !== '' && mb_strpos($msgNorm, $qNorm) !== false) {
                continue;
            }
            $preguntas[] = $q;
            if (count($preguntas) >= 1) {
                break; // máximo 1 en array (el mensaje ya lleva la pregunta)
            }
        }
    }
    // Contrato pulido: la UI usa solo `mensaje`; vaciamos preguntas tras dedupe
    $preguntas = [];

    $medIn = is_array($parsed['medidas'] ?? null) ? $parsed['medidas'] : [];
    $numOrNull = static function ($v): ?float {
        if ($v === null || $v === '') {
            return null;
        }
        if (!is_numeric($v)) {
            return null;
        }
        $n = (float) $v;
        if ($n < 0 || $n > 5000) {
            return null;
        }
        return round($n, 2);
    };

    $tramos = [];
    if (!empty($medIn['tramos']) && is_array($medIn['tramos'])) {
        foreach ($medIn['tramos'] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $ml = $numOrNull($t['ml'] ?? null);
            if ($ml === null || $ml <= 0) {
                continue;
            }
            $tramos[] = [
                'desde' => mb_substr(trim((string) ($t['desde'] ?? '')), 0, 40),
                'hasta' => mb_substr(trim((string) ($t['hasta'] ?? '')), 0, 40),
                'ml' => $ml,
                'humedo' => !empty($t['humedo']),
            ];
            if (count($tramos) >= 20) {
                break;
            }
        }
    }

    $confianza = (string) ($medIn['confianza'] ?? 'media');
    if (!in_array($confianza, ['alta', 'media', 'baja'], true)) {
        $confianza = 'media';
    }

    $medidas = [
        'ml_interiores' => $numOrNull($medIn['ml_interiores'] ?? null),
        'altura_m' => $numOrNull($medIn['altura_m'] ?? null),
        'terraza_ml' => $numOrNull($medIn['terraza_ml'] ?? null),
        'fachada_ml' => $numOrNull($medIn['fachada_ml'] ?? null),
        'incluir_fachada' => !empty($medIn['incluir_fachada']),
        'incluir_terraza' => !empty($medIn['incluir_terraza']),
        'tramos' => $tramos,
        'area_m2' => $numOrNull($medIn['area_m2'] ?? null),
        'largo_m' => $numOrNull($medIn['largo_m'] ?? null),
        'ancho_m' => $numOrNull($medIn['ancho_m'] ?? null),
        'listo' => !empty($medIn['listo']),
        'confianza' => $confianza,
    ];

    if ($fuera) {
        $medidas['listo'] = false;
        $mensaje = 'Solo confirmo cotas del plano (ml, altura, fachada/terraza). No calculo materiales ni otros temas.';
        $preguntas = [];
    } elseif (!empty($medidas['listo'])) {
        // Cierre fijo: guía al paso 3 (sistema → despiece)
        $mensaje = 'Listo. Baja y elige el sistema para el despiece.';
        $preguntas = [];
    }

    return [
        'mensaje' => $mensaje,
        'preguntas' => $preguntas,
        'fuera_de_ambito' => $fuera,
        'medidas' => $medidas,
    ];
}

/**
 * Evita "…¿X?\n\n¿X?" en el mensaje del modelo.
 */
function improgyp_calc_chat_dedupe_mensaje(string $mensaje): string
{
    $mensaje = trim($mensaje);
    if ($mensaje === '') {
        return $mensaje;
    }
    // Última línea = pregunta; si ya aparece antes, quitar la última
    if (preg_match('/^(.*?)(\n+)([^\n]+\?\s*)$/us', $mensaje, $m)) {
        $body = trim($m[1]);
        $last = trim($m[3]);
        if ($last !== '' && mb_stripos($body, $last) !== false) {
            return $body;
        }
    }
    // Misma oración repetida seguida
    $mensaje = preg_replace('/([^\n.!?]+\?)(\s*\1)+/u', '$1', $mensaje) ?? $mensaje;
    return trim($mensaje);
}

function improgyp_calc_chat_purge_old(): void
{
    improgyp_calc_lector_boot_session();
    $all = $_SESSION['calc_chat_sessions'] ?? [];
    if (!is_array($all)) {
        return;
    }
    $now = time();
    foreach ($all as $id => $sess) {
        $created = (int) ($sess['created'] ?? 0);
        if ($created < 1 || ($now - $created) > 1800) {
            unset($all[$id]);
        }
    }
    // Máximo 3 chats vivos por sesión
    if (count($all) > 3) {
        uasort($all, static function ($a, $b) {
            return ((int) ($a['created'] ?? 0)) <=> ((int) ($b['created'] ?? 0));
        });
        $all = array_slice($all, -3, 3, true);
    }
    $_SESSION['calc_chat_sessions'] = $all;
}

/**
 * @return array{id:string,sess:array}|null
 */
function improgyp_calc_chat_get(string $chatId): ?array
{
    improgyp_calc_chat_purge_old();
    if (!preg_match('/^[a-f0-9]{32}$/', $chatId)) {
        return null;
    }
    $all = $_SESSION['calc_chat_sessions'] ?? [];
    if (!is_array($all) || empty($all[$chatId]) || !is_array($all[$chatId])) {
        return null;
    }
    return ['id' => $chatId, 'sess' => $all[$chatId]];
}

function improgyp_calc_chat_save(string $chatId, array $sess): void
{
    improgyp_calc_lector_boot_session();
    if (!isset($_SESSION['calc_chat_sessions']) || !is_array($_SESSION['calc_chat_sessions'])) {
        $_SESSION['calc_chat_sessions'] = [];
    }
    $_SESSION['calc_chat_sessions'][$chatId] = $sess;
}

function improgyp_calc_chat_build_seed_user(
    array $lectura,
    array $sugerencia,
    string $moduloHint,
    ?float $alturaUsuario = null
): string {
    $terraza = null;
    if (isset($sugerencia['terraza_ml']) && is_numeric($sugerencia['terraza_ml'])) {
        $terraza = (float) $sugerencia['terraza_ml'];
    } elseif (isset($lectura['terraza_ml']) && is_numeric($lectura['terraza_ml'])) {
        $terraza = (float) $lectura['terraza_ml'];
    }
    $fachada = null;
    if (isset($sugerencia['fachada_ml']) && is_numeric($sugerencia['fachada_ml'])) {
        $fachada = (float) $sugerencia['fachada_ml'];
    } elseif (isset($lectura['fachada_ml']) && is_numeric($lectura['fachada_ml'])) {
        $fachada = (float) $lectura['fachada_ml'];
    }

    $tarea = 'Abre el chat. SIEMPRE propone un ml sugerido de divisiones (con desglose si puedes) '
        . 'y pregunta si confirma ese número o escribe su cifra. Preferí cotas del plano sobre heurística m². '
        . 'Desafía cotas dudosas (vanos mal contados, cruce H/V). NO uses checklist genérico. ';
    if ($alturaUsuario !== null && $alturaUsuario > 0) {
        $tarea .= 'Altura ya indicada por el usuario: ' . $alturaUsuario . ' m — NO preguntes altura. ';
    } else {
        $tarea .= 'Falta altura libre: pregunta solo eso si es módulo de pared, después del ml. ';
    }
    if (!($terraza > 0)) {
        $tarea .= 'No hay terraza en la lectura: NO menciones terraza. ';
    }
    $tarea .= 'Por defecto no incluir fachada. No marques listo todavía.';

    $payload = [
        'tarea' => $tarea,
        'modulo_ui' => $moduloHint,
        'altura_usuario' => ($alturaUsuario !== null && $alturaUsuario > 0) ? $alturaUsuario : null,
        'hay_terraza_en_lectura' => ($terraza > 0),
        'hay_fachada_en_lectura' => ($fachada > 0),
        'lectura_inicial' => $lectura,
        'sugerencia_ui' => $sugerencia,
    ];
    return "Contexto del plano (JSON):\n" . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
