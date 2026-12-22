<?php

namespace Database\Seeders;

use App\Models\Permintaan;
use App\Models\Ruang;
use App\Models\User;
use Illuminate\Database\Seeder;

class PermintaanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pemohon1 = User::where('email', 'pemohon1@kampus.test')->firstOrFail();
        $pemohon2 = User::where('email', 'pemohon2@kampus.test')->firstOrFail();
        $rg01 = Ruang::where('kode', 'RG01')->firstOrFail();
        $rg02 = Ruang::where('kode', 'RG02')->firstOrFail();

        Permintaan::updateOrCreate(
            ['kode' => 'RS01'],
            [
                'user_id' => $pemohon1->id,
                'ruang_id' => $rg01->id,
                'catatan' => 'Praktikum pemrograman web kelas A',
                'status' => 'menunggu',
                'catatan_admin' => null,
            ],
        );

        Permintaan::updateOrCreate(
            ['kode' => 'RS02'],
            [
                'user_id' => $pemohon2->id,
                'ruang_id' => $rg02->id,
                'catatan' => 'Seminar proposal tugas akhir',
                'status' => 'menunggu',
                'catatan_admin' => null,
            ],
        );
    }
}
