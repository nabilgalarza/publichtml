<?php
/**
 * Portada y tienda estáticas. El PHP del panel no se toca.
 */
if (!defined('IMPROGYP_ROOT')) {
    define('IMPROGYP_ROOT', dirname(__DIR__));
}
require_once IMPROGYP_ROOT . '/lib/origen_publico.php';

if (!function_exists('improgyp_estatico_reescribir')) {
    function improgyp_estatico_reescribir(string $html): string
    {
        $html = preg_replace('#href=(["\'])index\.php#', 'href=$1index.html', $html) ?? $html;
        $html = preg_replace('#href=(["\'])productos\.php#', 'href=$1productos.html', $html) ?? $html;
        $origen = improgyp_origen_publico();
        $asset = $origen['asset'];
        $portada = $origen['paginas'] !== '' ? $origen['paginas'] : $asset;
        $prefijos = [
            'img_seo/' => $portada,
            'img_catalogo/' => $asset,
            'ads_media/' => $portada,
            'uploads/' => $asset,
            'logos_bancos/' => $asset,
        ];
        foreach ($prefijos as $dir => $base) {
            if ($base === '') {
                continue;
            }
            $html = str_replace('="' . $dir, '="' . $base . '/' . $dir, $html);
            $html = str_replace("='" . $dir, "='" . $base . '/' . $dir, $html);
        }
        return $html;
    }
}

if (!function_exists('improgyp_estatico_render')) {
    function improgyp_estatico_render(string $phpFile, string $requestUri): string
    {
        $prev = [
            'HTTPS' => $_SERVER['HTTPS'] ?? null,
            'HTTP_HOST' => $_SERVER['HTTP_HOST'] ?? null,
            'HTTP_X_FORWARDED_PROTO' => $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null,
            'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? null,
            'SCRIPT_NAME' => $_SERVER['SCRIPT_NAME'] ?? null,
            'PHP_SELF' => $_SERVER['PHP_SELF'] ?? null,
        ];
        $partes = parse_url(improgyp_origen_publico()['paginas'] !== '' ? improgyp_origen_publico()['paginas'] : 'http://localhost');
        $scheme = ($partes['scheme'] ?? 'http') === 'https' ? 'https' : 'http';
        $host = $partes['host'] ?? 'localhost';
        if (!empty($partes['port'])) {
            $host .= ':' . $partes['port'];
        }
        $_SERVER['HTTPS'] = $scheme === 'https' ? 'on' : 'off';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = $scheme;
        $_SERVER['HTTP_HOST'] = $host;
        $_SERVER['REQUEST_URI'] = $requestUri;
        $_SERVER['SCRIPT_NAME'] = $phpFile;
        $_SERVER['PHP_SELF'] = $phpFile;

        $GLOBALS['improgyp_omnibar_styles'] = false;
        $GLOBALS['improgyp_ai_bubble'] = false;
        ob_start();
        include IMPROGYP_ROOT . '/' . ltrim($phpFile, '/');
        $html = ob_get_clean();
        foreach ($prev as $key => $value) {
            if ($value === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $value;
            }
        }
        if (!is_string($html) || !str_contains($html, 'id="main-nav"')) {
            return '';
        }
        return improgyp_estatico_reescribir($html);
    }
}

if (!function_exists('improgyp_exportar_html_estatico')) {
    /** @return array{ok:bool,archivos:list<string>,error:string} */
    function improgyp_exportar_html_estatico(): array
    {
        if (!defined('IMPROGYP_STATIC_EXPORT')) {
            define('IMPROGYP_STATIC_EXPORT', true);
        }
        $php = PHP_BINARY ?: 'php';
        $script = IMPROGYP_ROOT . '/scripts/exportar_tienda_estatica.php';
        $paginas = ['index' => 'index.html', 'productos' => 'productos.html'];
        $escritos = [];
        foreach ($paginas as $nombre => $destName) {
            $out = [];
            $code = 0;
            exec(escapeshellarg($php) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($nombre) . ' 2>&1', $out, $code);
            $dest = IMPROGYP_ROOT . '/' . $destName;
            if ($code !== 0 || !is_file($dest)) {
                $motivo = trim(implode("\n", array_slice($out, -6)));
                return ['ok' => false, 'archivos' => $escritos, 'error' => $motivo !== '' ? $motivo : 'No se pudo renderizar ' . $nombre];
            }
            $escritos[] = $dest;
        }
        return ['ok' => true, 'archivos' => $escritos, 'error' => ''];
    }
}

if (!function_exists('improgyp_publicar_pages_preparar')) {
    function improgyp_publicar_pages_preparar(): string
    {
        $dest = IMPROGYP_ROOT . '/pages_public';
        if (!is_dir($dest) && !mkdir($dest, 0755, true) && !is_dir($dest)) {
            return '';
        }
        $copiarArchivo = static function (string $rel) use ($dest): void {
            $src = IMPROGYP_ROOT . '/' . $rel;
            if (!is_file($src)) {
                return;
            }
            $target = $dest . '/' . $rel;
            $dir = dirname($target);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            copy($src, $target);
        };
        foreach ([
            'index.html', 'productos.html', 'catalogo.json', 'catalogo_ia.json', 'ads.json',
            'textos_tienda.json', 'locales.json', 'seo.json', 'estado_tienda.json',
            'config_checkout.json', 'config_landing.json', 'config_header.json', 'origen_publico.json',
            'manifest.json', 'favicon-app.png', 'logo-oscuro.png', 'logo-claro.png',
        ] as $rel) {
            $copiarArchivo($rel);
        }
        foreach (['js', 'css'] as $dir) {
            $base = IMPROGYP_ROOT . '/' . $dir;
            if (!is_dir($base)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $rel = substr($file->getPathname(), strlen(IMPROGYP_ROOT) + 1);
                $copiarArchivo($rel);
            }
        }
        foreach (['ads_media', 'logos_marcas', 'img_seo'] as $assetDir) {
            $abs = IMPROGYP_ROOT . '/' . $assetDir;
            if (!is_dir($abs)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $rel = substr($file->getPathname(), strlen(IMPROGYP_ROOT) + 1);
                $copiarArchivo($rel);
            }
        }
        return $dest;
    }
}

if (!function_exists('improgyp_publicar_pages')) {
    /** @return array{ok:bool,motivo:string} */
    function improgyp_publicar_pages(): array
    {
        if (!function_exists('exec')) {
            return ['ok' => false, 'motivo' => 'Este hosting no permite lanzar el deploy (exec desactivado).'];
        }
        $dir = improgyp_publicar_pages_preparar();
        if ($dir === '') {
            return ['ok' => false, 'motivo' => 'No se pudo armar pages_public'];
        }
        $origen = improgyp_origen_publico();
        if ($origen['api'] === '' || $origen['asset'] === '' || $origen['paginas'] === '') {
            return ['ok' => false, 'motivo' => 'origen_publico.json sigue vacío: no se envía a Cloudflare'];
        }
        $env = improgyp_estatico_leer_env();
        $token = $env['CLOUDFLARE_API_TOKEN'] ?? '';
        $account = $env['CLOUDFLARE_ACCOUNT_ID'] ?? '';
        $nodeHome = '/tmp/improgyp-node/node-v22.21.0-darwin-arm64/bin';
        $path = getenv('PATH') ?: '/usr/bin:/bin';
        if (is_dir($nodeHome)) {
            $path = $nodeHome . ':' . $path;
        }
        $oldToken = getenv('CLOUDFLARE_API_TOKEN');
        $oldAccount = getenv('CLOUDFLARE_ACCOUNT_ID');
        $oldPath = getenv('PATH');
        if ($token !== '') {
            putenv('CLOUDFLARE_API_TOKEN=' . $token);
        }
        if ($account !== '') {
            putenv('CLOUDFLARE_ACCOUNT_ID=' . $account);
        }
        putenv('PATH=' . $path);
        $cmd = 'cd ' . escapeshellarg(IMPROGYP_ROOT . '/cloudflare') . ' && npx --yes wrangler@4 deploy';
        exec($cmd . ' 2>&1', $out, $code);
        if ($oldToken === false) {
            putenv('CLOUDFLARE_API_TOKEN');
        } else {
            putenv('CLOUDFLARE_API_TOKEN=' . $oldToken);
        }
        if ($oldAccount === false) {
            putenv('CLOUDFLARE_ACCOUNT_ID');
        } else {
            putenv('CLOUDFLARE_ACCOUNT_ID=' . $oldAccount);
        }
        putenv('PATH=' . ($oldPath === false ? '' : $oldPath));
        if ($code !== 0) {
            $motivo = trim(implode("\n", array_slice($out, -8)));
            if ($motivo === '') {
                $motivo = 'No se pudo publicar en Cloudflare';
            }
            return ['ok' => false, 'motivo' => $motivo];
        }
        return ['ok' => true, 'motivo' => 'Publicado en Cloudflare'];
    }
}

if (!function_exists('improgyp_estatico_leer_env')) {
    function improgyp_estatico_leer_env(): array
    {
        $env = [];
        $ruta = IMPROGYP_ROOT . '/.env';
        if (!is_file($ruta)) {
            return $env;
        }
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || !str_contains($linea, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $linea, 2);
            $env[trim($k)] = trim($v);
        }
        return $env;
    }
}

if (!function_exists('improgyp_invalidar_cache_ranking_landing')) {
    function improgyp_invalidar_cache_ranking_landing(): void
    {
        $path = IMPROGYP_ROOT . '/cache_ranking.json';
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

if (!function_exists('improgyp_publicar_escaparate_sync')) {
    /** @return array{ok:bool,motivo:string} */
    function improgyp_publicar_escaparate_sync(bool $refrescar_ranking = false): array
    {
        if ($refrescar_ranking) {
            improgyp_invalidar_cache_ranking_landing();
        }
        if (!defined('IMPROGYP_STATIC_EXPORT')) {
            define('IMPROGYP_STATIC_EXPORT', true);
        }
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $html = improgyp_exportar_html_estatico();
        if (empty($html['ok'])) {
            return ['ok' => false, 'motivo' => $html['error'] !== '' ? $html['error'] : 'No se pudo generar index/productos'];
        }

        return improgyp_publicar_pages();
    }
}

if (!function_exists('improgyp_escaparate_flash_guardar')) {
    function improgyp_escaparate_flash_guardar(array $pub): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION['improgyp_pub_escaparate'] = [
            'ok' => !empty($pub['ok']),
            'motivo' => (string) ($pub['motivo'] ?? ''),
        ];
    }
}

if (!function_exists('improgyp_redir_tras_publicacion_escaparate')) {
    function improgyp_redir_tras_publicacion_escaparate(string $location, bool $refrescar_ranking = false): void
    {
        require_once IMPROGYP_ROOT . '/lib/estatico_export.php';
        $pub = improgyp_publicar_escaparate_sync($refrescar_ranking);
        improgyp_escaparate_flash_guardar($pub);
        header('Location: ' . $location);
        exit;
    }
}

if (!function_exists('improgyp_solicitar_publicacion_escaparate')) {
    /** Catálogo u otros: publicación en segundo plano (CSV pesado). Pautas/home usan sync + flash. */
    function improgyp_solicitar_publicacion_escaparate(bool $refrescar_ranking = false): void
    {
        if ($refrescar_ranking) {
            improgyp_invalidar_cache_ranking_landing();
        }
        improgyp_exportar_estatico_en_segundo_plano();
    }
}

if (!function_exists('improgyp_exportar_estatico_en_segundo_plano')) {
    function improgyp_exportar_estatico_en_segundo_plano(): void
    {
        if (defined('IMPROGYP_STATIC_EXPORT') || !function_exists('exec')) {
            return;
        }
        $php = PHP_BINARY ?: 'php';
        $script = IMPROGYP_ROOT . '/scripts/exportar_tienda_estatica.php';
        exec(escapeshellarg($php) . ' ' . escapeshellarg($script) . ' > /dev/null 2>&1 &');
    }
}
