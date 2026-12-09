<?php
declare(strict_types=1);

// Semua query khusus detail B2S. Semua nilai difilter memakai prepared statement.

/* =========================================================
   OPSI FILTER
========================================================= */

function b2s_grup_opsi(): array
{
    return [
        'contractor_lm' => 'Vendor',
        'city'          => 'City',
        'project_type'  => 'Tenant',
        'region'        => 'Region',
    ];
}

function b2s_parse_grup(): string
{
    $grup = (string) ($_GET['grup'] ?? 'contractor_lm');
    return array_key_exists($grup, b2s_grup_opsi()) ? $grup : 'contractor_lm';
}

// Mengambil daftar nilai unik satu kolom untuk opsi filter.
function b2s_opsi_kolom(string $kolom, string $urut = 'ASC', array $kecuali = []): array
{
    $bagian = [
        '`' . $kolom . '` IS NOT NULL',
        "TRIM(`" . $kolom . "`) <> ''",
        "`" . $kolom . "` <> '0'",
    ];

    foreach ($kecuali as $nilai) {
        $bagian[] = "`" . $kolom . "` <> " . db()->quote((string) $nilai);
    }

    $sql = 'SELECT DISTINCT `' . $kolom . '` AS v FROM master_isp WHERE '
        . implode(' AND ', $bagian)
        . ' ORDER BY v ' . ($urut === 'DESC' ? 'DESC' : 'ASC');

    return array_map('strval', db()->query($sql)->fetchAll(PDO::FETCH_COLUMN));
}

function b2s_tahun_terbaru(): string
{
    $tahun = db()->query("SELECT year_full FROM master_isp
        WHERE year_full IS NOT NULL
          AND TRIM(year_full) <> ''
          AND year_full <> '0'
          AND year_full NOT IN ('None', '1970')
        ORDER BY year_full DESC LIMIT 1")->fetchColumn();

    return $tahun === false ? '' : (string) $tahun;
}

function b2s_filter_opsi(): array
{
    static $opsi = null;
    if (is_array($opsi)) {
        return $opsi;
    }

    $bulan = b2s_opsi_kolom('month_name');
    $urut  = config('urutan_bulan');
    $idx   = function ($b) use ($urut): int {
        $i = array_search($b, $urut, true);
        return $i === false ? 99 : (int) $i;
    };
    usort($bulan, function ($a, $b) use ($idx): int {
        return $idx($a) <=> $idx($b);
    });

    $opsi = [
        'f16' => [
            'label' => 'HP Type',
            'tipe'  => 'single',
            'opsi'  => [
                ['value' => 'final',       'label' => 'Final'],
                ['value' => 'reguler',     'label' => 'Regular'],
                ['value' => 'small_alley', 'label' => 'Small Alley'],
            ],
        ],
        'f1' => [
            'label' => 'Year',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('year_full', 'DESC', ['None', '1970']),
        ],
        'f2' => [
            'label' => 'Month',
            'tipe'  => 'multi',
            'opsi'  => $bulan,
        ],
        'f3' => [
            'label' => 'Project type',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('project_type'),
        ],
        'f4' => [
            'label' => 'City',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('city'),
        ],
        'f5' => [
            'label' => 'Contractor',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('contractor_lm'),
        ],
        'f6' => [
            'label' => 'ONT Status',
            'tipe'  => 'multi',
            'opsi'  => [
                ['value' => 'Done', 'label' => 'Done'],
                ['value' => 'NY',   'label' => 'NY'],
            ],
        ],
        'f7' => [
            'label' => 'Area type',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('flagging_area_type', 'ASC', ['Not Found']),
        ],
        'f8' => [
            'label' => 'General status',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('general_status_lm_feeder'),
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
            'opsi'  => b2s_opsi_kolom('e2e_status'),
        ],
        'f11' => [
            'label' => 'Sub status',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('sub_status'),
        ],
        'f12' => [
            'label' => 'OLT status',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('olt_status'),
        ],
        'f13' => [
            'label' => 'Funnel status',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('status_approval_design'),
        ],
        'f14' => [
            'label' => 'Region',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('region'),
        ],
        'f15' => [
            'label' => 'SPK Status',
            'tipe'  => 'multi',
            'opsi'  => b2s_opsi_kolom('status_pmo'),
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

function b2s_parse_filters(): array
{
    $kunci = ['f1', 'f2', 'f3', 'f4', 'f5', 'f6', 'f7', 'f8', 'f9', 'f10', 'f11', 'f12', 'f13', 'f14', 'f15'];
    $filters = [];

    foreach ($kunci as $k) {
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

    $hp = (string) ($_GET['f16'] ?? 'final');
    $filters['f16'] = in_array($hp, ['final', 'reguler', 'small_alley'], true) ? $hp : 'final';

    // Tautan lama dari halaman ringkasan memakai ?tahun=...&bulan=...
    if (empty($filters['f1']) && isset($_GET['tahun']) && trim((string) $_GET['tahun']) !== '') {
        $filters['f1'] = [trim((string) $_GET['tahun'])];
    }
    if (empty($filters['f2']) && isset($_GET['bulan']) && trim((string) $_GET['bulan']) !== '') {
        $filters['f2'] = [trim((string) $_GET['bulan'])];
    }

    // Kunjungan langsung tanpa parameter: mulai dari tahun terbaru.
    if (
        empty($filters['f1'])
        && !isset($_GET['f1'])
        && !isset($_GET['tahun'])
        && !isset($_GET['filtered'])
    ) {
        $tahun = b2s_tahun_terbaru();
        if ($tahun !== '') {
            $filters['f1'] = [$tahun];
        }
    }

    return $filters;
}

function b2s_hp_kolom(array $filters): string
{
    $map = [
        'reguler'     => 'hp_reguler',
        'small_alley' => 'hp_small_alley',
        'final'       => 'hp_final',
    ];

    return $map[$filters['f16'] ?? 'final'] ?? 'hp_final';
}

function b2s_hp_label(array $filters): string
{
    $map = [
        'reguler'     => 'Regular',
        'small_alley' => 'Small Alley',
        'final'       => 'Final',
    ];

    return $map[$filters['f16'] ?? 'final'] ?? 'Final';
}

/* =========================================================
   WHERE DINAMIS
========================================================= */

function b2s_build_where(array $filters, array &$params): string
{
    $bagian = ['1=1'];
    $map = [
        'f1'  => 'year_full',
        'f2'  => 'month_name',
        'f3'  => 'project_type',
        'f4'  => 'city',
        'f5'  => 'contractor_lm',
        'f7'  => 'flagging_area_type',
        'f8'  => 'general_status_lm_feeder',
        'f10' => 'e2e_status',
        'f11' => 'sub_status',
        'f12' => 'olt_status',
        'f13' => 'status_approval_design',
        'f14' => 'region',
        'f15' => 'status_pmo',
    ];

    $n = 0;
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
        $bagian[] = '`' . $kolom . '` IN (' . implode(',', $placeholder) . ')';
    }

    // ONT Status: NY = belum ada tanggal, Done = sudah ada tanggal.
    if (!empty($filters['f6'])) {
        $ont = [];
        foreach ($filters['f6'] as $nilai) {
            $ont[] = in_array(strtolower($nilai), ['ny', 'n', 'not yet'], true)
                ? 'ont_checking_date IS NULL'
                : 'ont_checking_date IS NOT NULL';
        }
        $bagian[] = '(' . implode(' OR ', $ont) . ')';
    }

    // Bucket overall progress.
    if (!empty($filters['f9'])) {
        $bucket = [];
        foreach ($filters['f9'] as $nilai) {
            switch ($nilai) {
                case '0% - 19%':
                    $bucket[] = 'prct_overall_progress <= 0.19';
                    break;
                case '20% - 49%':
                    $bucket[] = '(prct_overall_progress > 0.19 AND prct_overall_progress <= 0.49)';
                    break;
                case '50% - 84%':
                    $bucket[] = '(prct_overall_progress > 0.49 AND prct_overall_progress <= 0.84)';
                    break;
                case '85% - 100%':
                    $bucket[] = 'prct_overall_progress > 0.84';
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

function b2s_target(array $filters): float
{
    $sql = 'SELECT COALESCE(SUM(`target`), 0) FROM target_b2s_reguler WHERE 1=1';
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
        $ph = [];
        foreach ($filters['f2'] as $i => $bulan) {
            $ph[] = ':b' . $i;
            $params['b' . $i] = $bulan;
        }
        $sql .= ' AND `month` IN (' . implode(',', $ph) . ')';
    }

    $st = db()->prepare($sql);
    $st->execute($params);

    return (float) $st->fetchColumn();
}

function b2s_achievement(string $where, array $params, string $hp): float
{
    $ph = [];
    foreach (config('status_achievement') as $i => $status) {
        $ph[] = ':s' . $i;
        $params['s' . $i] = $status;
    }

    $sql = 'SELECT COALESCE(SUM(`' . $hp . '`), 0) FROM master_isp'
        . ' WHERE ' . $where
        . ' AND general_status_lm_feeder IN (' . implode(',', $ph) . ')';

    $st = db()->prepare($sql);
    $st->execute($params);

    return (float) $st->fetchColumn();
}

function b2s_ringkasan_extra(string $where, array $params, string $hp): array
{
    $sql = 'SELECT COUNT(*) AS area,
                   COUNT(DISTINCT NULLIF(cluster_id, \'\')) AS cluster,
                   COALESCE(SUM(`' . $hp . '`), 0) AS hp_total
            FROM master_isp WHERE ' . $where;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
        'area'     => (int) ($row['area'] ?? 0),
        'cluster'  => (int) ($row['cluster'] ?? 0),
        'hp_total' => (float) ($row['hp_total'] ?? 0),
    ];
}

function b2s_kartu(string $where, array $params, string $hp): array
{
    $sql = 'SELECT
        COALESCE(SUM(CASE WHEN general_status_lm_feeder <> \'14. Drop\' THEN `' . $hp . '` ELSE 0 END), 0) AS funnel,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'01.a. Construction Done (Doc Completed)\',
            \'01.b. Construction Done (Doc NY Completed)\'
        ) THEN `' . $hp . '` ELSE 0 END), 0) AS memo,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'02. Documents Preparation\' THEN `' . $hp . '` ELSE 0 END), 0) AS docs,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'04.a. On Progress (ABD Submitted)\' THEN `' . $hp . '` ELSE 0 END), 0) AS abd,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'03. Civil Works Done\',
            \'05.a. SKOM Done\',
            \'04.b. On Progress (ABD NY Submit)\'
        ) THEN `' . $hp . '` ELSE 0 END), 0) AS waiting,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'05.b. NY SKOM\' THEN `' . $hp . '` ELSE 0 END), 0) AS skom,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder IN (
            \'06.a. Re-Permit (Commcase)\',
            \'06.b. Re-Permit (High Compensation)\',
            \'06.d. Re-Permit (Permit PU)\',
            \'06.e. Re-Permit (Permit Process)\'
        ) THEN `' . $hp . '` ELSE 0 END), 0) AS permit,
        COALESCE(SUM(CASE WHEN general_status_lm_feeder = \'14. Drop\' THEN `' . $hp . '` ELSE 0 END), 0) AS drop_total
        FROM master_isp WHERE ' . $where;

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

function b2s_funnel(string $where, array $params, string $hp): array
{
    $sql = 'SELECT general_status_lm_feeder AS status,
                   COUNT(*) AS jumlah,
                   COALESCE(SUM(`' . $hp . '`), 0) AS hp
            FROM master_isp
            WHERE ' . $where . '
              AND general_status_lm_feeder IS NOT NULL
              AND TRIM(general_status_lm_feeder) <> \'\'
              AND general_status_lm_feeder <> \'0\'
            GROUP BY general_status_lm_feeder
            ORDER BY general_status_lm_feeder';

    $st = db()->prepare($sql);
    $st->execute($params);

    $baris = [];
    $totalHp = 0.0;
    $totalCount = 0;

    while ($row = $st->fetch()) {
        $hpValue = (float) $row['hp'];
        $jumlah = (int) $row['jumlah'];
        $baris[] = [
            'status' => (string) $row['status'],
            'jumlah' => $jumlah,
            'hp'     => $hpValue,
            'persen' => 0.0,
        ];
        $totalHp += $hpValue;
        $totalCount += $jumlah;
    }

    foreach ($baris as &$row) {
        $row['persen'] = $totalHp > 0 ? round($row['hp'] / $totalHp * 100, 1) : 0.0;
    }
    unset($row);

    return [
        'baris' => $baris,
        'total' => ['jumlah' => $totalCount, 'hp' => $totalHp],
    ];
}

function b2s_pivot(string $where, array $params, string $hp, string $dimensi): array
{
    if (!array_key_exists($dimensi, b2s_grup_opsi())) {
        $dimensi = 'contractor_lm';
    }

    $sqlValue = 'SELECT DISTINCT `' . $dimensi . '` AS v
                 FROM master_isp
                 WHERE ' . $where . '
                   AND `' . $dimensi . '` IS NOT NULL
                   AND TRIM(`' . $dimensi . '`) <> \'\'
                   AND `' . $dimensi . '` <> \'0\'
                 ORDER BY v';

    $st = db()->prepare($sqlValue);
    $st->execute($params);
    $nilai = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));

    if (!$nilai) {
        return ['kolom' => [], 'baris' => [], 'total' => [], 'grand' => 0.0];
    }

    $cases = [];
    $paramsPivot = $params;
    foreach ($nilai as $i => $v) {
        $nama = 'pv' . $i;
        $cases[] = 'SUM(CASE WHEN `' . $dimensi . '` = :' . $nama . ' THEN `' . $hp . '` ELSE 0 END) AS c' . $i;
        $paramsPivot[$nama] = $v;
    }

    $sql = 'SELECT general_status_lm_feeder AS status, ' . implode(', ', $cases) . '
            FROM master_isp
            WHERE ' . $where . '
              AND general_status_lm_feeder IS NOT NULL
              AND TRIM(general_status_lm_feeder) <> \'\'
              AND general_status_lm_feeder <> \'0\'
            GROUP BY general_status_lm_feeder
            ORDER BY general_status_lm_feeder';

    $st = db()->prepare($sql);
    $st->execute($paramsPivot);

    $kolom = [];
    $totalPerColumn = [];
    foreach ($nilai as $i => $v) {
        $key = 'c' . $i;
        $kolom[] = ['key' => $key, 'label' => $v];
        $totalPerColumn[$key] = 0.0;
    }

    $baris = [];
    $grand = 0.0;
    while ($row = $st->fetch()) {
        $nilaiRow = [];
        $totalRow = 0.0;
        foreach ($kolom as $k) {
            $v = (float) ($row[$k['key']] ?? 0);
            $nilaiRow[$k['key']] = $v;
            $totalRow += $v;
            $totalPerColumn[$k['key']] += $v;
        }
        if ($totalRow <= 0) {
            continue;
        }
        $baris[] = [
            'status' => (string) $row['status'],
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

function b2s_areas(string $where, array $params, string $hp, int $batas = 500): array
{
    $sql = 'SELECT contractor_lm, city, region, cluster_id, fdt_id, cluster_name,
                   status_pmo, general_status_lm_feeder, prct_overall_progress,
                   plan_skom, actual_skom,
                   CASE
                       WHEN final_plan_start_lm IS NULL THEN final_plan_start_feeder
                       WHEN final_plan_start_feeder IS NULL THEN final_plan_start_lm
                       WHEN final_plan_start_lm < final_plan_start_feeder THEN final_plan_start_lm
                       ELSE final_plan_start_feeder
                   END AS plan_start,
                   act_start_min AS actual_start,
                   CASE
                       WHEN final_plan_finish_lm IS NULL THEN final_plan_finish_feeder
                       WHEN final_plan_finish_feeder IS NULL THEN final_plan_finish_lm
                       WHEN final_plan_finish_lm > final_plan_finish_feeder THEN final_plan_finish_lm
                       ELSE final_plan_finish_feeder
                   END AS plan_finish,
                   act_finish_max AS actual_finish,
                   plan_ont_checking_date, ont_checking_date,
                   plan_submit_abd, actual_submit_abd,
                   final_plan_submit_ar, actual_completing_doc,
                   `' . $hp . '` AS hp_value
            FROM master_isp
            WHERE ' . $where . '
            ORDER BY week DESC';

    $st = db()->prepare($sql);
    $st->execute($params);
    $semua = $st->fetchAll();

    $totalRow = count($semua);
    $totalArea = 0;
    $totalHp = 0.0;
    foreach ($semua as $row) {
        if (trim((string) $row['cluster_id']) !== '') {
            $totalArea++;
        }
        $totalHp += (float) $row['hp_value'];
    }

    return [
        'baris'         => array_slice($semua, 0, $batas),
        'ditampilkan'   => min($totalRow, $batas),
        'total_baris'   => $totalRow,
        'total_area'    => $totalArea,
        'total_hp'      => $totalHp,
    ];
}

function b2s_periode_label(array $filters): string
{
    $tahun = empty($filters['f1']) ? 'All years' : implode(', ', $filters['f1']);
    $bulan = empty($filters['f2']) ? 'All months' : implode(', ', $filters['f2']);

    return $bulan . ' • ' . $tahun;
}

function b2s_data(array $filters, string $grup = 'contractor_lm'): array
{
    $hp = b2s_hp_kolom($filters);
    $params = [];
    $where = b2s_build_where($filters, $params);

    $target = b2s_target($filters);
    $achievement = b2s_achievement($where, $params, $hp);
    $extra = b2s_ringkasan_extra($where, $params, $hp);
    $kartuMentah = b2s_kartu($where, $params, $hp);
    $funnel = b2s_funnel($where, $params, $hp);
    $pivot = b2s_pivot($where, $params, $hp, $grup);
    $areas = b2s_areas($where, $params, $hp);

    $persen = $target > 0 ? round($achievement / $target * 100, 1) : 0.0;
    $baseFunnel = (float) $kartuMentah['funnel'];
    $baseTotal = $baseFunnel + (float) $kartuMentah['drop_total'];

    $definisiKartu = [
        ['key' => 'funnel',  'label' => 'Funnel Feasibility',   'warna' => '#274060', 'drop' => false],
        ['key' => 'memo',    'label' => 'Memo Released',        'warna' => '#2D6A5F', 'drop' => false],
        ['key' => 'docs',    'label' => 'Documents Preparation','warna' => '#3E6B8A', 'drop' => false],
        ['key' => 'abd',     'label' => 'ABD Submitted',        'warna' => '#8A6D2B', 'drop' => false],
        ['key' => 'waiting', 'label' => 'Waiting ABD',          'warna' => '#6A5A8C', 'drop' => false],
        ['key' => 'skom',    'label' => 'NY SKOM',              'warna' => '#B25A3A', 'drop' => false],
        ['key' => 'permit',  'label' => 'Permit Issue',         'warna' => '#8A4B4B', 'drop' => false],
        ['key' => 'drop',    'label' => 'Drop',                 'warna' => '#52606D', 'drop' => true],
    ];

    $kartu = [];
    foreach ($definisiKartu as $def) {
        $nilai = $def['key'] === 'drop' ? (float) $kartuMentah['drop_total'] : (float) $kartuMentah[$def['key']];
        $base = $def['drop'] ? $baseTotal : $baseFunnel;
        $kartu[] = [
            'key'    => $def['key'],
            'label'  => $def['label'],
            'warna'  => $def['warna'],
            'drop'   => $def['drop'],
            'nilai'  => $nilai,
            'persen' => $base > 0 ? round($nilai / $base * 100, 1) : 0.0,
        ];
    }

    return [
        'ringkasan' => [
            'target'      => $target,
            'achievement' => $achievement,
            'sisa'        => max($target - $achievement, 0),
            'persen'      => $persen,
            'area'        => $extra['area'],
            'cluster'     => $extra['cluster'],
            'hp_total'    => $extra['hp_total'],
        ],
        'kartu'   => $kartu,
        'funnel'  => $funnel,
        'pivot'   => $pivot,
        'areas'   => $areas,
        'periode' => b2s_periode_label($filters),
        'hp_label' => b2s_hp_label($filters),
        'grup'    => $grup,
    ];
}

/* =========================================================
   FORMAT
========================================================= */

function b2s_tgl($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '' || $nilai === '0000-00-00') {
        return '';
    }

    $ts = strtotime($nilai);
    return $ts ? date('d M Y', $ts) : '';
}

function b2s_progress($nilai): string
{
    return number_format((float) $nilai * 100, 0, ',', '.') . '%';
}
