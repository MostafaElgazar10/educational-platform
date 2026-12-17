<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_student_with_student_role_and_grade(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $grade = $this->makeGrade();

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'name' => 'طالب تجريبي',
                'email' => 'student@example.test',
                'phone' => '01000000000',
                'grade_id' => $grade->id,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student = User::where('email', 'student@example.test')->firstOrFail();

        $this->assertSame('student', $student->role);
        $this->assertTrue($student->is_active);
        $this->assertSame($grade->id, $student->grade_id);
        $this->assertTrue(Hash::check('Password123!', $student->password));
    }

    public function test_admin_can_update_student_details_and_optional_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $oldGrade = $this->makeGrade('صف قديم');
        $newGrade = $this->makeGrade('صف جديد');
        $student = User::factory()->create([
            'role' => 'student',
            'grade_id' => $oldGrade->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'name' => 'اسم معدل',
                'email' => 'updated-student@example.test',
                'phone' => '01111111111',
                'grade_id' => $newGrade->id,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertRedirect(route('admin.students.index'));

        $student->refresh();
        $this->assertSame('اسم معدل', $student->name);
        $this->assertSame('updated-student@example.test', $student->email);
        $this->assertSame($newGrade->id, $student->grade_id);
        $this->assertTrue(Hash::check('NewPassword123!', $student->password));
        $this->assertSame('student', $student->role);
    }

    public function test_admin_can_toggle_student_account_without_deleting_history_or_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.students.status', $student))
            ->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'role' => 'student',
            'is_active' => false,
        ]);

        $this->patch(route('admin.students.status', $student))
            ->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseHas('users', ['id' => $student->id, 'is_active' => true]);
    }

    public function test_student_management_is_admin_only_and_cannot_edit_non_students(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->get(route('admin.students.index'))->assertRedirect(route('login'));

        $this->actingAs($teacher)
            ->get(route('admin.students.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.students.edit', $teacher))
            ->assertNotFound();

        $this->actingAs($admin)
            ->patch(route('admin.students.status', $teacher))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $student->id, 'role' => 'student']);
    }

    public function test_student_list_supports_search_stage_grade_and_status_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $grade = $this->makeGrade('صف الفلترة');
        $student = User::factory()->create([
            'name' => 'طالب للبحث',
            'email' => 'filter-student@example.test',
            'role' => 'student',
            'grade_id' => $grade->id,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index', [
                'search' => 'طالب للبحث',
                'stage_id' => $grade->stage_id,
                'grade_id' => $grade->id,
                'status' => 'inactive',
            ]))
            ->assertOk()
            ->assertSee('طالب للبحث')
            ->assertSee('معطل');

        $this->assertDatabaseHas('users', ['id' => $student->id, 'is_active' => false]);
    }

    private function makeGrade(string $gradeName = 'الصف الأول'): Grade
    {
        $stage = Stage::create(['name' => 'مرحلة '.uniqid()]);
        return Grade::create([
            'stage_id' => $stage->id,
            'name' => $gradeName,
        ]);
    }
}
