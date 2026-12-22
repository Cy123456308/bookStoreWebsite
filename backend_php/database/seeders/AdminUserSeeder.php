<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_USER');
        $password = env('ADMIN_PASS');
        if (!is_string($username) || trim($username) === '' || !is_string($password) || $password === '') {
            $this->command?->warn('Set ADMIN_USER and ADMIN_PASS to seed a local administrator.');
            return;
        }

        if (!DB::table('admin_users')->where('username', $username)->exists()) {
            DB::table('admin_users')->insert([
                'username' => $username,
                'password_hash' => Hash::make($password),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
