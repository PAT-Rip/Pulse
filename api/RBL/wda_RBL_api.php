<?php
declare(strict_types=1);

// GET /api/rbl/wda -> potongan HTML detail WDA Rebuild.
require_once ROOT . '/api/RBL/wda_detail_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_wda_detail_parse();
    $wda     = rbl_wda_detail_data($filters);

    ob_start();
    include ROOT . '/pages/RBL/_wda_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $wda['periode'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild WDA details could not be loaded'], 500);
}
