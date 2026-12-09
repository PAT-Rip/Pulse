<?php
declare(strict_types=1);

// Data anomali untuk lonceng notifikasi Rebuild.
// Dimuat saat lonceng pertama kali dibuka agar halaman Summary tidak
// menanggung tiga query UNION yang berat.

function rbl_anomali_ambil(string $sql): array
{
    try {
        return db()->query($sql)->fetchAll();
    } catch (Throwable $e) {
        error_log('rbl_anomali: ' . $e->getMessage());
        return [];
    }
}

function rbl_anomali_data(): array
{
    $sqlOverlap = <<<'SQL'
SELECT * FROM (
    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction AS profile_construction_raw,
        DATE_FORMAT(m.profile_construction, '%b-%y') AS profile_construction,
        m.contractor_activation, 'OVERLAP' AS anomaly_type, 'A08' AS anomaly_code,
        'Final Plan Start LM' AS left_label, DATE_FORMAT(m.final_plan_start_lm, '%Y-%m-%d') AS left_value,
        'Final Plan Finish LM' AS right_label, DATE_FORMAT(m.final_plan_finish_lm, '%Y-%m-%d') AS right_value,
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_lm IS NOT NULL AND m.final_plan_finish_lm IS NOT NULL AND m.final_plan_start_lm > m.final_plan_finish_lm

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A09',
        'Final Plan Start Feeder', DATE_FORMAT(m.final_plan_start_feeder, '%Y-%m-%d'),
        'Final Plan Finish Feeder', DATE_FORMAT(m.final_plan_finish_feeder, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_feeder IS NOT NULL AND m.final_plan_finish_feeder IS NOT NULL AND m.final_plan_start_feeder > m.final_plan_finish_feeder

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A10',
        'Final Plan Start LM', DATE_FORMAT(m.final_plan_start_lm, '%Y-%m-%d'),
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_lm IS NOT NULL AND m.plan_ont_checking_date IS NOT NULL AND m.final_plan_start_lm > m.plan_ont_checking_date

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A11',
        'Final Plan Start Feeder', DATE_FORMAT(m.final_plan_start_feeder, '%Y-%m-%d'),
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_feeder IS NOT NULL AND m.plan_ont_checking_date IS NOT NULL AND m.final_plan_start_feeder > m.plan_ont_checking_date

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A23',
        'Final Plan Start LM', DATE_FORMAT(m.final_plan_start_lm, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_lm IS NOT NULL
      AND (
          (m.final_plan_submit_ar IS NOT NULL AND m.final_plan_start_lm > m.final_plan_submit_ar)
          OR m.final_plan_submit_ar IS NULL
      )

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A24',
        'Final Plan Start Feeder', DATE_FORMAT(m.final_plan_start_feeder, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_start_feeder IS NOT NULL AND m.final_plan_submit_ar IS NOT NULL AND m.final_plan_start_feeder > m.final_plan_submit_ar

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A14',
        'Final Plan Finish LM', DATE_FORMAT(m.final_plan_finish_lm, '%Y-%m-%d'),
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_finish_lm IS NOT NULL AND m.plan_ont_checking_date IS NOT NULL AND m.final_plan_finish_lm > m.plan_ont_checking_date

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A15',
        'Final Plan Finish Feeder', DATE_FORMAT(m.final_plan_finish_feeder, '%Y-%m-%d'),
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_finish_feeder IS NOT NULL AND m.plan_ont_checking_date IS NOT NULL AND m.final_plan_finish_feeder > m.plan_ont_checking_date

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A18',
        'Final Plan Finish LM', DATE_FORMAT(m.final_plan_finish_lm, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_finish_lm IS NOT NULL AND m.final_plan_submit_ar IS NOT NULL AND m.final_plan_finish_lm > m.final_plan_submit_ar

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A19',
        'Final Plan Finish Feeder', DATE_FORMAT(m.final_plan_finish_feeder, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.final_plan_finish_feeder IS NOT NULL AND m.final_plan_submit_ar IS NOT NULL AND m.final_plan_finish_feeder > m.final_plan_submit_ar

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A21',
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.plan_ont_checking_date IS NOT NULL AND m.final_plan_submit_ar IS NOT NULL AND m.plan_ont_checking_date > m.final_plan_submit_ar

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A22',
        'Plan Submit ABD', DATE_FORMAT(m.plan_submit_abd, '%Y-%m-%d'),
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE m.plan_submit_abd IS NOT NULL AND m.final_plan_submit_ar IS NOT NULL AND m.plan_submit_abd > m.final_plan_submit_ar

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A25',
        'Actual Completing Doc', DATE_FORMAT(m.actual_completing_doc, '%Y-%m-%d'),
        'Actual Submit ABD', DATE_FORMAT(m.actual_submit_abd, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE
        m.actual_completing_doc IS NOT NULL
        AND (
            m.actual_submit_abd IS NULL
            OR m.actual_completing_doc < m.actual_submit_abd
        )
        AND DATE_FORMAT(m.profile_construction, '%b-%y') NOT LIKE '%25'

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERLAP', 'A26',
        'Actual Completing Doc', DATE_FORMAT(m.actual_completing_doc, '%Y-%m-%d'),
        'ONT Checking Date', DATE_FORMAT(m.ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder, m.project_type
    FROM master_rbl m
    WHERE
        m.actual_completing_doc IS NOT NULL
        AND (
            m.ont_checking_date IS NULL
            OR m.actual_completing_doc < m.ont_checking_date
        )
        AND DATE_FORMAT(m.profile_construction, '%b-%y') NOT LIKE '%25'

) overlap_all

WHERE
    flagging_project_type IN ('Rebuild Regular','Rebuild CQT','Rebuild (Reg & LD)','Rebuild QODN', 'Rebuild MFD', 'QODN - HW','Add Splitter','UG')
    AND profile_construction_raw >= '2025-08-01'
    AND profile_construction_raw < LAST_DAY(CURDATE()) + INTERVAL 1 DAY
    AND general_status_lm_feeder NOT IN (
        '06.a. Re-Permit (Commcase)',
        '06.d. Re-Permit (Permit PU)',
        '06.b. Re-Permit (High Compensation)',
        '06.e. Re-Permit (Permit Process)',
        '05.b. NY SKOM',
        '07. Drop'
    )
    AND project_type NOT IN ('UG')

ORDER BY profile_construction_raw DESC
LIMIT 200
SQL;

    $sqlProgress = <<<'SQL'
SELECT * FROM (
    SELECT
        m.cluster_id,
        m.cluster_name,
        m.profile_construction AS profile_construction_raw,
        DATE_FORMAT(m.profile_construction, '%b-%y') AS profile_construction,
        m.contractor_activation,
        'PROGRESS' AS anomaly_type,
        'PX01' AS anomaly_code,
        m.general_status_lm_feeder AS status_label,
        CONCAT(CAST(m.prct_overall_progress * 100 AS UNSIGNED), '%') AS overall_progress,

        CASE

            WHEN m.memo_date IS NOT NULL
                 AND (
                     m.lm_actual_start IS NULL OR
                     m.lm_actual_finish IS NULL OR
                     m.feeder_actual_start IS NULL OR
                     m.feeder_actual_finish IS NULL
                 )
            THEN CONCAT(
                'Memo Date: ', DATE_FORMAT(m.memo_date, '%Y-%m-%d'), ' (',
                TRIM(BOTH ', ' FROM CONCAT_WS(', ',
                    IF(m.lm_actual_start IS NULL, 'LM Actual Start IS NULL', NULL),
                    IF(m.lm_actual_finish IS NULL, 'LM Actual Finish IS NULL', NULL),
                    IF(m.feeder_actual_start IS NULL, 'Feeder Actual Start IS NULL', NULL),
                    IF(m.feeder_actual_finish IS NULL, 'Feeder Actual Finish IS NULL', NULL)
                )),
                ')'
            )

            WHEN m.general_status_lm_feeder IN (
                '01.a. Construction Done (Doc Completed)',
                '01.b. Construction Done (Doc NY Completed)',
                '02. Documents Preparation',
                '03. Civil Works Done'
            )
            THEN CONCAT(
                'Verify Column (',
                TRIM(BOTH ', ' FROM CONCAT_WS(', ',
                    IF(m.prct_progress_pole_feeder < 1, '% Pole Feeder', NULL),
                    IF(m.prct_progress_cable_feeder < 1, '% Cable Feeder', NULL),
                    IF(m.prct_progress_fdt < 1, '% FDT', NULL),
                    IF(m.prct_progress_pole_lm < 1, '% Pole LM', NULL),
                    IF(m.prct_progress_cable_lm < 1, '% Cable LM', NULL),
                    IF(m.prct_progress_fat < 1, '% FAT', NULL),
                    IF(m.prct_total_boring < 1, '% Boring', NULL),
                    IF(m.prct_total_progress_closure < 1, '% Splicing to OLT', NULL),
                    IF(m.general_status_lm_feeder = '01.a. Construction Done (Doc Completed)' AND m.plan_submit_abd IS NULL, 'Plan Submit ABD', NULL)
                )),
                ')'
            )

            WHEN m.general_status_lm_feeder IN (
                '04.a. On Progress (ABD Submitted)',
                '04.b. On Progress (ABD NY Submit)'
            )
            THEN CONCAT(
                'Verify ',
                TRIM(BOTH ' and ' FROM CONCAT_WS(' and ',
                    IF(m.feeder_actual_finish IS NULL, 'Feeder Actual Finish', NULL),
                    IF(m.lm_actual_finish IS NULL, 'LM Actual Finish', NULL),
                    IF(m.ont_checking_date IS NOT NULL, 'ONT Checking Date', NULL)
                ))
            )

            WHEN m.general_status_lm_feeder = '05.a. SKOM Done'
            THEN CONCAT(
                'Verify ',
                TRIM(BOTH ' and ' FROM CONCAT_WS(' and ',
                    IF(m.final_plan_start_feeder IS NULL, 'Final Plan Start Feeder', NULL),
                    IF(m.final_plan_start_lm IS NULL, 'Final Plan Start LM', NULL)
                ))
            )

        END AS detail_type

    FROM master_rbl m
    WHERE
        m.flagging_project_type IN ('Rebuild Regular','Rebuild CQT','Rebuild (Reg & LD)', 'Rebuild QODN','Rebuild MFD', 'QODN - HW','Add Splitter','UG')
        AND m.profile_construction >= '2025-08-01'
        AND m.profile_construction < LAST_DAY(CURDATE()) + INTERVAL 1 DAY
        AND m.general_status_lm_feeder NOT IN (
            '06.a. Re-Permit (Commcase)',
            '06.d. Re-Permit (Permit PU)',
            '05.b. NY SKOM',
            '07. Drop'
        )
        AND (
            (
                (
                    (m.general_status_lm_feeder = '01.a. Construction Done (Doc Completed)' AND m.prct_overall_progress < 1.00)
                    OR (m.general_status_lm_feeder = '02. Documents Preparation' AND m.prct_overall_progress < 0.85)
                    OR (m.general_status_lm_feeder = '03. Civil Works Done' AND m.prct_overall_progress < 0.85)
                )
                AND (
                    m.prct_progress_pole_feeder < 1 OR
                    m.prct_progress_cable_feeder < 1 OR
                    m.prct_progress_fdt < 1 OR
                    m.prct_progress_pole_lm < 1 OR
                    m.prct_progress_cable_lm < 1 OR
                    m.prct_progress_fat < 1 OR
                    m.prct_total_boring < 1 OR
                    m.prct_total_progress_closure < 1
                )
            )
            OR
            (
                m.general_status_lm_feeder IN ('04.a. On Progress (ABD Submitted)','04.b. On Progress (ABD NY Submit)')
                AND (
                    m.prct_overall_progress > 0.85
                    OR m.prct_overall_progress < 0.01
                    OR m.ont_checking_date IS NOT NULL
                )
            )
            OR
            (
                m.general_status_lm_feeder = '05.a. SKOM Done'
                AND (m.final_plan_start_feeder IS NULL OR m.final_plan_start_lm IS NULL)
            )
            OR
            (
                m.general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'
                AND m.plan_submit_abd IS NULL
            )
            OR
            (
                m.memo_date IS NOT NULL
                AND (
                    m.lm_actual_start IS NULL OR
                    m.lm_actual_finish IS NULL OR
                    m.feeder_actual_start IS NULL OR
                    m.feeder_actual_finish IS NULL
                )
            )
        )
) prog
WHERE detail_type IS NOT NULL
ORDER BY profile_construction_raw DESC
LIMIT 100
SQL;

    $sqlOverdue = <<<'SQL'
SELECT * FROM (

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction AS profile_construction_raw,
        DATE_FORMAT(m.profile_construction, '%b-%y') AS profile_construction,
        m.contractor_activation, 'OVERDUE' AS anomaly_type,
        'O01' AS anomaly_code,
        'Final Plan Finish Feeder' AS plan_label,
        DATE_FORMAT(m.final_plan_finish_feeder, '%Y-%m-%d') AS plan_date,
        'Feeder Actual Finish' AS actual_label,
        DATE_FORMAT(m.feeder_actual_finish, '%Y-%m-%d') AS actual_date,
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.final_plan_finish_feeder IS NOT NULL AND m.final_plan_finish_feeder < CURDATE() AND m.feeder_actual_finish IS NULL

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O02',
        'Final Plan Finish LM', DATE_FORMAT(m.final_plan_finish_lm, '%Y-%m-%d'),
        'LM Actual Finish', DATE_FORMAT(m.lm_actual_finish, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.final_plan_finish_lm IS NOT NULL AND m.final_plan_finish_lm < CURDATE() AND m.lm_actual_finish IS NULL

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O03',
        'Final Plan Start Feeder', DATE_FORMAT(m.final_plan_start_feeder, '%Y-%m-%d'),
        'Feeder Actual Start', DATE_FORMAT(m.feeder_actual_start, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.final_plan_start_feeder IS NOT NULL AND m.final_plan_start_feeder < CURDATE() AND m.feeder_actual_start IS NULL

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O04',
        'Final Plan Start LM', DATE_FORMAT(m.final_plan_start_lm, '%Y-%m-%d'),
        'LM Actual Start', DATE_FORMAT(m.lm_actual_start, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.final_plan_start_lm IS NOT NULL AND m.final_plan_start_lm < CURDATE() AND m.lm_actual_start IS NULL

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O05',
        'Final Plan Submit AR', DATE_FORMAT(m.final_plan_submit_ar, '%Y-%m-%d'),
        'Actual Completing Doc', DATE_FORMAT(m.actual_completing_doc, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.final_plan_submit_ar IS NOT NULL AND m.final_plan_submit_ar < CURDATE() AND m.actual_completing_doc IS NULL

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O06',
        'Plan ONT Checking Date', DATE_FORMAT(m.plan_ont_checking_date, '%Y-%m-%d'),
        'ONT Checking Date', DATE_FORMAT(m.ont_checking_date, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.plan_ont_checking_date IS NOT NULL
        AND m.plan_ont_checking_date < CURDATE()
        AND m.ont_checking_date IS NULL
        AND (m.ont_test_status != '02. On Progress ONT Test' OR m.ont_test_status IS NULL)

    UNION ALL

    SELECT m.cluster_id, m.cluster_name,
        m.profile_construction, DATE_FORMAT(m.profile_construction, '%b-%y'),
        m.contractor_activation, 'OVERDUE', 'O07',
        'Plan Submit ABD', DATE_FORMAT(m.plan_submit_abd, '%Y-%m-%d'),
        'Actual Submit ABD', DATE_FORMAT(m.actual_submit_abd, '%Y-%m-%d'),
        m.flagging_project_type, m.general_status_lm_feeder
    FROM master_rbl m
    WHERE m.plan_submit_abd IS NOT NULL AND m.plan_submit_abd < CURDATE() AND m.actual_submit_abd IS NULL

) overdue_all

WHERE
    flagging_project_type IN ('Rebuild Regular','Rebuild CQT','Rebuild (Reg & LD)','Rebuild QODN', 'Rebuild MFD', 'QODN - HW','Add Splitter','UG')
    AND YEAR(profile_construction_raw) = YEAR(CURDATE())
    AND MONTH(profile_construction_raw) = MONTH(CURDATE())
    AND general_status_lm_feeder NOT IN (
        '06.a. Re-Permit (Commcase)',
        '06.d. Re-Permit (Permit PU)',
        '05.b. NY SKOM',
        '07. Drop'
    )

ORDER BY profile_construction_raw DESC
LIMIT 100
SQL;

    $response = [
        'overlap_anomaly'  => rbl_anomali_ambil($sqlOverlap),
        'progress_anomaly' => rbl_anomali_ambil($sqlProgress),
        'overdue_anomaly'  => rbl_anomali_ambil($sqlOverdue),
    ];

    $cluster = [];
    foreach (['overlap_anomaly', 'progress_anomaly', 'overdue_anomaly'] as $key) {
        foreach ($response[$key] as $row) {
            if (!empty($row['cluster_id'])) {
                $cluster[(string) $row['cluster_id']] = true;
            }
        }
    }

    $response['meta'] = ['total_anomali' => count($cluster)];

    return $response;
}
