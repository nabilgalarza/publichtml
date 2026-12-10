<?php
require_once __DIR__ . '/lector_json.php';
require_once __DIR__ . '/lector_security.php';

/**
 * DEMO Chat — presets de modelo para A/B (Gemini / OpenAI / Qwen).
 * Solo allowlist. No calcula materiales.
 */

/**
 * @return array<string,array{provider:string,model:string,label:string}>
 */
function improgyp_calc_lector_presets(): array
{
    return [
        'gemini-lite' => [
            'provider' => 'gemini',
            'model' => 'gemini-2.5-flash-lite',
            'label' => 'Gemini Flash-Lite (actual)',
        ],
        'gemini-flash' => [
            'provider' => 'gemini',
            'model' => 'gemini-2.5-flash',
            'label' => 'Gemini 2.5 Flash',
        ],
        'gemini-pro' => [
            'provider' => 'gemini',
            // 2.5-pro ya no acepta cuentas nuevas; reemplazo oficial
            'model' => 'gemini-3.1-pro-preview',
            'label' => 'Gemini 3.1 Pro (preview)',
        ],
        'openai-gpt4o' => [
            'provider' => 'openai',
            'model' => 'gpt-4o',
            'label' => 'OpenAI GPT-4o',
        ],
        'openai-gpt4o-mini' => [
            'provider' => 'openai',
            'model' => 'gpt-4o-mini',
            'label' => 'OpenAI GPT-4o mini',
        ],
        'qwen-vl-max' => [
            'provider' => 'qwen',
            'model' => 'qwen-vl-max',
            'label' => 'Qwen VL Max',
        ],
        'qwen-vl-plus' => [
            'provider' => 'qwen',
            'model' => 'qwen-vl-plus',
            'label' => 'Qwen VL Plus',
        ],
    ];
}

/**
 * @param array $env
 * @return array{ok:bool,preset:string,provider:string,model:string,api_key:string,label:string,base_url?:string,error?:string}
 */
function improgyp_calc_lector_resolve_preset(array $env, ?string $presetId): array
{
    $presets = improgyp_calc_lector_presets();
    $id = is_string($presetId) ? trim($presetId) : '';
    if ($id === '' || !isset($presets[$id])) {
        $id = 'gemini-lite';
    }
    $p = $presets[$id];
    $provider = $p['provider'];
    $model = $p['model'];
    $baseUrl = '';

    // Overrides opcionales desde .env
    if ($id === 'gemini-pro' && trim((string) ($env['GEMINI_CALC_MODEL_PRO'] ?? '')) !== '') {
        $model = trim((string) $env['GEMINI_CALC_MODEL_PRO']);
    }
    if ($id === 'gemini-flash' && trim((string) ($env['GEMINI_CALC_MODEL_FLASH'] ?? '')) !== '') {
        $model = trim((string) $env['GEMINI_CALC_MODEL_FLASH']);
    }
    if ($id === 'gemini-lite' && trim((string) ($env['GEMINI_CALC_MODEL'] ?? '')) !== '') {
        $envModel = trim((string) $env['GEMINI_CALC_MODEL']);
        if (stripos($envModel, 'lite') !== false || $envModel === 'gemini-2.5-flash-lite') {
            $model = $envModel;
        }
    }
    if ($provider === 'qwen' && trim((string) ($env['QWEN_CALC_MODEL'] ?? '')) !== '' && ($id === 'qwen-vl-max')) {
        // Solo el preset max hereda override genérico
        $model = trim((string) $env['QWEN_CALC_MODEL']);
    }

    $apiKey = '';
    if ($provider === 'gemini') {
        $apiKey = trim((string) ($env['GEMINI_CALC_API_KEY'] ?? ''));
        if ($apiKey === '') {
            return ['ok' => false, 'preset' => $id, 'provider' => $provider, 'model' => $model, 'api_key' => '', 'label' => $p['label'], 'error' => 'Configura GEMINI_CALC_API_KEY en el .env.'];
        }
    } elseif ($provider === 'openai') {
        $apiKey = trim((string) ($env['OPENAI_CALC_API_KEY'] ?? ($env['OPENAI_API_KEY'] ?? '')));
        if ($apiKey === '') {
            return ['ok' => false, 'preset' => $id, 'provider' => $provider, 'model' => $model, 'api_key' => '', 'label' => $p['label'], 'error' => 'Configura OPENAI_CALC_API_KEY (o OPENAI_API_KEY) en el .env para este preset.'];
        }
        $baseUrl = 'https://api.openai.com/v1';
    } elseif ($provider === 'qwen') {
        $apiKey = trim((string) ($env['QWEN_CALC_API_KEY'] ?? ($env['DASHSCOPE_API_KEY'] ?? '')));
        if ($apiKey === '') {
            return ['ok' => false, 'preset' => $id, 'provider' => $provider, 'model' => $model, 'api_key' => '', 'label' => $p['label'], 'error' => 'Configura QWEN_CALC_API_KEY (o DASHSCOPE_API_KEY) en el .env.'];
        }
        $baseUrl = trim((string) ($env['QWEN_CALC_BASE_URL'] ?? ''));
        if ($baseUrl === '') {
            // Internacional por defecto (compatible OpenAI). China: dashscope.aliyuncs.com
            $baseUrl = 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1';
        }
        $baseUrl = rtrim($baseUrl, '/');
    } else {
        return ['ok' => false, 'preset' => $id, 'provider' => $provider, 'model' => $model, 'api_key' => '', 'label' => $p['label'], 'error' => 'Proveedor no soportado.'];
    }

    return [
        'ok' => true,
        'preset' => $id,
        'provider' => $provider,
        'model' => $model,
        'api_key' => $apiKey,
        'label' => $p['label'],
        'base_url' => $baseUrl,
    ];
}

/**
 * Lectura de plano (visión → JSON).
 */
function improgyp_calc_vision_leer(
    array $resolved,
    string $mime,
    string $rawB64,
    string $userText,
    ?string $systemPrompt = null
): array {
    $provider = (string) ($resolved['provider'] ?? '');
    if ($provider === 'openai' || $provider === 'qwen') {
        return improgyp_calc_openai_leer(
            (string) $resolved['api_key'],
            (string) $resolved['model'],
            $mime,
            $rawB64,
            $userText,
            $systemPrompt,
            (string) ($resolved['base_url'] ?? '')
        );
    }
    return improgyp_da_gemini_leer(
        (string) $resolved['api_key'],
        (string) $resolved['model'],
        $mime,
        $rawB64,
        $userText,
        $systemPrompt
    );
}

/**
 * Chat multimodal (historial → JSON parseado).
 *
 * @param array<int,array{role:string,text:string}> $history
 */
function improgyp_calc_vision_chat(
    array $resolved,
    array $history,
    ?string $mime = null,
    ?string $rawB64 = null
): array {
    $provider = (string) ($resolved['provider'] ?? '');
    if ($provider === 'openai' || $provider === 'qwen') {
        return improgyp_calc_openai_chat(
            (string) $resolved['api_key'],
            (string) $resolved['model'],
            $history,
            $mime,
            $rawB64,
            (string) ($resolved['base_url'] ?? '')
        );
    }
    return improgyp_da_gemini_chat(
        (string) $resolved['api_key'],
        (string) $resolved['model'],
        $history,
        $mime,
        $rawB64
    );
}

/**
 * OpenAI-compatible Chat Completions — una imagen + system → JSON lectura.
 */
function improgyp_calc_openai_leer(
    string $apiKey,
    string $model,
    string $mime,
    string $rawB64,
    string $userText,
    ?string $systemPrompt = null,
    string $baseUrl = ''
): array {
    $sys = $systemPrompt !== null && $systemPrompt !== ''
        ? $systemPrompt
        : improgyp_doble_agente_lector_prompt();

    $dataUrl = 'data:' . $mime . ';base64,' . $rawB64;
    $payload = [
        'model' => $model,
        'temperature' => 0,
        'max_tokens' => 4096,
        'response_format' => ['type' => 'json_object'],
        'messages' => [
            ['role' => 'system', 'content' => $sys],
            [
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $userText],
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                ],
            ],
        ],
    ];

    return improgyp_calc_openai_request_json($apiKey, $payload, true, $baseUrl);
}

/**
 * @param array<int,array{role:string,text:string}> $history
 */
function improgyp_calc_openai_chat(
    string $apiKey,
    string $model,
    array $history,
    ?string $mime = null,
    ?string $rawB64 = null,
    string $baseUrl = ''
): array {
    $messages = [
        ['role' => 'system', 'content' => improgyp_calc_chat_system_prompt()],
    ];
    $firstUser = true;
    foreach ($history as $turn) {
        $role = ($turn['role'] ?? '') === 'model' ? 'assistant' : 'user';
        $text = (string) ($turn['text'] ?? '');
        if ($text === '') {
            continue;
        }
        if ($firstUser && $role === 'user' && $mime && $rawB64) {
            $dataUrl = 'data:' . $mime . ';base64,' . $rawB64;
            $messages[] = [
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $text],
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUrl]],
                ],
            ];
            $firstUser = false;
            continue;
        }
        $messages[] = ['role' => $role, 'content' => $text];
        if ($role === 'user') {
            $firstUser = false;
        }
    }

    $payload = [
        'model' => $model,
        'temperature' => 0,
        'max_tokens' => 2048,
        'response_format' => ['type' => 'json_object'],
        'messages' => $messages,
    ];

    $res = improgyp_calc_openai_request_json($apiKey, $payload, false, $baseUrl);
    if (empty($res['ok'])) {
        return $res;
    }
    $parsed = $res['parsed'] ?? null;
    if (!is_array($parsed)) {
        return ['ok' => false, 'error' => 'El proveedor no devolvió JSON de chat.', 'attempts' => $res['attempts'] ?? 1];
    }
    return [
        'ok' => true,
        'parsed' => improgyp_calc_chat_normalizar_respuesta($parsed),
        'raw' => $res['raw'] ?? '',
        'attempts' => $res['attempts'] ?? 1,
    ];
}

/**
 * Cliente OpenAI-compatible (OpenAI oficial o DashScope/Qwen).
 *
 * @return array{ok:bool,error?:string,lectura?:array,parsed?:array,raw?:string,attempts?:int,http?:int}
 */
function improgyp_calc_openai_request_json(
    string $apiKey,
    array $payload,
    bool $asLectura,
    string $baseUrl = ''
): array {
    $base = rtrim($baseUrl !== '' ? $baseUrl : 'https://api.openai.com/v1', '/');
    $url = $base . '/chat/completions';
    $label = (stripos($base, 'dashscope') !== false || stripos($base, 'qwen') !== false)
        ? 'Qwen'
        : 'OpenAI';

    $payloadJson = json_encode($payload);
    $maxAttempts = 3;
    $backoffSeconds = [1, 2];
    $response = false;
    $http = 0;
    $err = '';
    $attemptsUsed = 0;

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
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
            ],
            CURLOPT_POSTFIELDS => $payloadJson,
            CURLOPT_TIMEOUT => 150,
        ]);
        $response = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string) curl_error($ch);
        curl_close($ch);
        improgyp_calc_llm_budget_consume(1);

        $retryable = ($response === false || $http === 429 || $http === 500 || $http === 503);
        if (!$retryable || $attempt >= $maxAttempts) {
            break;
        }
        usleep((int) (($backoffSeconds[$attempt - 1] ?? 2) * 1000000));
    }

    if ($response === false) {
        return [
            'ok' => false,
            'error' => 'Error de red ' . $label . ': ' . ($err ?: 'sin detalle'),
            'attempts' => $attemptsUsed,
        ];
    }

    $json = json_decode($response, true);
    if (!is_array($json)) {
        $json = [];
    }

    if ($http >= 400) {
        $apiMsg = (string) ($json['error']['message'] ?? ($json['message'] ?? ''));
        $msg = $label . ' HTTP ' . $http;
        if ($http === 429) {
            $msg = 'Cuota ' . $label . ' (429). Espera e intenta de nuevo.';
        }
        if ($apiMsg !== '') {
            $msg .= ' ' . mb_substr($apiMsg, 0, 220);
        }
        return ['ok' => false, 'error' => $msg, 'http' => $http, 'attempts' => $attemptsUsed];
    }

    $rawText = trim((string) ($json['choices'][0]['message']['content'] ?? ''));
    // Algunos modelos (Qwen) pueden devolver content como array de partes
    if ($rawText === '' && isset($json['choices'][0]['message']['content']) && is_array($json['choices'][0]['message']['content'])) {
        foreach ($json['choices'][0]['message']['content'] as $part) {
            if (is_string($part)) {
                $rawText .= $part;
            } elseif (is_array($part) && !empty($part['text'])) {
                $rawText .= (string) $part['text'];
            }
        }
        $rawText = trim($rawText);
    }
    if ($rawText === '') {
        return ['ok' => false, 'error' => $label . ' no devolvió texto.', 'attempts' => $attemptsUsed];
    }

    $parsed = improgyp_calc_extract_json_object($rawText);
    if (!is_array($parsed)) {
        return [
            'ok' => false,
            'error' => 'Respuesta ' . $label . ' no es JSON válido.',
            'raw' => mb_substr($rawText, 0, 400),
            'attempts' => $attemptsUsed,
        ];
    }

    if ($asLectura) {
        return [
            'ok' => true,
            'lectura' => $parsed,
            'attempts' => $attemptsUsed,
        ];
    }

    return [
        'ok' => true,
        'parsed' => $parsed,
        'raw' => $rawText,
        'attempts' => $attemptsUsed,
    ];
}
