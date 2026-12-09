<?php
declare(strict_types=1);

// GET /api/relo/detail -> potongan HTML ringkasan Relocation sesuai filter dan region.
require_once ROOT . '/api/RELO/queries_RELO_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $filters = relo_parse_filters();
    $data    = relo_detail_data($filters);

    ob_start();
    include ROOT . '/pages/RELO/_hasil_RELO.php';
    $html = (string) ob_get_clean();

    json_response([
        'html'  => $html,
        'total' => $data['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Relocation data could not be loaded'], 500);
}
