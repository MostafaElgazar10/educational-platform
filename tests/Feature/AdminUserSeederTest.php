<?php

namespace Tests\\Feature;

use App\\Models\\User;
use Database\\Seeders\\AdminUserSeeder;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Config;
use RuntimeException;
use Tests\\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('admin.name', 'Platform Administrator');
        Config::set('admin.email', 'admin@edu_platform.com');
        Config::set('admin.password', 'A-Strong-Test-Password-2026!');
    }

    public function test_it_creates_the_configured_active_admin_account(): void
    {
        (new AdminUserSeeder())->run();

        $admin = User::query()->where('email', 'admin@edu_platform.com')->first();

        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(password_verify('A-Strong-Test-Password-2026!', $admin->password));
    }

    public function test_it_does_not_change_an_existing_admin_password(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@edu_platform.com',
            'role' => 'admin',
            'password' => 'Original-Password-2026!',
        ]);

        $originalHash = $admin->password;

        (new AdminUserSeeder())->run();

        $this->assertSame($originalHash, $admin->fresh()->password);
    }

    public function test_it_refuses_to_promote_an_existing_non_admin_account(): void
    {
        User::factory()->create([
            'email' => 'admin@edu_platform.com',
            'role' => 'student',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('already used by a non-admin account');

        (new AdminUserSeeder())->run();
    }

    public function test_it_requires_a_password_of_at_least_twelve_characters(): void
    {
        Config::set('admin.password', 'short');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('at least 12 characters');

        (new AdminUserSeeder())->run();
    }
}
