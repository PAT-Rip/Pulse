<?php
/** @var array $list */

$kolom = $list['kolom'] ?? [];
$baris = $list['baris'] ?? [];
$total = (float) ($list['total'] ?? 0);
?>
<section class="b2s-section hfc-list">
  <div class="b2s-section-head">
    <div>
      <h2>List Area</h2>
    </div>
    <span class="chip"><?= angka($total) ?> WO</span>
  </div>

  <?php if (!$baris): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="table-scroll">
    <table class="dt dt-freeze">
      <thead>
        <tr>
          <?php foreach ($kolom as $info): ?>
            <th><?= e($info['label']) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($baris as $row): ?>
        <tr>
          <?php foreach ($kolom as $key => $info):
              $nilai = $row[$key] ?? null;
              if ($key === 'prct_overall_progress') {
                  $teks  = ($nilai === null || $nilai === '') ? '' : persen_teks((float) $nilai * 100) . '%';
                  $kelas = 'num';
              } elseif ($key === 'region'
                        && $nilai !== null
                        && strcasecmp(trim((string) $nilai), 'Not Found') === 0
                        && strcasecmp(trim((string) ($row['general_status'] ?? '')), 'NY Create WO') === 0) {
                  $teks  = 'NY Create WO';
                  $kelas = '';
              } else {
                  $teks  = $nilai === null ? '' : (string) $nilai;
                  $kelas = '';
              }
          ?>
          <td class="<?= e($kelas) ?>"><?= e($teks) ?></td>
          <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>