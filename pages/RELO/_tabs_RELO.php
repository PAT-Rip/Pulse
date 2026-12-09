<?php
$tab    = $tab ?? 'summary';
$region = $region ?? (string) config('relokasi_jabar')['region'];
?>
<nav class="b2s-tabs" aria-label="Relocation detail menu">
  <a class="b2s-tab<?= $tab === 'summary' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/relokasi', ['region' => $region])) ?>"<?= $tab === 'summary' ? ' aria-current="page"' : '' ?>>Summary</a>
  <a class="b2s-tab<?= $tab === 'area' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/relokasi/area', ['region' => $region])) ?>"<?= $tab === 'area' ? ' aria-current="page"' : '' ?>>Detail Area</a>
</nav>
