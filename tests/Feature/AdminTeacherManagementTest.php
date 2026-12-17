<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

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

    public function test_disabling_teacher_preserves_account_books_exams_and_activity_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $stage = Stage::create(['name' => 'Secondary']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'Grade 10']);
        $subject = Subject::create(['name' => 'Science']);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);

        $book = Book::create([
            'title' => 'Teacher preservation test book',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'is_published' => false,
        ]);

        $exam = Exam::create([
            'title' => 'Teacher preservation test exam',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'duration_minutes' => 30,
            'total_marks' => 10,
            'pass_marks' => 5,
            'is_published' => false,
        ]);

        activity('teachers')
            ->performedOn($teacher)
            ->log('Teacher history preservation test');

        $this->actingAs($admin)
            ->patch(route('admin.teachers.status', $teacher))
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'teacher',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->assertDatabaseHas('exams', [
            'id' => $exam->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => $teacher->getMorphClass(),
            'subject_id' => $teacher->id,
            'description' => 'Teacher history preservation test',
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

    public function test_admin_can_assign_and_replace_teacher_grade_subjects(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $stage = Stage::create(['name' => 'Secondary']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'Grade 11']);
        $subject = Subject::create(['name' => 'Mathematics']);
        $anotherSubject = Subject::create(['name' => 'Physics']);

        $math = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);
        $physics = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $anotherSubject->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.teachers.assignments', $teacher))
            ->assertOk()
            ->assertSee('توزيع المواد والصفوف')
            ->assertSee('Mathematics')
            ->assertSee('Physics');

        $this->actingAs($admin)
            ->put(route('admin.teachers.assignments.update', $teacher), [
                'grade_subject_ids' => [$math->id, $physics->id],
            ])
            ->assertRedirect(route('admin.teachers.assignments', $teacher));

        $this->assertDatabaseHas('teacher_grade_subject', [
            'teacher_id' => $teacher->id,
            'grade_subject_id' => $math->id,
        ]);
        $this->assertDatabaseHas('teacher_grade_subject', [
            'teacher_id' => $teacher->id,
            'grade_subject_id' => $physics->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.teachers.assignments.update', $teacher), [
                'grade_subject_ids' => [$physics->id],
            ])
            ->assertRedirect(route('admin.teachers.assignments', $teacher));

        $this->assertDatabaseMissing('teacher_grade_subject', [
            'teacher_id' => $teacher->id,
            'grade_subject_id' => $math->id,
        ]);
        $this->assertDatabaseHas('teacher_grade_subject', [
            'teacher_id' => $teacher->id,
            'grade_subject_id' => $physics->id,
        ]);
    }

    public function test_teacher_assignments_are_admin_only_and_validate_grade_subject_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $this->actingAs($student)
            ->get(route('admin.teachers.assignments', $teacher))
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.teachers.assignments.update', $teacher), [
                'grade_subject_ids' => [999999],
            ])
            ->assertSessionHasErrors('grade_subject_ids.0');

        $this->assertDatabaseCount('teacher_grade_subject', 0);
    }

}
