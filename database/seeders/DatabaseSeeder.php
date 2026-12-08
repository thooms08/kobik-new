<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
        * Seed the application's database.
        */
    public function run(): void
    {
        // 1. Buat Akun Admin
        User::create([
            'name' => 'Administrator Sistem',
            'username' => 'admin',
            'email' => 'admin@sindo.go.id',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        // 2. Buat Akun Staff
        User::create([
            'name' => 'Staff Pelayanan',
            'username' => 'staff',
            'email' => 'staff@sindo.go.id',
            'password' => Hash::make('password123'),
            'role' => 'staff',
        ]);
    }
}