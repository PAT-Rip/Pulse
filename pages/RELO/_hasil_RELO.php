<?php
/** @var array $data */

$total  = (float) ($data['total'] ?? 0);
$donut  = $data['donut'] ?? [];
$bar    = $data['bar'] ?? [];
$pivot  = $data['pivot_vendor'] ?? [];
$tabel  = $data['tabel'] ?? [];
$filter = $data['filter'] ?? [];
$mini   = $data['mini_donut'] ?? [];

$namaSource = [
    'all'      => 'All',
    'backbone' => 'Backbone',
    'fishbone' => 'Fishbone',
];
$sumberAktif = $namaSource[(string) ($filter['sumber'] ?? 'all')] ?? 'All';
$region      = (string) ($filter['region'] ?? config('relokasi_jabar')['region']);
?>
<section class="b2s-section relo-gabungan">
  <div class="b2s-section-head">
    <div>
      <h2>Achievement &amp; General status</h2>
    </div>
  </div>

  <?php if (!($donut['segments'] ?? []) && !($bar['segments'] ?? [])): ?>
    <p class="notice">No data for this filter.</p>
  <?php else: ?>
  <div class="relo-gabungan-body">
    <div class="relo-pane relo-pane-donut">
      <div class="relo-pane-head">
        <h3><?= e($donut['judul'] ?? '') ?></h3>
      </div>
      <div class="relo-donut-cluster">
        <div class="relo-donut-mini-slot">
          <?php $kecil = $mini['fishbone'] ?? []; include ROOT . '/pages/RELO/_donut_kecil.php'; ?>
        </div>
        <div class="relo-donut-main">
          <?php include ROOT . '/pages/RELO/_donut_RELO.php'; ?>
        </div>
        <div class="relo-donut-mini-slot">
          <?php $kecil = $mini['backbone'] ?? []; include ROOT . '/pages/RELO/_donut_kecil.php'; ?>
        </div>
      </div>
    </div>

    <div class="relo-pane relo-pane-bar">
      <div class="relo-pane-head">
        <h3><?= e($bar['judul'] ?? '') ?></h3>
      </div>
      <?php include ROOT . '/pages/RELO/_bars_RELO.php'; ?>
    </div>
  </div>
  <?php endif; ?>
</section>

<?php
$judul     = 'General Status (Vendor)';
$ket       = 'WO count for each status and vendor according to the active filters.';
$pivotKey  = 'vendor';
$statusKey = 'status';
include ROOT . '/pages/RELO/_pivot_RELO.php';

include ROOT . '/pages/RELO/_table.php';
?>