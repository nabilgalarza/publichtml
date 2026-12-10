<?php
/**
 * Orígenes del escaparate estático.
 * api y asset vacíos = mismo servidor (Hostinger o MAMP).
 * paginas = dominio de Cloudflare Pages, para CORS. Vacío = no se envía CORS.
 */
if (!function_exists('improgyp_origen_publico')) {
    function improgyp_origen_publico(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $path = dirname(__DIR__) . '/origen_publico.json';
        $data = [];
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $cache = [
            'api' => rtrim((string) ($data['api'] ?? ''), '/'),
            'asset' => rtrim((string) ($data['asset'] ?? ''), '/'),
            'paginas' => rtrim((string) ($data['paginas'] ?? ''), '/'),
        ];
        if (defined('IMPROGYP_STATIC_EXPORT')) {
            $cache['estatico'] = true;
        }
        return $cache;
    }
}

if (!function_exists('improgyp_publico_href')) {
    /** Reescribe solo rutas que siguen en PHP (panel, B2B, calculadora, blog, APIs). */
    function improgyp_publico_href(string $path): string
    {
        $path = trim($path);
        if ($path === '' || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'mailto:') || str_starts_with($path, '#')) {
            return $path;
        }
        $api = improgyp_origen_publico()['api'];
        if ($api === '') {
            return $path;
        }
        $sinQuery = explode('?', $path, 2)[0];
        $sinHash = explode('#', $sinQuery, 2)[0];
        $base = strtolower(ltrim($sinHash, '/'));
        foreach (['b2b', 'calculadora', 'calculadoraprovind', 'blog.php', 'dashboard.php', 'api_'] as $prefix) {
            if ($base === $prefix || str_starts_with($base, $prefix)) {
                return $api . '/' . ltrim($path, '/');
            }
        }
        return $path;
    }
}

if (!function_exists('improgyp_origen_cors')) {
    function improgyp_origen_cors(): void
    {
        $paginas = improgyp_origen_publico()['paginas'];
        if ($paginas === '') {
            return;
        }
        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origin !== $paginas) {
            return;
        }
        header('Access-Control-Allow-Origin: ' . $paginas);
        header('Vary: Origin');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
