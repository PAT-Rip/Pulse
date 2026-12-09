<?php
declare(strict_types=1);

// GET /api/hfc/detail -> potongan HTML donut HFC Dismantle sesuai filter.
require_once ROOT . '/api/HFC/queries_HFC_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = hfc_parse_filters();
    $data    = hfc_detail_data($filters);

    ob_start();
    include ROOT . '/pages/HFC/_hasil_HFC.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'total' => $data['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'HFC Dismantle data could not be loaded'], 500);
}
