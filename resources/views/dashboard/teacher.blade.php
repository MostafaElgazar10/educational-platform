@extends('layouts.teacher')

@section('title', 'لوحة المدرس')

@section('content')
<div class="container py-4" dir="rtl">
    <div class="mb-4">
        <h2>مرحبًا، {{ auth()->user()->name }}</h2>
        <p>هذه لوحة متابعة المواد والصفوف المسندة إليك ومحتواك التعليمي.</p>
    </div>

    @php
        $assignments = auth()->user()->teachingAssignments()->with(['grade.stage', 'subject'])->get();
        $booksCount = auth()->user()->books()->count();
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card card-body h-100">
                <div class="text-muted">التكليفات الحالية</div>
                <div class="fs-2 fw-bold">{{ $assignments->count() }}</div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-body h-100">
                <div class="text-muted">كتبي</div>
                <div class="fs-2 fw-bold">{{ $booksCount }}</div>
                <a href="{{ route('teacher.books.index') }}">إدارة كتبي</a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-bold">المواد والصفوف المسندة إليك</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>المادة</th><th>الصف</th><th>المرحلة</th></tr></thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>{{ $assignment->subject->name }}</td>
                            <td>{{ $assignment->grade->name }}</td>
                            <td>{{ $assignment->grade->stage->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-4">لا توجد تكليفات حالية. يرجى التواصل مع الإدارة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
