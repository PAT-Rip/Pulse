<?php
declare(strict_types=1);

// GET /api/rbl/area/opsi -> saran combobox Detail Area Rebuild.
require_once ROOT . '/api/RBL/area_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $field   = trim((string) ($_GET['field'] ?? ''));
    $q       = trim((string) ($_GET['q'] ?? ''));
    $filters = rbl_area_parse_filters();

    json_response(['items' => rbl_area_opsi($field, $q, $filters)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Filter suggestions could not be loaded'], 500);
}
