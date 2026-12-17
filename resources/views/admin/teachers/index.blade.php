@extends('layouts.admin')

@section('title', 'إدارة المعلمين')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div>
            <h2>إدارة المعلمين</h2>
            <p>إضافة حسابات المعلمين وتحديث بياناتهم ومتابعة الكتب والامتحانات المرتبطة بهم.</p>
        </div>
        <a class="academic-btn academic-btn-primary" href="{{ route('admin.teachers.create') }}">+ إضافة معلم</a>
    </header>

    @if(session('success'))<div class="academic-alert academic-alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="academic-alert academic-alert-error" role="alert">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('admin.teachers.index') }}" class="academic-form" style="max-width:none;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end;margin-bottom:18px">
        <div>
            <label for="search">بحث</label>
            <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="الاسم أو البريد أو الهاتف">
        </div>
        <div>
            <label for="status">حالة الحساب</label>
            <select id="status" name="status">
                <option value="">كل الحالات</option>
                <option value="active" @selected(request('status') === 'active')>مفعل</option>
                <option value="inactive" @selected(request('status') === 'inactive')>معطل</option>
            </select>
        </div>
        <div class="academic-form-actions">
            <button class="academic-btn academic-btn-primary" type="submit">تطبيق</button>
            <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.index') }}">مسح الفلاتر</a>
        </div>
    </form>

    <div class="academic-toolbar">
        <strong>{{ $teachers->total() }} معلم</strong>
        <span class="academic-muted">تعطيل الحساب لا يحذف الكتب أو الامتحانات أو سجلات النشاط.</span>
    </div>

    <div class="academic-table-wrap">
        <table class="academic-table">
            <thead><tr><th>المعلم</th><th>الهاتف</th><th>الكتب</th><th>الامتحانات</th><th>المواد والصفوف</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($teachers as $teacher)
                <tr>
                    <td><strong>{{ $teacher->name }}</strong><small>{{ $teacher->email }}</small></td>
                    <td>{{ $teacher->phone ?: '—' }}</td>
                    <td>{{ $teacher->books_count }}</td>
                    <td>{{ $teacher->exams_count }}</td>
                    <td>{{ $teacher->teaching_assignments_count }}</td>
                    <td>
                        @if($teacher->is_active)
                            <span class="academic-chip">مفعل</span>
                        @else
                            <span class="academic-chip" style="background:#fff0f0;color:#a32626">معطل</span>
                        @endif
                    </td>
                    <td class="academic-actions">
                        <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.assignments', $teacher) }}">المواد والصفوف</a>
                        <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.edit', $teacher) }}">تعديل</a>
                        <form method="POST" action="{{ route('admin.teachers.status', $teacher) }}" onsubmit="return confirm('هل تريد {{ $teacher->is_active ? 'تعطيل' : 'تفعيل' }} حساب هذا المعلم؟')">
                            @csrf
                            @method('PATCH')
                            <button class="academic-btn {{ $teacher->is_active ? 'academic-btn-danger' : 'academic-btn-primary' }}" type="submit">{{ $teacher->is_active ? 'تعطيل' : 'تفعيل' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="academic-empty">لا يوجد معلمون مطابقون لبحثك.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($teachers->hasPages())<div class="academic-pagination">{{ $teachers->links() }}</div>@endif
</div>
@endsection
