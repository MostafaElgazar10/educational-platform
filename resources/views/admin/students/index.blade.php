@extends('layouts.admin')

@section('title', 'إدارة الطلاب')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div>
            <h2>إدارة الطلاب</h2>
            <p>عرض حسابات الطلاب وإدارة بياناتهم وحالة حساباتهم.</p>
        </div>
        <a class="academic-btn academic-btn-primary" href="{{ route('admin.students.create') }}">+ إضافة طالب</a>
    </header>

    @if(session('success'))<div class="academic-alert academic-alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="academic-alert academic-alert-error" role="alert">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('admin.students.index') }}" class="academic-form" style="max-width:none;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));align-items:end;margin-bottom:18px">
        <div>
            <label for="search">بحث</label>
            <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="الاسم أو البريد أو الهاتف">
        </div>
        <div>
            <label for="stage_id">المرحلة</label>
            <select id="stage_id" name="stage_id">
                <option value="">كل المراحل</option>
                @foreach($stages as $stage)
                    <option value="{{ $stage->id }}" @selected(request('stage_id') == $stage->id)>{{ $stage->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="grade_id">الصف</label>
            <select id="grade_id" name="grade_id">
                <option value="">كل الصفوف</option>
                @foreach($grades as $grade)
                    <option value="{{ $grade->id }}" @selected(request('grade_id') == $grade->id)>{{ $grade->stage?->name }} - {{ $grade->name }}</option>
                @endforeach
            </select>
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
            <a class="academic-btn academic-btn-light" href="{{ route('admin.students.index') }}">مسح الفلاتر</a>
        </div>
    </form>

    <div class="academic-toolbar">
        <strong>{{ $students->total() }} طالب</strong>
        <span class="academic-muted">يتم الاحتفاظ بحساب الطالب ونتائجه عند تعطيله.</span>
    </div>

    <div class="academic-table-wrap">
        <table class="academic-table">
            <thead><tr><th>الطالب</th><th>الهاتف</th><th>المرحلة والصف</th><th>نتائج الامتحانات</th><th>الحالة</th><th>الإجراءات</th></tr></thead>
            <tbody>
            @forelse($students as $student)
                <tr>
                    <td><strong>{{ $student->name }}</strong><small>{{ $student->email }}</small></td>
                    <td>{{ $student->phone ?: '—' }}</td>
                    <td>{{ $student->grade?->stage?->name ?? 'غير محددة' }} / {{ $student->grade?->name ?? 'غير محدد' }}</td>
                    <td>{{ $student->exam_results_count }}</td>
                    <td>
                        @if($student->is_active)
                            <span class="academic-chip">مفعل</span>
                        @else
                            <span class="academic-chip" style="background:#fff0f0;color:#a32626">معطل</span>
                        @endif
                    </td>
                    <td class="academic-actions">
                        <a class="academic-btn academic-btn-light" href="{{ route('admin.students.edit', $student) }}">تعديل</a>
                        <form method="POST" action="{{ route('admin.students.status', $student) }}" onsubmit="return confirm('هل تريد {{ $student->is_active ? 'تعطيل' : 'تفعيل' }} حساب هذا الطالب؟')">
                            @csrf
                            @method('PATCH')
                            <button class="academic-btn {{ $student->is_active ? 'academic-btn-danger' : 'academic-btn-primary' }}" type="submit">{{ $student->is_active ? 'تعطيل' : 'تفعيل' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="academic-empty">لا يوجد طلاب مطابقون لبحثك.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())<div class="academic-pagination">{{ $students->links() }}</div>@endif
</div>
@endsection
