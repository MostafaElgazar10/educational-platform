<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\GradeSubject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BookController extends Controller
{
    private function assignedGradeSubjects()
    {
        return auth()->user()->teachingAssignments()
            ->with(['grade.stage', 'subject'])
            ->orderBy('grade_id')
            ->orderBy('subject_id');
    }

    private function teacherBooks()
    {
        $assignedIds = auth()->user()->teachingAssignments()->pluck('grade_subject.id');

        return Book::query()
            ->where('teacher_id', auth()->id())
            ->whereIn('grade_subject_id', $assignedIds);
    }

    public function index()
    {
        $books = $this->teacherBooks()
            ->with(['gradeSubject.grade.stage', 'gradeSubject.subject', 'files'])
            ->latest()
            ->paginate(10);

        return view('teacher.books.index', compact('books'));
    }

    public function create()
    {
        $gradeSubjects = $this->assignedGradeSubjects()->get();

        return view('teacher.books.create', compact('gradeSubjects'));
    }

    public function store(Request $request)
    {
        $assignedIds = auth()->user()->teachingAssignments()->pluck('grade_subject.id')->all();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'grade_subject_id' => ['required', 'integer', Rule::in($assignedIds)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:pdf', 'max:20480'],
        ]);

        $book = new Book([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'grade_subject_id' => $data['grade_subject_id'],
            'teacher_id' => auth()->id(),
            'is_published' => $request->boolean('is_published'),
        ]);

        if ($request->hasFile('cover_image')) {
            $book->cover_image = $request->file('cover_image')->store('books/covers', 'public');
        }

        $book->save();

        foreach ($request->file('files', []) as $file) {
            $path = $file->store('books/files', 'local');

            $book->files()->create([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_type' => 'application/pdf',
                'file_size' => $file->getSize(),
            ]);
        }

        return redirect()->route('teacher.books.index')->with('success', 'تم إضافة الكتاب بنجاح.');
    }

    public function edit(Book $book)
    {
        $this->authorizeBook($book);

        $book->load(['gradeSubject.grade.stage', 'gradeSubject.subject', 'files']);
        $gradeSubjects = $this->assignedGradeSubjects()->get();

        return view('teacher.books.edit', compact('book', 'gradeSubjects'));
    }

    public function update(Request $request, Book $book)
    {
        $this->authorizeBook($book);

        $assignedIds = auth()->user()->teachingAssignments()->pluck('grade_subject.id')->all();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'grade_subject_id' => ['required', 'integer', Rule::in($assignedIds)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', 'mimes:pdf', 'max:20480'],
        ]);

        $book->title = $data['title'];
        $book->description = $data['description'] ?? null;
        $book->grade_subject_id = $data['grade_subject_id'];
        $book->is_published = $request->boolean('is_published');

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }

            $book->cover_image = $request->file('cover_image')->store('books/covers', 'public');
        }

        $book->save();

        foreach ($request->file('files', []) as $file) {
            $path = $file->store('books/files', 'local');

            $book->files()->create([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'file_type' => 'application/pdf',
                'file_size' => $file->getSize(),
            ]);
        }

        return redirect()->route('teacher.books.index')->with('success', 'تم تحديث الكتاب بنجاح.');
    }

    public function destroy(Book $book)
    {
        $this->authorizeBook($book);

        $paths = $book->files()->pluck('file_path')->all();
        $cover = $book->cover_image;

        DB::transaction(function () use ($book, $paths, $cover): void {
            if (! $book->delete()) {
                throw new \\RuntimeException('Unable to delete the book record.');
            }

            DB::afterCommit(static function () use ($paths, $cover): void {
                foreach ($paths as $path) {
                    Storage::disk('local')->delete($path);
                    Storage::disk('public')->delete($path);
                }

                if ($cover) {
                    Storage::disk('public')->delete($cover);
                }
            });
        });

        return redirect()->route('teacher.books.index')->with('success', 'تم حذف الكتاب بنجاح.');
    }

    private function authorizeBook(Book $book): void
    {
        abort_unless(
            (int) $book->teacher_id === (int) auth()->id()
            && auth()->user()->teachingAssignments()
                ->where('grade_subject.id', $book->grade_subject_id)
                ->exists(),
            404
        );
    }
}
