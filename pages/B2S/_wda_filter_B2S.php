<?php
/** @var array $opsi */
/** @var array $wda */

$f     = $wda['filter'];
$aktif = $f['f5'] ?? [];
$kunci = ['f1', 'f2', 'f3', 'f4', 'f6', 'f7', 'f8', 'f9', 'f10', 'f11', 'f12', 'f13', 'f14', 'f15'];
?>
<section class="filter-panel wda-filter-panel" aria-label="B2S WDA detail filter">
  <form id="wdaForm" method="get" action="<?= e(url('proyek/b2s/wda')) ?>">
    <input type="hidden" name="filtered" value="1">
    <input type="hidden" name="f16" value="<?= e($f['f16'] ?? 'final') ?>">

    <?php foreach ($kunci as $k): ?>
      <?php foreach (($f[$k] ?? []) as $v): ?>
        <input type="hidden" name="<?= e($k) ?>[]" value="<?= e($v) ?>">
      <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="filter-head">
      <div>
        <h2>Contractor filter</h2>
        <p>This filter affects the summary, charts, and area list below.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="wdaReset">Reset</button>
        <noscript><button type="submit" class="btn-apply">Apply</button></noscript>
      </div>
    </div>

    <div class="filter-grid">
      <details class="fgroup<?= $aktif ? ' aktif' : '' ?>" data-key="f5">
        <summary>
          <span class="flabel">Contractor</span>
        </summary>
        <div class="foptions">
          <?php foreach ($opsi['f5']['opsi'] as $o):
              $nilai = (string) $o['value'];
              $on    = in_array($nilai, $aktif, true);
          ?>
          <label class="fopt">
            <input type="checkbox" name="f5[]" value="<?= e($nilai) ?>"<?= $on ? ' checked' : '' ?>>
            <span><?= e($o['label']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </details>
    </div>
  </form>
</section>
