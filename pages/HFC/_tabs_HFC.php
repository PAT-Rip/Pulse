<?php
$tab = $tab ?? 'summary';
?>
<nav class="b2s-tabs" aria-label="HFC Dismantle detail menu">
  <a class="b2s-tab<?= $tab === 'summary' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/hfc-dismantle')) ?>"<?= $tab === 'summary' ? ' aria-current="page"' : '' ?>>Summary</a>
  <a class="b2s-tab<?= $tab === 'area' ? ' aktif' : '' ?>"
     href="<?= e(url('proyek/hfc-dismantle/area')) ?>"<?= $tab === 'area' ? ' aria-current="page"' : '' ?>>Detail Area</a>
</nav>
