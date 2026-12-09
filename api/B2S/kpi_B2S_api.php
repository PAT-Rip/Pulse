<?php
declare(strict_types=1);

// GET /api/b2s/kpi -> potongan HTML detail KPI B2S.
require_once ROOT . '/api/B2S/kpi_detail_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_kpi_detail_parse();
    $kpi     = b2s_kpi_detail_data($filters);

    ob_start();
    include ROOT . '/pages/B2S/_kpi_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'judul' => $kpi['judul'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'B2S KPI details could not be loaded'], 500);
}
