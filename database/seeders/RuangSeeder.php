<?php

namespace Database\Seeders;

use App\Models\Ruang;
use Illuminate\Database\Seeder;

class RuangSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ruangs = [
            ['kode' => 'RG01', 'nama' => 'Lab Komputer'],
            ['kode' => 'RG02', 'nama' => 'Ruang Seminar'],
        ];

        foreach ($ruangs as $ruang) {
            Ruang::updateOrCreate(['kode' => $ruang['kode']], $ruang);
        }
    }
}
