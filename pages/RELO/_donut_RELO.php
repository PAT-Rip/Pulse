<?php
/** @var array $donut */

$total     = (float) ($donut['total'] ?? 0);
$segments  = $donut['segments'] ?? [];
$judul     = (string) ($donut['judul'] ?? '');
$lingkaran = 2 * M_PI * 34;
$awal      = 0.0;
?>
<?php if (!$segments): ?>
  <p class="notice">No data for this filter.</p>
<?php else: ?>
<div class="relo-donut-wrap">
  <svg class="relo-donut" viewBox="0 0 80 80" role="img"
       aria-label="<?= e($judul . ': ' . implode(', ', array_map(fn($s) => $s['label'] . ' ' . persen_teks((float) $s['persen']) . ' persen', $segments))) ?>">
    <circle class="relo-donut-track" cx="40" cy="40" r="34"></circle>
    <g transform="rotate(-90 40 40)">
      <?php foreach ($segments as $s):
          $panjang = $total > 0 ? (float) $s['nilai'] / $total * $lingkaran : 0.0;
          $dari     = $awal;
          $awal    += $panjang;
      ?>
      <circle class="relo-donut-seg" cx="40" cy="40" r="34"
              stroke="<?= e($s['warna']) ?>"
              stroke-dasharray="<?= e(number_format($panjang, 2, '.', '')) ?> <?= e(number_format($lingkaran, 2, '.', '')) ?>"
              stroke-dashoffset="<?= e(number_format(-$dari, 2, '.', '')) ?>"></circle>
      <?php endforeach; ?>
    </g>
    <text class="relo-donut-total" x="40" y="41" text-anchor="middle"><?= angka($total) ?></text>
    <text class="relo-donut-sub" x="40" y="51" text-anchor="middle">TOTAL</text>
  </svg>

  <ul class="relo-donut-legend">
    <?php foreach ($segments as $s): ?>
    <li>
      <i style="background:<?= e($s['warna']) ?>" aria-hidden="true"></i>
      <span><?= e($s['label']) ?></span>
      <strong><?= angka($s['nilai']) ?></strong>
      <span class="relo-leg-pct"><?= e(persen_teks((float) $s['persen'])) ?>%</span>
    </li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>
