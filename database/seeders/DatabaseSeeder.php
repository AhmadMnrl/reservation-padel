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
        if (app()->isProduction()) {
            $this->command?->warn('DatabaseSeeder melewati data demo di production. Buat akun admin dengan php artisan app:create-admin.');

            return;
        }

        foreach ([
            [
                'nama' => 'Padel Admin',
                'email' => 'admin@padel.space',
                'password' => 'AdminTest123!',
                'role' => 'admin',
            ],
            [
                'nama' => 'Pemain Testing',
                'email' => 'player@padel.space',
                'password' => 'PlayerTest123!',
                'role' => 'user',
            ],
        ] as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'nama' => $account['nama'],
                    'password' => Hash::make($account['password']),
                    'role' => $account['role'],
                ],
            );
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        foreach ([
            ['nama' => 'Lapangan A', 'harga_per_jam' => 150000, 'status' => 'aktif'],
            ['nama' => 'Lapangan B', 'harga_per_jam' => 175000, 'status' => 'aktif'],
            ['nama' => 'Lapangan C', 'harga_per_jam' => 200000, 'status' => 'aktif'],
        ] as $court) {
            \App\Models\Lapangan::updateOrCreate(['nama' => $court['nama']], $court);
        }
    }
}
