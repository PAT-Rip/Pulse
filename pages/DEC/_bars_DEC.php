<?php
/** @var array $bar */

$segments = $bar['segments'] ?? [];
?>
<?php if (!$segments): ?>
  <p class="notice">No data for this filter.</p>
<?php else: ?>
<ul class="dec-status-bars">
  <?php foreach ($segments as $s):
      $persen = max(0.0, min(100.0, (float) $s['persen']));
  ?>
  <li class="dec-status-bar">
    <div class="dec-bar-meta">
      <span class="dec-bar-label" title="<?= e($s['label']) ?>"><?= e($s['label']) ?></span>
      <span class="dec-bar-angka">
        <strong><?= angka($s['nilai']) ?></strong>
        <em><?= e(persen_teks($persen)) ?>%</em>
      </span>
    </div>
    <div class="dec-bar-track" role="meter"
         aria-valuemin="0" aria-valuemax="100"
         aria-valuenow="<?= e(number_format($persen, 1, '.', '')) ?>"
         aria-label="<?= e($s['label'] . ': ' . angka($s['nilai']) . ' WO, ' . persen_teks($persen) . ' persen') ?>">
      <span class="dec-bar-fill" style="width:<?= e(number_format($persen, 1, '.', '')) ?>%;background:<?= e($s['warna']) ?>"></span>
    </div>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
