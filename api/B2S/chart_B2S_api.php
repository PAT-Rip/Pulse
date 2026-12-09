<?php
declare(strict_types=1);

// GET /api/B2S/chart -> potongan HTML chart target vs achievement.
// Chart filter terpisah dari filter utama; hanya tipe HP yang ikut dari filter utama.
require_once ROOT . '/api/B2S/summary_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = b2s_parse_filters();
    [$tahun, $bulan] = b2s_chart_filters($filters);

    $chart = b2s_chart_data($tahun, $bulan, b2s_hp_kolom($filters));

    ob_start();
    include ROOT . '/pages/B2S/_chart_B2S.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'chart' => $chart,
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'B2S chart could not be loaded'], 500);
}
