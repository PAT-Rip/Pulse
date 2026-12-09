<?php
declare(strict_types=1);

// GET /api/rbl/kpi -> potongan HTML detail KPI Rebuild.
require_once ROOT . '/api/RBL/kpi_detail_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = rbl_kpi_detail_parse();
    $kpi     = rbl_kpi_detail_data($filters);

    ob_start();
    include ROOT . '/pages/RBL/_kpi_RBL.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'judul' => $kpi['judul'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Rebuild KPI details could not be loaded'], 500);
}
