#!/usr/bin/env php
<?php
/**
 * Rellena Descripcion vacías en catalogo_IMPROGYP_maestro.csv (cabeceras + simples).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('IMPROGYP_ROOT', dirname(__DIR__));
$csvPath = $argv[1] ?? IMPROGYP_ROOT . '/docs/catalogo_IMPROGYP_maestro.csv';

$byGrupo = [
    'llave-mixta-cromada' => 'Llave mixta cromada IMPLED con acabado brillante. Combina boca hexagonal y estrella para apriete en obra y taller. Selecciona la medida en milímetros según tu aplicación (6 a 22 mm).',
    'llave-mixta-con-ratchet' => 'Llave mixta con mecanismo ratchet para apretar sin soltar la pieza. Cabezal reversible y mango ergonómico. Disponible en medidas métricas para montaje y mantenimiento.',
    'flexometro-cinta-metrica-km' => 'Flexómetro línea KM con cinta de acero enrollable. Carcasa resistente, freno de bloqueo y gancho estable para medición en construcción. Modelos de 3 m a 10 m con distintas anchuras de cinta.',
];

$byCodigo = [
    '20LIJ20' => 'Lija redonda 9" grano 120 para lijadora orbital. Desbaste y preparación intermedia en madera, yeso y capas de pintura.',
    '20SAN02' => 'Zancos drywall regulables de 24" a 40". Permiten trabajar techos y muros altos con mayor alcance y apoyo estable.',
    '20NIV03' => 'Nivel de burbuja 30 cm con cuerpo rígido. Vials de lectura clara para comprobar horizontal y vertical en obra.',
    '20NIV04' => 'Nivel de burbuja 40 cm para albañilería y carpintería. Referencia precisa en muros, losas y mobiliario.',
    '20NIV05' => 'Nivel de burbuja 50 cm de uso profesional. Mayor longitud de referencia para estructuras y acabados amplios.',
    '20NIV06' => 'Nivel de burbuja 60 cm para control de planos en construcción. Robusto y fácil de leer en campo.',
    '20NIV07' => 'Nivel de burbuja 80 cm, el más largo de la línea. Ideal para grandes superficies y montajes que exigen máxima referencia.',
    '20MARTCOM05' => 'Martillo combo de metal 2 kg con cabeza forjada. Para clavado y ajuste en construcción, encofrados y taller.',
    '20MARTCOM02' => 'Martillo combo de metal 2000 g (2 kg). Herramienta versátil para golpeo controlado en obra.',
    '20MARTGOM04' => 'Martillo de goma 24 oz para asentar piezas sin marcar. Cabeza de goma y mango ergonómico.',
    '20MARTGOM02' => 'Martillo de goma de silicona 410 g. Golpes firmes sin dañar superficies terminadas ni aleaciones delicadas.',
    '20CIZAL02' => 'Cizalla de alta calidad 30" para chapa y láminas. Palancas largas que aumentan la capacidad de corte con menos esfuerzo.',
    '20LLAVFRAN05' => 'Llave francesa ajustable 10". Boca móvil para distintos diámetros de tuerca en taller y montaje.',
    '20LLAVFRAN06' => 'Llave francesa ajustable 12". Mayor apertura para piezas de diámetro superior.',
    '20LLAVFRAN02' => 'Llave francesa 10" con mango de caucho antideslizante. Comodidad y agarre en trabajo prolongado.',
    '20LLAVFRAN03' => 'Llave francesa 12" con mango de caucho. Apertura amplia y sujeción segura en instalaciones industriales.',
    '20LLATUB02' => 'Llave para tubos 12" para fontanería y gas. Mordazas serradas para agarre firme en tubería redonda.',
    '20PORTELEC02' => 'Porta electrodos 800 A para soldadura por arco. Pinza robusta y mango aislante para electrodos convencionales.',
    '20GUAN02' => 'Guantes DG anti-corte talla XL. Protección ante cortes y abrasión al manipular materiales en obra e industria.',
    '20DISCORTPIE07' => 'Disco de corte abrasivo para amoladora angular. Corte de metal y acero; usar siempre con carenado y equipo de protección.',
    '20DISPULPIE01' => 'Disco de desbaste LUCKUT con espesores 1.0 / 1.2 / 1.6 / 6.0 mm. Retiro de material y preparación de soldaduras en amoladora.',
    '20DISPULPIE02' => 'Disco de desbaste LUCKUT, rango 1.0 a 6.0 mm. Desbaste versátil en acero y soldaduras.',
    '20DISPULPIE03' => 'Disco de desbaste LUCKUT 1.6 / 2 / 3 / 6.0 mm. Para desbaste medio y acabado previo a pulido.',
    '20DISPULPIE04' => 'Disco de desbaste LUCKUT 2.0 a 6.0 mm. Mayor remoción de material en reparaciones y taller.',
    '20DISCORTPIE01' => 'Disco de corte LUCKUT 1.2 mm de espesor. Corte fino y rápido en metal con amoladora angular.',
    '20DISCORTPIE02' => 'Disco de corte LUCKUT 1.2 mm. Ideal para cortes precisos en chapa y perfiles livianos.',
    '20DISCORTPIE03' => 'Disco de corte LUCKUT 2.0 mm. Mayor espesor para cortes más exigentes en acero.',
    '20CEPLCOPA02' => 'Cepillo copa de alambre trenzado para amoladora. Limpieza de óxido, escoria y desbarbe en soldaduras y metal.',
    '20LIJ11' => 'Lija de agua en pliego grano 120. Entre manos húmedas en drywall, madera y preparación de pintura.',
    '20LIJ12' => 'Lija de agua grano 150. Acabado más fino antes de sellador o pintura.',
    '20LIJROLL03' => 'Lija en rollo grano 120 para lijado manual y reparaciones. Formato continuo para recortar a medida.',
    '20LIJ16' => 'Lija de agua grano 180. Pulido fino entre capas y masillas.',
    '20LIJROLL04' => 'Lija en rollo grano 150. Versátil para obra y taller en formato económico.',
    '20LIJ14' => 'Lija redonda 9" grano 100 para lijadora orbital. Desbaste inicial y nivelado.',
    '20LIJ15' => 'Lija redonda 9" grano 150. Acabado intermedio en discos de lijado.',
    '20LIJ19' => 'Lija redonda 9" 8 huecos grano 150. Compatible con lijadoras que usan patrón de 8 perforaciones.',
    '20LIJ21' => 'Lija redonda 9" grano 150. Repuesto estándar para lijado orbital en obra.',
    '20LIJ24' => 'Lija redonda 7" 8 huecos grano 120. Para lijadoras de 7" con patrón de 8 huecos.',
    '20LIJ18' => 'Lija redonda 9" 8 huecos grano 120. Desbaste con disco perforado de 8 orificios.',
    '20LIJ25' => 'Lija redonda 7" 8 huecos grano 150. Acabado fino en lijadoras compactas de 7".',
    '20CET03' => 'Cinta transparente 100 yardas para empaque, sellado temporal y fijación ligera en obra y oficina.',
    '20CMJ02' => 'Cinta malla de junta exterior Provind 250 mm x 45 m. Refuerzo autoadhesivo de juntas de placas en fachadas a la intemperie.',
    '20REP0308071443' => 'Boquilla repuesto 519 para pulverizadora airless. Define patrón de rociado y caudal; instalar según equipo compatible.',
    '20REP0308071442' => 'Boquilla repuesto 517 para pulverizadora airless. Repuesto estándar para mantener calidad de acabado en pintura.',
    '20REP0308071530' => 'Boquilla repuesto 515 para pulverizadora airless. Ajusta el fan de pintura según especificación del equipo.',
    '20REP0308071419' => 'Extensión 30 cm para lanza de pulverizadora airless. Mayor alcance en muros y techos sin perder presión de trabajo.',
];

$h = fopen($csvPath, 'r+');
if ($h === false) {
    fwrite(STDERR, "No se pudo abrir $csvPath\n");
    exit(1);
}

$headers = fgetcsv($h);
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
$idx = array_flip($headers);
$iDesc = $idx['Descripcion'];
$iTipo = $idx['Tipo'];
$iGrupo = $idx['Grupo'];
$iCodigo = $idx['Codigo'];

$rows = [];
$filled = 0;
while (($data = fgetcsv($h)) !== false) {
    $tipo = trim($data[$iTipo] ?? '');
    $desc = trim($data[$iDesc] ?? '');
    if ($desc === '') {
        if ($tipo === 'Variable (cabecera)') {
            $g = trim($data[$iGrupo] ?? '');
            if (isset($byGrupo[$g])) {
                $data[$iDesc] = $byGrupo[$g];
                $filled++;
            }
        } elseif ($tipo === 'Simple') {
            $c = trim($data[$iCodigo] ?? '');
            if (isset($byCodigo[$c])) {
                $data[$iDesc] = $byCodigo[$c];
                $filled++;
            }
        }
    }
    $rows[] = $data;
}
fclose($h);

$out = fopen($csvPath, 'w');
if ($out === false) {
    exit(1);
}
        fputcsv($out, $headers);
foreach ($rows as $data) {
    fputcsv($out, $data);
}
fclose($out);

echo "Descripciones aplicadas: $filled\n";

// verify
$h2 = fopen($csvPath, 'r');
fgetcsv($h2);
$emptyCab = $emptySimple = 0;
while (($d = fgetcsv($h2)) !== false) {
    $tipo = trim($d[$iTipo] ?? '');
    $desc = trim($d[$iDesc] ?? '');
    if ($desc !== '') {
        continue;
    }
    if ($tipo === 'Variable (cabecera)') {
        $emptyCab++;
    } elseif ($tipo === 'Simple') {
        $emptySimple++;
    }
}
fclose($h2);
echo "Pendientes cabecera: $emptyCab, simples: $emptySimple\n";