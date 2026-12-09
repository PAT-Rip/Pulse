<?php
/** @var array $hasil */

$mode  = $hasil['mode'] ?? 'idle';
$total = (float) ($hasil['total'] ?? 0);
$baris = $hasil['baris'] ?? [];

$pct = static function (?float $nilai): string {
    return dec_area_persen_teks($nilai);
};

$lebar = static function (float $nilai): string {
    return number_format(max(0.0, min(100.0, $nilai * 100)), 2, '.', '');
};

$track = static function (array $bar) use ($pct, $lebar): string {
    $bagian = $bar['bagian'] ?? [];
    if (!$bagian) {
        return '';
    }

    $html = '<div class="area-track' . (count($bagian) > 1 ? ' dec-track-bagi' : '') . '">';
    foreach ($bagian as $bg) {
        $label = (string) ($bg['label'] ?? '');
        $judul = $label . ' ' . $pct((float) ($bg['isi'] ?? 0));
        $html .= '<div class="dec-bagian" style="width:' . e(dec_area_angka2((float) ($bg['lebar'] ?? 100))) . '%">';
        $html .= '<span style="width:' . e($lebar((float) ($bg['isi'] ?? 0)))
            . '%;background:' . e((string) ($bg['warna'] ?? '#36b9cc'))
            . '" title="' . e($judul) . '"></span>';
        $html .= '</div>';
    }
    return $html . '</div>';
};
?>
<?php if ($mode === 'idle'): ?>
  <section class="b2s-section area-empty dec-area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>Area details</h2>
        <p class="label">Select at least one filter to start.</p>
      </div>
    </div>
    <p class="notice">Use WO ID, Node ID, Cluster Name, or PID to display area details.</p>
  </section>

<?php elseif ($mode === 'empty'): ?>
  <section class="b2s-section area-empty dec-area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>No areas</h2>
        <p class="label">No areas match the selected filters.</p>
      </div>
    </div>
    <p class="notice">Try removing some filters or using another keyword.</p>
  </section>

<?php elseif ($mode === 'detail'): $d = $hasil['detail']; $p = $d['progres']; ?>
  <section class="b2s-section area-head-section dec-area-head">
    <div class="b2s-section-head">
      <div>
        <h2><?= e($d['judul']) ?></h2>
        <p class="label"><?= e($d['wo_id']) ?></p>
      </div>
      <div class="area-chips">
        <span class="chip"><?= e($d['chips']['status']) ?></span>
        <span class="chip"><?= e($d['chips']['city']) ?></span>
        <span class="chip"><?= e($d['chips']['region']) ?></span>
        <span class="chip"><?= e($d['chips']['vendor']) ?></span>
        <span class="chip"><?= e($d['chips']['pid']) ?></span>
      </div>
    </div>
    <a class="dec-area-kembali"
       href="<?= e(url('proyek/decarbonization/area')) ?>"
       data-kembali-area>&larr; Back to area list</a>
  </section>

  <div class="dec-area-detail-grid">
    <div class="dec-area-kiri">
      <section class="b2s-section dec-area-info">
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

      <section class="b2s-section dec-area-progress-table">
        <div class="b2s-section-head">
          <div>
            <h2>Construction progress</h2>
            <p class="label">Plan, actual, and progress percentage per scope.</p>
          </div>
        </div>
        <div class="table-scroll">
          <table class="dt dt-progress">
            <thead>
              <tr>
                <th>Scope</th>
                <th class="num">Plan</th>
                <th class="num">Actual</th>
                <th class="num">% Progress</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($d['progress_konstruksi'] as $row): ?>
              <tr>
                <td class="strong"><?= e($row['scope']) ?></td>
                <td class="num"><?= e($row['plan']) ?></td>
                <td class="num"><?= e($row['actual']) ?></td>
                <td class="num"><?= e($row['pct']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <section class="b2s-section dec-area-progress">
      <div class="b2s-section-head">
        <div>
          <h2>Progress</h2>
          <p class="label">Breakdown of Overall Progress into Construction Progress and Document Information.</p>
        </div>
      </div>

      <div class="dec-progress-total">
        <div>
          <span>Overall Progress</span>
          <strong><?= e(dec_area_angka2((float) $p['overall'])) ?>%</strong>
        </div>
        <p>85% Construction Progress + 15% Document Information</p>
      </div>

      <div class="dec-progress-group">
        <div class="dec-progress-group-head">
          <h3>Construction Progress</h3>
          <span>85%</span>
        </div>
        <div class="area-bars">
          <?php foreach ($p['fisik'] as $bar): ?>
          <div class="area-bar">
            <div class="area-bar-head">
              <b><?= e($bar['label']) ?></b>
              <strong><?= e($pct($bar['mentah'])) ?></strong>
            </div>
            <?= $track($bar) ?>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="dec-progress-subtotal">
          Subtotal Construction <strong><?= e(dec_area_angka2((float) $p['sub_fisik'])) ?>%</strong>
          of a maximum of <?= e(dec_area_angka2((float) $p['maks_fisik'])) ?>%
        </p>
      </div>

      <div class="dec-progress-group">
        <div class="dec-progress-group-head">
          <h3>Document Information</h3>
          <span>15%</span>
        </div>
        <div class="area-bars">
          <?php foreach ($p['dokumen'] as $bar): ?>
          <div class="area-bar">
            <div class="area-bar-head">
              <b><?= e($bar['label']) ?></b>
              <strong><?= e((string) ($bar['tampil'] ?? '-')) ?></strong>
            </div>
            <?= $track($bar) ?>
          </div>
          <?php endforeach; ?>
        </div>
        <p class="dec-progress-subtotal">
          Subtotal Document Information <strong><?= e(dec_area_angka2((float) $p['sub_dokumen'])) ?>%</strong>
          of a maximum of <?= e(dec_area_angka2((float) $p['maks_dokumen'])) ?>%
        </p>
      </div>

      <p class="area-legend dec-area-legend">
        <?php foreach (array_merge($p['fisik'], $p['dokumen']) as $bar): ?>
          <?php foreach ($bar['bagian'] as $bg): ?>
          <?php
              $maks = (float) ($bar['bobot'] ?? 0) * (float) ($bg['lebar'] ?? 100) / 100;
          ?>
          <span>
            <i class="dot" style="background:<?= e((string) ($bg['warna'] ?? '#36b9cc')) ?>"></i>
            <?= e((string) ($bg['label'] ?? '')) ?> <?= e(dec_area_angka2($maks)) ?>%
          </span>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </p>
    </section>
  </div>

  <div class="area-cards dec-area-cards">
    <section class="b2s-section area-card">
      <div class="b2s-section-head">
        <div>
          <h2>Construction Information</h2>
          <p class="label">Selected area construction schedule.</p>
        </div>
      </div>
      <dl class="area-grid kecil">
        <?php foreach ($d['konstruksi'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>

    <section class="b2s-section area-card">
      <div class="b2s-section-head">
        <div>
          <h2>Document Information</h2>
          <p class="label">Administration and document schedule.</p>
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

<?php else: ?>
  <section class="b2s-section dec-area-hasil">
    <div class="b2s-section-head">
      <div>
        <h2>Decarbonization Area Details</h2>
        <p class="label">
          <?= angka($total) ?> areas match. Select a WO to view details and progress breakdown.
        </p>
      </div>
      <span class="chip"><?= angka($total) ?> WO</span>
    </div>

    <div class="table-scroll">
      <table class="dt dt-freeze">
        <thead>
          <tr>
            <th>WO ID</th>
            <th>Node ID</th>
            <th>Cluster Name</th>
            <th>General Status</th>
            <th>City</th>
            <th>Region</th>
            <th>Vendor</th>
            <th>PID</th>
            <th>RTW Status</th>
            <th>List Register Asset</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($baris as $row): ?>
          <?php
              $region = (string) ($row['region'] ?? '');
              if (strcasecmp(trim($region), 'Not Found') === 0
                  && strcasecmp(trim((string) ($row['general_status'] ?? '')), 'NY Create WO') === 0) {
                  $region = 'NY Create WO';
              }
              $wo = (string) ($row['wo_id'] ?? '');
          ?>
          <tr>
            <td><?= e($wo) ?></td>
            <td><?= e($row['node_id']) ?></td>
            <td><?= e($row['cluster_name']) ?></td>
            <td><?= e($row['general_status']) ?></td>
            <td><?= e($row['city']) ?></td>
            <td><?= e($region) ?></td>
            <td><?= e($row['vendor']) ?></td>
            <td><?= e($row['pid']) ?></td>
            <td><?= e($row['rtw_status']) ?></td>
            <td><?= e($row['list_register_asset']) ?></td>
            <td class="num">
              <a class="btn-pilih"
                 href="<?= e(url('proyek/decarbonization/area', ['wo_id' => $wo])) ?>"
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
