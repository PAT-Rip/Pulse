<?php
declare(strict_types=1);

// GET /api/rbl/anomali -> daftar anomali untuk lonceng notifikasi Rebuild.
require_once ROOT . '/api/RBL/anomali_queries_RBL_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    json_response(rbl_anomali_data());
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Anomaly data could not be loaded'], 500);
}
