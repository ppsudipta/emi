<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Fixture users are not allowed in shared environments');
        }
        $password = getenv('EMI_FIXTURE_PASSWORD');
        if (!$password || strlen($password) < 12) {
            throw new \RuntimeException('Set EMI_FIXTURE_PASSWORD to a unique local password (12+ characters)');
        }
        DB::table('users')->insert([
            'name' => 'Local Administrator',
            'username' => 'developer',
            'email' => 'developer@example.com',
            'password' => Hash::make($password),
            'is_emi_admin' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
