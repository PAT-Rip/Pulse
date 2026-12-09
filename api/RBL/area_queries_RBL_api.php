<?php
declare(strict_types=1);

// Query khusus Detail Area Rebuild (RBL).
// Data source: master_rbl. Satu area diidentifikasi oleh kombinasi filter
// (legacy memakai pencocokan persis, bukan LIKE, untuk mengambil data).
// Saran combobox memakai LIKE yang di-escape agar "_" dan "%" tetap literal.

/* =========================================================
   FILTER
========================================================= */

function rbl_area_fields(): array
{
    return [
        'cluster_name'          => 'Cluster Name',
        'cluster_id'            => 'Cluster ID',
        'fdt_id'                => 'FDT ID',
        'node_id'               => 'NODE ID',
        'pid_lastmile'          => 'PID Lastmile',
        'flagging_project_type' => 'Area Type',
    ];
}

function rbl_area_parse_filters(): array
{
    $filters = [];
    foreach (array_keys(rbl_area_fields()) as $key) {
        $filters[$key] = trim((string) ($_GET[$key] ?? ''));
    }
    return $filters;
}

function rbl_area_ada_filter(array $filters): bool
{
    foreach ($filters as $nilai) {
        if ($nilai !== '') {
            return true;
        }
    }
    return false;
}

function rbl_area_like(string $nilai): string
{
    $nilai = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nilai);
    return '%' . $nilai . '%';
}

/**
 * WHERE pencocokan persis untuk pengambilan data (sesuai legacy).
 */
function rbl_area_where(array $filters, array &$params, array $kecuali = []): string
{
    $bagian = ['1=1'];
    $n = 0;

    foreach ($filters as $key => $nilai) {
        if ($nilai === '' || in_array($key, $kecuali, true)) {
            continue;
        }

        $nama = 'a' . $n++;
        $bagian[] = '`' . $key . '` = :' . $nama;
        $params[$nama] = (string) $nilai;
    }

    return implode(' AND ', $bagian);
}

/* =========================================================
   SARAN COMBOBOX (CASCADING)
========================================================= */

function rbl_area_opsi(string $field, string $q, array $filters): array
{
    if (!array_key_exists($field, rbl_area_fields())) {
        return [];
    }

    $params = [];
    $where  = '1=1';

    // Legacy: cluster_name tidak terkena cascading filter lain.
    if ($field !== 'cluster_name') {
        $where = rbl_area_where($filters, $params, [$field]);
    }

    $sql = 'SELECT DISTINCT `' . $field . '` AS v';
    if ($field === 'cluster_id') {
        $sql .= ', cluster_name AS cn';
    }
    $sql .= ' FROM master_rbl WHERE ' . $where
        . ' AND `' . $field . "` IS NOT NULL"
        . " AND TRIM(`" . $field . "`) <> ''";

    if ($q !== '') {
        $sql .= ' AND `' . $field . '` LIKE :q';
        $params['q'] = rbl_area_like($q);
    }

    $sql .= ' ORDER BY v LIMIT 30';

    $st = db()->prepare($sql);
    $st->execute($params);

    $items = [];
    while ($row = $st->fetch()) {
        $value = (string) $row['v'];
        $label = $value;

        if ($field === 'cluster_id' && trim((string) ($row['cn'] ?? '')) !== '') {
            $label = $value . ' · ' . $row['cn'];
        }

        $items[] = ['value' => $value, 'label' => $label];
    }

    return $items;
}

/* =========================================================
   DATA
========================================================= */

function rbl_area_kolom(): string
{
    return 'input_date, node_id, fdt_id, olt_id, olt_status, fo_status, city, region,
            cluster_name, cluster_id, flagging_project_type, hp_final,
            contractor_lm, contractor_feeder, contractor_activation,
            profile_construction, project_type, general_status_lm_feeder,
            memo_date, memo_number, pid_lastmile, pid_feeder, pid_activation,
            ho_maintence_date,
            lm_plan_start, lm_actual_start, lm_plan_finish, lm_actual_finish,
            feeder_plan_start, feeder_actual_start, feeder_plan_finish, feeder_actual_finish,
            plan_submit_abd, actual_submit_abd, plan_ont_checking_date, ont_checking_date,
            final_plan_submit_ar, actual_completing_doc,
            lm_apd_pole_qty, lm_plan_pole_qty, lm_actual_pole_qty, prct_progress_pole_lm,
            lm_apd_cable_qty, lm_plan_cable_qty, lm_actual_cable_qty, prct_progress_cable_lm,
            apd_fat_qty, plan_fat_qty, actual_fat_qty, prct_progress_fat,
            plan_boring_lm, actual_boring_lm, prct_boring_lm,
            feeder_apd_pole_qty, feeder_plan_pole_qty, feeder_actual_pole_qty, prct_progress_pole_feeder,
            feeder_apd_cable_qty, feeder_plan_cable_qty, feeder_actual_cable_qty, prct_progress_cable_feeder,
            apd_fdt_qty, plan_fdt_qty, actual_fdt_qty, prct_progress_fdt,
            plan_boring_feeder, actual_boring_feeder, prct_boring_feeder,
            plan_closure_qty, actual_closure_qty, prct_total_progress_closure,
            prct_total_progress_pole, prct_total_boring, prct_total_progress_cable,
            prct_total_progress_fatfdtolt';
}

function rbl_area_hasil(array $filters): array
{
    if (!rbl_area_ada_filter($filters)) {
        return ['mode' => 'idle', 'total' => 0];
    }

    $params = [];
    $where  = rbl_area_where($filters, $params);

    $st = db()->prepare('SELECT COUNT(*) FROM master_rbl WHERE ' . $where);
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    if ($total === 0) {
        return ['mode' => 'empty', 'total' => 0];
    }

    $st = db()->prepare(
        'SELECT ' . rbl_area_kolom() . ' FROM master_rbl WHERE ' . $where . ' LIMIT 1'
    );
    $st->execute($params);
    $row = $st->fetch();

    return [
        'mode'   => 'detail',
        'total'  => $total,
        'detail' => rbl_area_detail($row ?: [], $where, $params),
    ];
}

function rbl_area_detail(array $row, string $where, array $params): array
{
    $judul = trim((string) ($row['cluster_name'] ?? ''));
    if ($judul === '' || $judul === '0') {
        $judul = trim((string) ($row['cluster_id'] ?? 'Area'));
    }

    return [
        'judul'       => $judul,
        'cluster_id'  => (string) ($row['cluster_id'] ?? ''),
        'chips'       => [
            'area_type' => rbl_area_teks($row['flagging_project_type'] ?? ''),
            'city'      => rbl_area_teks($row['city'] ?? ''),
            'region'    => rbl_area_teks($row['region'] ?? ''),
            'vendor'    => rbl_area_teks($row['contractor_lm'] ?? ''),
        ],
        'info'        => rbl_area_info($row),
        'progress'    => rbl_area_progress($where, $params),
        'lm_info'     => rbl_area_waktu($row, 'lm'),
        'feeder_info' => rbl_area_waktu($row, 'feeder'),
        'ar_info'     => rbl_area_ar($row),
        'lm_rows'     => rbl_area_lm_rows($row),
        'feeder_rows' => rbl_area_feeder_rows($row),
        'total_rows'  => rbl_area_total_rows($row),
    ];
}

function rbl_area_info(array $row): array
{
    return [
        ['label' => 'Input date',                'value' => rbl_area_tgl($row['input_date'] ?? '')],
        ['label' => 'NODE ID',                   'value' => rbl_area_teks($row['node_id'] ?? '')],
        ['label' => 'FDT ID',                    'value' => rbl_area_teks($row['fdt_id'] ?? '')],
        ['label' => 'OLT ID',                    'value' => rbl_area_teks($row['olt_id'] ?? '')],
        ['label' => 'OLT status',                'value' => rbl_area_teks($row['olt_status'] ?? '')],
        ['label' => 'FO OLT status',             'value' => rbl_area_teks($row['fo_status'] ?? '')],
        ['label' => 'City',                      'value' => rbl_area_teks($row['city'] ?? '')],
        ['label' => 'Region',                    'value' => rbl_area_teks($row['region'] ?? '')],
        ['label' => 'Cluster name',              'value' => rbl_area_teks($row['cluster_name'] ?? '')],
        ['label' => 'Flagging area type',        'value' => rbl_area_teks($row['flagging_project_type'] ?? '')],
        ['label' => 'HP final',                  'value' => rbl_area_angka($row['hp_final'] ?? '')],
        ['label' => 'Contractor LM',             'value' => rbl_area_teks($row['contractor_lm'] ?? '')],
        ['label' => 'Contractor Feeder',         'value' => rbl_area_teks($row['contractor_feeder'] ?? '')],
        ['label' => 'Contractor Activation',     'value' => rbl_area_teks($row['contractor_activation'] ?? '')],
        ['label' => 'Profile construction',      'value' => rbl_area_tgl($row['profile_construction'] ?? '')],
        ['label' => 'Project type',              'value' => rbl_area_teks($row['project_type'] ?? '')],
        ['label' => 'General status LM & Feeder','value' => rbl_area_teks($row['general_status_lm_feeder'] ?? '')],
        ['label' => 'Memo date',                 'value' => rbl_area_tgl($row['memo_date'] ?? '')],
        ['label' => 'Memo number',               'value' => rbl_area_teks($row['memo_number'] ?? '')],
        ['label' => 'PID lastmile',              'value' => rbl_area_teks($row['pid_lastmile'] ?? '')],
        ['label' => 'PID feeder',                'value' => rbl_area_teks($row['pid_feeder'] ?? '')],
        ['label' => 'PID activation',            'value' => rbl_area_teks($row['pid_activation'] ?? '')],
        ['label' => 'HO date',                   'value' => rbl_area_tgl($row['ho_maintence_date'] ?? '')],
    ];
}

/**
 * Progress bars mengikuti donut_chart.php legacy: beberapa nilai diambil
 * langsung dari kolom, FAT/FDT dihitung dari rasio actual/adj.
 */
function rbl_area_progress(string $where, array $params): array
{
    $sql = 'SELECT
        AVG(prct_overall_progress) AS overall,
        AVG(prct_total_progress_pole_boring) AS pole_boring,
        AVG(prct_total_progress_cable) AS cable,
        AVG(prct_total_progress_closure) AS closure,
        AVG(prct_progress_ar) AS ar,
        CASE
            WHEN SUM(CASE WHEN UPPER(plan_fat_qty) <> \'EXISTING\' AND plan_fat_qty IS NOT NULL THEN 1 ELSE 0 END)
               + SUM(CASE WHEN UPPER(plan_fdt_qty) <> \'EXISTING\' AND plan_fdt_qty IS NOT NULL THEN 1 ELSE 0 END) = 0
            THEN 1
            WHEN SUM(
                    COALESCE(CAST(NULLIF(UPPER(plan_fat_qty), \'EXISTING\') AS SIGNED), 0)
                  + COALESCE(CAST(NULLIF(UPPER(plan_fdt_qty), \'EXISTING\') AS SIGNED), 0)
                 ) = 0
            THEN 0
            ELSE SUM(
                    COALESCE(CAST(NULLIF(UPPER(actual_fat_qty), \'EXISTING\') AS SIGNED), 0)
                  + COALESCE(CAST(NULLIF(UPPER(actual_fdt_qty), \'EXISTING\') AS SIGNED), 0)
                 )
                 / SUM(
                    COALESCE(CAST(NULLIF(UPPER(plan_fat_qty), \'EXISTING\') AS SIGNED), 0)
                  + COALESCE(CAST(NULLIF(UPPER(plan_fdt_qty), \'EXISTING\') AS SIGNED), 0)
                 )
        END AS fat_fdt
        FROM master_rbl WHERE ' . $where;

    $row = [];
    try {
        $st = db()->prepare($sql);
        $st->execute($params);
        $row = $st->fetch() ?: [];
    } catch (Throwable $e) {
        error_log('rbl_area_progress: ' . $e->getMessage());
    }

    $bar = function ($nilai): float {
        if ($nilai === null || $nilai === '') {
            return 0.0;
        }
        if (!is_numeric((string) $nilai)) {
            return 0.0;
        }
        return round((float) $nilai * 100, 2);
    };

    return [
        ['label' => 'Overall progress',              'value' => $bar($row['overall'] ?? null),     'warna' => '#1cc88a'],
        ['label' => 'Poles / Boring',                'value' => $bar($row['pole_boring'] ?? null), 'warna' => '#f6c23e'],
        ['label' => 'Cable',                         'value' => $bar($row['cable'] ?? null),       'warna' => '#F38F1A'],
        ['label' => 'FAT / FDT',                     'value' => $bar($row['fat_fdt'] ?? null),     'warna' => '#e74a3b'],
        ['label' => 'Closure',                       'value' => $bar($row['closure'] ?? null),     'warna' => '#4e73df'],
        ['label' => 'Activation result',             'value' => $bar($row['ar'] ?? null),          'warna' => '#36b9cc'],
    ];
}

function rbl_area_waktu(array $row, string $jenis): array
{
    if ($jenis === 'lm') {
        return [
            ['label' => 'Final plan start LM',    'value' => rbl_area_tgl($row['lm_plan_start'] ?? '')],
            ['label' => 'LM actual start',        'value' => rbl_area_tgl($row['lm_actual_start'] ?? '')],
            ['label' => 'Final plan finish LM',   'value' => rbl_area_tgl($row['lm_plan_finish'] ?? '')],
            ['label' => 'LM actual finish',       'value' => rbl_area_tgl($row['lm_actual_finish'] ?? '')],
        ];
    }

    return [
        ['label' => 'Final plan start feeder',  'value' => rbl_area_tgl($row['feeder_plan_start'] ?? '')],
        ['label' => 'Feeder actual start',      'value' => rbl_area_tgl($row['feeder_actual_start'] ?? '')],
        ['label' => 'Final plan finish feeder', 'value' => rbl_area_tgl($row['feeder_plan_finish'] ?? '')],
        ['label' => 'Feeder actual finish',     'value' => rbl_area_tgl($row['feeder_actual_finish'] ?? '')],
    ];
}

function rbl_area_ar(array $row): array
{
    return [
        ['label' => 'Plan submit ABD',       'value' => rbl_area_tgl($row['plan_submit_abd'] ?? '')],
        ['label' => 'Actual submit ABD',     'value' => rbl_area_tgl($row['actual_submit_abd'] ?? '')],
        ['label' => 'Plan ONT checking',     'value' => rbl_area_tgl($row['plan_ont_checking_date'] ?? '')],
        ['label' => 'ONT checking',          'value' => rbl_area_tgl($row['ont_checking_date'] ?? '')],
        ['label' => 'Final plan submit AR',  'value' => rbl_area_tgl($row['final_plan_submit_ar'] ?? '')],
        ['label' => 'Actual completing doc', 'value' => rbl_area_tgl($row['actual_completing_doc'] ?? '')],
    ];
}

function rbl_area_lm_rows(array $row): array
{
    return [
        [
            'scope'   => 'Pole',
            'initial' => rbl_area_qty($row['lm_apd_pole_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['lm_plan_pole_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['lm_actual_pole_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_pole_lm'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => rbl_area_qty($row['plan_boring_lm'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_boring_lm'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_boring_lm'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_boring_lm'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => rbl_area_qty($row['lm_apd_cable_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['lm_plan_cable_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['lm_actual_cable_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_cable_lm'] ?? ''),
        ],
        [
            'scope'   => 'FAT',
            'initial' => rbl_area_qty($row['apd_fat_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_fat_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_fat_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_fat'] ?? ''),
        ],
    ];
}

function rbl_area_feeder_rows(array $row): array
{
    return [
        [
            'scope'   => 'Pole',
            'initial' => rbl_area_qty($row['feeder_apd_pole_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['feeder_plan_pole_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['feeder_actual_pole_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_pole_feeder'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => rbl_area_qty($row['plan_boring_feeder'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_boring_feeder'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_boring_feeder'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_boring_feeder'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => rbl_area_qty($row['feeder_apd_cable_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['feeder_plan_cable_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['feeder_actual_cable_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_cable_feeder'] ?? ''),
        ],
        [
            'scope'   => 'FDT',
            'initial' => rbl_area_qty($row['apd_fdt_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_fdt_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_fdt_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_progress_fdt'] ?? ''),
        ],
        [
            'scope'   => 'Closure',
            'initial' => rbl_area_qty($row['plan_closure_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_closure_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_closure_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_total_progress_closure'] ?? ''),
        ],
    ];
}

function rbl_area_total_rows(array $row): array
{
    $boringAwal   = rbl_area_total_qty($row['plan_boring_lm'] ?? '', $row['plan_boring_feeder'] ?? '');
    $boringAktual = rbl_area_total_qty($row['actual_boring_lm'] ?? '', $row['actual_boring_feeder'] ?? '');

    return [
        [
            'scope'   => 'Pole',
            'initial' => rbl_area_total_qty($row['lm_apd_pole_qty'] ?? '', $row['feeder_apd_pole_qty'] ?? ''),
            'adj'     => rbl_area_total_qty($row['lm_plan_pole_qty'] ?? '', $row['feeder_plan_pole_qty'] ?? ''),
            'actual'  => rbl_area_total_qty($row['lm_actual_pole_qty'] ?? '', $row['feeder_actual_pole_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_total_progress_pole'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => $boringAwal,
            'adj'     => $boringAwal,
            'actual'  => $boringAktual,
            'pct'     => rbl_area_pct($row['prct_total_boring'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => rbl_area_total_qty($row['lm_apd_cable_qty'] ?? '', $row['feeder_apd_cable_qty'] ?? ''),
            'adj'     => rbl_area_total_qty($row['lm_plan_cable_qty'] ?? '', $row['feeder_plan_cable_qty'] ?? ''),
            'actual'  => rbl_area_total_qty($row['lm_actual_cable_qty'] ?? '', $row['feeder_actual_cable_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_total_progress_cable'] ?? ''),
        ],
        [
            'scope'   => 'FAT / FDT',
            'initial' => rbl_area_total_qty($row['apd_fat_qty'] ?? '', $row['apd_fdt_qty'] ?? ''),
            'adj'     => rbl_area_total_qty($row['plan_fat_qty'] ?? '', $row['plan_fdt_qty'] ?? ''),
            'actual'  => rbl_area_total_qty($row['actual_fat_qty'] ?? '', $row['actual_fdt_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_total_progress_fatfdtolt'] ?? ''),
        ],
        [
            'scope'   => 'Closure',
            'initial' => rbl_area_qty($row['plan_closure_qty'] ?? ''),
            'adj'     => rbl_area_qty($row['plan_closure_qty'] ?? ''),
            'actual'  => rbl_area_qty($row['actual_closure_qty'] ?? ''),
            'pct'     => rbl_area_pct($row['prct_total_progress_closure'] ?? ''),
        ],
    ];
}

/* =========================================================
   FORMAT
========================================================= */

function rbl_area_teks($nilai): string
{
    $nilai = trim((string) $nilai);
    return $nilai === '' ? '-' : $nilai;
}

function rbl_area_angka($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '') {
        return '-';
    }
    if (!is_numeric(str_replace(',', '', $nilai))) {
        return $nilai;
    }
    return number_format((float) str_replace(',', '', $nilai), 0, ',', '.');
}

function rbl_area_tgl($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '' || $nilai === '0000-00-00') {
        return '-';
    }

    $ts = strtotime($nilai);
    return $ts ? date('d M Y', $ts) : $nilai;
}

function rbl_area_fmt(float $angka): string
{
    $teks = number_format($angka, 1, ',', '.');
    $teks = rtrim(rtrim($teks, '0'), ',');
    return $teks === '' ? '0' : $teks;
}

function rbl_area_qty($nilai): string
{
    $mentah = trim((string) $nilai);
    if ($mentah === '') {
        return '-';
    }

    $upper = strtoupper(preg_replace('/\s+/', ' ', $mentah));
    if ($upper === 'EXISTING' || $upper === 'EXSISTING') {
        return 'Existing';
    }
    if ($upper === 'NO NEED') {
        return 'No Need';
    }

    $angka = str_replace(',', '', $mentah);
    if (!is_numeric($angka)) {
        return $mentah;
    }

    return rbl_area_fmt((float) $angka);
}

function rbl_area_total_qty($a, $b): string
{
    $jumlah = 0.0;
    $adaAngka = false;
    $adaNoNeed = false;
    $adaExisting = false;

    foreach ([$a, $b] as $nilai) {
        $mentah = trim((string) $nilai);
        if ($mentah === '') {
            continue;
        }

        $upper = strtoupper(preg_replace('/\s+/', ' ', $mentah));
        if ($upper === 'NO NEED') {
            $adaNoNeed = true;
            continue;
        }
        if ($upper === 'EXISTING' || $upper === 'EXSISTING') {
            $adaExisting = true;
            continue;
        }

        $angka = str_replace(',', '', $mentah);
        if (is_numeric($angka)) {
            $jumlah += (float) $angka;
            $adaAngka = true;
        }
    }

    if ($adaAngka) {
        return rbl_area_fmt($jumlah);
    }
    if ($adaNoNeed) {
        return 'No Need';
    }
    if ($adaExisting) {
        return 'Existing';
    }

    return '-';
}

/**
 * Value persen pada tabel progress tersimpan sebagai fraksi (0.75 = 75%).
 * Legacy menampilkan "Existing"/"No Need" sebagai 100%.
 */
function rbl_area_pct($nilai): string
{
    $mentah = trim((string) $nilai);
    $upper  = strtoupper($mentah);

    if ($upper === 'EXISTING' || $upper === 'EXSISTING' || $upper === 'NO NEED') {
        return '100,00%';
    }
    if ($mentah === '') {
        return '-';
    }

    $angka = str_replace(',', '.', $mentah);
    if (!is_numeric($angka)) {
        return $mentah;
    }

    return number_format((float) $angka * 100, 2, ',', '.') . '%';
}
