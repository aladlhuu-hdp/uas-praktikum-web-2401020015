<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'admin',
                'email' => 'admin@kampus.test',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
            [
                'name' => 'pemohon_1',
                'email' => 'pemohon1@kampus.test',
                'password' => Hash::make('password'),
                'role' => 'pemohon',
            ],
            [
                'name' => 'pemohon_2',
                'email' => 'pemohon2@kampus.test',
                'password' => Hash::make('password'),
                'role' => 'pemohon',
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user,
            );
        }

        $this->call([
            RuangSeeder::class,
            PermintaanSeeder::class,
        ]);
    }
}
