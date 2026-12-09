<?php
/** @var array $hasil */

$mode = $hasil['mode'] ?? 'idle';
?>
<?php if ($mode === 'idle'): ?>
  <section class="b2s-section area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>Area details</h2>
        <p class="label">Select at least one filter to start.</p>
      </div>
    </div>
    <p class="notice">Use the search fields to select Cluster ID, Cluster Name, FDT ID, PID Lastmile, or Area Type.</p>
  </section>

<?php elseif ($mode === 'empty'): ?>
  <section class="b2s-section area-empty">
    <div class="b2s-section-head">
      <div>
        <h2>No areas</h2>
        <p class="label">No areas match the selected filters.</p>
      </div>
    </div>
    <p class="notice">Try removing some filters or using another keyword.</p>
  </section>

<?php elseif ($mode === 'list'): ?>
  <section class="b2s-section">
    <div class="b2s-section-head">
      <div>
        <h2>Select area</h2>
        <p class="label">
          <?= angka($hasil['total']) ?> areas match.
          Showing <?= angka($hasil['ditampilkan']) ?> areas.
        </p>
      </div>
      <span class="chip"><?= angka($hasil['total']) ?> hasil</span>
    </div>

    <?php if (!$hasil['rows']): ?>
      <p class="notice">No areas for this filter.</p>
    <?php else: ?>
    <div class="table-scroll">
      <table class="dt dt-area-list">
        <thead>
          <tr>
            <th>Cluster ID</th>
            <th>Cluster name</th>
            <th>FDT ID</th>
            <th>City</th>
            <th>Region</th>
            <th>Area type</th>
            <th>Vendor</th>
            <th>General status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($hasil['rows'] as $row): ?>
          <tr>
            <td><?= e($row['cluster_id']) ?></td>
            <td><?= e($row['cluster_name']) ?></td>
            <td><?= e($row['fdt_id']) ?></td>
            <td><?= e($row['city']) ?></td>
            <td><?= e($row['region']) ?></td>
            <td><?= e($row['area_type']) ?></td>
            <td><?= e($row['contractor_lm']) ?></td>
            <td><?= e($row['general_status_lm_feeder']) ?></td>
            <td class="num">
              <a class="btn-pilih"
                 href="<?= e(url('proyek/b2s/area', ['cluster_id' => $row['cluster_id']])) ?>"
                 data-pilih-area
                 data-cluster-id="<?= e($row['cluster_id']) ?>">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

<?php else: $d = $hasil['detail']; ?>
  <section class="b2s-section area-head-section">
    <div class="b2s-section-head">
      <div>
        <h2><?= e($d['judul']) ?></h2>
        <p class="label"><?= e($d['cluster_id']) ?></p>
      </div>
      <div class="area-chips">
        <span class="chip"><?= e($d['chips']['area_type']) ?></span>
        <span class="chip"><?= e($d['chips']['city']) ?></span>
        <span class="chip"><?= e($d['chips']['region']) ?></span>
        <span class="chip"><?= e($d['chips']['vendor']) ?></span>
      </div>
    </div>
  </section>

  <section class="b2s-section">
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

  <section class="b2s-section">
    <div class="b2s-section-head">
      <div>
        <h2>Progress</h2>
        <p class="label">Achievement percentage per construction component.</p>
      </div>
    </div>
    <div class="area-bars">
      <?php foreach ($d['progress'] as $bar): ?>
      <div class="area-bar">
        <div class="area-bar-head">
          <span><?= e($bar['label']) ?></span>
          <strong><?= e(persen_teks((float) $bar['value'])) ?>%</strong>
        </div>
        <div class="area-track">
          <span style="width:<?= e(number_format((float) $bar['value'], 1, '.', '')) ?>%;background:<?= e($bar['warna']) ?>"></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="area-cards">
    <section class="b2s-section area-card">
      <div class="b2s-section-head">
        <div>
          <h2>LM information</h2>
          <p class="label">LM work schedule.</p>
        </div>
      </div>
      <dl class="area-grid kecil">
        <?php foreach ($d['lm_info'] as $item): ?>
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
          <h2>Feeder information</h2>
          <p class="label">Feeder work schedule.</p>
        </div>
      </div>
      <dl class="area-grid kecil">
        <?php foreach ($d['feeder_info'] as $item): ?>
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
          <h2>AR information</h2>
          <p class="label">Administration and handover schedule.</p>
        </div>
      </div>
      <dl class="area-grid kecil">
        <?php foreach ($d['ar_info'] as $item): ?>
        <div class="area-item">
          <dt><?= e($item['label']) ?></dt>
          <dd><?= e($item['value']) ?></dd>
        </div>
        <?php endforeach; ?>
      </dl>
    </section>
  </div>

  <div class="area-progress-grid">
    <?php
    $tabel = [
        ['judul' => 'LM progress',     'keterangan' => 'LM work scope.',       'baris' => $d['lm_rows']],
        ['judul' => 'Feeder progress', 'keterangan' => 'Feeder work scope.',   'baris' => $d['feeder_rows']],
        ['judul' => 'Total progress',  'keterangan' => 'Combined LM and feeder.',   'baris' => $d['total_rows']],
    ];
    foreach ($tabel as $t):
    ?>
    <section class="b2s-section">
      <div class="b2s-section-head">
        <div>
          <h2><?= e($t['judul']) ?></h2>
          <p class="label"><?= e($t['keterangan']) ?></p>
        </div>
      </div>
      <div class="table-scroll">
        <table class="dt dt-progress">
          <thead>
            <tr>
              <th>Scope</th>
              <th class="num">Initial</th>
              <th class="num">Adj</th>
              <th class="num">Actual</th>
              <th class="num">% Act</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($t['baris'] as $row): ?>
            <tr>
              <td class="strong"><?= e($row['scope']) ?></td>
              <td class="num"><?= e($row['initial']) ?></td>
              <td class="num"><?= e($row['adj']) ?></td>
              <td class="num"><?= e($row['actual']) ?></td>
              <td class="num"><?= e($row['pct']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
