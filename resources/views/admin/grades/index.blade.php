@extends('layouts.admin')
@section('title', 'الصفوف الدراسية')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">@endpush
@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header"><div><h2>الصفوف الدراسية</h2><p>إدارة الصفوف وربط كل صف بمرحلته الدراسية.</p></div><a class="academic-btn academic-btn-primary" href="{{ route('admin.grades.create') }}">+ إضافة صف</a></header>
    @if(session('success'))<div class="academic-alert academic-alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="academic-alert academic-alert-error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="academic-alert academic-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="academic-toolbar"><strong>{{ $grades->total() }} صف</strong><input type="search" id="academicSearch" placeholder="ابحث باسم الصف أو المرحلة..." aria-label="بحث"></div>
    <div class="academic-table-wrap">
        <table class="academic-table"><thead><tr><th>الصف</th><th>المرحلة</th><th>المواد المرتبطة</th><th>الطلاب</th><th>الإجراءات</th></tr></thead>
        <tbody id="academicRows">
        @forelse($grades as $grade)
            <tr>
                <td><strong>{{ $grade->name }}</strong><small>{{ $grade->description ?: 'بدون وصف' }}</small></td>
                <td>{{ $grade->stage?->name ?? 'مرحلة غير محددة' }}</td>
                <td>{{ $grade->grade_subjects_count }}</td>
                <td>{{ $grade->students_count }}</td>
                <td class="academic-actions">
                    <a class="academic-btn academic-btn-light" href="{{ route('admin.grades.edit', $grade) }}">تعديل</a>
                    <form method="POST" action="{{ route('admin.grades.destroy', $grade) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذا الصف؟ سيتم إلغاء ربط الطلاب به دون حذف حساباتهم.')">
                        @csrf @method('DELETE')
                        <button class="academic-btn academic-btn-danger" type="submit">حذف</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="academic-empty">لا توجد صفوف دراسية حتى الآن.</td></tr>
        @endforelse
        </tbody></table>
        <p id="academicNoResults" class="academic-empty" hidden>لا توجد نتائج مطابقة للبحث.</p>
    </div>
    @if($grades->hasPages())<div class="academic-pagination">{{ $grades->links() }}</div>@endif
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('academicSearch');
    const rows = Array.from(document.querySelectorAll('#academicRows tr'));
    const empty = document.getElementById('academicNoResults');
    if (!input) return;
    input.addEventListener('input', function () {
        const term = this.value.trim().toLocaleLowerCase();
        let shown = 0;
        rows.forEach(row => {
            const match = row.textContent.toLocaleLowerCase().includes(term);
            row.hidden = !match;
            if (match) shown++;
        });
        empty.hidden = shown !== 0;
    });
});
</script>
@endsection
