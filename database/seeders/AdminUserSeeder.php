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

        if (blank($email)) {
            throw new RuntimeException(
                'Set ADMIN_EMAIL in your .env file before running AdminUserSeeder.'
            );
        }

        // A password does not need to be stored in .env. Prompt securely instead.
        if (blank($password)) {
            if (! $this->command) {
                throw new RuntimeException(
                    'ADMIN_PASSWORD is not configured and no console is available for a secure password prompt.'
                );
            }

            $password = $this->command->secret('Enter a new admin password (minimum 12 characters)');
        }

        if (blank($password) || mb_strlen($password) < 12) {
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
