<?php
/** @var array $data */

$total = (float) ($data['total'] ?? 0);
$donut = $data['donut_wo'];
$ach   = $data['donut_achieved'] ?? [];
$bar   = $data['donut_status'];
?>
<section class="b2s-section hfc-gabungan">
  <div class="b2s-section-head">
    <div>
      <h2>WO Status</h2>
    </div>
  </div>

  <?php if (!($donut['segments'] ?? []) && !($bar['segments'] ?? [])): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="hfc-gabungan-body">
    <div class="hfc-pane hfc-pane-donut">
      <div class="hfc-donut-block">
        <div class="hfc-pane-head">
          <h3><?= e($ach['judul'] ?? 'Achievement') ?></h3>
        </div>
        <?php $donutWo = $donut; $donut = $ach; include ROOT . '/pages/HFC/_donut_HFC.php'; $donut = $donutWo; ?>
      </div>
      <div class="hfc-donut-block">
        <div class="hfc-pane-head">
          <h3><?= e($donut['judul']) ?></h3>
        </div>
        <?php include ROOT . '/pages/HFC/_donut_HFC.php'; ?>
      </div>
    </div>

    <div class="hfc-pane hfc-pane-bar">
      <div class="hfc-pane-head">
        <h3><?= e($bar['judul']) ?></h3>
      </div>
      <?php include ROOT . '/pages/HFC/_bars_HFC.php'; ?>
    </div>
  </div>
  <?php endif; ?>
</section>

<?php
$pivot     = $data['pivot_vendor'];
$judul     = 'General Status (Vendor)';
$pivotKey  = 'vendor';
$statusKey = 'general_status';
include ROOT . '/pages/HFC/_pivot_HFC.php';

$pivot     = $data['pivot_region'];
$judul     = 'General Status (Region)';
$pivotKey  = 'region';
$statusKey = 'general_status';
include ROOT . '/pages/HFC/_pivot_HFC.php';

$list = $data['list_area'];
include ROOT . '/pages/HFC/_list_HFC.php';
?>