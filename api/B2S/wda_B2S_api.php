<?php
declare(strict_types=1);

// GET /api/b2s/wda -> potongan HTML detail WDA B2S.
require_once ROOT . '/api/B2S/wda_detail_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_wda_detail_parse();
    $wda     = b2s_wda_detail_data($filters);

    ob_start();
    include ROOT . '/pages/B2S/_wda_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $wda['periode'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'B2S WDA details could not be loaded'], 500);
}
