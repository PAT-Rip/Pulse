<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;

require_once ROOT . '/api/excel_export.php';
require_once ROOT . '/api/RBL/hasil_queries_RBL_api.php';
require_once ROOT . '/api/RBL/kpi_detail_queries_RBL_api.php';
require_once ROOT . '/api/RBL/wda_detail_queries_RBL_api.php';

function rbl_excel_summary(Spreadsheet $wb): void
{
    $filters = rbl_parse_filters();
    [$tahun, $bulan] = rbl_chart_filters($filters);
    $data = rbl_summary_data($filters, $tahun, $bulan);
    $r = $data['ringkasan'];

    $ringkasan = [
        ['Title', 'Rebuild Summary'],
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
    ekspor_excel_kv($wb, 'Summary', $ringkasan, '2D6A5F');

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
        $chartRows,
        ['warna' => '2D6A5F']
    );

    foreach ([
        'pivot_tipe' => 'Pivot Area Type',
        'pivot_kota' => 'Pivot City',
    ] as $kunci => $nama) {
        if (isset($data[$kunci])) {
            ekspor_excel_pivot($wb, $nama, $data[$kunci], '2D6A5F');
        }
    }

    ekspor_excel_sheet(
        $wb,
        'KPI',
        ['kunci' => 'Description', 'lm' => 'Lastmile', 'fd' => 'Feeder'],
        [
            ['kunci' => 'KPI LV1 (%)', 'lm' => $data['kpi_lm']['kpi_1'] ?? 0, 'fd' => $data['kpi_fd']['kpi_1'] ?? 0],
            ['kunci' => 'KPI LV2 (%)', 'lm' => $data['kpi_lm']['kpi_2'] ?? 0, 'fd' => $data['kpi_fd']['kpi_2'] ?? 0],
            ['kunci' => 'KPI BAUT (%)', 'lm' => $data['kpi_lm']['kpi_3'] ?? 0, 'fd' => $data['kpi_fd']['kpi_3'] ?? 0],
            ['kunci' => 'LV1 Done', 'lm' => $data['kpi_lm']['done_hp'] ?? 0, 'fd' => $data['kpi_fd']['done_hp'] ?? 0],
            ['kunci' => 'LV1 Total', 'lm' => $data['kpi_lm']['total_hp'] ?? 0, 'fd' => $data['kpi_fd']['total_hp'] ?? 0],
            ['kunci' => 'LV2 Done', 'lm' => $data['kpi_lm']['done_lv2_hp'] ?? 0, 'fd' => $data['kpi_fd']['done_lv2_hp'] ?? 0],
            ['kunci' => 'LV2 Total', 'lm' => $data['kpi_lm']['total_lv2_hp'] ?? 0, 'fd' => $data['kpi_fd']['total_lv2_hp'] ?? 0],
            ['kunci' => 'BAUT Done', 'lm' => $data['kpi_lm']['done_baut_hp'] ?? 0, 'fd' => $data['kpi_fd']['done_baut_hp'] ?? 0],
            ['kunci' => 'BAUT Total', 'lm' => $data['kpi_lm']['total_baut_hp'] ?? 0, 'fd' => $data['kpi_fd']['total_baut_hp'] ?? 0],
        ],
        ['warna' => '2D6A5F']
    );

    $closing = $data['closing'];
    ekspor_excel_kv($wb, 'Closing', [
        ['Total Activity', $closing['total_activity'] ?? 0],
        ['Total Project', $closing['total_project'] ?? 0],
        ['Pct Big (%)', $closing['pct_big'] ?? 0],
    ], '2D6A5F');

    $w = $data['wda'];
    ekspor_excel_kv($wb, 'WDA Summary', [
        ['Preparation (days)', $w['preparation'] ?? 0],
        ['Construction (days)', $w['construction'] ?? 0],
        ['Documentation (days)', $w['documentation'] ?? 0],
        ['Complete Project (days)', $w['compproj'] ?? 0],
        ['HP Increase', $w['up_hp'] ?? 0],
        ['HP Total', $w['down_hp'] ?? 0],
    ], '2D6A5F');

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
        $barRows,
        ['warna' => '2D6A5F']
    );
}

function rbl_excel_hasil(Spreadsheet $wb): void
{
    $data = rbl_hasil_data(rbl_hasil_parse_filters());
    $r = $data['ringkas'];

    ekspor_excel_kv($wb, 'Summary', [
        ['Title', 'Rebuild Pivot Results'],
        ['Period', $data['periode']],
        ['HP Type', $data['hp_label']],
        ['Area', $r['area']],
        ['Cluster', $r['cluster']],
        ['HP', $r['hp']],
    ], '2D6A5F');

    foreach ($data['pivots'] as $i => $pivot) {
        $nama = $data['dimensi_opsi'][$pivot['dimensi']] ?? $pivot['dimensi'];
        ekspor_excel_pivot($wb, 'Pivot ' . ($i + 1) . ' ' . $nama, $pivot, '2D6A5F');
    }

    $detailRows = [];
    foreach ($data['detail']['rows'] as $row) {
        $detailRows[] = [
            'vendor' => $row['contractor_activation'] ?? '',
            'city' => $row['city'] ?? '',
            'cluster_id' => $row['cluster_id'] ?? '',
            'fdt_id' => $row['fdt_id'] ?? '',
            'cluster_name' => $row['cluster_name'] ?? '',
            'sub_status' => $row['sub_status'] ?? '',
            'area_type' => $row['flagging_project_type'] ?? '',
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
            'area' => 1,
            'hp' => (float) ($row['hp_value'] ?? 0),
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Lists of Areas',
        [
            'vendor' => 'Vendor Activation',
            'city' => 'City',
            'cluster_id' => 'Cluster ID',
            'fdt_id' => 'FDT ID',
            'cluster_name' => 'Cluster Name',
            'sub_status' => 'Sub Status',
            'area_type' => 'Flagging Project Type',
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
            'area' => 'Area',
            'hp' => 'HP',
        ],
        $detailRows,
        ['warna' => '2D6A5F']
    );

    $civilRows = [];
    foreach ($data['civil']['rows'] as $row) {
        $civilRows[] = [
            'vendor' => $row['contractor_activation'] ?? '',
            'cluster_id' => $row['cluster_id'] ?? '',
            'cluster_name' => $row['cluster_name'] ?? '',
            'actual_start' => ekspor_excel_tgl($row['act_start_min'] ?? null),
            'progress' => ekspor_excel_persen($row['prct_overall_progress'] ?? null, true),
            'closure_plan' => $row['plan_closure_qty'] ?? '',
            'closure_actual' => $row['actual_closure_qty'] ?? '',
            'lm_boring_plan' => $row['plan_boring_lm'] ?? '',
            'lm_boring_actual' => $row['actual_boring_lm'] ?? '',
            'lm_pole_plan' => $row['lm_plan_pole_qty'] ?? '',
            'lm_pole_actual' => $row['lm_actual_pole_qty'] ?? '',
            'lm_cable_plan' => $row['lm_plan_cable_qty'] ?? '',
            'lm_cable_actual' => $row['lm_actual_cable_qty'] ?? '',
            'feeder_boring_plan' => $row['plan_boring_feeder'] ?? '',
            'feeder_boring_actual' => $row['actual_boring_feeder'] ?? '',
            'feeder_pole_plan' => $row['feeder_plan_pole_qty'] ?? '',
            'feeder_pole_actual' => $row['feeder_actual_pole_qty'] ?? '',
            'feeder_cable_plan' => $row['feeder_plan_cable_qty'] ?? '',
            'feeder_cable_actual' => $row['feeder_actual_cable_qty'] ?? '',
            'fat_plan' => $row['plan_fat_qty'] ?? '',
            'fat_actual' => $row['actual_fat_qty'] ?? '',
            'fdt_plan' => $row['plan_fdt_qty'] ?? '',
            'fdt_actual' => $row['actual_fdt_qty'] ?? '',
        ];
    }
    ekspor_excel_sheet(
        $wb,
        'Civil Works',
        [
            'vendor' => 'Contractor Activation',
            'cluster_id' => 'Cluster ID',
            'cluster_name' => 'Cluster Name',
            'actual_start' => 'Actual Start',
            'progress' => 'Overall Progress',
            'closure_plan' => 'Plan Closure',
            'closure_actual' => 'Actual Closure',
            'lm_boring_plan' => 'LM Plan Boring',
            'lm_boring_actual' => 'LM Actual Boring',
            'lm_pole_plan' => 'LM Plan Pole',
            'lm_pole_actual' => 'LM Actual Pole',
            'lm_cable_plan' => 'LM Plan Cable',
            'lm_cable_actual' => 'LM Actual Cable',
            'feeder_boring_plan' => 'Feeder Plan Boring',
            'feeder_boring_actual' => 'Feeder Actual Boring',
            'feeder_pole_plan' => 'Feeder Plan Pole',
            'feeder_pole_actual' => 'Feeder Actual Pole',
            'feeder_cable_plan' => 'Feeder Plan Cable',
            'feeder_cable_actual' => 'Feeder Actual Cable',
            'fat_plan' => 'Plan FAT',
            'fat_actual' => 'Actual FAT',
            'fdt_plan' => 'Plan FDT',
            'fdt_actual' => 'Actual FDT',
        ],
        $civilRows,
        ['warna' => '2D6A5F']
    );
}

function rbl_excel_kpi(Spreadsheet $wb): void
{
    $filters = rbl_kpi_detail_parse();
    $data = rbl_kpi_detail_data($filters);

    ekspor_excel_kv($wb, 'Info KPI', [
        ['Title', $data['judul']],
        ['Type', strtoupper($data['tipe'])],
        ['Source', $data['sumber']],
        ['Side', strtoupper($data['source'])],
        ['Unit', $data['satuan']],
        ['Year', $data['tahun']],
        ['Grand Total', $data['grand']],
        ['Success Rate (%)', ekspor_excel_persen($data['grand_sukses'])],
    ], '2D6A5F');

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

    ekspor_excel_sheet($wb, 'Milestones x Month', $headers, $rows, ['warna' => '2D6A5F']);
}

function rbl_excel_wda(Spreadsheet $wb): void
{
    $data = rbl_wda_detail_data(rbl_wda_detail_parse());
    $r = $data['ringkas'];
    $t = $data['total'];

    ekspor_excel_kv($wb, 'Summary', [
        ['Title', 'Work Duration Analysis Rebuild'],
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
    ], '2D6A5F');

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
        $barRows,
        ['warna' => '2D6A5F']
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
            'comp' => $row['duration_memo_to_complete'] ?? '',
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
            'comp' => 'Duration Complete Project',
            'hp' => 'HP Total',
        ],
        $detailRows,
        ['warna' => '2D6A5F']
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
    $wb->getProperties()->setCreator('Pulse')->setTitle('Export Rebuild ' . $type);
    ekspor_excel_filter($wb, $_GET);

    if ($type === 'summary') {
        rbl_excel_summary($wb);
    } elseif ($type === 'hasil') {
        rbl_excel_hasil($wb);
    } elseif ($type === 'kpi') {
        rbl_excel_kpi($wb);
    } else {
        rbl_excel_wda($wb);
    }

    ekspor_excel_kirim($wb, 'rbl-' . $type . '-' . date('Ymd_His') . '.xlsx');
} catch (Throwable $e) {
    error_log('Export RBL: ' . $e->getMessage());
    json_response(['error' => 'Rebuild Excel export failed'], 500);
}
