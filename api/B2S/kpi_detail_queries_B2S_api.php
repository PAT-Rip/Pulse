<?php
declare(strict_types=1);

// Query halaman detail KPI B2S. Mengikuti konfigurasi legacy pages/b2s/kpi_detail.php.

require_once ROOT . '/api/B2S/queries_B2S_api.php';
require_once ROOT . '/api/B2S/summary_queries_B2S_api.php';

function b2s_kpi_detail_config(string $tipe): array
{
    if ($tipe === 'closing') {
        return [
            'tipe'          => 'closing',
            'judul'         => 'Project Closing — Activity Completion',
            'sumber'        => 'proj_close',
            'sumber_label'  => 'Project Closing',
            'kolom_status'  => 'network_activity_status',
            'pakai_count'   => true,
            'pakai_release' => true,
            'baris'         => [
                'Activity Cancelled',
                'Activity Cancellation in Progress',
                'Teco Done',
                'DONE',
                'BAST Approval Done, Waiting GI',
                'Waiting for BAST Approval',
                'Waiting for Complete Approval',
                'In Progress',
                'Waiting to Assign Waspang',
            ],
            'sukses'        => [
                'Activity Cancelled',
                'Activity Cancellation in Progress',
                'Teco Done',
                'DONE',
                'BAST Approval Done, Waiting GI',
                'Waiting for BAST Approval',
            ],
            'satuan'        => 'Activity',
        ];
    }

    if ($tipe === 'lv2') {
        return [
            'tipe'          => 'lv2',
            'judul'         => 'Construction Funnel — KPI LV2 (BAST Approval)',
            'sumber'        => 'proj_close',
            'sumber_label'  => 'Project Closing',
            'kolom_status'  => 'network_activity_status',
            'pakai_count'   => true,
            'pakai_release' => true,
            'baris'         => [
                'Teco Done',
                'DONE',
                'BAST Approval Done, Waiting GI',
                'Waiting for BAST Approval',
            ],
            'sukses'        => [
                'Teco Done',
                'DONE',
                'BAST Approval Done, Waiting GI',
            ],
            'satuan'        => 'Activity',
        ];
    }

    if ($tipe === 'baut') {
        return [
            'tipe'          => 'baut',
            'judul'         => 'Construction Funnel — KPI BAUT (ATP Approval)',
            'sumber'        => 'bast_b2s',
            'sumber_label'  => 'BAST B2S',
            'kolom_status'  => 'status_atp_approval',
            'pakai_count'   => false,
            'pakai_release' => false,
            'baris'         => [
                '01. ATP Approved',
                '02. Doc On Review',
                '03. Doc Rejected',
                '04. Doc NY Submit',
                '05. NY Request ATP (SAP Completed)',
            ],
            'sukses'        => ['01. ATP Approved'],
            'satuan'        => 'Homepass',
        ];
    }

    return [
        'tipe'          => 'lv1',
        'judul'         => 'Construction Funnel — KPI LV1 (BAST Approval)',
        'sumber'        => 'proj_close',
        'sumber_label'  => 'Project Closing',
        'kolom_status'  => 'network_activity_status',
        'pakai_count'   => true,
        'pakai_release' => true,
        'baris'         => [
            'Teco Done',
            'DONE',
            'BAST Approval Done, Waiting GI',
            'Waiting for BAST Approval',
            'Waiting for Complete Approval',
        ],
        'sukses'        => [
            'Teco Done',
            'DONE',
            'Waiting for BAST Approval',
            'BAST Approval Done, Waiting GI',
        ],
        'satuan'        => 'Activity',
    ];
}

function b2s_kpi_detail_parse(): array
{
    $filters = b2s_parse_filters();

    $tipe = trim((string) ($_GET['kpi_type'] ?? 'lv1'));
    if (!in_array($tipe, ['lv1', 'lv2', 'baut', 'closing'], true)) {
        $tipe = 'lv1';
    }

    return [
        'kpi_type' => $tipe,
        'f1'       => $filters['f1'],
        'f16'      => $filters['f16'],
    ];
}

function b2s_kpi_detail_data(array $filters): array
{
    $cfg    = b2s_kpi_detail_config($filters['kpi_type']);
    $params = [];
    $where  = [];

    if (!empty($filters['f1'])) {
        if ($cfg['pakai_release']) {
            $where[] = 'YEAR(release_date) IN (' . b2s_placeholder($filters['f1'], $params, 'ky') . ')';
        } else {
            $where[] = 'year_full IN (' . b2s_placeholder($filters['f1'], $params, 'ky') . ')';
        }
    }

    $statusPh = [];
    foreach ($cfg['baris'] as $i => $status) {
        $nama = 'ks' . $i;
        $statusPh[] = ':' . $nama;
        $params[$nama] = $status;
    }
    $where[] = $cfg['kolom_status'] . ' IN (' . implode(',', $statusPh) . ')';

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    if ($cfg['pakai_release']) {
        $sqlColumn = 'SELECT month_name FROM (
                        SELECT DISTINCT MONTHNAME(release_date) AS month_name,
                               MONTH(release_date) AS month_order
                        FROM ' . $cfg['sumber'] . '
                        ' . $whereSql . '
                     ) t ORDER BY month_order';
        $ekspresiMonth = 'MONTHNAME(release_date)';
    } else {
        $sqlColumn = "SELECT month_name FROM (
                        SELECT DISTINCT month_name,
                               FIELD(LOWER(TRIM(month_name)),
                                   'january','february','march','april','may','june',
                                   'july','august','september','october','november','december') AS month_order
                        FROM " . $cfg['sumber'] . '
                        ' . $whereSql . '
                     ) t ORDER BY month_order';
        $ekspresiMonth = 'month_name';
    }

    $st = db()->prepare($sqlColumn);
    $st->execute($params);

    $kolom = [];
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $nama) {
        $nama = trim((string) $nama);
        if ($nama !== '' && !in_array($nama, $kolom, true)) {
            $kolom[] = $nama;
        }
    }

    $nilaiEkspresi = $cfg['pakai_count'] ? 'COUNT(*)' : 'SUM(hp_final)';

    $sqlAgg = 'SELECT ' . $cfg['kolom_status'] . ' AS stat,
                      ' . $ekspresiMonth . ' AS month_name,
                      ' . $nilaiEkspresi . ' AS val
               FROM ' . $cfg['sumber'] . '
               ' . $whereSql . '
               GROUP BY ' . $cfg['kolom_status'] . ', ' . $ekspresiMonth;

    $st = db()->prepare($sqlAgg);
    $st->execute($params);

    $pivot = [];
    foreach ($cfg['baris'] as $label) {
        $pivot[$label] = ['__total' => 0.0];
        foreach ($kolom as $nama) {
            $pivot[$label][$nama] = 0.0;
        }
    }

    $totalColumn = array_fill_keys($kolom, 0.0);
    $grand      = 0.0;

    foreach ($st->fetchAll() as $row) {
        $stat = (string) ($row['stat'] ?? '');
        $bulan = (string) ($row['month_name'] ?? '');
        $nilai = (float) ($row['val'] ?? 0);

        if (!isset($pivot[$stat]) || !array_key_exists($bulan, $pivot[$stat])) {
            continue;
        }

        $pivot[$stat][$bulan] += $nilai;
        $pivot[$stat]['__total'] += $nilai;
        $totalColumn[$bulan] += $nilai;
        $grand += $nilai;
    }

    $kolom = array_values(array_filter($kolom, function (string $nama) use ($totalColumn): bool {
        return (float) ($totalColumn[$nama] ?? 0) != 0.0;
    }));

    $baris = [];
    foreach ($cfg['baris'] as $label) {
        if ((float) $pivot[$label]['__total'] == 0.0) {
            continue;
        }

        $nilai = [];
        foreach ($kolom as $nama) {
            $nilai[$nama] = (float) $pivot[$label][$nama];
        }

        $baris[] = [
            'label' => $label,
            'nilai' => $nilai,
            'total' => (float) $pivot[$label]['__total'],
        ];
    }

    $sukses       = [];
    $suksesNum    = 0.0;
    $suksesDen    = 0.0;

    foreach ($kolom as $nama) {
        $num = 0.0;
        $den = 0.0;
        foreach ($cfg['sukses'] as $status) {
            $num += (float) ($pivot[$status][$nama] ?? 0);
        }
        foreach ($cfg['baris'] as $status) {
            $den += (float) ($pivot[$status][$nama] ?? 0);
        }
        $sukses[$nama] = $den > 0 ? round($num / $den * 100, 2) : null;
        $suksesNum += $num;
        $suksesDen += $den;
    }

    $tahun = !empty($filters['f1']) ? implode(', ', $filters['f1']) : 'All years';

    return [
        'tipe'         => $cfg['tipe'],
        'judul'        => $cfg['judul'],
        'sumber'       => $cfg['sumber_label'],
        'satuan'       => $cfg['satuan'],
        'tahun'        => $tahun,
        'kolom'        => $kolom,
        'baris'        => $baris,
        'total'        => $totalColumn,
        'grand'        => $grand,
        'sukses'       => $sukses,
        'grand_sukses' => $suksesDen > 0 ? round($suksesNum / $suksesDen * 100, 2) : null,
        'filter'       => $filters,
    ];
}
