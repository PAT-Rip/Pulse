<?php
/** @var array $filters */
/** @var array $opsi */

$sumber = (string) ($filters['sumber'] ?? 'all');
$region = $region ?? (string) ($filters['region'] ?? config('relokasi_jabar')['region']);
$sumberList = [
    'all'      => 'All',
    'backbone' => 'Backbone',
    'fishbone' => 'Fishbone',
];

$multi = [
    'vendor' => 'Vendor',
    'city'   => 'City',
    'type'   => 'Type',
    'phase'  => 'Phase',
    'status' => 'General status',
];
?>
<section class="filter-panel area-filter-panel relo-filter" aria-label="Relocation filter">
  <div class="filter-head">
    <div>
      <h2>Filter Relocation</h2>
      <p>All values on this page follow the selected filters.</p>
    </div>
    <div class="filter-actions">
      <a class="btn-reset" href="<?= e(url('proyek/relokasi', ['region' => $region])) ?>" id="reloReset">Reset</a>      
    </div>
  </div>

  <fieldset class="relo-source">
    <legend>Data source</legend>
    <div class="relo-source-tabs">
      <?php foreach ($sumberList as $nilai => $label): ?>
      <label class="relo-source-tab">
        <input type="radio" name="sumber" value="<?= e($nilai) ?>"<?= $sumber === $nilai ? ' checked' : '' ?>>
        <span><?= e($label) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
  </fieldset>

  <div class="filter-grid">
    <?php foreach ($multi as $key => $label):
        $dipilih = $filters[$key] ?? [];
    ?>
    <details class="fgroup<?= $dipilih ? ' aktif' : '' ?>" data-key="<?= e($key) ?>">
      <summary><span class="flabel"><?= e($label) ?></span></summary>
      <div class="foptions">
        <?php foreach ($opsi[$key] ?? [] as $o):
            $nilai = (string) $o['value'];
        ?>
        <label class="fopt">
          <input type="checkbox" name="<?= e($key) ?>[]" value="<?= e($nilai) ?>"<?= in_array($nilai, $dipilih, true) ? ' checked' : '' ?>>
          <span><?= e($o['label']) ?></span>
        </label>
        <?php endforeach; ?>
        <?php if (!($opsi[$key] ?? [])): ?>
          <span class="fopt-kosong">No options</span>
        <?php endif; ?>
      </div>
    </details>
    <?php endforeach; ?>
  </div>
</section>
