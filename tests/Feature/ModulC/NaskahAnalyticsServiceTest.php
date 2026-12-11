<?php

namespace Tests\Feature\ModulC;

use App\Services\ModulC\NaskahAnalyticsService;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Hitungan harus sama dengan resources/js/lib/modul-c/analytics.js (summarizeDocuments),
 * karena Excel dan grafik di halaman Analisis harus menunjukkan angka yang sama.
 */
class NaskahAnalyticsServiceTest extends TestCase
{
    private NaskahAnalyticsService $service;

    private Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NaskahAnalyticsService;
        $this->now = Carbon::parse('2026-06-15 13:45:00');
    }

    private function doc(int $id, string $type, string $start, ?string $end, array $programs, ?int $partner, ?string $scope): array
    {
        return ['id' => $id, 'type' => $type, 'number' => null, 'title' => "Naskah {$id}", 'partnerId' => $partner, 'partner' => $partner ? "Mitra {$partner}" : null,
            'partnerScope' => $scope, 'startDate' => $start, 'endDate' => $end, 'programIds' => $programs, 'programNames' => []];
    }

    private function noFilter(array $override = []): array
    {
        return ['programIds' => [], 'type' => null, 'year' => null, ...$override];
    }

    public function test_status_mengikuti_batas_hari_kalender(): void
    {
        $status = fn (?string $end) => $this->service->status($this->doc(1, 'MoU', '2024-01-01', $end, [], null, null), $this->now);

        $this->assertSame('active', $status(null));            // tanpa batas waktu
        $this->assertSame('expired', $status('2026-06-14'));   // kemarin
        $this->assertSame('expiring', $status('2026-06-15'));  // hari ini (0 hari)
        $this->assertSame('expiring', $status('2026-07-15'));  // tepat 30 hari
        $this->assertSame('active', $status('2026-07-16'));    // 31 hari
    }

    public function test_ringkasan_sama_dengan_frontend(): void
    {
        $documents = [
            $this->doc(1, 'MoU', '2024-01-12', '2028-01-12', ['if', 'si'], 1, 'nasional'),
            $this->doc(2, 'PKS', '2024-03-01', '2026-06-20', ['if'], 1, 'nasional'),
            $this->doc(3, 'IA', '2025-02-10', '2026-01-10', ['trpl'], 2, 'internasional'),
            $this->doc(4, 'MoA', '2022-11-01', null, ['bt'], 3, 'lokal'),
            $this->doc(5, 'MoU', '2026-05-30', null, ['tk'], 4, 'nasional'),
        ];

        $all = $this->service->summarize($documents, $this->noFilter(), $this->now);
        $this->assertSame(5, $all['total']);
        $this->assertSame(['active' => 3, 'expiring' => 1, 'expired' => 1], ['active' => $all['active'], 'expiring' => $all['expiring'], 'expired' => $all['expired']]);
        // MoU/PKS/IA selalu tampil; MoA tampil karena ada datanya; LoI/CA tidak.
        $this->assertSame([['MoU', 2], ['MoA', 1], ['PKS', 1], ['IA', 1]], array_map(fn ($item) => [$item['id'], $item['value']], $all['byType']));
        // Mitra dihitung unik: mitra 1 punya dua naskah.
        $this->assertSame(['nasional' => 2, 'lokal' => 1, 'internasional' => 1], array_column($all['partnersByScope'], 'value', 'id'));
        $this->assertSame([2022 => 1, 2023 => 0, 2024 => 2, 2025 => 1, 2026 => 1], array_column($all['byYear'], 'value', 'id'));

        // Filter prodi: naskah lintas prodi ikut bila salah satu prodinya dipilih; sumbu tahun tetap.
        $if = $this->service->summarize($documents, $this->noFilter(['programIds' => ['if']]), $this->now);
        $this->assertSame(2, $if['total']);
        $this->assertSame([2022, 2023, 2024, 2025, 2026], array_column($if['byYear'], 'id'));
        $this->assertSame([['MoU', 1], ['PKS', 1], ['IA', 0]], array_map(fn ($item) => [$item['id'], $item['value']], $if['byType']));

        $filtered = $this->service->filter($documents, $this->noFilter(['type' => 'MoU', 'year' => 2026]));
        $this->assertSame([5], array_column($filtered, 'id'));
    }

    public function test_tanpa_data(): void
    {
        $summary = $this->service->summarize([], $this->noFilter(), $this->now);

        $this->assertSame(0, $summary['total']);
        $this->assertSame([], $summary['byYear']);
        $this->assertSame(['MoU', 'PKS', 'IA'], array_column($summary['byType'], 'id'));
    }
}
