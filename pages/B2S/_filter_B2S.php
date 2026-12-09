<?php
/** @var array $opsi */
/** @var array $filters */

$dipilih = function (string $key) use ($filters): array {
    if ($key === 'f16') {
        return [(string) ($filters['f16'] ?? 'final')];
    }
    return $filters[$key] ?? [];
};
?>
<section class="filter-panel" aria-label="B2S detail filter">
  <div class="filter-head">
    <div>
      <h2>Filter B2S</h2>
      <p>All values on this page follow the selected filters.</p>
    </div>
    <div class="filter-actions">
      <button type="button" class="btn-reset" id="b2sReset">Reset</button>    
    </div>
  </div>
  <div class="filter-grid">
    <?php foreach ($opsi as $key => $grupFilter):
        $aktif  = $dipilih($key);
        $single = ($grupFilter['tipe'] ?? 'multi') === 'single';
        $jumlah = count($aktif);
        $aktifGrup = $single
            ? (($aktif[0] ?? '') !== (string) ($grupFilter['opsi'][0]['value'] ?? '') ? 1 : 0)
            : $jumlah;
    ?>
    <details class="fgroup<?= $aktifGrup > 0 ? ' aktif' : '' ?>" data-key="<?= e($key) ?>">
      <summary>
        <span class="flabel"><?= e($grupFilter['label']) ?></span>
      </summary>
      <div class="foptions">
        <?php foreach ($grupFilter['opsi'] as $o):
            $nilai = (string) $o['value'];
            $on    = in_array($nilai, $aktif, true);
        ?>
        <label class="fopt">
          <input type="<?= $single ? 'radio' : 'checkbox' ?>"
                 name="<?= e($key) ?><?= $single ? '' : '[]' ?>"
                 value="<?= e($nilai) ?>"<?= $on ? ' checked' : '' ?>>
          <span><?= e($o['label']) ?></span>
        </label>
        <?php endforeach; ?>
      </div>
    </details>
    <?php endforeach; ?>
  </div>
</section>
