<?php
declare(strict_types=1);

// Query tambahan untuk halaman Summary Rebuild (RBL): kartu, chart, pivot,
// Work Duration Analysis (WDA), KPI, dan project closing.
// Semua nilai difilter memakai prepared statement.

require_once __DIR__ . '/queries_RBL_api.php';

/* =========================================================
   BANTUAN
========================================================= */

function rbl_bersih_nilai($mentah): array
{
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

    return array_values(array_unique($nilai));
}

function rbl_placeholder(array $nilai, array &$params, string $awalan): string
{
    $ph = [];
    foreach ($nilai as $i => $v) {
        $nama = $awalan . $i;
        $ph[] = ':' . $nama;
        $params[$nama] = $v;
    }

    return implode(',', $ph);
}

function rbl_status_achievement_placeholder(array &$params): string
{
    $ph = [];
    foreach (config('status_achievement') as $i => $status) {
        $nama = 'ach' . $i;
        $ph[] = ':' . $nama;
        $params[$nama] = $status;
    }

    return implode(',', $ph);
}

/* =========================================================
   FILTER CHART (TERPISAH DARI FILTER UTAMA)
========================================================= */

function rbl_chart_filters(array $filters): array
{
    $opsi = rbl_filter_opsi();

    $tahunTersedia = array_map(function ($o): string {
        return (string) $o['value'];
    }, $opsi['f1']['opsi']);

    $bulanTersedia = array_map(function ($o): string {
        return (string) $o['value'];
    }, $opsi['f2']['opsi']);

    $tahunMentah = $_GET['chart_years'] ?? null;
    if ($tahunMentah === null) {
        $tahun = !empty($filters['f1']) ? $filters['f1'] : [];
    } else {
        $tahun = rbl_bersih_nilai($tahunMentah);
    }

    $tahun = array_values(array_intersect($tahun, $tahunTersedia));
    if (!$tahun) {
        $tahun = in_array(date('Y'), $tahunTersedia, true)
            ? [date('Y')]
            : [($tahunTersedia[0] ?? date('Y'))];
    }

    // Versi lama menampilkan semua bulan bila filter bulan chart kosong.
    $bulanMentah = $_GET['chart_months'] ?? null;
    $bulan = $bulanMentah === null ? [] : rbl_bersih_nilai($bulanMentah);
    $bulan = array_values(array_intersect($bulan, $bulanTersedia));
    if (!$bulan) {
        $bulan = $bulanTersedia ?: config('urutan_bulan');
    }

    return [$tahun, $bulan];
}

/* =========================================================
   KARTU ATAS
========================================================= */

function rbl_kartu_atas(string $where, array $params): array
{
    $mentah = rbl_kartu($where, $params);

    $definisi = [
        ['key' => 'funnel',  'label' => 'Funnel Feasibility',    'warna' => '#2D6A5F'],
        ['key' => 'memo',    'label' => 'Memo Released',         'warna' => '#274060'],
        ['key' => 'docs',    'label' => 'Documents Preparation', 'warna' => '#3E6B8A'],
        ['key' => 'abd',     'label' => 'ABD Submitted',         'warna' => '#8A6D2B'],
        ['key' => 'waiting', 'label' => 'Waiting ABD',           'warna' => '#6A5A8C'],
        ['key' => 'skom',    'label' => 'NY SKOM',               'warna' => '#B25A3A'],
        ['key' => 'permit',  'label' => 'Permit Issue',          'warna' => '#8A4B4B'],
    ];

    $kartu = [];
    foreach ($definisi as $def) {
        $kartu[] = [
            'key'   => $def['key'],
            'label' => $def['label'],
            'warna' => $def['warna'],
            'nilai' => (float) ($mentah[$def['key']] ?? 0),
            'sub'   => 'HP',
        ];
    }

    $kartu[] = [
        'key'   => 'weeks',
        'label' => 'Weeks',
        'warna' => '#52606D',
        'nilai' => (float) date('W'),
        'sub'   => 'Current week',
    ];

    return $kartu;
}

/* =========================================================
   CHART TARGET VS ACHIEVEMENT
========================================================= */

function rbl_chart_data(array $tahun, array $bulan): array
{
    $urutan = config('urutan_bulan');
    $bulan  = array_values(array_intersect($urutan, $bulan));
    if (!$bulan) {
        $bulan = $urutan;
    }

    $params = [];
    $phYear = rbl_placeholder($tahun, $params, 'cy');
    $phMonth = rbl_placeholder($bulan, $params, 'cm');

    $sqlTarget = 'SELECT TRIM(month) AS bulan, COALESCE(SUM(target), 0) AS total
                  FROM rbl_target
                  WHERE year IN (' . $phYear . ')
                    AND month IN (' . $phMonth . ')
                  GROUP BY TRIM(month)';

    $st = db()->prepare($sqlTarget);
    $st->execute($params);
    $targetMap = [];
    foreach ($st->fetchAll() as $row) {
        $targetMap[(string) $row['bulan']] = (float) $row['total'];
    }

    $angkaMonth = [];
    foreach ($bulan as $nama) {
        $angka = rbl_bulan_ke_angka($nama);
        if ($angka !== null) {
            $angkaMonth[] = $angka;
        }
    }

    // Placeholder terpisah: query achievement tidak memakai placeholder bulan
    // berbentuk nama (cm*), jadi jangan bawa parameter itu ikut terikat.
    $paramsAch = [];
    $phYearAch = rbl_placeholder($tahun, $paramsAch, 'cy');
    $phAngka = rbl_placeholder($angkaMonth, $paramsAch, 'cn');
    $ach = rbl_status_achievement_placeholder($paramsAch);
    // Area type: memakai daftar default yang sama dengan filter utama (f7).
    $phArea = rbl_placeholder(rbl_area_default(), $paramsAch, 'car');

    // Flagging POC: hanya NULL dan '0' (Not POC) yang dihitung sebagai achievement.
    $sqlAch = 'SELECT month_construction AS bulan, COALESCE(SUM(hp_final), 0) AS total
               FROM master_rbl
               WHERE year_cons IN (' . $phYearAch . ')
                 AND month_construction IN (' . $phAngka . ')
                 AND general_status_lm_feeder IN (' . $ach . ')
                 AND flagging_project_type IN (' . $phArea . ')
                 AND (flaging_114k IS NULL OR flaging_114k = \'0\')
               GROUP BY month_construction';

    $st = db()->prepare($sqlAch);
    $st->execute($paramsAch);
    $achMap = [];
    foreach ($st->fetchAll() as $row) {
        $nama = rbl_bulan_nama((int) $row['bulan']);
        if ($nama !== '') {
            $achMap[$nama] = (float) $row['total'];
        }
    }

    $label = [];
    $target = [];
    $achievement = [];
    foreach ($urutan as $m) {
        $label[] = $m;
        $target[] = (float) ($targetMap[$m] ?? 0);
        $achievement[] = (float) ($achMap[$m] ?? 0);
    }

    $totalTarget = array_sum($target);
    $totalAchievement = array_sum($achievement);
    $success = $totalTarget > 0 ? round($totalAchievement / $totalTarget * 100, 1) : 0.0;

    return [
        'bulan'             => $label,
        'target'            => $target,
        'achievement'       => $achievement,
        'total_target'      => $totalTarget,
        'total_achievement' => $totalAchievement,
        'success_rate'      => $success,
        'tahun'             => $tahun,
        'bulan_terpilih'    => $bulan,
    ];
}

/* =========================================================
   PIVOT CONSTRUCTION FUNNEL
========================================================= */

function rbl_hp_log_map(): array
{
    static $peta = null;
    if (is_array($peta)) {
        return $peta;
    }

    $peta = [];
    try {
        $rows = db()->query("SELECT general_status, hp_total FROM b2s_hp_log WHERE project = 'RBL'")->fetchAll();
        foreach ($rows as $row) {
            $peta[(string) $row['general_status']] = (float) $row['hp_total'];
        }
    } catch (Throwable $e) {
        error_log('rbl_hp_log: ' . $e->getMessage());
    }

    return $peta;
}

function rbl_pivot_tabel(string $where, array $params, string $dimensi, bool $indikator = false): array
{
    $boleh = ['flagging_project_type', 'city'];
    if (!in_array($dimensi, $boleh, true)) {
        $dimensi = 'flagging_project_type';
    }

    // Tidak ada pengecualian status drop: filter f8 default sudah menghapus 07. Drop.
    $sql = 'SELECT general_status_lm_feeder AS status,
                   `' . $dimensi . '` AS nilai,
                   COALESCE(SUM(hp_final), 0) AS hp
            FROM master_rbl
            WHERE ' . $where . '
              AND general_status_lm_feeder IS NOT NULL
              AND TRIM(general_status_lm_feeder) <> \'\'
              AND general_status_lm_feeder <> \'0\'
              AND `' . $dimensi . '` IS NOT NULL
              AND TRIM(`' . $dimensi . '`) <> \'\'
              AND `' . $dimensi . '` <> \'0\'
            GROUP BY general_status_lm_feeder, `' . $dimensi . '`
            ORDER BY general_status_lm_feeder, `' . $dimensi . '`';

    $st = db()->prepare($sql);
    $st->execute($params);

    $data = [];
    $statusSet = [];
    $kolomSet = [];

    foreach ($st->fetchAll() as $row) {
        $status = (string) $row['status'];
        $nilai  = (string) $row['nilai'];
        $hpValue = (float) $row['hp'];

        $statusSet[$status] = true;
        $kolomSet[$nilai] = true;
        $data[$status][$nilai] = $hpValue;
    }

    $labelColumn = array_keys($kolomSet);
    sort($labelColumn, SORT_NATURAL | SORT_FLAG_CASE);

    $kolom = [];
    $totalPerColumn = [];
    foreach ($labelColumn as $i => $label) {
        $key = 'c' . $i;
        $kolom[] = ['key' => $key, 'label' => $label];
        $totalPerColumn[$key] = 0.0;
    }

    $daftarStatus = array_keys($statusSet);
    sort($daftarStatus, SORT_NATURAL | SORT_FLAG_CASE);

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

    $petaIndikator = [];
    if ($indikator && $baris) {
        $log = rbl_hp_log_map();
        foreach ($baris as $i => $row) {
            if (!array_key_exists($row['status'], $log)) {
                continue;
            }

            $selisih = $row['total'] - (float) $log[$row['status']];
            if ($selisih > 0) {
                $petaIndikator[$i] = ['arah' => 'up', 'teks' => '+' . angka($selisih) . ' ▲'];
            } elseif ($selisih < 0) {
                $petaIndikator[$i] = ['arah' => 'down', 'teks' => '-' . angka(abs($selisih)) . ' ▼'];
            }
        }
    }

    return [
        'kolom'     => $kolom,
        'baris'     => $baris,
        'total'     => $totalPerColumn,
        'grand'     => $grand,
        'indikator' => $petaIndikator,
    ];
}

/* =========================================================
   WORK DURATION ANALYSIS
========================================================= */

function rbl_wda_data(array $filters): array
{
    $params = [];
    $where  = rbl_build_where($filters, $params);
    $where .= " AND general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'";

    $sql = 'SELECT CEILING(AVG(CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END)) AS preparation,
                   CEILING(AVG(CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END)) AS construction,
                   CEILING(AVG(CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END)) AS documentation,
                   CEILING(AVG(duration_memo_to_complete)) AS compproj
            FROM master_rbl
            WHERE ' . $where;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    $params1 = [];
    $where1 = ['1=1'];
    if (!empty($filters['f1'])) {
        $where1[] = 'year_cons IN (' . rbl_placeholder($filters['f1'], $params1, 'wy') . ')';
    }
    $where1[] = "general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'";

    $sqlHp = 'SELECT COALESCE(SUM(CASE WHEN status_be_lastmile IN (
                    \'Teco Done\',
                    \'Waiting for BAST Approval\',
                    \'Waiting for Complete Approval\',
                    \'BAST Approval Done, Waiting GI\',
                    \'DONE\'
                  ) THEN hp_final ELSE 0 END), 0) AS up_hp,
                  COALESCE(SUM(hp_final), 0) AS down_hp
            FROM master_rbl
            WHERE ' . implode(' AND ', $where1);

    $st = db()->prepare($sqlHp);
    $st->execute($params1);
    $hp = $st->fetch() ?: [];

    return [
        'preparation'   => (int) ($row['preparation'] ?? 0),
        'construction'  => (int) ($row['construction'] ?? 0),
        'documentation' => (int) ($row['documentation'] ?? 0),
        'compproj'      => (int) ($row['compproj'] ?? 0),
        'up_hp'         => (int) ($hp['up_hp'] ?? 0),
        'down_hp'       => (int) ($hp['down_hp'] ?? 0),
    ];
}

function rbl_barwda_data(array $filters): array
{
    $params = [];
    $where  = rbl_build_where($filters, $params);
    $where .= " AND general_status_lm_feeder IN (
        '01.a. Construction Done (Doc Completed)',
        '01.b. Construction Done (Doc NY Completed)'
    )";

    $sql = 'SELECT contractor_activation,
                   CEILING(AVG(CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END)) AS avg_prep,
                   CEILING(AVG(CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END)) AS avg_cons,
                   CEILING(AVG(CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END)) AS avg_doc
            FROM master_rbl
            WHERE ' . $where . '
            GROUP BY contractor_activation
            ORDER BY contractor_activation';

    $st = db()->prepare($sql);
    $st->execute($params);

    $baris = [];
    foreach ($st->fetchAll() as $row) {
        $prep = (int) ($row['avg_prep'] ?? 0);
        $cons = (int) ($row['avg_cons'] ?? 0);
        $doc  = (int) ($row['avg_doc'] ?? 0);
        $total = $prep + $cons + $doc;

        $baris[] = [
            'contractor' => (string) ($row['contractor_activation'] ?? ''),
            'prep'       => $prep,
            'cons'       => $cons,
            'doc'        => $doc,
            'total'      => $total,
            'prep_pct'   => $total > 0 ? round($prep / $total * 100, 1) : 0.0,
            'cons_pct'   => $total > 0 ? round($cons / $total * 100, 1) : 0.0,
            'doc_pct'    => $total > 0 ? round($doc / $total * 100, 1) : 0.0,
        ];
    }

    return $baris;
}

/* =========================================================
   KPI & PROJECT CLOSING
========================================================= */

function rbl_kpi_data(array $filters, string $mode = 'lastmile'): array
{
    $mode   = $mode === 'lastmile' ? 'lastmile' : 'feeder';
    $colAtp = $mode === 'lastmile' ? 'status_doc_atp_lm' : 'status_doc_atp_fd';

    $params = [];
    $where = '';
    $whereLv = '';
    if (!empty($filters['f1'])) {
        $in = rbl_placeholder($filters['f1'], $params, 'ky');
        $where   = 'WHERE year_full IN (' . $in . ')';
        $whereLv = 'WHERE YEAR(release_date) IN (' . $in . ')';
    }

    $sql = 'SELECT
        COALESCE(SUM(CASE WHEN network_activity_status IN (
            \'Teco Done\',
            \'Waiting for BAST Approval\',
            \'BAST Approval Done, Waiting GI\',
            \'DONE\'
        ) THEN 1 ELSE 0 END), 0) AS done_hp,
        COALESCE(SUM(CASE WHEN network_activity_status IN (
            \'Teco Done\',
            \'Waiting for BAST Approval\',
            \'Waiting for Complete Approval\',
            \'BAST Approval Done, Waiting GI\',
            \'DONE\'
        ) THEN 1 ELSE 0 END), 0) AS total_hp,
        COALESCE(SUM(CASE WHEN network_activity_status IN (
            \'Teco Done\',
            \'DONE\',
            \'BAST Approval Done, Waiting GI\'
        ) THEN 1 ELSE 0 END), 0) AS done_lv2_hp,
        COALESCE(SUM(CASE WHEN network_activity_status IN (
            \'Teco Done\',
            \'Waiting for BAST Approval\',
            \'BAST Approval Done, Waiting GI\',
            \'DONE\'
        ) THEN 1 ELSE 0 END), 0) AS total_lv2_hp
        FROM proj_close ' . $whereLv;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    $doneHp = (int) ($row['done_hp'] ?? 0);
    $totalHp = (int) ($row['total_hp'] ?? 0);
    $doneLv2 = (int) ($row['done_lv2_hp'] ?? 0);
    $totalLv2 = (int) ($row['total_lv2_hp'] ?? 0);

    $paramsB = [];
    $whereB = '';
    if (!empty($filters['f1'])) {
        $whereB = 'WHERE year_full IN (' . rbl_placeholder($filters['f1'], $paramsB, 'by') . ')';
    }

    $sqlB = 'SELECT
        COALESCE(SUM(CASE WHEN `' . $colAtp . '` = \'01. ATP Approved\' THEN hp_final ELSE 0 END), 0) AS done_baut_hp,
        COALESCE(SUM(CASE WHEN `' . $colAtp . '` IN (
            \'01. ATP Approved\',
            \'02. Doc On Review\',
            \'03. Doc Rejected\',
            \'04. Doc NY Submit\',
            \'05. NY Request ATP (SAP Completed)\'
        ) THEN hp_final ELSE 0 END), 0) AS total_baut_hp
        FROM rbl_bast ' . $whereB;

    $st = db()->prepare($sqlB);
    $st->execute($paramsB);
    $rowB = $st->fetch() ?: [];

    $doneBaut = (int) ($rowB['done_baut_hp'] ?? 0);
    $totalBaut = (int) ($rowB['total_baut_hp'] ?? 0);

    return [
        'mode'          => $mode,
        'kpi_1'         => $totalHp > 0 ? round($doneHp / $totalHp * 100, 1) : 0.0,
        'kpi_2'         => $totalLv2 > 0 ? round($doneLv2 / $totalLv2 * 100, 1) : 0.0,
        'kpi_3'         => $totalBaut > 0 ? round($doneBaut / $totalBaut * 100, 1) : 0.0,
        'done_hp'       => $doneHp,
        'total_hp'      => $totalHp,
        'done_lv2_hp'   => $doneLv2,
        'total_lv2_hp'  => $totalLv2,
        'done_baut_hp'  => $doneBaut,
        'total_baut_hp' => $totalBaut,
    ];
}

function rbl_project_closing(): array
{
    $sql = 'SELECT
        COUNT(CASE WHEN network_activity_status IN (
            \'Activity Cancelled\',
            \'Activity Cancellation in Progress\',
            \'Teco Done\',
            \'DONE\',
            \'BAST Approval Done, Waiting GI\',
            \'Waiting for BAST Approval\'
        ) THEN pidact END) AS total_activity,
        COUNT(CASE WHEN network_activity_status IN (
            \'Activity Cancelled\',
            \'Activity Cancellation in Progress\',
            \'Teco Done\',
            \'DONE\',
            \'BAST Approval Done, Waiting GI\',
            \'Waiting for BAST Approval\',
            \'Waiting for Complete Approval\',
            \'In Progress\',
            \'Waiting to Assign Waspang\'
        ) THEN pidact END) AS total_project,
        COUNT(CASE WHEN network_activity_status IN (
            \'Activity Cancelled\',
            \'Activity Cancellation in Progress\',
            \'Teco Done\',
            \'DONE\',
            \'BAST Approval Done, Waiting GI\',
            \'Waiting for BAST Approval\'
        ) THEN year_released END) AS top_activity,
        COUNT(CASE WHEN network_activity_status IN (
            \'Activity Cancelled\',
            \'Activity Cancellation in Progress\',
            \'Teco Done\',
            \'DONE\',
            \'BAST Approval Done, Waiting GI\',
            \'Waiting for BAST Approval\',
            \'Waiting for Complete Approval\',
            \'In Progress\',
            \'Waiting to Assign Waspang\'
        ) THEN year_released END) AS total_activity_big
        FROM proj_close
        WHERE year_released IS NOT NULL AND year_released != \'0\' AND year_released != 0';

    $row = db()->query($sql)->fetch() ?: [];

    $totalActivity = (int) ($row['total_activity'] ?? 0);
    $totalProject  = (int) ($row['total_project'] ?? 0);
    $topActivity   = (int) ($row['top_activity'] ?? 0);
    $totalBig      = (int) ($row['total_activity_big'] ?? 0);

    return [
        'total_activity' => $totalActivity,
        'total_project'  => $totalProject,
        'pct_big'        => $totalBig > 0 ? round($topActivity / $totalBig * 100, 1) : 0.0,
    ];
}

/* =========================================================
   DATA LENGKAP SUMMARY
========================================================= */

function rbl_summary_data(array $filters, array $chartYear, array $chartMonth): array
{
    $params = [];
    $where = rbl_build_where($filters, $params);

    $target = rbl_target($filters);
    $agregat = rbl_ringkasan_agregat($where, $params);
    $achievement = (float) $agregat['achievement'];
    $persen = $target > 0 ? round($achievement / $target * 100, 1) : 0.0;

    return [
        'ringkasan' => [
            'target'      => $target,
            'achievement' => $achievement,
            'sisa'        => max($target - $achievement, 0),
            'persen'      => $persen,
            'area'        => $agregat['area'],
            'cluster'     => $agregat['cluster'],
            'hp_total'    => $agregat['hp_total'],
        ],
        'kartu'       => rbl_kartu_atas($where, $params),
        'chart'       => rbl_chart_data($chartYear, $chartMonth),
        'chart_tahun' => $chartYear,
        'chart_bulan' => $chartMonth,
        'pivot_tipe'  => rbl_pivot_tabel($where, $params, 'flagging_project_type', true),
        'pivot_kota'  => rbl_pivot_tabel($where, $params, 'city'),
        'wda'         => rbl_wda_data($filters),
        'barwda'      => rbl_barwda_data($filters),
        'kpi_lm'      => rbl_kpi_data($filters, 'lastmile'),
        'kpi_fd'      => rbl_kpi_data($filters, 'feeder'),
        'closing'     => rbl_project_closing(),
        'periode'     => rbl_periode_label($filters),
        'hp_label'    => 'HP Final',
    ];
}
