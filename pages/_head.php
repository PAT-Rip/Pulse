<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul ?? 'Dashboard') ?> – <?= e(config('nama_dashboard')) ?></title>
<meta name="description" content="<?= e(($judul ?? 'Dashboard') . ' – ' . config('nama_dashboard') . '. Achievement summary and construction project area details.') ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= e(aset_url('favicon.png', ROOT . '/assets/img/favicon.png')) ?>">
<link rel="icon" type="image/x-icon" href="<?= e(aset_url('favicon.ico', ROOT . '/assets/img/favicon.ico')) ?>">
<link rel="apple-touch-icon" href="<?= e(aset_url('favicon.png', ROOT . '/assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(aset_url('css', ROOT . '/assets/css/style.css')) ?>">
<?php foreach (($css_tambahan ?? []) as $css): ?>
<link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
</head>
<body>