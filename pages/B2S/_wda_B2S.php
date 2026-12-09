<?php
/** @var array $wda */

$r = $wda['ringkas'];

$tgl = function ($v): string {
    if ($v === null || $v === '') {
        return '';
    }
    $t = strtotime((string) $v);
    return $t ? date('d M Y', $t) : '';
};

$num = function ($v): string {
    if ($v === null || $v === '') {
        return '';
    }
    return number_format((float) $v, 0, ',', '.');
};
?>
<div class="b2s-result-head">
  <div>
    <h2>Work Duration Analysis</h2>
    <p class="label"><?= e($wda['periode']) ?></p>
  </div>
  <div class="b2s-head-chips">
    <span class="chip"><?= angka($wda['total']['area']) ?> area</span>
    <span class="chip"><?= angka($wda['total']['hp']) ?> HP</span>
    <span class="chip">HP Type: <?= e($wda['hp_label']) ?></span>
  </div>
</div>

<section class="b2s-section drill-section">
  <div class="b2s-section-head">
    <div>
      <h2>Duration summary</h2>
      <p class="label">Average work duration at Construction Done status (Doc Completed).</p>
    </div>
    <span class="chip">AVG hari</span>
  </div>

  <div class="b2s-wda-cards">
    <article class="b2s-wda-card prep">
      <span class="b2s-wda-label">Preparation</span>
      <span class="b2s-wda-sub">Actual SKOM - Min Actual Start</span>
      <strong class="b2s-wda-value"><?= angka($r['preparation']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </article>
    <article class="b2s-wda-card cons">
      <span class="b2s-wda-label">Construction</span>
      <span class="b2s-wda-sub">Min Actual Start - Max Actual Finish</span>
      <strong class="b2s-wda-value"><?= angka($r['construction']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </article>
    <article class="b2s-wda-card doc">
      <span class="b2s-wda-label">Documentation</span>
      <span class="b2s-wda-sub">Max Actual Finish - Memo Date</span>
      <strong class="b2s-wda-value"><?= angka($r['documentation']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </article>
    <article class="b2s-wda-card proj">
      <span class="b2s-wda-label">Complete Project</span>
      <span class="b2s-wda-sub">Memo Date - Complete Project</span>
      <strong class="b2s-wda-value"><?= angka($r['compproj']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </article>
  </div>

  <p class="b2s-wda-note">
    HP Complete Project: <strong><?= angka($r['up_hp']) ?></strong> naik /
    <strong><?= angka($r['down_hp']) ?></strong> total.
  </p>
</section>

<section class="b2s-section drill-section">
  <div class="b2s-section-head">
    <div>
      <h2>Duration per contractor</h2>
      <p class="label">Preparation, construction, and documentation composition per contractor.</p>
    </div>
    <span class="chip">Hari</span>
  </div>

  <?php if (!$wda['bar']): ?>
    <p class="notice">No duration data per contractor for this filter.</p>
  <?php else: ?>
  <div class="b2s-wda-bars">
    <?php foreach ($wda['bar'] as $row): ?>
    <div class="b2s-wda-row">
      <div class="b2s-wda-row-head">
        <strong><?= e($row['contractor'] !== '' ? $row['contractor'] : '(No contractor)') ?></strong>
        <span><?= angka($row['total']) ?> hari</span>
      </div>
      <div class="b2s-stack" role="img"
           aria-label="Preparation <?= angka($row['prep']) ?> hari, Construction <?= angka($row['cons']) ?> hari, Documentation <?= angka($row['doc']) ?> hari">
        <?php if ($row['prep_pct'] > 0): ?>
          <span class="seg prep" style="width:<?= e(number_format((float) $row['prep_pct'], 2, '.', '')) ?>%" title="Preparation: <?= angka($row['prep']) ?> hari"></span>
        <?php endif; ?>
        <?php if ($row['cons_pct'] > 0): ?>
          <span class="seg cons" style="width:<?= e(number_format((float) $row['cons_pct'], 2, '.', '')) ?>%" title="Construction: <?= angka($row['cons']) ?> hari"></span>
        <?php endif; ?>
        <?php if ($row['doc_pct'] > 0): ?>
          <span class="seg doc" style="width:<?= e(number_format((float) $row['doc_pct'], 2, '.', '')) ?>%" title="Documentation: <?= angka($row['doc']) ?> hari"></span>
        <?php endif; ?>
      </div>
      <div class="b2s-wda-row-legend">
        <span><i class="dot prep"></i>Prep <?= angka($row['prep']) ?></span>
        <span><i class="dot cons"></i>Cons <?= angka($row['cons']) ?></span>
        <span><i class="dot doc"></i>Doc <?= angka($row['doc']) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>

<section class="b2s-section drill-section">
  <div class="b2s-section-head">
    <div>
      <h2>Lists of Areas</h2>
      <p class="label">Duration details per area with total HP.</p>
    </div>
    <span class="chip"><?= angka($wda['total']['area']) ?> rows</span>
  </div>

  <?php if (!$wda['detail']): ?>
    <p class="notice">No areas for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-drill dt-wda">
      <thead>
        <tr>
          <th>Contractor LM</th>
          <th>City</th>
          <th>Cluster ID</th>
          <th>FDT ID</th>
          <th>Cluster Name</th>
          <th>Actual SKOM</th>
          <th>Actual Start</th>
          <th class="num">Duration Preparation</th>
          <th>Actual Finish</th>
          <th class="num">Duration Construction</th>
          <th>Memo Date</th>
          <th class="num">Duration Documentation</th>
          <th>Complete Project</th>
          <th class="num">Duration Complete Project</th>
          <th class="num">Total Area</th>
          <th class="num">HP Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($wda['detail'] as $row): ?>
        <tr>
          <td><?= e($row['contractor_lm'] ?? '') ?></td>
          <td><?= e($row['city'] ?? '') ?></td>
          <td><?= e($row['cluster_id'] ?? '') ?></td>
          <td><?= e($row['fdt_id'] ?? '') ?></td>
          <td><?= e($row['cluster_name'] ?? '') ?></td>
          <td><?= e($tgl($row['actual_skom'] ?? null)) ?></td>
          <td><?= e($tgl($row['act_start_min'] ?? null)) ?></td>
          <td class="num"><?= e($num($row['duration_preparation_to_start'] ?? null)) ?></td>
          <td><?= e($tgl($row['act_finish_max'] ?? null)) ?></td>
          <td class="num"><?= e($num($row['duration_to_cons_done'] ?? null)) ?></td>
          <td><?= e($tgl($row['memo_date'] ?? null)) ?></td>
          <td class="num"><?= e($num($row['duration_cons_done_to_submission'] ?? null)) ?></td>
          <td><?= e($tgl($row['completing_project_date'] ?? null)) ?></td>
          <td class="num"><?= e($num($row['memo_date__to_complete_project'] ?? null)) ?></td>
          <td class="num">1</td>
          <td class="num"><?= angka($row['hp'] ?? 0) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="7">TOTAL</td>
          <td class="num"><?= angka($wda['total']['prep']) ?></td>
          <td></td>
          <td class="num"><?= angka($wda['total']['cons']) ?></td>
          <td></td>
          <td class="num"><?= angka($wda['total']['doc']) ?></td>
          <td></td>
          <td class="num"><?= angka($wda['total']['comp']) ?></td>
          <td class="num"><?= angka($wda['total']['area']) ?></td>
          <td class="num"><?= angka($wda['total']['hp']) ?></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php if ($wda['terpotong']): ?>
    <p class="notice">Showing the first 2,000 rows. Narrow the filters to see the rest.</p>
  <?php endif; ?>
  <?php endif; ?>
</section>
