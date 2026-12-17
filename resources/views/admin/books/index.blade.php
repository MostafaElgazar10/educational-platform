
@extends('layouts.admin')

@section('title', 'إدارة الكتب الدراسية')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/books.css') }}?v=4">
@endpush

@section('content')

<div class="container py-4 books-page" dir="rtl">

    {{-- Page Header --}}
    <div class="books-page-header">
        <div>
            <h2>إدارة الكتب الدراسية</h2>
            <p>عرض وإدارة الكتب وربطها بالمواد والصفوف الدراسية والمدرسين.</p>
        </div>

        <a href="{{ route('admin.books.create') }}" class="books-add-btn">
            <i class="bi bi-plus-lg"></i>
            إضافة كتاب جديد
        </a>
    </div>

    {{-- Messages --}}
    @if(session('success'))
        <div class="books-alert books-alert-success">
            <i class="bi bi-check-circle"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="books-alert books-alert-danger">
            <i class="bi bi-exclamation-circle"></i>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="books-alert books-alert-danger">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Books Table --}}
    <div class="books-table-card">

        <div class="books-table-header">
            <div>
                <h5>
                    <i class="bi bi-journal-bookmark"></i>
                    قائمة الكتب الدراسية
                </h5>
                <p>جميع الكتب المسجلة في المنصة.</p>
            </div>

            <span class="books-total">
                {{ $books->total() }} كتاب
            </span>
        </div>

        <div class="table-responsive">

            <table class="table books-table align-middle text-center mb-0">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>الغلاف</th>
                        <th>اسم الكتاب</th>
                        <th>المادة</th>
                        <th>الصف الدراسي</th>
                        <th>المدرس</th>
                        <th>الملفات</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($books as $book)

                        <tr>

                            <td class="books-row-number">
                                {{ $books->firstItem() + $loop->index }}
                            </td>

                            {{-- Cover --}}
                            <td>
                                @if($book->cover_image)
                                    <img
                                        src="{{ asset('storage/' . $book->cover_image) }}"
                                        alt="{{ $book->title }}"
                                        class="book-cover"
                                    >
                                @else
                                    <div class="book-placeholder">
                                        <i class="bi bi-book"></i>
                                    </div>
                                @endif
                            </td>

                            {{-- Book Name --}}
                            <td class="book-title-cell">
                                {{ $book->title }}
                            </td>

                            {{-- Subject --}}
                            <td>
                                {{ $book->gradeSubject->subject->name ?? '—' }}
                            </td>

                            {{-- Grade --}}
                            <td>
                                {{ $book->gradeSubject->grade->name ?? '—' }}
                            </td>

                            {{-- Teacher --}}
                            <td>
                                {{ $book->teacher->name ?? '—' }}
                            </td>

                            {{-- Files --}}
                            <td>
                                <span class="books-files-badge">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                    {{ $book->files->count() }} ملف
                                </span>
                            </td>

                            {{-- Status --}}
                            <td>
                                @if($book->is_published)
                                    <span class="books-status published">
                                        <i class="bi bi-check-circle"></i>
                                        منشور
                                    </span>
                                @else
                                    <span class="books-status unpublished">
                                        غير منشور
                                    </span>
                                @endif
                            </td>

                            {{-- Actions --}}
                            <td>
                                <div class="books-actions">

                                    <a
                                        href="{{ route('admin.books.edit', $book) }}"
                                        class="books-edit-btn"
                                    >
                                        <i class="bi bi-pencil-square"></i>
                                        تعديل
                                    </a>

                                    <form
                                        action="{{ route('admin.books.destroy', $book) }}"
                                        method="POST"
                                        onsubmit="return confirm('هل أنت متأكد من حذف الكتاب: {{ $book->title }} ؟')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="books-delete-btn">
                                            <i class="bi bi-trash"></i>
                                            حذف
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9">
                                <div class="books-empty-state">
                                    <i class="bi bi-journal-x"></i>
                                    <h4>لا توجد كتب دراسية</h4>
                                    <p>ابدأ بإضافة أول كتاب دراسي للمنصة.</p>

                                    <a href="{{ route('admin.books.create') }}"
                                       class="books-add-btn">
                                        <i class="bi bi-plus-lg"></i>
                                        إضافة كتاب جديد
                                    </a>
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        @if($books->hasPages())
            <div class="books-pagination">
                {{ $books->links() }}
            </div>
        @endif

    </div>

</div>

@endsection
