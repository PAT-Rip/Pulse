<?php
declare(strict_types=1);

// Query khusus halaman detail Decarbonization.
// Data source: master_nosa dengan project_category = Decarbonization.
// Catatan kolom:
//   - status donut pertama dibaca dari from_submit_wo:
//       YES -> WO Created, NO -> NY Create WO

// Status yang tidak dihitung pada donut dan tidak termasuk filter default General status.
// Status ini tidak berubah lagi, sehingga jika ikut dihitung achievement tidak akan 100%.
function dec_status_exclude_donut(): array
{
    return ['08. Drop'];
}

function dec_kolom(): array
{
    return [        
        'vendor'        => 'vendor',
        'region'        => 'region',
        'general_status'=> 'general_status',
        'sub_status'    => 'sub_status',
    ];
}

function dec_teks_keys(): array
{
    return [];
}

function dec_multi_keys(): array
{
    return ['vendor', 'region', 'general_status', 'sub_status'];
}

function dec_parse_filters(): array
{
    $f = [];
    foreach (dec_teks_keys() as $key) {
        $f[$key] = trim((string) ($_GET[$key] ?? ''));
    }
    foreach (dec_multi_keys() as $key) {
        $mentah = $_GET[$key] ?? [];
        if (!is_array($mentah)) {
            $mentah = $mentah !== '' ? [$mentah] : [];
        }
        $f[$key] = array_values(array_unique(array_filter(
            array_map('strval', $mentah),
            fn($v) => $v !== ''
        )));
    }

    // Kunjungan awal tanpa filter apa pun: General status default tidak mencakup 08. Drop.
    // Setelah pengguna memakai filter, halaman mengirim filtered=1 sehingga pilihan pengguna dipakai apa adanya.
    $adaFilter = isset($_GET['filtered']);
    foreach (dec_multi_keys() as $key) {
        if (isset($_GET[$key])) {
            $adaFilter = true;
            break;
        }
    }
    if (!$adaFilter) {
        $f['general_status'] = dec_general_status_default();
    }

    return $f;
}

// Semua general_status kecuali yang dikecualikan. Baris tanpa status ikut lewat nilai __null__
// agar tidak hilang dari tampilan default.
function dec_general_status_default(): array
{
    $kategori     = (string) config('decarbonization')['kategori'];
    $pengecualian = array_map(
        static fn(string $s): string => mb_strtolower(trim($s)),
        dec_status_exclude_donut()
    );

    $st = db()->prepare(
        'SELECT DISTINCT `general_status` AS v FROM master_nosa'
        . ' WHERE project_category = :kategori AND `general_status` IS NOT NULL AND TRIM(`general_status`) <> \'\''
        . ' ORDER BY v LIMIT 100'
    );
    $st->execute(['kategori' => $kategori]);

    $hasil = [];
    while ($row = $st->fetch()) {
        $v = (string) $row['v'];
        if (!in_array(mb_strtolower(trim($v)), $pengecualian, true)) {
            $hasil[] = $v;
        }
    }

    $st = db()->prepare(
        'SELECT COUNT(*) FROM master_nosa'
        . ' WHERE project_category = :kategori AND (`general_status` IS NULL OR TRIM(`general_status`) = \'\')'
    );
    $st->execute(['kategori' => $kategori]);
    if ((int) $st->fetchColumn() > 0) {
        $hasil[] = '__null__';
    }

    return $hasil;
}

function dec_like(string $nilai): string
{
    $nilai = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $nilai);
    return '%' . $nilai . '%';
}

// Semua filter digabung dengan AND. Filter kosong diabaikan.
// $kecuali dipakai saat mengambil opsi agar field itu sendiri tidak ikut membatasi.
function dec_where(array $filters, array &$params, array $kecuali = []): string
{
    $params    = ['kategori' => (string) config('decarbonization')['kategori']];
    $bagian    = ['project_category = :kategori'];
    $kolom     = dec_kolom();
    $i         = 0;

    foreach ($filters as $key => $nilai) {
        if (in_array($key, $kecuali, true)) {
            continue;
        }

        if (in_array($key, dec_teks_keys(), true)) {
            if ($nilai === '') {
                continue;
            }
            $p = 't' . $i++;
            $bagian[] = '`' . $kolom[$key] . '` LIKE :' . $p;
            $params[$p] = dec_like((string) $nilai);
            continue;
        }

        if (!is_array($nilai) || $nilai === []) {
            continue;
        }

        $atau = [];
        foreach ($nilai as $v) {
            if ($v === '__null__') {
                $atau[] = '(`' . $kolom[$key] . '` IS NULL OR TRIM(`' . $kolom[$key] . '`) = \'\')';
                continue;
            }
            $p = 'm' . $i++;
            $atau[] = '`' . $kolom[$key] . '` = :' . $p;
            $params[$p] = (string) $v;
        }
        if ($atau) {
            $bagian[] = '(' . implode(' OR ', $atau) . ')';
        }
    }

    return implode(' AND ', $bagian);
}

/* =========================================================
   OPSI FILTER
   ========================================================= */

function dec_opsi_teks(string $field, string $q, array $filters): array
{
    if (!in_array($field, dec_teks_keys(), true)) {
        return [];
    }

    $params = [];
    $where  = dec_where($filters, $params, [$field]);
    $kolom  = dec_kolom()[$field];

    $sql = 'SELECT DISTINCT `' . $kolom . '` AS v FROM master_nosa WHERE ' . $where
        . ' AND `' . $kolom . '` IS NOT NULL AND TRIM(`' . $kolom . "`) <> ''";
    if ($q !== '') {
        $sql .= ' AND `' . $kolom . '` LIKE :q';
        $params['q'] = dec_like($q);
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

function dec_opsi_multi(array $filters): array
{
    $hasil = [];
    foreach (dec_multi_keys() as $key) {
        $params = [];
        $where  = dec_where($filters, $params, [$key]);
        $kolom  = dec_kolom()[$key];

        $st = db()->prepare(
            'SELECT DISTINCT `' . $kolom . '` AS v FROM master_nosa WHERE ' . $where
            . ' AND `' . $kolom . '` IS NOT NULL AND TRIM(`' . $kolom . "`) <> '' ORDER BY v LIMIT 100"
        );
        $st->execute($params);

        $opsi = [];
        while ($row = $st->fetch()) {
            $v = (string) $row['v'];
            $opsi[] = ['value' => $v, 'label' => $v];
        }

        if ($key === 'general_status') {
            usort($opsi, static function (array $a, array $b): int {
                return dec_status_urutan((string) $a['value'], (string) $b['value']);
            });

            // General status kosong ditampilkan sebagai (No status) agar bisa ikut difilter.
            $paramsNull = [];
            $whereNull  = dec_where($filters, $paramsNull, [$key]);
            $stNull     = db()->prepare(
                'SELECT COUNT(*) FROM master_nosa WHERE ' . $whereNull
                . ' AND (`general_status` IS NULL OR TRIM(`general_status`) = \'\')'
            );
            $stNull->execute($paramsNull);
            if ((int) $stNull->fetchColumn() > 0) {
                $opsi[] = ['value' => '__null__', 'label' => '(No status)'];
            }
        }        

        $hasil[$key] = $opsi;
    }
    return $hasil;
}

/* =========================================================
   DATA DONUT
   ========================================================= */

// Urutan general_status mengikuti angka di awal label (01.a, 02, 03, ...).
// Label tanpa angka (termasuk NY Create WO pada DEC) diletakkan di paling bawah.
function dec_status_urutan(string $a, string $b): int
{
    $awal = static function (string $s): string {
        return preg_match('/^\s*(\d+(?:\.[a-z])?)/i', $s, $m) ? $m[1] : '';
    };

    $ka = $awal($a);
    $kb = $awal($b);

    if ($ka === '' || $kb === '') {
        if ($ka !== $kb) {
            return $ka === '' ? 1 : -1;
        }
        $aNy = strcasecmp(trim($a), 'NY Create WO') === 0;
        $bNy = strcasecmp(trim($b), 'NY Create WO') === 0;
        if ($aNy !== $bNy) {
            return $aNy ? 1 : -1;
        }
        return strnatcasecmp($a, $b);
    }

    $banding = strnatcasecmp($ka, $kb);
    return $banding !== 0 ? $banding : strnatcasecmp($a, $b);
}

function dec_segment(array $baris, array $warna, string $labelKosong = '(No status)'): array
{
    $total = 0.0;
    foreach ($baris as $r) {
        $total += (float) $r['n'];
    }

    $segments = [];
    $i = 0;
    foreach ($baris as $r) {
        $label = (string) $r['label'];
        if ($label === '') {
            $label = $labelKosong;
        }
        $nilai = (float) $r['n'];
        if ($nilai <= 0) {
            continue;
        }
        $segments[] = [
            'label'  => $label,
            'nilai'  => $nilai,
            'persen' => $total > 0 ? round($nilai / $total * 100, 1) : 0.0,
            'warna'  => $warna[$i++ % count($warna)],
        ];
    }
    return ['total' => $total, 'segments' => $segments];
}

/* =========================================================
   PIVOT: general_status × vendor / region
   ========================================================= */

function dec_pivot(string $dimensi, string $labelDimensi, array $filters): array
{
    $params  = [];
    $where   = dec_where($filters, $params);
    $kolomDb = '`' . $dimensi . '`';

    $sql = 'SELECT COALESCE(NULLIF(TRIM(general_status), \'\'), \'(Tanpa status)\') AS status,
                   ' . $kolomDb . ' AS nilai,
                   COUNT(*) AS n
            FROM master_nosa
            WHERE ' . $where . '
              AND ' . $kolomDb . ' IS NOT NULL
              AND TRIM(' . $kolomDb . ') <> \'\'
            GROUP BY status, nilai';

    $st = db()->prepare($sql);
    $st->execute($params);

    $data = [];
    $statusSet   = [];
    $kolomSet    = [];
    $kolomStatus = [];

    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $status = (string) $row['status'];
        $nilai  = (string) $row['nilai'];
        $n      = (float) $row['n'];

        $statusSet[$status] = true;
        $kolomSet[$nilai]   = true;
        $kolomStatus[$nilai][$status] = true;
        $data[$status][$nilai]   = ($data[$status][$nilai] ?? 0) + $n;
    }

    $labelColumn = array_keys($kolomSet);
    sort($labelColumn, SORT_NATURAL | SORT_FLAG_CASE);

    $kolom = [];
    $totalPerColumn = [];
    foreach ($labelColumn as $i => $label) {
        $key   = 'c' . $i;
        $tampil = $label;

        // Region "Not Found" yang seluruh datanya berstatus NY Create WO
        // ditampilkan sebagai "NY Create WO".
        if ($dimensi === 'region'
            && strcasecmp(trim($label), 'Not Found') === 0
            && isset($kolomStatus[$label]['NY Create WO'])
            && count($kolomStatus[$label]) === 1) {
            $tampil = 'NY Create WO';
        }

        $kolom[] = ['key' => $key, 'label' => $label, 'tampil' => $tampil];
        $totalPerColumn[$key] = 0.0;
    }

    // Row mengikuti urutan angka general_status; NY Create WO paling bawah.
    $daftarStatus = array_keys($statusSet);
    usort($daftarStatus, 'dec_status_urutan');

    $baris = [];
    $grand = 0.0;
    foreach ($daftarStatus as $status) {
        $nilaiRow = [];
        $totalRow = 0.0;
        foreach ($kolom as $k) {
            $v = (float) ($data[$status][$k['label']] ?? 0);
            $nilaiRow[$k['key']] = $v;
            $totalRow += $v;
            $totalPerColumn[$k['key']] += $v;
        }
        $baris[] = [
            'status' => $status,
            'nilai'  => $nilaiRow,
            'total'  => $totalRow,
        ];
        $grand += $totalRow;
    }

    return [
        'dimensi' => $labelDimensi,
        'kolom'   => $kolom,
        'baris'   => $baris,
        'total'   => $totalPerColumn,
        'grand'   => $grand,
    ];
}

/* =========================================================
   LIST AREA: detail WO per baris mengikuti filter aktif
   ========================================================= */

function dec_list_kolom(): array
{
    return [
        'wo_id'                   => ['label' => 'WO ID', 'db' => 'sufix_permit_wo_id'],
        'cluster_name'            => ['label' => 'Cluster Name', 'db' => 'cluster_name'],
        'node_id'                 => ['label' => 'Node ID', 'db' => 'node_id'],
        'city'                    => ['label' => 'City', 'db' => 'city'],
        'region'                  => ['label' => 'Region', 'db' => 'region'],
        'vendor'                  => ['label' => 'Vendor', 'db' => 'vendor'],
        'general_status'          => ['label' => 'General Status', 'db' => 'general_status'],
        'sub_status'              => ['label' => 'Sub Status', 'db' => 'sub_status'],
        'prct_overall_progress'   => ['label' => 'Overall Progress', 'db' => 'prct_overall_progress'],
        'plan_skom'               => ['label' => 'Plan SKOM', 'db' => 'plan_skom'],
        'payment_date'            => ['label' => 'Payment Date', 'db' => 'payment_date'],
        'final_plan_start_survey' => ['label' => 'Plan Start Survey', 'db' => 'final_plan_start_survey'],
        'actual_start_survey'     => ['label' => 'Actual Start Survey', 'db' => 'actual_start_survey'],
        'final_plan_finish_survey'=> ['label' => 'Plan Finish Survey', 'db' => 'final_plan_finish_survey'],
        'actual_finish_survey'    => ['label' => 'Actual Finish Survey', 'db' => 'actual_finish_survey'],
        'final_plan_start'        => ['label' => 'Plan Start', 'db' => 'final_plan_start'],
        'actual_start'            => ['label' => 'Actual Start', 'db' => 'actual_start'],
        'final_plan_finish'       => ['label' => 'Plan Finish', 'db' => 'final_plan_finish'],
        'actual_finish'           => ['label' => 'Actual Finish', 'db' => 'actual_finish'],
        'list_register_asset'     => ['label' => 'List Register Asset', 'db' => 'list_register_asset'],
        'plan_rtw'                => ['label' => 'Plan RTW', 'db' => 'plan_rtw'],
        'actual_rtw'              => ['label' => 'Actual RTW', 'db' => 'actual_rtw'],
        'memo_hpa'                => ['label' => 'Memo HPA', 'db' => 'memo_hpa'],
    ];
}

function dec_list_area(array $filters): array
{
    $params = [];
    $where  = dec_where($filters, $params);
    $pilihan = [];

    foreach (dec_list_kolom() as $key => $info) {
        $pilihan[] = '`' . $info['db'] . '` AS `' . $key . '`';
    }

    $sql = 'SELECT ' . implode(', ', $pilihan) . '
            FROM master_nosa
            WHERE ' . $where . '
            ORDER BY (TRIM(COALESCE(general_status, \'\')) = \'NY Create WO\') ASC,
                     `sufix_permit_wo_id`, `cluster_name`, `node_id`';

    $st = db()->prepare($sql);
    $st->execute($params);

    $baris = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $baris[] = $row;
    }

    return [
        'kolom' => dec_list_kolom(),
        'baris' => $baris,
        'total' => count($baris),
    ];
}

function dec_detail_data(array $filters): array
{
    $params = [];
    $where  = dec_where($filters, $params);

    $total = (float) skalar('SELECT COUNT(*) FROM master_nosa WHERE ' . $where, $params);

    // Donut Achievement: universe Achieved sama dengan kartu Summary (status 01 - 03 di config).
    $statusAch = (array) config('decarbonization')['status_achievement'];
    // Donut (Achievement dan WO Source) tidak menghitung 08. Drop.
    $pEx        = $params;
    $inEx       = status_in(dec_status_exclude_donut(), 'ex', $pEx);
    $whereDonut = $where . ' AND (`general_status` IS NULL OR TRIM(`general_status`) NOT IN (' . $inEx . '))';
    $pAch      = $pEx;
    $inAch     = status_in($statusAch, 'ach', $pAch);
    $st = db()->prepare(
        'SELECT COALESCE(SUM(CASE WHEN TRIM(general_status) IN (' . $inAch . ') THEN 1 ELSE 0 END), 0) AS a,
                COUNT(*) AS n
         FROM master_nosa WHERE ' . $whereDonut
    );
    $st->execute($pAch);
    $rowAch   = $st->fetch(PDO::FETCH_ASSOC) ?: ['a' => 0, 'n' => 0];
    $nAch     = (float) $rowAch['a'];
    $nNot     = max((float) $rowAch['n'] - $nAch, 0.0);
    $warnaAch = ['#4B4A82', '#B8BDC9'];
    $donutAch = [
        'total'    => $nAch + $nNot,
        'segments' => [
            ['label' => 'Achieved',     'nilai' => $nAch, 'persen' => ($nAch + $nNot) > 0 ? round($nAch / ($nAch + $nNot) * 100, 1) : 0.0, 'warna' => $warnaAch[0]],
            ['label' => 'Not Achieved', 'nilai' => $nNot, 'persen' => ($nAch + $nNot) > 0 ? round($nNot / ($nAch + $nNot) * 100, 1) : 0.0, 'warna' => $warnaAch[1]],
        ],
    ];
    $donutAch['judul'] = 'Achievement';
    $donutAch['ket']   = 'Achieved = ' . implode(', ', $statusAch) . ' (same as the Summary card). Excludes ' . implode(', ', dec_status_exclude_donut()) . '.';

    // Donut 1: WO Created vs NY Create WO, bersumber dari from_submit_wo.
    $st = db()->prepare(
        'SELECT CASE
            WHEN UPPER(TRIM(COALESCE(from_submit_wo, \'\'))) = \'YES\' THEN \'WO Created\'
            WHEN UPPER(TRIM(COALESCE(from_submit_wo, \'\'))) = \'NO\'  THEN \'NY Create WO\'
            ELSE \'Lainnya\'
         END AS label, COUNT(*) AS n
         FROM master_nosa WHERE ' . $whereDonut . ' GROUP BY label ORDER BY FIELD(label, \'WO Created\', \'NY Create WO\', \'Lainnya\')'
    );
    $st->execute($pEx);
    $donutWo = dec_segment(
        $st->fetchAll(PDO::FETCH_ASSOC),
        ['#4B4A82', '#B25A3A', '#8A4B4B']
    );
    $donutWo['judul'] = 'WO Source';
    $donutWo['ket']   = 'Comparison of WO Created and NY Create WO from the from_submit_wo column.';

    // Donut 2: komposisi general_status (diurutkan berdasarkan angka status).
    $st = db()->prepare(
        'SELECT COALESCE(NULLIF(TRIM(general_status), \'\'), \'(Tanpa status)\') AS label,
                COUNT(*) AS n
         FROM master_nosa WHERE ' . $where . ' GROUP BY label'
    );
    $st->execute($params);
    $barisStatus = $st->fetchAll(PDO::FETCH_ASSOC);
    usort($barisStatus, static function (array $a, array $b): int {
        return dec_status_urutan((string) $a['label'], (string) $b['label']);
    });
    $donutStatus = dec_segment(
        $barisStatus,
        ['#4B4A82', '#2D6A5F', '#8A6D2B', '#6A5A8C', '#B25A3A', '#3E6B8A', '#8A4B4B', '#52606D', '#274060']
    );
    $donutStatus['judul'] = 'General status';
    $donutStatus['ket']   = 'Percentage of WOs for each general_status.';

    return [
        'filter'       => $filters,
        'total'        => $total,
        'donut_achieved' => $donutAch,
        'donut_wo'     => $donutWo,
        'donut_status' => $donutStatus,
        'pivot_vendor' => dec_pivot('vendor', 'Vendor', $filters),
        'pivot_region' => dec_pivot('region', 'Region', $filters),
        'list_area'    => dec_list_area($filters),
    ];
}