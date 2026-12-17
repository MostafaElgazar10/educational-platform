
@extends('layouts.admin')

@section('title', 'تعديل المادة')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/subject-edit.css') }}?v=1">
@endpush

@section('content')

<div class="container py-4 academic-page subject-edit-page" dir="rtl">

    {{-- Header --}}
    <div class="subject-edit-header">
        <div>
            <h2>تعديل المادة: {{ $subject->name }}</h2>
            <p>قم بتحديث بيانات المادة والصفوف الدراسية المرتبطة بها.</p>
        </div>

        <a href="{{ route('admin.subjects.index') }}" class="subject-edit-back">
            العودة إلى المواد
        </a>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="subject-edit-alert">
            <strong>يرجى مراجعة الأخطاء التالية:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Edit Form --}}
    <form action="{{ route('admin.subjects.update', $subject) }}"
          method="POST"
          class="subject-edit-form">

        @csrf
        @method('PUT')

        {{-- Subject Information --}}
        <div class="subject-edit-card">

            <div class="subject-edit-section-heading">
                <span class="subject-edit-number">01</span>

                <div>
                    <h3>بيانات المادة</h3>
                    <p>تعديل اسم المادة والوصف الخاص بها.</p>
                </div>
            </div>

            <div class="subject-edit-group">
                <label for="name">
                    اسم المادة <span>*</span>
                </label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $subject->name) }}"
                    placeholder="اسم المادة"
                    maxlength="255"
                    required
                >
            </div>

            <div class="subject-edit-group">
                <label for="description">وصف المادة</label>

                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    placeholder="وصف مختصر للمادة..."
                >{{ old('description', $subject->description) }}</textarea>
            </div>

        </div>

        {{-- Grades --}}
        <div class="subject-edit-card">

            <div class="subject-edit-section-heading">
                <span class="subject-edit-number">02</span>

                <div>
                    <h3>الصفوف الدراسية</h3>
                    <p>حدد الصفوف المرتبطة بالمادة بعد التعديل.</p>
                </div>
            </div>

            <div class="subject-edit-info">
                يمكنك الاحتفاظ بالصفوف الحالية أو تغييرها حسب الحاجة.
            </div>

            @php
                $selectedGrades = old(
                    'grade_ids',
                    $subject->grades->pluck('id')->toArray()
                );

                $selectedGrades = array_map('strval', $selectedGrades);
            @endphp

            <div class="subject-edit-grades">

                @forelse($grades as $grade)

                    <label class="subject-edit-grade-option">

                        <input
                            type="checkbox"
                            name="grade_ids[]"
                            value="{{ $grade->id }}"
                            {{ in_array((string) $grade->id, $selectedGrades, true) ? 'checked' : '' }}
                        >

                        <span class="subject-edit-checkbox"></span>

                        <span class="subject-edit-grade-details">
                            <strong>{{ $grade->name }}</strong>

                            <small>
                                {{ $grade->stage->name ?? 'مرحلة غير محددة' }}
                            </small>
                        </span>

                    </label>

                @empty

                    <div class="subject-edit-empty">
                        لا توجد صفوف دراسية متاحة حاليًا.
                    </div>

                @endforelse

            </div>

        </div>

        {{-- Actions --}}
        <div class="subject-edit-actions">

            <a href="{{ route('admin.subjects.index') }}"
               class="subject-edit-cancel">
                إلغاء
            </a>

            <button type="submit"
                    class="subject-edit-submit"
                    @if($grades->isEmpty()) disabled @endif>
                حفظ التعديلات
            </button>

        </div>

    </form>

</div>

@endsection
