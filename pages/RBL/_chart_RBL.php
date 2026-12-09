<?php
/** @var array $chart */
$bulan     = $chart['bulan'] ?? [];
$target    = $chart['target'] ?? [];
$capaian   = $chart['achievement'] ?? [];
$maks      = 0.0;

foreach ($target as $i => $v) {
    $maks = max($maks, (float) $v, (float) ($capaian[$i] ?? 0));
}

$tinggi = function ($nilai) use ($maks): float {
    $nilai = (float) $nilai;
    if ($maks <= 0 || $nilai <= 0) {
        return 0.0;
    }
    return max(2.0, round($nilai / $maks * 100, 1));
};

$label = function (string $nama): string {
    return substr($nama, 0, 3);
};
?>
<div class="b2s-chart-summary">
  <?= ring_svg((float) ($chart['success_rate'] ?? 0), 118) ?>
  <div class="b2s-chart-meta">
    <div class="b2s-chart-stat">
      <span class="label">Target</span>
      <strong><?= angka($chart['total_target'] ?? 0) ?></strong>
    </div>
    <div class="b2s-chart-stat">
      <span class="label">Achievement</span>
      <strong><?= angka($chart['total_achievement'] ?? 0) ?></strong>
    </div>
    <div class="b2s-chart-stat">
      <span class="label">Success rate</span>
      <strong><?= e(persen_teks((float) ($chart['success_rate'] ?? 0))) ?>%</strong>
    </div>
  </div>
</div>

<div class="b2s-chart-legend" aria-hidden="true">
  <span><i class="dot target"></i>Target</span>
  <span><i class="dot capaian"></i>Achievement</span>
</div>

<div class="b2s-bars" role="group" aria-label="Monthly target and achievement chart">
  <?php foreach ($bulan as $i => $nama):
      $nilaiTarget  = (float) ($target[$i] ?? 0);
      $nilaiAchievement = (float) ($capaian[$i] ?? 0);
      $tipTarget = 'Target ' . $nama . ': ' . angka($nilaiTarget);
      $tipAchievement = 'Achievement ' . $nama . ': ' . angka($nilaiAchievement);
  ?>
  <div class="b2s-bar-col">
    <div class="b2s-bar-pair">
      <span class="b2s-bar target"
            style="height:<?= e(number_format($tinggi($nilaiTarget), 1, '.', '')) ?>%"
            tabindex="0"
            aria-label="<?= e($tipTarget) ?>"
            data-tip="<?= e($tipTarget) ?>"></span>
      <span class="b2s-bar capaian"
            style="height:<?= e(number_format($tinggi($nilaiAchievement), 1, '.', '')) ?>%"
            tabindex="0"
            aria-label="<?= e($tipAchievement) ?>"
            data-tip="<?= e($tipAchievement) ?>"></span>
    </div>
    <span class="b2s-bar-label"><?= e($label($nama)) ?></span>
  </div>
  <?php endforeach; ?>
</div>
