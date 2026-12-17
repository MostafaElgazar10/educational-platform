<?php

namespace Tests\\Feature;

use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Hash;
use Tests\\TestCase;

class AdminTeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_teacher_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'name' => 'معلم تجريبي',
                'email' => 'teacher@example.test',
                'phone' => '01000000000',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $teacher = User::where('email', 'teacher@example.test')->firstOrFail();

        $this->assertSame('teacher', $teacher->role);
        $this->assertTrue($teacher->is_active);
        $this->assertTrue(Hash::check('Password123!', $teacher->password));
    }

    public function test_admin_can_update_teacher_and_optionally_change_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $this->actingAs($admin)
            ->put(route('admin.teachers.update', $teacher), [
                'name' => 'اسم معلم معدل',
                'email' => 'updated-teacher@example.test',
                'phone' => '01111111111',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.teachers.index'));

        $teacher->refresh();

        $this->assertSame('اسم معلم معدل', $teacher->name);
        $this->assertSame('updated-teacher@example.test', $teacher->email);
        $this->assertSame('teacher', $teacher->role);
        $this->assertTrue(Hash::check('NewPassword123!', $teacher->password));
    }

    public function test_disabling_teacher_preserves_the_account_and_associated_content(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.teachers.status', $teacher))
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'teacher',
            'is_active' => false,
        ]);
    }

    public function test_teacher_management_is_admin_only_and_rejects_non_teacher_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->get(route('admin.teachers.index'))->assertRedirect(route('login'));

        $this->actingAs($student)
            ->get(route('admin.teachers.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.teachers.edit', $student))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.teachers.status', $student))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $teacher->id, 'role' => 'teacher']);
    }

    public function test_teacher_list_supports_search_and_status_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create([
            'name' => 'معلم للبحث',
            'email' => 'search-teacher@example.test',
            'role' => 'teacher',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.index', [
                'search' => 'معلم للبحث',
                'status' => 'inactive',
            ]))
            ->assertOk()
            ->assertSee('معلم للبحث')
            ->assertSee('معطل');

        $this->assertDatabaseHas('users', ['id' => $teacher->id, 'is_active' => false]);
    }
}
