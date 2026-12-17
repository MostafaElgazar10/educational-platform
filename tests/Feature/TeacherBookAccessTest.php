<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookFile;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherBookAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private GradeSubject $assigned;
    private GradeSubject $unassigned;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $stage = Stage::create(['name' => 'المرحلة التجريبية']);
        $grade = Grade::create(['stage_id' => $stage->id, 'name' => 'الصف الأول']);
        $subject = Subject::create(['name' => 'الرياضيات']);
        $anotherSubject = Subject::create(['name' => 'العلوم']);

        $this->assigned = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);
        $this->unassigned = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $anotherSubject->id,
        ]);

        $this->teacher->teachingAssignments()->attach($this->assigned->id);
    }

    public function test_teacher_sees_only_own_books_in_current_assignments(): void
    {
        $ownBook = $this->makeBook($this->teacher, $this->assigned);
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $otherBook = $this->makeBook($otherTeacher, $this->assigned);
        $unassignedBook = $this->makeBook($this->teacher, $this->unassigned);

        $this->actingAs($this->teacher)
            ->get(route('teacher.books.index'))
            ->assertOk()
            ->assertSee($ownBook->title)
            ->assertDontSee($otherBook->title)
            ->assertDontSee($unassignedBook->title);
    }

    public function test_teacher_cannot_edit_or_delete_another_teachers_book(): void
    {
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $book = $this->makeBook($otherTeacher, $this->assigned);

        $this->actingAs($this->teacher)
            ->get(route('teacher.books.edit', $book))
            ->assertNotFound();

        $this->actingAs($this->teacher)
            ->delete(route('teacher.books.destroy', $book))
            ->assertNotFound();

        $this->assertDatabaseHas('books', ['id' => $book->id]);
    }

    public function test_teacher_cannot_create_or_move_book_to_unassigned_grade_subject(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('teacher.books.store'), [
                'title' => 'كتاب خارج التكليف',
                'grade_subject_id' => $this->unassigned->id,
            ])
            ->assertSessionHasErrors('grade_subject_id');

        $book = $this->makeBook($this->teacher, $this->assigned);

        $this->actingAs($this->teacher)
            ->put(route('teacher.books.update', $book), [
                'title' => $book->title,
                'grade_subject_id' => $this->unassigned->id,
            ])
            ->assertSessionHasErrors('grade_subject_id');

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'grade_subject_id' => $this->assigned->id,
        ]);
    }

    public function test_teacher_cannot_download_another_teachers_book_file(): void
    {
        $otherTeacher = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $book = $this->makeBook($otherTeacher, $this->assigned);
        $path = 'books/files/private-test.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'private-test.pdf',
            'file_path' => $path,
            'file_type' => 'application/pdf',
            'file_size' => 15,
        ]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.books.files.show', $file))
            ->assertNotFound();
    }

    public function test_teacher_can_create_book_and_pdf_is_stored_on_private_disk(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('teacher.books.store'), [
                'title' => 'كتاب خاص بالمدرس',
                'grade_subject_id' => $this->assigned->id,
                'is_published' => '1',
                'files' => [UploadedFile::fake()->create('lesson.pdf', 20, 'application/pdf')],
            ])
            ->assertRedirect(route('teacher.books.index'));

        $book = Book::where('title', 'كتاب خاص بالمدرس')->firstOrFail();
        $file = $book->files()->firstOrFail();

        $this->assertSame($this->teacher->id, $book->teacher_id);
        $this->assertTrue($book->is_published);
        Storage::disk('local')->assertExists($file->file_path);
        Storage::disk('public')->assertMissing($file->file_path);
    }

    public function test_teacher_cannot_download_a_pdf_that_exists_only_on_the_public_disk(): void
    {
        $book = $this->makeBook($this->teacher, $this->assigned);
        $path = 'books/files/legacy-public.pdf';
        Storage::disk('public')->put($path, '%PDF-1.4 legacy');

        $file = BookFile::create([
            'book_id' => $book->id,
            'file_name' => 'legacy-public.pdf',
            'file_path' => $path,
            'file_type' => 'application/pdf',
            'file_size' => 16,
        ]);

        $this->actingAs($this->teacher)
            ->get(route('teacher.books.files.show', $file))
            ->assertNotFound();
    }

    public function test_deleting_book_removes_files_only_after_the_book_is_deleted(): void
    {
        $book = $this->makeBook($this->teacher, $this->assigned);
        $privatePath = 'books/files/delete-private.pdf';
        $legacyPath = 'books/files/delete-legacy.pdf';
        $coverPath = 'books/covers/delete-cover.jpg';

        Storage::disk('local')->put($privatePath, '%PDF-private');
        Storage::disk('public')->put($legacyPath, '%PDF-legacy');
        Storage::disk('public')->put($coverPath, 'cover');

        $book->update(['cover_image' => $coverPath]);
        $book->files()->createMany([
            ['file_name' => 'private.pdf', 'file_path' => $privatePath, 'file_type' => 'application/pdf', 'file_size' => 12],
            ['file_name' => 'legacy.pdf', 'file_path' => $legacyPath, 'file_type' => 'application/pdf', 'file_size' => 11],
        ]);

        $this->actingAs($this->teacher)
            ->delete(route('teacher.books.destroy', $book))
            ->assertRedirect(route('teacher.books.index'));

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        Storage::disk('local')->assertMissing($privatePath);
        Storage::disk('public')->assertMissing($legacyPath);
        Storage::disk('public')->assertMissing($coverPath);
    }

    public function test_secure_files_command_moves_and_verifies_legacy_public_pdfs(): void
    {
        $book = $this->makeBook($this->teacher, $this->assigned);
        $path = 'books/files/migration-test.pdf';
        $contents = '%PDF-1.4 migration test';
        Storage::disk('public')->put($path, $contents);

        $book->files()->create([
            'file_name' => 'migration-test.pdf',
            'file_path' => $path,
            'file_type' => 'application/pdf',
            'file_size' => strlen($contents),
        ]);

        $this->artisan('books:secure-files')->assertExitCode(0);

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $this->assertSame($contents, Storage::disk('local')->get($path));
    }

    public function test_secure_files_command_preserves_conflicting_copies_and_fails(): void
    {
        $book = $this->makeBook($this->teacher, $this->assigned);
        $path = 'books/files/conflicting-copy.pdf';
        Storage::disk('public')->put($path, '%PDF-public-copy');
        Storage::disk('local')->put($path, '%PDF-different-private-copy');

        $book->files()->create([
            'file_name' => 'conflicting-copy.pdf',
            'file_path' => $path,
            'file_type' => 'application/pdf',
            'file_size' => 15,
        ]);

        $this->artisan('books:secure-files')->assertExitCode(1);

        Storage::disk('public')->assertExists($path);
        Storage::disk('local')->assertExists($path);
    }

    private function makeBook(User $teacher, GradeSubject $gradeSubject): Book
    {
        return Book::create([
            'title' => 'Book '.$teacher->id.' '.$gradeSubject->id.' '.uniqid(),
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'is_published' => false,
        ]);
    }
}
