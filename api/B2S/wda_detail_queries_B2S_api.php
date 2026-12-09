<?php
declare(strict_types=1);

// Query halaman detail Work Duration Analysis B2S.
// Mengikuti legacy pages/b2s/detail_wda.php: bar per kontraktor + Lists of Areas.

require_once ROOT . '/api/B2S/queries_B2S_api.php';
require_once ROOT . '/api/B2S/summary_queries_B2S_api.php';

function b2s_wda_detail_parse(): array
{
    return b2s_parse_filters();
}

function b2s_wda_detail_data(array $filters): array
{
    $hp = b2s_hp_kolom($filters);

    $params = [];
    $where  = b2s_build_where($filters, $params);
    $where .= " AND general_status_lm_feeder = '01.a. Construction Done (Doc Completed)'";

    // Bar per kontraktor.
    $sqlBar = 'SELECT contractor_lm,
                      CEILING(AVG(CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END)) AS avg_prep,
                      CEILING(AVG(CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END)) AS avg_cons,
                      CEILING(AVG(CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END)) AS avg_doc
               FROM master_isp
               WHERE ' . $where . "
                 AND contractor_lm IS NOT NULL
                 AND contractor_lm <> ''
               GROUP BY contractor_lm
               ORDER BY contractor_lm";

    $st = db()->prepare($sqlBar);
    $st->execute($params);

    $bar = [];
    foreach ($st->fetchAll() as $row) {
        $prep  = (int) ($row['avg_prep'] ?? 0);
        $cons  = (int) ($row['avg_cons'] ?? 0);
        $doc   = (int) ($row['avg_doc'] ?? 0);
        $total = $prep + $cons + $doc;

        $bar[] = [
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

    // Lists of Areas.
    $sqlDetail = 'SELECT contractor_lm, city, cluster_id, fdt_id, cluster_name,
                         actual_skom, act_start_min,
                         CASE WHEN duration_preparation_to_start < 0 THEN 1 ELSE duration_preparation_to_start END AS duration_preparation_to_start,
                         act_finish_max,
                         CASE WHEN duration_to_cons_done < 0 THEN 1 ELSE duration_to_cons_done END AS duration_to_cons_done,
                         memo_date,
                         CASE WHEN duration_cons_done_to_submission < 0 THEN 1 ELSE duration_cons_done_to_submission END AS duration_cons_done_to_submission,
                         completing_project_date, memo_date__to_complete_project,
                         ' . $hp . ' AS hp
                  FROM master_isp
                  WHERE ' . $where . '
                  ORDER BY contractor_lm, city, fdt_id
                  LIMIT 2001';

    $st = db()->prepare($sqlDetail);
    $st->execute($params);

    $detail = $st->fetchAll();
    $terpotong = count($detail) > 2000;
    if ($terpotong) {
        $detail = array_slice($detail, 0, 2000);
    }

    $totalArea = 0;
    $totalHp   = 0.0;
    $sum = ['prep' => 0.0, 'cons' => 0.0, 'doc' => 0.0, 'comp' => 0.0];
    $cnt = ['prep' => 0, 'cons' => 0, 'doc' => 0, 'comp' => 0];

    foreach ($detail as $row) {
        $totalArea++;
        $totalHp += (float) ($row['hp'] ?? 0);

        foreach ([
            'prep' => 'duration_preparation_to_start',
            'cons' => 'duration_to_cons_done',
            'doc'  => 'duration_cons_done_to_submission',
            'comp' => 'memo_date__to_complete_project',
        ] as $kunci => $kolom) {
            if ($row[$kolom] === null || $row[$kolom] === '') {
                continue;
            }
            $sum[$kunci] += (float) $row[$kolom];
            $cnt[$kunci]++;
        }
    }

    $rata = function (string $kunci) use ($sum, $cnt): int {
        return $cnt[$kunci] > 0 ? (int) ceil($sum[$kunci] / $cnt[$kunci]) : 0;
    };

    return [
        'ringkas'   => b2s_wda_data($filters),
        'bar'       => $bar,
        'detail'    => $detail,
        'terpotong' => $terpotong,
        'total'     => [
            'area' => $totalArea,
            'hp'   => $totalHp,
            'prep' => $rata('prep'),
            'cons' => $rata('cons'),
            'doc'  => $rata('doc'),
            'comp' => $rata('comp'),
        ],
        'periode'   => b2s_periode_label($filters),
        'hp_label'  => b2s_hp_label($filters),
        'filter'    => $filters,
    ];
}
