<?php
declare(strict_types=1);

// Halaman diagnosa: hanya aktif bila 'debug' => true di backend/config.php.
if (!config('debug')) {
    not_found();
    return;
}
header('Content-Type: text/plain; charset=utf-8');
echo "PHP           : " . PHP_VERSION . "\n";
echo "pdo_mysql     : " . (extension_loaded('pdo_mysql') ? 'active' : 'NOT ACTIVE') . "\n";
echo "Base URL      : " . (BASE_URL === '' ? '(root)' : BASE_URL) . "\n";
echo "logo.jpg      : " . (is_file(ROOT . '/assets/img/logo.jpg') ? 'available' : 'missing') . "\n";
try {
    db();
    echo "Database      : connected\n";
    foreach (['master_isp', 'target_b2s_reguler'] as $tabel) {
        echo str_pad($tabel, 14) . ": " . db()->query('SELECT COUNT(*) FROM ' . $tabel)->fetchColumn() . " rows\n";
    }
} catch (Throwable $e) {
    echo "Database      : FAILED - " . $e->getMessage() . "\n";
}
