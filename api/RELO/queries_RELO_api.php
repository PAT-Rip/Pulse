<?php
declare(strict_types=1);

// Query khusus halaman Relocation.
// Dua sumber data digabung menjadi satu bentuk:
//   - backbone -> master_backbone, status dari status_bb, type dari `type`
//   - fishbone -> master_relocation, status dari general_status, type dari project_type
// Keduanya dibatasi region yang dipilih (default dari config).

function relo_kunci_filter(): array
{
    return ['vendor', 'city', 'type', 'phase', 'status'];
}

// Status yang tidak dihitung pada semua donut Relocation (donut utama dan donut kecil).
// Dua status ini tidak berubah lagi, sehingga jika ikut dihitung achievement tidak akan 100%.
function relo_status_exclude_donut(): array
{
    return ['07. Drop', '08. Not Required'];
}

function relo_parse_filters(): array
{
    $sumber = strtolower(trim((string) ($_GET['sumber'] ?? 'all')));
    if (!in_array($sumber, ['all', 'backbone', 'fishbone'], true)) {
        $sumber = 'all';
    }

    $f = [
        'sumber' => $sumber,
        'region' => relo_region_valid((string) ($_GET['region'] ?? '')),
    ];
    foreach (relo_kunci_filter() as $key) {
        $mentah = $_GET[$key] ?? [];
        if (!is_array($mentah)) {
            $mentah = $mentah !== '' ? [$mentah] : [];
        }
        $f[$key] = array_values(array_unique(array_filter(
            array_map('strval', $mentah),
            fn($v) => $v !== ''
        )));
    }

    // Kunjungan awal tanpa filter apa pun: Status default tidak mencakup 07. Drop dan 08. Not Required.
    // Setelah pengguna memakai filter, halaman mengirim filtered=1 sehingga pilihan pengguna dipakai apa adanya.
    $adaFilter = isset($_GET['filtered']);
    foreach (relo_kunci_filter() as $key) {
        if (isset($_GET[$key])) {
            $adaFilter = true;
            break;
        }
    }
    if (!$adaFilter) {
        $f['status'] = relo_status_default($f['region']);
    }

    return $f;
}

// Semua status pada region ini kecuali yang dikecualikan (07. Drop, 08. Not Required).
// Baris tanpa status tetap ikut lewat nilai __null__ agar tidak hilang dari tampilan default.
function relo_status_default(string $region): array
{
    $pengecualian = array_map(
        static fn(string $s): string => mb_strtolower(trim($s)),
        relo_status_exclude_donut()
    );

    $st = db()->prepare(
        'SELECT DISTINCT `status` AS v FROM ' . relo_union_sql()
        . ' WHERE `status` IS NOT NULL AND TRIM(`status`) <> \'\' ORDER BY v LIMIT 100'
    );
    $st->execute(['r1' => $region, 'r2' => $region]);

    $hasil = [];
    while ($row = $st->fetch()) {
        $v = (string) $row['v'];
        if (!in_array(mb_strtolower(trim($v)), $pengecualian, true)) {
            $hasil[] = $v;
        }
    }

    $st = db()->prepare(
        'SELECT COUNT(*) FROM ' . relo_union_sql()
        . ' WHERE `status` IS NULL OR TRIM(`status`) = \'\''
    );
    $st->execute(['r1' => $region, 'r2' => $region]);
    if ((int) $st->fetchColumn() > 0) {
        $hasil[] = '__null__';
    }

    return $hasil;
}

function relo_union_sql(): string
{
    return '(SELECT \'backbone\' AS sumber,
                    wo_id,
                    `type` AS `type`,
                    phase,
                    status_bb AS `status`,
                    city,
                    vendor,                    
                    sub_ruas_jalan AS project_name,
                    ruas_jalan,
                    NULL AS site_id,
                    NULL AS vendor_trenching,
                    NULL AS vendor_pulling,
                    NULL AS fishbone_type,
                    NULL AS work_type,
                    NULL AS plan_start_trenching,
                    NULL AS actual_start_trenching,
                    NULL AS plan_finish_trenching,
                    NULL AS actual_finish_trenching,
                    NULL AS plan_start_pulling,
                    NULL AS actual_start_pulling,
                    NULL AS plan_finish_pulling,
                    NULL AS actual_finish_pulling,
                    NULL AS plan_start_boring,
                    NULL AS actual_start_boring,
                    NULL AS plan_finish_boring,
                    NULL AS actual_finish_boring,
                    actual_survey_date AS actual_survey,
                    plan_start_date    AS plan_start,
                    actual_start_date  AS actual_start,
                    plan_finish_date   AS plan_finish,
                    actual_finish_date AS actual_finish,
                    pid
             FROM master_backbone WHERE region = :r1
             UNION ALL
             SELECT \'fishbone\' AS sumber,
                    wo_id,
                    project_type AS `type`,
                    phase,
                    general_status AS `status`,
                    city,
                    vendor_pulling AS vendor,                    
                    project_name,
                    ruas_jalan,
                    site_id,
                    vendor_trenching,
                    vendor_pulling,
                    fishbone_type,
                    work_type,
                    plan_start_trenching,
                    actual_start_trenching,
                    plan_finish_trenching,
                    actual_finish_trenching,
                    plan_start_pulling,
                    actual_start_pulling,
                    plan_finish_pulling,
                    actual_finish_pulling,
                    plan_start_boring,
                    actual_start_boring,
                    plan_finish_boring,
                    actual_fiish_boring AS actual_finish_boring,
                    NULL AS actual_survey,
                    NULL AS plan_start,
                    NULL AS actual_start,
                    NULL AS plan_finish,
                    NULL AS actual_finish,
                    pid
             FROM master_relocation WHERE region = :r2) AS gabung';
}

// Semua filter digabung AND; isi satu filter digabung OR.
function relo_where(array $filters, array &$params, array $kecuali = []): string
{
    $region = (string) ($filters['region'] ?? config('relokasi_jabar')['region']);
    $params = ['r1' => $region, 'r2' => $region];
    $bagian = [];

    $sumber = (string) ($filters['sumber'] ?? 'all');
    if (in_array($sumber, ['backbone', 'fishbone'], true) && !in_array('sumber', $kecuali, true)) {
        $bagian[]          = '`sumber` = :sumber';
        $params['sumber']  = $sumber;
    }

    // array_unique: nama placeholder tidak boleh dobel (emulate prepares mati).
    foreach (array_unique(relo_kunci_filter()) as $key) {
        if (in_array($key, $kecuali, true)) {
            continue;
        }
        $nilai = $filters[$key] ?? [];
        if (!$nilai) {
            continue;
        }

        $atau = [];
        foreach ($nilai as $i => $v) {
            if ($v === '__null__') {
                // Nilai kosong (alias "NY Assign" di antarmuka) bisa berupa NULL atau string kosong.
                $atau[] = '(`' . $key . '` IS NULL OR TRIM(`' . $key . '`) = \'\')';
                continue;
            }
            $p = 'p_' . $key . '_' . $i;
            $atau[]        = '`' . $key . '` = :' . $p;
            $params[$p]    = (string) $v;
        }
        if ($atau) {
            $bagian[] = '(' . implode(' OR ', $atau) . ')';
        }
    }

    return $bagian ? implode(' AND ', $bagian) : '1=1';
}

/* =========================================================
    URUTAN
    ========================================================= */

function relo_status_urutan(string $a, string $b): int
{
    $awal = static function (string $s): string {
        return preg_match('/^\s*(\d+(?:\.[a-z])?)/i', $s, $m) ? $m[1] : '';
    };

    $ka = $awal($a);
    $kb = $awal($b);
    if ($ka === '' || $kb === '') {
        if ($ka !== $kb) {
            return $ka === '' ? 1 : -1;
        }
        return strnatcasecmp($a, $b);
    }

    $banding = strnatcasecmp($ka, $kb);
    return $banding !== 0 ? $banding : strnatcasecmp($a, $b);
}

function relo_phase_urutan(string $a, string $b): int
{
    $angka = static function (string $s): int {
        return preg_match('/\d+/', $s, $m) ? (int) $m[0] : 999;
    };
    $selisih = $angka($a) <=> $angka($b);
    return $selisih !== 0 ? $selisih : strnatcasecmp($a, $b);
}

function relo_type_urutan(string $a, string $b): int
{
    $daftar = config('relokasi_jabar')['types'];
    $ia = array_search($a, $daftar, true);
    $ib = array_search($b, $daftar, true);
    $ia = $ia === false ? 999 : $ia;
    $ib = $ib === false ? 999 : $ib;
    return ($ia <=> $ib) ?: strnatcasecmp($a, $b);
}

/* =========================================================
    OPSI CHECKBOX
    ========================================================= */

function relo_opsi_multi(array $filters): array
{
    $hasil = [];
    foreach (relo_kunci_filter() as $key) {
        $params = [];
        $where  = relo_where($filters, $params, [$key]);

        $st = db()->prepare(
            'SELECT DISTINCT `' . $key . '` AS v FROM ' . relo_union_sql()
            . ' WHERE ' . $where
            . ' AND `' . $key . '` IS NOT NULL AND TRIM(`' . $key . "`) <> ''"
            . ' ORDER BY v LIMIT 100'
        );
        $st->execute($params);

        $opsi = [];
        while ($row = $st->fetch()) {
            $v = (string) $row['v'];
            $opsi[] = ['value' => $v, 'label' => $v];
        }

        if ($key === 'vendor') {
            // Vendor kosong ditampilkan sebagai NY Assign agar bisa ikut difilter.
            // Opsi hanya ditambahkan jika memang ada baris vendor kosong pada filter aktif.
            $ada = array_column($opsi, 'value');
            if (!in_array('__null__', $ada, true)) {
                $paramsNull = [];
                $whereNull  = relo_where($filters, $paramsNull, [$key]);
                $stNull     = db()->prepare(
                    'SELECT COUNT(*) FROM ' . relo_union_sql()
                    . ' WHERE ' . $whereNull
                    . ' AND (`vendor` IS NULL OR TRIM(`vendor`) = \'\')'
                );
                $stNull->execute($paramsNull);
                if ((int) $stNull->fetchColumn() > 0) {
                    $opsi[] = ['value' => '__null__', 'label' => 'NY Assign'];
                }
            }
        } elseif ($key === 'type') {
            $ada = array_column($opsi, 'value');
            foreach (config('relokasi_jabar')['types'] as $t) {
                if (!in_array($t, $ada, true)) {
                    $opsi[] = ['value' => $t, 'label' => $t];
                }
            }
            usort($opsi, static fn(array $a, array $b): int => relo_type_urutan((string) $a['value'], (string) $b['value']));
        } elseif ($key === 'status') {
            usort($opsi, static fn(array $a, array $b): int => relo_status_urutan((string) $a['value'], (string) $b['value']));

            // Status kosong ditampilkan sebagai (No status) agar bisa ikut difilter.
            $paramsNull = [];
            $whereNull  = relo_where($filters, $paramsNull, [$key]);
            $stNull     = db()->prepare(
                'SELECT COUNT(*) FROM ' . relo_union_sql()
                . ' WHERE ' . $whereNull
                . ' AND (`status` IS NULL OR TRIM(`status`) = \'\')'
            );
            $stNull->execute($paramsNull);
            if ((int) $stNull->fetchColumn() > 0) {
                $opsi[] = ['value' => '__null__', 'label' => '(No status)'];
            }
        } elseif ($key === 'phase') {
            usort($opsi, static fn(array $a, array $b): int => relo_phase_urutan((string) $a['value'], (string) $b['value']));
        }

        $hasil[$key] = $opsi;
    }
    return $hasil;
}

/* =========================================================
    DATA RINGKASAN
    ========================================================= */

function relo_segment(array $baris, array $warna): array
{
    $total = 0.0;
    foreach ($baris as $r) {
        $total += (float) $r['n'];
    }

    $segments = [];
    $i = 0;
    foreach ($baris as $r) {
        $nilai = (float) $r['n'];
        // Segment bernilai 0 tetap disimpan supaya perbandingan Achieved vs
        // Not Achieved selalu terlihat di legenda (walaupun busurnya nol).
        $segments[] = [
            'label'  => (string) $r['label'],
            'nilai'  => $nilai,
            'persen' => $total > 0 ? round($nilai / $total * 100, 1) : 0.0,
            'warna'  => $warna[$i++ % count($warna)],
        ];
    }
    return ['total' => $total, 'segments' => $segments];
}

function relo_nama_sumber(string $sumber): string
{
    return $sumber === 'backbone' ? 'Backbone' : 'Fishbone';
}

/* =========================================================
    PIVOT: status × vendor
    Row: status_bb (Backbone) / general_status (Fishbone)
    Column: vendor (Backbone) / vendor_pulling (Fishbone)
    ========================================================= */

function relo_pivot_vendor(array $filters): array
{
    $params = [];
    $where  = relo_where($filters, $params);

    $st = db()->prepare(
        'SELECT COALESCE(NULLIF(TRIM(`status`), \'\'), \'(No status)\') AS status,
                COALESCE(NULLIF(TRIM(`vendor`), \'\'), \'NY Assign\') AS vendor,
                COUNT(*) AS n
         FROM ' . relo_union_sql() . ' WHERE ' . $where
        . ' GROUP BY status, vendor'
    );
    $st->execute($params);

    $data      = [];
    $statusSet = [];
    $vendorSet = [];

    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $status = (string) $row['status'];
        $vendor = (string) $row['vendor'];
        $n      = (float) $row['n'];

        $statusSet[$status] = true;
        $vendorSet[$vendor] = true;
        $data[$status][$vendor] = ($data[$status][$vendor] ?? 0) + $n;
    }

    $labelColumn = array_keys($vendorSet);
    sort($labelColumn, SORT_NATURAL | SORT_FLAG_CASE);

    $kolom = [];
    $totalPerColumn = [];
    foreach ($labelColumn as $i => $label) {
        $key = 'c' . $i;
        $kolom[] = ['key' => $key, 'label' => $label, 'tampil' => $label];
        $totalPerColumn[$key] = 0.0;
    }

    $daftarStatus = array_keys($statusSet);
    usort($daftarStatus, 'relo_status_urutan');

    $baris = [];
    $grand = 0.0;
    foreach ($daftarStatus as $status) {
        $nilaiRow = [];
        $totalRow = 0.0;
        foreach ($kolom as $k) {
            $v = (float) ($data[$status][$k['label']] ?? 0);
            $nilaiRow[$k['key']] = $v;
            $totalRow += $v;
            $totalPerColumn[$k['key']] += $v;
        }
        $baris[] = [
            'status' => $status,
            'nilai'  => $nilaiRow,
            'total'  => $totalRow,
        ];
        $grand += $totalRow;
    }

    return [
        'kolom' => $kolom,
        'baris' => $baris,
        'total' => $totalPerColumn,
        'grand' => $grand,
    ];
}

/* =========================================================
    LIST WO: kolom mengikuki sumber
    - All: dua tabel terpisah (Backbone + Fishbone) dengan kolom Construction type
    - Backbone / Fishbone: satu tabel dengan kolom khusus sumber itu
    ========================================================= */

function relo_kolom_backbone(bool $denganConstruction): array
{
    $kolom = [['key' => 'wo_id', 'label' => 'WO ID']];
    if ($denganConstruction) {
        $kolom[] = ['key' => 'construction', 'label' => 'Construction type'];
    }
    return array_merge($kolom, [
        ['key' => 'phase',         'label' => 'Phase'],
        ['key' => 'project_name',  'label' => 'Project Name'],
        // General Status menggantikan posisi lama Road Segment.
        ['key' => 'status',        'label' => 'General Status'],
        ['key' => 'vendor',        'label' => 'Vendor'],
        ['key' => 'pid',           'label' => 'PID'],
        ['key' => 'city',          'label' => 'City'],
        ['key' => 'type',          'label' => 'Type'],
        // Road Segment dipindah tepat setelah Type.
        ['key' => 'ruas_jalan',    'label' => 'Road Segment'],
        ['key' => 'actual_survey', 'label' => 'Actual Survey'],
        ['key' => 'plan_start',    'label' => 'plan start'],
        ['key' => 'actual_start',  'label' => 'actual start'],
        ['key' => 'plan_finish',   'label' => 'plan finish'],
        ['key' => 'actual_finish', 'label' => 'actual finish'],
    ]);
}

function relo_kolom_fishbone(bool $denganConstruction): array
{
    $kolom = [['key' => 'wo_id', 'label' => 'WO ID']];
    if ($denganConstruction) {
        $kolom[] = ['key' => 'construction', 'label' => 'Construction type'];
    }
    return array_merge($kolom, [
        ['key' => 'phase',                  'label' => 'Phase'],
        ['key' => 'project_name',           'label' => 'Project Name'],
        // general status menggantikan posisi lama road segment.
        ['key' => 'status',                 'label' => 'general status'],
        ['key' => 'site_id',                'label' => 'Site ID'],
        ['key' => 'city',                   'label' => 'city'],
        ['key' => 'vendor_trenching',       'label' => 'Vendor Trenching'],
        ['key' => 'vendor_pulling',         'label' => 'Vendor Pulling'],
        ['key' => 'fishbone_type',          'label' => 'fishbone type'],
        ['key' => 'pid',                    'label' => 'PID'],
        ['key' => 'work_type',              'label' => 'Work Type'],
        // road segment dipindah tepat setelah Work Type.
        ['key' => 'ruas_jalan',             'label' => 'road segment'],
        ['key' => 'plan_start_trenching',   'label' => 'plan start trenching'],
        ['key' => 'actual_start_trenching', 'label' => 'actual start trenching'],
        ['key' => 'plan_finish_trenching',  'label' => 'plan finish trenching'],
        ['key' => 'actual_finish_trenching','label' => 'actual finish trenching'],
        ['key' => 'plan_start_pulling',     'label' => 'plan start pulling'],
        ['key' => 'actual_start_pulling',   'label' => 'actual start pulling'],
        ['key' => 'plan_finish_pulling',    'label' => 'plan finish pulling'],
        ['key' => 'actual_finish_pulling',  'label' => 'actual finish pulling'],
        ['key' => 'plan_start_boring',      'label' => 'plan start boring'],
        ['key' => 'actual_start_boring',    'label' => 'actual start boring'],
        ['key' => 'plan_finish_boring',     'label' => 'plan finish boring'],
        ['key' => 'actual_finish_boring',   'label' => 'actual finish boring'],
    ]);
}

function relo_tabel_data(array $filters, array $params, string $where): array
{
    $sumber = (string) ($filters['sumber'] ?? 'all');
    $daftar = $sumber === 'all' ? ['backbone', 'fishbone'] : [$sumber];
    $denganConstruction = $sumber === 'all';

    $bagian = [];
    $total  = 0;

    foreach ($daftar as $src) {
        $p = $params;
        $w = $where;
        if ($sumber === 'all') {
            $w .= ' AND `sumber` = :s_tabel';
            $p['s_tabel'] = $src;
        }

        $st = db()->prepare(
            'SELECT wo_id, phase, project_name, ruas_jalan, vendor, pid, city, `status`, `type`,
                    site_id, vendor_trenching, vendor_pulling, fishbone_type, work_type,
                    plan_start_trenching, actual_start_trenching,
                    plan_finish_trenching, actual_finish_trenching,
                    plan_start_pulling, actual_start_pulling,
                    plan_finish_pulling, actual_finish_pulling,
                    plan_start_boring, actual_start_boring,
                    plan_finish_boring, actual_finish_boring,
                    actual_survey, plan_start, actual_start, plan_finish, actual_finish
             FROM ' . relo_union_sql() . ' WHERE ' . $w
            . ' ORDER BY wo_id'
        );
        $st->execute($p);

        $baris = [];
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $baris[] = [
                'wo_id'                  => (string) ($row['wo_id'] ?? ''),
                'construction'           => relo_nama_sumber($src),
                'phase'                  => (string) ($row['phase'] ?? ''),
                'project_name'           => (string) ($row['project_name'] ?? ''),
                'ruas_jalan'             => (string) ($row['ruas_jalan'] ?? ''),
                'vendor'                 => (string) ($row['vendor'] ?? ''),
                'pid'                    => (string) ($row['pid'] ?? ''),
                'city'                   => (string) ($row['city'] ?? ''),
                'status'                 => (string) ($row['status'] ?? ''),
                'type'                   => (string) ($row['type'] ?? ''),
                'actual_survey'          => (string) ($row['actual_survey'] ?? ''),
                'plan_start'             => (string) ($row['plan_start'] ?? ''),
                'actual_start'           => (string) ($row['actual_start'] ?? ''),
                'plan_finish'            => (string) ($row['plan_finish'] ?? ''),
                'actual_finish'          => (string) ($row['actual_finish'] ?? ''),
                'site_id'                => (string) ($row['site_id'] ?? ''),
                'vendor_trenching'       => (string) ($row['vendor_trenching'] ?? ''),
                'vendor_pulling'         => (string) ($row['vendor_pulling'] ?? ''),
                'fishbone_type'          => (string) ($row['fishbone_type'] ?? ''),
                'work_type'              => (string) ($row['work_type'] ?? ''),
                'plan_start_trenching'   => (string) ($row['plan_start_trenching'] ?? ''),
                'actual_start_trenching' => (string) ($row['actual_start_trenching'] ?? ''),
                'plan_finish_trenching'  => (string) ($row['plan_finish_trenching'] ?? ''),
                'actual_finish_trenching'=> (string) ($row['actual_finish_trenching'] ?? ''),
                'plan_start_pulling'     => (string) ($row['plan_start_pulling'] ?? ''),
                'actual_start_pulling'   => (string) ($row['actual_start_pulling'] ?? ''),
                'plan_finish_pulling'    => (string) ($row['plan_finish_pulling'] ?? ''),
                'actual_finish_pulling'  => (string) ($row['actual_finish_pulling'] ?? ''),
                'plan_start_boring'      => (string) ($row['plan_start_boring'] ?? ''),
                'actual_start_boring'    => (string) ($row['actual_start_boring'] ?? ''),
                'plan_finish_boring'     => (string) ($row['plan_finish_boring'] ?? ''),
                'actual_finish_boring'   => (string) ($row['actual_finish_boring'] ?? ''),
            ];
        }

        $kolom = $src === 'backbone'
            ? relo_kolom_backbone($denganConstruction)
            : relo_kolom_fishbone($denganConstruction);

        $bagian[] = [
            'sumber' => $src,
            'judul'  => relo_nama_sumber($src),
            'kolom'  => $kolom,
            'baris'  => $baris,
            'total'  => count($baris),
        ];
        $total += count($baris);
    }

    return ['total' => $total, 'tabel' => $bagian];
}

function relo_detail_data(array $filters): array
{
    $cfg = config('relokasi_jabar');

    $params = [];
    $where  = relo_where($filters, $params);

    $total = (float) skalar(
        'SELECT COUNT(*) FROM ' . relo_union_sql() . ' WHERE ' . $where,
        $params
    );

    // Donut: jumlah yang sudah ter-achieve vs sisanya.
    // Universe Achieved sama dengan kartu Summary: Backbone memakai daftar
    // status_achievement_backbone (status_bb), Fishbone memakai
    // status_achievement_fishbone (general_status).
    $p     = $params;
    $inBb  = status_in((array) $cfg['status_achievement_backbone'], 'ab', $p);
    $inFb  = status_in((array) $cfg['status_achievement_fishbone'], 'af', $p);
    // Donut (utama dan kecil) tidak menghitung 07. Drop dan 08. Not Required.
    $inEx        = status_in(relo_status_exclude_donut(), 'ex', $p);
    $whereDonut  = $where . ' AND (`status` IS NULL OR TRIM(`status`) NOT IN (' . $inEx . '))';
    $st = db()->prepare(
        'SELECT CASE WHEN (`sumber` = \'backbone\' AND `status` IN (' . $inBb . '))
                       OR (`sumber` = \'fishbone\' AND `status` IN (' . $inFb . '))
                     THEN \'Achieved\' ELSE \'Not Achieved\' END AS label,
                COUNT(*) AS n
         FROM ' . relo_union_sql() . ' WHERE ' . $whereDonut
        . ' GROUP BY label ORDER BY FIELD(label, \'Achieved\', \'Not Achieved\')'
    );
    $st->execute($p);
    $barisDonut = $st->fetchAll(PDO::FETCH_ASSOC);
    $labelAda = [];
    foreach ($barisDonut as $r) {
        $labelAda[(string) ($r['label'] ?? '')] = true;
    }
    // Pastikan dua sisi perbandingan selalu tampil, termasuk saat nilainya 0.
    $tambahan = [];
    if (!isset($labelAda['Achieved'])) {
        $tambahan[] = ['label' => 'Achieved', 'n' => 0];
    }
    if (!isset($labelAda['Not Achieved'])) {
        $tambahan[] = ['label' => 'Not Achieved', 'n' => 0];
    }
    if ($tambahan) {
        $barisDonut = array_merge($tambahan, $barisDonut);
    }
    $donut = relo_segment($barisDonut, ['#7A3B48', '#B8BDC9']);
    $donut['judul'] = 'Achievement';
    $donut['ket']   = 'Achieved = ' . implode(', ', (array) $cfg['status_achievement_backbone']) . ' (same as the Summary card). Excludes ' . implode(', ', relo_status_exclude_donut()) . '.';

    // Bar: komposisi general status (status_bb untuk backbone, general_status untuk fishbone).
    $st = db()->prepare(
        'SELECT COALESCE(NULLIF(TRIM(`status`), \'\'), \'(No status)\') AS label,
                COUNT(*) AS n
         FROM ' . relo_union_sql() . ' WHERE ' . $where . ' GROUP BY label'
    );
    $st->execute($params);
    $barisStatus = $st->fetchAll(PDO::FETCH_ASSOC);
    usort($barisStatus, static function (array $a, array $b): int {
        return relo_status_urutan((string) $a['label'], (string) $b['label']);
    });
    $bar = relo_segment(
        $barisStatus,
        ['#7A3B48', '#B25A3A', '#2D6A5F', '#8A6D2B', '#6A5A8C', '#3E6B8A', '#8A4B4B', '#52606D', '#274060']
    );
    $bar['judul'] = 'General status';
    $bar['ket']   = 'status_bb for Backbone and general_status for Fishbone.';

    // Donut kecil kiri/kanan: persentase Achieved per type (Fishbone, Backbone).
    // Achieved memakai daftar status yang sama dengan donut utama dan kartu Summary.
    $st = db()->prepare(
        'SELECT `sumber`, COUNT(*) AS n,
                COALESCE(SUM(CASE WHEN (`sumber` = \'backbone\' AND `status` IN (' . $inBb . '))
                                    OR (`sumber` = \'fishbone\' AND `status` IN (' . $inFb . '))
                                  THEN 1 ELSE 0 END), 0) AS a
         FROM ' . relo_union_sql() . ' WHERE ' . $whereDonut . ' GROUP BY `sumber`'
    );
    $st->execute($p);
    $nSumber = ['fishbone' => ['n' => 0.0, 'a' => 0.0], 'backbone' => ['n' => 0.0, 'a' => 0.0]];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (string) ($row['sumber'] ?? '');
        if (isset($nSumber[$key])) {
            $nSumber[$key] = ['n' => (float) $row['n'], 'a' => (float) $row['a']];
        }
    }
    $miniDonut = [
        'fishbone' => [
            'label' => 'Fishbone',
            'nilai' => $nSumber['fishbone']['a'],   // jumlah Achieved
            'total' => $nSumber['fishbone']['n'],   // jumlah WO type ini
            'warna' => '#2D6A5F',
        ],
        'backbone' => [
            'label' => 'Backbone',
            'nilai' => $nSumber['backbone']['a'],
            'total' => $nSumber['backbone']['n'],
            'warna' => '#3B5F8A',
        ],
    ];

    return [
        'filter'       => $filters,
        'total'        => $total,
        'donut'        => $donut,
        'bar'          => $bar,
        'mini_donut'   => $miniDonut,
        'pivot_vendor' => relo_pivot_vendor($filters),
        'tabel'        => relo_tabel_data($filters, $params, $where),
    ];
}