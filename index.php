<?php
declare(strict_types=1);

// Satu-satunya pintu masuk. Semua URL bersih diarahkan ke sini oleh .htaccess.
define('ROOT', __DIR__);
require ROOT . '/backend/bootstrap.php';

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$base   = '';
if (substr($script, -9) === 'index.php') {
    $dir  = trim(str_replace('\\', '/', dirname($script)), '/');
    $base = $dir === '' ? '' : '/' . $dir;
}
define('BASE_URL', $base);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}
$path = trim($path, '/');
if ($path === 'index.php') {
    $path = '';
}

switch (true) {
    case $path === '':
        page('ringkasan_CORE');
        break;
    case $path === 'proyek/b2s':
        page('B2S/detail_B2S', ['kode' => 'b2s']);
        break;
    case $path === 'proyek/b2s/area':
        page('B2S/area_B2S', ['kode' => 'b2s']);
        break;
    case $path === 'proyek/b2s/hasil':
        page('B2S/hasil_B2S', ['kode' => 'b2s']);
        break;
    case $path === 'proyek/b2s/kpi':
        page('B2S/kpi_B2S', ['kode' => 'b2s']);
        break;
    case $path === 'proyek/b2s/wda':
        page('B2S/wda_B2S', ['kode' => 'b2s']);
        break;
    case $path === 'proyek/rebuild':
        page('RBL/detail_RBL', ['kode' => 'rebuild']);
        break;
    case $path === 'proyek/rebuild/area':
        page('RBL/area_RBL', ['kode' => 'rebuild']);
        break;
    case $path === 'proyek/rebuild/hasil':
        page('RBL/hasil_RBL', ['kode' => 'rebuild']);
        break;
    case $path === 'proyek/rebuild/kpi':
        page('RBL/kpi_RBL', ['kode' => 'rebuild']);
        break;
    case $path === 'proyek/rebuild/wda':
        page('RBL/wda_RBL', ['kode' => 'rebuild']);
        break;
    case $path === 'proyek/decarbonization':
        page('DEC/detail_DEC', ['kode' => 'decarbonization']);
        break;
    case $path === 'proyek/decarbonization/area':
        page('DEC/area_DEC', ['kode' => 'decarbonization']);
        break;
    case $path === 'proyek/hfc-dismantle':
        page('HFC/detail_HFC', ['kode' => 'hfc-dismantle']);
        break;
    case $path === 'proyek/hfc-dismantle/area':
        page('HFC/area_HFC', ['kode' => 'hfc-dismantle']);
        break;
    case $path === 'proyek/relokasi':
        page('RELO/detail_RELO', ['kode' => 'relokasi']);
        break;
    case $path === 'proyek/relokasi/area':
        page('RELO/area_RELO', ['kode' => 'relokasi']);
        break;
    // Alias lama: tetap memakai region default (Jawa barat).
    case $path === 'proyek/relokasi-jabar':
        page('RELO/detail_RELO', ['kode' => 'relokasi']);
        break;
    case $path === 'proyek/relokasi-jabar/area':
        page('RELO/area_RELO', ['kode' => 'relokasi']);
        break;
    case (bool) preg_match('#^proyek/([a-z0-9]+)$#', $path, $m):
        page('detail_CORE', ['kode' => $m[1]]);
        break;
    case $path === 'api/b2s/area/opsi':
        require ROOT . '/api/B2S/area_opsi_B2S_api.php';
        break;
    case $path === 'api/b2s/area':
        require ROOT . '/api/B2S/area_B2S_api.php';
        break;
    case $path === 'api/b2s/detail':
        require ROOT . '/api/B2S/detail_B2S_api.php';
        break;
    case $path === 'api/b2s/chart':
        require ROOT . '/api/B2S/chart_B2S_api.php';
        break;
    case $path === 'api/b2s/anomali':
        require ROOT . '/api/B2S/anomali_B2S_api.php';
        break;
    case $path === 'api/b2s/hasil':
        require ROOT . '/api/B2S/hasil_B2S_api.php';
        break;
    case $path === 'api/b2s/kpi':
        require ROOT . '/api/B2S/kpi_B2S_api.php';
        break;
    case $path === 'api/b2s/wda':
        require ROOT . '/api/B2S/wda_B2S_api.php';
        break;
    case $path === 'api/b2s/export':
        require ROOT . '/api/B2S/export_B2S_api.php';
        break;
    case $path === 'css/b2s':
        serve_file(ROOT . '/assets/css/B2S/detail_B2S.css', 'text/css; charset=utf-8');
        break;
    case $path === 'api/rbl/area/opsi':
        require ROOT . '/api/RBL/area_opsi_RBL_api.php';
        break;
    case $path === 'api/rbl/area':
        require ROOT . '/api/RBL/area_RBL_api.php';
        break;
    case $path === 'api/rbl/detail':
        require ROOT . '/api/RBL/detail_RBL_api.php';
        break;
    case $path === 'api/rbl/chart':
        require ROOT . '/api/RBL/chart_RBL_api.php';
        break;
    case $path === 'api/rbl/anomali':
        require ROOT . '/api/RBL/anomali_RBL_api.php';
        break;
    case $path === 'api/rbl/hasil':
        require ROOT . '/api/RBL/hasil_RBL_api.php';
        break;
    case $path === 'api/rbl/kpi':
        require ROOT . '/api/RBL/kpi_RBL_api.php';
        break;
    case $path === 'api/rbl/wda':
        require ROOT . '/api/RBL/wda_RBL_api.php';
        break;
    case $path === 'api/rbl/export':
        require ROOT . '/api/RBL/export_RBL_api.php';
        break;
    case $path === 'css/rbl':
        serve_file(ROOT . '/assets/css/RBL/detail_RBL.css', 'text/css; charset=utf-8');
        break;
    case $path === 'api/dec/opsi':
        require ROOT . '/api/DEC/opsi_DEC_api.php';
        break;
    case $path === 'api/dec/area/opsi':
        require ROOT . '/api/DEC/area_opsi_DEC_api.php';
        break;
    case $path === 'api/dec/area':
        require ROOT . '/api/DEC/area_DEC_api.php';
        break;
    case $path === 'api/dec/detail':
        require ROOT . '/api/DEC/detail_DEC_api.php';
        break;
    case $path === 'css/dec':
        serve_file(ROOT . '/assets/css/DEC/detail_DEC.css', 'text/css; charset=utf-8');
        break;
    case $path === 'api/hfc/opsi':
        require ROOT . '/api/HFC/opsi_HFC_api.php';
        break;
    case $path === 'api/hfc/area/opsi':
        require ROOT . '/api/HFC/area_opsi_HFC_api.php';
        break;
    case $path === 'api/hfc/area':
        require ROOT . '/api/HFC/area_HFC_api.php';
        break;
    case $path === 'api/hfc/detail':
        require ROOT . '/api/HFC/detail_HFC_api.php';
        break;
    case $path === 'css/hfc':
        serve_file(ROOT . '/assets/css/HFC/detail_HFC.css', 'text/css; charset=utf-8');
        break;
    case $path === 'api/relo/area/opsi':
        require ROOT . '/api/RELO/area_opsi_RELO_api.php';
        break;
    case $path === 'api/relo/area':
        require ROOT . '/api/RELO/area_RELO_api.php';
        break;
    case $path === 'api/relo/detail':
        require ROOT . '/api/RELO/detail_RELO_api.php';
        break;
    case $path === 'css/relo':
        serve_file(ROOT . '/assets/css/RELO/detail_RELO.css', 'text/css; charset=utf-8');
        break;
    case $path === 'api/ringkasan':
        require ROOT . '/api/ringkasan_CORE_api.php';
        break;
    case $path === 'api/filter':
        require ROOT . '/api/filter.php';
        break;
    case $path === 'cek':
        require ROOT . '/api/cek.php';
        break;
    case $path === 'css':
        serve_file(ROOT . '/assets/css/style.css', 'text/css; charset=utf-8');
        break;
    case $path === 'favicon.ico':
        serve_file(ROOT . '/assets/img/favicon.ico', 'image/x-icon');
        break;
    case $path === 'favicon.png':
        serve_file(ROOT . '/assets/img/favicon.png', 'image/png');
        break;
    case $path === 'logo':
        serve_file(ROOT . '/assets/img/logo.png', 'image/png');
        break;
    case $path === 'robots.txt':
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /\n";
        exit;
    default:
        not_found();
}