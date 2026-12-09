<?php
declare(strict_types=1);

// GET /api/ringkasan?tahun=2024&bulan=September
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}
try {
    $tahun = pilih_tahun(opsi_tahun());
    $bulan = pilih_bulan(opsi_bulan($tahun));
    json_response(['tahun' => $tahun, 'bulan' => $bulan, 'tipe' => data_ringkasan($tahun, $bulan)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Data could not be loaded'], 500);
}
