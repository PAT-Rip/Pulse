<?php
declare(strict_types=1);

// Semua query SQL dashboard ada di file ini (prepared statement, tanpa string input langsung).

function skalar(string $sql, array $params): float
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return (float) $st->fetchColumn();
}

function opsi_tahun(): array
{
    $rows = db()->query('SELECT DISTINCT year_full FROM master_isp WHERE year_full IS NOT NULL ORDER BY year_full DESC')
        ->fetchAll(PDO::FETCH_COLUMN);
    return array_map('strval', $rows);
}

function opsi_bulan(string $tahun): array
{
    $st = db()->prepare('SELECT DISTINCT month_name FROM master_isp WHERE year_full = :tahun AND month_name IS NOT NULL');
    $st->execute(['tahun' => $tahun]);
    $bulan = $st->fetchAll(PDO::FETCH_COLUMN);
    $urut  = config('urutan_bulan');
    $idx   = fn($b) => ($i = array_search($b, $urut, true)) === false ? 99 : $i;
    usort($bulan, fn($a, $b) => $idx($a) <=> $idx($b));
    return $bulan;
}

// Tanggal hari ini (zona waktu Jakarta): ['tahun' => '2026', 'bulan' => 'December'].
function hari_ini(): array
{
    static $h = null;
    if ($h === null) {
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $h = [
            'tahun' => $now->format('Y'),
            'bulan' => config('urutan_bulan')[(int) $now->format('n') - 1],
        ];
    }
    return $h;
}

// Default = tahun hari ini; bila belum ada datanya, pakai tahun terbaru di database.
function pilih_tahun(array $daftar): string
{
    $t = (string) ($_GET['tahun'] ?? '');
    if (!in_array($t, $daftar, true)) {
        $t = in_array(hari_ini()['tahun'], $daftar, true) ? hari_ini()['tahun'] : ($daftar[0] ?? date('Y'));
    }
    tahun_terpilih($t);
    return $t;
}

// Menyimpan tahun yang dipakai pilih_tahun() agar pilih_bulan() tahu apakah itu tahun hari ini.
function tahun_terpilih(?string $set = null): string
{
    static $t = '';
    if ($set !== null) {
        $t = $set;
    }
    return $t;
}

// Aturan bulan:
// - ?bulan= ada (termasuk kosong)       -> ikuti pilihan pengguna ('' = semua bulan)
// - hanya ?tahun= (tanpa bulan)         -> semua bulan (tautan "Back to Summary" dari halaman proyek)
// - tanpa tahun dan bulan (buka Home)   -> bulan hari ini, jika tahunnya tahun hari ini dan datanya ada
function pilih_bulan(array $daftar): string
{
    if (isset($_GET['bulan'])) {
        $b = (string) $_GET['bulan'];
        return in_array($b, $daftar, true) ? $b : '';
    }
    if (isset($_GET['tahun']) && trim((string) $_GET['tahun']) !== '') {
        return '';
    }
    $h = hari_ini();
    return (tahun_terpilih() === $h['tahun'] && in_array($h['bulan'], $daftar, true)) ? $h['bulan'] : '';
}

// Helper -------------------------------------------------------------------

// Menyiapkan "IN (:s0, :s1)" untuk status achievement dan mengisi parameternya.
function status_achievement_in(array &$params): string
{
    $ph = [];
    foreach (config('status_achievement') as $i => $status) {
        $ph[] = ':s' . $i;
        $params['s' . $i] = $status;
    }
    return implode(',', $ph);
}

// Menyiapkan "IN (:awalan0, :awalan1)" untuk daftar status sembarang dan mengisi parameternya.
function status_in(array $daftar, string $awalan, array &$params): string
{
    $ph = [];
    foreach (array_values($daftar) as $i => $status) {
        $ph[] = ':' . $awalan . $i;
        $params[$awalan . $i] = $status;
    }
    return implode(',', $ph);
}

// "September" -> 9 (0 bila nama bulan tidak dikenal).
function bulan_ke_angka(string $bulan): int
{
    $i = array_search($bulan, config('urutan_bulan'), true);
    return $i === false ? 0 : $i + 1;
}

// Build To Suit -------------------------------------------------------------

// Target = SUM(target) dari target_b2s_reguler.
function target_b2s(string $tahun, string $bulan = ''): float
{
    $sql = 'SELECT COALESCE(SUM(`target`), 0) FROM target_b2s_reguler WHERE `year` = :tahun';
    $p = ['tahun' => $tahun];
    if ($bulan !== '') {
        $sql .= ' AND `month` = :bulan';
        $p['bulan'] = $bulan;
    }
    return skalar($sql, $p);
}

// Achievement = SUM(hp_final) dari master_isp, hanya status Construction Done.
function achievement_b2s(string $tahun, string $bulan = ''): float
{
    $p = ['tahun' => $tahun];
    $sql = 'SELECT COALESCE(SUM(hp_final), 0) FROM master_isp WHERE year_full = :tahun'
        . ' AND general_status_lm_feeder IN (' . status_achievement_in($p) . ')';
    if ($bulan !== '') {
        $sql .= ' AND month_name = :bulan';
        $p['bulan'] = $bulan;
    }
    return skalar($sql, $p);
}

// Rebuild -------------------------------------------------------------------

// Target = SUM(target) dari rbl_target (year dan month berupa tahun dan nama bulan).
function target_rebuild(string $tahun, string $bulan = ''): float
{
    $sql = 'SELECT COALESCE(SUM(`target`), 0) FROM rbl_target WHERE `year` = :tahun';
    $p = ['tahun' => $tahun];
    if ($bulan !== '') {
        $sql .= ' AND `month` = :bulan';
        $p['bulan'] = $bulan;
    }
    return skalar($sql, $p);
}

// Achievement = SUM(hp_final) dari master_rbl, status sama dengan B2S.
// Filter memakai year_cons dan month_construction (bulan berupa angka 1-12).
function achievement_rebuild(string $tahun, string $bulan = ''): float
{
    $p = ['tahun' => $tahun];
    $sql = 'SELECT COALESCE(SUM(hp_final), 0) FROM master_rbl WHERE year_cons = :tahun'
        . ' AND general_status_lm_feeder IN (' . status_achievement_in($p) . ')';
    if ($bulan !== '') {
        $sql .= ' AND CAST(month_construction AS UNSIGNED) = :bulan';
        $p['bulan'] = bulan_ke_angka($bulan);
    }
    return skalar($sql, $p);
}

// Decarbonization -----------------------------------------------------------

// Target tetap (lihat config). Achievement = COUNT(sufix_permit_wo_id) dari master_nosa
// untuk project_category Decarbonization dengan status Construction Done, Documents Preparation, atau Civil Works Done.
// Belum memakai filter tahun/bulan karena kolom tanggalnya belum ditentukan.
function achievement_decarbonization(): float
{
    $d = config('decarbonization');
    $p = ['kategori' => $d['kategori']];
    return skalar(
        'SELECT COUNT(sufix_permit_wo_id) FROM master_nosa WHERE project_category = :kategori AND general_status IN ('
        . status_in($d['status_achievement'], 'st', $p) . ')',
        $p
    );
}

// HFC Dismantle -------------------------------------------------------------

// Target = jumlah seluruh wo_id pada universe Not Decarbonization.
function target_hfc_dismantle(): float
{
    $h = config('hfc_dismantle');
    return skalar(
        'SELECT COUNT(sufix_permit_wo_id) FROM master_nosa WHERE project_category = :kategori',
        ['kategori' => $h['kategori']]
    );
}

// Achievement = wo_id dengan status Construction Done, Documents Preparation, atau Civil Works Done.
function achievement_hfc_dismantle(): float
{
    $h = config('hfc_dismantle');
    $p = ['kategori' => $h['kategori']];
    return skalar(
        'SELECT COUNT(sufix_permit_wo_id) FROM master_nosa WHERE project_category = :kategori AND general_status IN ('
        . status_in($h['status_achievement'], 'st', $p) . ')',
        $p
    );
}

// Relocation ---------------------------------------------------------------
// Universe: master_relocation (Fishbone) + master_backbone (Backbone).
// Semua region digabung menjadi satu kartu Relocation di Summary.

// Daftar region yang benar-benar ada di kedua tabel (dipakai untuk validasi URL).
function relo_region_list(): array
{
    static $daftar = null;
    if (is_array($daftar)) {
        return $daftar;
    }

    $rows = db()->query(
        'SELECT region FROM (
            SELECT region FROM master_relocation
             WHERE region IS NOT NULL AND TRIM(region) <> \'\'
            UNION
            SELECT region FROM master_backbone
             WHERE region IS NOT NULL AND TRIM(region) <> \'\'
        ) g ORDER BY region'
    )->fetchAll(PDO::FETCH_COLUMN);

    $daftar = array_values(array_map('strval', $rows));
    return $daftar;
}

// Validasi region dari URL. Kosong atau tidak dikenal = '' (semua region).
// ?region=NamaRegion yang valid tetap membatasi halaman ke region itu (tautan lama tetap jalan).
function relo_region_valid(string $region): string
{
    $region = trim($region);
    if ($region === '') {
        return '';
    }
    foreach (relo_region_list() as $r) {
        if (strcasecmp($r, $region) === 0) {
            return $r;
        }
    }
    return '';
}

// Pola LIKE untuk kolom region: '' (semua region) -> '%', selain itu dicocokkan persis
// (karakter khusus LIKE di-escape). Dipakai bersama COALESCE(region, '') LIKE :param.
function relo_region_pola(string $region): string
{
    if (trim($region) === '') {
        return '%';
    }
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $region);
}

// Warna identitas region (dipakai halaman detail Relocation). Semua region = warna default Relocation.
function relo_region_warna(string $region): string
{
    $daftar = (array) (config('relokasi_jabar')['warna_region'] ?? []);
    if (isset($daftar[$region])) {
        return (string) $daftar[$region];
    }
    foreach ($daftar as $nama => $warna) {
        if (strcasecmp((string) $nama, $region) === 0) {
            return (string) $warna;
        }
    }
    return (string) (config('tipe')['relokasi']['warna'] ?? '#7A3B48');
}

// Status yang dikeluarkan dari hitungan. $sumber: 'backbone' (status_bb) atau 'fishbone' (general_status).
function relo_status_exclude(string $sumber): array
{
    $kunci = $sumber === 'backbone' ? 'status_exclude_backbone' : 'status_exclude_fishbone';
    return array_values((array) (config('relokasi_jabar')[$kunci] ?? []));
}

// Kondisi SQL "status BUKAN salah satu status exclude". Baris tanpa status (NULL) tetap dihitung.
// $awalan = awalan nama placeholder (harus unik per query), $params diisi nilainya.
function relo_sql_tidak_exclude(string $kolom, string $sumber, string $awalan, array &$params): string
{
    $daftar = relo_status_exclude($sumber);
    if (!$daftar) {
        return '1=1';
    }
    return '(' . $kolom . ' IS NULL OR TRIM(' . $kolom . ') NOT IN (' . status_in($daftar, $awalan, $params) . '))';
}

// Kondisi SQL "Achieved": status berawalan 01, 02, atau 03 (lihat config achievement_awalan).
// Awalan dibersihkan dari config (bukan input pengguna), lalu dipasang sebagai literal.
function relo_sql_achieved(string $kolom): string
{
    $awalan = [];
    foreach ((array) (config('relokasi_jabar')['achievement_awalan'] ?? []) as $a) {
        $a = substr((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $a), 0, 2);
        if (strlen($a) === 2) {
            $awalan[] = "'" . $a . "'";
        }
    }
    if (!$awalan) {
        return '1=0';
    }
    return 'LEFT(TRIM(' . $kolom . '), 2) IN (' . implode(',', $awalan) . ')';
}

// Target dan achievement Relocation untuk semua region sekaligus.
//  - Backbone : master_backbone.status_bb, exclude 07. Drop dan 08. Not Required
//  - Fishbone : master_relocation.general_status, exclude 07. Drop
//  - Achieved : status 01 sampai 03
function relo_ringkasan_hitung(): array
{
    $sumber = [
        'backbone' => ['master_backbone',  'status_bb'],
        'fishbone' => ['master_relocation', 'general_status'],
    ];

    $target = 0.0;
    $ach    = 0.0;
    foreach ($sumber as $kunci => $def) {
        [$tabel, $kolom] = $def;
        $p   = [];
        $sql = 'SELECT COUNT(wo_id) AS target,
                       COUNT(CASE WHEN ' . relo_sql_achieved($kolom) . ' THEN wo_id END) AS ach
                FROM ' . $tabel . '
                WHERE ' . relo_sql_tidak_exclude($kolom, $kunci, 'ex', $p);
        $st = db()->prepare($sql);
        $st->execute($p);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        $target += (float) ($row['target'] ?? 0);
        $ach    += (float) ($row['ach'] ?? 0);
    }

    return ['target' => $target, 'achievement' => $ach];
}

// Summary -----------------------------------------------------------------

function ringkasan_tipe(string $kode, string $tahun, string $bulan): array
{
    switch ($kode) {
        case 'b2s':
            $target = target_b2s($tahun, $bulan);
            $ach    = achievement_b2s($tahun, $bulan);
            break;
        case 'rebuild':
            $target = target_rebuild($tahun, $bulan);
            $ach    = achievement_rebuild($tahun, $bulan);
            break;
        case 'decarbonization':
            $target = (float) config('decarbonization')['target'];
            $ach    = achievement_decarbonization();
            break;
        case 'hfc-dismantle':
            $target = target_hfc_dismantle();
            $ach    = achievement_hfc_dismantle();
            break;
        case 'relokasi':
            $h      = relo_ringkasan_hitung();
            $target = $h['target'];
            $ach    = $h['achievement'];
            break;
        default:
            return [];
    }
    return [
        'target'      => $target,
        'achievement' => $ach,
        'sisa'        => max($target - $ach, 0),
        'persen'      => $target > 0 ? round($ach / $target * 100, 1) : 0.0,
    ];
}

function data_ringkasan(string $tahun, string $bulan): array
{
    $out = [];
    foreach (config('tipe') as $kode => $t) {
        $row = ['kode' => $kode, 'nama' => $t['nama'], 'singkatan' => $t['singkatan'], 'warna' => $t['warna'], 'aktif' => $t['aktif'], 'basis' => (string) ($t['basis'] ?? ''),
            'siap' => (bool) ($t['siap'] ?? true),
            'semua_periode' => !($t['ikut_filter'] ?? true)];
        if ($t['aktif']) {
            $row += ringkasan_tipe($kode, $tahun, $bulan);
        }
        $out[] = $row;
    }
    return $out;
}
