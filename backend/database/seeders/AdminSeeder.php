<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        
        if (! $email || ! $password) {
            $this->command->error('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env first.');
            return;
        }

        $admin = User::firstOrNew(['email' => $email]);

        
        $admin->forceFill([
            'name' => env('ADMIN_NAME', 'UniMates Admin'),
            'password' => $password, // hashed automatically by the model cast
            'university' => 'UniMates',
            'role' => 'admin',
            'status' => 'approved',
            'email_verified_at' => now(),
        ])->save();
    }
}