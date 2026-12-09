<?php
/** @var array $filters */

$fields = relo_area_fields();
?>
<section class="filter-panel area-filter-panel relo-filter" aria-label="Relocation area detail filter">
  <form id="reloAreaForm" method="get" action="<?= e(url('proyek/relokasi/area')) ?>">
    <input type="hidden" name="region" value="<?= e((string) ($filters['region'] ?? '')) ?>">
    <input type="hidden" name="exact" value="<?= e((string) ($filters['exact'] ?? '')) ?>">

    <div class="filter-head">
      <div>
        <h2>Select area</h2>
        <p>Search by WO ID, Road Segment, or PID.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="reloAreaReset">Reset</button>        
      </div>
    </div>

    <div class="area-filter-grid">
      <?php foreach ($fields as $key => $label):
          $nilai = (string) ($filters[$key] ?? '');
      ?>
      <div class="ac-field<?= $nilai !== '' ? ' terisi' : '' ?>" data-field="<?= e($key) ?>">
        <label for="relo_area_ac_<?= e($key) ?>"><?= e($label) ?></label>
        <div class="ac-control">
          <input type="text"
                 id="relo_area_ac_<?= e($key) ?>"
                 name="<?= e($key) ?>"
                 class="ac-text"
                 placeholder="Search <?= e(strtolower($label)) ?>..."
                 autocomplete="off"
                 spellcheck="false"
                 role="combobox"
                 aria-autocomplete="list"
                 aria-expanded="false"
                 aria-controls="relo_area_menu_<?= e($key) ?>"
                 value="<?= e($nilai) ?>">
          <button type="button" class="ac-clear" aria-label="Clear <?= e($label) ?>"<?= $nilai === '' ? ' hidden' : '' ?>>×</button>
          <div class="ac-menu" id="relo_area_menu_<?= e($key) ?>" role="listbox" hidden></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <p class="area-filter-hint">Type then select a suggestion. Road Segments and PIDs can match multiple WOs; select one WO ID from the list to open area details.</p>
  </form>
</section>