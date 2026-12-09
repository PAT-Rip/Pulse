<?php
declare(strict_types=1);

// GET /api/relo/area/opsi -> saran nilai combobox Detail Area Relocation.
require_once ROOT . '/api/RELO/area_queries_RELO_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $field   = trim((string) ($_GET['field'] ?? ''));
    $q       = trim((string) ($_GET['q'] ?? ''));
    $filters = relo_area_parse_filters();

    json_response(['items' => relo_area_opsi($field, $q, $filters)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Filter options could not be loaded'], 500);
}