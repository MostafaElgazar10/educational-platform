@extends('layouts.admin')

@section('title', 'المراحل الدراسية')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div><h2>المراحل الدراسية</h2><p>إدارة المراحل وتنظيم الصفوف التابعة لكل مرحلة.</p></div>
        <a class="academic-btn academic-btn-primary" href="{{ route('admin.stages.create') }}">+ إضافة مرحلة</a>
    </header>

    @if(session('success')) <div class="academic-alert academic-alert-success" role="status">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="academic-alert academic-alert-error" role="alert">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="academic-alert academic-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="academic-toolbar">
        <strong>{{ $stages->total() }} مرحلة</strong>
        <input type="search" id="academicSearch" placeholder="ابحث باسم المرحلة أو الصف..." aria-label="بحث">
    </div>

    <div class="academic-table-wrap">
        <table class="academic-table">
            <thead><tr><th>المرحلة</th><th>الصفوف التابعة</th><th>عدد الصفوف</th><th>الإجراءات</th></tr></thead>
            <tbody id="academicRows">
            @forelse($stages as $stage)
                <tr>
                    <td><strong>{{ $stage->name }}</strong><small>{{ $stage->description ?: 'بدون وصف' }}</small></td>
                    <td>
                        @forelse($stage->grades as $grade)
                            <span class="academic-chip">{{ $grade->name }}</span>
                        @empty
                            <span class="academic-muted">لا توجد صفوف بعد</span>
                        @endforelse
                    </td>
                    <td>{{ $stage->grades_count }}</td>
                    <td class="academic-actions">
                        <a class="academic-btn academic-btn-light" href="{{ route('admin.stages.edit', $stage) }}">تعديل</a>
                        <form method="POST" action="{{ route('admin.stages.destroy', $stage) }}" onsubmit="return confirm('حذف المرحلة سيحذف الصفوف التابعة لها ويفصل الطلاب عنها. هل تريد المتابعة؟')">
                            @csrf @method('DELETE')
                            <button class="academic-btn academic-btn-danger" type="submit">حذف</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="academic-empty">لا توجد مراحل دراسية حتى الآن.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p id="academicNoResults" class="academic-empty" hidden>لا توجد نتائج مطابقة للبحث.</p>
    </div>
    @if($stages->hasPages()) <div class="academic-pagination">{{ $stages->links() }}</div> @endif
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
