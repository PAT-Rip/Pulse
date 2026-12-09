<?php
declare(strict_types=1);

ini_set('display_errors', config('debug') ? '1' : '0');   // detail error hanya tampil saat debug
error_reporting(E_ALL);
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header_remove('X-Powered-By');

require __DIR__ . '/database.php';
require ROOT . '/api/queries_CORE_api.php';

function config(string $key)
{
    static $cfg = null;
    $cfg ??= require __DIR__ . '/config.php';
    return $cfg[$key];
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = '', array $query = []): string
{
    $u = BASE_URL . '/' . ltrim($path, '/');
    $q = array_filter($query, fn($v) => $v !== '');
    return $q ? $u . '?' . http_build_query($q) : $u;
}

// URL aset dengan penanda versi agar perubahan CSS langsung terpakai.
function aset_url(string $path, ?string $file = null): string
{
    $file = $file ?? ROOT . '/assets/' . ltrim($path, '/');
    $u    = url($path);
    if (is_file($file)) {
        $u .= (strpos($u, '?') === false ? '?' : '&') . 'v=' . filemtime($file);
    }
    return $u;
}

function page(string $name, array $vars = []): void
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
    }
    extract($vars, EXTR_SKIP);
    require ROOT . '/pages/' . $name . '.php';
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function not_found(): void
{
    http_response_code(404);
    echo '<!doctype html><meta charset="utf-8"><title>Not found</title><p>Page not found.</p>';
}

function serve_file(string $file, string $mime): void
{
    if (!is_file($file)) {
        not_found();
        return;
    }
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=3600');
    readfile($file);
}

function angka($n): string
{
    return number_format((float) $n, 0, ',', '.');
}

function persen_teks(float $p): string
{
    return rtrim(rtrim(number_format($p, 1, ',', ''), '0'), ',');
}

function ring_svg(float $persen, int $size = 140): string
{
    $dash = round(max(0, min(100, $persen)) / 100 * 213.63, 1);
    $t = e(persen_teks($persen));
    return '<svg class="ring" width="' . $size . '" height="' . $size . '" viewBox="0 0 80 80" role="img" aria-label="Achievement ' . $t . ' percent">'
        . '<circle class="ring-track" cx="40" cy="40" r="34"/>'
        . '<circle class="ring-bar" cx="40" cy="40" r="34" stroke-dasharray="' . $dash . ' 213.63" transform="rotate(-90 40 40)"/>'
        . '<text x="40" y="46" text-anchor="middle">' . $t . '%</text></svg>';
}
