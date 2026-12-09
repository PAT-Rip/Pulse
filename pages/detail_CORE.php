<?php
$cfg = config('tipe')[$kode] ?? null;
if (!$cfg) { not_found(); return; }

$error = null; $tahunList = $bulanList = []; $tahun = $bulan = ''; $r = [];
try {
    $tahunList = opsi_tahun();
    $tahun     = pilih_tahun($tahunList);
    $bulanList = opsi_bulan($tahun);
    $bulan     = pilih_bulan($bulanList);
    if ($cfg['aktif']) { $r = ringkasan_tipe($kode, $tahun, $bulan); }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Data could not be loaded. Check the database connection in the backend settings.';
}
$judul   = $cfg['nama'];
$rute    = 'proyek/' . $kode;
$periode = ($cfg['ikut_filter'] ?? true)
    ? ($bulan !== '' ? $bulan . ' ' : 'Year ') . $tahun
    : 'All periods';
include ROOT . '/pages/_head.php';
?>
<div class="band warna" style="--c:<?= e($cfg['warna']) ?>">
  <?php include ROOT . '/pages/_nav.php'; ?>
  <div class="band-body wrap">
    <a class="kembali" href="<?= e(url('', ['tahun' => $tahun, 'bulan' => $bulan])) ?>">&larr; Summary</a>
    <div class="hero">
      <div class="hero-judul">
        <span class="badge besar"><?= e($cfg['singkatan']) ?></span>
        <div><h1><?= e($cfg['nama']) ?></h1><p>Project detail <?= e($periode) ?></p></div>
      </div>
      <?php if ($r): ?>
      <div class="hero-ring"><?= ring_svg($r['persen'], 128) ?>
        <div><span class="label">Achievement vs target</span><span class="nilai"><?= angka($r['achievement']) ?><small> / <?= angka($r['target']) ?></small></span></div>
      </div>
      <?php endif; ?>
    </div>
    <?php include ROOT . '/pages/_filter_CORE.php'; ?>
  </div>
</div>
<main class="cards-wrap wrap" style="--c:<?= e($cfg['warna']) ?>">
  <?php if ($error): ?><p class="notice" role="alert"><?= e($error) ?></p><?php endif; ?>
  <?php if ($r): ?>
  <div class="stats">
    <div class="stat aksen"><span class="label">Achievement</span><span class="angka"><?= angka($r['achievement']) ?></span><span class="label">Construction Done</span></div>
    <div class="stat"><span class="label">Target</span><span class="angka"><?= angka($r['target']) ?></span><span class="label"><?= e($periode) ?></span></div>
    <div class="stat"><span class="label">Remaining target</span><span class="angka"><?= angka($r['sisa']) ?></span><span class="label">Not achieved</span></div>
    <div class="stat"><span class="label">Persentase</span><span class="angka"><?= e(persen_teks($r['persen'])) ?>%</span><span class="label">Achievement / target</span></div>
  </div>
  <?php elseif (!$error): ?>
  <p class="notice">Data <?= e($cfg['nama']) ?> is not connected to the database.</p>
  <?php endif; ?>
  <section class="panel"><h2>Project list</h2><p class="label">The project table for <?= e($cfg['nama']) ?> will be added once the displayed columns are determined.</p></section>
</main>
<?php include ROOT . '/pages/_foot.php'; ?>
