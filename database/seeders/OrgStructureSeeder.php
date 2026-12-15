<?php

namespace Database\Seeders;

use App\Services\OrgStructureService;
use Illuminate\Database\Seeder;

class OrgStructureSeeder extends Seeder
{
    /**
     * Isi data dasar struktur organisasi & pejabat penandatangan IT Del
     * (org_units, org_positions, signatory_history) secara idempoten.
     */
    public function run(): void
    {
        app(OrgStructureService::class)->ensureSeeded();
    }
}
