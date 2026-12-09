<?php
/**
 * Partial hasil Summary Rebuild (isi saja, TANPA _head/_nav/band/_foot).
 * Dipakai oleh pages/RBL/detail_RBL.php dan api/RBL/detail_RBL_api.php.
 *
 * @var array $data    hasil rbl_summary_data()
 * @var array $filters hasil rbl_parse_filters()
 * @var array $opsi    hasil rbl_filter_opsi() (opsional, dimuat bila kosong)
 */

$r         = $data['ringkasan'];
$chart     = $data['chart'];
$opsiChart = !empty($opsi) ? $opsi : rbl_filter_opsi();
$wda       = $data['wda'];
$barwda    = $data['barwda'];
$kpiLm     = $data['kpi_lm'];
$kpiFd     = $data['kpi_fd'];
$closing   = $data['closing'];

$tahunPilih = array_map('strval', $data['chart_tahun'] ?? []);
$bulanPilih = array_map('strval', $data['chart_bulan'] ?? []);

// Filter aktif ikut dibawa ke halaman detail lain (WDA, KPI).
$queryFilter = ['filtered' => '1'];
foreach ($filters as $k => $v) {
    if (is_array($v)) {
        if ($v) {
            $queryFilter[$k] = $v;
        }
    } elseif (is_scalar($v) && (string) $v !== '') {
        $queryFilter[$k] = (string) $v;
    }
}
$tautan = static function (string $path, array $extra = []) use ($queryFilter): string {
    return url($path, array_merge($queryFilter, $extra));
};

$lebar = static function ($persen): string {
    return number_format(max(0.0, min(100.0, (float) $persen)), 1, '.', '');
};

// Tabel pivot (sel bisa diklik -> halaman hasil/drill-down).
$pivotTabel = static function (array $p, string $judul, string $ket, string $dimensi, string $barisLabel): void {
    ?>
<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2><?= e($judul) ?></h2>
      <p class="label"><?= e($ket) ?></p>
    </div>
    <span class="chip">Click a cell to open details</span>
  </div>

  <?php if (!$p['kolom'] || !$p['baris']): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-pivot">
      <thead>
        <tr>
          <th><?= e($barisLabel) ?></th>
          <?php foreach ($p['kolom'] as $kolom): ?>
            <th class="num"><?= e($kolom['label']) ?></th>
          <?php endforeach; ?>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($p['baris'] as $i => $row): ?>
        <tr>
          <td><?= e($row['status']) ?></td>
          <?php foreach ($p['kolom'] as $kolom):
              $nilai = (float) ($row['nilai'][$kolom['key']] ?? 0);
          ?>
            <td class="num">
              <?php if ($nilai > 0): ?>
                <button type="button" class="pivot-btn"
                        data-drill-row="<?= e($row['status']) ?>"
                        data-drill-col="<?= e($dimensi) ?>"
                        data-drill-val="<?= e($kolom['label']) ?>"><?= angka($nilai) ?></button>
              <?php endif; ?>
            </td>
          <?php endforeach; ?>
          <td class="num strong">
            <?php $ind = $p['indikator'][$i] ?? null; ?>
            <?php if ($ind): ?>
              <span class="hp-indicator hp-<?= e($ind['arah']) ?>"><?= e($ind['teks']) ?></span>
            <?php endif; ?>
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
              $totalKolom = (float) ($p['total'][$kolom['key']] ?? 0);
          ?>
            <td class="num">
              <?php if ($totalKolom > 0): ?>
                <button type="button" class="pivot-btn"
                        data-drill-row="ALL"
                        data-drill-col="<?= e($dimensi) ?>"
                        data-drill-val="<?= e($kolom['label']) ?>"><?= angka($totalKolom) ?></button>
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
    <?php
};
?>
<div class="b2s-result-head">
  <div>
    <h2>Summary Rebuild</h2>
    <p class="label"><?= e($data['periode']) ?></p>
  </div>
  <div class="b2s-head-chips">
    <span class="chip"><?= angka($r['area']) ?> area</span>
    <span class="chip"><?= angka($r['cluster']) ?> cluster</span>
    <span class="chip"><?= angka($r['hp_total']) ?> HP</span>
    <span class="chip">HP Type: <?= e($data['hp_label']) ?></span>
  </div>
</div>

<div class="b2s-cards">
  <?php foreach ($data['kartu'] as $k): ?>
  <div class="b2s-card" style="--k:<?= e($k['warna']) ?>">
    <span class="b2s-card-label"><?= e($k['label']) ?></span>
    <span class="b2s-card-value"><?= angka($k['nilai']) ?></span>
    <span class="b2s-card-sub"><?= e($k['sub']) ?></span>
  </div>
  <?php endforeach; ?>
</div>

<section class="b2s-section b2s-chart-section">
  <div class="b2s-section-head">
    <div>
      <h2>Target vs Achievement</h2>
      <p class="label">Monthly target and achievement. The chart has its own year and month filter.</p>
    </div>
    <button type="button" class="b2s-ghost" id="rblChartFull" aria-pressed="false">Expand</button>
  </div>

  <div class="b2s-chart-grid">
    <div class="b2s-chart-filters">
      <span class="b2s-chart-filter-title">Chart filter</span>

      <details class="fgroup chart-group<?= $tahunPilih ? ' aktif' : '' ?>" data-key="chart_years">
        <summary><span class="flabel">Year</span></summary>
        <div class="foptions">
          <?php foreach ($opsiChart['f1']['opsi'] as $o):
              $nilai = (string) $o['value'];
          ?>
          <label class="fopt">
            <input type="checkbox" name="chart_years[]" value="<?= e($nilai) ?>"<?= in_array($nilai, $tahunPilih, true) ? ' checked' : '' ?>>
            <span><?= e($o['label']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </details>

      <details class="fgroup chart-group<?= $bulanPilih ? ' aktif' : '' ?>" data-key="chart_months">
        <summary><span class="flabel">Month</span></summary>
        <div class="foptions">
          <?php foreach ($opsiChart['f2']['opsi'] as $o):
              $nilai = (string) $o['value'];
          ?>
          <label class="fopt">
            <input type="checkbox" name="chart_months[]" value="<?= e($nilai) ?>"<?= in_array($nilai, $bulanPilih, true) ? ' checked' : '' ?>>
            <span><?= e($o['label']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </details>

      <p class="b2s-chart-filter-hint">Changing this filter only refreshes the chart.</p>
    </div>

    <div id="rblChartArea" class="b2s-chart-area">
      <?php include ROOT . '/pages/RBL/_chart_RBL.php'; ?>
    </div>
  </div>
</section>

<?php
$pivotTabel($data['pivot_tipe'], 'Construction Funnel per Area Type', 'HP per general status by area type.', 'flagging_project_type', 'General status');
$pivotTabel($data['pivot_kota'], 'Construction Funnel per City', 'HP per general status by city.', 'city', 'General status');
?>

<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2>Work Duration Analysis</h2>
      <p class="label">Average work duration at Construction Done status (Doc Completed). Click a card for details.</p>
    </div>
    <span class="chip">AVG hari</span>
  </div>

  <div class="b2s-wda-cards">
    <a class="b2s-wda-card prep" href="<?= e($tautan('proyek/rebuild/wda')) ?>">
      <span class="b2s-wda-label">Preparation</span>
      <span class="b2s-wda-sub">Actual SKOM - Min Actual Start</span>
      <strong class="b2s-wda-value"><?= angka($wda['preparation']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </a>
    <a class="b2s-wda-card cons" href="<?= e($tautan('proyek/rebuild/wda')) ?>">
      <span class="b2s-wda-label">Construction</span>
      <span class="b2s-wda-sub">Min Actual Start - Max Actual Finish</span>
      <strong class="b2s-wda-value"><?= angka($wda['construction']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </a>
    <a class="b2s-wda-card doc" href="<?= e($tautan('proyek/rebuild/wda')) ?>">
      <span class="b2s-wda-label">Documentation</span>
      <span class="b2s-wda-sub">Max Actual Finish - Memo Date</span>
      <strong class="b2s-wda-value"><?= angka($wda['documentation']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </a>
    <a class="b2s-wda-card proj" href="<?= e($tautan('proyek/rebuild/wda')) ?>">
      <span class="b2s-wda-label">Complete Project</span>
      <span class="b2s-wda-sub">Memo Date - Complete Project</span>
      <strong class="b2s-wda-value"><?= angka($wda['compproj']) ?></strong>
      <span class="b2s-wda-unit">hari (avg)</span>
    </a>
  </div>

  <p class="b2s-wda-note">
    HP Complete Project: <strong><?= angka($wda['up_hp']) ?></strong> naik /
    <strong><?= angka($wda['down_hp']) ?></strong> total.
  </p>
</section>

<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2>Duration per contractor</h2>
      <p class="label">Preparation, construction, and documentation composition per contractor.</p>
    </div>
    <span class="chip">Hari</span>
  </div>

  <?php if (!$barwda): ?>
    <p class="notice">No duration data per contractor for this filter.</p>
  <?php else: ?>
  <div class="b2s-wda-bars">
    <?php foreach ($barwda as $row): ?>
    <div class="b2s-wda-row">
      <div class="b2s-wda-row-head">
        <strong><?= e($row['contractor'] !== '' ? $row['contractor'] : '(No contractor)') ?></strong>
        <span><?= angka($row['total']) ?> hari</span>
      </div>
      <div class="b2s-stack" role="img"
           aria-label="Preparation <?= angka($row['prep']) ?> hari, Construction <?= angka($row['cons']) ?> hari, Documentation <?= angka($row['doc']) ?> hari">
        <?php if ($row['prep_pct'] > 0): ?>
          <span class="seg prep" style="width:<?= e($lebar($row['prep_pct'])) ?>%" title="Preparation: <?= angka($row['prep']) ?> hari"></span>
        <?php endif; ?>
        <?php if ($row['cons_pct'] > 0): ?>
          <span class="seg cons" style="width:<?= e($lebar($row['cons_pct'])) ?>%" title="Construction: <?= angka($row['cons']) ?> hari"></span>
        <?php endif; ?>
        <?php if ($row['doc_pct'] > 0): ?>
          <span class="seg doc" style="width:<?= e($lebar($row['doc_pct'])) ?>%" title="Documentation: <?= angka($row['doc']) ?> hari"></span>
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

<section class="b2s-section">
  <div class="b2s-section-head">
    <div>
      <h2>Key Performance Indicators</h2>
      <p class="label">Construction funnel achievement for Lastmile and Feeder, and project closing. Click a KPI card for the pivot details.</p>
    </div>
  </div>

  <div class="rbl-kpi-split">
    <?php foreach ([['lm', 'Lastmile', $kpiLm], ['fd', 'Feeder', $kpiFd]] as [$sumber, $namaSumber, $k]): ?>
    <div class="rbl-kpi-block">
      <div class="rbl-kpi-title"><?= e($namaSumber) ?></div>
      <div class="b2s-kpi-cards rbl-kpi-cards">
        <a class="b2s-kpi-card" href="<?= e($tautan('proyek/rebuild/kpi', ['kpi_type' => 'lv1', 'source' => $sumber])) ?>">
          <span class="b2s-kpi-label">KPI LV1</span>
          <span class="b2s-kpi-sub">BAST Approval</span>
          <strong class="b2s-kpi-value"><?= e(persen_teks((float) $k['kpi_1'])) ?>%</strong>
          <span class="b2s-kpi-track"><span style="width:<?= e($lebar($k['kpi_1'])) ?>%"></span></span>
          <span class="b2s-kpi-sub"><?= angka($k['done_hp']) ?> of <?= angka($k['total_hp']) ?> activity</span>
        </a>
        <a class="b2s-kpi-card lv2" href="<?= e($tautan('proyek/rebuild/kpi', ['kpi_type' => 'lv2', 'source' => $sumber])) ?>">
          <span class="b2s-kpi-label">KPI LV2</span>
          <span class="b2s-kpi-sub">BAST Approval</span>
          <strong class="b2s-kpi-value"><?= e(persen_teks((float) $k['kpi_2'])) ?>%</strong>
          <span class="b2s-kpi-track"><span style="width:<?= e($lebar($k['kpi_2'])) ?>%"></span></span>
          <span class="b2s-kpi-sub"><?= angka($k['done_lv2_hp']) ?> of <?= angka($k['total_lv2_hp']) ?> activity</span>
        </a>
        <a class="b2s-kpi-card baut" href="<?= e($tautan('proyek/rebuild/kpi', ['kpi_type' => 'baut', 'source' => $sumber])) ?>">
          <span class="b2s-kpi-label">KPI BAUT</span>
          <span class="b2s-kpi-sub">ATP Approval</span>
          <strong class="b2s-kpi-value"><?= e(persen_teks((float) $k['kpi_3'])) ?>%</strong>
          <span class="b2s-kpi-track"><span style="width:<?= e($lebar($k['kpi_3'])) ?>%"></span></span>
          <span class="b2s-kpi-sub"><?= angka($k['done_baut_hp']) ?> of <?= angka($k['total_baut_hp']) ?> HP</span>
        </a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="rbl-kpi-closing">
    <a class="b2s-kpi-card closing" href="<?= e($tautan('proyek/rebuild/kpi', ['kpi_type' => 'closing', 'source' => 'lm'])) ?>">
      <span class="b2s-kpi-label">Project Closing</span>
      <span class="b2s-kpi-sub">Activity completion</span>
      <strong class="b2s-kpi-value"><?= e(persen_teks((float) $closing['pct_big'])) ?>%</strong>
      <span class="b2s-kpi-track"><span style="width:<?= e($lebar($closing['pct_big'])) ?>%"></span></span>
      <span class="b2s-kpi-sub"><?= angka($closing['total_activity']) ?> of <?= angka($closing['total_project']) ?> activity</span>
    </a>
  </div>
</section>