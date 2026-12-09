<?php
/** @var array $kecil */

$nilai     = (float) ($kecil['nilai'] ?? 0);
$total     = (float) ($kecil['total'] ?? 0);
$warna     = (string) ($kecil['warna'] ?? '#2D6A5F');
$label     = (string) ($kecil['label'] ?? '');
$persen    = $total > 0 ? $nilai / $total * 100 : 0.0;
$lingkaran = 2 * M_PI * 34;
$panjang   = $total > 0 ? $nilai / $total * $lingkaran : 0.0;
?>
<div class="relo-donut-mini">
  <svg class="relo-donut-mini-svg" viewBox="0 0 80 80" role="img"
       aria-label="<?= e($label . ': total ' . angka($total) . ' WO, ' . angka($nilai) . ' achieved (' . persen_teks($persen) . ' persen)') ?>">
    <circle class="relo-donut-track" cx="40" cy="40" r="34"></circle>
    <circle class="relo-donut-seg" cx="40" cy="40" r="34" transform="rotate(-90 40 40)"
            stroke="<?= e($warna) ?>"
            stroke-dasharray="<?= e(number_format($panjang, 2, '.', '')) ?> <?= e(number_format($lingkaran, 2, '.', '')) ?>"
            stroke-dashoffset="0"></circle>
    <text class="relo-donut-mini-total" x="40" y="41" text-anchor="middle"><?= e(angka($total)) ?></text>
    <text class="relo-donut-mini-sub" x="40" y="50" text-anchor="middle">TOTAL WO</text>
  </svg>
  <div class="relo-donut-mini-label">
    <i style="background:<?= e($warna) ?>" aria-hidden="true"></i><?= e($label) ?>
  </div>
  <div class="relo-donut-mini-pct"><?= angka($nilai) ?> WO achieved</div>
</div>