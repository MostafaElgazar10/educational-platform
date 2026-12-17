<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookFile;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AdminEventNotificationsTest extends TestCase
{
    use DatabaseMigrations;

    public function test_student_registration_notifies_each_active_admin_once(): void
    {
        $firstAdmin = $this->createUser('admin', true);
        $secondAdmin = $this->createUser('admin', true);
        $inactiveAdmin = $this->createUser('admin', false);
        $teacher = $this->createUser('teacher', true);
        $grade = $this->createGrade('تسجيل الطالب');

        $response = $this->post(route('register.store'), [
            'name' => 'طالب جديد للاختبار',
            'email' => 'new-student@example.test',
            'phone' => '01000000000',
            'grade_id' => $grade->id,
            'password' => 'test-password-123',
            'password_confirmation' => 'test-password-123',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertSame(1, $firstAdmin->notifications()->count());
        $this->assertSame(1, $secondAdmin->notifications()->count());
        $this->assertSame(0, $inactiveAdmin->notifications()->count());
        $this->assertSame(0, $teacher->notifications()->count());
        $student = User::query()->where('email', 'new-student@example.test')->firstOrFail();
        $this->assertSame(0, $student->notifications()->count());

        $notification = $firstAdmin->notifications()->firstOrFail();
        $this->assertSame('تسجيل طالب جديد', $notification->data['title']);
        $this->assertSame(
            'تم تسجيل طالب جديد في المنصة: طالب جديد للاختبار',
            $notification->data['message'],
        );
        $this->assertSame('student_registered', $notification->data['type']);
        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_failed_student_registration_and_direct_admin_creation_do_not_notify(): void
    {
        $admin = $this->createUser('admin', true);
        $grade = $this->createGrade('تسجيل غير مكتمل');

        $this->post(route('register.store'), [
            'name' => 'تسجيل غير مكتمل',
            'email' => 'invalid-student@example.test',
            'grade_id' => $grade->id,
            'password' => 'test-password-123',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors('password');

        $this->createUser('admin', true);
        $this->createUser('student', true);

        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_subject_deletion_notifies_active_admins_with_the_saved_name_once(): void
    {
        $admin = $this->createUser('admin', true);
        $otherAdmin = $this->createUser('admin', true);
        $inactiveAdmin = $this->createUser('admin', false);
        $student = $this->createUser('student', true);
        $subject = Subject::create(['name' => 'مادة الحذف الآمن']);

        $this->actingAs($admin)
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'));

        foreach ([$admin, $otherAdmin] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->count());
            $notification = $recipient->notifications()->firstOrFail();
            $this->assertSame('حذف مادة دراسية', $notification->data['title']);
            $this->assertSame(
                'قام أحد الأدمن بحذف المادة: مادة الحذف الآمن',
                $notification->data['message'],
            );
            $this->assertSame('subject_deleted', $notification->data['type']);
        }

        $this->assertSame(0, $inactiveAdmin->notifications()->count());
        $this->assertSame(0, $student->notifications()->count());
        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_book_deletion_notifies_active_admins_with_the_saved_title_once(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin', true);
        $otherAdmin = $this->createUser('admin', true);
        $inactiveAdmin = $this->createUser('admin', false);
        $student = $this->createUser('student', true);
        $coverPath = 'books/covers/delete-success.webp';
        $filePath = 'books/files/delete-success.pdf';
        Storage::disk('public')->put($coverPath, 'cover');
        Storage::disk('public')->put($filePath, 'file');

        $book = $this->createBook($admin, 'كتاب الحذف الآمن', $coverPath);
        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'delete-success.pdf',
            'file_path' => $filePath,
            'file_type' => 'application/pdf',
            'file_size' => 4,
        ]);

        DB::transaction(function () use ($admin, $book, $file, $coverPath, $filePath): void {
            $this->actingAs($admin)
                ->delete(route('admin.books.destroy', $book))
                ->assertRedirect(route('admin.books.index'));

            $this->assertDatabaseMissing('books', ['id' => $book->id]);
            $this->assertDatabaseMissing('book_files', ['id' => $file->id]);
            $this->assertTrue(Storage::disk('public')->exists($coverPath));
            $this->assertTrue(Storage::disk('public')->exists($filePath));
        });

        $this->assertFalse(Storage::disk('public')->exists($coverPath));
        $this->assertFalse(Storage::disk('public')->exists($filePath));
        $this->assertSame(
            1,
            DB::table('activity_log')
                ->where('subject_type', BookFile::class)
                ->where('subject_id', $file->id)
                ->where('event', 'deleted')
                ->count(),
        );

        foreach ([$admin, $otherAdmin] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->count());
            $notification = $recipient->notifications()->firstOrFail();
            $this->assertSame('حذف كتاب', $notification->data['title']);
            $this->assertSame(
                'قام أحد الأدمن بحذف الكتاب: كتاب الحذف الآمن',
                $notification->data['message'],
            );
            $this->assertSame('book_deleted', $notification->data['type']);
        }

        $this->assertSame(0, $inactiveAdmin->notifications()->count());
        $this->assertSame(0, $student->notifications()->count());
        $this->assertSame(2, DB::table('notifications')->count());
    }

    public function test_blocked_subject_deletion_does_not_notify(): void
    {
        $admin = $this->createUser('admin', true);
        $book = $this->createBook($admin, 'كتاب يمنع حذف المادة');
        $subject = $book->gradeSubject->subject;

        $this->actingAs($admin)
            ->from(route('admin.subjects.index'))
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'))
            ->assertSessionHas('error');

        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_cancelled_book_deletion_does_not_notify(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin', true);
        $coverPath = 'books/covers/delete-failure.webp';
        $filePath = 'books/files/delete-failure.pdf';
        Storage::disk('public')->put($coverPath, 'cover');
        Storage::disk('public')->put($filePath, 'file');

        $book = $this->createBook($admin, 'كتاب لا يحذف', $coverPath);
        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'delete-failure.pdf',
            'file_path' => $filePath,
            'file_type' => 'application/pdf',
            'file_size' => 4,
        ]);
        $bookId = $book->id;

        Book::deleting(static function (Book $deletingBook) use ($bookId): ?bool {
            return $deletingBook->id === $bookId ? false : null;
        });

        $this->actingAs($admin)
            ->from(route('admin.books.index'))
            ->delete(route('admin.books.destroy', $book))
            ->assertRedirect(route('admin.books.index'))
            ->assertSessionHas('error');

        $this->assertNotNull(Book::query()->find($bookId));
        $this->assertDatabaseHas('book_files', ['id' => $file->id]);
        $this->assertTrue(Storage::disk('public')->exists($coverPath));
        $this->assertTrue(Storage::disk('public')->exists($filePath));
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_admin_notifications_are_not_created_when_the_transaction_rolls_back(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin', true);
        $coverPath = 'books/covers/delete-rollback.webp';
        $filePath = 'books/files/delete-rollback.pdf';
        Storage::disk('public')->put($coverPath, 'cover');
        Storage::disk('public')->put($filePath, 'file');
        $book = $this->createBook($admin, 'كتاب يتراجع حذفه', $coverPath);
        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'delete-rollback.pdf',
            'file_path' => $filePath,
            'file_type' => 'application/pdf',
            'file_size' => 4,
        ]);

        try {
            DB::transaction(function () use ($admin, $book, $coverPath, $filePath): void {
                $this->actingAs($admin)
                    ->delete(route('admin.books.destroy', $book))
                    ->assertRedirect(route('admin.books.index'));

                $this->assertTrue(Storage::disk('public')->exists($coverPath));
                $this->assertTrue(Storage::disk('public')->exists($filePath));

                throw new RuntimeException('Force transaction rollback.');
            });
        } catch (RuntimeException $exception) {
            $this->assertSame('Force transaction rollback.', $exception->getMessage());
        }

        $this->assertDatabaseHas('books', ['id' => $book->id]);
        $this->assertDatabaseHas('book_files', ['id' => $file->id]);
        $this->assertTrue(Storage::disk('public')->exists($coverPath));
        $this->assertTrue(Storage::disk('public')->exists($filePath));
        $this->assertSame(0, $admin->notifications()->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    private function createUser(string $role, bool $isActive): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    private function createGrade(string $name): Grade
    {
        $stage = Stage::create(['name' => 'مرحلة '.$name]);

        return Grade::create([
            'stage_id' => $stage->id,
            'name' => 'صف '.$name,
        ]);
    }

    private function createBook(User $teacher, string $title, ?string $coverPath = null): Book
    {
        $grade = $this->createGrade($title);
        $subject = Subject::create(['name' => 'مادة '.$title]);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);

        return Book::create([
            'title' => $title,
            'description' => 'وصف '.$title,
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'cover_image' => $coverPath,
            'is_published' => false,
        ]);
    }
}
