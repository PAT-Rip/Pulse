<?php
declare(strict_types=1);

// GET /api/b2s/hasil -> potongan HTML hasil drill-down pivot B2S.
require_once ROOT . '/api/B2S/hasil_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_hasil_parse_filters();
    $hasil   = b2s_hasil_data($filters);

    ob_start();
    include ROOT . '/pages/B2S/_drill_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $hasil['periode'],
        'ringkas' => $hasil['ringkas'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'B2S pivot results could not be loaded'], 500);
}
