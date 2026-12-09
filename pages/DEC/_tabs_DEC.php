<?php
$tab = $tab ?? 'summary';
?>
<nav class="b2s-tabs" aria-label="Decarbonization detail menu">
  <a class="b2s-tab<?= $tab === 'summary' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/decarbonization')) ?>"<?= $tab === 'summary' ? ' aria-current="page"' : '' ?>>Summary</a>
  <a class="b2s-tab<?= $tab === 'area' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/decarbonization/area')) ?>"<?= $tab === 'area' ? ' aria-current="page"' : '' ?>>Detail Area</a>
</nav>
