<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;

require_once ROOT . '/api/excel_export.php';
require_once ROOT . '/api/B2S/hasil_queries_B2S_api.php';
require_once ROOT . '/api/B2S/kpi_detail_queries_B2S_api.php';
require_once ROOT . '/api/B2S/wda_detail_queries_B2S_api.php';

function b2s_excel_summary(Spreadsheet $wb): void
{
    $filters = b2s_parse_filters();
    [$tahun, $bulan] = b2s_chart_filters($filters);
    $data = b2s_summary_data($filters, $tahun, $bulan);
    $r = $data['ringkasan'];

    $ringkasan = [
        ['Title', 'B2S Summary'],
        ['Period', $data['periode']],
        ['HP Type', $data['hp_label']],
        ['Target HP', $r['target']],
        ['Achievement HP', $r['achievement']],
        ['Remaining HP', $r['sisa']],
        ['Achievement percentage', ekspor_excel_persen($r['persen'])],
        ['Area', $r['area']],
        ['Cluster', $r['cluster']],
        ['Total HP', $r['hp_total']],
    ];
    foreach ($data['kartu'] as $kartu) {
        $ringkasan[] = [$kartu['label'], $kartu['nilai']];
    }
    ekspor_excel_kv($wb, 'Summary', $ringkasan);

    $chartRows = [];
    foreach ($data['chart']['bulan'] as $i => $nama) {
        $chartRows[] = [
            'bulan' => $nama,
            'target' => $data['chart']['target'][$i] ?? 0,
            'achievement' => $data['chart']['achievement'][$i] ?? 0,
        ];
    }
    $chartRows[] = [
        'bulan' => 'TOTAL',
        'target' => $data['chart']['total_target'] ?? 0,
        'achievement' => $data['chart']['total_achievement'] ?? 0,
    ];
    ekspor_excel_sheet(
        $wb,
        'Chart Target',
        ['bulan' => 'Month', 'target' => 'Target', 'achievement' => 'Achievement'],
        $chartRows
    );

    foreach ([
        'pivot_vendor' => 'Pivot Vendor',
        'pivot_tenant' => 'Pivot Tenant',
        'pivot_kota'   => 'Pivot City',
    ] as $kunci => $nama) {
        if (isset($data[$kunci])) {
            ekspor_excel_pivot($wb, $nama, $data[$kunci]);
        }
    }

    $kpi = $data['kpi'];
    $closing = $data['closing'];
    ekspor_excel_kv($wb, 'KPI & Closing', [
        ['KPI LV1 (%)', $kpi['kpi_1'] ?? 0],
        ['KPI LV2 (%)', $kpi['kpi_2'] ?? 0],
        ['KPI BAUT (%)', $kpi['kpi_3'] ?? 0],
        ['LV1 Done', $kpi['done_hp'] ?? 0],
        ['LV1 Total', $kpi['total_hp'] ?? 0],
        ['LV2 Done', $kpi['done_lv2_hp'] ?? 0],
        ['LV2 Total', $kpi['total_lv2_hp'] ?? 0],
        ['BAUT Done', $kpi['done_baut_hp'] ?? 0],
        ['BAUT Total', $kpi['total_baut_hp'] ?? 0],
        ['Total Activity', $closing['total_activity'] ?? 0],
        ['Total Project', $closing['total_project'] ?? 0],
        ['Pct Big (%)', $closing['pct_big'] ?? 0],
    ]);

    $w = $data['wda'];
    ekspor_excel_kv($wb, 'WDA Summary', [
        ['Preparation (days)', $w['preparation'] ?? 0],
        ['Construction (days)', $w['construction'] ?? 0],
        ['Documentation (days)', $w['documentation'] ?? 0],
        ['Complete Project (days)', $w['compproj'] ?? 0],
        ['HP Increase', $w['up_hp'] ?? 0],
        ['HP Total', $w['down_hp'] ?? 0],
    ]);

    $barRows = [];
    foreach ($data['barwda'] as $bar) {
        $barRows[] = [
            'vendor' => $bar['contractor'],
            'prep' => $bar['prep'],
            'cons' => $bar['cons'],
            'doc' => $bar['doc'],
            'total' => $bar['total'],
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Vendor Duration',
        [
            'vendor' => 'Vendor',
            'prep' => 'Preparation (days)',
            'cons' => 'Construction (days)',
            'doc' => 'Documentation (days)',
            'total' => 'Total (days)',
        ],
        $barRows
    );
}

function b2s_excel_hasil(Spreadsheet $wb): void
{
    $data = b2s_hasil_data(b2s_hasil_parse_filters());
    $r = $data['ringkas'];

    ekspor_excel_kv($wb, 'Summary', [
        ['Title', 'B2S Pivot Results'],
        ['Period', $data['periode']],
        ['HP Type', $data['hp_label']],
        ['Area', $r['area']],
        ['Cluster', $r['cluster']],
        ['HP', $r['hp']],
    ]);

    foreach ($data['pivots'] as $i => $pivot) {
        $nama = $data['dimensi_opsi'][$pivot['dimensi']] ?? $pivot['dimensi'];
        ekspor_excel_pivot($wb, 'Pivot ' . ($i + 1) . ' ' . $nama, $pivot);
    }

    $detailRows = [];
    foreach ($data['detail']['rows'] as $row) {
        $detailRows[] = [
            'vendor' => $row['contractor_lm'] ?? '',
            'city' => $row['city'] ?? '',
            'cluster_id' => $row['cluster_id'] ?? '',
            'fdt_id' => $row['fdt_id'] ?? '',
            'cluster_name' => $row['cluster_name'] ?? '',
            'spk_status' => $row['status_pmo'] ?? '',
            'progress' => ekspor_excel_persen($row['prct_overall_progress'] ?? null, true),
            'plan_skom' => ekspor_excel_tgl($row['plan_skom'] ?? null),
            'actual_skom' => ekspor_excel_tgl($row['actual_skom'] ?? null),
            'plan_start' => ekspor_excel_tgl($row['plan_start'] ?? null),
            'actual_start' => ekspor_excel_tgl($row['actual_start'] ?? null),
            'plan_finish' => ekspor_excel_tgl($row['plan_finish'] ?? null),
            'actual_finish' => ekspor_excel_tgl($row['actual_finish'] ?? null),
            'plan_ont' => ekspor_excel_tgl($row['plan_ont_checking_date'] ?? null),
            'actual_ont' => ekspor_excel_tgl($row['ont_checking_date'] ?? null),
            'plan_abd' => ekspor_excel_tgl($row['plan_submit_abd'] ?? null),
            'actual_abd' => ekspor_excel_tgl($row['actual_submit_abd'] ?? null),
            'plan_doc' => ekspor_excel_tgl($row['final_plan_submit_ar'] ?? null),
            'actual_doc' => ekspor_excel_tgl($row['actual_completing_doc'] ?? null),
            'week' => $row['week'] ?? '',
            'hp' => (float) ($row['hp_value'] ?? 0),
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Lists of Areas',
        [
            'vendor' => 'Vendor',
            'city' => 'City',
            'cluster_id' => 'Cluster ID',
            'fdt_id' => 'FDT ID',
            'cluster_name' => 'Cluster Name',
            'spk_status' => 'SPK Status',
            'progress' => 'Progress',
            'plan_skom' => 'Plan SKOM',
            'actual_skom' => 'Actual SKOM',
            'plan_start' => 'Plan Start',
            'actual_start' => 'Actual Start',
            'plan_finish' => 'Plan Finish',
            'actual_finish' => 'Actual Finish',
            'plan_ont' => 'Plan ONT',
            'actual_ont' => 'Actual ONT',
            'plan_abd' => 'Plan Submit ABD',
            'actual_abd' => 'Actual Submit ABD',
            'plan_doc' => 'Plan Completing Doc',
            'actual_doc' => 'Actual Completing Doc',
            'week' => 'Week',
            'hp' => 'HP',
        ],
        $detailRows
    );

    $civilRows = [];
    foreach ($data['civil']['rows'] as $row) {
        $civilRows[] = [
            'vendor' => $row['contractor_lm'] ?? '',
            'cluster_id' => $row['cluster_id'] ?? '',
            'cluster_name' => $row['cluster_name'] ?? '',
            'progress' => ekspor_excel_persen($row['prct_overall_progress'] ?? null, true),
            'lm_pole_plan' => $row['lm_plan_pole_qty'] ?? '',
            'lm_pole_actual' => $row['lm_actual_pole_qty'] ?? '',
            'lm_cable_plan' => $row['lm_plan_cable_qty'] ?? '',
            'lm_cable_actual' => $row['lm_actual_cable_qty'] ?? '',
            'feeder_pole_plan' => $row['feeder_plan_pole_qty'] ?? '',
            'feeder_pole_actual' => $row['feeder_actual_pole_qty'] ?? '',
            'feeder_cable_plan' => $row['feeder_plan_cable_qty'] ?? '',
            'feeder_cable_actual' => $row['feeder_actual_cable_qty'] ?? '',
            'fat_plan' => $row['plan_fat_qty'] ?? '',
            'fat_actual' => $row['actual_fat_qty'] ?? '',
            'fdt_plan' => $row['plan_fdt_qty'] ?? '',
            'fdt_actual' => $row['actual_fdt_qty'] ?? '',
            'lm_boring_plan' => $row['lm_plan_boring'] ?? '',
            'lm_boring_actual' => $row['lm_actual_boring'] ?? '',
            'feeder_boring_plan' => $row['feeder_plan_boring'] ?? '',
            'feeder_boring_actual' => $row['feeder_actual_boring'] ?? '',
            'clamphook_plan' => $row['plan_clamphook'] ?? '',
            'clamphook_actual' => $row['actual_clamphook'] ?? '',
            'closure_plan' => $row['plan_closure_qty'] ?? '',
            'closure_actual' => $row['actual_closure_qty'] ?? '',
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Civil Works',
        [
            'vendor' => 'Vendor',
            'cluster_id' => 'Cluster ID',
            'cluster_name' => 'Cluster Name',
            'progress' => 'Progress',
            'lm_pole_plan' => 'LM Pole Plan',
            'lm_pole_actual' => 'LM Pole Actual',
            'lm_cable_plan' => 'LM Cable Plan',
            'lm_cable_actual' => 'LM Cable Actual',
            'feeder_pole_plan' => 'Feeder Pole Plan',
            'feeder_pole_actual' => 'Feeder Pole Actual',
            'feeder_cable_plan' => 'Feeder Cable Plan',
            'feeder_cable_actual' => 'Feeder Cable Actual',
            'fat_plan' => 'FAT Plan',
            'fat_actual' => 'FAT Actual',
            'fdt_plan' => 'FDT Plan',
            'fdt_actual' => 'FDT Actual',
            'lm_boring_plan' => 'LM Boring Plan',
            'lm_boring_actual' => 'LM Boring Actual',
            'feeder_boring_plan' => 'Feeder Boring Plan',
            'feeder_boring_actual' => 'Feeder Boring Actual',
            'clamphook_plan' => 'Clamphook Plan',
            'clamphook_actual' => 'Clamphook Actual',
            'closure_plan' => 'Closure Plan',
            'closure_actual' => 'Closure Actual',
        ],
        $civilRows
    );
}

function b2s_excel_kpi(Spreadsheet $wb): void
{
    $filters = b2s_kpi_detail_parse();
    $data = b2s_kpi_detail_data($filters);

    ekspor_excel_kv($wb, 'Info KPI', [
        ['Title', $data['judul']],
        ['Type', strtoupper($data['tipe'])],
        ['Source', $data['sumber']],
        ['Unit', $data['satuan']],
        ['Year', $data['tahun']],
        ['Grand Total', $data['grand']],
        ['Success Rate (%)', ekspor_excel_persen($data['grand_sukses'])],
    ]);

    $headers = ['label' => 'Milestones'];
    foreach ($data['kolom'] as $bulan) {
        $headers[$bulan] = $bulan;
    }
    $headers['__total'] = 'Total';

    $rows = [];
    foreach ($data['baris'] as $row) {
        $baris = ['label' => $row['label']];
        foreach ($data['kolom'] as $bulan) {
            $baris[$bulan] = $row['nilai'][$bulan] ?? 0;
        }
        $baris['__total'] = $row['total'] ?? 0;
        $rows[] = $baris;
    }

    $total = ['label' => 'TOTAL'];
    foreach ($data['kolom'] as $bulan) {
        $total[$bulan] = $data['total'][$bulan] ?? 0;
    }
    $total['__total'] = $data['grand'] ?? 0;
    $rows[] = $total;

    $sukses = ['label' => 'SUCCESS RATE (%)'];
    foreach ($data['kolom'] as $bulan) {
        $sukses[$bulan] = ekspor_excel_persen($data['sukses'][$bulan] ?? null);
    }
    $sukses['__total'] = ekspor_excel_persen($data['grand_sukses'] ?? null);
    $rows[] = $sukses;

    ekspor_excel_sheet($wb, 'Milestones x Month', $headers, $rows, ['warna' => '274060']);
}

function b2s_excel_wda(Spreadsheet $wb): void
{
    $data = b2s_wda_detail_data(b2s_wda_detail_parse());
    $r = $data['ringkas'];
    $t = $data['total'];

    ekspor_excel_kv($wb, 'Summary', [
        ['Title', 'Work Duration Analysis B2S'],
        ['Period', $data['periode']],
        ['HP Type', $data['hp_label']],
        ['Total Area', $t['area']],
        ['Total HP', $t['hp']],
        ['Preparation (days)', $r['preparation']],
        ['Construction (days)', $r['construction']],
        ['Documentation (days)', $r['documentation']],
        ['Complete Project (days)', $r['compproj']],
        ['HP Increase', $r['up_hp']],
        ['HP Total', $r['down_hp']],
    ]);

    $barRows = [];
    foreach ($data['bar'] as $bar) {
        $barRows[] = [
            'vendor' => $bar['contractor'],
            'prep' => $bar['prep'],
            'cons' => $bar['cons'],
            'doc' => $bar['doc'],
            'total' => $bar['total'],
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Vendor Duration',
        [
            'vendor' => 'Vendor',
            'prep' => 'Preparation (days)',
            'cons' => 'Construction (days)',
            'doc' => 'Documentation (days)',
            'total' => 'Total (days)',
        ],
        $barRows
    );

    $detailRows = [];
    foreach ($data['detail'] as $row) {
        $detailRows[] = [
            'vendor' => $row['contractor_lm'] ?? '',
            'city' => $row['city'] ?? '',
            'cluster_id' => $row['cluster_id'] ?? '',
            'fdt_id' => $row['fdt_id'] ?? '',
            'cluster_name' => $row['cluster_name'] ?? '',
            'actual_skom' => ekspor_excel_tgl($row['actual_skom'] ?? null),
            'actual_start' => ekspor_excel_tgl($row['act_start_min'] ?? null),
            'prep' => $row['duration_preparation_to_start'] ?? '',
            'actual_finish' => ekspor_excel_tgl($row['act_finish_max'] ?? null),
            'cons' => $row['duration_to_cons_done'] ?? '',
            'memo_date' => ekspor_excel_tgl($row['memo_date'] ?? null),
            'doc' => $row['duration_cons_done_to_submission'] ?? '',
            'complete_project' => ekspor_excel_tgl($row['completing_project_date'] ?? null),
            'comp' => $row['memo_date__to_complete_project'] ?? '',
            'hp' => (float) ($row['hp'] ?? 0),
        ];
    }
    $detailRows[] = [
        'vendor' => 'TOTAL',
        'prep' => $t['prep'],
        'cons' => $t['cons'],
        'doc' => $t['doc'],
        'comp' => $t['comp'],
        'hp' => $t['hp'],
    ];
    ekspor_excel_sheet(
        $wb,
        'Lists of Areas',
        [
            'vendor' => 'Contractor LM',
            'city' => 'City',
            'cluster_id' => 'Cluster ID',
            'fdt_id' => 'FDT ID',
            'cluster_name' => 'Cluster Name',
            'actual_skom' => 'Actual SKOM',
            'actual_start' => 'Actual Start',
            'prep' => 'Duration Preparation',
            'actual_finish' => 'Actual Finish',
            'cons' => 'Duration Construction',
            'memo_date' => 'Memo Date',
            'doc' => 'Duration Documentation',
            'complete_project' => 'Complete Project',
            'comp' => 'Duration Complete Project',
            'hp' => 'HP Total',
        ],
        $detailRows
    );
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['error' => 'Method not allowed'], 405);
}

$type = (string) ($_GET['type'] ?? '');
if (!in_array($type, ['summary', 'hasil', 'kpi', 'wda'], true)) {
    json_response(['error' => 'Unknown export type'], 400);
}

try {
    $wb = new Spreadsheet();
    $wb->getProperties()->setCreator('Pulse')->setTitle('Export B2S ' . $type);
    ekspor_excel_filter($wb, $_GET);

    if ($type === 'summary') {
        b2s_excel_summary($wb);
    } elseif ($type === 'hasil') {
        b2s_excel_hasil($wb);
    } elseif ($type === 'kpi') {
        b2s_excel_kpi($wb);
    } else {
        b2s_excel_wda($wb);
    }

    ekspor_excel_kirim($wb, 'b2s-' . $type . '-' . date('Ymd_His') . '.xlsx');
} catch (Throwable $e) {
    error_log('Export B2S: ' . $e->getMessage());
    json_response(['error' => 'B2S Excel export failed'], 500);
}
