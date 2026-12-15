<?php

namespace App\Services\ModulC;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Menyusun file Excel Modul C (S4-04). Hanya menata isi; data disiapkan
 * NaskahAnalyticsService dan AmiService.
 */
class ModulCExcelBuilder
{
    public const NO_DATA = 'Tidak ada data';

    /**
     * Ekspor halaman Analisis: sheet "Ringkasan" + sheet "Daftar Naskah".
     *
     * @param  list<array{0: string, 1: string}>  $filterLines  keterangan filter aktif
     * @param  array<string, mixed>  $summary  hasil NaskahAnalyticsService::summarize()
     * @param  list<array<string, mixed>>  $documents  naskah yang lolos filter
     * @param  callable(array<string, mixed>): string  $statusOf
     */
    public function naskah(array $filterLines, array $summary, array $documents, callable $statusOf): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $summarySheet = $spreadsheet->getActiveSheet()->setTitle('Ringkasan');

        $rows = [['Ringkasan Analisis Kerja Sama'], [], ...$filterLines, []];
        $rows[] = ['Total naskah', $summary['total']];
        foreach ([
            'Per status' => $summary['byStatus'],
            'Per jenis' => $summary['byType'],
            'Mitra per skala wilayah' => $summary['partnersByScope'],
            'Per tahun mulai' => $summary['byYear'],
        ] as $title => $items) {
            $rows[] = [];
            $rows[] = [$title, 'Jumlah'];
            foreach ($items as $item) {
                $rows[] = [$item['label'], $item['value']];
            }
        }
        $this->write($summarySheet, $rows);
        $summarySheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        foreach ($rows as $index => $row) {
            if (($row[1] ?? null) === 'Jumlah') {
                $summarySheet->getStyle('A'.($index + 1).':B'.($index + 1))->getFont()->setBold(true);
            }
        }
        $this->autoSize($summarySheet, 2);

        $list = $spreadsheet->createSheet()->setTitle('Daftar Naskah');
        $header = ['No', 'Jenis', 'Nomor', 'Judul', 'Mitra', 'Skala Mitra', 'Prodi', 'Tanggal Mulai', 'Tanggal Berakhir', 'Status'];
        $data = [];
        foreach ($documents as $number => $document) {
            $data[] = [
                $number + 1,
                $document['type'],
                $document['number'] ?? '',
                $document['title'],
                $document['partner'] ?? '',
                NaskahAnalyticsService::SCOPES[$document['partnerScope'] ?? ''] ?? '',
                implode(', ', $document['programNames']),
                $document['startDate'],
                $document['endDate'] ?? 'Tanpa batas',
                NaskahAnalyticsService::STATUSES[$statusOf($document)],
            ];
        }
        $this->table($list, $header, $data);
        if ($data === []) {
            $this->noDataRow($list, count($header));
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Ekspor data AMI. Kolom angka mentah sama dengan template impor, jadi file
     * ini bisa diedit lalu diimpor kembali; kolom nilai diabaikan saat impor.
     *
     * @param  list<array<string, mixed>>  $rows  hasil AmiService::exportRows()
     * @param  iterable<object>  $indicators
     */
    public function ami(array $rows, iterable $indicators): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Data AMI');

        $header = [...array_values(AmiService::KEY_COLUMNS), 'Nama Prodi', ...AmiService::inputLabels()];
        foreach ($indicators as $indicator) {
            $header[] = "{$indicator->code} Nilai";
            $header[] = "{$indicator->code} Tercapai";
        }
        $header[] = 'Status AMI';

        $data = [];
        foreach ($rows as $row) {
            $line = [$row['kode_prodi'], $row['tahun_akademik'], $row['nama_prodi'], ...array_values($row['raw'])];
            foreach ($indicators as $indicator) {
                $result = $row['values'][$indicator->code] ?? null;
                // Penyebut 0: persentase tidak bisa dihitung, ditulis "–" seperti di halaman.
                $line[] = $result === null ? null : ($result['value'] ?? '–');
                $line[] = $result === null ? '' : ($result['tercapai'] ? 'Ya' : 'Tidak');
            }
            $line[] = $row['status'] === 'TERCAPAI' ? 'Tercapai' : 'Belum tercapai';
            $data[] = $line;
        }
        $this->table($sheet, $header, $data);
        if ($data === []) {
            $this->noDataRow($sheet, count($header));
        }
        $this->indicatorSheet($spreadsheet, $indicators);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Laporan akreditasi Dikti (S5-05): sheet "Tabel 1 Kerja Sama" (format LKPS) +
     * sheet "Kelengkapan Data". Sel "Data belum lengkap" diberi warna kuning.
     *
     * @param  array<string, mixed>  $report  hasil DiktiReportGenerator::build()
     */
    public function dikti(array $report): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Tabel 1 Kerja Sama');
        $columns = ['No', ...array_values(DiktiReportGenerator::COLUMNS)];
        $keys = array_keys(DiktiReportGenerator::COLUMNS);

        $rows = [
            ['Laporan Kerja Sama Tridharma — Format Akreditasi (LKPS Tabel 1)'],
            ['Program Studi', trim(($report['prodi']['kode'] ? $report['prodi']['kode'].' — ' : '').$report['prodi']['name'])],
            ['Tahun Akademik (TS)', $report['academicYear']['name']],
            ['Periode', $report['period']['label']],
            ['Kelengkapan', "{$report['progress']['percent']}% ({$report['progress']['filled']} dari {$report['progress']['total']} isian)"],
            ['Status', $report['isComplete'] ? 'Lengkap' : DiktiReportGenerator::MISSING.' ('.count($report['missingFields']).' isian)'],
            [],
        ];
        $headerRows = [];
        $missingCells = [];
        foreach ($report['sections'] as $section) {
            $rows[] = [$section['title']];
            $headerRows['title'][] = count($rows);
            $rows[] = $columns;
            $headerRows['columns'][] = count($rows);
            if ($section['rows'] === []) {
                $rows[] = [self::NO_DATA];
            }
            foreach ($section['rows'] as $row) {
                $line = [$row['no']];
                foreach ($keys as $index => $key) {
                    $line[] = $row[$key];
                    if (in_array($key, $row['missing'], true)) {
                        $missingCells[] = Coordinate::stringFromColumnIndex($index + 2).(count($rows) + 1);
                    }
                }
                $rows[] = $line;
            }
            $rows[] = ['Jumlah per tingkat: '.implode(', ', array_map(fn ($label, $count) => "{$label} {$count}", array_keys($section['byTingkat']), $section['byTingkat']))];
            $rows[] = [];
        }

        $this->write($sheet, $rows);
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        foreach ($headerRows['title'] ?? [] as $row) {
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
        }
        foreach ($headerRows['columns'] ?? [] as $row) {
            $sheet->getStyle("A{$row}:{$last}{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D8D8D4');
        }
        foreach ($missingCells as $cell) {
            $sheet->getStyle($cell)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFE600');
        }
        $this->autoSize($sheet, count($columns));

        $check = $spreadsheet->createSheet()->setTitle('Kelengkapan Data');
        $this->table($check, ['Tabel', 'No', 'Naskah', 'Isian Kosong'], array_map(
            fn ($item) => [$item['section'], $item['no'], $item['naskah'] ?? '-', $item['field']],
            $report['missingFields'],
        ));
        if ($report['missingFields'] === []) {
            $this->write($check, [[], [$report['isComplete'] ? 'Semua isian lengkap.' : self::NO_DATA]]);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Template impor: sheet "Data AMI" (diisi) + daftar kode prodi & tahun akademik.
     *
     * @param  iterable<object>  $prodis  kode, name
     * @param  iterable<object>  $years  name
     * @param  iterable<object>  $indicators
     */
    public function amiTemplate(iterable $prodis, iterable $years, iterable $indicators): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet()->setTitle('Data AMI');
        $this->table($sheet, [...array_values(AmiService::KEY_COLUMNS), ...AmiService::inputLabels()], []);

        $reference = $spreadsheet->createSheet()->setTitle('Petunjuk');
        $lines = [
            ['Petunjuk pengisian'],
            ['1. Isi sheet "Data AMI": satu baris = satu prodi pada satu tahun akademik.'],
            ['2. Kode Prodi diisi kode di bawah, atau INSTITUSI untuk data tingkat institusi.'],
            ['3. Semua angka bilangan bulat ≥ 0. Nilai & status dihitung otomatis oleh sistem.'],
            ['4. Data prodi + tahun yang sudah ada akan ditimpa.'],
            [],
            ['Kode Prodi', 'Nama Prodi'],
            [AmiService::INSTITUSI, 'Institusi'],
        ];
        foreach ($prodis as $prodi) {
            $lines[] = [$prodi->kode, $prodi->name];
        }
        $lines[] = [];
        $lines[] = ['Tahun Akademik'];
        foreach ($years as $year) {
            $lines[] = [$year->name];
        }
        $this->write($reference, $lines);
        $reference->getStyle('A1')->getFont()->setBold(true);
        $this->autoSize($reference, 2);
        $this->indicatorSheet($spreadsheet, $indicators);
        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * @param  iterable<object>  $indicators
     */
    private function indicatorSheet(Spreadsheet $spreadsheet, iterable $indicators): void
    {
        $sheet = $spreadsheet->createSheet()->setTitle('Indikator');
        $data = [];
        foreach ($indicators as $indicator) {
            $data[] = [$indicator->code, $indicator->name, $indicator->target_operator.' '.(float) $indicator->target_value.($indicator->unit === 'persen' ? '%' : ''), $indicator->formula_note];
        }
        $this->table($sheet, ['Kode', 'Indikator', 'Target', 'Cara hitung'], $data);
    }

    /**
     * @param  list<string>  $header
     * @param  list<list<mixed>>  $data
     */
    private function table(Worksheet $sheet, array $header, array $data): void
    {
        $this->write($sheet, [$header, ...$data]);
        $last = Coordinate::stringFromColumnIndex(count($header));
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $this->autoSize($sheet, count($header));
    }

    /**
     * SRS 3.2.10: berkas ekspor tanpa data tetap berisi judul kolom dan keterangan "Tidak ada data".
     */
    private function noDataRow(Worksheet $sheet, int $columns): void
    {
        $last = Coordinate::stringFromColumnIndex($columns);
        $sheet->setCellValueExplicit('A2', self::NO_DATA, DataType::TYPE_STRING);
        $sheet->mergeCells("A2:{$last}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true);
    }

    /**
     * Menulis baris mulai A1. Teks selalu disimpan sebagai teks, sehingga isi
     * seperti "=HYPERLINK(...)" dari judul/nama mitra tidak menjadi rumus Excel.
     *
     * @param  list<list<mixed>>  $rows
     */
    private function write(Worksheet $sheet, array $rows): void
    {
        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $cell = Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 1);
                if (is_string($value)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($cell, $value);
                }
            }
        }
    }

    private function autoSize(Worksheet $sheet, int $columns): void
    {
        for ($column = 1; $column <= $columns; $column++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($column))->setAutoSize(true);
        }
    }
}
