<?php
/** @var array $filters */
/** @var array $opsi */

$multi = [
    'vendor'        => 'Vendor',
    'region'        => 'Region',
    'general_status'=> 'General status',
    'sub_status'    => 'Sub status',
];
?>
<section class="filter-panel area-filter-panel" aria-label="Decarbonization detail filter">
  <div class="filter-head">
    <div>
      <h2>Decarbonization Filter</h2>
      <p>All values on this page follow the selected filters.</p>
    </div>
    <div class="filter-actions">
      <button type="button" class="btn-reset" id="decReset">Reset</button>      
    </div>
  </div>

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