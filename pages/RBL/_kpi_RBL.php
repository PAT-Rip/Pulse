<?php
/**
 * Partial hasil KPI detail Rebuild (isi saja, TANPA _head/_nav/band/_foot).
 * Dipakai oleh pages/RBL/kpi_RBL.php dan api/RBL/kpi_RBL_api.php.
 *
 * @var array $kpi hasil rbl_kpi_detail_data()
 */

$namaSumber = ($kpi['source'] ?? 'lm') === 'fd' ? 'Feeder' : 'Lastmile';

$persen = static function ($v): string {
    return $v === null ? '–' : persen_teks((float) $v) . '%';
};
?>
<div class="b2s-result-head">
  <div>
    <h2><?= e($kpi['judul']) ?></h2>
    <p class="label">Source: <?= e($kpi['sumber']) ?> · Year: <?= e($kpi['tahun']) ?></p>
  </div>
  <div class="b2s-head-chips">
    <span class="chip"><?= e($namaSumber) ?></span>
    <span class="chip"><?= angka($kpi['grand']) ?> <?= e($kpi['satuan']) ?></span>
    <span class="chip">Success rate: <?= e($persen($kpi['grand_sukses'])) ?></span>
  </div>
</div>

<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2>KPI pivot</h2>
      <p class="label">Status per month. The success rate follows the successful statuses of this KPI.</p>
    </div>
    <span class="chip"><?= e($kpi['satuan']) ?></span>
  </div>

  <?php if (!$kpi['kolom'] || !$kpi['baris']): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-pivot">
      <thead>
        <tr>
          <th>Status</th>
          <?php foreach ($kpi['kolom'] as $bulan): ?>
            <th class="num"><?= e($bulan) ?></th>
          <?php endforeach; ?>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($kpi['baris'] as $row): ?>
        <tr>
          <td><?= e($row['label']) ?></td>
          <?php foreach ($kpi['kolom'] as $bulan):
              $nilai = (float) ($row['nilai'][$bulan] ?? 0);
          ?>
            <td class="num"><?= $nilai != 0.0 ? angka($nilai) : '' ?></td>
          <?php endforeach; ?>
          <td class="num strong"><?= angka($row['total']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>Total</td>
          <?php foreach ($kpi['kolom'] as $bulan): ?>
            <td class="num"><?= angka($kpi['total'][$bulan] ?? 0) ?></td>
          <?php endforeach; ?>
          <td class="num"><?= angka($kpi['grand']) ?></td>
        </tr>
        <tr class="total-row">
          <td>Success rate</td>
          <?php foreach ($kpi['kolom'] as $bulan): ?>
            <td class="num"><?= e($persen($kpi['sukses'][$bulan] ?? null)) ?></td>
          <?php endforeach; ?>
          <td class="num"><?= e($persen($kpi['grand_sukses'])) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>
</section>