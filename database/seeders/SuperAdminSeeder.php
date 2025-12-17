<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@spsb.com',
            'password' => Hash::make('password'),
            'role' => 'superadmin',
            'phone' => '012-3456789',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
