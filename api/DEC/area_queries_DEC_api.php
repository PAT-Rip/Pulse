<?php
declare(strict_types=1);

// Query khusus Detail Area Decarbonization.
// Data source: master_nosa dengan project_category = Decarbonization.
// Filter WO ID dibaca dari kolom sufix_permit_wo_id.

function dec_area_fields(): array
{
    return [
        'wo_id'        => 'WO ID',
        'node_id'      => 'Node ID',
        'cluster_name' => 'Cluster Name',
        'pid'          => 'PID',
    ];
}

function dec_area_kolom_db(): array
{
    return [
        'wo_id'        => 'sufix_permit_wo_id',
        'node_id'      => 'node_id',
        'cluster_name' => 'cluster_name',
        'pid'          => 'pid',
    ];
}

function dec_area_parse_filters(): array
{
    $filters = [];
    foreach (array_keys(dec_area_fields()) as $key) {
        $filters[$key] = trim((string) ($_GET[$key] ?? ''));
    }
    return $filters;
}

function dec_area_ada_filter(array $filters): bool
{
    foreach ($filters as $nilai) {
        if ($nilai !== '') {
            return true;
        }
    }
    return false;
}

function dec_area_like(string $nilai): string
{
    $nilai = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nilai);
    return '%' . $nilai . '%';
}

function dec_area_where(array $filters, array &$params, array $kecuali = []): string
{
    $params = ['kategori' => (string) config('decarbonization')['kategori']];
    $bagian = ['project_category = :kategori'];
    $kolom  = dec_area_kolom_db();
    $i      = 0;

    foreach ($filters as $key => $nilai) {
        if ($nilai === '' || in_array($key, $kecuali, true)) {
            continue;
        }
        $p = 'a' . $i++;
        $bagian[] = '`' . $kolom[$key] . '` LIKE :' . $p;
        $params[$p] = dec_area_like((string) $nilai);
    }

    return implode(' AND ', $bagian);
}

/* =========================================================
   OPSI COMBOBOX
   ========================================================= */

function dec_area_opsi(string $field, string $q, array $filters): array
{
    if (!array_key_exists($field, dec_area_fields())) {
        return [];
    }

    $params = [];
    $where  = dec_area_where($filters, $params, [$field]);
    $kolom  = dec_area_kolom_db()[$field];

    $sql = 'SELECT DISTINCT `' . $kolom . '` AS v FROM master_nosa WHERE ' . $where
        . ' AND `' . $kolom . '` IS NOT NULL AND TRIM(`' . $kolom . "`) <> ''";
    if ($q !== '') {
        $sql .= ' AND `' . $kolom . '` LIKE :q';
        $params['q'] = dec_area_like($q);
    }
    $sql .= ' ORDER BY v LIMIT 30';

    $st = db()->prepare($sql);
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

function dec_area_kolom_list(): string
{
    return 'sufix_permit_wo_id AS wo_id,
            node_id,
            cluster_name,
            general_status,
            city,
            region,
            vendor,
            pid,
            rtw_status,
            list_register_asset';
}

function dec_area_kolom_detail(): string
{
    return 'sufix_permit_wo_id AS wo_id,
            node_id,
            cluster_name,
            general_status,
            city,
            region,
            vendor,
            pid,
            rtw_status,
            list_register_asset,
            flagging_area_type,
            memo_hpa,
            final_plan_start,
            actual_start,
            final_plan_finish,
            actual_finish,
            plan_submit_abd,
            actual_submit_abd,
            lm_plan_cable_qty,
            lm_actual_cable_qty,
            plan_tap_qty,
            actual_tap_qty,
            plan_node_qty,
            actual_node_qty,
            plan_ampli_qty,
            actual_ampli_qty,
            plan_kwh_qty,
            actual_kwh_qty,
            prct_progress_cable,
            prct_progress_tap,
            prct_progress_node,
            prct_progress_ampli,
            prct_progress_kwh';
}

function dec_area_data(array $filters): array
{
    if (!dec_area_ada_filter($filters)) {
        return ['mode' => 'idle', 'total' => 0, 'baris' => []];
    }

    $params = [];
    $where  = dec_area_where($filters, $params);

    $st = db()->prepare('SELECT COUNT(*) FROM master_nosa WHERE ' . $where);
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    if ($total === 0) {
        return ['mode' => 'empty', 'total' => 0, 'baris' => []];
    }

    // Satu hasil cocok langsung membuka tampilan Area details seperti B2S/RBL.
    if ($total === 1) {
        $st = db()->prepare(
            'SELECT ' . dec_area_kolom_detail() . ' FROM master_nosa WHERE ' . $where . ' LIMIT 1'
        );
        $st->execute($params);

        return [
            'mode'   => 'detail',
            'total'  => 1,
            'detail' => dec_area_detail($st->fetch(PDO::FETCH_ASSOC) ?: []),
        ];
    }

    $sql = 'SELECT ' . dec_area_kolom_list() . ' FROM master_nosa WHERE ' . $where . '
            ORDER BY (TRIM(COALESCE(general_status, \'\')) = \'NY Create WO\') ASC,
                     sufix_permit_wo_id, cluster_name, node_id';

    $st = db()->prepare($sql);
    $st->execute($params);

    return [
        'mode'  => 'list',
        'total' => $total,
        'baris' => $st->fetchAll(PDO::FETCH_ASSOC),
    ];
}

/* =========================================================
   DETAIL AREA
   ========================================================= */

function dec_area_teks($nilai): string
{
    $teks = trim((string) ($nilai ?? ''));
    return $teks === '' ? '-' : $teks;
}

function dec_area_tgl($nilai): string
{
    $teks = trim((string) ($nilai ?? ''));
    if ($teks === '' || $teks === '0000-00-00') {
        return '-';
    }

    $ts = strtotime($teks);
    return $ts ? date('d M Y', $ts) : $teks;
}

function dec_area_qty($nilai): string
{
    $mentah = trim((string) ($nilai ?? ''));
    if ($mentah === '') {
        return '-';
    }

    $atas = strtoupper(preg_replace('/\s+/', ' ', $mentah));
    if ($atas === 'EXISTING' || $atas === 'EXSISTING') {
        return 'Existing';
    }
    if ($atas === 'NO NEED') {
        return 'No Need';
    }

    $angka = str_replace(',', '', $mentah);
    if (!is_numeric($angka)) {
        return $mentah;
    }

    $teks = number_format((float) $angka, 1, ',', '.');
    $teks = rtrim(rtrim($teks, '0'), ',');
    return $teks === '' ? '0' : $teks;
}

function dec_area_region(array $row): string
{
    $region = trim((string) ($row['region'] ?? ''));
    if (strcasecmp($region, 'Not Found') === 0
        && strcasecmp(trim((string) ($row['general_status'] ?? '')), 'NY Create WO') === 0) {
        return 'NY Create WO';
    }
    return dec_area_teks($region);
}

function dec_area_persen_mentah($nilai): ?float
{
    $teks = trim((string) ($nilai ?? ''));
    if ($teks === '' || !is_numeric($teks)) {
        return null;
    }
    return max(0.0, min(1.0, (float) $teks));
}

function dec_area_angka2(float $nilai): string
{
    return rtrim(rtrim(number_format($nilai, 2, ',', ''), '0'), ',');
}

function dec_area_persen_teks(?float $nilai): string
{
    return $nilai === null ? '-' : dec_area_angka2($nilai * 100) . '%';
}

function dec_area_progres(array $row): array
{
    $bobotFisik = 17.0; // 85% dibagi 5 kelompok.
    $bobotDok   = 7.5;

    $cable = dec_area_persen_mentah($row['prct_progress_cable'] ?? null);
    $fat   = dec_area_persen_mentah($row['prct_progress_tap'] ?? null);
    $fdt   = dec_area_persen_mentah($row['prct_progress_node'] ?? null);
    $ampli = dec_area_persen_mentah($row['prct_progress_ampli'] ?? null);
    $kwh   = dec_area_persen_mentah($row['prct_progress_kwh'] ?? null);

    $dismantle = strcasecmp(trim((string) ($row['flagging_area_type'] ?? '')), 'Dismantle') === 0;
    $assetOk   = $dismantle
        && strcasecmp(trim((string) ($row['list_register_asset'] ?? '')), 'Submitted') === 0;
    $hpaOk     = $dismantle && trim((string) ($row['memo_hpa'] ?? '')) !== '';

    $fisik = [
        [
            'label'  => 'Cable',
            'bobot'  => $bobotFisik,
            'mentah' => $cable,
            'nilai'  => $cable ?? 0.0,
            'bagian' => [
                ['label' => 'Cable', 'lebar' => 100.0, 'isi' => $cable ?? 0.0, 'warna' => '#F38F1A'],
            ],
        ],
        [
            'label'  => 'FAT/TAP',
            'bobot'  => $bobotFisik,
            'mentah' => $fat,
            'nilai'  => $fat ?? 0.0,
            'bagian' => [
                ['label' => 'FAT/TAP', 'lebar' => 100.0, 'isi' => $fat ?? 0.0, 'warna' => '#e74a3b'],
            ],
        ],
        [
            'label'  => 'FDT/Node',
            'bobot'  => $bobotFisik,
            'mentah' => $fdt,
            'nilai'  => $fdt ?? 0.0,
            'bagian' => [
                ['label' => 'FDT/Node', 'lebar' => 100.0, 'isi' => $fdt ?? 0.0, 'warna' => '#4e73df'],
            ],
        ],
        [
            'label'  => 'KWH',
            'bobot'  => $bobotFisik,
            'mentah' => $kwh,
            'nilai'  => $kwh ?? 0.0,
            'bagian' => [
                ['label' => 'KWH', 'lebar' => 100.0, 'isi' => $kwh ?? 0.0, 'warna' => '#36b9cc'],
            ],
        ],
        [
            'label'  => 'Ampli',
            'bobot'  => $bobotFisik,
            'mentah' => $ampli,
            'nilai'  => $ampli ?? 0.0,
            'bagian' => [
                ['label' => 'Ampli', 'lebar' => 100.0, 'isi' => $ampli ?? 0.0, 'warna' => '#6f42c1'],
            ],
        ],
    ];

    $dokumen = [
        [
            'label'  => 'List Register Asset',
            'bobot'  => $bobotDok,
            'mentah' => $assetOk ? 1.0 : 0.0,
            'nilai'  => $assetOk ? 1.0 : 0.0,
            'tampil' => dec_area_persen_teks($assetOk ? 1.0 : 0.0),
            'bagian' => [
                ['label' => 'List Register Asset', 'lebar' => 100.0, 'isi' => $assetOk ? 1.0 : 0.0, 'warna' => '#1cc88a'],
            ],
        ],
        [
            'label'  => 'Memo HPA',
            'bobot'  => $bobotDok,
            'mentah' => $hpaOk ? 1.0 : 0.0,
            'nilai'  => $hpaOk ? 1.0 : 0.0,
            'tampil' => dec_area_persen_teks($hpaOk ? 1.0 : 0.0),
            'bagian' => [
                ['label' => 'Memo HPA', 'lebar' => 100.0, 'isi' => $hpaOk ? 1.0 : 0.0, 'warna' => '#d63384'],
            ],
        ],
    ];

    $hitung = static function (array &$items): float {
        $jumlah = 0.0;
        foreach ($items as &$item) {
            $item['kontribusi'] = round($item['nilai'] * $item['bobot'], 4);
            $jumlah += $item['kontribusi'];
        }
        unset($item);
        return round($jumlah, 2);
    };

    $subFisik = $hitung($fisik);
    $subDok   = $hitung($dokumen);

    return [
        'overall'     => round($subFisik + $subDok, 2),
        'fisik'       => $fisik,
        'dokumen'     => $dokumen,
        'sub_fisik'   => $subFisik,
        'sub_dokumen' => $subDok,
        'maks_fisik'  => 85.0,
        'maks_dokumen'=> 15.0,
        'bobot_fisik' => $bobotFisik,
        'bobot_dok'   => $bobotDok,
        'dismantle'   => $dismantle,
    ];
}

function dec_area_detail(array $row): array
{
    $judul = trim((string) ($row['cluster_name'] ?? ''));
    if ($judul === '' || $judul === '0') {
        $judul = 'WO ' . dec_area_teks($row['wo_id'] ?? '');
    }

    return [
        'judul'      => $judul,
        'wo_id'      => dec_area_teks($row['wo_id'] ?? ''),
        'chips'      => [
            'status' => dec_area_teks($row['general_status'] ?? ''),
            'city'   => dec_area_teks($row['city'] ?? ''),
            'region' => dec_area_region($row),
            'vendor' => dec_area_teks($row['vendor'] ?? ''),
            'pid'    => dec_area_teks($row['pid'] ?? ''),
        ],
        'info'       => [
            ['label' => 'WO ID',               'value' => dec_area_teks($row['wo_id'] ?? '')],
            ['label' => 'Node ID',             'value' => dec_area_teks($row['node_id'] ?? '')],
            ['label' => 'Cluster Name',        'value' => dec_area_teks($row['cluster_name'] ?? '')],
            ['label' => 'General Status',      'value' => dec_area_teks($row['general_status'] ?? '')],
            ['label' => 'City',                'value' => dec_area_teks($row['city'] ?? '')],
            ['label' => 'Region',              'value' => dec_area_region($row)],
            ['label' => 'Vendor',              'value' => dec_area_teks($row['vendor'] ?? '')],
            ['label' => 'PID',                 'value' => dec_area_teks($row['pid'] ?? '')],
            ['label' => 'RTW Status',          'value' => dec_area_teks($row['rtw_status'] ?? '')],
            ['label' => 'List Register Asset', 'value' => dec_area_teks($row['list_register_asset'] ?? '')],
        ],
        'progres'    => dec_area_progres($row),
        'konstruksi' => [
            ['label' => 'Final Plan Start',  'value' => dec_area_tgl($row['final_plan_start'] ?? '')],
            ['label' => 'Actual Start',      'value' => dec_area_tgl($row['actual_start'] ?? '')],
            ['label' => 'Final Plan Finish', 'value' => dec_area_tgl($row['final_plan_finish'] ?? '')],
            ['label' => 'Actual Finish',     'value' => dec_area_tgl($row['actual_finish'] ?? '')],
        ],
        'dokumen'    => [
            ['label' => 'Plan Submit ABD',  'value' => dec_area_tgl($row['plan_submit_abd'] ?? '')],
            ['label' => 'Actual Submit ABD','value' => dec_area_tgl($row['actual_submit_abd'] ?? '')],
            ['label' => 'Memo HPA',        'value' => dec_area_tgl($row['memo_hpa'] ?? '')],
        ],
        'progress_konstruksi' => [
            [
                'scope'  => 'Cable',
                'plan'   => dec_area_qty($row['lm_plan_cable_qty'] ?? ''),
                'actual' => dec_area_qty($row['lm_actual_cable_qty'] ?? ''),
                'pct'    => dec_area_persen_teks(dec_area_persen_mentah($row['prct_progress_cable'] ?? null)),
            ],
            [
                'scope'  => 'FAT/TAP',
                'plan'   => dec_area_qty($row['plan_tap_qty'] ?? ''),
                'actual' => dec_area_qty($row['actual_tap_qty'] ?? ''),
                'pct'    => dec_area_persen_teks(dec_area_persen_mentah($row['prct_progress_tap'] ?? null)),
            ],
            [
                'scope'  => 'FDT/NODE',
                'plan'   => dec_area_qty($row['plan_node_qty'] ?? ''),
                'actual' => dec_area_qty($row['actual_node_qty'] ?? ''),
                'pct'    => dec_area_persen_teks(dec_area_persen_mentah($row['prct_progress_node'] ?? null)),
            ],
            [
                'scope'  => 'Ampli',
                'plan'   => dec_area_qty($row['plan_ampli_qty'] ?? ''),
                'actual' => dec_area_qty($row['actual_ampli_qty'] ?? ''),
                'pct'    => dec_area_persen_teks(dec_area_persen_mentah($row['prct_progress_ampli'] ?? null)),
            ],
            [
                'scope'  => 'KWH',
                'plan'   => dec_area_qty($row['plan_kwh_qty'] ?? ''),
                'actual' => dec_area_qty($row['actual_kwh_qty'] ?? ''),
                'pct'    => dec_area_persen_teks(dec_area_persen_mentah($row['prct_progress_kwh'] ?? null)),
            ],
        ],
    ];
}
