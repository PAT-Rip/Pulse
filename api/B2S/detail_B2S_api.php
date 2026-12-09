<?php
declare(strict_types=1);

// GET /api/B2S/detail -> potongan HTML hasil filter Summary B2S.
require_once ROOT . '/api/B2S/summary_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_parse_filters();
    [$tahun, $bulan] = b2s_chart_filters($filters);

    $data = b2s_summary_data($filters, $tahun, $bulan);

    ob_start();
    include ROOT . '/pages/B2S/_hasil_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $data['periode'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'B2S data could not be loaded'], 500);
}
