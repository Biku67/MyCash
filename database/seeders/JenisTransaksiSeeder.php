<?php

namespace Database\Seeders;

use App\Models\JenisTransaksi;
use Illuminate\Database\Seeder;

class JenisTransaksiSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['nama' => 'Pemasukan'],
            ['nama' => 'Pengeluaran'],
        ];

        foreach ($items as $item) {
            JenisTransaksi::firstOrCreate(['nama' => $item['nama']]);
        }
    }
}
