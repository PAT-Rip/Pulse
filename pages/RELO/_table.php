<?php
/** @var array $tabel */

$bagian = $tabel['tabel'] ?? [];
?>
<section class="b2s-section relo-list" aria-label="List WO">
  <div class="b2s-section-head">
    <div>
      <h2>List WO</h2>
    </div>
    <span class="chip"><?= angka((float) ($tabel['total'] ?? 0)) ?> WO</span>
  </div>

  <?php if (!$bagian): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
    <?php foreach ($bagian as $bag): ?>
    <div class="relo-list-bagian">
      <div class="relo-list-judul">
        <h3><?= e($bag['judul'] ?? '') ?></h3>
        <span class="chip"><?= angka((float) ($bag['total'] ?? 0)) ?> WO</span>
      </div>

      <?php if (!($bag['baris'] ?? [])): ?>
        <p class="notice">No data for this filter.</p>
      <?php else: ?>
      <div class="table-scroll">
        <table class="dt dt-freeze relo-table">
          <thead>
            <tr>
              <?php foreach ($bag['kolom'] ?? [] as $kolom): ?>
                <th class="relo-kolom-<?= e($kolom['key']) ?>"><?= e($kolom['label']) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bag['baris'] ?? [] as $row): ?>
            <tr>
              <?php foreach ($bag['kolom'] ?? [] as $kolom): ?>
                <?php
                  $key   = (string) $kolom['key'];
                  $nilai = (string) ($row[$key] ?? '');
                  if ($nilai === '' && in_array($key, ['vendor', 'vendor_trenching', 'vendor_pulling'], true)) {
                      $nilai = 'NY Assign';
                  }
                ?>
                <td class="relo-kolom-<?= e($key) ?>"><?= e($nilai) ?></td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>