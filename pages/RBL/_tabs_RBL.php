<?php
$tab = $tab ?? 'summary';

$tahunTab = $tahunRingkas ?? '';
$bulanTab = $bulanRingkas ?? '';
$tautanSummary = url('proyek/rebuild', ['tahun' => $tahunTab, 'bulan' => $bulanTab]);
?>
<nav class="b2s-tabs" aria-label="Rebuild detail menu">
  <a class="b2s-tab<?= $tab === 'summary' ? ' aktif' : '' ?>"
     href="<?= e($tautanSummary) ?>"<?= $tab === 'summary' ? ' aria-current="page"' : '' ?>>Summary</a>
  <a class="b2s-tab<?= $tab === 'area' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/rebuild/area')) ?>"<?= $tab === 'area' ? ' aria-current="page"' : '' ?>>Detail Area</a>
</nav>
