<?php
declare(strict_types=1);

// GET /api/rbl/hasil -> potongan HTML hasil drill-down pivot Rebuild.
require_once ROOT . '/api/RBL/hasil_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_hasil_parse_filters();
    $hasil   = rbl_hasil_data($filters);

    ob_start();
    include ROOT . '/pages/RBL/_drill_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $hasil['periode'],
        'ringkas' => $hasil['ringkas'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild pivot results could not be loaded'], 500);
}
