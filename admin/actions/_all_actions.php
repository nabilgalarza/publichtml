<?php
/** Todos los ifs de acciones POST (incluidos por dominio). */
if (PHP_SAPI !== 'cli' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    http_response_code(403);
    exit;
}
if (($_POST['action'] ?? '') === 'actualizar_masivo_csv' && isset($_FILES['archivo_csv'])) {
        require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_helpers.php';
        set_time_limit(300); 
        ini_set('memory_limit', '512M'); 
        
        $upd_count = 0; $new_count = 0; $err_count = 0;
        $img_ok = 0; $img_sin = 0;
        
        if (empty($_POST['bulk_confirm_ids'])) {
            $resumenIds = improgyp_bulk_csv_resumen_ids($_FILES['archivo_csv']['tmp_name']);
            if ($resumenIds['tiene_id'] && $resumenIds['filas_con_id'] >= 5) {
                $_SESSION['bulk_csv_needs_confirm'] = [
                    'filas_con_id' => (int) $resumenIds['filas_con_id'],
                    'filas_datos' => (int) $resumenIds['filas_datos'],
                ];
                header('Location: dashboard.php?view=catalogo&msg=bulk_csv_confirm');
                exit;
            }
        }
        unset($_SESSION['bulk_csv_needs_confirm']);

        $mapeo_imagenes = improgyp_bulk_mapeo_desde_post();
        $img_staged = improgyp_bulk_archivos_staging_count();

        $file = $_FILES['archivo_csv']['tmp_name'];
        require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_maestro.php';
        $csvMeta = improgyp_bulk_csv_read_headers($file);
        if ($csvMeta !== null && improgyp_bulk_csv_is_maestro($csvMeta['idx'])) {
            $stats = improgyp_bulk_csv_import_maestro($pdo, $file, $mapeo_imagenes);
            regenerarJSON($pdo);
            improgyp_bulk_imagen_map_clear();
            $upd_count = (int) ($stats['upd_count'] ?? 0);
            $new_count = (int) ($stats['new_count'] ?? 0);
            $err_count = (int) ($stats['err_count'] ?? 0);
            $img_ok = (int) ($stats['img_ok'] ?? 0);
            $img_sin = (int) ($stats['img_sin'] ?? 0);
            header("Location: dashboard.php?view=catalogo&msg=csv_procesado&upd=$upd_count&new=$new_count&err=$err_count&img_ok=$img_ok&img_sin=$img_sin&img_staged=$img_staged"); exit;
        }

        if (($handle = fopen($file, "r")) !== FALSE) {
            $first_line = fgets($handle);
            $delim = (strpos($first_line, ';') !== false) ? ';' : ',';
            rewind($handle);

            $headers = fgetcsv($handle, 0, $delim);
            if ($headers) {
                require_once IMPROGYP_ROOT . '/lib/bulk_catalogo_maestro.php';
                if (improgyp_bulk_csv_is_maestro(improgyp_bulk_csv_header_index($headers))) {
                    fclose($handle);
                    $stats = improgyp_bulk_csv_import_maestro($pdo, $file, $mapeo_imagenes);
                    regenerarJSON($pdo);
                    improgyp_bulk_imagen_map_clear();
                    $upd_count = (int) ($stats['upd_count'] ?? 0);
                    $new_count = (int) ($stats['new_count'] ?? 0);
                    $err_count = (int) ($stats['err_count'] ?? 0);
                    $img_ok = (int) ($stats['img_ok'] ?? 0);
                    $img_sin = (int) ($stats['img_sin'] ?? 0);
                    header("Location: dashboard.php?view=catalogo&msg=csv_procesado&upd=$upd_count&new=$new_count&err=$err_count&img_ok=$img_ok&img_sin=$img_sin&img_staged=$img_staged");
                    exit;
                }
                $idx = improgyp_bulk_csv_header_index($headers);

                while (($data = fgetcsv($handle, 0, $delim)) !== FALSE) {
                    try {
                        $id = isset($idx['id']) ? (int)($data[$idx['id']] ?? 0) : 0;
                        $nombre = isset($idx['nombre']) ? trim($data[$idx['nombre']] ?? '') : '';
                        $codigo = isset($idx['codigo']) ? trim($data[$idx['codigo']] ?? '') : (isset($idx['sku']) ? trim($data[$idx['sku']] ?? '') : '');
                        $marca = isset($idx['marca']) ? trim($data[$idx['marca']] ?? '') : '';
                        $cat = isset($idx['categoria']) ? trim($data[$idx['categoria']] ?? '') : (isset($idx['categoría']) ? trim($data[$idx['categoría']] ?? '') : '');
                        
                        $pres = '';
                        $rawP = '';
                        if (isset($idx['unidad_precios'])) {
                            $rawP = trim($data[$idx['unidad_precios']] ?? '');
                        } else {
                            $rawP = isset($idx['presentaciones_raw']) ? trim($data[$idx['presentaciones_raw']] ?? '') : (isset($idx['presentaciones_precios']) ? trim($data[$idx['presentaciones_precios']] ?? '') : (isset($idx['presentaciones']) ? trim($data[$idx['presentaciones']] ?? '') : ''));
                        }

                        if (!empty($rawP)) {
                            // NORMALIZACIÓN: Precio: 45 -> Presentación Única: 45
                            if (stripos($rawP, 'Precio:') === 0) {
                                $rawP = "Presentación Única: " . trim(str_ireplace('Precio:', '', $rawP));
                            }
                            
                            // LIMPIEZA DE MONEDA ($): Extraer solo números y puntos
                            $lines = explode("\n", $rawP);
                            foreach ($lines as &$line) {
                                if (strpos($line, ':') !== false) {
                                    list($opt, $pr) = explode(':', $line, 2);
                                    $pr_limpio = preg_replace('/[^\d.]/', '', $pr);
                                    $line = trim($opt) . ": " . $pr_limpio;
                                }
                            }
                            $pres = implode("\n", $lines);
                        }

                        $desc_base = isset($idx['descripcion_larga']) ? trim($data[$idx['descripcion_larga']] ?? '') : (isset($idx['desc_larga']) ? trim($data[$idx['desc_larga']] ?? '') : (isset($idx['descripcion']) ? trim($data[$idx['descripcion']] ?? '') : ''));
                        $datos_tec = isset($idx['datos_tecnicos']) ? trim($data[$idx['datos_tecnicos']] ?? '') : '';
                        $desc = $desc_base . (!empty($datos_tec) ? "\n\nDATOS TÉCNICOS:\n" . $datos_tec : "");

                        $img_csv = isset($idx['archivo_imagen']) ? trim($data[$idx['archivo_imagen']] ?? '') : (isset($idx['imagen_url']) ? trim($data[$idx['imagen_url']] ?? '') : (isset($idx['imagen']) ? trim($data[$idx['imagen']] ?? '') : ''));

                        $tipoLegacy = isset($idx['tipo']) ? strtolower(trim($data[$idx['tipo']] ?? '')) : '';
                        if ($tipoLegacy !== '' && (strpos($tipoLegacy, 'medida') !== false || strpos($tipoLegacy, 'variante') !== false || strpos($tipoLegacy, 'cabecera') !== false || $tipoLegacy === 'variable')) {
                            continue;
                        }

                        if (empty($nombre)) continue;

                        $img_csv = improgyp_bulk_resolver_imagen_ruta($img_csv, $codigo, $mapeo_imagenes);
                        $tieneImagen = $img_csv !== ''
                            && (strpos($img_csv, 'http') === 0 || strpos($img_csv, 'img_catalogo/') === 0);
                        if ($tieneImagen) {
                            $img_ok++;
                        } elseif ($codigo !== '') {
                            $img_sin++;
                        }

                        // INTELIGENCIA: Si no hay ID, buscar por SKU (Código)
                        if ($id <= 0 && !empty($codigo)) {
                            $stmt_search = $pdo->prepare("SELECT id FROM improgyp_catalogo WHERE codigo = ? LIMIT 1");
                            $stmt_search->execute([$codigo]);
                            $id = (int)$stmt_search->fetchColumn();
                        }

                        if ($id > 0) {
                            // LIMPIEZA: Borrar foto física anterior si se está reemplazando
                            if (!empty($img_csv) && (strpos($img_csv, 'http') === 0 || strpos($img_csv, 'img_catalogo/') === 0)) {
                                $stmt_old = $pdo->prepare("SELECT imagen_url FROM improgyp_catalogo WHERE id = ?");
                                $stmt_old->execute([$id]);
                                $old_img = $stmt_old->fetchColumn();
                                if ($old_img && $old_img !== $img_csv) { borrarFotoFisica($old_img); }
                                
                                $pdo->prepare("UPDATE improgyp_catalogo SET nombre=?, codigo=?, marca=?, categoria=?, presentaciones_raw=?, desc_larga=?, imagen_url=? WHERE id=?")->execute([$nombre, $codigo, $marca, $cat, $pres, $desc, $img_csv, $id]);
                            } else {
                                $pdo->prepare("UPDATE improgyp_catalogo SET nombre=?, codigo=?, marca=?, categoria=?, presentaciones_raw=?, desc_larga=? WHERE id=?")->execute([$nombre, $codigo, $marca, $cat, $pres, $desc, $id]);
                            }
                            $upd_count++;
                        } else {
                            $pdo->prepare("INSERT INTO improgyp_catalogo (nombre, codigo, marca, categoria, presentaciones_raw, desc_larga, imagen_url, publicado) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")->execute([$nombre, $codigo, $marca, $cat, $pres, $desc, $img_csv]);
                            $new_count++;
                        }
                        if (!empty($cat)) { $pdo->prepare("INSERT IGNORE INTO categorias_admin (nombre) VALUES (?)")->execute([$cat]); }
                        if (!empty($marca)) { $pdo->prepare("INSERT IGNORE INTO marcas_admin (nombre) VALUES (?)")->execute([$marca]); }
                    } catch (Exception $e) { $err_count++; }
                }
            }
            fclose($handle);
            regenerarJSON($pdo);
            improgyp_bulk_imagen_map_clear();
            header("Location: dashboard.php?view=catalogo&msg=csv_procesado&upd=$upd_count&new=$new_count&err=$err_count&img_ok=$img_ok&img_sin=$img_sin&img_staged=$img_staged"); exit;
        }
    }


    if ($_POST['action'] === 'limpiar_historial_b2b') {
        $ruc = trim($_POST['ruc_cliente']);
        $pdo->prepare("DELETE FROM b2b_historial_chat WHERE ruc_cliente = ?")->execute([$ruc]);
        header("Location: dashboard.php?view=distribuidores&msg=historial_limpio"); exit;
    }

    if ($_POST['action'] === 'guardar_mantenimiento') {
        $estado = (int)$_POST['estado'];
        $est = improgyp_b2b_estado_load();
        $est['mantenimiento'] = ($estado === 1);
        file_put_contents(improgyp_b2b_estado_path(), json_encode($est, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header("Location: dashboard.php?view=sistema&msg=estado_actualizado"); exit;
    }

    if ($_POST['action'] === 'guardar_mostrar_precios') {
        require_once IMPROGYP_ROOT . '/lib/checkout_helpers.php';
        $cfgPrecios = improgyp_checkout_config();
        $cfgPrecios['mostrar_precios'] = isset($_POST['mostrar_precios']);
        file_put_contents(
            improgyp_checkout_config_path(),
            json_encode($cfgPrecios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
        );
        require_once IMPROGYP_ROOT . '/lib/estatico_export.php';
        improgyp_exportar_estatico_en_segundo_plano();
        header('Location: dashboard.php?view=catalogo&msg=precios');
        exit;
    }

    if ($_POST['action'] === 'guardar_b2b_estado') {
        $est = improgyp_b2b_estado_load();
        $est['b2b_publico_activo'] = isset($_POST['b2b_publico_activo']);
        $est['b2b_pilot_rucs'] = trim((string)($_POST['b2b_pilot_rucs'] ?? ''));
        file_put_contents(improgyp_b2b_estado_path(), json_encode($est, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header("Location: dashboard.php?view=sistema&msg=b2b_estado"); exit;
    }

    if ($_POST['action'] === 'eliminar_impulso_ad') {
        $nombre = $_POST['nombre_producto'];
        $pdo->prepare("DELETE FROM productos_impulsados WHERE nombre_producto = ?")->execute([$nombre]);
        if (is_file(IMPROGYP_ROOT . '/cache_ranking.json')) {
            @unlink(IMPROGYP_ROOT . '/cache_ranking.json');
        }
        header('Location: dashboard.php?view=ads&msg=impulso_eliminado');
        exit;
    }

    // GUARDADO DINÁMICO DE ADS (MULTI-AD SUPPORT)
    if ($_POST['action'] === 'guardar_ad') {
        @set_time_limit(300);
        $ad_data = ['videos' => [], 'banners' => [], 'splits' => []];
        
        // 1. PROCESAR VIDEOS (Discovery Ads)
        if (isset($_POST['video_link'])) {
            foreach ($_POST['video_link'] as $i => $link) {
                $url_actual = $_POST['video_url_actual'][$i] ?? '';
                $activo = isset($_POST['video_activo'][$i]);
                $pos = (int)($_POST['video_pos'][$i] ?? 0);

                if (isset($_FILES['video_archivo']['tmp_name'][$i]) && $_FILES['video_archivo']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $_FILES['video_archivo']['tmp_name'][$i];
                    
                    // Seguridad: Validación de Mime Type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $tmp_name);
                    finfo_close($finfo);
                    $valid_mimes = [
                        'video/mp4' => 'mp4',
                        'video/webm' => 'webm',
                        'video/quicktime' => 'mov',
                        'video/x-matroska' => 'mkv',
                    ];
                    
                    if (isset($valid_mimes[$mime])) {
                        $ext = $valid_mimes[$mime];
                        $nombre_archivo = "v_" . time() . "_" . $i . "." . $ext;
                        if (!is_dir(IMPROGYP_ROOT . '/ads_media')) mkdir(IMPROGYP_ROOT . '/ads_media', 0755, true);
                        
                        if (move_uploaded_file($tmp_name, IMPROGYP_ROOT . '/ads_media/' . $nombre_archivo)) {
                            // Limpieza física del video anterior
                            if (!empty($url_actual)) borrarFotoFisica($url_actual);
                            $url_actual = "ads_media/" . $nombre_archivo;
                        }
                    }
                }
                if (!empty($url_actual)) {
                    $ad_data['videos'][] = [
                        'url'    => $url_actual,
                        'link'   => trim($link),
                        'activo' => $activo,
                        'pos'    => $pos
                    ];
                }
            }
        }

        // 2. SPLITS (rompetráfico individual por posición, como videos)
        if (isset($_POST['split_titulo'])) {
            foreach ($_POST['split_titulo'] as $i => $titulo) {
                if (empty(trim((string) $titulo))) {
                    continue;
                }
                $img_url = $_POST['split_img_actual'][$i] ?? '';
                if (isset($_FILES['split_img']['tmp_name'][$i]) && $_FILES['split_img']['error'][$i] === UPLOAD_ERR_OK) {
                    $tmp_name = $_FILES['split_img']['tmp_name'][$i];
                    $img_gd = @imagecreatefromstring(file_get_contents($tmp_name));
                    if ($img_gd !== false) {
                        if (!is_dir(IMPROGYP_ROOT . '/ads_media')) mkdir(IMPROGYP_ROOT . '/ads_media', 0755, true);
                        $nombre_archivo = "split_" . time() . "_" . $i . ".webp";
                        if (imagewebp($img_gd, IMPROGYP_ROOT . '/ads_media/' . $nombre_archivo, 85)) {
                            if (!empty($img_url)) borrarFotoFisica($img_url);
                            $img_url = "ads_media/" . $nombre_archivo;
                        }
                        imagedestroy($img_gd);
                    }
                }
                $ad_data['splits'][] = [
                    'etiqueta'     => trim($_POST['split_etiqueta'][$i] ?? ''),
                    'titulo'       => trim($titulo),
                    'desc'         => trim($_POST['split_desc'][$i] ?? ''),
                    'extra'        => trim($_POST['split_extra'][$i] ?? ''),
                    'img_url'      => $img_url,
                    'link'         => trim($_POST['split_link'][$i] ?? ''),
                    'activo'       => isset($_POST['split_activo'][$i]),
                    'cada_n_filas' => max(1, min(20, (int) ($_POST['split_cada_n_filas'][$i] ?? 4))),
                ];
            }
        }

        // 3. BANNERS (Respiración — cada N filas)
        if (isset($_POST['banner_titulo'])) {
            foreach ($_POST['banner_titulo'] as $i => $titulo) {
                if (!empty(trim($titulo))) {
                    $estiloRaw = trim((string) ($_POST['banner_estilo'][$i] ?? 'respiracion'));
                    // Glass / Split / Marquee legacy: no guardar aquí
                    if ($estiloRaw === 'glass' || $estiloRaw === 'split' || $estiloRaw === 'marquee') {
                        continue;
                    }
                    $estilosOk = ['respiracion'];
                    $cadaNFilas = (int)($_POST['banner_cada_n_filas'][$i] ?? 4);
                    $cadaNFilas = max(1, min(20, $cadaNFilas));

                    $ad_data['banners'][] = [
                        'estilo'       => in_array($estiloRaw, $estilosOk, true) ? $estiloRaw : 'respiracion',
                        'etiqueta'     => trim($_POST['banner_etiqueta'][$i] ?? ''),
                        'titulo'       => trim($titulo),
                        'desc'         => trim($_POST['banner_desc'][$i] ?? ''),
                        'extra'        => trim($_POST['banner_extra'][$i] ?? ''),
                        'img_url'      => '',
                        'link'         => trim($_POST['banner_link'][$i] ?? ''),
                        'activo'       => isset($_POST['banner_activo'][$i]),
                        'cada_n_filas' => $cadaNFilas
                    ];
                }
            }
        }

        // 4. PAUTA B2B (Mayoristas)
        $ad_data['b2b_activo'] = isset($_POST['b2b_activo']);
        $ad_data['b2b_pos']    = (int)($_POST['b2b_pos'] ?? 25);
        $ad_data['b2b_etiqueta'] = trim($_POST['b2b_etiqueta'] ?? 'MAYORISTAS');
        $ad_data['b2b_btn']      = trim($_POST['b2b_btn'] ?? 'Acceder al Portal');
        $ad_data['b2b_img_url']  = $_POST['b2b_img_url_actual'] ?? '';
        
        if (isset($_FILES['b2b_img']) && $_FILES['b2b_img']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['b2b_img']['tmp_name']; 
            $img_gd = @imagecreatefromstring(file_get_contents($tmp_name));
            if ($img_gd !== false) {
                if (!is_dir(IMPROGYP_ROOT . '/ads_media')) mkdir(IMPROGYP_ROOT . '/ads_media', 0755, true);
                $nombre_archivo = "b2b_bg_" . time() . ".webp"; 
                if (imagewebp($img_gd, IMPROGYP_ROOT . '/ads_media/' . $nombre_archivo, 85)) {
                    // Limpieza física de la imagen B2B anterior
                    if (!empty($ad_data['b2b_img_url'])) borrarFotoFisica($ad_data['b2b_img_url']);
                    $ad_data['b2b_img_url'] = "ads_media/" . $nombre_archivo;
                }
                imagedestroy($img_gd);
            }
        }

        // 5. PAUTA IA (Asistente)
        $ad_data['ia_activo']   = isset($_POST['ia_activo']);
        $ad_data['ia_etiqueta'] = trim($_POST['ia_etiqueta'] ?? 'Asesoría Gratuita');
        $ad_data['ia_titulo']   = trim($_POST['ia_titulo'] ?? '');
        $ad_data['ia_desc']     = trim($_POST['ia_desc'] ?? '');
        $ad_data['ia_btn']      = trim($_POST['ia_btn'] ?? 'Consultar a la IA');

        // PERSISTENCIA
        file_put_contents(IMPROGYP_ROOT . '/ads.json', json_encode($ad_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        header('Location: dashboard.php?view=ads&msg=ad_guardado');
        exit;
    }

    if ($_POST['action'] === 'guardar_seo') {
        $seo_data = []; 
        if (file_exists(IMPROGYP_ROOT . '/seo.json')) { 
            $seo_data = json_decode(file_get_contents(IMPROGYP_ROOT . '/seo.json'), true); 
        }
        $seo_data['titulo'] = trim($_POST['titulo_seo']); 
        $seo_data['descripcion'] = trim($_POST['desc_seo']);
        
        if (isset($_FILES['foto_seo']) && $_FILES['foto_seo']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['foto_seo']['tmp_name']; 
            $img_gd = @imagecreatefromstring(file_get_contents($tmp_name));
            if ($img_gd !== false) {
                if (!is_dir(IMPROGYP_ROOT . '/img_seo')) mkdir(IMPROGYP_ROOT . '/img_seo', 0755, true);
                $nombre_archivo = "cover_" . time() . ".jpg"; 
                $ruta_fisica = IMPROGYP_ROOT . '/img_seo/' . $nombre_archivo;
                imagepalettetotruecolor($img_gd); 
                imagealphablending($img_gd, true); 
                imagejpeg($img_gd, $ruta_fisica, 90); 
                imagedestroy($img_gd);
                $seo_data['imagen_url'] = "img_seo/" . $nombre_archivo;
            }
        }
        file_put_contents(IMPROGYP_ROOT . '/seo.json', json_encode($seo_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        header("Location: dashboard.php?view=seo&msg=seo_guardado"); exit;
    }

    if ($_POST['action'] === 'guardar_megamenu') {
        require_once IMPROGYP_ROOT . '/components/megamenu_config.php';
        $existing = file_exists(IMPROGYP_ROOT . '/config_header.json') ? json_decode(file_get_contents(IMPROGYP_ROOT . '/config_header.json'), true) : [];
        if (!is_array($existing)) $existing = [];
        $raw = json_decode($_POST['megamenu_json'] ?? '[]', true);
        $existing['megamenu'] = improgyp_normalize_megamenu($raw);
        if (isset($_POST['nivel3_json'])) {
            $n3raw = json_decode($_POST['nivel3_json'] ?? '[]', true);
            $existing['nivel3_menu'] = improgyp_normalize_nivel3_menu($n3raw);
        }
        file_put_contents(IMPROGYP_ROOT . '/config_header.json', json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        improgyp_megamenu_refresh_orphan_session();
        header("Location: dashboard.php?view=apariencia&sub=megamenu&msg=guardado"); exit;
    }

    if (
        $_POST['action'] === 'guardar_home_landing'
        || $_POST['action'] === 'guardar_landing'
    ) {
        require_once IMPROGYP_ROOT . '/lib/landing_save.php';
        $applyEncabezados = $_POST['action'] === 'guardar_home_landing';
        $payload = improgyp_landing_build_payload_from_post($_POST, $_FILES, $applyEncabezados);
        improgyp_landing_write_config($payload);
        improgyp_redir_tras_publicacion_escaparate('dashboard.php?view=apariencia&sub=home&msg=home_guardado', true);
    }

    if ($_POST['action'] === 'guardar_secciones_landing') {
        require_once IMPROGYP_ROOT . '/lib/landing_save.php';
        improgyp_landing_save_encabezados_only($_POST);
        improgyp_redir_tras_publicacion_escaparate('dashboard.php?view=apariencia&sub=home&msg=home_guardado', true);
    }

    if ($_POST['action'] === 'guardar_redes_sociales') {
        require_once IMPROGYP_ROOT . '/lib/footer_social_helpers.php';
        $raw = json_decode($_POST['redes_json'] ?? '[]', true);
        improgyp_footer_save_social_config(is_array($raw) ? $raw : []);
        header('Location: dashboard.php?view=apariencia&sub=redes&msg=redes_guardado');
        exit;
    }

    if ($_POST['action'] === 'guardar_apariencia_blog') {
        require_once IMPROGYP_ROOT . '/lib/blog_layout_slots.php';
        $accent = trim($_POST['accent'] ?? '#0e75ae');
        $hex = ltrim($accent, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        $cfg = [
            'layout' => blog_layout_normalize($_POST['layout'] ?? 'editorial'),
            'accent' => $accent,
            'accentRgb' => "$r, $g, $b",
            'font' => in_array($_POST['font'] ?? 'sans', ['sans', 'serif', 'mono'], true) ? $_POST['font'] : 'sans',
            'showDate' => isset($_POST['showDate']),
            'showReadTime' => isset($_POST['showReadTime']),
            'showViews' => isset($_POST['showViews']),
        ];
        file_put_contents(IMPROGYP_ROOT . '/config_blog.json', json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        header('Location: dashboard.php?view=apariencia&sub=blog&msg=blog_guardado'); exit;
    }

    if ($_POST['action'] === 'blog_guardar') {
        require_once IMPROGYP_ROOT . '/lib/blog_helpers.php';
        blog_ensure_table($pdo);
        $id = (int) ($_POST['blog_id'] ?? 0);
        $titulo = trim($_POST['titulo'] ?? '');
        if ($titulo === '') {
            header('Location: dashboard.php?view=blog&msg=error_titulo'); exit;
        }
        $slug = blog_unique_slug($pdo, $titulo, $id);
        $portada = trim($_POST['portada_actual'] ?? 'favicon-app.png?v=5');
        if (!empty($_FILES['portada']['tmp_name']) && is_uploaded_file($_FILES['portada']['tmp_name'])) {
            $tmpPortada = $_FILES['portada']['tmp_name'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimePortada = $finfo ? finfo_file($finfo, $tmpPortada) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            $portadaMimes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];
            if (isset($portadaMimes[$mimePortada]) && @getimagesize($tmpPortada) !== false) {
                $dir = IMPROGYP_ROOT . '/uploads/blog';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $fname = 'blog_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $portadaMimes[$mimePortada];
                if (move_uploaded_file($tmpPortada, $dir . '/' . $fname)) {
                    $portada = 'uploads/blog/' . $fname;
                }
            }
        }
        $data = [
            trim($_POST['categoria'] ?? 'General'),
            trim($_POST['tiempo_lectura'] ?? '5 min'),
            trim($_POST['resumen'] ?? ''),
            $_POST['contenido'] ?? '',
            $portada,
            isset($_POST['borrador']) ? 1 : 0,
        ];
        if ($id > 0) {
            $pdo->prepare(
                'UPDATE improgyp_blog SET titulo=?, slug=?, categoria=?, tiempo_lectura=?, resumen=?, contenido=?, portada=?, borrador=? WHERE id=?'
            )->execute(array_merge([$titulo, $slug], $data, [$id]));
        } else {
            $pdo->prepare(
                'INSERT INTO improgyp_blog (titulo, slug, categoria, tiempo_lectura, resumen, contenido, portada, borrador) VALUES (?,?,?,?,?,?,?,?)'
            )->execute(array_merge([$titulo, $slug], $data));
        }
        header('Location: dashboard.php?view=blog&msg=guardado'); exit;
    }

    if ($_POST['action'] === 'blog_eliminar') {
        $id = (int) ($_POST['blog_id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM improgyp_blog WHERE id = ?')->execute([$id]);
        }
        header('Location: dashboard.php?view=blog&msg=eliminado'); exit;
    }

    if ($_POST['action'] === 'guardar_local') {
        require_once IMPROGYP_ROOT . '/includes/locales_cobertura.php';
        require_once IMPROGYP_ROOT . '/includes/whatsapp_normalize.php';
        require_once IMPROGYP_ROOT . '/lib/locales_imagen.php';
        $locales_path = IMPROGYP_ROOT . '/locales.json';
        $locales = file_exists($locales_path) ? json_decode(file_get_contents($locales_path), true) : [];
        if (!is_array($locales)) {
            $locales = [];
        }

        $id = trim($_POST['id'] ?? '');
        $newId = $id ?: ('loc_' . bin2hex(random_bytes(4)));
        $ciudad = trim($_POST['ciudad']);
        $cobertura = improgyp_merge_cobertura_ciudad(
            improgyp_parse_cobertura_post($_POST['cobertura'] ?? ''),
            $ciudad
        );

        $imagenActual = '';
        if ($id) {
            foreach ($locales as $l) {
                if (($l['id'] ?? '') === $id) {
                    $imagenActual = trim((string) ($l['imagen'] ?? ''));
                    break;
                }
            }
        }
        $quitarImagen = !empty($_POST['quitar_imagen']);
        $imagen = improgyp_local_imagen_guardar(
            $_FILES['imagen'] ?? null,
            $newId,
            $imagenActual ?: trim($_POST['imagen_actual'] ?? ''),
            $quitarImagen
        );

        $nuevo_local = [
            'id' => $newId,
            'nombre' => trim($_POST['nombre']),
            'direccion' => trim($_POST['direccion']),
            'ciudad' => $ciudad,
            'cobertura' => $cobertura,
            'telefono' => trim($_POST['telefono']),
            'email' => trim($_POST['email']),
            'lat' => (float) $_POST['lat'],
            'lng' => (float) $_POST['lng'],
            'whatsapp' => improgyp_normalize_whatsapp(trim($_POST['whatsapp'] ?: '593991754887')),
            'whatsapp_msj' => trim($_POST['whatsapp_msj'] ?? ''),
            'maps' => trim($_POST['maps']),
            'horario' => trim($_POST['horario']),
        ];
        if ($imagen !== '') {
            $nuevo_local['imagen'] = $imagen;
        }

        if ($id) {
            $found = false;
            foreach ($locales as $idx => $l) {
                if (($l['id'] ?? '') === $id) {
                    $locales[$idx] = $nuevo_local;
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $locales[] = $nuevo_local;
            }
        } else {
            $locales[] = $nuevo_local;
        }

        file_put_contents($locales_path, json_encode(array_values($locales), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        header('Location: dashboard.php?view=locales&msg=local_guardado');
        exit;
    }

    if ($_POST['action'] === 'eliminar_local') {
        require_once IMPROGYP_ROOT . '/lib/locales_imagen.php';
        $id = $_POST['id'];
        $locales_path = IMPROGYP_ROOT . '/locales.json';
        $locales = file_exists($locales_path) ? json_decode(file_get_contents($locales_path), true) : [];
        if (!is_array($locales)) {
            $locales = [];
        }
        foreach ($locales as $l) {
            if (($l['id'] ?? '') === $id && !empty($l['imagen'])) {
                improgyp_local_imagen_borrar($l['imagen']);
                break;
            }
        }
        $locales = array_values(array_filter($locales, static function ($l) use ($id) {
            return ($l['id'] ?? '') !== $id;
        }));
        file_put_contents($locales_path, json_encode($locales, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        header('Location: dashboard.php?view=locales&msg=local_eliminado');
        exit;
    }

    if ($_POST['action'] === 'guardar_textos_ia') {
        $textos = [];
        foreach ($_POST['tit_normal'] as $cat => $tit_norm) { 
            $resaltado = $_POST['tit_resaltado'][$cat] ?? ''; 
            $sub = $_POST['subtitulos'][$cat] ?? '';
            $tit_completo = trim($tit_norm) . " <br class='hidden md:block'> <span class='laser-text'>" . trim($resaltado) . "</span>";
            $textos[$cat] = ['tit' => $tit_completo, 'sub' => trim($sub)]; 
        }
        $tit_todos_completo = trim($_POST['tit_todos_normal']) . " <br class='hidden md:block'> <span class='laser-text'>" . trim($_POST['tit_todos_resaltado']) . "</span>";
        $textos['Todos'] = ['tit' => $tit_todos_completo, 'sub' => trim($_POST['sub_todos'])];
        file_put_contents(IMPROGYP_ROOT . '/textos_tienda.json', json_encode($textos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        header("Location: dashboard.php?view=marketing&msg=textos_guardados"); exit;
    }

    if ($_POST['action'] === 'crear_usuario_b2b') {
        if (!improgyp_b2b_admin_puede_gestionar()) {
            header("Location: dashboard.php?view=distribuidores&err=b2b_solo_lectura"); exit;
        }
        $ruc = trim($_POST['ruc']);
        $nombre = trim($_POST['nombre']);
        $pin = trim($_POST['pin'] ?? '');
        $descuento = (float)$_POST['descuento'];
        $telefono = preg_replace('/[^0-9]/', '', $_POST['telefono']);
        $stmtEx = $pdo->prepare("SELECT id, pin FROM usuarios_b2b WHERE ruc = ? LIMIT 1");
        $stmtEx->execute([$ruc]);
        $existente = $stmtEx->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            if ($pin === '') {
                $pdo->prepare("UPDATE usuarios_b2b SET nombre=?, descuento=?, telefono=? WHERE ruc=?")->execute([$nombre, $descuento, $telefono, $ruc]);
            } else {
                $pinHash = improgyp_b2b_hash_pin($pin);
                $pdo->prepare("UPDATE usuarios_b2b SET nombre=?, pin=?, descuento=?, telefono=? WHERE ruc=?")->execute([$nombre, $pinHash, $descuento, $telefono, $ruc]);
            }
        } else {
            if ($pin === '') {
                header("Location: dashboard.php?view=distribuidores&err=pin_requerido"); exit;
            }
            $pinHash = improgyp_b2b_hash_pin($pin);
            $pdo->prepare("INSERT INTO usuarios_b2b (ruc, nombre, pin, descuento, telefono, activo) VALUES (?, ?, ?, ?, ?, 1)")->execute([$ruc, $nombre, $pinHash, $descuento, $telefono]);
            $_SESSION['flash_b2b_pin'] = ['ruc' => $ruc, 'nombre' => $nombre, 'pin' => $pin];
        }
        header("Location: dashboard.php?view=distribuidores&msg=b2b_creado"); exit;
    }

    if ($_POST['action'] === 'toggle_usuario_b2b') {
        if (!improgyp_b2b_admin_puede_gestionar()) {
            header("Location: dashboard.php?view=distribuidores&err=b2b_solo_lectura"); exit;
        }
        $pdo->prepare("UPDATE usuarios_b2b SET activo = ? WHERE id = ?")->execute([(int)$_POST['activo'], (int)$_POST['id_b2b']]);
        header("Location: dashboard.php?view=distribuidores&msg=b2b_estado_usuario"); exit;
    }
    
    if ($_POST['action'] === 'eliminar_usuario_b2b') {
        if (!improgyp_b2b_admin_puede_gestionar()) {
            header("Location: dashboard.php?view=distribuidores&err=b2b_solo_lectura"); exit;
        }
        $pdo->prepare("DELETE FROM usuarios_b2b WHERE id = ?")->execute([(int)$_POST['id_b2b']]); 
        header("Location: dashboard.php?view=distribuidores&msg=b2b_eliminado"); exit; 
    }

    if ($_POST['action'] === 'sync_catalogo_json') {
        require_once IMPROGYP_ROOT . '/lib/sync_catalogo_json_to_db.php';
        $result = improgyp_sync_catalogo_json_to_db($pdo);
        if (!empty($result['ok'])) {
            regenerarJSON($pdo);
            require_once IMPROGYP_ROOT . '/components/megamenu_config.php';
            improgyp_megamenu_refresh_orphan_session();
            $q = http_build_query([
                'view' => 'catalogo',
                'msg' => 'sync_json',
                'ins' => (int) ($result['inserted'] ?? 0),
                'upd' => (int) ($result['updated'] ?? 0),
            ]);
            header('Location: dashboard.php?' . $q);
            exit;
        }
        header('Location: dashboard.php?view=catalogo&err=sync_json&detail=' . rawurlencode($result['message'] ?? 'Error'));
        exit;
    }

    if ($_POST['action'] === 'toggle_publicado') { 
        $pdo->prepare("UPDATE improgyp_catalogo SET publicado = ? WHERE id = ?")->execute([(int)$_POST['estado'], (int)$_POST['id_producto']]); 
        regenerarJSON($pdo); echo "ok"; exit; 
    }
    
    if ($_POST['action'] === 'crear_producto' || $_POST['action'] === 'editar_producto') {
        require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';
        improgyp_catalogo_ensure_schema_variantes($pdo);

        $nombre = trim($_POST['nombre']);
        $codigo = trim($_POST['codigo'] ?? '');
        $marca = trim($_POST['marca'] ?? '');
        $categoria = $_POST['categoria'] ?? '';
        $desc_larga = trim($_POST['desc_larga'] ?? '');
        $url_local = $_POST['imagen_actual'] ?? '';
        $id_editar = isset($_POST['id_producto']) ? (int) $_POST['id_producto'] : 0;
        $tipoProducto = ($_POST['tipo_producto'] ?? 'simple') === 'variable' ? 'variable' : 'simple';

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $sub = improgyp_catalogo_subir_imagen_webp($_FILES['foto'], $nombre);
            if ($sub) {
                $url_local = $sub;
            }
        }

        $imagenesExtra = improgyp_imagenes_extra_decode($_POST['imagenes_extra_actual'] ?? '[]');
        $nuevasExtra = improgyp_catalogo_procesar_galeria_upload($nombre);
        $imagenesExtra = array_merge($imagenesExtra, $nuevasExtra);
        $imagenesExtraJson = improgyp_imagenes_extra_encode($imagenesExtra);

        $pres_final = '';
        if ($tipoProducto === 'simple') {
            $presentaciones = [];
            if (isset($_POST['pres_opcion'])) {
                foreach ($_POST['pres_opcion'] as $i => $opcion) {
                    $precio = $_POST['pres_precio'][$i] ?? '';
                    if (!empty(trim($opcion))) {
                        $presentaciones[] = trim($opcion) . ':' . preg_replace('/[^\d.]/', '', $precio);
                    }
                }
            }
            $pres_final = implode("\n", $presentaciones);
        }

        $slug = null;
        if ($tipoProducto === 'variable') {
            $codigo = null;
            if ($_POST['action'] === 'crear_producto') {
                $slug = improgyp_catalogo_slug_unico($pdo, $nombre, 0);
            } else {
                $stmtSlug = $pdo->prepare('SELECT slug FROM improgyp_catalogo WHERE id = ?');
                $stmtSlug->execute([$id_editar]);
                $slugExistente = trim((string) $stmtSlug->fetchColumn());
                $slug = $slugExistente !== ''
                    ? $slugExistente
                    : improgyp_catalogo_slug_unico($pdo, $nombre, $id_editar);
            }
        }

        try {
            if ($_POST['action'] === 'crear_producto') {
                $pdo->prepare(
                    "INSERT INTO improgyp_catalogo (nombre, codigo, marca, categoria, presentaciones_raw, desc_larga, imagen_url, imagenes_extra, tipo, slug, publicado)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
                )->execute([
                    $nombre,
                    $codigo,
                    $marca,
                    $categoria,
                    $pres_final,
                    $desc_larga,
                    $url_local,
                    $imagenesExtraJson,
                    $tipoProducto,
                    $slug,
                ]);
                $parentId = (int) $pdo->lastInsertId();
            } else {
                if ($id_editar <= 0) {
                    header('Location: dashboard.php?view=catalogo&err=producto');
                    exit;
                }
                if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                    $stmt_old = $pdo->prepare('SELECT imagen_url FROM improgyp_catalogo WHERE id = ?');
                    $stmt_old->execute([$id_editar]);
                    $old_img = $stmt_old->fetchColumn();
                    if ($old_img && $old_img !== $url_local) {
                        borrarFotoFisica($old_img);
                    }
                }
                $pdo->prepare(
                    "UPDATE improgyp_catalogo SET nombre=?, codigo=?, marca=?, categoria=?, presentaciones_raw=?, desc_larga=?, imagen_url=?, imagenes_extra=?, tipo=?, slug=? WHERE id=?"
                )->execute([
                    $nombre,
                    $codigo,
                    $marca,
                    $categoria,
                    $pres_final,
                    $desc_larga,
                    $url_local,
                    $imagenesExtraJson,
                    $tipoProducto,
                    $slug,
                    $id_editar,
                ]);
                $parentId = $id_editar;
            }

            if ($tipoProducto === 'variable') {
                $resVar = improgyp_catalogo_guardar_variantes_post(
                    $pdo,
                    $parentId,
                    $_POST['action'] === 'editar_producto'
                );
                if (!$resVar['ok']) {
                    if ($_POST['action'] === 'crear_producto') {
                        $pdo->prepare('DELETE FROM improgyp_catalogo WHERE id = ?')->execute([$parentId]);
                    }
                    header('Location: dashboard.php?view=catalogo&err=variantes&detail=' . rawurlencode($resVar['error'] ?? 'Error'));
                    exit;
                }
            } elseif ($_POST['action'] === 'editar_producto' && $id_editar > 0) {
                $pdo->prepare('DELETE FROM improgyp_catalogo_variantes WHERE parent_id = ?')->execute([$id_editar]);
            }
        } catch (Exception $e) {
            header('Location: dashboard.php?view=catalogo&err=producto&detail=' . rawurlencode('No se pudo guardar'));
            exit;
        }

        if (!empty($categoria)) {
            $pdo->prepare('INSERT IGNORE INTO categorias_admin (nombre) VALUES (?)')->execute([$categoria]);
        }
        if (!empty($marca)) {
            $pdo->prepare('INSERT IGNORE INTO marcas_admin (nombre) VALUES (?)')->execute([$marca]);
        }
        regenerarJSON($pdo);
        header('Location: dashboard.php?view=catalogo&msg=guardado');
        exit;
    }

    if ($_POST['action'] === 'crear_categoria') {
        $nombre = trim($_POST['nombre_categoria']);
        if (!empty($nombre)) {
            $pdo->prepare("INSERT IGNORE INTO categorias_admin (nombre) VALUES (?)")->execute([$nombre]);
        }
        header("Location: dashboard.php?view=" . $vista . "&msg=categoria_creada"); exit;
    }

    if ($_POST['action'] === 'eliminar_categoria') {
        $id_cat = (int)$_POST['id_categoria'];
        $pdo->prepare("DELETE FROM categorias_admin WHERE id = ?")->execute([$id_cat]);
        header("Location: dashboard.php?view=" . $vista . "&msg=categoria_eliminada"); exit;
    }
    
    if ($_POST['action'] === 'eliminar_producto') { 
        $id_del = (int)$_POST['id_producto'];
        $stmt_img = $pdo->prepare("SELECT imagen_url FROM improgyp_catalogo WHERE id = ?");
        $stmt_img->execute([$id_del]);
        borrarFotoFisica($stmt_img->fetchColumn());
        
        $pdo->prepare("DELETE FROM improgyp_catalogo WHERE id = ?")->execute([$id_del]); 
        regenerarJSON($pdo); 
        header("Location: dashboard.php?view=catalogo&msg=eliminado"); exit; 
    }

    if ($_POST['action'] === 'eliminar_masivo') {
        $ids = $_POST['ids_productos'] ?? [];
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            
            // Limpieza de fotos físicas en lote
            $stmt_imgs = $pdo->prepare("SELECT imagen_url FROM improgyp_catalogo WHERE id IN ($placeholders)");
            $stmt_imgs->execute($ids);
            while($img = $stmt_imgs->fetchColumn()) { borrarFotoFisica($img); }

            $stmt = $pdo->prepare("DELETE FROM improgyp_catalogo WHERE id IN ($placeholders)");
            $stmt->execute(array_map('intval', $ids));
            regenerarJSON($pdo);
            header("Location: dashboard.php?view=catalogo&msg=eliminado_masivo"); exit;
        }
    }

    if ($_POST['action'] === 'vaciar_catalogo') {
        require_once IMPROGYP_ROOT . '/lib/catalogo_variantes.php';
        improgyp_catalogo_ensure_schema_variantes($pdo);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $pdo->exec('TRUNCATE TABLE improgyp_catalogo_variantes');
        $pdo->exec('TRUNCATE TABLE improgyp_catalogo');
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        regenerarJSON($pdo);
        header("Location: dashboard.php?view=catalogo&msg=purga_completa"); exit;
    }

    if ($_POST['action'] === 'crear_marca') {
        $nombre = trim($_POST['nombre_marca']);
        if (!empty($nombre)) {
            $pdo->prepare("INSERT IGNORE INTO marcas_admin (nombre) VALUES (?)")->execute([$nombre]);
        }
        header("Location: dashboard.php?view=catalogo&msg=marca_creada"); exit;
    }

    if ($_POST['action'] === 'eliminar_marca') {
        $nombre = $_POST['nombre_marca'];
        $pdo->prepare("DELETE FROM marcas_admin WHERE nombre = ?")->execute([$nombre]);
        header("Location: dashboard.php?view=catalogo&msg=marca_eliminada"); exit;
    }

    if ($_POST['action'] === 'actualizar_status_pedido') {
        $stmt = $pdo->prepare("UPDATE pedidos_b2b SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['nuevo_status'], (int)$_POST['id_pedido']]);
        header("Location: dashboard.php?view=pedidos&msg=status_actualizado"); exit;
    }

    // --- ACCIONES DE GESTIÓN DE USUARIOS (SOLO MASTER) ---
    if (isset($_SESSION['admin_rol']) && $_SESSION['admin_rol'] === 'master') {
        if ($_POST['action'] === 'crear_usuario_admin') {
            $stmt_count = $pdo->query("SELECT COUNT(*) FROM usuarios_admin");
            if ($stmt_count->fetchColumn() >= 4) { header("Location: dashboard.php?view=usuarios&err=limite"); exit; }
            $user = trim($_POST['usuario']);
            $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $nombre = trim($_POST['nombre']);
            $stmt = $pdo->prepare("INSERT INTO usuarios_admin (usuario, password_hash, nombre, rol) VALUES (?, ?, ?, 'gestor')");
            $stmt->execute([$user, $pass, $nombre]);
            header("Location: dashboard.php?view=usuarios&msg=creado"); exit;
        }
        if ($_POST['action'] === 'editar_usuario_admin') {
            $id_u = $_POST['id_usuario'];
            $nombre = trim($_POST['nombre']);
            $user = trim($_POST['usuario']);
            if (!empty($_POST['password'])) {
                $pass = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE usuarios_admin SET nombre = ?, usuario = ?, password_hash = ? WHERE id = ?")->execute([$nombre, $user, $pass, $id_u]);
            } else {
                $pdo->prepare("UPDATE usuarios_admin SET nombre = ?, usuario = ? WHERE id = ?")->execute([$nombre, $user, $id_u]);
            }
            header("Location: dashboard.php?view=usuarios&msg=editado"); exit;
        }
        if ($_POST['action'] === 'toggle_usuario_admin') {
            $id_u = (int)$_POST['id_usuario'];
            $estado = (int)$_POST['estado'];
            if ($id_u != $_SESSION['admin_id']) { $pdo->prepare("UPDATE usuarios_admin SET activo = ? WHERE id = ?")->execute([$estado, $id_u]); }
            exit;
        }
        if ($_POST['action'] === 'eliminar_usuario_admin') {
            $id_u = (int)$_POST['id_usuario'];
            if ($id_u != $_SESSION['admin_id']) { $pdo->prepare("DELETE FROM usuarios_admin WHERE id = ? AND rol != 'master'")->execute([$id_u]); }
            header("Location: dashboard.php?view=usuarios&msg=eliminado"); exit;
        }
    }
