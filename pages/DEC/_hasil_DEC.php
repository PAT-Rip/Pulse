<?php
/** @var array $data */

$total = (float) ($data['total'] ?? 0);
$donut = $data['donut_wo'];
$ach   = $data['donut_achieved'] ?? [];
$bar   = $data['donut_status'];
?>
<section class="b2s-section dec-gabungan">
  <div class="b2s-section-head">
    <div>
      <h2>WO Status</h2>
    </div>
  </div>

  <?php if (!($donut['segments'] ?? []) && !($bar['segments'] ?? [])): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="dec-gabungan-body">
    <div class="dec-pane dec-pane-donut">
      <div class="dec-donut-block">
        <div class="dec-pane-head">
          <h3><?= e($ach['judul'] ?? 'Achievement') ?></h3>
        </div>
        <?php $donutWo = $donut; $donut = $ach; include ROOT . '/pages/DEC/_donut_DEC.php'; $donut = $donutWo; ?>
      </div>
      <div class="dec-donut-block">
        <div class="dec-pane-head">
          <h3><?= e($donut['judul']) ?></h3>
        </div>
        <?php include ROOT . '/pages/DEC/_donut_DEC.php'; ?>
      </div>
    </div>

    <div class="dec-pane dec-pane-bar">
      <div class="dec-pane-head">
        <h3><?= e($bar['judul']) ?></h3>
      </div>
      <?php include ROOT . '/pages/DEC/_bars_DEC.php'; ?>
    </div>
  </div>
  <?php endif; ?>
</section>

<?php
$pivot     = $data['pivot_vendor'];
$judul     = 'General Status (Vendor)';
$pivotKey  = 'vendor';
$statusKey = 'general_status';
include ROOT . '/pages/DEC/_pivot_DEC.php';

$pivot     = $data['pivot_region'];
$judul     = 'General Status (Region)';
$pivotKey  = 'region';
$statusKey = 'general_status';
include ROOT . '/pages/DEC/_pivot_DEC.php';

$list = $data['list_area'];
include ROOT . '/pages/DEC/_list_DEC.php';
?>