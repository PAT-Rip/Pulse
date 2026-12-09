<?php
declare(strict_types=1);

// Query untuk halaman drill-down pivot B2S (/proyek/b2s/hasil).
// Halaman ini dibuka dari sel pivot Summary dan memakai filter Summary yang sama,
// ditambah date filters khusus hasil (d1-d6) yang memengaruhi pivot, daftar area,
// dan civil works sekaligus.
//
// Catatan: d1-d6 sengaja dipakai agar tidak bentrok dengan f16 (HP Type) pada
// halaman Summary.

require_once __DIR__ . '/summary_queries_B2S_api.php';

/* =========================================================
   OPSI & PARSING
========================================================= */

function b2s_hasil_tanggal_opsi(): array
{
    return [
        'd1' => ['label' => 'Plan SKOM',           'kolom' => 'plan_skom'],
        'd2' => ['label' => 'Plan Start',          'kolom' => 'd_plan_start'],
        'd3' => ['label' => 'Plan Finish',         'kolom' => 'd_plan_finish'],
        'd4' => ['label' => 'Plan ONT',            'kolom' => 'plan_ont_checking_date'],
        'd5' => ['label' => 'Plan Submit ABD',     'kolom' => 'plan_submit_abd'],
        'd6' => ['label' => 'Plan Completing Doc', 'kolom' => 'final_plan_submit_ar'],
    ];
}

function b2s_hasil_dimensi_opsi(): array
{
    return [
        'contractor_lm' => 'Vendor',
        'city'          => 'City',
        'project_type'  => 'Tenant',
    ];
}

function b2s_hasil_tanggal_label(string $iso): string
{
    $t = strtotime($iso);
    return $t ? date('d M Y', $t) : $iso;
}

function b2s_hasil_sort_opsi(): array
{
    return [
        'cluster'       => 't.cluster_name',
        'city'          => 't.city',
        'vendor'        => 't.contractor_lm',
        'progress'      => 't.prct_overall_progress',
        'plan_skom'     => 't.plan_skom',
        'actual_skom'   => 't.actual_skom',
        'plan_ont'      => 't.plan_ont_checking_date',
        'actual_ont'    => 't.ont_checking_date',
        'plan_start'    => 't.d_plan_start',
        'actual_start'  => 't.act_start_min',
        'plan_finish'   => 't.d_plan_finish',
        'actual_finish' => 't.act_finish_max',
        'plan_abd'      => 't.plan_submit_abd',
        'actual_abd'    => 't.actual_submit_abd',
        'plan_doc'      => 't.final_plan_submit_ar',
        'actual_doc'    => 't.actual_completing_doc',
        'hp'            => 'hp_value',
        'week'          => 't.week',
    ];
}

function b2s_hasil_parse_filters(): array
{
    $filters = b2s_parse_filters();

    $row = trim((string) ($_GET['row_status'] ?? ''));
    if (in_array(strtoupper($row), ['ALL', 'TOTAL'], true)) {
        $row = '';
    }
    $filters['row_status'] = $row;

    $grup = trim((string) ($_GET['group_col'] ?? ''));
    $map  = ['vendor' => 'contractor_lm', 'city' => 'city', 'tenant' => 'project_type'];
    if (isset($map[$grup])) {
        $grup = $map[$grup];
    }
    if (!array_key_exists($grup, b2s_hasil_dimensi_opsi())) {
        $grup = 'contractor_lm';
    }
    $filters['group_col'] = $grup;

    // Filter pivot bisa ditumpuk: pivot_col[] / pivot_val[].
    $kolom = $_GET['pivot_col'] ?? [];
    $nilai = $_GET['pivot_val'] ?? [];
    if (!is_array($kolom)) {
        $kolom = [$kolom];
    }
    if (!is_array($nilai)) {
        $nilai = [$nilai];
    }

    $pairs = [];
    foreach ($kolom as $i => $k) {
        $k = trim((string) $k);
        $v = isset($nilai[$i]) ? trim((string) $nilai[$i]) : '';
        if ($v === '' || in_array(strtoupper($v), ['ALL', 'TOTAL'], true)) {
            continue;
        }
        if (!array_key_exists($k, b2s_hasil_dimensi_opsi())) {
            continue;
        }
        $pairs[$k] = $v;
    }
    $filters['pivot'] = $pairs;

    $tanggal = [];
    foreach (array_keys(b2s_hasil_tanggal_opsi()) as $k) {
        $mentah = $_GET[$k] ?? [];
        if (!is_array($mentah)) {
            $mentah = [$mentah];
        }

        $bersih = [];
        foreach ($mentah as $v) {
            if (!is_scalar($v)) {
                continue;
            }
            $v = trim((string) $v);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1) {
                $bersih[] = $v;
            }
        }
        $tanggal[$k] = array_values(array_unique($bersih));
    }
    $filters['tanggal'] = $tanggal;

    $sortMap = b2s_hasil_sort_opsi();
    $sort    = (string) ($_GET['sort'] ?? 'week');
    $filters['sort'] = array_key_exists($sort, $sortMap) ? $sort : 'week';
    $filters['dir']  = strtolower((string) ($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

    return $filters;
}

/* =========================================================
   WHERE & SUBQUERY
========================================================= */

function b2s_hasil_context(array $filters, array &$params): string
{
    $where = b2s_build_where($filters, $params);

    if ($filters['row_status'] !== '') {
        $where .= ' AND general_status_lm_feeder = :hrs';
        $params['hrs'] = $filters['row_status'];
    }

    $i = 0;
    foreach ($filters['pivot'] as $kolom => $nilai) {
        $nama = 'hpiv' . $i++;
        $where .= ' AND `' . $kolom . '` = :' . $nama;
        $params[$nama] = $nilai;
    }

    return $where;
}

function b2s_hasil_derived(string $context): string
{
    return "SELECT *,
            CASE
                WHEN final_plan_start_lm IS NULL THEN final_plan_start_feeder
                WHEN final_plan_start_feeder IS NULL THEN final_plan_start_lm
                WHEN final_plan_start_lm < final_plan_start_feeder THEN final_plan_start_lm
                ELSE final_plan_start_feeder
            END AS d_plan_start,
            CASE
                WHEN final_plan_finish_lm IS NULL THEN final_plan_finish_feeder
                WHEN final_plan_finish_feeder IS NULL THEN final_plan_finish_lm
                WHEN final_plan_finish_lm > final_plan_finish_feeder THEN final_plan_finish_lm
                ELSE final_plan_finish_feeder
            END AS d_plan_finish
        FROM master_isp
        WHERE " . $context;
}

function b2s_hasil_tanggal_where(array $tanggal, array &$params, string $lewati = ''): string
{
    $bagian = [];

    foreach (b2s_hasil_tanggal_opsi() as $k => $info) {
        if ($k === $lewati || empty($tanggal[$k])) {
            continue;
        }

        $ph = [];
        foreach ($tanggal[$k] as $i => $v) {
            $nama = 'hd' . $k . '_' . $i;
            $ph[] = ':' . $nama;
            $params[$nama] = $v;
        }
        $bagian[] = 'DATE(t.' . $info['kolom'] . ') IN (' . implode(',', $ph) . ')';
    }

    return $bagian ? ' AND ' . implode(' AND ', $bagian) : '';
}

/* =========================================================
   PIVOT
========================================================= */

function b2s_hasil_pivot(array $filters, string $barisColumn, string $kolomColumn, string $judul, string $ket): array
{
    $ctxParams = [];
    $context   = b2s_hasil_context($filters, $ctxParams);
    $params    = $ctxParams;
    $tanggal   = b2s_hasil_tanggal_where($filters['tanggal'], $params);
    $hp        = b2s_hp_kolom($filters);

    $sql = 'SELECT t.`' . $barisColumn . '` AS baris,
                   t.`' . $kolomColumn . '` AS kolom,
                   COALESCE(SUM(t.`' . $hp . '`), 0) AS hp
            FROM (' . b2s_hasil_derived($context) . ') t
            WHERE 1=1' . $tanggal . '
              AND t.`' . $barisColumn . '` IS NOT NULL
              AND TRIM(t.`' . $barisColumn . '`) NOT IN (\'\', \'0\')
              AND t.`' . $kolomColumn . '` IS NOT NULL
              AND TRIM(t.`' . $kolomColumn . '`) NOT IN (\'\', \'0\')';

    if ($barisColumn === 'general_status_lm_feeder') {
        $sql .= " AND t.general_status_lm_feeder <> '14. Drop'";
    }

    $sql .= ' GROUP BY t.`' . $barisColumn . '`, t.`' . $kolomColumn . '`
              ORDER BY t.`' . $barisColumn . '`, t.`' . $kolomColumn . '`';

    $st = db()->prepare($sql);
    $st->execute($params);

    $data      = [];
    $barisSet  = [];
    $kolomSet  = [];

    foreach ($st->fetchAll() as $row) {
        $b = (string) $row['baris'];
        $k = (string) $row['kolom'];
        $data[$b][$k] = (float) $row['hp'];
        $barisSet[$b] = true;
        $kolomSet[$k] = true;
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

    $daftarRow = array_keys($barisSet);
    sort($daftarRow, SORT_NATURAL | SORT_FLAG_CASE);

    $baris = [];
    $grand = 0.0;
    foreach ($daftarRow as $b) {
        $nilaiRow = [];
        $totalRow = 0.0;

        foreach ($kolom as $k) {
            $v = (float) ($data[$b][$k['label']] ?? 0);
            $nilaiRow[$k['key']] = $v;
            $totalRow += $v;
            $totalPerColumn[$k['key']] += $v;
        }

        $baris[] = [
            'status' => $b,
            'nilai'  => $nilaiRow,
            'total'  => $totalRow,
        ];
        $grand += $totalRow;
    }

    return [
        'judul'     => $judul,
        'ket'       => $ket,
        'baris'     => $baris,
        'kolom'     => $kolom,
        'total'     => $totalPerColumn,
        'grand'     => $grand,
        'dimensi'   => $kolomColumn,
        'barisLabel'=> $barisColumn === 'general_status_lm_feeder' ? 'General status' : ucwords(str_replace('_', ' ', $barisColumn)),
    ];
}

/* =========================================================
   RINGKASAN, DAFTAR AREA, CIVIL WORKS
========================================================= */

function b2s_hasil_ringkas(array $filters): array
{
    $ctxParams = [];
    $context   = b2s_hasil_context($filters, $ctxParams);
    $params    = $ctxParams;
    $tanggal   = b2s_hasil_tanggal_where($filters['tanggal'], $params);
    $hp        = b2s_hp_kolom($filters);

    $sql = 'SELECT COUNT(*) AS area,
                   COUNT(DISTINCT NULLIF(t.cluster_id, \'\')) AS cluster,
                   COALESCE(SUM(t.`' . $hp . '`), 0) AS hp
            FROM (' . b2s_hasil_derived($context) . ') t
            WHERE 1=1' . $tanggal;

    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch() ?: [];

    return [
        'area'    => (int) ($row['area'] ?? 0),
        'cluster' => (int) ($row['cluster'] ?? 0),
        'hp'      => (float) ($row['hp'] ?? 0),
    ];
}

function b2s_hasil_detail(array $filters): array
{
    $ctxParams = [];
    $context   = b2s_hasil_context($filters, $ctxParams);
    $params    = $ctxParams;
    $tanggal   = b2s_hasil_tanggal_where($filters['tanggal'], $params);
    $hp        = b2s_hp_kolom($filters);

    $sortMap = b2s_hasil_sort_opsi();
    $urut    = $sortMap[$filters['sort']] ?? 't.week';
    $arah    = $filters['dir'] === 'asc' ? 'ASC' : 'DESC';

    $sql = 'SELECT t.contractor_lm, t.city, t.cluster_id, t.fdt_id, t.cluster_name, t.status_pmo,
                   t.prct_overall_progress,
                   t.plan_skom, t.actual_skom,
                   t.plan_ont_checking_date, t.ont_checking_date,
                   t.plan_submit_abd, t.actual_submit_abd,
                   t.final_plan_submit_ar, t.actual_completing_doc,
                   t.`' . $hp . '` AS hp_value,
                   t.d_plan_start AS plan_start,
                   t.act_start_min AS actual_start,
                   t.d_plan_finish AS plan_finish,
                   t.act_finish_max AS actual_finish,
                   t.week
            FROM (' . b2s_hasil_derived($context) . ') t
            WHERE 1=1' . $tanggal . '
            ORDER BY ' . $urut . ' ' . $arah . ', t.cluster_name ASC
            LIMIT 2001';

    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $terpotong = count($rows) > 2000;
    if ($terpotong) {
        $rows = array_slice($rows, 0, 2000);
    }

    return ['rows' => $rows, 'terpotong' => $terpotong];
}

function b2s_hasil_civil(array $filters): array
{
    $ctxParams = [];
    $context   = b2s_hasil_context($filters, $ctxParams);
    $params    = $ctxParams;
    $tanggal   = b2s_hasil_tanggal_where($filters['tanggal'], $params);

    $sql = 'SELECT t.contractor_lm, t.cluster_id, t.cluster_name, t.act_start_min, t.prct_overall_progress,
                   t.lm_plan_pole_qty, t.lm_actual_pole_qty,
                   t.lm_plan_cable_qty, t.lm_actual_cable_qty,
                   t.feeder_plan_pole_qty, t.feeder_actual_pole_qty,
                   t.feeder_plan_cable_qty, t.feeder_actual_cable_qty,
                   t.plan_fat_qty, t.actual_fat_qty,
                   t.plan_fdt_qty, t.actual_fdt_qty,
                   t.lm_plan_boring, t.lm_actual_boring,
                   t.feeder_plan_boring, t.feeder_actual_boring,
                   t.plan_clamphook, t.actual_clamphook,
                   t.plan_closure_qty, t.actual_closure_qty,
                   t.week
            FROM (' . b2s_hasil_derived($context) . ') t
            WHERE 1=1' . $tanggal . '
            ORDER BY t.week DESC, t.cluster_name ASC
            LIMIT 1001';

    $st = db()->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll();

    $terpotong = count($rows) > 1000;
    if ($terpotong) {
        $rows = array_slice($rows, 0, 1000);
    }

    return ['rows' => $rows, 'terpotong' => $terpotong];
}

/* =========================================================
   OPSI TANGGAL (FACETED: KECUALIKAN FILTERNYA SENDIRI)
========================================================= */

function b2s_hasil_opsi_tanggal(array $filters): array
{
    $ctxParams = [];
    $context   = b2s_hasil_context($filters, $ctxParams);
    $hasil     = [];

    foreach (b2s_hasil_tanggal_opsi() as $k => $info) {
        $params  = $ctxParams;
        $tanggal = b2s_hasil_tanggal_where($filters['tanggal'], $params, $k);

        $sql = 'SELECT DISTINCT DATE(t.' . $info['kolom'] . ') AS v
                FROM (' . b2s_hasil_derived($context) . ') t
                WHERE t.' . $info['kolom'] . ' IS NOT NULL' . $tanggal . '
                ORDER BY v DESC';

        $st = db()->prepare($sql);
        $st->execute($params);

        $nilai = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
        $nilai = array_values(array_filter($nilai, function ($v): bool {
            return $v !== '' && $v !== '0000-00-00';
        }));

        $hasil[$k] = [
            'label' => $info['label'],
            'nilai' => $nilai,
        ];
    }

    return $hasil;
}

/* =========================================================
   DATA LENGKAP
========================================================= */

function b2s_hasil_data(array $filters): array
{
    $dimensiOpsi = b2s_hasil_dimensi_opsi();
    $grup        = $filters['group_col'];

    $urutan = [$grup];
    foreach (array_keys($dimensiOpsi) as $d) {
        if (!in_array($d, $urutan, true)) {
            $urutan[] = $d;
        }
    }

    $pivots = [];
    foreach ($urutan as $d) {
        $pivots[] = b2s_hasil_pivot(
            $filters,
            'general_status_lm_feeder',
            $d,
            'Construction Funnel (' . $dimensiOpsi[$d] . ')',
            'HP distribution per general status and ' . strtolower($dimensiOpsi[$d]) . '. Click a cell to narrow the results.'
        );
    }

    $pivots[] = b2s_hasil_pivot(
        $filters,
        'status_pmo',
        $grup,
        'Construction Funnel (SPK Status)',
        'HP distribution per SPK status and ' . strtolower($dimensiOpsi[$grup]) . '.'
    );

    // Pivot tanpa nilai (mis. status SPK kosong) disembunyikan seperti versi lama.
    $pivots = array_values(array_filter($pivots, function (array $p): bool {
        return (float) $p['grand'] > 0;
    }));

    return [
        'kode'         => 'b2s',
        'warna'        => '#274060',
        'judul'        => 'Build To Suit',
        'rute'         => 'proyek/b2s/hasil',
        'filter'       => $filters,
        'hp_label'     => b2s_hp_label($filters),
        'periode'      => b2s_periode_label($filters),
        'dimensi_opsi' => $dimensiOpsi,
        'ringkas'      => b2s_hasil_ringkas($filters),
        'pivots'       => $pivots,
        'detail'       => b2s_hasil_detail($filters),
        'civil'        => b2s_hasil_civil($filters),
        'opsi_tanggal' => b2s_hasil_opsi_tanggal($filters),
    ];
}
