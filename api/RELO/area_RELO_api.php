<?php
declare(strict_types=1);

// GET /api/relo/area -> potongan HTML Detail Area Relocation sesuai filter dan region.
require_once ROOT . '/api/RELO/area_queries_RELO_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = relo_area_parse_filters();
    $hasil   = relo_area_data($filters);

    ob_start();
    include ROOT . '/pages/RELO/_area_hasil_RELO.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'mode'  => $hasil['mode'],
        'total' => $hasil['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Area detail data could not be loaded'], 500);
}