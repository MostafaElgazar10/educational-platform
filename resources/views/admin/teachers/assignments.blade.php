@extends('layouts.admin')

@section('title', 'توزيع مواد وصفوف المعلم')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div>
            <h2>توزيع المواد والصفوف</h2>
            <p>حدد المواد والصفوف الدراسية التي يتولى {{ $teacher->name }} تدريسها.</p>
        </div>
        <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.index') }}">العودة للمعلمين</a>
    </header>

    @if(session('success'))
        <div class="academic-alert academic-alert-success" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="academic-alert academic-alert-error" role="alert">
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="academic-toolbar">
        <strong>{{ $teacher->name }}</strong>
        <span class="academic-muted">{{ $teacher->email }}</span>
    </div>

    <form method="POST" action="{{ route('admin.teachers.assignments.update', $teacher) }}">
        @csrf
        @method('PUT')

        @forelse($gradeSubjects->groupBy(fn ($item) => $item->grade?->stage?->name ?? 'مرحلة غير محددة') as $stageName => $items)
            <section class="academic-panel" style="margin-bottom:18px;padding:18px;border:1px solid #e5e7eb;border-radius:12px">
                <h3 style="margin:0 0 14px">{{ $stageName }}</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px">
                    @foreach($items as $gradeSubject)
                        <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer">
                            <input
                                type="checkbox"
                                name="grade_subject_ids[]"
                                value="{{ $gradeSubject->id }}"
                                @checked(in_array((string) $gradeSubject->id, array_map('strval', old('grade_subject_ids', $assignedIds)), true))
                            >
                            <span>
                                <strong>{{ $gradeSubject->grade?->name ?? 'صف غير محدد' }}</strong>
                                <small style="display:block;color:#64748b">{{ $gradeSubject->subject?->name ?? 'مادة غير محددة' }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="academic-alert academic-alert-error" role="status">
                لا توجد مواد مرتبطة بصفوف دراسية حتى الآن. اربط المواد بالصفوف أولاً من إدارة المواد الدراسية.
            </div>
        @endforelse

        <div class="academic-form-actions">
            <button class="academic-btn academic-btn-primary" type="submit">حفظ التوزيع</button>
            <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.index') }}">إلغاء</a>
        </div>
    </form>
</div>
@endsection
