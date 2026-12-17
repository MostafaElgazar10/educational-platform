<?php

namespace App\Http\Controllers;

use App\Models\BookFile;
use Illuminate\Support\Facades\Storage;

class BookFileController extends Controller
{
    public function show(BookFile $bookFile)
    {
        $user = auth()->user();
        $book = $bookFile->book;

        abort_unless($book && $user, 404);

        if ($user->role === 'teacher') {
            abort_unless(
                (int) $book->teacher_id === (int) $user->id
                && $user->teachingAssignments()
                    ->where('grade_subject.id', $book->grade_subject_id)
                    ->exists(),
                404
            );
        } elseif ($user->role !== 'admin') {
            abort(403);
        }

        // Never fall back to the public disk: it bypasses this authorization route.
        $disk = Storage::disk('local');
        $path = $bookFile->file_path;

        abort_unless($disk->exists($path), 404);

        return $disk->response(
            $path,
            $bookFile->file_name,
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
