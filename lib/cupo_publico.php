<?php
/**
 * Cupos por IP real (REMOTE_ADDR). No usa X-Forwarded-For.
 */
if (!function_exists('improgyp_ip_cliente')) {
    function improgyp_ip_cliente(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

if (!function_exists('improgyp_cupo_archivo')) {
    function improgyp_cupo_archivo(string $clave): string
    {
        $dir = sys_get_temp_dir() . '/improgyp_cupo';
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        return $dir . '/' . hash('sha256', $clave) . '.json';
    }
}

if (!function_exists('improgyp_cupo_leer')) {
    /** @return list<int> */
    function improgyp_cupo_leer(string $clave): array
    {
        $ruta = improgyp_cupo_archivo($clave);
        if (!is_file($ruta)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($ruta), true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $ts) {
            if (is_int($ts) || (is_string($ts) && ctype_digit($ts))) {
                $out[] = (int) $ts;
            }
        }
        return $out;
    }
}

if (!function_exists('improgyp_cupo_guardar')) {
    /** @param list<int> $marcas */
    function improgyp_cupo_guardar(string $clave, array $marcas): void
    {
        $ruta = improgyp_cupo_archivo($clave);
        $fh = fopen($ruta, 'c+');
        if ($fh === false) {
            return;
        }
        flock($fh, LOCK_EX);
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, json_encode(array_values($marcas)));
        fflush($fh);
        flock($fh, LOCK_UN);
        fclose($fh);
    }
}

if (!function_exists('improgyp_cupo_permite')) {
    /**
     * @return array{ok:bool,retry:int}
     */
    function improgyp_cupo_permite(string $clave, int $porMinuto, int $porDia = 0, bool $anotar = true): array
    {
        $ruta = improgyp_cupo_archivo($clave);
        $fh = fopen($ruta, 'c+');
        if ($fh === false) {
            return ['ok' => true, 'retry' => 0];
        }
        if (!flock($fh, LOCK_EX)) {
            fclose($fh);
            return ['ok' => true, 'retry' => 0];
        }

        $data = json_decode((string) stream_get_contents($fh), true);
        $ahora = time();
        $marcas = [];
        if (is_array($data)) {
            foreach ($data as $ts) {
                if ((is_int($ts) || (is_string($ts) && ctype_digit((string) $ts))) && ($ahora - (int) $ts) < 86400) {
                    $marcas[] = (int) $ts;
                }
            }
        }

        $enMinuto = 0;
        foreach ($marcas as $ts) {
            if (($ahora - $ts) < 60) {
                $enMinuto++;
            }
        }
        if ($enMinuto >= $porMinuto || ($porDia > 0 && count($marcas) >= $porDia)) {
            flock($fh, LOCK_UN);
            fclose($fh);
            return ['ok' => false, 'retry' => $enMinuto >= $porMinuto ? 60 : 3600];
        }
        if ($anotar) {
            $marcas[] = $ahora;
            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, json_encode(array_values($marcas)));
            fflush($fh);
        }
        flock($fh, LOCK_UN);
        fclose($fh);
        return ['ok' => true, 'retry' => 0];
    }
}

if (!function_exists('improgyp_login_bloqueado')) {
    /** @return array{bloqueado:bool,espera:int} */
    function improgyp_login_bloqueado(string $ip, int $max = 5, int $ventana = 300): array
    {
        $ahora = time();
        $marcas = array_values(array_filter(
            improgyp_cupo_leer('login:' . $ip),
            static fn (int $ts): bool => ($ahora - $ts) < $ventana
        ));
        if (count($marcas) < $max) {
            return ['bloqueado' => false, 'espera' => 0];
        }
        $espera = $ventana - ($ahora - min($marcas));
        return ['bloqueado' => true, 'espera' => max(1, $espera)];
    }
}

if (!function_exists('improgyp_login_fallo')) {
    function improgyp_login_fallo(string $ip, int $ventana = 300): void
    {
        $ahora = time();
        $marcas = array_values(array_filter(
            improgyp_cupo_leer('login:' . $ip),
            static fn (int $ts): bool => ($ahora - $ts) < $ventana
        ));
        $marcas[] = $ahora;
        improgyp_cupo_guardar('login:' . $ip, $marcas);
    }
}

if (!function_exists('improgyp_login_ok')) {
    function improgyp_login_ok(string $ip): void
    {
        $ruta = improgyp_cupo_archivo('login:' . $ip);
        if (is_file($ruta)) {
            unlink($ruta);
        }
    }
}
