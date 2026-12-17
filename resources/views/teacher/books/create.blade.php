@extends('layouts.teacher')

@section('title', 'إضافة كتاب')

@section('content')
<div class="container py-4" dir="rtl">
    <div class="mb-4">
        <h2>إضافة كتاب جديد</h2>
        <p>يمكنك إضافة كتاب للمواد والصفوف المسندة إليك فقط.</p>
    </div>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if($gradeSubjects->isEmpty())
        <div class="alert alert-warning">لا توجد مواد أو صفوف مسندة إليك حاليًا. تواصل مع الإدارة لتحديث تكليفاتك.</div>
    @else
        <form method="POST" action="{{ route('teacher.books.store') }}" enctype="multipart/form-data" class="card card-body gap-3">
            @csrf
            <div>
                <label class="form-label" for="title">اسم الكتاب</label>
                <input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
            </div>
            <div>
                <label class="form-label" for="description">الوصف</label>
                <textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea>
            </div>
            <div>
                <label class="form-label" for="grade_subject_id">المادة والصف</label>
                <select class="form-select" id="grade_subject_id" name="grade_subject_id" required>
                    <option value="">اختر التكليف</option>
                    @foreach($gradeSubjects as $item)
                        <option value="{{ $item->id }}" @selected(old('grade_subject_id') == $item->id)>
                            {{ $item->subject->name }} — {{ $item->grade->name }} ({{ $item->grade->stage->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="cover_image">غلاف الكتاب</label>
                <input class="form-control" type="file" id="cover_image" name="cover_image" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <div>
                <label class="form-label" for="files">ملفات PDF</label>
                <input class="form-control" type="file" id="files" name="files[]" accept="application/pdf,.pdf" multiple>
                <small class="text-muted">20MB كحد أقصى لكل ملف.</small>
            </div>
            <label class="form-check">
                <input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published'))>
                <span class="form-check-label">نشر الكتاب للطلاب مباشرة</span>
            </label>
            <div class="d-flex gap-2">
                <button class="btn btn-primary" type="submit">حفظ الكتاب</button>
                <a class="btn btn-light" href="{{ route('teacher.books.index') }}">إلغاء</a>
            </div>
        </form>
    @endif
</div>
@endsection
