@extends('layouts.admin')

@section('title', 'إدارة المواد الدراسية')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/subjects.css') }}?v=8">
@endpush

@section('content')

<div class="container py-4 subjects-page" dir="rtl">

    {{-- ============ Header ============ --}}
    <header class="sj-header">
        <div class="sj-header__text">
            <h2 class="sj-title">المواد الدراسية</h2>
            <p class="sj-subtitle">أضف المواد واربطها بالصفوف التي تُدرَّس فيها.</p>
        </div>

        <a href="{{ route('admin.subjects.create') }}" class="sj-btn-add">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <span>إضافة مادة جديدة</span>
        </a>
    </header>

    {{-- ============ Messages ============ --}}
    @if(session('success'))
        <div class="sj-alert sj-alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="sj-alert sj-alert--danger" role="alert">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="sj-alert sj-alert--danger" role="alert">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ============ List ============ --}}
    <section class="sj-panel">

        <div class="sj-toolbar">
            <div class="sj-toolbar__count">
                <strong>{{ $subjects->total() }}</strong>
                <span>مادة</span>
            </div>

            <label class="sj-search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                </svg>
                <input type="search" id="sjSearch" placeholder="ابحث باسم المادة أو الصف"
                       aria-label="بحث في المواد">
            </label>
        </div>

        <div class="sj-head" aria-hidden="true">
            <span>المادة</span>
            <span>الصفوف المرتبطة</span>
            <span>الإجراءات</span>
        </div>

        <ul class="sj-list" id="sjList">
            @forelse($subjects as $subject)
                <li class="sj-row">

                    {{-- المادة --}}
                    <div class="sj-cell sj-cell--subject">
                        <span class="sj-index">{{ $subjects->firstItem() + $loop->index }}</span>
                        <div>
                            <h3 class="sj-name">{{ $subject->name }}</h3>
                            <p class="sj-desc">{{ $subject->description ?: 'بدون وصف' }}</p>
                        </div>
                    </div>

                    {{-- الصفوف --}}
                    <div class="sj-cell sj-cell--grades">
                        @forelse($subject->grades as $grade)
                            <span class="sj-chip">{{ $grade->name }}</span>
                        @empty
                            <span class="sj-empty-inline">لم تُربط بأي صف</span>
                        @endforelse

                        @if($subject->grades->count())
                            <span class="sj-total" title="عدد الصفوف">{{ $subject->grades->count() }} صفوف</span>
                        @endif
                    </div>

                    {{-- الإجراءات --}}
                    <div class="sj-cell sj-cell--actions">
                        <a href="{{ route('admin.subjects.edit', $subject) }}" class="sj-action sj-action--edit">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                            </svg>
                            تعديل
                        </a>

                        <form action="{{ route('admin.subjects.destroy', $subject) }}" method="POST"
                              onsubmit="return confirm('هل أنت متأكد من حذف المادة: {{ $subject->name }} ؟')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="sj-action sj-action--delete">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m6 6 1 14h10l1-14"/>
                                </svg>
                                حذف
                            </button>
                        </form>
                    </div>

                </li>
            @empty
                <li class="sj-empty">
                    <p>لا توجد مواد دراسية حتى الآن.</p>
                    <a href="{{ route('admin.subjects.create') }}" class="sj-btn-add sj-btn-add--sm">
                        أضف أول مادة
                    </a>
                </li>
            @endforelse
        </ul>

        <p class="sj-no-results" id="sjNoResults" hidden>لا توجد نتائج مطابقة للبحث.</p>

        @if($subjects->hasPages())
            <div class="sj-footer">
                {{ $subjects->links() }}
            </div>
        @endif

    </section>

</div>

<script>
    // بحث فوري داخل الصفحة الحالية
    (function () {
        var input = document.getElementById('sjSearch');
        var rows  = document.querySelectorAll('#sjList .sj-row');
        var empty = document.getElementById('sjNoResults');
        if (!input) return;

        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var visible = 0;
            rows.forEach(function (row) {
                var show = row.textContent.toLowerCase().indexOf(q) !== -1;
                row.hidden = !show;
                if (show) visible++;
            });
            empty.hidden = visible !== 0 || rows.length === 0;
        });
    })();
</script>

@endsection