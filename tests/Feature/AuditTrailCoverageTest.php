<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookFile;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditTrailCoverageTest extends TestCase
{
    use RefreshDatabase;

    public function test_audited_models_log_lifecycle_role_changes_and_never_log_credentials(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $student = User::factory()->create([
            'name' => 'طالب للتدقيق',
            'email' => 'student-audit@example.test',
            'password' => 'student-secret-value',
            'role' => 'student',
            'is_active' => true,
        ]);
        $userCreated = $this->assertModelEvent($student, 'students', 'created', $admin);
        $createdChanges = json_encode($userCreated->attribute_changes->toArray());
        $this->assertStringNotContainsString('password', $createdChanges);
        $this->assertStringNotContainsString('student-secret-value', $createdChanges);
        $this->assertStringNotContainsString('student-audit@example.test', $createdChanges);

        $activityCount = Activity::query()->count();
        $student->update([
            'email' => 'updated-audit@example.test',
            'password' => 'another-secret-value',
        ]);
        $this->assertSame($activityCount, Activity::query()->count());

        $student->update(['role' => 'teacher']);
        $roleChange = $this->assertModelEvent($student, 'roles', 'updated', $admin);
        $this->assertSame('teacher', $roleChange->attribute_changes->get('attributes')['role']);
        $this->assertSame('student', $roleChange->attribute_changes->get('old')['role']);
        $this->assertStringNotContainsString(
            'another-secret-value',
            json_encode($roleChange->attribute_changes->toArray()),
        );
        $this->get(route('admin.activity-logs.index', ['section' => 'roles']))
            ->assertOk()
            ->assertSee('تغييرات الأدوار')
            ->assertSee('تعديل')
            ->assertSee('طالب للتدقيق');

        $stage = Stage::create([
            'name' => 'مرحلة تدقيق',
            'description' => 'وصف المرحلة',
        ]);
        $this->assertModelEvent($stage, 'stages', 'created', $admin);
        $stage->update(['description' => 'وصف محدث']);
        $this->assertModelEvent($stage, 'stages', 'updated', $admin);

        $secondStage = Stage::create(['name' => 'مرحلة ثانية للتدقيق']);
        $grade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'صف تدقيق',
            'description' => 'وصف الصف',
        ]);
        $secondGrade = Grade::create([
            'stage_id' => $secondStage->id,
            'name' => 'صف ثان للتدقيق',
        ]);
        $this->assertModelEvent($grade, 'grades', 'created', $admin);
        $grade->update(['stage_id' => $secondStage->id, 'name' => 'صف محدث']);
        $this->assertModelEvent($grade, 'grades', 'updated', $admin);

        $subject = Subject::create(['name' => 'مادة التدقيق']);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);
        $this->assertModelEvent($subject, 'subjects', 'created', $admin);
        $this->assertModelEvent($gradeSubject, 'grade_subjects', 'created', $admin);
        $gradeSubject->update(['grade_id' => $secondGrade->id]);
        $this->assertModelEvent($gradeSubject, 'grade_subjects', 'updated', $admin);

        $book = Book::create([
            'title' => 'كتاب التدقيق',
            'description' => 'وصف الكتاب',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $admin->id,
            'cover_image' => 'private-cover-path.jpg',
            'is_published' => false,
        ]);
        $this->assertModelEvent($book, 'books', 'created', $admin);
        $book->update(['title' => 'كتاب تدقيق محدث']);
        $this->assertModelEvent($book, 'books', 'updated', $admin);

        $bookFile = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'private-document-name.pdf',
            'file_path' => 'private/storage/path.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 100,
        ]);
        $fileCreated = $this->assertModelEvent($bookFile, 'books', 'created', $admin);
        $fileChanges = json_encode($fileCreated->attribute_changes->toArray());
        $this->assertStringNotContainsString('private-document-name.pdf', $fileChanges);
        $this->assertStringNotContainsString('private/storage/path.pdf', $fileChanges);
        $bookFile->update(['file_size' => 200]);
        $this->assertModelEvent($bookFile, 'books', 'updated', $admin);

        $exam = Exam::create([
            'title' => 'امتحان التدقيق',
            'description' => 'وصف الامتحان',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $admin->id,
            'duration_minutes' => 30,
            'total_marks' => 10,
            'pass_marks' => 5,
            'is_published' => false,
        ]);
        $this->assertModelEvent($exam, 'exams', 'created', $admin);
        $exam->update(['total_marks' => 12]);
        $this->assertModelEvent($exam, 'exams', 'updated', $admin);

        $question = Question::create([
            'exam_id' => $exam->id,
            'question_text' => 'سؤال التدقيق',
            'type' => 'multiple_choice',
            'marks' => 1,
            'sort_order' => 1,
        ]);
        $this->assertModelEvent($question, 'exams', 'created', $admin);
        $question->update(['marks' => 2]);
        $this->assertModelEvent($question, 'exams', 'updated', $admin);

        $option = QuestionOption::create([
            'question_id' => $question->id,
            'option_text' => 'خيار التدقيق',
            'is_correct' => true,
            'sort_order' => 1,
        ]);
        $this->assertModelEvent($option, 'exams', 'created', $admin);
        $option->update(['is_correct' => false]);
        $this->assertModelEvent($option, 'exams', 'updated', $admin);

        $option->delete();
        $this->assertModelEvent($option, 'exams', 'deleted', $admin);
        $question->delete();
        $this->assertModelEvent($question, 'exams', 'deleted', $admin);
        $exam->delete();
        $this->assertModelEvent($exam, 'exams', 'deleted', $admin);
        $bookFile->delete();
        $this->assertModelEvent($bookFile, 'books', 'deleted', $admin);
        $book->delete();
        $this->assertModelEvent($book, 'books', 'deleted', $admin);
        $gradeSubject->delete();
        $this->assertModelEvent($gradeSubject, 'grade_subjects', 'deleted', $admin);
        $subject->delete();
        $this->assertModelEvent($subject, 'subjects', 'deleted', $admin);
        $grade->delete();
        $this->assertModelEvent($grade, 'grades', 'deleted', $admin);
        $secondGrade->delete();
        $secondStage->delete();
        $this->assertModelEvent($secondStage, 'stages', 'deleted', $admin);
        $stage->delete();
        $this->assertModelEvent($stage, 'stages', 'deleted', $admin);
        $student->delete();
        $this->assertModelEvent($student, 'teachers', 'deleted', $admin);
    }

    public function test_subject_grade_sync_records_only_actual_relationship_changes(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $stage = Stage::create(['name' => 'مرحلة الربط']);
        $firstGrade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'الصف الأول',
        ]);
        $secondGrade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'الصف الثاني',
        ]);

        $this->post(route('admin.subjects.store'), [
            'name' => 'مادة العلاقات',
            'grade_ids' => [$firstGrade->id, $secondGrade->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $subject = Subject::query()->where('name', 'مادة العلاقات')->firstOrFail();
        $this->assertSame(
            2,
            Activity::query()->where('log_name', 'grade_subjects')->where('event', 'created')->count(),
        );

        $this->put(route('admin.subjects.update', $subject), [
            'name' => $subject->name,
            'grade_ids' => [$secondGrade->id],
        ])->assertRedirect(route('admin.subjects.index'));

        $detached = Activity::query()
            ->where('log_name', 'grade_subjects')
            ->where('event', 'deleted')
            ->firstOrFail();
        $this->assertSame($admin->id, $detached->causer_id);
        $this->assertSame('الصف الأول', $detached->attribute_changes->get('old')['grade_name']);
        $this->assertSame(
            3,
            Activity::query()->where('log_name', 'grade_subjects')->count(),
            'Each actual attach or detach should create one audit record.',
        );
    }

    public function test_book_file_deletions_are_audited_by_the_book_controller(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $stage = Stage::create(['name' => 'مرحلة ملفات الكتب']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'صف الملفات']);
        $subject = Subject::create(['name' => 'مادة الملفات']);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);
        $book = Book::create([
            'title' => 'كتاب لحذف مرفقه',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $admin->id,
        ]);
        $filePath = 'books/files/audit-test.pdf';
        Storage::disk('public')->put($filePath, 'test');
        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'audit-test.pdf',
            'file_path' => $filePath,
            'file_type' => 'application/pdf',
            'file_size' => 4,
        ]);

        $this->delete(route('admin.books.destroy', $book))
            ->assertRedirect(route('admin.books.index'));

        $this->assertDatabaseMissing('book_files', ['id' => $file->id]);
        $this->assertModelEvent($file, 'books', 'deleted', $admin);
        $this->assertModelEvent($book, 'books', 'deleted', $admin);
        $this->assertSame(
            1,
            Activity::query()
                ->where('subject_type', BookFile::class)
                ->where('subject_id', $file->id)
                ->where('event', 'deleted')
                ->count(),
        );
    }

    public function test_cascaded_deletions_log_audited_children_exactly_once(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $subjectStage = Stage::create(['name' => 'مرحلة حذف المادة']);
        $subjectGrade = Grade::create([
            'stage_id' => $subjectStage->id,
            'name' => 'صف حذف المادة',
        ]);
        $subject = Subject::create(['name' => 'مادة تحذف مع رابطها']);
        $subjectPivot = GradeSubject::create([
            'grade_id' => $subjectGrade->id,
            'subject_id' => $subject->id,
        ]);
        $subject->delete();
        $this->assertDatabaseMissing('grade_subject', ['id' => $subjectPivot->id]);
        $this->assertCascadeDeleteEvent($subjectPivot, 'grade_subjects', $admin, [
            'grade_name' => 'صف حذف المادة',
            'subject_name' => 'مادة تحذف مع رابطها',
        ]);

        $gradeStage = Stage::create(['name' => 'مرحلة حذف الصف']);
        $directGrade = Grade::create([
            'stage_id' => $gradeStage->id,
            'name' => 'صف يحذف مباشرة',
        ]);
        $directSubject = Subject::create(['name' => 'مادة الصف المحذوف']);
        $directPivot = GradeSubject::create([
            'grade_id' => $directGrade->id,
            'subject_id' => $directSubject->id,
        ]);
        $directStudent = User::factory()->create([
            'role' => 'student',
            'grade_id' => $directGrade->id,
        ]);
        $directGrade->delete();
        $this->assertDatabaseMissing('grade_subject', ['id' => $directPivot->id]);
        $this->assertNull($directStudent->fresh()->grade_id);
        $this->assertCascadeDeleteEvent($directPivot, 'grade_subjects', $admin, [
            'grade_name' => 'صف يحذف مباشرة',
            'subject_name' => 'مادة الصف المحذوف',
        ]);
        $this->assertCascadeUpdateEvent($directStudent, 'students', $admin, $directGrade->id);

        $stage = Stage::create(['name' => 'مرحلة الحذف المتسلسل']);
        $grade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'صف يحذف مع المرحلة',
        ]);
        $stageSubject = Subject::create(['name' => 'مادة مرتبطة بالمرحلة']);
        $stagePivot = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $stageSubject->id,
        ]);
        $stageStudent = User::factory()->create([
            'role' => 'student',
            'grade_id' => $grade->id,
        ]);
        $stage->delete();
        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
        $this->assertDatabaseMissing('grade_subject', ['id' => $stagePivot->id]);
        $this->assertNull($stageStudent->fresh()->grade_id);
        $this->assertModelEvent($stage, 'stages', 'deleted', $admin);
        $this->assertCascadeDeleteEvent($grade, 'grades', $admin, [
            'name' => 'صف يحذف مع المرحلة',
        ]);
        $this->assertCascadeDeleteEvent($stagePivot, 'grade_subjects', $admin, [
            'grade_name' => 'صف يحذف مع المرحلة',
            'subject_name' => 'مادة مرتبطة بالمرحلة',
        ]);
        $this->assertCascadeUpdateEvent($stageStudent, 'students', $admin, $grade->id);

        $examStage = Stage::create(['name' => 'مرحلة حذف الامتحان']);
        $examGrade = Grade::create([
            'stage_id' => $examStage->id,
            'name' => 'صف حذف الامتحان',
        ]);
        $examSubject = Subject::create(['name' => 'مادة حذف الامتحان']);
        $examPivot = GradeSubject::create([
            'grade_id' => $examGrade->id,
            'subject_id' => $examSubject->id,
        ]);
        $exam = Exam::create([
            'title' => 'امتحان الحذف المتسلسل',
            'grade_subject_id' => $examPivot->id,
            'teacher_id' => $admin->id,
            'duration_minutes' => 30,
        ]);
        $directQuestion = Question::create([
            'exam_id' => $exam->id,
            'question_text' => 'سؤال يحذف مباشرة',
            'type' => 'short_answer',
        ]);
        $directOption = QuestionOption::create([
            'question_id' => $directQuestion->id,
            'option_text' => 'خيار يحذف مع السؤال',
        ]);
        $directQuestion->delete();
        $this->assertCascadeDeleteEvent($directOption, 'exams', $admin, [
            'option_text' => 'خيار يحذف مع السؤال',
        ]);

        $cascadedQuestion = Question::create([
            'exam_id' => $exam->id,
            'question_text' => 'سؤال يحذف مع الامتحان',
            'type' => 'multiple_choice',
        ]);
        $cascadedOption = QuestionOption::create([
            'question_id' => $cascadedQuestion->id,
            'option_text' => 'خيار يحذف مع الامتحان',
        ]);
        $exam->delete();
        $this->assertDatabaseMissing('questions', ['id' => $cascadedQuestion->id]);
        $this->assertDatabaseMissing('question_options', ['id' => $cascadedOption->id]);
        $this->assertCascadeDeleteEvent($cascadedQuestion, 'exams', $admin, [
            'question_text' => 'سؤال يحذف مع الامتحان',
        ]);
        $this->assertCascadeDeleteEvent($cascadedOption, 'exams', $admin, [
            'option_text' => 'خيار يحذف مع الامتحان',
        ]);

        $book = Book::create([
            'title' => 'كتاب يحذف مع مرفقه',
            'grade_subject_id' => $examPivot->id,
            'teacher_id' => $admin->id,
        ]);
        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'cascade-test.pdf',
            'file_path' => 'books/files/cascade-test.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 12,
        ]);
        $book->delete();
        $this->assertDatabaseMissing('book_files', ['id' => $file->id]);
        $this->assertCascadeDeleteEvent($file, 'books', $admin, [
            'file_type' => 'application/pdf',
            'file_size' => 12,
        ]);
    }

    public function test_login_logout_and_failed_login_events_are_safe_and_attributed(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => 'valid-login-secret',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'valid-login-secret',
        ])->assertRedirect(route('admin.dashboard'));

        $login = Activity::query()
            ->where('log_name', 'authentication')
            ->where('event', 'login_succeeded')
            ->firstOrFail();
        $this->assertSame($user->id, $login->causer_id);
        $this->assertSame(User::class, $login->causer_type);
        $this->assertStringNotContainsString('valid-login-secret', json_encode($login->toArray()));

        $this->post(route('logout'))->assertRedirect(route('login'));

        $logout = Activity::query()
            ->where('log_name', 'authentication')
            ->where('event', 'logout')
            ->firstOrFail();
        $this->assertSame($user->id, $logout->causer_id);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'missing@example.test',
            'password' => 'wrong-login-secret',
        ])->assertRedirect(route('login'));

        $failedLogin = Activity::query()
            ->where('log_name', 'authentication')
            ->where('event', 'login_failed')
            ->firstOrFail();
        $this->assertNull($failedLogin->causer_id);
        $this->assertNull($failedLogin->causer_type);
        $this->assertStringNotContainsString('wrong-login-secret', json_encode($failedLogin->toArray()));
        $this->assertStringNotContainsString('missing@example.test', json_encode($failedLogin->toArray()));

        $this->actingAs($user);
        $this->get(route('admin.activity-logs.index', ['section' => 'authentication']))
            ->assertOk()
            ->assertSee('فشل الدخول')
            ->assertSee('تسجيل خروج')
            ->assertSee('دخول ناجح');
    }

    public function test_invalid_role_auto_logout_is_audited(): void
    {
        $user = User::factory()->create([
            'role' => 'unsupported',
            'is_active' => true,
            'password' => 'valid-login-secret',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'valid-login-secret',
        ])->assertRedirect(route('login'));

        $logout = Activity::query()
            ->where('log_name', 'authentication')
            ->where('event', 'logout')
            ->firstOrFail();

        $this->assertSame($user->id, $logout->causer_id);
        $this->assertSame(User::class, $logout->causer_type);
        $this->assertStringNotContainsString('valid-login-secret', json_encode($logout->toArray()));
    }

    private function assertModelEvent(
        Model $model,
        string $logName,
        string $event,
        User $causer,
    ): Activity {
        $activity = Activity::query()
            ->where('subject_type', $model->getMorphClass())
            ->where('subject_id', $model->getKey())
            ->where('log_name', $logName)
            ->where('event', $event)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($causer->id, $activity->causer_id);
        $this->assertSame($causer->getMorphClass(), $activity->causer_type);

        return $activity;
    }

    private function assertCascadeDeleteEvent(
        Model $model,
        string $logName,
        User $causer,
        array $expectedOldValues,
    ): Activity {
        $query = Activity::query()
            ->where('subject_type', $model->getMorphClass())
            ->where('subject_id', $model->getKey())
            ->where('log_name', $logName)
            ->where('event', 'deleted');

        $this->assertSame(1, (clone $query)->count());

        $activity = $query->firstOrFail();
        $this->assertSame($causer->id, $activity->causer_id);
        $this->assertSame($causer->getMorphClass(), $activity->causer_type);
        $oldValues = $activity->attribute_changes->get('old');

        foreach ($expectedOldValues as $field => $value) {
            $this->assertSame($value, $oldValues[$field]);
        }

        return $activity;
    }

    private function assertCascadeUpdateEvent(
        User $user,
        string $logName,
        User $causer,
        int $previousGradeId,
    ): Activity {
        $query = Activity::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->where('log_name', $logName)
            ->where('event', 'updated');

        $this->assertSame(1, (clone $query)->count());

        $activity = $query->firstOrFail();
        $this->assertSame($causer->id, $activity->causer_id);
        $this->assertSame($causer->getMorphClass(), $activity->causer_type);
        $this->assertSame(
            $previousGradeId,
            $activity->attribute_changes->get('old')['grade_id'],
        );
        $this->assertNull($activity->attribute_changes->get('attributes')['grade_id']);

        return $activity;
    }
}
