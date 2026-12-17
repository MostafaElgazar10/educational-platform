
@extends('layouts.admin')

@section('title', 'إضافة كتاب جديد')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/book-create.css') }}?v=1">
@endpush

@section('content')

<div class="container py-4 book-create-page" dir="rtl">

    <div class="book-create-header">
        <div>
            <h2>إضافة كتاب جديد</h2>
            <p>أدخل بيانات الكتاب واربطه بالمادة والصف الدراسي.</p>
        </div>

        <a href="{{ route('admin.books.index') }}" class="book-create-back">
            العودة إلى الكتب
        </a>
    </div>

    @if($errors->any())
        <div class="book-create-alert">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.books.store') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        {{-- Basic Information --}}
        <div class="book-create-card">

            <div class="book-create-section">
                <span>01</span>
                <div>
                    <h3>بيانات الكتاب</h3>
                    <p>المعلومات الأساسية للكتاب الدراسي.</p>
                </div>
            </div>

            <div class="book-create-group">
                <label for="title">اسم الكتاب <b>*</b></label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    value="{{ old('title') }}"
                    placeholder="أدخل اسم الكتاب"
                    maxlength="255"
                    required
                >
            </div>

            <div class="book-create-group">
                <label for="description">وصف الكتاب</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="اكتب وصفًا مختصرًا للكتاب..."
                >{{ old('description') }}</textarea>
            </div>

            <div class="book-create-group">
                <label for="grade_subject_id">المادة والصف الدراسي <b>*</b></label>

                <select id="grade_subject_id"
                        name="grade_subject_id"
                        required>

                    <option value="">اختر المادة والصف الدراسي</option>

                    @foreach($gradeSubjects as $gradeSubject)
                        <option
                            value="{{ $gradeSubject->id }}"
                            {{ old('grade_subject_id') == $gradeSubject->id ? 'selected' : '' }}
                        >
                            {{ $gradeSubject->subject->name ?? 'مادة غير محددة' }}
                            —
                            {{ $gradeSubject->grade->name ?? 'صف غير محدد' }}
                            ({{ $gradeSubject->grade->stage->name ?? 'مرحلة غير محددة' }})
                        </option>
                    @endforeach

                </select>
            </div>

        </div>

        {{-- Cover Image --}}
        <div class="book-create-card">

            <div class="book-create-section">
                <span>02</span>
                <div>
                    <h3>غلاف الكتاب</h3>
                    <p>يمكنك رفع صورة توضح غلاف الكتاب.</p>
                </div>
            </div>

            <div class="book-create-group">
                <label for="cover_image">صورة الغلاف</label>

                <input
                    type="file"
                    id="cover_image"
                    name="cover_image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small>الصيغ المسموحة: JPG, JPEG, PNG, WEBP — بحد أقصى 2MB.</small>
            </div>

        </div>

        {{-- PDF Files --}}
        <div class="book-create-card">

            <div class="book-create-section">
                <span>03</span>
                <div>
                    <h3>ملفات الكتاب</h3>
                    <p>يمكنك رفع أكثر من ملف PDF للكتاب.</p>
                </div>
            </div>

            <div class="book-create-group">
                <label for="files">ملفات PDF</label>

                <input
                    type="file"
                    id="files"
                    name="files[]"
                    accept=".pdf,application/pdf"
                    multiple
                >

                <small>يمكن رفع عدة ملفات PDF، بحد أقصى 20MB لكل ملف.</small>
            </div>

        </div>

        {{-- Publishing --}}
        <div class="book-create-card">

            <div class="book-create-section">
                <span>04</span>
                <div>
                    <h3>إعدادات النشر</h3>
                    <p>حدد ما إذا كان الكتاب سيظهر للطلاب.</p>
                </div>
            </div>

            <label class="book-publish-option">
                <input
                    type="checkbox"
                    name="is_published"
                    value="1"
                    {{ old('is_published') ? 'checked' : '' }}
                >

                <span>
                    <strong>نشر الكتاب</strong>
                    <small>السماح للطلاب بالاطلاع على الكتاب.</small>
                </span>
            </label>

        </div>

        {{-- Actions --}}
        <div class="book-create-actions">

            <a href="{{ route('admin.books.index') }}"
               class="book-create-cancel">
                إلغاء
            </a>

            <button type="submit"
                    class="book-create-submit"
                    @if($gradeSubjects->isEmpty()) disabled @endif>
                حفظ الكتاب
            </button>

        </div>

    </form>

    @if($gradeSubjects->isEmpty())
        <div class="book-create-alert">
            لا توجد مواد مرتبطة بصفوف دراسية. يجب إنشاء الربط أولاً قبل إضافة كتاب.
        </div>
    @endif

</div>

@endsection
