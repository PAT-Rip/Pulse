<?php
/** @var array $opsi */
/** @var array $kpi */

$aktif = $kpi['filter']['f1'] ?? [];
?>
<section class="filter-panel kpi-filter-panel" aria-label="Rebuild KPI detail filter">
  <form id="kpiForm" method="get" action="<?= e(url('proyek/rebuild/kpi')) ?>">
    <input type="hidden" name="filtered" value="1">
    <input type="hidden" name="kpi_type" value="<?= e($kpi['tipe']) ?>">
    <input type="hidden" name="source" value="<?= e($kpi['source']) ?>">

    <div class="filter-head">
      <div>
        <h2>Filter KPI</h2>
        <p>Select a year. All values in the pivot below follow this filter.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="kpiReset">Reset</button>
        <noscript><button type="submit" class="btn-apply">Apply</button></noscript>
      </div>
    </div>

    <div class="filter-grid">
      <details class="fgroup<?= $aktif ? ' aktif' : '' ?>" data-key="f1">
        <summary>
          <span class="flabel">Year</span>
        </summary>
        <div class="foptions">
          <?php foreach ($opsi['f1']['opsi'] as $o):
              $nilai = (string) $o['value'];
              $on    = in_array($nilai, $aktif, true);
          ?>
          <label class="fopt">
            <input type="checkbox" name="f1[]" value="<?= e($nilai) ?>"<?= $on ? ' checked' : '' ?>>
            <span><?= e($o['label']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </details>
    </div>
  </form>
</section>
