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

        User::updateOrCreate(['email' => 'admin@padel.space'], ['nama' => 'Padel Admin', 'password' => Hash::make('password'), 'role' => 'admin']);
        User::updateOrCreate(['email' => 'player@padel.space'], [
            'nama' => 'Demo Player',
            'password' => Hash::make('password'),
            'role' => 'user',
            'email_verified_at' => now(),
        ]);
        foreach ([
            ['nama' => 'Lapangan A', 'harga_per_jam' => 150000, 'status' => 'aktif'],
            ['nama' => 'Lapangan B', 'harga_per_jam' => 175000, 'status' => 'aktif'],
            ['nama' => 'Lapangan C', 'harga_per_jam' => 200000, 'status' => 'aktif'],
        ] as $court) {
            \App\Models\Lapangan::updateOrCreate(['nama' => $court['nama']], $court);
        }
    }
}
