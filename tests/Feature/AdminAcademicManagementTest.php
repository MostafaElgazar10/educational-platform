<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAcademicManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_stages_and_grades(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);

        $this->get(route('admin.stages.index'))->assertOk()->assertSee('المراحل الدراسية');
        $this->get(route('admin.grades.index'))->assertOk()->assertSee('الصفوف الدراسية');

        $this->post(route('admin.stages.store'), [
            'name' => 'المرحلة الابتدائية',
            'description' => 'وصف المرحلة',
        ])->assertRedirect(route('admin.stages.index'));

        $stage = Stage::where('name', 'المرحلة الابتدائية')->firstOrFail();

        $this->post(route('admin.grades.store'), [
            'stage_id' => $stage->id,
            'name' => 'الصف الأول',
            'description' => 'وصف الصف',
        ])->assertRedirect(route('admin.grades.index'));

        $grade = Grade::where('name', 'الصف الأول')->firstOrFail();

        $this->put(route('admin.stages.update', $stage), [
            'name' => 'المرحلة الابتدائية المعدلة',
            'description' => 'وصف محدث',
        ])->assertRedirect(route('admin.stages.index'));

        $this->put(route('admin.grades.update', $grade), [
            'stage_id' => $stage->id,
            'name' => 'الصف الأول المعدل',
            'description' => 'وصف محدث',
        ])->assertRedirect(route('admin.grades.index'));

        $this->assertDatabaseHas('stages', ['id' => $stage->id, 'name' => 'المرحلة الابتدائية المعدلة']);
        $this->assertDatabaseHas('grades', ['id' => $grade->id, 'name' => 'الصف الأول المعدل']);
    }

    public function test_grade_names_must_be_unique_inside_the_same_stage_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);

        $firstStage = Stage::create(['name' => 'مرحلة أولى']);
        $secondStage = Stage::create(['name' => 'مرحلة ثانية']);
        Grade::create(['stage_id' => $firstStage->id, 'name' => 'الصف الأول']);

        $this->from(route('admin.grades.create'))
            ->post(route('admin.grades.store'), [
                'stage_id' => $firstStage->id,
                'name' => 'الصف الأول',
            ])
            ->assertRedirect(route('admin.grades.create'))
            ->assertSessionHasErrors('name');

        $this->post(route('admin.grades.store'), [
            'stage_id' => $secondStage->id,
            'name' => 'الصف الأول',
        ])->assertRedirect(route('admin.grades.index'));

        $this->assertDatabaseHas('grades', [
            'stage_id' => $secondStage->id,
            'name' => 'الصف الأول',
        ]);
    }

    public function test_deleting_grade_unassigns_students_without_deleting_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $stage = Stage::create(['name' => 'مرحلة الحذف']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'صف الحذف']);
        $student = User::factory()->create([
            'role' => 'student',
            'is_active' => true,
            'grade_id' => $grade->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.grades.destroy', $grade))
            ->assertRedirect(route('admin.grades.index'));

        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
        $this->assertDatabaseHas('users', ['id' => $student->id, 'grade_id' => null]);
    }

    public function test_stage_and_grade_deletion_are_blocked_when_books_or_exams_are_linked(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $stage = Stage::create(['name' => 'مرحلة لها محتوى']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'صف له محتوى']);
        $subject = Subject::create(['name' => 'مادة لها محتوى']);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);
        $book = Book::create([
            'title' => 'كتاب مرتبط',
            'description' => null,
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'is_published' => false,
        ]);

        $this->actingAs($admin);

        $this->from(route('admin.grades.index'))
            ->delete(route('admin.grades.destroy', $grade))
            ->assertRedirect(route('admin.grades.index'))
            ->assertSessionHas('error');

        $this->from(route('admin.stages.index'))
            ->delete(route('admin.stages.destroy', $stage))
            ->assertRedirect(route('admin.stages.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('stages', ['id' => $stage->id]);
        $this->assertDatabaseHas('grades', ['id' => $grade->id]);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'grade_subject_id' => $gradeSubject->id]);
    }

    public function test_stage_and_grade_management_routes_are_admin_only(): void
    {
        $this->get(route('admin.stages.index'))->assertRedirect(route('login'));
        $this->get(route('admin.grades.index'))->assertRedirect(route('login'));

        $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);

        $this->actingAs($teacher)
            ->get(route('admin.stages.index'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('admin.grades.index'))
            ->assertForbidden();
    }
}
