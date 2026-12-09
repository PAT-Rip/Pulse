<?php
declare(strict_types=1);

// GET /api/filter?tahun=2024  -> daftar tahun dan bulan untuk filter
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}
try {
    $tahunList = opsi_tahun();
    $tahun = pilih_tahun($tahunList);
    json_response(['tahun' => $tahunList, 'bulan' => opsi_bulan($tahun)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Data could not be loaded'], 500);
}
