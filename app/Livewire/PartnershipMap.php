<?php

namespace App\Livewire;

use App\Models\Partnership;
use App\Models\Province;
use Carbon\Carbon;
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
        $latest = Partnership::where('is_active', true)->max('updated_at');
        $this->lastUpdated = $latest
            ? Carbon::parse($latest)->format('F j, Y')
            : now()->format('F j, Y');

        $type = $this->contractType;

        $provinces = Province::with(['partnerships' => function ($q) use ($type) {
            $q->where('is_active', true)
                ->when($type, fn ($query) => $query->where('contract_type', $type))
                ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END, expiry_date ASC');
        }])
            ->whereHas('partnerships', function ($q) use ($type) {
                $q->where('is_active', true)
                    ->when($type, fn ($query) => $query->where('contract_type', $type));
            })
            ->orderBy('name')
            ->get();

        $this->markers = $provinces->map(function (Province $province) {
            return [
                'province' => $province->name,
                'lat' => (float) $province->latitude,
                'lng' => (float) $province->longitude,
                'partnerships' => $province->partnerships->map(function (Partnership $p) {
                    return [
                        'institution' => $p->institution_name,
                        'expiry' => $p->expiry_date?->toDateString(),
                        'expiry_label' => $p->expiry_label,
                    ];
                })->values()->all(),
            ];
        })->values()->all();
    }

    public function render()
    {
        return view('livewire.partnership-map');
    }
}
