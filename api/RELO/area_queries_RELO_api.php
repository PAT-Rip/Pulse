<?php
declare(strict_types=1);

// Query Detail Area Relocation - tahap Fishbone dan Backbone.
// Data source: master_relocation (Fishbone) dan master_backbone (Backbone),
// keduanya dibatasi region yang dipilih. WO bersifat unik antar kedua tabel,
// jadi pencarian dilakukan ke kedua tabel dan tampilan detail mengikuti tabel asal WO.
//
// Aturan: Detail Area harus bernilai satu WO. Road Segment dan PID bisa cocok
// dengan banyak WO, sehingga hasilnya berupa daftar dan WO ID harus dipilih.

function relo_area_fields(): array
{
    return [
        'wo_id'      => 'WO ID',
        'ruas_jalan' => 'Road Segment',
        'pid'        => 'PID',
    ];
}

function relo_area_parse_filters(): array
{
    // exact=1 dipakai tombol "View" agar WO dicocokkan persis, bukan LIKE.
    $filters = [
        'exact'  => ((string) ($_GET['exact'] ?? '') === '1') ? '1' : '',
        'region' => relo_region_valid((string) ($_GET['region'] ?? '')),
    ];
    foreach (array_keys(relo_area_fields()) as $key) {
        $filters[$key] = trim((string) ($_GET[$key] ?? ''));
    }
    return $filters;
}

function relo_area_ada_filter(array $filters): bool
{
    foreach (array_keys(relo_area_fields()) as $key) {
        if (($filters[$key] ?? '') !== '') {
            return true;
        }
    }
    return false;
}

function relo_area_like(string $nilai): string
{
    $nilai = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nilai);
    return '%' . $nilai . '%';
}

function relo_area_tabel(): array
{
    return [
        'fishbone' => 'master_relocation',
        'backbone' => 'master_backbone',
    ];
}

// Param memakai akhiran per tabel karena PDO (emulate prepares mati) tidak
// mengizinkan nama placeholder yang sama dipakai dua kali.
function relo_area_where(array $filters, array &$params, array $kecuali = [], string $sfx = ''): string
{
    $params['region' . $sfx] = (string) ($filters['region'] ?? config('relokasi_jabar')['region']);
    $bagian = [
        'region = :region' . $sfx,
        "wo_id IS NOT NULL AND TRIM(wo_id) <> ''",
    ];

    $exact = ($filters['exact'] ?? '') === '1';
    $i     = 0;
    foreach (array_keys(relo_area_fields()) as $key) {
        $nilai = (string) ($filters[$key] ?? '');
        if ($nilai === '' || in_array($key, $kecuali, true)) {
            continue;
        }
        $p = 'a' . $i++ . $sfx;
        if ($exact) {
            $bagian[]   = '`' . $key . '` = :' . $p;
            $params[$p] = $nilai;
        } else {
            $bagian[]   = '`' . $key . '` LIKE :' . $p;
            $params[$p] = relo_area_like($nilai);
        }
    }

    return implode(' AND ', $bagian);
}

// Kondisi + param untuk tiap tabel: ['fishbone' => ['where' => ..., 'params' => [...]], ...]
function relo_area_kondisi(array $filters, array $kecuali = []): array
{
    $hasil = [];
    foreach (array_keys(relo_area_tabel()) as $sumber) {
        $p     = [];
        $where = relo_area_where($filters, $p, $kecuali, '_' . $sumber[0]);
        $hasil[$sumber] = ['where' => $where, 'params' => $p];
    }
    return $hasil;
}

/* =========================================================
   OPSI COMBOBOX
   ========================================================= */

function relo_area_opsi(string $field, string $q, array $filters): array
{
    if (!array_key_exists($field, relo_area_fields())) {
        return [];
    }

    $filters['exact'] = ''; // saran selalu memakai pencarian LIKE.
    $kondisi = relo_area_kondisi($filters, [$field]);
    $tabel   = relo_area_tabel();

    $params = [];
    $bagian = [];
    foreach ($kondisi as $sumber => $k) {
        $sfx = '_' . $sumber[0];
        $sql = 'SELECT `' . $field . '` AS v FROM ' . $tabel[$sumber] . ' WHERE ' . $k['where']
            . ' AND `' . $field . '` IS NOT NULL AND TRIM(`' . $field . "`) <> ''";
        $params += $k['params'];
        if ($q !== '') {
            $sql .= ' AND `' . $field . '` LIKE :q' . $sfx;
            $params['q' . $sfx] = relo_area_like($q);
        }
        $bagian[] = $sql;
    }

    $st = db()->prepare(
        'SELECT DISTINCT v FROM (' . implode(' UNION ALL ', $bagian) . ') AS gabung ORDER BY v LIMIT 30'
    );
    $st->execute($params);

    $items = [];
    while ($row = $st->fetch()) {
        $items[] = ['value' => (string) $row['v'], 'label' => (string) $row['v']];
    }
    return $items;
}

/* =========================================================
   DATA AREA
   ========================================================= */

function relo_area_data(array $filters): array
{
    if (!relo_area_ada_filter($filters)) {
        return ['mode' => 'idle', 'total' => 0, 'baris' => []];
    }

    $kondisi = relo_area_kondisi($filters);
    $tabel   = relo_area_tabel();
    $semua   = array_merge($kondisi['fishbone']['params'], $kondisi['backbone']['params']);

    // Dihitung per WO (gabungan Fishbone + Backbone), bukan per baris.
    $hitung = [];
    foreach ($kondisi as $sumber => $k) {
        $hitung[] = 'SELECT wo_id FROM ' . $tabel[$sumber] . ' WHERE ' . $k['where'];
    }
    $st = db()->prepare('SELECT COUNT(DISTINCT wo_id) FROM (' . implode(' UNION ALL ', $hitung) . ') AS gabung');
    $st->execute($semua);
    $total = (int) $st->fetchColumn();

    if ($total === 0) {
        return ['mode' => 'empty', 'total' => 0, 'baris' => []];
    }

    // Tepat satu WO: tampilkan Area details sesuai tabel asal WO.
    if ($total === 1) {
        foreach (['fishbone', 'backbone'] as $sumber) {
            $kolom = $sumber === 'fishbone' ? relo_area_kolom_detail() : relo_area_kolom_backbone();
            $st = db()->prepare(
                'SELECT ' . $kolom . ' FROM ' . $tabel[$sumber]
                . ' WHERE ' . $kondisi[$sumber]['where'] . ' ORDER BY wo_id LIMIT 1'
            );
            $st->execute($kondisi[$sumber]['params']);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                continue;
            }

            return [
                'mode'   => 'detail',
                'total'  => 1,
                'detail' => $sumber === 'fishbone' ? relo_area_detail($row) : relo_area_detail_backbone($row),
            ];
        }

        return ['mode' => 'empty', 'total' => 0, 'baris' => []];
    }

    // Lebih dari satu WO: satu baris per WO, pengguna harus memilih.
    $sql = 'SELECT wo_id,
                   MIN(sumber)           AS sumber,
                   MIN(cluster_id)       AS cluster_id,
                   MIN(ruas_jalan)       AS ruas_jalan,
                   MIN(project_name)     AS project_name,
                   MIN(city)             AS city,
                   MIN(general_status)   AS general_status,
                   MIN(vendor_trenching) AS vendor_trenching,
                   MIN(vendor_pulling)   AS vendor_pulling,
                   MIN(vendor)           AS vendor,
                   MIN(pid)              AS pid
            FROM (
                SELECT \'fishbone\' AS sumber, wo_id, cluster_id, ruas_jalan, project_name, city,
                       general_status, vendor_trenching, vendor_pulling, NULL AS vendor, pid
                FROM master_relocation WHERE ' . $kondisi['fishbone']['where'] . '
                UNION ALL
                SELECT \'backbone\' AS sumber, wo_id, cluster_id, ruas_jalan, sub_ruas_jalan AS project_name, city,
                       status_bb AS general_status, NULL AS vendor_trenching, NULL AS vendor_pulling, vendor, pid
                FROM master_backbone WHERE ' . $kondisi['backbone']['where'] . '
            ) AS gabung
            GROUP BY wo_id ORDER BY wo_id';
    $st = db()->prepare($sql);
    $st->execute($semua);

    return ['mode' => 'list', 'total' => $total, 'baris' => $st->fetchAll(PDO::FETCH_ASSOC)];
}

/* =========================================================
   PROGRESS
   Overall = 85% Construction Progress + 15% Document Information.
   - Construction: Trenching, HDPE, Cable (bobot sama, masing-masing 85/3).
     Per item: act_length dibanding est_length (maksimal 100%). Jika est atau act
     bernilai Done / No Need maka item dihitung 100%.
   - Document: ABD KMZ, ABD DWG, ATP, OTDR, CMLD, BOQ (bobot sama, masing-masing 15/6).
     Column terisi = 100%, kosong = 0%.
   ========================================================= */

function relo_area_kolom_detail(): string
{
    // Ejaan kolom di master_relocation: actual_fiish_boring, est_hdpe_lenght, act_hdpe_lenght.
    return 'wo_id, cluster_id, ruas_jalan, project_name, city, general_status,
            vendor_trenching, vendor_pulling, pid,
            fishbone_type, work_type, splicing_type, cable_type, survey_status,
            plan_start_trenching, actual_start_trenching, plan_finish_trenching, actual_finish_trenching,
            plan_start_pulling,   actual_start_pulling,   plan_finish_pulling,   actual_finish_pulling,
            plan_start_boring,    actual_start_boring,    plan_finish_boring,    actual_fiish_boring AS actual_finish_boring,
            est_trenching_length, act_trenching_length,
            est_hdpe_lenght AS est_hdpe_length, act_hdpe_lenght AS act_hdpe_length,
            est_cable_length,     act_cable_length,
            abd_kmz, abd_dwg, atp, otdr, cmld, boq';
}

function relo_area_kolom_backbone(): string
{
    // Ejaan kolom di master_backbone: plan_cable_lenght. Actual kabel = jumlah cap_12c ... cap_288c.
    return 'wo_id, cluster_id, ruas_jalan, city, vendor, status_bb, pid, status_survey,
            plan_cable_lenght AS plan_cable_length,
            plan_start_date, actual_start_date, plan_finish_date, actual_finish_date,
            cap_12c, cap_24c, cap_48c, cap_96c, cap_144c, cap_288c,
            abd_kmz, abd_dwg, atp, otdr, cmld, boq';
}

function relo_area_terisi($nilai): bool
{
    $teks = trim((string) ($nilai ?? ''));
    return !in_array($teks, ['', '0', '0000-00-00', '0000-00-00 00:00:00'], true);
}

function relo_area_tgl($nilai, string $kosong = '-'): string
{
    if (!relo_area_terisi($nilai)) {
        return $kosong;
    }
    $teks = trim((string) $nilai);
    $ts   = strtotime($teks);
    return $ts ? date('d M Y', $ts) : $teks;
}

function relo_area_angka2(float $nilai): string
{
    return rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',');
}

function relo_area_persen_teks(float $nilai): string
{
    return relo_area_angka2($nilai * 100) . '%';
}

function relo_area_selesai($nilai): bool
{
    $teks = strtolower(trim((string) ($nilai ?? '')));
    return $teks === 'done' || $teks === 'no need';
}

function relo_area_angka_mentah($nilai): ?float
{
    $teks = preg_replace('/[^0-9.,\-]/', '', (string) ($nilai ?? ''));
    if ($teks === '' || $teks === '-') {
        return null;
    }
    $koma  = strrpos($teks, ',');
    $titik = strrpos($teks, '.');
    if ($koma !== false && $titik !== false) {
        // Pemisah desimal = yang muncul paling akhir.
        $teks = $koma > $titik
            ? str_replace(',', '.', str_replace('.', '', $teks))
            : str_replace(',', '', $teks);
    } elseif ($koma !== false) {
        $teks = str_replace(',', '.', $teks);
    }
    return is_numeric($teks) ? (float) $teks : null;
}

function relo_area_panjang_teks($nilai): string
{
    if (!relo_area_terisi($nilai)) {
        return '-';
    }
    $angka = relo_area_angka_mentah($nilai);
    return $angka === null ? trim((string) $nilai) : relo_area_angka2($angka);
}

function relo_area_progres(array $row): array
{
    $bobotFisik = 85.0 / 3;
    $bobotDok   = 15.0 / 6;

    $pekerjaan = [
        ['label' => 'Trenching', 'est' => 'est_trenching_length', 'act' => 'act_trenching_length', 'warna' => '#F38F1A'],
        ['label' => 'HDPE',      'est' => 'est_hdpe_length',      'act' => 'act_hdpe_length',      'warna' => '#4e73df'],
        ['label' => 'Cable',     'est' => 'est_cable_length',     'act' => 'act_cable_length',     'warna' => '#36b9cc'],
    ];

    $dokumen = [
        ['label' => 'ABD KMZ', 'kolom' => 'abd_kmz', 'warna' => '#1cc88a'],
        ['label' => 'ABD DWG', 'kolom' => 'abd_dwg', 'warna' => '#d63384'],
        ['label' => 'ATP',     'kolom' => 'atp',     'warna' => '#6f42c1'],
        ['label' => 'OTDR',    'kolom' => 'otdr',    'warna' => '#e74a3b'],
        ['label' => 'CMLD',    'kolom' => 'cmld',    'warna' => '#858796'],
        ['label' => 'BOQ',     'kolom' => 'boq',     'warna' => '#f6c23e'],
    ];

    $fisik = [];
    foreach ($pekerjaan as $p) {
        $est = $row[$p['est']] ?? null;
        $act = $row[$p['act']] ?? null;

        if (relo_area_selesai($est) || relo_area_selesai($act)) {
            $nilai = 1.0;
        } else {
            $angkaEst = relo_area_angka_mentah($est);
            $angkaAct = relo_area_angka_mentah($act);
            $nilai    = ($angkaEst !== null && $angkaEst > 0 && $angkaAct !== null)
                ? max(0.0, min(1.0, $angkaAct / $angkaEst))
                : 0.0;
        }

        $fisik[] = [
            'label'      => $p['label'],
            'bobot'      => $bobotFisik,
            'nilai'      => $nilai,
            'tampil'     => relo_area_persen_teks($nilai),
            'est_tampil' => relo_area_panjang_teks($est),
            'act_tampil' => relo_area_panjang_teks($act),
            'ket'        => 'Actual: ' . relo_area_panjang_teks($act)
                          . ' · Estimasi: ' . relo_area_panjang_teks($est),
            'warna'      => $p['warna'],
            'kontribusi' => round($nilai * $bobotFisik, 4),
        ];
    }

    $dok = [];
    foreach ($dokumen as $d) {
        $nilai = relo_area_terisi($row[$d['kolom']] ?? null) ? 1.0 : 0.0;

        $dok[] = [
            'label'      => $d['label'],
            'bobot'      => $bobotDok,
            'nilai'      => $nilai,
            'tampil'     => relo_area_persen_teks($nilai),
            'ket'        => '',
            'warna'      => $d['warna'],
            'kontribusi' => round($nilai * $bobotDok, 4),
        ];
    }

    $subFisik = round(array_sum(array_column($fisik, 'kontribusi')), 2);
    $subDok   = round(array_sum(array_column($dok, 'kontribusi')), 2);

    return [
        'overall'      => round($subFisik + $subDok, 2),
        'fisik'        => $fisik,
        'dokumen'      => $dok,
        'sub_fisik'    => $subFisik,
        'sub_dokumen'  => $subDok,
        'maks_fisik'   => 85.0,
        'maks_dokumen' => 15.0,
    ];
}

/* =========================================================
   PROGRESS BACKBONE
   Overall = 85% Construction Progress + 15% Document Information.
   - Construction: Cable saja (bobot penuh 85%). Total actual (jumlah cap_12c sampai
     cap_288c) dibanding plan panjang kabel (maksimal 100%). Jika plan bernilai
     Done / No Need maka dihitung 100%.
   - Document: ABD KMZ, ABD DWG, ATP, OTDR, CMLD, BOQ (bobot sama, masing-masing 15/6).
     Column terisi = 100%, kosong = 0%.
   Bentuk hasil sama dengan relo_area_progres() sehingga tampilannya dipakai bersama.
   ========================================================= */

function relo_area_progres_backbone(array $row): array
{
    $bobotFisik = 85.0;
    $bobotDok   = 15.0 / 6;

    $plan = $row['plan_cable_length'] ?? null;

    // Actual per kapasitas kabel; total actual = jumlah semuanya.
    $caps       = [];
    $totalAct   = 0.0;
    $adaActual  = false;
    foreach (['12c', '24c', '48c', '96c', '144c', '288c'] as $kap) {
        $mentah = $row['cap_' . $kap] ?? null;
        $angka  = relo_area_terisi($mentah) ? relo_area_angka_mentah($mentah) : null;
        if ($angka !== null) {
            $totalAct  += $angka;
            $adaActual = true;
        }
        $caps[] = ['label' => $kap, 'tampil' => relo_area_panjang_teks($mentah)];
    }
    $totalTampil = $adaActual ? relo_area_angka2($totalAct) : '-';

    if (relo_area_selesai($plan)) {
        $nilai = 1.0;
    } else {
        $angkaPlan = relo_area_angka_mentah($plan);
        $nilai     = ($angkaPlan !== null && $angkaPlan > 0 && $adaActual)
            ? max(0.0, min(1.0, $totalAct / $angkaPlan))
            : 0.0;
    }

    $fisik = [[
        'label'      => 'Cable',
        'bobot'      => $bobotFisik,
        'nilai'      => $nilai,
        'tampil'     => relo_area_persen_teks($nilai),
        'est_tampil' => relo_area_panjang_teks($plan),
        'act_tampil' => $totalTampil,
        'caps'       => $caps,
        'ket'        => 'Total actual: ' . $totalTampil
                      . ' · Plan: ' . relo_area_panjang_teks($plan),
        'warna'      => '#36b9cc',
        'kontribusi' => round($nilai * $bobotFisik, 4),
    ]];

    $dokumen = [
        ['label' => 'ABD KMZ', 'kolom' => 'abd_kmz', 'warna' => '#1cc88a'],
        ['label' => 'ABD DWG', 'kolom' => 'abd_dwg', 'warna' => '#d63384'],
        ['label' => 'ATP',     'kolom' => 'atp',     'warna' => '#6f42c1'],
        ['label' => 'OTDR',    'kolom' => 'otdr',    'warna' => '#e74a3b'],
        ['label' => 'CMLD',    'kolom' => 'cmld',    'warna' => '#858796'],
        ['label' => 'BOQ',     'kolom' => 'boq',     'warna' => '#f6c23e'],
    ];

    $dok = [];
    foreach ($dokumen as $d) {
        $nilaiDok = relo_area_terisi($row[$d['kolom']] ?? null) ? 1.0 : 0.0;
        $dok[] = [
            'label'      => $d['label'],
            'bobot'      => $bobotDok,
            'nilai'      => $nilaiDok,
            'tampil'     => relo_area_persen_teks($nilaiDok),
            'ket'        => '',
            'warna'      => $d['warna'],
            'kontribusi' => round($nilaiDok * $bobotDok, 4),
        ];
    }

    $subFisik = round(array_sum(array_column($fisik, 'kontribusi')), 2);
    $subDok   = round(array_sum(array_column($dok, 'kontribusi')), 2);

    return [
        'overall'      => round($subFisik + $subDok, 2),
        'fisik'        => $fisik,
        'dokumen'      => $dok,
        'sub_fisik'    => $subFisik,
        'sub_dokumen'  => $subDok,
        'maks_fisik'   => 85.0,
        'maks_dokumen' => 15.0,
    ];
}

/* =========================================================
   DETAIL AREA
   ========================================================= */

function relo_area_teks($nilai, string $kosong = '-'): string
{
    $teks = trim((string) ($nilai ?? ''));
    return $teks === '' ? $kosong : $teks;
}

function relo_area_konstruksi(array $row): array
{
    $pekerjaan = [
        'Trenching' => 'trenching',
        'Pulling'   => 'pulling',
        'Boring'    => 'boring',
    ];

    $baris = [];
    foreach ($pekerjaan as $label => $kode) {
        $baris[] = [
            'label'         => $label,
            'plan_start'    => relo_area_tgl($row['plan_start_' . $kode] ?? null, 'Not Yet'),
            'actual_start'  => relo_area_tgl($row['actual_start_' . $kode] ?? null, 'Not Yet'),
            'plan_finish'   => relo_area_tgl($row['plan_finish_' . $kode] ?? null, 'Not Yet'),
            'actual_finish' => relo_area_tgl($row['actual_finish_' . $kode] ?? null, 'Not Yet'),
        ];
    }
    return $baris;
}

// Construction Information Backbone: satu jadwal (bukan per pekerjaan).
function relo_area_konstruksi_backbone(array $row): array
{
    $daftar = [
        'Plan Start'    => 'plan_start_date',
        'Actual Start'  => 'actual_start_date',
        'Plan Finish'   => 'plan_finish_date',
        'Actual Finish' => 'actual_finish_date',
    ];

    $item = [];
    foreach ($daftar as $label => $kolom) {
        $item[] = ['label' => $label, 'value' => relo_area_tgl($row[$kolom] ?? null, 'Not Yet')];
    }
    return $item;
}

function relo_area_dokumen(array $row): array
{
    $daftar = [
        'ABD KMZ' => 'abd_kmz',
        'ABD DWG' => 'abd_dwg',
        'ATP'     => 'atp',
        'OTDR'    => 'otdr',
        'CMLD'    => 'cmld',
        'BOQ'     => 'boq',
    ];

    $item = [];
    foreach ($daftar as $label => $kolom) {
        $item[] = ['label' => $label, 'value' => relo_area_tgl($row[$kolom] ?? null, 'Not Yet')];
    }
    return $item;
}

function relo_area_detail(array $row): array
{
    $judul = trim((string) ($row['project_name'] ?? ''));
    if ($judul === '' || $judul === '0') {
        $judul = 'WO ' . relo_area_teks($row['wo_id'] ?? '');
    }

    $vendorTrenching = relo_area_teks($row['vendor_trenching'] ?? '', 'NY Assign');
    $vendorPulling   = relo_area_teks($row['vendor_pulling'] ?? '', 'NY Assign');
    $pid             = relo_area_teks($row['pid'] ?? '', 'NY PID');

    return [
        'sumber' => 'fishbone',
        'judul' => $judul,
        'wo_id' => relo_area_teks($row['wo_id'] ?? ''),
        'progres' => relo_area_progres($row),
        'konstruksi' => relo_area_konstruksi($row),
        'dokumen'    => relo_area_dokumen($row),
        'chips' => [
            'tipe'   => 'Fishbone',
            'status' => relo_area_teks($row['general_status'] ?? ''),
            'city'   => relo_area_teks($row['city'] ?? ''),
            'pid'    => $pid,
        ],
        'info'  => [
            ['label' => 'WO ID',            'value' => relo_area_teks($row['wo_id'] ?? '')],
            ['label' => 'Cluster ID',       'value' => relo_area_teks($row['cluster_id'] ?? '')],
            ['label' => 'Road Segment',       'value' => relo_area_teks($row['ruas_jalan'] ?? '')],
            ['label' => 'Project Name',     'value' => relo_area_teks($row['project_name'] ?? '')],
            ['label' => 'City',             'value' => relo_area_teks($row['city'] ?? '')],
            ['label' => 'General Status',   'value' => relo_area_teks($row['general_status'] ?? '')],
            ['label' => 'Vendor Trenching', 'value' => $vendorTrenching],
            ['label' => 'Vendor Pulling',   'value' => $vendorPulling],
            ['label' => 'PID',              'value' => $pid],
            ['label' => 'Fishbone Type',    'value' => relo_area_teks($row['fishbone_type'] ?? '')],
            ['label' => 'Work Type',        'value' => relo_area_teks($row['work_type'] ?? '')],
            ['label' => 'Splicing Type',    'value' => relo_area_teks($row['splicing_type'] ?? '')],
            ['label' => 'Cable Type',       'value' => relo_area_teks($row['cable_type'] ?? '')],
            ['label' => 'Survey Status',    'value' => relo_area_teks($row['survey_status'] ?? '')],
        ],
    ];
}

// Detail area Backbone (master_backbone): Area details, Progress, Construction dan Document Information.
function relo_area_detail_backbone(array $row): array
{
    $ruas  = trim((string) ($row['ruas_jalan'] ?? ''));
    $judul = ($ruas === '' || $ruas === '0') ? 'WO ' . relo_area_teks($row['wo_id'] ?? '') : $ruas;
    $pid   = relo_area_teks($row['pid'] ?? '', 'NY PID');

    return [
        'sumber'  => 'backbone',
        'judul'   => $judul,
        'wo_id'   => relo_area_teks($row['wo_id'] ?? ''),
        'progres' => relo_area_progres_backbone($row),
        'konstruksi_info' => relo_area_konstruksi_backbone($row),
        'dokumen'         => relo_area_dokumen($row),
        'chips'  => [
            'tipe'   => 'Backbone',
            'status' => relo_area_teks($row['status_bb'] ?? ''),
            'city'   => relo_area_teks($row['city'] ?? ''),
            'pid'    => $pid,
        ],
        'info'   => [
            ['label' => 'WO ID',          'value' => relo_area_teks($row['wo_id'] ?? '')],
            ['label' => 'Cluster ID',     'value' => relo_area_teks($row['cluster_id'] ?? '')],
            ['label' => 'Road Segment',     'value' => relo_area_teks($row['ruas_jalan'] ?? '')],
            ['label' => 'City',           'value' => relo_area_teks($row['city'] ?? '')],
            ['label' => 'Vendor',         'value' => relo_area_teks($row['vendor'] ?? '', 'NY Assign')],
            ['label' => 'Status BB',      'value' => relo_area_teks($row['status_bb'] ?? '')],
            ['label' => 'PID',            'value' => $pid],
            ['label' => 'Status Survey',  'value' => relo_area_teks($row['status_survey'] ?? '')],
        ],
    ];
}