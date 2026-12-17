@extends('layouts.teacher')

@section('title', 'كتبي')

@section('content')
<div class="container py-4" dir="rtl">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>كتبي الدراسية</h2>
            <p>تظهر هنا الكتب المرتبطة بالمواد والصفوف المسندة إليك فقط.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('teacher.books.create') }}">إضافة كتاب</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>الكتاب</th>
                        <th>المادة</th>
                        <th>الصف</th>
                        <th>الملفات</th>
                        <th>النشر</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($books as $book)
                        <tr>
                            <td>{{ $book->title }}</td>
                            <td>{{ $book->gradeSubject->subject->name ?? '—' }}</td>
                            <td>{{ $book->gradeSubject->grade->name ?? '—' }}</td>
                            <td>{{ $book->files->count() }}</td>
                            <td>{{ $book->is_published ? 'منشور' : 'غير منشور' }}</td>
                            <td class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('teacher.books.edit', $book) }}">تعديل</a>
                                <form method="POST" action="{{ route('teacher.books.destroy', $book) }}" onsubmit="return confirm('هل تريد حذف الكتاب؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit">حذف</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4">لا توجد كتب مرتبطة بتكليفاتك الحالية.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $books->links() }}</div>
    </div>
</div>
@endsection
