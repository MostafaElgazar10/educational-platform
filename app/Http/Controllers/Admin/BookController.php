<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\GradeSubject;
use App\Services\AdminNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function index()
    {
        $books = Book::with([
            'gradeSubject.grade.stage',
            'gradeSubject.subject',
            'teacher',
            'files',
        ])->latest()->paginate(10);

        $gradeSubjects = GradeSubject::with(['grade.stage', 'subject'])->get();

        return view('admin.books.index', compact('books', 'gradeSubjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'grade_subject_id' => 'required|exists:grade_subject,id',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:pdf|max:20480',
        ]);

        $validated['teacher_id'] = auth()->id();
        $validated['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $request->file('cover_image')->store('books/covers', 'public');
        }

        unset($validated['files']);
        $book = Book::create($validated);

        foreach ($request->file('files', []) as $file) {
            $this->saveBookFile($book, $file);
        }

        return redirect()->route('admin.books.index')->with('success', 'تم إضافة الكتاب بنجاح.');
    }

    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'grade_subject_id' => 'required|exists:grade_subject,id',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:pdf|max:20480',
        ]);

        $validated['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) {
                Storage::disk('public')->delete($book->cover_image);
            }

            $validated['cover_image'] = $request->file('cover_image')->store('books/covers', 'public');
        }

        unset($validated['files']);
        $book->update($validated);

        foreach ($request->file('files', []) as $file) {
            $this->saveBookFile($book, $file);
        }

        return redirect()->route('admin.books.index')->with('success', 'تم تحديث بيانات الكتاب بنجاح.');
    }

    public function destroy(Book $book)
    {
        $bookTitle = $book->title;
        $coverPath = $book->cover_image;
        $filePaths = $book->files()->pluck('file_path')->all();

        if (! $book->delete()) {
            return back()->with('error', 'تعذر حذف الكتاب.');
        }

        DB::afterCommit(static function () use ($coverPath, $filePaths): void {
            if ($coverPath) {
                Storage::disk('public')->delete($coverPath);
            }

            foreach ($filePaths as $path) {
                Storage::disk('local')->delete($path);
                Storage::disk('public')->delete($path);
            }
        });

        AdminNotificationService::sendToActiveAdmins(
            'book_deleted',
            'حذف كتاب',
            'قام أحد الأدمن بحذف الكتاب: '.$bookTitle,
        );

        return redirect()->route('admin.books.index')->with('success', 'تم حذف الكتاب بنجاح.');
    }

    private function saveBookFile(Book $book, $file): void
    {
        $path = $file->store('books/files', 'local');

        BookFile::create([
            'book_id' => $book->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => 'application/pdf',
            'file_size' => $file->getSize(),
        ]);
    }

    public function create()
    {
        $gradeSubjects = GradeSubject::with(['grade.stage', 'subject'])->get();

        return view('admin.books.create', compact('gradeSubjects'));
    }

    public function edit(Book $book)
    {
        $book->load(['gradeSubject.grade.stage', 'gradeSubject.subject', 'files', 'teacher']);
        $gradeSubjects = GradeSubject::with(['grade.stage', 'subject'])->get();

        return view('admin.books.edit', compact('book', 'gradeSubjects'));
    }
}
