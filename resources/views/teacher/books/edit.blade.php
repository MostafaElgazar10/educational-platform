@extends('layouts.teacher')

@section('title', 'تعديل الكتاب')

@section('content')
<div class="container py-4" dir="rtl">
    <h2 class="mb-4">تعديل الكتاب: {{ $book->title }}</h2>

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('teacher.books.update', $book) }}" enctype="multipart/form-data" class="card card-body gap-3">
        @csrf
        @method('PUT')
        <div>
            <label class="form-label" for="title">اسم الكتاب</label>
            <input class="form-control" id="title" name="title" value="{{ old('title', $book->title) }}" maxlength="255" required>
        </div>
        <div>
            <label class="form-label" for="description">الوصف</label>
            <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $book->description) }}</textarea>
        </div>
        <div>
            <label class="form-label" for="grade_subject_id">المادة والصف</label>
            <select class="form-select" id="grade_subject_id" name="grade_subject_id" required>
                @foreach($gradeSubjects as $item)
                    <option value="{{ $item->id }}" @selected(old('grade_subject_id', $book->grade_subject_id) == $item->id)>
                        {{ $item->subject->name }} — {{ $item->grade->name }} ({{ $item->grade->stage->name }})
                    </option>
                @endforeach
            </select>
        </div>
        @if($book->files->isNotEmpty())
            <div>
                <label class="form-label">الملفات الحالية</label>
                @foreach($book->files as $file)
                    <div><a href="{{ route('teacher.books.files.show', $file) }}">{{ $file->file_name }}</a></div>
                @endforeach
            </div>
        @endif
        <div>
            <label class="form-label" for="files">إضافة ملفات PDF</label>
            <input class="form-control" type="file" id="files" name="files[]" accept="application/pdf,.pdf" multiple>
        </div>
        <label class="form-check">
            <input class="form-check-input" type="checkbox" name="is_published" value="1" @checked(old('is_published', $book->is_published))>
            <span class="form-check-label">نشر الكتاب للطلاب مباشرة</span>
        </label>
        <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">حفظ التعديلات</button>
            <a class="btn btn-light" href="{{ route('teacher.books.index') }}">رجوع</a>
        </div>
    </form>
</div>
@endsection
