<?php
declare(strict_types=1);

// GET /api/b2s/area -> potongan HTML hasil filter Detail Area B2S.
require_once ROOT . '/api/B2S/area_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_area_parse_filters();
    $hasil   = b2s_area_hasil($filters);

    ob_start();
    include ROOT . '/pages/B2S/_area_hasil_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html' => $html,
        'mode' => $hasil['mode'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Area detail data could not be loaded'], 500);
}
