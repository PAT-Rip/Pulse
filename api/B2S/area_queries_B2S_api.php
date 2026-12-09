<?php
declare(strict_types=1);

// Semua query khusus Detail Area B2S.
// Satu area diidentifikasi oleh cluster_id (unik), tetapi filter lain tetap
// disediakan agar pengguna bisa mempersempit pencarian seperti versi lama.

/* =========================================================
   FILTER
========================================================= */

function b2s_area_fields(): array
{
    return [
        'cluster_name' => 'Cluster Name',
        'cluster_id'   => 'Cluster ID',
        'fdt_id'       => 'FDT ID',
        'pid_lastmile' => 'PID Lastmile',
        'area_type'    => 'Area Type',
    ];
}

function b2s_area_parse_filters(): array
{
    $filters = [];
    foreach (array_keys(b2s_area_fields()) as $key) {
        $filters[$key] = trim((string) ($_GET[$key] ?? ''));
    }
    return $filters;
}

function b2s_area_ada_filter(array $filters): bool
{
    foreach ($filters as $nilai) {
        if ($nilai !== '') {
            return true;
        }
    }
    return false;
}

function b2s_area_like(string $nilai): string
{
    // Escape wildcard LIKE agar "_" pada cluster_id tetap dicari sebagai karakter biasa.
    $nilai = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nilai);
    return '%' . $nilai . '%';
}

function b2s_area_where(array $filters, array &$params, array $kecuali = []): string
{
    $bagian = ['1=1'];
    $n = 0;

    foreach ($filters as $key => $nilai) {
        if ($nilai === '' || in_array($key, $kecuali, true)) {
            continue;
        }

        $nama = 'a' . $n++;
        $bagian[] = '`' . $key . '` LIKE :' . $nama;
        $params[$nama] = b2s_area_like((string) $nilai);
    }

    return implode(' AND ', $bagian);
}

/* =========================================================
   OPSI PENCARIAN (COMBOBOX)
========================================================= */

function b2s_area_opsi(string $field, string $q, array $filters): array
{
    if (!array_key_exists($field, b2s_area_fields())) {
        return [];
    }

    $params = [];
    $where  = b2s_area_where($filters, $params, [$field]);

    $sql = 'SELECT DISTINCT `' . $field . '` AS v';
    if ($field === 'cluster_id') {
        $sql .= ', cluster_name AS cn';
    }
    $sql .= ' FROM master_isp WHERE ' . $where
        . " AND `" . $field . "` IS NOT NULL"
        . " AND TRIM(`" . $field . "`) <> ''";

    if ($q !== '') {
        $sql .= ' AND `' . $field . '` LIKE :q';
        $params['q'] = b2s_area_like($q);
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

function b2s_area_kolom(): string
{
    return 'input_date, fdt_id, olt_id, olt_status, fo_status, city, region,
            cluster_name, cluster_id, area_type, pid_lastmile, flagging_area_type,
            hp_final, hp_reguler, hp_small_alley, contractor_lm, profile_construction,
            project_type, general_status_lm_feeder, memo_date, memo_number, ho_maintence_date,
            final_plan_start_lm, lm_actual_start, final_plan_finish_lm, lm_actual_finish,
            final_plan_start_feeder, feeder_actual_start, final_plan_finish_feeder, feeder_actual_finish,
            plan_submit_abd, actual_submit_abd, plan_ont_checking_date, ont_checking_date,
            final_plan_submit_ar, actual_completing_doc,
            prct_overall_progress, prct_total_progress_pole_boring, prct_total_progress_cable,
            prct_total_progress_closure, prct_total_progress_fat_fdt, prct_progress_ar,
            prct_total_progress_pole, prct_total_progress_boring,
            lm_apd_pole_qty, lm_plan_pole_qty, lm_actual_pole_qty, prct_progress_pole_lm,
            lm_apd_cable_qty, lm_plan_cable_qty, lm_actual_cable_qty, prct_progress_cable_lm,
            apd_fat_qty, plan_fat_qty, actual_fat_qty, prct_progress_fat,
            lm_plan_boring, lm_actual_boring, prct_lm_boring,
            plan_clamphook, actual_clamphook, prct_total_clamphook,
            feeder_apd_pole_qty, feeder_plan_pole_qty, feeder_actual_pole_qty, prct_progress_pole_feeder,
            feeder_apd_cable_qty, feeder_plan_cable_qty, feeder_actual_cable_qty, prct_progress_cable_feeder,
            apd_fdt_qty, plan_fdt_qty, actual_fdt_qty, prct_progress_fdt,
            feeder_plan_boring, feeder_actual_boring, prct_feeder_boring,
            plan_closure_qty, actual_closure_qty';
}

function b2s_area_hasil(array $filters): array
{
    if (!b2s_area_ada_filter($filters)) {
        return ['mode' => 'idle', 'total' => 0];
    }

    $params = [];
    $where  = b2s_area_where($filters, $params);

    $st = db()->prepare('SELECT COUNT(*) FROM master_isp WHERE ' . $where);
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    if ($total === 0) {
        return ['mode' => 'empty', 'total' => 0];
    }

    if ($total === 1) {
        $st = db()->prepare('SELECT ' . b2s_area_kolom() . ' FROM master_isp WHERE ' . $where . ' LIMIT 1');
        $st->execute($params);
        $row = $st->fetch();

        return [
            'mode'   => 'detail',
            'total'  => 1,
            'detail' => b2s_area_detail($row ?: []),
        ];
    }

    $st = db()->prepare(
        'SELECT cluster_id, cluster_name, fdt_id, city, region, area_type,
                contractor_lm, general_status_lm_feeder
         FROM master_isp
         WHERE ' . $where . '
         ORDER BY week DESC
         LIMIT 100'
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    return [
        'mode'        => 'list',
        'total'       => $total,
        'rows'        => $rows,
        'ditampilkan' => count($rows),
    ];
}

function b2s_area_detail(array $row): array
{
    $judul = trim((string) ($row['cluster_name'] ?? ''));
    if ($judul === '' || $judul === '0') {
        $judul = trim((string) ($row['cluster_id'] ?? 'Area'));
    }

    return [
        'judul'       => $judul,
        'cluster_id'  => (string) ($row['cluster_id'] ?? ''),
        'chips'       => [
            'area_type' => b2s_area_teks($row['area_type'] ?? ''),
            'city'      => b2s_area_teks($row['city'] ?? ''),
            'region'    => b2s_area_teks($row['region'] ?? ''),
            'vendor'    => b2s_area_teks($row['contractor_lm'] ?? ''),
        ],
        'info'        => b2s_area_info($row),
        'progress'    => b2s_area_progress($row),
        'lm_info'     => b2s_area_waktu($row, 'lm'),
        'feeder_info' => b2s_area_waktu($row, 'feeder'),
        'ar_info'     => b2s_area_ar($row),
        'lm_rows'     => b2s_area_lm_rows($row),
        'feeder_rows' => b2s_area_feeder_rows($row),
        'total_rows'  => b2s_area_total_rows($row),
    ];
}

function b2s_area_info(array $row): array
{
    return [
        ['label' => 'Input date',              'value' => b2s_area_tgl($row['input_date'] ?? '')],
        ['label' => 'Cluster ID',              'value' => b2s_area_teks($row['cluster_id'] ?? '')],
        ['label' => 'Cluster name',            'value' => b2s_area_teks($row['cluster_name'] ?? '')],
        ['label' => 'FDT ID',                  'value' => b2s_area_teks($row['fdt_id'] ?? '')],
        ['label' => 'OLT ID',                  'value' => b2s_area_teks($row['olt_id'] ?? '')],
        ['label' => 'OLT status',              'value' => b2s_area_teks($row['olt_status'] ?? '')],
        ['label' => 'FO OLT status',           'value' => b2s_area_teks($row['fo_status'] ?? '')],
        ['label' => 'City',                    'value' => b2s_area_teks($row['city'] ?? '')],
        ['label' => 'Region',                  'value' => b2s_area_teks($row['region'] ?? '')],
        ['label' => 'Area type',               'value' => b2s_area_teks($row['area_type'] ?? '')],
        ['label' => 'Flagging area type',      'value' => b2s_area_teks($row['flagging_area_type'] ?? '')],
        ['label' => 'PID lastmile',            'value' => b2s_area_teks($row['pid_lastmile'] ?? '')],
        ['label' => 'HP final',                'value' => b2s_area_angka($row['hp_final'] ?? '')],
        ['label' => 'Regular HP',              'value' => b2s_area_angka($row['hp_reguler'] ?? '')],
        ['label' => 'HP small alley',          'value' => b2s_area_angka($row['hp_small_alley'] ?? '')],
        ['label' => 'Contractor LM',           'value' => b2s_area_teks($row['contractor_lm'] ?? '')],
        ['label' => 'Profile construction',    'value' => b2s_area_teks($row['profile_construction'] ?? '')],
        ['label' => 'Project type',            'value' => b2s_area_teks($row['project_type'] ?? '')],
        ['label' => 'General status',          'value' => b2s_area_teks($row['general_status_lm_feeder'] ?? '')],
        ['label' => 'Memo date',               'value' => b2s_area_tgl($row['memo_date'] ?? '')],
        ['label' => 'Memo number',             'value' => b2s_area_teks($row['memo_number'] ?? '')],
        ['label' => 'HO date',                 'value' => b2s_area_tgl($row['ho_maintence_date'] ?? '')],
    ];
}

function b2s_area_progress(array $row): array
{
    return [
        ['label' => 'Overall progress',            'value' => b2s_area_bar($row['prct_overall_progress'] ?? ''),        'warna' => '#1cc88a'],
        ['label' => 'Poles / Boring / Clamp hook', 'value' => b2s_area_bar($row['prct_total_progress_pole_boring'] ?? ''), 'warna' => '#f6c23e'],
        ['label' => 'Cable',                       'value' => b2s_area_bar($row['prct_total_progress_cable'] ?? ''),      'warna' => '#F38F1A'],
        ['label' => 'Closure',                     'value' => b2s_area_bar($row['prct_total_progress_closure'] ?? ''),    'warna' => '#4e73df'],
        ['label' => 'FAT / FDT',                   'value' => b2s_area_bar($row['prct_total_progress_fat_fdt'] ?? ''),    'warna' => '#e74a3b'],
        ['label' => 'Activation result',           'value' => b2s_area_bar($row['prct_progress_ar'] ?? ''),              'warna' => '#36b9cc'],
    ];
}

function b2s_area_waktu(array $row, string $jenis): array
{
    if ($jenis === 'lm') {
        return [
            ['label' => 'Final plan start LM',    'value' => b2s_area_tgl($row['final_plan_start_lm'] ?? '')],
            ['label' => 'LM actual start',        'value' => b2s_area_tgl($row['lm_actual_start'] ?? '')],
            ['label' => 'Final plan finish LM',   'value' => b2s_area_tgl($row['final_plan_finish_lm'] ?? '')],
            ['label' => 'LM actual finish',       'value' => b2s_area_tgl($row['lm_actual_finish'] ?? '')],
        ];
    }

    return [
        ['label' => 'Final plan start feeder',  'value' => b2s_area_tgl($row['final_plan_start_feeder'] ?? '')],
        ['label' => 'Feeder actual start',      'value' => b2s_area_tgl($row['feeder_actual_start'] ?? '')],
        ['label' => 'Final plan finish feeder', 'value' => b2s_area_tgl($row['final_plan_finish_feeder'] ?? '')],
        ['label' => 'Feeder actual finish',     'value' => b2s_area_tgl($row['feeder_actual_finish'] ?? '')],
    ];
}

function b2s_area_ar(array $row): array
{
    return [
        ['label' => 'Plan submit ABD',       'value' => b2s_area_tgl($row['plan_submit_abd'] ?? '')],
        ['label' => 'Actual submit ABD',     'value' => b2s_area_tgl($row['actual_submit_abd'] ?? '')],
        ['label' => 'Plan ONT checking',     'value' => b2s_area_tgl($row['plan_ont_checking_date'] ?? '')],
        ['label' => 'ONT checking',          'value' => b2s_area_tgl($row['ont_checking_date'] ?? '')],
        ['label' => 'Final plan submit AR',  'value' => b2s_area_tgl($row['final_plan_submit_ar'] ?? '')],
        ['label' => 'Actual completing doc', 'value' => b2s_area_tgl($row['actual_completing_doc'] ?? '')],
    ];
}

function b2s_area_lm_rows(array $row): array
{
    return [
        [
            'scope'   => 'Pole',
            'initial' => b2s_area_qty($row['lm_apd_pole_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['lm_plan_pole_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['lm_actual_pole_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_pole_lm'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => b2s_area_qty($row['lm_plan_boring'] ?? ''),
            'adj'     => b2s_area_qty($row['lm_plan_boring'] ?? ''),
            'actual'  => b2s_area_qty($row['lm_actual_boring'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_lm_boring'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => b2s_area_qty($row['lm_apd_cable_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['lm_plan_cable_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['lm_actual_cable_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_cable_lm'] ?? ''),
        ],
        [
            'scope'   => 'FAT',
            'initial' => b2s_area_qty($row['apd_fat_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_fat_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_fat_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_fat'] ?? ''),
        ],
        [
            'scope'   => 'Clamphook',
            'initial' => b2s_area_qty($row['plan_clamphook'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_clamphook'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_clamphook'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_clamphook'] ?? ''),
        ],
    ];
}

function b2s_area_feeder_rows(array $row): array
{
    return [
        [
            'scope'   => 'Pole',
            'initial' => b2s_area_qty($row['feeder_apd_pole_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['feeder_plan_pole_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['feeder_actual_pole_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_pole_feeder'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => b2s_area_qty($row['feeder_plan_boring'] ?? ''),
            'adj'     => b2s_area_qty($row['feeder_plan_boring'] ?? ''),
            'actual'  => b2s_area_qty($row['feeder_actual_boring'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_feeder_boring'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => b2s_area_qty($row['feeder_apd_cable_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['feeder_plan_cable_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['feeder_actual_cable_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_cable_feeder'] ?? ''),
        ],
        [
            'scope'   => 'FDT',
            'initial' => b2s_area_qty($row['apd_fdt_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_fdt_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_fdt_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_progress_fdt'] ?? ''),
        ],
        [
            'scope'   => 'Closure',
            'initial' => b2s_area_qty($row['plan_closure_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_closure_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_closure_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_progress_closure'] ?? ''),
        ],
    ];
}

function b2s_area_total_rows(array $row): array
{
    $boringAwal  = b2s_area_total_qty($row['lm_plan_boring'] ?? '', $row['feeder_plan_boring'] ?? '');
    $boringAktual = b2s_area_total_qty($row['lm_actual_boring'] ?? '', $row['feeder_actual_boring'] ?? '');

    return [
        [
            'scope'   => 'Pole',
            'initial' => b2s_area_total_qty($row['lm_apd_pole_qty'] ?? '', $row['feeder_apd_pole_qty'] ?? ''),
            'adj'     => b2s_area_total_qty($row['lm_plan_pole_qty'] ?? '', $row['feeder_plan_pole_qty'] ?? ''),
            'actual'  => b2s_area_total_qty($row['lm_actual_pole_qty'] ?? '', $row['feeder_actual_pole_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_progress_pole'] ?? ''),
        ],
        [
            'scope'   => 'Boring',
            'initial' => $boringAwal,
            'adj'     => $boringAwal,
            'actual'  => $boringAktual,
            'pct'     => b2s_area_pct($row['prct_total_progress_boring'] ?? ''),
        ],
        [
            'scope'   => 'Cable',
            'initial' => b2s_area_total_qty($row['lm_apd_cable_qty'] ?? '', $row['feeder_apd_cable_qty'] ?? ''),
            'adj'     => b2s_area_total_qty($row['lm_plan_cable_qty'] ?? '', $row['feeder_plan_cable_qty'] ?? ''),
            'actual'  => b2s_area_total_qty($row['lm_actual_cable_qty'] ?? '', $row['feeder_actual_cable_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_progress_cable'] ?? ''),
        ],
        [
            'scope'   => 'FAT / FDT',
            'initial' => b2s_area_total_qty($row['apd_fat_qty'] ?? '', $row['apd_fdt_qty'] ?? ''),
            'adj'     => b2s_area_total_qty($row['plan_fat_qty'] ?? '', $row['plan_fdt_qty'] ?? ''),
            'actual'  => b2s_area_total_qty($row['actual_fat_qty'] ?? '', $row['actual_fdt_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_progress_fat_fdt'] ?? ''),
        ],
        [
            'scope'   => 'Closure',
            'initial' => b2s_area_qty($row['plan_closure_qty'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_closure_qty'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_closure_qty'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_progress_closure'] ?? ''),
        ],
        [
            'scope'   => 'Clamphook',
            'initial' => b2s_area_qty($row['plan_clamphook'] ?? ''),
            'adj'     => b2s_area_qty($row['plan_clamphook'] ?? ''),
            'actual'  => b2s_area_qty($row['actual_clamphook'] ?? ''),
            'pct'     => b2s_area_pct($row['prct_total_clamphook'] ?? ''),
        ],
    ];
}

/* =========================================================
   FORMAT
========================================================= */

function b2s_area_teks($nilai): string
{
    $nilai = trim((string) $nilai);
    return $nilai === '' ? '-' : $nilai;
}

function b2s_area_angka($nilai): string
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

function b2s_area_tgl($nilai): string
{
    $nilai = trim((string) $nilai);
    if ($nilai === '' || $nilai === '0000-00-00') {
        return '-';
    }

    $ts = strtotime($nilai);
    return $ts ? date('d M Y', $ts) : $nilai;
}

function b2s_area_fmt(float $angka): string
{
    $teks = number_format($angka, 1, ',', '.');
    $teks = rtrim(rtrim($teks, '0'), ',');
    return $teks === '' ? '0' : $teks;
}

function b2s_area_qty($nilai): string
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

    return b2s_area_fmt((float) $angka);
}

function b2s_area_total_qty($a, $b): string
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
        return b2s_area_fmt($jumlah);
    }
    if ($adaNoNeed) {
        return 'No Need';
    }
    if ($adaExisting) {
        return 'Existing';
    }

    return '-';
}

function b2s_area_pct($nilai): string
{
    $mentah = trim((string) $nilai);
    if ($mentah === '') {
        return '-';
    }
    if (!is_numeric($mentah)) {
        return $mentah;
    }

    return number_format((float) $mentah * 100, 2, ',', '.') . '%';
}

function b2s_area_bar($nilai): float
{
    $mentah = trim((string) $nilai);
    if ($mentah === '' || !is_numeric($mentah)) {
        return 0.0;
    }

    return round((float) $mentah * 100, 1);
}
