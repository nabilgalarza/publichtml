<?php
/**
 * Familias variable acordadas (padre + SKUs). Orden = orden en tienda.
 *
 * @return list<array{slug:string,nombre:string,imagen_codigo?:string,variantes:list<array{codigo:string,etiqueta:string}>}>
 */
function improgyp_catalogo_familias_variable_def(): array
{
    $llaveMixtaCromada = [];
    for ($mm = 6, $i = 1; $mm <= 22; $mm++, $i++) {
        $llaveMixtaCromada[] = [
            'codigo' => sprintf('20LLAVMIX%02d', $i),
            'etiqueta' => $mm . 'mm',
        ];
    }

    return [
        // --- Piloto (orden storefront) ---
        [
            'slug' => 'llave-mixta-cromada',
            'nombre' => 'Llave mixta cromada',
            'imagen_codigo' => '20LLAVMIX01',
            'variantes' => $llaveMixtaCromada,
        ],
        [
            'slug' => 'llave-mixta-con-ratchet',
            'nombre' => 'Llave mixta con ratchet',
            'imagen_codigo' => '20LLAVMIXRAT01',
            'variantes' => [
                ['codigo' => '20LLAVMIXRAT01', 'etiqueta' => '8mm'],
                ['codigo' => '20LLAVMIXRAT02', 'etiqueta' => '10mm'],
                ['codigo' => '20LLAVMIXRAT03', 'etiqueta' => '11mm'],
                ['codigo' => '20LLAVMIXRAT04', 'etiqueta' => '12mm'],
                ['codigo' => '20LLAVMIXRAT05', 'etiqueta' => '13mm'],
                ['codigo' => '20LLAVMIXRAT06', 'etiqueta' => '14mm'],
                ['codigo' => '20LLAVMIXRAT07', 'etiqueta' => '15mm'],
                ['codigo' => '20LLAVMIXRAT08', 'etiqueta' => '16mm'],
                ['codigo' => '20LLAVMIXRAT09', 'etiqueta' => '17mm'],
                ['codigo' => '20LLAVMIXRAT10', 'etiqueta' => '18mm'],
                ['codigo' => '20LLAVMIXRAT11', 'etiqueta' => '19mm'],
            ],
        ],
        [
            'slug' => 'flexometro-cinta-metrica-bf',
            'nombre' => 'Flexómetro / Cinta métrica BF',
            'imagen_codigo' => '20FLEX07',
            'variantes' => [
                ['codigo' => '20FLEX07', 'etiqueta' => '5m×19mm'],
                ['codigo' => '20FLEX08', 'etiqueta' => '5m×25mm'],
                ['codigo' => '20FLEX09', 'etiqueta' => '7.5m×25mm'],
            ],
        ],
        [
            'slug' => 'flexometro-cinta-metrica-km',
            'nombre' => 'Flexómetro / Cinta métrica KM',
            'imagen_codigo' => '20FLEX10',
            'variantes' => [
                ['codigo' => '20FLEX10', 'etiqueta' => '3m×16mm'],
                ['codigo' => '20FLEX11', 'etiqueta' => '5m×19mm'],
                ['codigo' => '20FLEX12', 'etiqueta' => '5m×25mm'],
                ['codigo' => '20FLEX13', 'etiqueta' => '10m×25mm'],
            ],
        ],
        [
            'slug' => 'espatula-profesional',
            'nombre' => 'Espátula profesional',
            'imagen_codigo' => '20ESPATPRO01',
            'variantes' => [
                ['codigo' => '20ESPATPRO01', 'etiqueta' => '1"'],
                ['codigo' => '20ESPATPRO02', 'etiqueta' => '1.5"'],
                ['codigo' => '20ESPATPRO03', 'etiqueta' => '2"'],
                ['codigo' => '20ESPATPRO04', 'etiqueta' => '2.5"'],
                ['codigo' => '20ESPATPRO05', 'etiqueta' => '3"'],
                ['codigo' => '20ESPATPRO06', 'etiqueta' => '4"'],
                ['codigo' => '20ESPATPRO07', 'etiqueta' => '5"'],
            ],
        ],
        // --- Nuevas familias ---
        [
            'slug' => 'cizalla-alta-calidad',
            'nombre' => 'Cizalla de alta calidad',
            'imagen_codigo' => '20CIZAL01',
            'variantes' => [
                ['codigo' => '20CIZAL01', 'etiqueta' => '18"'],
                ['codigo' => '20CIZAL02', 'etiqueta' => '30"'],
            ],
        ],
        [
            'slug' => 'llave-francesa',
            'nombre' => 'Llave francesa',
            'imagen_codigo' => '20LLAVFRAN04',
            'variantes' => [
                ['codigo' => '20LLAVFRAN04', 'etiqueta' => '8"'],
                ['codigo' => '20LLAVFRAN05', 'etiqueta' => '10"'],
                ['codigo' => '20LLAVFRAN06', 'etiqueta' => '12"'],
            ],
        ],
        [
            'slug' => 'llave-francesa-mango-caucho',
            'nombre' => 'Llave francesa mango caucho',
            'imagen_codigo' => '20LLAVFRAN01',
            'variantes' => [
                ['codigo' => '20LLAVFRAN01', 'etiqueta' => '8"'],
                ['codigo' => '20LLAVFRAN02', 'etiqueta' => '10"'],
                ['codigo' => '20LLAVFRAN03', 'etiqueta' => '12"'],
            ],
        ],
        [
            'slug' => 'llave-para-tubos',
            'nombre' => 'Llave para tubos',
            'imagen_codigo' => '20LLATUB01',
            'variantes' => [
                ['codigo' => '20LLATUB01', 'etiqueta' => '10"'],
                ['codigo' => '20LLATUB02', 'etiqueta' => '12"'],
            ],
        ],
        [
            'slug' => 'nivel-de-burbuja',
            'nombre' => 'Nivel de burbuja',
            'imagen_codigo' => '20NIV03',
            'variantes' => [
                ['codigo' => '20NIV03', 'etiqueta' => '30 cm'],
                ['codigo' => '20NIV04', 'etiqueta' => '40 cm'],
                ['codigo' => '20NIV05', 'etiqueta' => '50 cm'],
                ['codigo' => '20NIV06', 'etiqueta' => '60 cm'],
                ['codigo' => '20NIV07', 'etiqueta' => '80 cm'],
            ],
        ],
        [
            'slug' => 'martillo-combo-metal-serie-a',
            'nombre' => 'Martillo combo de metal (serie fibra)',
            'imagen_codigo' => '20MARTCOM01',
            'variantes' => [
                ['codigo' => '20MARTCOM01', 'etiqueta' => '1000 g'],
                ['codigo' => '20MARTCOM02', 'etiqueta' => '2000 g'],
                ['codigo' => '20MARTCOM03', 'etiqueta' => 'Mango largo 5 kg'],
            ],
        ],
        [
            'slug' => 'martillo-combo-metal-serie-b',
            'nombre' => 'Martillo combo de metal (serie industrial)',
            'imagen_codigo' => '20MARTCOM04',
            'variantes' => [
                ['codigo' => '20MARTCOM04', 'etiqueta' => '1 kg'],
                ['codigo' => '20MARTCOM05', 'etiqueta' => '2 kg'],
                ['codigo' => '20MARTCOM06', 'etiqueta' => 'Mango largo 5 kg'],
            ],
        ],
        [
            'slug' => 'martillo-de-goma',
            'nombre' => 'Martillo de goma',
            'imagen_codigo' => '20MARTGOM03',
            'variantes' => [
                ['codigo' => '20MARTGOM03', 'etiqueta' => '12 oz'],
                ['codigo' => '20MARTGOM04', 'etiqueta' => '24 oz'],
            ],
        ],
        [
            'slug' => 'martillo-goma-silicona',
            'nombre' => 'Martillo de goma silicona',
            'imagen_codigo' => '20MARTGOM01',
            'variantes' => [
                ['codigo' => '20MARTGOM01', 'etiqueta' => '310 g'],
                ['codigo' => '20MARTGOM02', 'etiqueta' => '410 g'],
            ],
        ],
        [
            'slug' => 'lija-agua-pliego',
            'nombre' => 'Lija de agua en pliego',
            'imagen_codigo' => '20LIJ09',
            'variantes' => [
                ['codigo' => '20LIJ09', 'etiqueta' => '#80'],
                ['codigo' => '20LIJ10', 'etiqueta' => '#100'],
                ['codigo' => '20LIJ11', 'etiqueta' => '#120'],
                ['codigo' => '20LIJ12', 'etiqueta' => '#150'],
                ['codigo' => '20LIJ16', 'etiqueta' => '#180'],
            ],
        ],
        [
            'slug' => 'lija-normal-rollo',
            'nombre' => 'Lija normal en rollo',
            'imagen_codigo' => '20LIJROLL01',
            'variantes' => [
                ['codigo' => '20LIJROLL01', 'etiqueta' => '#80'],
                ['codigo' => '20LIJROLL02', 'etiqueta' => '#100'],
                ['codigo' => '20LIJROLL03', 'etiqueta' => '#120'],
                ['codigo' => '20LIJROLL04', 'etiqueta' => '#150'],
            ],
        ],
        [
            'slug' => 'lija-redonda-9-sin-huecos',
            'nombre' => 'Lija redonda 9" sin huecos',
            'imagen_codigo' => '20LIJ13',
            'variantes' => [
                ['codigo' => '20LIJ13', 'etiqueta' => '#80'],
                ['codigo' => '20LIJ14', 'etiqueta' => '#100'],
                ['codigo' => '20LIJ15', 'etiqueta' => '#150'],
            ],
        ],
        [
            'slug' => 'lija-redonda-9-6-huecos',
            'nombre' => 'Lija redonda 9" 6 huecos',
            'imagen_codigo' => '20LIJ20',
            'variantes' => [
                ['codigo' => '20LIJ20', 'etiqueta' => '#100'],
                ['codigo' => '20LIJ21', 'etiqueta' => '#120'],
                ['codigo' => '20LIJ22', 'etiqueta' => '#150'],
            ],
        ],
        [
            'slug' => 'lija-redonda-7-8-huecos',
            'nombre' => 'Lija redonda 7" 8 huecos',
            'imagen_codigo' => '20LIJ23',
            'variantes' => [
                ['codigo' => '20LIJ23', 'etiqueta' => '#100'],
                ['codigo' => '20LIJ24', 'etiqueta' => '#120'],
                ['codigo' => '20LIJ25', 'etiqueta' => '#150'],
            ],
        ],
        [
            'slug' => 'lija-redonda-9-8-huecos',
            'nombre' => 'Lija redonda 9" 8 huecos',
            'imagen_codigo' => '20LIJ17',
            'variantes' => [
                ['codigo' => '20LIJ17', 'etiqueta' => '#100'],
                ['codigo' => '20LIJ18', 'etiqueta' => '#120'],
                ['codigo' => '20LIJ19', 'etiqueta' => '#150'],
            ],
        ],
        [
            'slug' => 'guantes-dg-anti-corte',
            'nombre' => 'Guantes DG anti-corte',
            'imagen_codigo' => '20GUAN01',
            'variantes' => [
                ['codigo' => '20GUAN01', 'etiqueta' => 'Talla L'],
                ['codigo' => '20GUAN02', 'etiqueta' => 'Talla XL'],
            ],
        ],
        [
            'slug' => 'cepillo-copa-alambre',
            'nombre' => 'Cepillo copa de alambre trenzado',
            'imagen_codigo' => '20CEPLCOPA01',
            'variantes' => [
                ['codigo' => '20CEPLCOPA01', 'etiqueta' => 'M14×2'],
                ['codigo' => '20CEPLCOPA02', 'etiqueta' => 'Estándar'],
            ],
        ],
        [
            'slug' => 'boquilla-pulverizadora',
            'nombre' => 'Boquilla para pulverizadora',
            'imagen_codigo' => '20REP0308071530',
            'variantes' => [
                ['codigo' => '20REP0308071530', 'etiqueta' => '515'],
                ['codigo' => '20REP0308071442', 'etiqueta' => '517'],
                ['codigo' => '20REP0308071443', 'etiqueta' => '519'],
            ],
        ],
        [
            'slug' => 'cinta-malla-junta-exterior-provind',
            'nombre' => 'Cinta malla junta exterior Provind',
            'imagen_codigo' => '20CMJ01',
            'variantes' => [
                ['codigo' => '20CMJ01', 'etiqueta' => '100 mm × 45 m'],
                ['codigo' => '20CMJ02', 'etiqueta' => '250 mm × 45 m'],
            ],
        ],
        [
            'slug' => 'cinta-transparente-45mic',
            'nombre' => 'Cinta transparente 45 mic',
            'imagen_codigo' => '20CET01',
            'variantes' => [
                ['codigo' => '20CET01', 'etiqueta' => '80 yardas'],
                ['codigo' => '20CET03', 'etiqueta' => '100 yardas'],
            ],
        ],
    ];
}
