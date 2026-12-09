<?php
declare(strict_types=1);

// Semua query khusus Rebuild (RBL). Semua nilai difilter memakai prepared statement.

/* =========================================================
   BANTUAN
========================================================= */

function rbl_opsi_kolom(string $kolom, string $urut = 'ASC', array $kecuali = []): array
{
    $bagian = [
        '`' . $kolom . '` IS NOT NULL',
        "TRIM(`" . $kolom . "`) <> ''",
        "`" . $kolom . "` <> '0'",
    ];

    foreach ($kecuali as $nilai) {
        $bagian[] = "`" . $kolom . "` <> " . db()->quote((string) $nilai);
    }

    $sql = 'SELECT DISTINCT `' . $kolom . '` AS v FROM master_rbl WHERE '
        . implode(' AND ', $bagian)
        . ' ORDER BY v ' . ($urut === 'DESC' ? 'DESC' : 'ASC');

    return array_map('strval', db()->query($sql)->fetchAll(PDO::FETCH_COLUMN));
}

function rbl_tahun_terbaru(): string
{
    $tahun = db()->query("SELECT year_cons FROM master_rbl
        WHERE year_cons IS NOT NULL
          AND TRIM(year_cons) <> ''
          AND year_cons <> '0'
          AND year_cons NOT IN ('None', '1970')
        ORDER BY year_cons DESC LIMIT 1")->fetchColumn();

    return $tahun === false ? '' : (string) $tahun;
}

function rbl_bulan_ke_angka(string $nama): ?int
{
    static $peta = [
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
        'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
        'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
    ];

    return $peta[strtolower(trim($nama))] ?? null;
}

function rbl_bulan_nama(int $angka): string
{
    $urut = config('urutan_bulan');
    $idx  = $angka - 1;

    return $urut[$idx] ?? '';
}

// Normalisasi nilai bulan: angka 1-12 atau nama bulan menjadi nama bulan.
function rbl_bulan_ke_nama($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '') {
        return '';
    }

    if (ctype_digit($nilai)) {
        return rbl_bulan_nama((int) $nilai);
    }

    $angka = rbl_bulan_ke_angka($nilai);
    return $angka === null ? '' : rbl_bulan_nama($angka);
}

function rbl_flagging_poc_opsi(): array
{
    $rows = db()->query("SELECT DISTINCT COALESCE(NULLIF(TRIM(flaging_114k), ''), '0') AS v
        FROM master_rbl ORDER BY v")->fetchAll(PDO::FETCH_COLUMN);

    $opsi = [];
    foreach ($rows as $v) {
        $v = (string) $v;
        $opsi[] = [
            'value' => $v,
            'label' => $v === '0' ? 'Not POC' : $v,
        ];
    }

    return $opsi;
}

// Daftar default Area type (kolom flagging_project_type).
// Dipakai oleh filter utama (f7) dan oleh achievement pada chart Target vs Achievement.
function rbl_area_default(): array
{
    return [
        'Rebuild Regular', 'Rebuild Reguler', 'Rebuild CQT', 'Rebuild (Reg & LD)', 'Rebuild QODN',
        'Rebuild MFD', 'QODN - HW', 'Add Splitter', 'UG',
    ];
}

function rbl_filter_opsi(): array
{
    static $opsi = null;
    if (is_array($opsi)) {
        return $opsi;
    }

    $opsi = [
        'f15' => [
            'label' => 'Week',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('week'),
        ],
        'f1' => [
            'label' => 'Year',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('year_cons', 'DESC', ['None', '1970']),
        ],
        'f2' => [
            'label' => 'Month',
            'tipe'  => 'multi',
            'opsi'  => config('urutan_bulan'),
        ],
        'f3' => [
            'label' => 'Project type',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('project_type'),
        ],
        'f16' => [
            'label' => 'Flagging POC',
            'tipe'  => 'multi',
            'opsi'  => rbl_flagging_poc_opsi(),
        ],
        'f13' => [
            'label' => 'Region',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('region'),
        ],
        'f4' => [
            'label' => 'City',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('city'),
        ],
        'f5_lm' => [
            'label' => 'Lastmile Contractor',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('contractor_lm'),
        ],
        'f5_feeder' => [
            'label' => 'Feeder Contractor',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('contractor_feeder'),
        ],
        'f5_activation' => [
            'label' => 'Activation Contractor',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('contractor_activation'),
        ],
        'f6' => [
            'label' => 'ONT Status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('ont_test_status', 'ASC', ['#REF!']),
        ],
        'f7' => [
            'label' => 'Area type',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('flagging_project_type', 'ASC', ['Not Found']),
        ],
        'f14' => [
            'label' => 'Funnel status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('status_approval_design'),
        ],
        'f8' => [
            'label' => 'General status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('general_status_lm_feeder'),
        ],
        'f11' => [
            'label' => 'Sub status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('sub_status'),
        ],
        'f9' => [
            'label' => 'Overall progress',
            'tipe'  => 'multi',
            'opsi'  => [
                ['value' => '0% - 19%',   'label' => '0% - 19%'],
                ['value' => '20% - 49%',  'label' => '20% - 49%'],
                ['value' => '50% - 84%',  'label' => '50% - 84%'],
                ['value' => '85% - 100%', 'label' => '85% - 100%'],
            ],
        ],
        'f10' => [
            'label' => 'E2E status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('e2e_status'),
        ],
        'f12' => [
            'label' => 'OLT status',
            'tipe'  => 'multi',
            'opsi'  => rbl_opsi_kolom('olt_status'),
        ],
    ];

    // Ubah daftar teks menjadi format value/label yang seragam.
    foreach ($opsi as $key => $grup) {
        $contoh = $grup['opsi'][0] ?? null;
        if (($grup['tipe'] ?? 'multi') !== 'single' && !is_array($contoh)) {
            $opsi[$key]['opsi'] = array_map(function ($v): array {
                return ['value' => (string) $v, 'label' => (string) $v];
            }, $grup['opsi']);
        }
    }

    return $opsi;
}

function rbl_kunci_filter(): array
{
    return [
        'f1', 'f2', 'f3', 'f4', 'f6', 'f7', 'f8', 'f9', 'f10',
        'f11', 'f12', 'f13', 'f14', 'f15', 'f16',
        'f5_lm', 'f5_feeder', 'f5_activation',
    ];
}

function rbl_parse_filters(): array
{
    $filters = [];

    foreach (rbl_kunci_filter() as $k) {
        $mentah = $_GET[$k] ?? [];
        if (!is_array($mentah)) {
            $mentah = [$mentah];
        }

        $nilai = [];
        foreach ($mentah as $v) {
            if (!is_scalar($v)) {
                continue;
            }
            $v = trim((string) $v);
            if ($v !== '') {
                $nilai[] = $v;
            }
        }
        $filters[$k] = array_values(array_unique($nilai));
    }

    // Kunjungan langsung tanpa parameter: pakai default yang sama dengan versi lama.
    // Tautan ?tahun=/?bulan= tetap memakai default lain, lalu menimpa f1/f2 di bawah.
    $adaFilter = isset($_GET['filtered']);

    foreach (rbl_kunci_filter() as $k) {
        if (isset($_GET[$k])) {
            $adaFilter = true;
            break;
        }
    }

    if (!$adaFilter) {
        $opsi = rbl_filter_opsi();

        $tahunOpsi = array_map(function ($o): string {
            return (string) $o['value'];
        }, $opsi['f1']['opsi']);

        $tahunSekarang = date('Y');
        if (in_array($tahunSekarang, $tahunOpsi, true)) {
            $filters['f1'] = [$tahunSekarang];
        } else {
            $tahunTerbaru = rbl_tahun_terbaru();
            $filters['f1'] = $tahunTerbaru === '' ? [] : [$tahunTerbaru];
        }

        $bulanSekarang = date('F');
        $filters['f2'] = [$bulanSekarang];

        $areaDefault = rbl_area_default();
        $areaOpsi = array_map(function ($o): string {
            return (string) $o['value'];
        }, $opsi['f7']['opsi']);
        $filters['f7'] = array_values(array_intersect($areaDefault, $areaOpsi));

        $filters['f16'] = ['0'];

        $statusOpsi = array_map(function ($o): string {
            return (string) $o['value'];
        }, $opsi['f8']['opsi']);
        $filters['f8'] = array_values(array_diff($statusOpsi, ['05.b. NY SKOM', '07. Drop']));
    }

    // Tautan lama dari halaman ringkasan memakai ?tahun=...&bulan=... dan menimpa f1/f2.
    if (isset($_GET['tahun']) && trim((string) $_GET['tahun']) !== '') {
        $filters['f1'] = [trim((string) $_GET['tahun'])];
    }
    if (isset($_GET['bulan']) && trim((string) $_GET['bulan']) !== '') {
        $nama = rbl_bulan_ke_nama($_GET['bulan']);
        if ($nama !== '') {
            $filters['f2'] = [$nama];
        }
    }

    return $filters;
}

/* =========================================================
   WHERE DINAMIS
========================================================= */

function rbl_build_where(array $filters, array &$params, string $alias = ''): string
{
    $p = $alias === '' ? '' : $alias . '.';
    $bagian = ['1=1'];
    $n = 0;

    $map = [
        'f1'  => 'year_cons',
        'f3'  => 'project_type',
        'f4'  => 'city',
        'f6'  => 'ont_test_status',
        'f7'  => 'flagging_project_type',
        'f8'  => 'general_status_lm_feeder',
        'f10' => 'e2e_status',
        'f11' => 'sub_status',
        'f12' => 'olt_status',
        'f13' => 'region',
        'f14' => 'status_approval_design',
        'f15' => 'week',
    ];

    foreach ($map as $key => $kolom) {
        if (empty($filters[$key])) {
            continue;
        }

        $placeholder = [];
        foreach ($filters[$key] as $nilai) {
            $nama = 'w' . $n++;
            $placeholder[] = ':' . $nama;
            $params[$nama] = $nilai;
        }
        $bagian[] = $p . '`' . $kolom . '` IN (' . implode(',', $placeholder) . ')';
    }

    // Month: nama bulan pada UI, angka 1-12 pada kolom month_construction.
    if (!empty($filters['f2'])) {
        $angka = [];
        foreach ($filters['f2'] as $nama) {
            $bulan = rbl_bulan_ke_angka($nama);
            if ($bulan !== null) {
                $angka[] = $bulan;
            }
        }
        $angka = array_values(array_unique($angka));
        if ($angka) {
            $placeholder = [];
            foreach ($angka as $bulan) {
                $nama = 'w' . $n++;
                $placeholder[] = ':' . $nama;
                $params[$nama] = $bulan;
            }
            $bagian[] = $p . 'month_construction IN (' . implode(',', $placeholder) . ')';
        }
    }

    // Flagging POC: nilai kosong/NULL dianggap "0" (Not POC).
    if (!empty($filters['f16'])) {
        $placeholder = [];
        foreach ($filters['f16'] as $nilai) {
            $nama = 'w' . $n++;
            $placeholder[] = ':' . $nama;
            $params[$nama] = $nilai;
        }
        $bagian[] = "COALESCE(NULLIF(TRIM(" . $p . "flaging_114k), ''), '0') IN ("
            . implode(',', $placeholder) . ')';
    }

    // Contractor: tiga kolom, digabung dengan OR seperti versi lama.
    $kontraktor = [];
    $kontraktorMap = [
        'f5_lm'         => 'contractor_lm',
        'f5_feeder'     => 'contractor_feeder',
        'f5_activation' => 'contractor_activation',
    ];
    foreach ($kontraktorMap as $key => $kolom) {
        if (empty($filters[$key])) {
            continue;
        }

        $placeholder = [];
        foreach ($filters[$key] as $nilai) {
            $nama = 'w' . $n++;
            $placeholder[] = ':' . $nama;
            $params[$nama] = $nilai;
        }
        $kontraktor[] = $p . '`' . $kolom . '` IN (' . implode(',', $placeholder) . ')';
    }
    if ($kontraktor) {
        $bagian[] = '(' . implode(' OR ', $kontraktor) . ')';
    }

    // Bucket overall progress.
    if (!empty($filters['f9'])) {
        $bucket = [];
        foreach ($filters['f9'] as $nilai) {
            switch ($nilai) {
                case '0% - 19%':
                    $bucket[] = $p . 'prct_overall_progress <= 0.19';
                    break;
                case '20% - 49%':
                    $bucket[] = '(' . $p . 'prct_overall_progress > 0.19 AND ' . $p . 'prct_overall_progress <= 0.49)';
                    break;
                case '50% - 84%':
                    $bucket[] = '(' . $p . 'prct_overall_progress > 0.49 AND ' . $p . 'prct_overall_progress <= 0.84)';
                    break;
                case '85% - 100%':
                    $bucket[] = $p . 'prct_overall_progress > 0.84';
                    break;
            }
        }
        if ($bucket) {
            $bagian[] = '(' . implode(' OR ', $bucket) . ')';
        }
    }

    return implode(' AND ', $bagian);
}

/* =========================================================
   DATA
========================================================= */

function rbl_target(array $filters): float
{
    $sql = 'SELECT COALESCE(SUM(`target`), 0) FROM rbl_target WHERE 1=1';
    $params = [];

    if (!empty($filters['f1'])) {
        $ph = [];
        foreach ($filters['f1'] as $i => $tahun) {
            $ph[] = ':t' . $i;
            $params['t' . $i] = $tahun;
        }
        $sql .= ' AND `year` IN (' . implode(',', $ph) . ')';
    }

    if (!empty($filters['f2'])) {
        $nama = [];
        foreach ($filters['f2'] as $bulan) {
            $bulan = rbl_bulan_ke_nama($bulan);
            if ($bulan !== '') {
                $nama[] = $bulan;
            }
        }
        $nama = array_values(array_unique($nama));
        if ($nama) {
            $ph = [];
            foreach ($nama as $i => $bulan) {
                $ph[] = ':b' . $i;
                $params['b' . $i] = $bulan;
            }
            $sql .= ' AND `month` IN (' . implode(',', $ph) . ')';
        }
    }

    $st = db()->prepare($sql);
    $st->execute($params);

    return (float) $st->fetchColumn();
}

function rbl_achievement(string $where, array $params): float
{
    $ph = [];
    foreach (config('status_achievement') as $i => $status) {
        $ph[] = ':s' . $i;
        $params['s' . $i] = $status;
    }

    $sql = 'SELECT COALESCE(SUM(hp_final), 0) FROM master_rbl'
        . ' WHERE ' . $where
        . ' AND general_status_lm_feeder IN (' . implode(',', $ph) . ')';

    $st = db()->prepare($sql);
    $st->execute($params);

    return (float) $st->fetchColumn();
}

function rbl_ringkasan_agregat(string $where, array $params): array
{
    $ph = [];
    foreach (config('status_achievement') as $i => $status) {
        $ph[] = ':ach' . $i;
        $params['ach' . $i] = $status;
    }

    $sql = 'SELECT COUNT(*) AS area,
                   COUNT(DISTINCT NULLIF(cluster_id, \'\')) AS cluster,
                   COALESCE(SUM(hp_final), 0) AS hp_total,
                   COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (' . implode(',', $ph) . ')
                       THEN hp_final ELSE 0 END), 0) AS achievement
            FROM master_rbl WHERE ' . $where;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
        'area'        => (int) ($row['area'] ?? 0),
        'cluster'     => (int) ($row['cluster'] ?? 0),
        'hp_total'    => (float) ($row['hp_total'] ?? 0),
        'achievement' => (float) ($row['achievement'] ?? 0),
    ];
}

function rbl_kartu(string $where, array $params): array
{
    $sql = 'SELECT
        COALESCE(SUM(CASE WHEN general_status_lm_feeder <> \'07. Drop\' THEN hp_final ELSE 0 END), 0) AS funnel,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'01.a. Construction Done (Doc Completed)\',
            \'01.b. Construction Done (Doc NY Completed)\'
        ) THEN hp_final ELSE 0 END), 0) AS memo,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'02. Documents Preparation\' THEN hp_final ELSE 0 END), 0) AS docs,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'04.a. On Progress (ABD Submitted)\' THEN hp_final ELSE 0 END), 0) AS abd,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'03. Civil Works Done\',
            \'05.a. SKOM Done\',
            \'04.b. On progress (ABD NY Submit)\'
        ) THEN hp_final ELSE 0 END), 0) AS waiting,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'05.b. NY SKOM\' THEN hp_final ELSE 0 END), 0) AS skom,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'06.a. Re-Permit (Commcase)\',
            \'06.b. Re-Permit (High Compensation)\',
            \'06.d. Re-Permit (Permit PU)\',
            \'06.e. Re-Permit (Permit Process)\'
        ) THEN hp_final ELSE 0 END), 0) AS permit,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'07. Drop\' THEN hp_final ELSE 0 END), 0) AS drop_total
        FROM master_rbl WHERE ' . $where;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
        'funnel'     => (float) ($row['funnel'] ?? 0),
        'memo'       => (float) ($row['memo'] ?? 0),
        'docs'       => (float) ($row['docs'] ?? 0),
        'abd'        => (float) ($row['abd'] ?? 0),
        'waiting'    => (float) ($row['waiting'] ?? 0),
        'skom'       => (float) ($row['skom'] ?? 0),
        'permit'     => (float) ($row['permit'] ?? 0),
        'drop_total' => (float) ($row['drop_total'] ?? 0),
    ];
}

function rbl_periode_label(array $filters): string
{
    $tahun = empty($filters['f1']) ? 'All years' : implode(', ', $filters['f1']);

    $bulan = [];
    foreach (($filters['f2'] ?? []) as $nama) {
        $nama = rbl_bulan_ke_nama($nama);
        if ($nama !== '') {
            $bulan[] = $nama;
        }
    }
    $bulan = $bulan ? implode(', ', array_unique($bulan)) : 'All months';

    return $bulan . ' • ' . $tahun;
}

/* =========================================================
   FORMAT
========================================================= */

function rbl_tgl($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '' || $nilai === '0000-00-00') {
        return '';
    }

    $ts = strtotime($nilai);
    return $ts ? date('d M Y', $ts) : '';
}

function rbl_progress($nilai): string
{
    return number_format((float) $nilai * 100, 0, ',', '.') . '%';
}
