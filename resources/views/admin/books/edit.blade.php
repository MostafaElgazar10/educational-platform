@extends('layouts.admin')

@section('title', 'تعديل الكتاب')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/book-edit.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 book-edit-page" dir="rtl">
    <div class="book-edit-header">
        <div>
            <h2>تعديل الكتاب</h2>
            <p>تعديل بيانات الكتاب وإدارة ملفاته.</p>
        </div>
        <a href="{{ route('admin.books.index') }}" class="book-edit-back">العودة إلى الكتب</a>
    </div>

    @if($errors->any())
        <div class="book-edit-alert">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('admin.books.update', $book) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="book-edit-card">
            <div class="book-edit-section"><span>01</span><div><h3>بيانات الكتاب</h3><p>المعلومات الأساسية للكتاب.</p></div></div>
            <div class="book-edit-group">
                <label for="title">اسم الكتاب <b>*</b></label>
                <input type="text" id="title" name="title" value="{{ old('title', $book->title) }}" maxlength="255" required>
            </div>
            <div class="book-edit-group">
                <label for="description">وصف الكتاب</label>
                <textarea id="description" name="description" rows="4">{{ old('description', $book->description) }}</textarea>
            </div>
            <div class="book-edit-group">
                <label for="grade_subject_id">المادة والصف الدراسي <b>*</b></label>
                <select id="grade_subject_id" name="grade_subject_id" required>
                    @foreach($gradeSubjects as $gradeSubject)
                        <option value="{{ $gradeSubject->id }}" @selected(old('grade_subject_id', $book->grade_subject_id) == $gradeSubject->id)>
                            {{ $gradeSubject->subject->name ?? 'مادة غير محددة' }} — {{ $gradeSubject->grade->name ?? 'صف غير محدد' }}
                            ({{ $gradeSubject->grade->stage->name ?? 'مرحلة غير محددة' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="book-edit-card">
            <div class="book-edit-section"><span>02</span><div><h3>غلاف الكتاب</h3><p>يمكنك الاحتفاظ بالغلاف الحالي أو استبداله.</p></div></div>
            @if($book->cover_image)
                <div class="book-edit-current-cover">
                    <div><strong>الغلاف الحالي</strong><small>لن يتغير إلا عند رفع صورة جديدة.</small></div>
                    <img src="{{ asset('storage/' . $book->cover_image) }}" alt="غلاف {{ $book->title }}">
                </div>
            @endif
            <div class="book-edit-group">
                <label for="cover_image">استبدال صورة الغلاف</label>
                <input type="file" id="cover_image" name="cover_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small>JPG, JPEG, PNG, WEBP — بحد أقصى 2MB.</small>
            </div>
        </div>

        <div class="book-edit-card">
            <div class="book-edit-section"><span>03</span><div><h3>ملفات الكتاب الحالية</h3><p>يتم عرض الملفات عبر رابط يتحقق من صلاحية المستخدم.</p></div></div>
            @forelse($book->files as $file)
                <div class="book-edit-file">
                    <div class="book-edit-file-icon">PDF</div>
                    <div class="book-edit-file-info"><strong>{{ $file->file_name }}</strong><small>{{ number_format(($file->file_size ?? 0) / 1024, 1) }} KB</small></div>
                    <a href="{{ route('admin.books.files.show', $file) }}" target="_blank" rel="noopener noreferrer" class="book-edit-file-link">عرض الملف</a>
                </div>
            @empty
                <p class="book-edit-empty">لا توجد ملفات PDF مضافة لهذا الكتاب.</p>
            @endforelse
        </div>

        <div class="book-edit-card">
            <div class="book-edit-section"><span>04</span><div><h3>إضافة ملفات جديدة</h3><p>يمكن إضافة عدة ملفات PDF.</p></div></div>
            <div class="book-edit-group">
                <label for="files">ملفات PDF الجديدة</label>
                <input type="file" id="files" name="files[]" accept=".pdf,application/pdf" multiple>
                <small>20MB كحد أقصى لكل ملف.</small>
            </div>
        </div>

        <div class="book-edit-card">
            <div class="book-edit-section"><span>05</span><div><h3>إعدادات النشر</h3><p>التحكم في ظهور الكتاب للطلاب.</p></div></div>
            <label class="book-edit-publish-option">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $book->is_published))>
                <span><strong>نشر الكتاب</strong><small>السماح للطلاب بالاطلاع على الكتاب.</small></span>
            </label>
        </div>

        <div class="book-edit-actions">
            <a href="{{ route('admin.books.index') }}" class="book-edit-cancel">إلغاء</a>
            <button type="submit" class="book-edit-submit">حفظ التعديلات</button>
        </div>
    </form>
</div>
@endsection
