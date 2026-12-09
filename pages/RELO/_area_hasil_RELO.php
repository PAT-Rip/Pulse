<?php
/** @var array $hasil */

$mode   = $hasil['mode'] ?? 'idle';
$total  = (float) ($hasil['total'] ?? 0);
$baris  = $hasil['baris'] ?? [];
$region = $region ?? (string) ($filters['region'] ?? config('relokasi_jabar')['region']);

$lebar = static function (float $nilai): string {
    return number_format(max(0.0, min(100.0, $nilai * 100)), 2, '.', '');
};

$track = static function (array $bar) use ($lebar): string {
    $isi = (float) ($bar['nilai'] ?? 0);
    return '<div class="area-track"><div class="relo-bagian" style="width:100%">'
        . '<span style="width:' . e($lebar($isi)) . '%;background:' . e((string) ($bar['warna'] ?? '#36b9cc'))
        . '" title="' . e((string) $bar['label'] . ' ' . (string) $bar['tampil']) . '"></span>'
        . '</div></div>';
};
?>
<?php if ($mode === 'idle'): ?>
  <section class="b2s-section area-empty relo-area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>Area details</h2>
        <p class="label">Select at least one filter to start.</p>
      </div>
    </div>
    <p class="notice">Use WO ID, Road Segment, or PID to display area details.</p>
  </section>

<?php elseif ($mode === 'empty'): ?>
  <section class="b2s-section area-empty relo-area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>No areas</h2>
        <p class="label">No areas match the selected filters.</p>
      </div>
    </div>
    <p class="notice">Try removing some filters or using another keyword.</p>
  </section>

<?php elseif ($mode === 'detail'): $d = $hasil['detail']; ?>
  <section class="b2s-section area-head-section relo-area-head">
    <div class="b2s-section-head">
      <div>
        <h2><?= e($d['judul']) ?></h2>
        <p class="label"><?= e($d['wo_id']) ?></p>
      </div>
      <div class="area-chips">
        <?php foreach ($d['chips'] as $chip): ?>
        <span class="chip"><?= e($chip) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <a class="relo-area-kembali"
       href="<?= e(url('proyek/relokasi/area', ['region' => $region])) ?>"
       data-kembali-area>&larr; Back to area list</a>
  </section>

  <?php ob_start(); ?>
    <section class="b2s-section relo-area-info">
      <div class="b2s-section-head">
        <div>
          <h2>Area details</h2>
          <p class="label">General information for the selected area.</p>
        </div>
      </div>
      <dl class="area-grid">
        <?php foreach ($d['info'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>
  <?php $infoHtml = (string) ob_get_clean(); ?>

  <?php $backbone = (($d['sumber'] ?? 'fishbone') === 'backbone'); ?>
  <?php $p = $d['progres']; ?>
  <div class="relo-area-detail-grid">
    <div class="relo-area-kiri">
    <?= $infoHtml ?>

    <section class="b2s-section relo-area-progress-table">
      <div class="b2s-section-head">
        <div>
          <h2>Construction progress</h2>
          <p class="label"><?= $backbone ? 'Plan, actual per cable capacity, total actual, and progress percentage.' : 'Estimate, actual, and progress percentage per scope.' ?></p>
        </div>
      </div>
      <?php if ($backbone): $bar = $p['fisik'][0]; ?>
      <div class="relo-bb-ringkas">
        <div class="relo-bb-angka">
          <span>Plan</span>
          <strong><?= e($bar['est_tampil']) ?></strong>
        </div>
        <div class="relo-bb-angka">
          <span>Total actual</span>
          <strong><?= e($bar['act_tampil']) ?></strong>
        </div>
      </div>

      <div class="relo-bb-progress">
        <div class="relo-bb-progress-head">
          <span>Percentage</span>
          <strong><?= e($bar['tampil']) ?></strong>
        </div>
        <div class="relo-bb-track" role="img" aria-label="Progress <?= e($bar['tampil']) ?>">
          <span style="width:<?= e($lebar((float) $bar['nilai'])) ?>%"></span>
        </div>
      </div>

      <p class="relo-bb-sub">Actual per cable capacity</p>
      <div class="relo-bb-kap-wrap">
        <div class="relo-bb-kap">
          <?php foreach ($bar['caps'] as $cap): ?>
          <div class="relo-bb-kotak<?= $cap['tampil'] === '-' ? ' kosong' : '' ?>">
            <span><?= e($cap['label']) ?></span>
            <strong><?= e($cap['tampil']) ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="table-scroll">
        <table class="dt dt-progress">
          <thead>
            <tr>
              <th>Scope</th>
              <th class="num">Estimate</th>
              <th class="num">Actual</th>
              <th class="num">Percentage</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($p['fisik'] as $bar): ?>
            <tr>
              <td class="strong"><?= e($bar['label']) ?></td>
              <td class="num"><?= e($bar['est_tampil']) ?></td>
              <td class="num"><?= e($bar['act_tampil']) ?></td>
              <td class="num"><?= e($bar['tampil']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </section>

    <?php if ($backbone): ?>
    <div class="relo-bb-info-wrap">
    <div class="relo-bb-info-pair">
    <section class="b2s-section relo-area-info relo-area-konstruksi-bb">
      <div class="b2s-section-head">
        <div>
          <h2>Construction Information</h2>
          <p class="label">Planned and actual work schedule.</p>
        </div>
      </div>
      <dl class="area-grid">
        <?php foreach ($d['konstruksi_info'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>

    <section class="b2s-section relo-area-info relo-area-dokumen">
      <div class="b2s-section-head">
        <div>
          <h2>Document Information</h2>
          <p class="label">Document dates for the selected area.</p>
        </div>
      </div>
      <dl class="area-grid">
        <?php foreach ($d['dokumen'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>
    </div>
    </div>
    <?php endif; ?>
    </div>

    <section class="b2s-section relo-area-progress">
      <div class="b2s-section-head">
        <div>
          <h2>Progress</h2>
          <p class="label">Breakdown of Overall Progress into Construction Progress and Document Information.</p>
        </div>
      </div>

      <div class="relo-progress-total">
        <div>
          <span>Overall Progress</span>
          <strong><?= e(relo_area_angka2((float) $p['overall'])) ?>%</strong>
        </div>
        <p>85% Construction Progress + 15% Document Information</p>
      </div>

      <div class="relo-progress-group">
        <div class="relo-progress-group-head">
          <h3>Construction Progress</h3>
          <span>85%</span>
        </div>
        <div class="area-bars">
          <?php foreach ($p['fisik'] as $bar): ?>
          <div class="area-bar">
            <div class="area-bar-head">
              <b><?= e($bar['label']) ?></b>
              <strong><?= e($bar['tampil']) ?></strong>
            </div>
            <?= $track($bar) ?>
            <small class="relo-bar-ket"><?= e($bar['ket']) ?></small>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="relo-progress-subtotal">
          Subtotal Construction <strong><?= e(relo_area_angka2((float) $p['sub_fisik'])) ?>%</strong>
          of a maximum of <?= e(relo_area_angka2((float) $p['maks_fisik'])) ?>%
        </p>
      </div>

      <div class="relo-progress-group">
        <div class="relo-progress-group-head">
          <h3>Document Information</h3>
          <span>15%</span>
        </div>
        <div class="area-bars">
          <?php foreach ($p['dokumen'] as $bar): ?>
          <div class="area-bar">
            <div class="area-bar-head">
              <b><?= e($bar['label']) ?></b>
              <strong><?= e($bar['tampil']) ?></strong>
            </div>
            <?= $track($bar) ?>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="relo-progress-subtotal">
          Subtotal Document Information <strong><?= e(relo_area_angka2((float) $p['sub_dokumen'])) ?>%</strong>
          of a maximum of <?= e(relo_area_angka2((float) $p['maks_dokumen'])) ?>%
        </p>
      </div>

      <p class="area-legend relo-area-legend">
        <?php foreach (array_merge($p['fisik'], $p['dokumen']) as $bar): ?>
        <span>
          <i class="dot" style="background:<?= e($bar['warna']) ?>"></i>
          <?= e($bar['label']) ?> <?= e(relo_area_angka2((float) $bar['bobot'])) ?>%
        </span>
        <?php endforeach; ?>
      </p>
    </section>
  </div>

  <?php if (!$backbone): ?>
  <div class="relo-area-cards">
    <section class="b2s-section relo-area-konstruksi">
      <div class="b2s-section-head">
        <div>
          <h2>Construction Information</h2>
          <p class="label">Planned and actual schedule per work item.</p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="dt dt-progress">
          <thead>
            <tr>
              <th>Work</th>
              <th>Plan Start</th>
              <th>Actual Start</th>
              <th>Plan Finish</th>
              <th>Actual Finish</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($d['konstruksi'] as $row): ?>
            <tr>
              <td class="strong"><?= e($row['label']) ?></td>
              <td><?= e($row['plan_start']) ?></td>
              <td><?= e($row['actual_start']) ?></td>
              <td><?= e($row['plan_finish']) ?></td>
              <td><?= e($row['actual_finish']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="b2s-section area-card relo-area-dokumen">
      <div class="b2s-section-head">
        <div>
          <h2>Document Information</h2>
          <p class="label">Document dates for the selected area.</p>
        </div>
      </div>
      <dl class="area-grid kecil">
        <?php foreach ($d['dokumen'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>
  </div>
  <?php endif; ?>

<?php else: ?>
  <section class="b2s-section relo-area-hasil">
    <div class="b2s-section-head">
      <div>
        <h2>Select WO ID</h2>
        <p class="label">
          <?= angka($total) ?> WOs match the filter. Select one WO to view Area details.
        </p>
      </div>
      <span class="chip"><?= angka($total) ?> WO</span>
    </div>

    <div class="table-scroll">
      <table class="dt dt-freeze">
        <thead>
          <tr>
            <th>Type</th>
            <th>WO ID</th>
            <th>Cluster ID</th>
            <th>Road Segment</th>
            <th>Project Name</th>
            <th>City</th>
            <th>General Status</th>
            <th>Vendor</th>
            <th>PID</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $row): ?>
          <?php $wo = (string) ($row['wo_id'] ?? ''); ?>
          <?php $backbone = (($row['sumber'] ?? '') === 'backbone'); ?>
          <tr>
            <td><?= $backbone ? 'Backbone' : 'Fishbone' ?></td>
            <td><?= e($wo) ?></td>
            <td><?= e((string) ($row['cluster_id'] ?? '')) ?></td>
            <td><?= e((string) ($row['ruas_jalan'] ?? '')) ?></td>
            <td><?= e((string) ($row['project_name'] ?? '')) ?></td>
            <td><?= e((string) ($row['city'] ?? '')) ?></td>
            <td><?= e((string) ($row['general_status'] ?? '')) ?></td>
            <td>
              <?php if ($backbone): ?>
                <?= e(relo_area_teks($row['vendor'] ?? '', 'NY Assign')) ?>
              <?php else: ?>
                Trenching: <?= e(relo_area_teks($row['vendor_trenching'] ?? '', 'NY Assign')) ?><br>
                Pulling: <?= e(relo_area_teks($row['vendor_pulling'] ?? '', 'NY Assign')) ?>
              <?php endif; ?>
            </td>
            <td><?= e(relo_area_teks($row['pid'] ?? '', 'NY PID')) ?></td>
            <td class="num">
              <a class="btn-pilih"
                 href="<?= e(url('proyek/relokasi/area', ['region' => $region, 'wo_id' => $wo, 'exact' => '1'])) ?>"
                 data-pilih-area
                 data-wo-id="<?= e($wo) ?>">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>