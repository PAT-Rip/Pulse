<?php
/** @var array $pivot */

$grand     = (float) ($pivot['grand'] ?? 0);
$pivotKey  = $pivotKey ?? 'vendor';
$statusKey = $statusKey ?? 'status';

// Placeholder "(No status)" tidak punya nilai filter yang valid.
$statusBisa = static function (string $status): bool {
    return !in_array(trim($status), ['(No status)', '(Tanpa status)'], true);
};
$kolomBisa = static function (string $label): bool {
    return !in_array(trim($label), ['(No region)', '(No status)'], true);
};
?>
<section class="b2s-section relo-pivot">
  <div class="b2s-section-head">
    <div>
      <h2>General Status (Vendor)</h2>
    </div>
  </div>

  <?php if (!($pivot['kolom'] ?? []) || !($pivot['baris'] ?? [])): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-pivot">
      <thead>
        <tr>
          <th>General status / status_bb</th>
          <?php foreach ($pivot['kolom'] as $kolom): ?>
            <th class="num"><?= e($kolom['tampil'] ?? $kolom['label']) ?></th>
          <?php endforeach; ?>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pivot['baris'] as $row):
            $rowBisa = $statusBisa((string) $row['status']);
        ?>
        <tr>
          <td><?= e($row['status']) ?></td>
          <?php foreach ($pivot['kolom'] as $kolom):
              $nilai = (float) ($row['nilai'][$kolom['key']] ?? 0);
              $bisa  = $rowBisa && $kolomBisa((string) $kolom['label']);
          ?>
            <td class="num">
              <?php if ($nilai > 0 && $bisa): ?>
                <?php $pivotVal = (($kolom['label'] ?? '') === 'NY Assign') ? '__null__' : (string) $kolom['label']; ?>
                <button type="button" class="pivot-btn"
                        data-pivot-key="<?= e($pivotKey) ?>"
                        data-pivot-val="<?= e($pivotVal) ?>"
                        data-pivot-status="<?= e($row['status']) ?>"
                        data-pivot-status-key="<?= e($statusKey) ?>"
                        title="Filter <?= e($row['status']) ?> for <?= e($kolom['label']) ?>"><?= angka($nilai) ?></button>
              <?php elseif ($nilai > 0): ?>
                <?= angka($nilai) ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="num strong">
            <?php if ((float) $row['total'] > 0 && $rowBisa): ?>
              <button type="button" class="pivot-btn"
                      data-pivot-status="<?= e($row['status']) ?>"
                      data-pivot-status-key="<?= e($statusKey) ?>"
                      title="Filter <?= e($row['status']) ?>"><?= angka($row['total']) ?></button>
            <?php else: ?>
              <?= angka($row['total']) ?>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>Total</td>
          <?php foreach ($pivot['kolom'] as $kolom):
              $totalColumn = (float) ($pivot['total'][$kolom['key']] ?? 0);
              $bisa        = $kolomBisa((string) $kolom['label']);
          ?>
            <td class="num">
              <?php if ($totalColumn > 0 && $bisa): ?>
                <?php $pivotVal = (($kolom['label'] ?? '') === 'NY Assign') ? '__null__' : (string) $kolom['label']; ?>
                <button type="button" class="pivot-btn"
                        data-pivot-key="<?= e($pivotKey) ?>"
                        data-pivot-val="<?= e($pivotVal) ?>"
                        title="Filter <?= e($kolom['label']) ?>"><?= angka($totalColumn) ?></button>
              <?php else: ?>
                <?= $totalColumn > 0 ? angka($totalColumn) : '' ?>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="num"><?= angka($grand) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>
</section>