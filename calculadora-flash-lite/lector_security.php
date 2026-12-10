<?php
/**
 * CSRF + rate limit (sesión + IP + tope diario LLM) para el lector de planos.
 * Usado por api_csrf.php, api_lector_plano.php y api_lector_chat.php.
 */

/**
 * DEMO A/B: límites holgados / de facto desactivados para probar modelos (Estándar y Avanzado).
 * (La calculadora de producción en /calculadora/ mantiene sus cupos propios.)
 */

/** Lecturas de plano por IP — demo sin freno práctico */
const IMPROGYP_CALC_LECTURA_PER_MIN = 9999;
const IMPROGYP_CALC_LECTURA_PER_HOUR = 9999;
const IMPROGYP_CALC_LECTURA_PER_DAY = 9999;

/** Mensajes/arranques de chat por IP */
const IMPROGYP_CALC_CHAT_PER_MIN = 9999;
const IMPROGYP_CALC_CHAT_PER_HOUR = 9999;
const IMPROGYP_CALC_CHAT_PER_DAY = 9999;

/** Tope global de llamadas LLM / día (demo A/B) */
const IMPROGYP_CALC_LLM_RPD_MAX = 9999;

/** Tamaño máx. base64 crudo: plano ~6 MB, chat en sesión ~3 MB */
const IMPROGYP_CALC_IMG_PLANO_B64_MAX = 6 * 1024 * 1024;
const IMPROGYP_CALC_IMG_CHAT_B64_MAX = 3 * 1024 * 1024;

function improgyp_calc_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $fwd = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $fwd === 'https';
}

function improgyp_calc_lector_boot_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    // Sesión propia (no colisiona con el resto del sitio).
    session_name('IMPROGYP_CALC_CHAT');
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => improgyp_calc_is_https(),
        'cookie_samesite' => 'Lax',
        'use_only_cookies' => 1,
    ]);
}

function improgyp_calc_lector_csrf_token(): string
{
    improgyp_calc_lector_boot_session();
    if (empty($_SESSION['calc_csrf']) || !is_string($_SESSION['calc_csrf'])) {
        $_SESSION['calc_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['calc_csrf'];
}

function improgyp_calc_lector_csrf_ok(?string $token): bool
{
    improgyp_calc_lector_boot_session();
    $expected = $_SESSION['calc_csrf'] ?? '';
    if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($expected, $token);
}

function improgyp_calc_client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    // Solo confiar en X-Forwarded-For si el host lo documenta (Hostinger suele reescribir REMOTE_ADDR).
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        return $ip;
    }
    return '0.0.0.0';
}

function improgyp_calc_rate_dir(): string
{
    $dir = __DIR__ . '/_rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    return $dir;
}

/**
 * @param array<int,array{limit:int,window:int,label:string}> $windows
 * @return array{ok:bool,error?:string,retry_after?:int}
 */
function improgyp_calc_rate_hit_file(string $prefix, string $id, array $windows): array
{
    $dir = improgyp_calc_rate_dir();
    $safe = preg_replace('/[^a-f0-9]/i', '', hash('sha256', $prefix . '|' . $id)) ?: 'x';
    $path = $dir . '/' . $prefix . '_' . substr($safe, 0, 40) . '.json';
    $now = time();
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        // Sin disco: no bloquear el producto; la sesión sigue limitando.
        return ['ok' => true];
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return ['ok' => true];
    }
    $raw = stream_get_contents($fp);
    $data = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : [];
    if (!is_array($data)) {
        $data = [];
    }
    $hits = isset($data['hits']) && is_array($data['hits']) ? $data['hits'] : [];
    $hits = array_values(array_filter($hits, static function ($ts) use ($now) {
        return is_int($ts) && ($now - $ts) < 86400;
    }));

    $maxWindow = 0;
    foreach ($windows as $w) {
        $maxWindow = max($maxWindow, (int) $w['window']);
    }
    foreach ($windows as $w) {
        $limit = (int) $w['limit'];
        $window = (int) $w['window'];
        $label = (string) $w['label'];
        $inWin = array_values(array_filter($hits, static function ($ts) use ($now, $window) {
            return ($now - $ts) < $window;
        }));
        if (count($inWin) >= $limit) {
            $oldest = min($inWin);
            $retry = max(1, $window - ($now - $oldest));
            flock($fp, LOCK_UN);
            fclose($fp);
            return [
                'ok' => false,
                'error' => $label . ' Espera ' . $retry . ' s.',
                'retry_after' => $retry,
            ];
        }
    }

    $hits[] = $now;
    $hits = array_values(array_filter($hits, static function ($ts) use ($now, $maxWindow) {
        return ($now - $ts) < max($maxWindow, 86400);
    }));
    $payload = json_encode(['hits' => $hits], JSON_UNESCAPED_UNICODE);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $payload !== false ? $payload : '{"hits":[]}');
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return ['ok' => true];
}

/**
 * Rate limit por sesión (sliding window).
 *
 * @return array{ok:bool,error?:string,retry_after?:int}
 */
function improgyp_calc_session_rate_limit(string $sessionKey, int $max, int $windowSec, string $errorPrefix): array
{
    improgyp_calc_lector_boot_session();
    $now = time();
    $hits = $_SESSION[$sessionKey] ?? [];
    if (!is_array($hits)) {
        $hits = [];
    }
    $hits = array_values(array_filter($hits, static function ($ts) use ($now, $windowSec) {
        return is_int($ts) && ($now - $ts) < $windowSec;
    }));
    if (count($hits) >= $max) {
        $oldest = min($hits);
        $retry = max(1, $windowSec - ($now - $oldest));
        return [
            'ok' => false,
            'error' => $errorPrefix . ' Espera ' . $retry . ' s e inténtalo de nuevo.',
            'retry_after' => $retry,
        ];
    }
    $hits[] = $now;
    $_SESSION[$sessionKey] = $hits;
    return ['ok' => true];
}

/**
 * Lecturas: sesión + IP + cupo LLM diario (demo: cupos holgados para todos los presets).
 * $preset se acepta por compatibilidad con la API; no aplica cupo distinto.
 *
 * @return array{ok:bool,error?:string,retry_after?:int}
 */
function improgyp_calc_lector_rate_limit(
    int $max = IMPROGYP_CALC_LECTURA_PER_MIN,
    int $windowSec = 60,
    ?string $preset = null
): array {
    unset($preset);
    $sess = improgyp_calc_session_rate_limit(
        'calc_demo_lector_hits',
        $max > 0 ? $max : IMPROGYP_CALC_LECTURA_PER_MIN,
        $windowSec > 0 ? $windowSec : 60,
        'Demasiadas lecturas.'
    );
    if (empty($sess['ok'])) {
        return $sess;
    }

    $ip = improgyp_calc_client_ip();
    $ipHit = improgyp_calc_rate_hit_file('lectura', $ip, [
        [
            'limit' => IMPROGYP_CALC_LECTURA_PER_MIN,
            'window' => 60,
            'label' => 'Demasiadas lecturas por minuto.',
        ],
        [
            'limit' => IMPROGYP_CALC_LECTURA_PER_HOUR,
            'window' => 3600,
            'label' => 'Demasiadas lecturas por hora.',
        ],
        [
            'limit' => IMPROGYP_CALC_LECTURA_PER_DAY,
            'window' => 86400,
            'label' => 'Límite diario de lecturas para esta red.',
        ],
    ]);
    if (empty($ipHit['ok'])) {
        return $ipHit;
    }

    return improgyp_calc_llm_budget_ensure(1);
}

/**
 * Chat: sesión + IP + cupo LLM.
 *
 * @return array{ok:bool,error?:string,retry_after?:int}
 */
function improgyp_calc_chat_rate_limit_guard(int $max = IMPROGYP_CALC_CHAT_PER_MIN, int $windowSec = 60): array
{
    $sess = improgyp_calc_session_rate_limit(
        'calc_chat_hits',
        $max > 0 ? $max : IMPROGYP_CALC_CHAT_PER_MIN,
        $windowSec > 0 ? $windowSec : 60,
        'Demasiados mensajes.'
    );
    if (empty($sess['ok'])) {
        return $sess;
    }

    $ip = improgyp_calc_client_ip();
    $ipHit = improgyp_calc_rate_hit_file('chat', $ip, [
        [
            'limit' => IMPROGYP_CALC_CHAT_PER_MIN,
            'window' => 60,
            'label' => 'Demasiados mensajes por minuto.',
        ],
        [
            'limit' => IMPROGYP_CALC_CHAT_PER_HOUR,
            'window' => 3600,
            'label' => 'Demasiados mensajes por hora.',
        ],
        [
            'limit' => IMPROGYP_CALC_CHAT_PER_DAY,
            'window' => 86400,
            'label' => 'Límite diario de chat para esta red.',
        ],
    ]);
    if (empty($ipHit['ok'])) {
        return $ipHit;
    }

    return improgyp_calc_llm_budget_ensure(1);
}

/**
 * @return array{ok:bool,error?:string,retry_after?:int,remaining?:int}
 */
function improgyp_calc_llm_budget_ensure(int $need = 1): array
{
    $need = max(1, $need);
    $state = improgyp_calc_llm_budget_read();
    $used = (int) ($state['used'] ?? 0);
    $remaining = max(0, IMPROGYP_CALC_LLM_RPD_MAX - $used);
    if ($remaining < $need) {
        return [
            'ok' => false,
            'error' => 'Cupo diario del lector agotado. Prueba mañana o usa medidas manuales.',
            'retry_after' => 3600,
            'remaining' => 0,
        ];
    }
    return ['ok' => true, 'remaining' => $remaining];
}

/**
 * Suma N llamadas reales al LLM (tras cada generateContent / chat completion).
 */
function improgyp_calc_llm_budget_consume(int $n = 1): void
{
    $n = max(1, $n);
    $dir = improgyp_calc_rate_dir();
    $day = gmdate('Y-m-d');
    $path = $dir . '/llm_rpd_' . $day . '.json';
    $fp = @fopen($path, 'c+');
    if ($fp === false) {
        return;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return;
    }
    $raw = stream_get_contents($fp);
    $data = is_string($raw) && $raw !== '' ? (json_decode($raw, true) ?: []) : [];
    if (!is_array($data) || ($data['day'] ?? '') !== $day) {
        $data = ['day' => $day, 'used' => 0];
    }
    $data['used'] = (int) ($data['used'] ?? 0) + $n;
    $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, $payload !== false ? $payload : '{"day":"' . $day . '","used":0}');
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    // Limpieza ligera de contadores de días previos
    foreach (glob($dir . '/llm_rpd_*.json') ?: [] as $old) {
        if (!is_string($old) || basename($old) === basename($path)) {
            continue;
        }
        if (@filemtime($old) !== false && (time() - (int) filemtime($old)) > 3 * 86400) {
            @unlink($old);
        }
    }
}

/**
 * @return array{day?:string,used?:int}
 */
function improgyp_calc_llm_budget_read(): array
{
    $day = gmdate('Y-m-d');
    $path = improgyp_calc_rate_dir() . '/llm_rpd_' . $day . '.json';
    if (!is_file($path)) {
        return ['day' => $day, 'used' => 0];
    }
    $raw = @file_get_contents($path);
    $data = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    if (!is_array($data) || ($data['day'] ?? '') !== $day) {
        return ['day' => $day, 'used' => 0];
    }
    return $data;
}
