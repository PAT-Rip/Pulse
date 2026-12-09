<?php
$tab = $tab ?? 'summary';

$tahunTab = $tahunRingkas ?? '';
$bulanTab = $bulanRingkas ?? '';
$tautanSummary = url('proyek/b2s', ['tahun' => $tahunTab, 'bulan' => $bulanTab]);
?>
<nav class="b2s-tabs" aria-label="B2S detail menu">
  <a class="b2s-tab<?= $tab === 'summary' ? ' aktif' : '' ?>"
     href="<?= e($tautanSummary) ?>"<?= $tab === 'summary' ? ' aria-current="page"' : '' ?>>Summary</a>
  <a class="b2s-tab<?= $tab === 'area' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/b2s/area')) ?>"<?= $tab === 'area' ? ' aria-current="page"' : '' ?>>Detail Area</a>
</nav>
