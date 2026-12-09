<?php
declare(strict_types=1);

// GET /api/dec/area -> potongan HTML Detail Area Decarbonization sesuai filter.
require_once ROOT . '/api/DEC/area_queries_DEC_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = dec_area_parse_filters();
    $hasil   = dec_area_data($filters);

    ob_start();
    include ROOT . '/pages/DEC/_area_hasil_DEC.php';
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
