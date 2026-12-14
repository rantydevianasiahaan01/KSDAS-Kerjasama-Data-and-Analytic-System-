<?php

namespace App\Livewire;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class PartnershipMap extends Component
{
    public string $lastUpdated = '-';

    /** @var array<int, array<string, mixed>> */
    public array $markers = [];

    public ?string $contractType = null;

    public function mount(): void
    {
        $this->loadMarkers();
    }

    public function updatedContractType(): void
    {
        $this->loadMarkers();
        $this->dispatch('map-updated', markers: $this->markers);
    }

    public function loadMarkers(): void
    {
        if (! Schema::hasTable('provinsi') || ! Schema::hasTable('mitra')) {
            $this->markers = [];
            $this->lastUpdated = now()->format('F j, Y');

            return;
        }

        $hasNaskah = Schema::hasTable('naskah');
        $latest = DB::table('mitra')->where('aktif', true)->max('diubah_pada');
        $this->lastUpdated = $latest
            ? Carbon::parse($latest)->format('F j, Y')
            : now()->format('F j, Y');

        $type = $this->contractType;

        $rows = DB::table('mitra as m')
            ->join('provinsi as p', 'p.kode', '=', 'm.provinsi_kode')
            ->when(Schema::hasColumn('provinsi', 'lingkup'), fn ($q) => $q->where('p.lingkup', 'nasional'))
            ->when($hasNaskah, fn ($q) => $q->leftJoin('naskah as n', function ($join) use ($type) {
                $join->on('n.mitra_id', '=', 'm.id')
                    ->where('n.status', 'Aktif')
                    ->when($type, fn ($inner) => $inner->where('n.jenis', $type));
            }))
            ->where('m.aktif', true)
            ->when($type && $hasNaskah, fn ($q) => $q->whereNotNull('n.id'))
            ->orderBy('p.nama')
            ->orderByRaw($hasNaskah ? 'CASE WHEN n.tgl_berakhir IS NULL THEN 1 ELSE 0 END, n.tgl_berakhir ASC, m.nama ASC' : 'm.nama ASC')
            ->get([
                'p.kode as province_kode',
                'p.nama as province_name',
                'p.latitude as province_lat',
                'p.longitude as province_lng',
                'm.id as mitra_id',
                'm.nama as mitra_name',
                $hasNaskah ? 'n.tgl_berakhir as expiry_date' : DB::raw('NULL as expiry_date'),
                $hasNaskah && Schema::hasColumn('naskah', 'is_tanpa_batas_waktu')
                    ? 'n.is_tanpa_batas_waktu'
                    : DB::raw('false as is_tanpa_batas_waktu'),
            ]);

        $this->markers = $rows
            ->groupBy('province_kode')
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'province' => $first->province_name,
                    'lat' => (float) $first->province_lat,
                    'lng' => (float) $first->province_lng,
                    'partnerships' => $group->map(function ($item) {
                        $expiryDate = $item->expiry_date ? Carbon::parse($item->expiry_date) : null;
                        $label = $expiryDate
                            ? $expiryDate->format('Y')
                            : ($item->is_tanpa_batas_waktu ? 'Unlimited' : '-');

                        return [
                            'institution' => $item->mitra_name,
                            'expiry' => $expiryDate?->toDateString(),
                            'expiry_label' => $label,
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    public function render()
    {
        return view('livewire.partnership-map');
    }
}
