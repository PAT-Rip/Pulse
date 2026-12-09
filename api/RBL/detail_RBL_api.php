<?php
declare(strict_types=1);

// GET /api/rbl/detail -> potongan HTML hasil filter Summary Rebuild.
require_once ROOT . '/api/RBL/summary_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_parse_filters();
    [$tahun, $bulan] = rbl_chart_filters($filters);

    $data = rbl_summary_data($filters, $tahun, $bulan);

    ob_start();
    include ROOT . '/pages/RBL/_hasil_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'    => $html,
        'periode' => $data['periode'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild data could not be loaded'], 500);
}
