<?php
declare(strict_types=1);

// GET /api/rbl/area -> potongan HTML Detail Area Rebuild.
require_once ROOT . '/api/RBL/area_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_area_parse_filters();
    $hasil   = rbl_area_hasil($filters);

    ob_start();
    include ROOT . '/pages/RBL/_area_hasil_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'mode'  => $hasil['mode'],
        'total' => $hasil['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild area details could not be loaded'], 500);
}
