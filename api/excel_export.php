<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once ROOT . '/vendor/autoload.php';

// Value aman untuk sel Excel: angka tetap angka, teks tidak diubah menjadi rumus.
function ekspor_excel_nilai($nilai)
{
    if ($nilai === null) {
        return '';
    }
    if (is_bool($nilai)) {
        return $nilai ? 'Yes' : 'No';
    }
    if (is_int($nilai) || is_float($nilai)) {
        return $nilai;
    }

    $teks = trim((string) $nilai);
    if ($teks === '') {
        return '';
    }
    if (preg_match('/^[=+\-@]/', $teks) === 1) {
        return "'" . $teks;
    }

    return $teks;
}

function ekspor_excel_nama(string $nama): string
{
    $nama = preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $nama) ?? 'Sheet';
    $nama = trim((string) preg_replace('/\s+/u', ' ', $nama));
    if ($nama === '') {
        $nama = 'Sheet';
    }

    return function_exists('mb_substr')
        ? mb_substr($nama, 0, 31, 'UTF-8')
        : substr($nama, 0, 31);
}

function ekspor_excel_tgl($nilai): string
{
    if ($nilai === null || trim((string) $nilai) === '') {
        return '';
    }
    $t = strtotime((string) $nilai);
    return $t ? date('d M Y', $t) : (string) $nilai;
}

function ekspor_excel_persen($nilai, bool $dariDesimal = false): string
{
    if ($nilai === null || $nilai === '') {
        return '';
    }
    $angka = (float) $nilai * ($dariDesimal ? 100.0 : 1.0);
    return persen_teks($angka) . ' %';
}

function ekspor_excel_sheet(Spreadsheet $wb, string $nama, array $headers, array $rows, array $opsi = []): Worksheet
{
    $sheet = $wb->createSheet();
    $sheet->setTitle(ekspor_excel_nama($nama));

    $kolom = 1;
    foreach ($headers as $label) {
        $sheet->setCellValueByColumnAndRow($kolom, 1, ekspor_excel_nilai($label));
        $kolom++;
    }

    $baris = 2;
    foreach ($rows as $row) {
        $kolom = 1;
        foreach ($headers as $kunci => $label) {
            $nilai = is_array($row) && array_key_exists($kunci, $row) ? $row[$kunci] : '';
            $sheet->setCellValueByColumnAndRow($kolom, $baris, ekspor_excel_nilai($nilai));
            $kolom++;
        }
        $baris++;
    }

    if ($headers) {
        $akhir = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle('A1:' . $akhir . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $akhir . '1')->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:' . $akhir . '1')
            ->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()
            ->setRGB((string) ($opsi['warna'] ?? '274060'));
        $sheet->getStyle('A1:' . $akhir . '1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        if ($baris > 2) {
            $sheet->setAutoFilter('A1:' . $akhir . ($baris - 1));
        }
    }

    return $sheet;
}

function ekspor_excel_kv(Spreadsheet $wb, string $nama, array $pasangan, string $warna = '274060'): Worksheet
{
    $rows = [];
    foreach ($pasangan as $kunci => $nilai) {
        if (is_int($kunci) && is_array($nilai)) {
            // Terima dua bentuk: pasangan [kunci, nilai] dan baris asosiatif
            // ['kunci' => ..., 'nilai' => ...] dari ekspor_excel_filter().
            if (array_key_exists('kunci', $nilai) || array_key_exists('nilai', $nilai)) {
                $rows[] = ['kunci' => (string) ($nilai['kunci'] ?? ''), 'nilai' => $nilai['nilai'] ?? ''];
            } else {
                $rows[] = ['kunci' => (string) ($nilai[0] ?? ''), 'nilai' => $nilai[1] ?? ''];
            }
        } else {
            $rows[] = ['kunci' => (string) $kunci, 'nilai' => $nilai];
        }
    }

    return ekspor_excel_sheet(
        $wb,
        $nama,
        ['kunci' => 'Description', 'nilai' => 'Value'],
        $rows,
        ['warna' => $warna]
    );
}

function ekspor_excel_pivot(Spreadsheet $wb, string $nama, array $pivot, string $warna = '274060'): Worksheet
{
    $headers = ['__label' => (string) ($pivot['barisLabel'] ?? 'Status')];
    foreach ($pivot['kolom'] as $kolom) {
        $headers[$kolom['key']] = $kolom['label'];
    }
    $headers['__total'] = 'Total';

    $rows = [];
    foreach ($pivot['baris'] as $row) {
        $baris = ['__label' => $row['status']];
        foreach ($pivot['kolom'] as $kolom) {
            $baris[$kolom['key']] = $row['nilai'][$kolom['key']] ?? 0;
        }
        $baris['__total'] = $row['total'] ?? 0;
        $rows[] = $baris;
    }

    $total = ['__label' => 'Total'];
    foreach ($pivot['kolom'] as $kolom) {
        $total[$kolom['key']] = $pivot['total'][$kolom['key']] ?? 0;
    }
    $total['__total'] = $pivot['grand'] ?? 0;
    $rows[] = $total;

    return ekspor_excel_sheet($wb, $nama, $headers, $rows, ['warna' => $warna]);
}

function ekspor_excel_filter(Spreadsheet $wb, array $get): void
{
    $rows = [];
    foreach ($get as $kunci => $nilai) {
        if ($kunci === 'type') {
            continue;
        }
        if (is_array($nilai)) {
            foreach ($nilai as $satu) {
                $rows[] = ['kunci' => (string) $kunci, 'nilai' => $satu];
            }
        } else {
            $rows[] = ['kunci' => (string) $kunci, 'nilai' => $nilai];
        }
    }
    if (!$rows) {
        $rows[] = ['kunci' => '(default)', 'nilai' => 'No additional filters'];
    }

    ekspor_excel_kv($wb, 'Filter', $rows);
}

function ekspor_excel_kirim(Spreadsheet $wb, string $namaFile): void
{
    foreach ($wb->getAllSheets() as $i => $sheet) {
        $kosong = $sheet->getTitle() === 'Worksheet'
            && $sheet->getHighestRow() === 1
            && $sheet->getCell('A1')->getValue() === null;
        if ($kosong) {
            $wb->removeSheetByIndex($i);
            break;
        }
    }
    if ($wb->getSheetCount() === 0) {
        $wb->createSheet()->setTitle('Data');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $namaFile = preg_replace('/[^A-Za-z0-9_.-]/', '_', $namaFile) ?: 'export.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $namaFile . '"');
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $writer = new Xlsx($wb);
    $writer->save('php://output');
    exit;
}
