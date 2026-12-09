<?php
declare(strict_types=1);

// GET /api/dec/detail -> potongan HTML donut Decarbonization sesuai filter.
require_once ROOT . '/api/DEC/queries_DEC_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = dec_parse_filters();
    $data    = dec_detail_data($filters);

    ob_start();
    include ROOT . '/pages/DEC/_hasil_DEC.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'total' => $data['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Decarbonization data could not be loaded'], 500);
}
