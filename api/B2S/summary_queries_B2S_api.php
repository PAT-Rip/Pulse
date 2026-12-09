<?php
declare(strict_types=1);

// Query tambahan untuk halaman Summary B2S: kartu, chart, pivot,
// Work Duration Analysis (WDA), KPI, dan project closing.
// Semua nilai difilter memakai prepared statement.

require_once __DIR__ . '/queries_B2S_api.php';

/* =========================================================
   BANTUAN
======================================================== */

function b2s_bersih_nilai($mentah): array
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

function b2s_placeholder(array $nilai, array &$params, string $awalan): string
{
    $ph = [];
    foreach ($nilai as $i => $v) {
        $nama = $awalan . $i;
        $ph[] = ':' . $nama;
        $params[$nama] = $v;
    }

    return implode(',', $ph);
}

function b2s_status_achievement_placeholder(array &$params): string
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
======================================================== */

function b2s_chart_filters(array $filters): array
{
    $opsi = b2s_filter_opsi();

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
        $tahun = b2s_bersih_nilai($tahunMentah);
    }

    $tahun = array_values(array_intersect($tahun, $tahunTersedia));
    if (!$tahun) {
        $tahun = in_array(date('Y'), $tahunTersedia, true)
            ? [date('Y')]
            : [($tahunTersedia[0] ?? date('Y'))];
    }

    $bulanMentah = $_GET['chart_months'] ?? null;
    if ($bulanMentah === null) {
        $bulan = !empty($filters['f2']) ? $filters['f2'] : [];
    } else {
        $bulan = b2s_bersih_nilai($bulanMentah);
    }

    $bulan = array_values(array_intersect($bulan, $bulanTersedia));
    if (!$bulan) {
        $bulan = $bulanTersedia ?: config('urutan_bulan');
    }

    return [$tahun, $bulan];
}

/* =========================================================
   KARTU ATAS
======================================================== */

function b2s_kartu_atas(string $where, array $params, string $hp): array
{
    $mentah = b2s_kartu($where, $params, $hp);

    $definisi = [
        ['key' => 'funnel',  'label' => 'Funnel Feasibility',    'warna' => '#274060'],
        ['key' => 'memo',    'label' => 'Memo Released',         'warna' => '#2D6A5F'],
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
   AGREGAT RINGKASAN
======================================================== */

function b2s_ringkasan_agregat(string $where, array $params, string $hp): array
{
    $ach = b2s_status_achievement_placeholder($params);

    $sql = 'SELECT COUNT(*) AS area,
                   COUNT(DISTINCT NULLIF(cluster_id, \'\')) AS cluster,
                   COALESCE(SUM(`' . $hp . '`), 0) AS hp_total,
                   COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (' . $ach . ')
                       THEN `' . $hp . '` ELSE 0 END), 0) AS achievement
            FROM master_isp WHERE ' . $where;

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

/* =========================================================
   CHART TARGET VS ACHIEVEMENT
======================================================== */

function b2s_chart_data(array $tahun, array $bulan, string $hp): array
{
    $urutan = config('urutan_bulan');
    $bulan  = array_values(array_intersect($urutan, $bulan));
    if (!$bulan) {
        $bulan = $urutan;
    }

    $params = [];
    $phYear = b2s_placeholder($tahun, $params, 'cy');
    $phMonth = b2s_placeholder($bulan, $params, 'cm');

    $sqlTarget = 'SELECT TRIM(month) AS bulan, COALESCE(SUM(target), 0) AS total
                  FROM target_b2s_reguler
                  WHERE year IN (' . $phYear . ')
                    AND month IN (' . $phMonth . ')
                  GROUP BY TRIM(month)';

    $st = db()->prepare($sqlTarget);
    $st->execute($params);
    $targetMap = [];
    foreach ($st->fetchAll() as $row) {
        $targetMap[(string) $row['bulan']] = (float) $row['total'];
    }

    $paramsAch = $params;
    $ach = b2s_status_achievement_placeholder($paramsAch);

    $sqlAch = 'SELECT month_name AS bulan, COALESCE(SUM(`' . $hp . '`), 0) AS total
               FROM master_isp
               WHERE year_full IN (' . $phYear . ')
                 AND month_name IN (' . $phMonth . ')
                 AND flagging_area_type <> \'0\'
                 AND general_status_lm_feeder IN (' . $ach . ')
               GROUP BY month_name';

    $st = db()->prepare($sqlAch);
    $st->execute($paramsAch);
    $achMap = [];
    foreach ($st->fetchAll() as $row) {
        $achMap[(string) $row['bulan']] = (float) $row['total'];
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
======================================================== */

function b2s_hp_log_map(): array
{
    static $peta = null;
    if (is_array($peta)) {
        return $peta;
    }

    $peta = [];
    try {
        $rows = db()->query("SELECT general_status, hp_total FROM b2s_hp_log WHERE project = 'B2S'")->fetchAll();
        foreach ($rows as $row) {
            $peta[(string) $row['general_status']] = (float) $row['hp_total'];
        }
    } catch (Throwable $e) {
        error_log('b2s_hp_log: ' . $e->getMessage());
    }

    return $peta;
}

function b2s_pivot_tabel(string $where, array $params, string $hp, string $dimensi, bool $indikator = false): array
{
    $sql = 'SELECT general_status_lm_feeder AS status,
                   `' . $dimensi . '` AS nilai,
                   COALESCE(SUM(`' . $hp . '`), 0) AS hp
            FROM master_isp
            WHERE ' . $where . '
              AND general_status_lm_feeder IS NOT NULL
              AND TRIM(general_status_lm_feeder) <> \'\'
              AND general_status_lm_feeder <> \'0\'
              AND general_status_lm_feeder <> \'14. Drop\'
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
        $log = b2s_hp_log_map();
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
======================================================== */

function b2s_wda_data(array $filters): array
{
    $params = [];
    $where  = b2s_build_where($filters, $params);
    $where .= " AND general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'";

    $sql = 'SELECT CEILING(AVG(CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END)) AS preparation,
                   CEILING(AVG(CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END)) AS construction,
                   CEILING(AVG(CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END)) AS documentation,
                   CEILING(AVG(memo_date__to_complete_project)) AS compproj
            FROM master_isp
            WHERE ' . $where;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    $params1 = [];
    $where1 = ['1=1'];
    if (!empty($filters['f1'])) {
        $where1[] = 'year_full IN (' . b2s_placeholder($filters['f1'], $params1, 'wy') . ')';
    }
    $where1[] = "general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'";

    $sqlHp = 'SELECT COALESCE(SUM(CASE WHEN status_be IN (
                    \'Teco Done\',
                    \'Waiting for BAST Approval\',
                    \'Waiting for Complete Approval\',
                    \'BAST Approval Done, Waiting GI\',
                    \'DONE\'
                  ) THEN hp_final ELSE 0 END), 0) AS up_hp,
                  COALESCE(SUM(hp_final), 0) AS down_hp
            FROM master_isp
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

function b2s_barwda_data(array $filters): array
{
    $params = [];
    $where  = b2s_build_where($filters, $params);
    $where .= " AND general_status_lm_feeder IN (
        '01.a. Construction Done (Doc Completed)',
        '01.b. Construction Done (Doc NY Completed)'
    )";

    $sql = 'SELECT contractor_lm,
                   CEILING(AVG(CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END)) AS avg_prep,
                   CEILING(AVG(CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END)) AS avg_cons,
                   CEILING(AVG(CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END)) AS avg_doc
            FROM master_isp
            WHERE ' . $where . '
            GROUP BY contractor_lm
            ORDER BY contractor_lm';

    $st = db()->prepare($sql);
    $st->execute($params);

    $baris = [];
    foreach ($st->fetchAll() as $row) {
        $prep = (int) ($row['avg_prep'] ?? 0);
        $cons = (int) ($row['avg_cons'] ?? 0);
        $doc  = (int) ($row['avg_doc'] ?? 0);
        $total = $prep + $cons + $doc;

        $baris[] = [
            'contractor' => (string) ($row['contractor_lm'] ?? ''),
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
======================================================== */

function b2s_kpi_data(array $filters): array
{
    $params = [];
    $where = '';
    if (!empty($filters['f1'])) {
        $where = 'WHERE YEAR(release_date) IN (' . b2s_placeholder($filters['f1'], $params, 'ky') . ')';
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
        FROM proj_close ' . $where;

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
        $whereB = 'WHERE year_full IN (' . b2s_placeholder($filters['f1'], $paramsB, 'by') . ')';
    }

    $sqlB = 'SELECT
        COALESCE(SUM(CASE WHEN status_atp_approval = \'01. ATP Approved\' THEN hp_final ELSE 0 END), 0) AS done_baut_hp,
        COALESCE(SUM(CASE WHEN status_atp_approval IN (
            \'01. ATP Approved\',
            \'02. Doc On Review\',
            \'03. Doc Rejected\',
            \'04. Doc NY Submit\',
            \'05. NY Request ATP (SAP Completed)\'
        ) THEN hp_final ELSE 0 END), 0) AS total_baut_hp
        FROM bast_b2s ' . $whereB;

    $st = db()->prepare($sqlB);
    $st->execute($paramsB);
    $rowB = $st->fetch() ?: [];

    $doneBaut = (int) ($rowB['done_baut_hp'] ?? 0);
    $totalBaut = (int) ($rowB['total_baut_hp'] ?? 0);

    return [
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

function b2s_project_closing(): array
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
======================================================== */

function b2s_summary_data(array $filters, array $chartYear, array $chartMonth): array
{
    $hp = b2s_hp_kolom($filters);
    $params = [];
    $where = b2s_build_where($filters, $params);

    $target = b2s_target($filters);
    $agregat = b2s_ringkasan_agregat($where, $params, $hp);
    $achievement = (float) $agregat['achievement'];
    $persen = $target > 0 ? round($achievement / $target * 100, 1) : 0.0;

    $kartu = b2s_kartu_atas($where, $params, $hp);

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
        'kartu'        => $kartu,
        'chart'        => b2s_chart_data($chartYear, $chartMonth, $hp),
        'chart_tahun'  => $chartYear,
        'chart_bulan'  => $chartMonth,
        'pivot_vendor' => b2s_pivot_tabel($where, $params, $hp, 'contractor_lm', true),
        'pivot_tenant' => b2s_pivot_tabel($where, $params, $hp, 'project_type'),
        'pivot_kota'   => b2s_pivot_tabel($where, $params, $hp, 'city'),
        'wda'          => b2s_wda_data($filters),
        'barwda'       => b2s_barwda_data($filters),
        'kpi'          => b2s_kpi_data($filters),
        'closing'      => b2s_project_closing(),
        'periode'      => b2s_periode_label($filters),
        'hp_label'     => b2s_hp_label($filters),
    ];
}
