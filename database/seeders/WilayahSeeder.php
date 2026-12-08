<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Rt;
use App\Models\Rw;
use Illuminate\Database\Seeder;

class WilayahSeeder extends Seeder
{
    public function run(): void
    {
        // Pembagian 5 RT per RW ini asumsi sementara dan perlu diverifikasi dengan desa.
        foreach (range(1, 15) as $rwNumber) {
            $rw = Rw::query()->firstOrCreate(['nomor' => $rwNumber]);

            foreach (range(1, 5) as $rtNumber) {
                Rt::query()->firstOrCreate([
                    'rw_id' => $rw->id,
                    'nomor' => $rtNumber,
                ]);
            }
        }
    }
}
