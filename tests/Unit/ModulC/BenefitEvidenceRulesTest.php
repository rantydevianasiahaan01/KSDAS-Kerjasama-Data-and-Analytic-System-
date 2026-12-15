<?php

namespace Tests\Unit\ModulC;

use App\Models\EvidenceFileModel;
use App\Services\ModulC\BenefitEvidenceService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * UT-01 (QA Sprint 4, US-2.15): aturan laporan tindak lanjut PDF tanpa database.
 */
class BenefitEvidenceRulesTest extends TestCase
{
    /**
     * @return array<string, array{?string, bool}>
     */
    public static function jenisNaskah(): array
    {
        return [
            'PKS tidak (sejak S5-04)' => ['PKS', false],
            'IA boleh' => ['IA', true],
            'MoU tidak' => ['MoU', false],
            'LoI tidak' => ['LoI', false],
            'MoA tidak' => ['MoA', false],
            'CA tidak' => ['CA', false],
            'huruf kecil tidak' => ['ia', false],
            'null tidak' => [null, false],
        ];
    }

    #[DataProvider('jenisNaskah')]
    public function test_laporan_hanya_untuk_naskah_ia(?string $jenis, bool $boleh): void
    {
        $this->assertSame($boleh, (new BenefitEvidenceService)->canHaveReport($jenis));
    }

    public function test_hanya_file_laporan_yang_dikenali_sebagai_laporan(): void
    {
        $service = new BenefitEvidenceService;
        $file = fn (bool $tautan, string $jenis) => new EvidenceFileModel(['is_tautan' => $tautan, 'jenis_bukti' => $jenis]);

        $this->assertTrue($service->isReport($file(false, EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT)));
        $this->assertFalse($service->isReport($file(true, EvidenceFileModel::JENIS_LAPORAN_TINDAK_LANJUT)));
        $this->assertFalse($service->isReport($file(false, EvidenceFileModel::JENIS_BUKTI_PENDUKUNG)));
        $this->assertFalse($service->isReport($file(true, EvidenceFileModel::JENIS_BUKTI_PENDUKUNG)));
    }
}
