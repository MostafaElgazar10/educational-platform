
@extends('layouts.admin')

@section('title', 'إضافة مادة جديدة')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/subject-create.css') }}?v=1">
@endpush

@section('content')

<div class="container py-4 academic-page subject-form-page" dir="rtl">

    {{-- Page Header --}}
    <div class="subject-form-header">
        <div>
            <h2>إضافة مادة جديدة</h2>
            <p>أدخل بيانات المادة وحدد الصفوف الدراسية المرتبطة بها.</p>
        </div>

        <a href="{{ route('admin.subjects.index') }}" class="subject-back-btn">
            العودة إلى المواد
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="subject-form-alert">
            <strong>يرجى مراجعة البيانات التالية:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Create Form --}}
    <form action="{{ route('admin.subjects.store') }}"
          method="POST"
          class="subject-form">

        @csrf

        <div class="subject-form-card">

            <div class="subject-section-heading">
                <span class="subject-section-number">01</span>
                <div>
                    <h3>بيانات المادة</h3>
                    <p>أدخل الاسم والوصف الخاص بالمادة الدراسية.</p>
                </div>
            </div>

            <div class="subject-form-group">
                <label for="name">
                    اسم المادة <span>*</span>
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="مثال: الرياضيات"
                    maxlength="255"
                    required
                >
            </div>

            <div class="subject-form-group">
                <label for="description">وصف المادة</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="اكتب وصفًا مختصرًا للمادة..."
                >{{ old('description') }}</textarea>
            </div>

        </div>

        <div class="subject-form-card">

            <div class="subject-section-heading">
                <span class="subject-section-number">02</span>
                <div>
                    <h3>الصفوف الدراسية</h3>
                    <p>اختر الصفوف التي ستُدرّس فيها هذه المادة.</p>
                </div>
            </div>

            <div class="subject-selection-info">
                يجب اختيار صف دراسي واحد على الأقل.
            </div>

            <div class="subject-grades-grid">

                @forelse($grades as $grade)

                    <label class="subject-grade-option">

                        <input
                            type="checkbox"
                            name="grade_ids[]"
                            value="{{ $grade->id }}"
                            {{ in_array($grade->id, old('grade_ids', [])) ? 'checked' : '' }}
                        >

                        <span class="subject-grade-check"></span>

                        <span class="subject-grade-details">
                            <strong>{{ $grade->name }}</strong>

                            <small>
                                {{ $grade->stage->name ?? 'مرحلة غير محددة' }}
                            </small>
                        </span>

                    </label>

                @empty

                    <div class="subject-empty-grades">
                        لا توجد صفوف دراسية متاحة حاليًا.
                    </div>

                @endforelse

            </div>

        </div>

        {{-- Actions --}}
        <div class="subject-form-actions">

            <a href="{{ route('admin.subjects.index') }}"
               class="subject-cancel-btn">
                إلغاء
            </a>

            <button type="submit" class="subject-submit-btn"
                    @if($grades->isEmpty()) disabled @endif>
                حفظ المادة
            </button>

        </div>

    </form>

</div>

@endsection
