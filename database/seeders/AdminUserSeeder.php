<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Creates the first administrator with a random password, shown once here.
     */
    public function run(): void
    {
        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->command->info('An administrator already exists.');

            return;
        }

        $password = Str::password(14, symbols: false);

        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'Admin',
            'password' => Hash::make($password),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->command->warn("Sign in with admin@example.com and this password: {$password}");
        $this->command->warn('Write it down now, then change it under My Profile.');
    }
}
