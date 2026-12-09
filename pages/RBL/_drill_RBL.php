<?php
/** @var array $hasil */

$f       = $hasil['filter'];
$r       = $hasil['ringkas'];
$detail  = $hasil['detail'];
$civil   = $hasil['civil'];
$sort    = $f['sort'];
$dir     = $f['dir'];
$dimensi = $hasil['dimensi_opsi'];

$tgl = function ($v): string {
    if ($v === null || $v === '') {
        return '';
    }
    $t = strtotime((string) $v);
    return $t ? date('d M Y', $t) : '';
};

$qty = function ($v): string {
    if ($v === null || $v === '') {
        return '–';
    }
    $teks = strtoupper(trim((string) $v));
    if ($teks === 'NO NEED') {
        return 'No Need';
    }
    if ($teks === 'EXISTING') {
        return 'Existing';
    }
    return number_format((float) str_replace(',', '', (string) $v), 0, ',', '.');
};

$prog = function ($v): string {
    if ($v === null || $v === '') {
        return '–';
    }
    return persen_teks(((float) $v) * 100) . '%';
};

$sortBtn = function (string $key, string $label) use ($sort, $dir): void {
    $aktif = $sort === $key;
    $next  = $aktif && $dir === 'desc' ? 'asc' : 'desc';
    ?>
    <button type="button" class="sort-btn<?= $aktif ? ' on' : '' ?>" data-sort="<?= e($key) ?>" data-dir="<?= e($next) ?>">
      <?= e($label) ?><?php if ($aktif): ?><span class="sort-arrow"><?= $dir === 'asc' ? '▲' : '▼' ?></span><?php endif; ?>
    </button>
    <?php
};

$tanggalAktif = 0;
foreach ($f['tanggal'] as $nilai) {
    $tanggalAktif += count($nilai);
}
?>
<div class="b2s-result-head drill-result-head">
  <div>
    <h2>Pivot results</h2>
    <p class="label"><?= e($hasil['periode']) ?></p>
  </div>
  <div class="b2s-head-chips">
    <span class="chip"><?= angka($r['area']) ?> area</span>
    <span class="chip"><?= angka($r['cluster']) ?> cluster</span>
    <span class="chip"><?= angka($r['hp']) ?> HP</span>
    <span class="chip">HP Type: <?= e($hasil['hp_label']) ?></span>
  </div>
</div>

<?php if ($f['row_status'] !== '' || $f['pivot'] || $tanggalAktif > 0): ?>
<div class="drill-konteks">
  <span class="drill-konteks-label">Konteks aktif</span>

  <?php if ($f['row_status'] !== ''): ?>
    <span class="chip chip-aktif">General status: <?= e($f['row_status']) ?></span>
  <?php endif; ?>

  <?php foreach ($f['pivot'] as $kolom => $nilai): ?>
    <span class="chip chip-aktif"><?= e($dimensi[$kolom] ?? $kolom) ?>: <?= e($nilai) ?></span>
  <?php endforeach; ?>

  <?php if ($tanggalAktif > 0): ?>
    <span class="chip chip-aktif"><?= angka($tanggalAktif) ?> date filters</span>
  <?php endif; ?>

  <?php if ($f['row_status'] !== '' || $f['pivot']): ?>
    <button type="button" class="chip chip-hapus" id="drillClearPivot">Clear pivot filter</button>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php foreach ($hasil['pivots'] as $p): ?>
<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2><?= e($p['judul']) ?></h2>
      <p class="label"><?= e($p['ket']) ?></p>
    </div>
    <span class="chip">Click a cell to filter</span>
  </div>

  <?php if (!$p['kolom'] || !$p['baris']): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-pivot">
      <thead>
        <tr>
          <th><?= e($p['barisLabel']) ?></th>
          <?php foreach ($p['kolom'] as $kolom): ?>
            <th class="num"><?= e($kolom['label']) ?></th>
          <?php endforeach; ?>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($p['baris'] as $row): ?>
        <tr>
          <td><?= e($row['status']) ?></td>
          <?php foreach ($p['kolom'] as $kolom):
              $nilai = (float) ($row['nilai'][$kolom['key']] ?? 0);
          ?>
            <td class="num">
              <?php if ($nilai > 0): ?>
                <button type="button" class="pivot-btn"
                        data-drill-row="<?= e($row['status']) ?>"
                        data-drill-col="<?= e($p['dimensi']) ?>"
                        data-drill-val="<?= e($kolom['label']) ?>"><?= angka($nilai) ?></button>
              <?php else: ?><?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="num strong">
            <?php if ((float) $row['total'] > 0): ?>
              <button type="button" class="pivot-btn"
                      data-drill-row="<?= e($row['status']) ?>"
                      data-drill-col="ALL"
                      data-drill-val="ALL"><?= angka($row['total']) ?></button>
            <?php else: ?>0<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td>Total</td>
          <?php foreach ($p['kolom'] as $kolom):
              $totalColumn = (float) ($p['total'][$kolom['key']] ?? 0);
          ?>
            <td class="num">
              <?php if ($totalColumn > 0): ?>
                <button type="button" class="pivot-btn"
                        data-drill-row="ALL"
                        data-drill-col="<?= e($p['dimensi']) ?>"
                        data-drill-val="<?= e($kolom['label']) ?>"><?= angka($totalColumn) ?></button>
              <?php else: ?>0<?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="num">
            <?php if ((float) $p['grand'] > 0): ?>
              <button type="button" class="pivot-btn"
                      data-drill-row="ALL"
                      data-drill-col="ALL"
                      data-drill-val="ALL"><?= angka($p['grand']) ?></button>
            <?php else: ?>0<?php endif; ?>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<section class="b2s-section drill-section">
  <div class="b2s-section-head">
    <div>
      <h2>Lists of Areas</h2>
      <p class="label">Area details matching the filters. Click a column header to sort.</p>
    </div>
    <span class="chip"><?= angka($r['area']) ?> area</span>
  </div>

  <?php if (!$detail['rows']): ?>
    <p class="notice">No areas match this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-drill">
      <thead>
        <tr>
          <th><?php $sortBtn('vendor', 'Vendor Activation'); ?></th>
          <th><?php $sortBtn('city', 'City'); ?></th>
          <th><?php $sortBtn('cluster', 'Cluster ID'); ?></th>
          <th>FDT ID</th>
          <th>Cluster Name</th>
          <th>Sub Status</th>
          <th>Flagging Project Type</th>
          <th class="num"><?php $sortBtn('progress', 'Progress'); ?></th>
          <th><?php $sortBtn('plan_skom', 'Plan SKOM'); ?></th>
          <th><?php $sortBtn('actual_skom', 'Actual SKOM'); ?></th>
          <th><?php $sortBtn('plan_start', 'Plan Start'); ?></th>
          <th><?php $sortBtn('actual_start', 'Actual Start'); ?></th>
          <th><?php $sortBtn('plan_finish', 'Plan Finish'); ?></th>
          <th><?php $sortBtn('actual_finish', 'Actual Finish'); ?></th>
          <th><?php $sortBtn('plan_ont', 'Plan ONT'); ?></th>
          <th><?php $sortBtn('actual_ont', 'Actual ONT'); ?></th>
          <th><?php $sortBtn('plan_abd', 'Plan Submit ABD'); ?></th>
          <th><?php $sortBtn('actual_abd', 'Actual Submit ABD'); ?></th>
          <th><?php $sortBtn('plan_doc', 'Plan Completing Doc'); ?></th>
          <th><?php $sortBtn('actual_doc', 'Actual Completing Doc'); ?></th>
          <th class="num">Area</th>
          <th class="num"><?php $sortBtn('hp', 'HP'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($detail['rows'] as $row): ?>
        <tr>
          <td><?= e($row['contractor_activation'] ?? '') ?></td>
          <td><?= e($row['city'] ?? '') ?></td>
          <td><?= e($row['cluster_id'] ?? '') ?></td>
          <td><?= e($row['fdt_id'] ?? '') ?></td>
          <td><?= e($row['cluster_name'] ?? '') ?></td>
          <td><?= e($row['sub_status'] ?? '') ?></td>
          <td><?= e($row['flagging_project_type'] ?? '') ?></td>
          <td class="num"><?= e($prog($row['prct_overall_progress'] ?? null)) ?></td>
          <td><?= e($tgl($row['plan_skom'] ?? null)) ?></td>
          <td><?= e($tgl($row['actual_skom'] ?? null)) ?></td>
          <td><?= e($tgl($row['plan_start'] ?? null)) ?></td>
          <td><?= e($tgl($row['actual_start'] ?? null)) ?></td>
          <td><?= e($tgl($row['plan_finish'] ?? null)) ?></td>
          <td><?= e($tgl($row['actual_finish'] ?? null)) ?></td>
          <td><?= e($tgl($row['plan_ont_checking_date'] ?? null)) ?></td>
          <td><?= e($tgl($row['ont_checking_date'] ?? null)) ?></td>
          <td><?= e($tgl($row['plan_submit_abd'] ?? null)) ?></td>
          <td><?= e($tgl($row['actual_submit_abd'] ?? null)) ?></td>
          <td><?= e($tgl($row['final_plan_submit_ar'] ?? null)) ?></td>
          <td><?= e($tgl($row['actual_completing_doc'] ?? null)) ?></td>
          <td class="num">1</td>
          <td class="num strong"><?= angka($row['hp_value'] ?? 0) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="20">Total</td>
          <td class="num"><?= angka($r['area']) ?></td>
          <td class="num"><?= angka($r['hp']) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php if ($detail['terpotong']): ?>
    <p class="notice">Showing the first 2,000 areas. Narrow the filters to see the rest.</p>
  <?php endif; ?>
  <?php endif; ?>
</section>

<section class="b2s-section drill-section">
  <div class="b2s-section-head">
    <div>
      <h2>Civil Works Details</h2>
      <p class="label">Civil works actuals per area (plan / actual).</p>
    </div>
    <span class="chip">Plan / Actual</span>
  </div>

  <?php if (!$civil['rows']): ?>
    <p class="notice">No civil works data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-drill dt-civil">
      <thead>
        <tr>
          <th>Contractor Activation</th>
          <th>Cluster ID</th>
          <th>Cluster Name</th>
          <th>Actual Start</th>
          <th class="num">Overall Progress</th>
          <th class="num">Plan Closure</th>
          <th class="num">Actual Closure</th>
          <th class="num">LM Plan Boring</th>
          <th class="num">LM Actual Boring</th>
          <th class="num">LM Plan Pole</th>
          <th class="num">LM Actual Pole</th>
          <th class="num">LM Plan Cable</th>
          <th class="num">LM Actual Cable</th>
          <th class="num">Feeder Plan Boring</th>
          <th class="num">Feeder Actual Boring</th>
          <th class="num">Feeder Plan Pole</th>
          <th class="num">Feeder Actual Pole</th>
          <th class="num">Feeder Plan Cable</th>
          <th class="num">Feeder Actual Cable</th>
          <th class="num">Plan FAT</th>
          <th class="num">Actual FAT</th>
          <th class="num">Actual FDT</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($civil['rows'] as $row): ?>
        <tr>
          <td><?= e($row['contractor_activation'] ?? '') ?></td>
          <td><?= e($row['cluster_id'] ?? '') ?></td>
          <td><?= e($row['cluster_name'] ?? '') ?></td>
          <td><?= e($tgl($row['act_start_min'] ?? null)) ?></td>
          <td class="num"><?= e($prog($row['prct_overall_progress'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['plan_closure_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['actual_closure_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['plan_boring_lm'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['actual_boring_lm'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['lm_plan_pole_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['lm_actual_pole_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['lm_plan_cable_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['lm_actual_cable_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['plan_boring_feeder'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['actual_boring_feeder'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['feeder_plan_pole_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['feeder_actual_pole_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['feeder_plan_cable_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['feeder_actual_cable_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['plan_fat_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['actual_fat_qty'] ?? null)) ?></td>
          <td class="num"><?= e($qty($row['actual_fdt_qty'] ?? null)) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($civil['terpotong']): ?>
    <p class="notice">Showing the first 1,000 areas in civil works.</p>
  <?php endif; ?>
  <?php endif; ?>
</section>
