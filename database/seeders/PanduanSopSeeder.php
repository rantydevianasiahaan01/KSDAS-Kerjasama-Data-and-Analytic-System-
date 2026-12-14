<?php

namespace Database\Seeders;

use App\Services\GuideService;
use Illuminate\Database\Seeder;

/** Menambahkan panduan awal yang belum ada (dicocokkan lewat judul); aman dijalankan ulang. */
class PanduanSopSeeder extends Seeder
{
    public function run(GuideService $guides): void
    {
        $guides->seedDefaults();
    }
}
