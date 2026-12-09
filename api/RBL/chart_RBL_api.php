<?php
declare(strict_types=1);

// GET /api/rbl/chart -> potongan HTML chart target vs achievement.
// Chart filter terpisah dari filter utama.
require_once ROOT . '/api/RBL/summary_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_parse_filters();
    [$tahun, $bulan] = rbl_chart_filters($filters);

    $chart = rbl_chart_data($tahun, $bulan);

    ob_start();
    include ROOT . '/pages/RBL/_chart_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'chart' => $chart,
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild chart could not be loaded'], 500);
}
