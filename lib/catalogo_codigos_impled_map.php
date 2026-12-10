<?php
/**
 * Equivalencias SKU web → códigos oficiales IMPLED-Tabla 1.csv (solo renombrar, 1:1).
 *
 * @return array<string, string> old => new
 */
function improgyp_catalogo_codigos_impled_renames(): array
{
    return [
        '20LIJO6' => '20LIJ06',
        '20PERHIO2' => '20PERHI02',
        '20PISTO2' => '20PIST02',
        '20PISTO3' => '20PIST03',
        '20R006' => '20RO06',
        '20TACP0713' => '20TEACP0713',
        '20ΤΡΑ0625' => '20TPA0625',
        '20ТЕВСР0813' => '20TEBCP0813',
        '20ТЕРСP0825' => '20TEPCP0825',
        '20ТРАСP0702' => '20TPACP0702',
    ];
}