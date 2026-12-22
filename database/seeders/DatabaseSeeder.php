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
        $password = env('ADMIN_SEED_PASSWORD') ?: 'password123';

        $admin = User::updateOrCreate(
            ['email' => 'bambang@djavatour.com'],
            [
                'name' => 'Bambang Setiawan',
                'whatsapp' => '081234567890',
                'password' => Hash::make($password),
                'role' => 'super_admin',
            ]
        );

        if ($admin->email_verified_at === null) {
            $admin->forceFill([
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
