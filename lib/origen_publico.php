<?php
/**
 * Orígenes del escaparate estático.
 * api y asset vacíos = mismo servidor (Hostinger o MAMP).
 * paginas = dominio de Cloudflare Pages, para CORS. Vacío = no se envía CORS.
 */
if (!function_exists('improgyp_marca_edge')) {
    function improgyp_marca_edge(): string
    {
        return 'improgyp-edge';
    }
}

if (!function_exists('improgyp_host_es_local')) {
    /** MAMP: la tienda se ve aquí. En el hosting, index.php redirige al dominio público. */
    function improgyp_host_es_local(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $host = explode(':', $host, 2)[0];
        return $host === 'localhost' || $host === '127.0.0.1';
    }
}

if (!function_exists('improgyp_peticion_desde_edge')) {
    /** La petición la hace el worker de Cloudflare, no un visitante en Hostinger. */
    function improgyp_peticion_desde_edge(): bool
    {
        $marca = (string) ($_SERVER['HTTP_X_IMPROGYP_EDGE'] ?? '');
        return $marca !== '' && hash_equals(improgyp_marca_edge(), $marca);
    }
}

if (!function_exists('improgyp_preparar_vista_edge')) {
    /**
     * La página se arma en Hostinger y se ve en el dominio público.
     * $scriptPublico es /index.php o /productos.php.
     */
    function improgyp_preparar_vista_edge(string $scriptPublico): void
    {
        if (!improgyp_peticion_desde_edge()) {
            return;
        }
        header('X-Improgyp-Render: edge');
        $paginas = improgyp_origen_publico()['paginas'];
        $partes = parse_url($paginas !== '' ? $paginas : 'https://localhost');
        $host = (string) ($partes['host'] ?? '');
        if ($host !== '') {
            $_SERVER['HTTP_HOST'] = $host;
            $_SERVER['HTTPS'] = 'on';
            $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
            $_SERVER['SCRIPT_NAME'] = $scriptPublico;
            $_SERVER['PHP_SELF'] = $scriptPublico;
        }
        $uri = (string) ($_SERVER['HTTP_X_IMPROGYP_URI'] ?? '');
        if ($uri !== '' && str_starts_with($uri, '/') && !str_contains($uri, '..') && !preg_match('#https?://#i', $uri)) {
            $_SERVER['REQUEST_URI'] = $uri;
        }
    }
}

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
    /** Reescribe rutas del PHP (panel, B2B, calculadoraprovind, blog, APIs). /calculadora/ legacy va al worker. */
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
        foreach (['b2b', 'calculadoraprovind', 'blog.php', 'dashboard.php', 'api_'] as $prefix) {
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
