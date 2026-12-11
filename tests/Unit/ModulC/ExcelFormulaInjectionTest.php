<?php

namespace Tests\Unit\ModulC;

use App\Services\ModulC\ModulCExcelBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use Tests\TestCase;

/**
 * UT-04 (QA Sprint 4, US-2.13): teks dari database yang berawalan karakter rumus
 * (= + - @) harus tetap menjadi teks di file Excel (CSV/Formula Injection).
 */
class ExcelFormulaInjectionTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function teksBerbahaya(): array
    {
        return [
            'sama dengan' => ['=1+1'],
            'plus' => ['+SUM(1,2)'],
            'minus' => ['-2+3'],
            'at' => ['@SUM(1,2)'],
            'hyperlink' => ['=HYPERLINK("http://contoh.test","klik")'],
            'cmd dde' => ['=cmd|\' /C calc\'!A0'],
        ];
    }

    #[DataProvider('teksBerbahaya')]
    public function test_judul_dan_mitra_berawalan_rumus_tetap_teks(string $text): void
    {
        $summary = ['total' => 1, 'byStatus' => [], 'byType' => [], 'partnersByScope' => [], 'byYear' => []];
        $document = [
            'type' => 'PKS', 'number' => $text, 'title' => $text, 'partner' => $text, 'partnerScope' => 'nasional',
            'programNames' => [$text], 'startDate' => '2025-01-01', 'endDate' => null,
        ];

        $spreadsheet = (new ModulCExcelBuilder)->naskah([['Prodi', $text]], $summary, [$document], fn () => 'active');
        $list = $spreadsheet->getSheetByName('Daftar Naskah');

        // C = Nomor, D = Judul, E = Mitra, G = Prodi
        foreach (['C2', 'D2', 'E2', 'G2'] as $cell) {
            $this->assertFalse($list->getCell($cell)->isFormula(), "{$cell} tidak boleh jadi rumus");
            $this->assertSame(DataType::TYPE_STRING, $list->getCell($cell)->getDataType());
            $this->assertSame($text, $list->getCell($cell)->getValue());
        }
        $this->assertFalse($spreadsheet->getSheetByName('Ringkasan')->getCell('B3')->isFormula());
    }
}
