<?php

namespace Database\\Seeders;

use App\\Models\\User;
use Illuminate\\Database\\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the initial administrator without exposing credentials in source control.
     */
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException(
                'Set ADMIN_EMAIL and ADMIN_PASSWORD in your .env file before running AdminUserSeeder.'
            );
        }

        if (mb_strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD must contain at least 12 characters.');
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser) {
            if ($existingUser->role !== 'admin') {
                throw new RuntimeException(
                    "The email {$email} is already used by a non-admin account. No account was changed."
                );
            }

            // Keep existing administrator credentials unchanged on repeated runs.
            return;
        }

        User::create([
            'name' => config('admin.name', 'Platform Administrator'),
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
