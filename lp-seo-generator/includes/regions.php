<?php
defined('ABSPATH') || exit;

/** Verified regional coverage cards for common local SEO markets. */
function lpseo_region_areas($market) {
    $key = strtolower(trim((string) $market));
    $regions = [
        'wonogiri' => [
            'title' => 'Kecamatan di Kabupaten Wonogiri', 'mode' => 'districts',
            'items' => ['Baturetno', 'Batuwarno', 'Bulukerto', 'Eromoko', 'Girimarto', 'Giritontro', 'Giriwoyo', 'Jatipurno', 'Jatisrono', 'Jatiroto', 'Karangtengah', 'Kismantoro', 'Manyaran', 'Ngadirojo', 'Nguntoronadi', 'Paranggupito', 'Pracimantoro', 'Puhpelem', 'Purwantoro', 'Selogiri', 'Sidoharjo', 'Slogohimo', 'Tirtomoyo', 'Wonogiri', 'Wuryantoro'],
        ],
        'solo' => [
            'title' => 'Kabupaten/kota sekitar Solo', 'mode' => 'surrounding',
            'items' => ['Kota Surakarta', 'Kabupaten Karanganyar', 'Kabupaten Sragen', 'Kabupaten Sukoharjo', 'Kabupaten Wonogiri', 'Kabupaten Boyolali', 'Kabupaten Klaten'],
        ],
        'surakarta' => [
            'title' => 'Kabupaten/kota sekitar Surakarta', 'mode' => 'surrounding',
            'items' => ['Kota Surakarta', 'Kabupaten Karanganyar', 'Kabupaten Sragen', 'Kabupaten Sukoharjo', 'Kabupaten Wonogiri', 'Kabupaten Boyolali', 'Kabupaten Klaten'],
        ],
        'sukoharjo' => [
            'title' => 'Kecamatan di Kabupaten Sukoharjo', 'mode' => 'districts',
            'items' => ['Baki', 'Bendosari', 'Bulu', 'Gatak', 'Grogol', 'Kartasura', 'Mojolaban', 'Nguter', 'Polokarto', 'Sukoharjo', 'Tawangsari', 'Weru', 'Solo Baru'],
        ],
        'semarang' => [
            'title' => 'Kabupaten/kota sekitar Semarang', 'mode' => 'surrounding',
            'items' => ['Kota Semarang', 'Kabupaten Semarang', 'Kabupaten Kendal', 'Kabupaten Demak', 'Kabupaten Grobogan', 'Kota Salatiga'],
        ],
        'surabaya' => [
            'title' => 'Kabupaten/kota sekitar Surabaya', 'mode' => 'surrounding',
            'items' => ['Kota Surabaya', 'Kabupaten Sidoarjo', 'Kabupaten Gresik', 'Kabupaten Mojokerto', 'Kabupaten Bangkalan'],
        ],
        'malang' => [
            'title' => 'Kabupaten/kota sekitar Malang', 'mode' => 'surrounding',
            'items' => ['Kota Malang', 'Kabupaten Malang', 'Kota Batu', 'Kabupaten Pasuruan', 'Kabupaten Blitar', 'Kabupaten Lumajang'],
        ],
    ];
    return $regions[$key] ?? ['title' => 'Wilayah yang dilayani', 'mode' => 'coverage', 'items' => array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) $market))))];
}
