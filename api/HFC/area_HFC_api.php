<?php
declare(strict_types=1);

// GET /api/hfc/area -> potongan HTML Detail Area HFC Dismantle sesuai filter.
require_once ROOT . '/api/HFC/area_queries_HFC_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = hfc_area_parse_filters();
    $hasil   = hfc_area_data($filters);

    ob_start();
    include ROOT . '/pages/HFC/_area_hasil_HFC.php';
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
