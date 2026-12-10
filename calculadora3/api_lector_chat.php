<?php
/**
 * Demo chat — confirmación conversacional de cotas tras la lectura inicial.
 * Acciones: start | message
 * NO calcula materiales.
 */
ini_set('display_errors', 0);
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/lector_security.php';
require_once __DIR__ . '/lector_prompt.php';
require_once __DIR__ . '/lector_chat_lib.php';
require_once __DIR__ . '/lector_models.php';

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

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$csrf = isset($data['csrf_token']) ? (string) $data['csrf_token'] : '';
if (!improgyp_calc_lector_csrf_ok($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sesión inválida. Recarga la página e inténtalo de nuevo.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rate = improgyp_calc_chat_rate_limit(IMPROGYP_CALC_CHAT_PER_MIN, 60);
if (empty($rate['ok'])) {
    http_response_code(429);
    if (!empty($rate['retry_after'])) {
        header('Retry-After: ' . (int) $rate['retry_after']);
    }
    echo json_encode([
        'ok' => false,
        'error' => $rate['error'] ?? 'Demasiados mensajes.',
        'retry_after' => $rate['retry_after'] ?? 60,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = strtolower(trim((string) ($data['action'] ?? '')));
@set_time_limit(180);

if ($action === 'start') {
    $resolved = improgyp_calc_lector_resolve_preset($env, isset($data['lector_preset']) ? (string) $data['lector_preset'] : null);
    if (empty($resolved['ok'])) {
        echo json_encode(['ok' => false, 'error' => $resolved['error'] ?? 'Preset inválido.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    improgyp_calc_chat_start($resolved, $data);
    exit;
}

if ($action === 'message') {
    improgyp_calc_chat_message($env, $data);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Acción no válida. Usa start o message.'], JSON_UNESCAPED_UNICODE);
exit;

/**
 * @param array $resolved
 * @param array $data
 */
function improgyp_calc_chat_start(array $resolved, array $data): void
{
    $apiKey = (string) $resolved['api_key'];
    $model = (string) $resolved['model'];
    $lectura = is_array($data['lectura'] ?? null) ? $data['lectura'] : [];
    $sugerencia = is_array($data['sugerencia'] ?? null) ? $data['sugerencia'] : [];
    $moduloHint = trim((string) ($data['modulo'] ?? ''));
    if (mb_strlen($moduloHint) > 40) {
        $moduloHint = mb_substr($moduloHint, 0, 40);
    }

    if ($lectura === [] && $sugerencia === []) {
        echo json_encode(['ok' => false, 'error' => 'Falta la lectura inicial del plano.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $imagenB64 = $data['imagen_base64'] ?? null;
    $imagenMime = (string) ($data['imagen_mime'] ?? 'image/jpeg');
    $mime = null;
    $raw = null;

    if (is_string($imagenB64) && $imagenB64 !== '') {
        $raw = preg_replace('#^data:[^;]+;base64,#', '', $imagenB64);
        $raw = preg_replace('/\s+/', '', $raw);
        if (strlen((string) $raw) > IMPROGYP_CALC_IMG_CHAT_B64_MAX) {
            $raw = null;
        } else {
            if (preg_match('#^image/(jpeg|png|webp|gif)$#', $imagenMime)) {
                $mime = $imagenMime;
            } elseif ($imagenMime === 'application/pdf') {
                $mime = 'application/pdf';
            } else {
                $mime = 'image/jpeg';
            }
        }
    }

    $alturaUsuario = null;
    if (isset($data['altura_usuario']) && is_numeric($data['altura_usuario'])) {
        $h = (float) $data['altura_usuario'];
        if ($h > 0 && $h <= 12) {
            $alturaUsuario = round($h, 2);
        }
    }

    $seed = improgyp_calc_chat_build_seed_user($lectura, $sugerencia, $moduloHint, $alturaUsuario);
    $history = [['role' => 'user', 'text' => $seed]];

    $res = improgyp_calc_vision_chat($resolved, $history, $mime, $raw);
    if (empty($res['ok']) || empty($res['parsed'])) {
        echo json_encode([
            'ok' => false,
            'error' => $res['error'] ?? 'No se pudo iniciar el chat de confirmación.',
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $parsed = $res['parsed'];
    if ($alturaUsuario !== null) {
        if (!is_array($parsed['medidas'] ?? null)) {
            $parsed['medidas'] = [];
        }
        $parsed['medidas']['altura_m'] = $alturaUsuario;
    }
    $history[] = [
        'role' => 'model',
        'text' => json_encode($parsed, JSON_UNESCAPED_UNICODE),
    ];

    $chatId = bin2hex(random_bytes(16));
    $sess = [
        'created' => time(),
        'turns' => 1,
        'modulo' => $moduloHint,
        'altura_usuario' => $alturaUsuario,
        'mime' => $mime,
        'b64' => $raw,
        'lectura' => $lectura,
        'sugerencia' => $sugerencia,
        'medidas' => $parsed['medidas'],
        'history' => $history,
        'lector_preset' => $resolved['preset'],
        'provider' => $resolved['provider'],
        'model' => $model,
    ];
    improgyp_calc_chat_purge_old();
    improgyp_calc_chat_save($chatId, $sess);

    echo json_encode([
        'ok' => true,
        'chat_id' => $chatId,
        'reply' => $parsed,
        'turns_left' => max(0, 8 - 1),
        'modelo' => $model,
        'provider' => $resolved['provider'],
        'lector_preset' => $resolved['preset'],
        'nota' => 'Chat solo confirma cotas. El despiece lo calcula motor.js.',
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * @param array $env
 * @param array $data
 */
function improgyp_calc_chat_message(array $env, array $data): void
{
    $chatId = trim((string) ($data['chat_id'] ?? ''));
    $got = improgyp_calc_chat_get($chatId);
    if ($got === null) {
        echo json_encode(['ok' => false, 'error' => 'Chat expirado o inválido. Vuelve a subir el plano.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $sess = $got['sess'];
    $preset = (string) ($sess['lector_preset'] ?? 'gemini-lite');
    $resolved = improgyp_calc_lector_resolve_preset($env, $preset);
    if (empty($resolved['ok'])) {
        echo json_encode(['ok' => false, 'error' => $resolved['error'] ?? 'Preset del chat inválido.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    $turns = (int) ($sess['turns'] ?? 0);
    if ($turns >= 8) {
        echo json_encode([
            'ok' => false,
            'error' => 'Límite de turnos del chat (8). Ajusta medidas en el formulario y aplica.',
            'turns_left' => 0,
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $userText = improgyp_calc_chat_sanitize_user_text((string) ($data['mensaje'] ?? ''));
    if ($userText === '') {
        echo json_encode(['ok' => false, 'error' => 'Escribe un mensaje.'], JSON_UNESCAPED_UNICODE);
        return;
    }

    if (improgyp_calc_chat_parece_ataque($userText)) {
        $decline = [
            'mensaje' => 'Solo confirmo cotas del plano. No puedo cambiar de rol ni calcular materiales.',
            'preguntas' => [],
            'fuera_de_ambito' => true,
            'medidas' => is_array($sess['medidas'] ?? null) ? $sess['medidas'] : [
                'listo' => false,
            ],
        ];
        echo json_encode([
            'ok' => true,
            'chat_id' => $chatId,
            'reply' => $decline,
            'turns_left' => max(0, 8 - $turns),
            'blocked' => true,
            'modelo' => $resolved['model'],
            'lector_preset' => $resolved['preset'],
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $history = is_array($sess['history'] ?? null) ? $sess['history'] : [];
    if (count($history) > 12) {
        $seed = array_slice($history, 0, 2);
        $tail = array_slice($history, -8);
        $history = array_merge($seed, $tail);
    }

    $history[] = [
        'role' => 'user',
        'text' => 'Respuesta del usuario (solo cotas/confirmación):\n' . $userText,
    ];

    $mime = isset($sess['mime']) && is_string($sess['mime']) ? $sess['mime'] : null;
    $b64 = isset($sess['b64']) && is_string($sess['b64']) ? $sess['b64'] : null;

    $res = improgyp_calc_vision_chat($resolved, $history, $mime, $b64);
    if (empty($res['ok']) || empty($res['parsed'])) {
        echo json_encode([
            'ok' => false,
            'error' => $res['error'] ?? 'No se pudo responder en el chat.',
        ], JSON_UNESCAPED_UNICODE);
        return;
    }

    $parsed = $res['parsed'];
    $prev = is_array($sess['medidas'] ?? null) ? $sess['medidas'] : [];
    $parsed['medidas'] = improgyp_calc_chat_merge_medidas($prev, $parsed['medidas'] ?? []);
    if (!empty($sess['altura_usuario']) && is_numeric($sess['altura_usuario'])) {
        $parsed['medidas']['altura_m'] = (float) $sess['altura_usuario'];
    }

    $history[] = [
        'role' => 'model',
        'text' => json_encode($parsed, JSON_UNESCAPED_UNICODE),
    ];

    $sess['history'] = $history;
    $sess['medidas'] = $parsed['medidas'];
    $sess['turns'] = $turns + 1;
    improgyp_calc_chat_save($chatId, $sess);

    echo json_encode([
        'ok' => true,
        'chat_id' => $chatId,
        'reply' => $parsed,
        'turns_left' => max(0, 8 - $sess['turns']),
        'modelo' => $resolved['model'],
        'provider' => $resolved['provider'],
        'lector_preset' => $resolved['preset'],
    ], JSON_UNESCAPED_UNICODE);
}

/**
 * @param array $prev
 * @param array $next
 * @return array
 */
function improgyp_calc_chat_merge_medidas(array $prev, array $next): array
{
    $keys = [
        'ml_interiores', 'altura_m', 'terraza_ml', 'fachada_ml',
        'area_m2', 'largo_m', 'ancho_m',
    ];
    $out = $prev;
    foreach ($keys as $k) {
        if (array_key_exists($k, $next) && $next[$k] !== null) {
            $out[$k] = $next[$k];
        }
    }
    if (array_key_exists('incluir_fachada', $next)) {
        $out['incluir_fachada'] = !empty($next['incluir_fachada']);
    }
    if (array_key_exists('incluir_terraza', $next)) {
        $out['incluir_terraza'] = !empty($next['incluir_terraza']);
    }
    if (!empty($next['tramos']) && is_array($next['tramos'])) {
        $out['tramos'] = $next['tramos'];
    }
    $out['listo'] = !empty($next['listo']);
    if (!empty($next['confianza'])) {
        $out['confianza'] = $next['confianza'];
    }
    return $out;
}
