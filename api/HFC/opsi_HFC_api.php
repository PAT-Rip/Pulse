<?php
declare(strict_types=1);

// GET /api/hfc/opsi -> saran nilai untuk filter WO ID / Node ID.
require_once ROOT . '/api/HFC/queries_HFC_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    $field   = trim((string) ($_GET['field'] ?? ''));
    $q       = trim((string) ($_GET['q'] ?? ''));
    $filters = hfc_parse_filters();

    json_response(['items' => hfc_opsi_teks($field, $q, $filters)]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Filter options could not be loaded'], 500);
}
