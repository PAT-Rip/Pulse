<?php
declare(strict_types=1);

// GET /api/B2S/anomali -> daftar anomali untuk lonceng notifikasi B2S.
require_once ROOT . '/api/B2S/anomali_queries_B2S_api.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

try {
    json_response(b2s_anomali_data());
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_response(['error' => 'Anomaly data could not be loaded'], 500);
}
