<?php
/** @var array $filters */

$fields = dec_area_fields();
?>
<section class="filter-panel area-filter-panel" aria-label="Area detail filter Decarbonization">
  <form id="decAreaForm" method="get" action="<?= e(url('proyek/decarbonization/area')) ?>">
    <div class="filter-head">
      <div>
        <h2>Select area</h2>
        <p>Search by WO ID, Node ID, Cluster Name, or PID.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="decAreaReset">Reset</button>        
      </div>
    </div>

    <div class="area-filter-grid">
      <?php foreach ($fields as $key => $label):
          $nilai = (string) ($filters[$key] ?? '');
      ?>
      <div class="ac-field<?= $nilai !== '' ? ' terisi' : '' ?>" data-field="<?= e($key) ?>">
        <label for="dec_area_ac_<?= e($key) ?>"><?= e($label) ?></label>
        <div class="ac-control">
          <input type="text"
                 id="dec_area_ac_<?= e($key) ?>"
                 name="<?= e($key) ?>"
                 class="ac-text"
                 placeholder="Search <?= e(strtolower($label)) ?>..."
                 autocomplete="off"
                 spellcheck="false"
                 role="combobox"
                 aria-autocomplete="list"
                 aria-expanded="false"
                 aria-controls="dec_area_menu_<?= e($key) ?>"
                 value="<?= e($nilai) ?>">
          <button type="button" class="ac-clear" aria-label="Clear <?= e($label) ?>"<?= $nilai === '' ? ' hidden' : '' ?>>×</button>
          <div class="ac-menu" id="dec_area_menu_<?= e($key) ?>" role="listbox" hidden></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <p class="area-filter-hint">Type then select a suggestion. Empty filters are ignored.</p>
  </form>
</section>
