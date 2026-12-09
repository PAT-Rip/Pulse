<?php
declare(strict_types=1);

// GET /api/b2s/area/opsi -> saran nilai untuk combobox filter Detail Area B2S.
require_once ROOT . '/api/B2S/area_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $field   = trim((string) ($_GET['field'] ?? ''));
    $q       = trim((string) ($_GET['q'] ?? ''));
    $filters = b2s_area_parse_filters();

    json_response(['items' => b2s_area_opsi($field, $q, $filters)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Filter options could not be loaded'], 500);
}
