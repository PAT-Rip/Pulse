<?php
/** @var array $filters */

$fields = b2s_area_fields();
?>
<section class="filter-panel area-filter-panel" aria-label="Area detail filter B2S">
  <form id="b2sAreaForm" method="get" action="<?= e(url('proyek/b2s/area')) ?>">
    <div class="filter-head">
      <div>
        <h2>Select area</h2>
        <p>Search and select an area, then display its construction details.</p>
      </div>
      <div class="filter-actions">
        <button type="button" class="btn-reset" id="b2sAreaReset">Reset</button>        
      </div>
    </div>

    <div class="area-filter-grid">
      <?php foreach ($fields as $key => $label):
          $nilai = (string) ($filters[$key] ?? '');
      ?>
      <div class="ac-field<?= $nilai !== '' ? ' terisi' : '' ?>" data-field="<?= e($key) ?>">
        <label for="ac_<?= e($key) ?>"><?= e($label) ?></label>
        <div class="ac-control">
          <input type="text"
                 id="ac_<?= e($key) ?>"
                 name="<?= e($key) ?>"
                 class="ac-text"
                 placeholder="Search <?= e(strtolower($label)) ?>..."
                 autocomplete="off"
                 spellcheck="false"
                 role="combobox"
                 aria-autocomplete="list"
                 aria-expanded="false"
                 aria-controls="ac_menu_<?= e($key) ?>"
                 value="<?= e($nilai) ?>">
          <button type="button" class="ac-clear" aria-label="Clear <?= e($label) ?>"<?= $nilai === '' ? ' hidden' : '' ?>>×</button>
          <div class="ac-menu" id="ac_menu_<?= e($key) ?>" role="listbox" hidden></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <p class="area-filter-hint">Type then select a suggestion. Empty filters are ignored.</p>
  </form>
</section>
