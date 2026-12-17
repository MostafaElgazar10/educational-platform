@extends('layouts.admin')

@section('title', 'إضافة طالب')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div><h2>إضافة طالب جديد</h2><p>إنشاء حساب طالب وربطه بصفه الدراسي.</p></div>
        <a class="academic-btn academic-btn-light" href="{{ route('admin.students.index') }}">العودة للطلاب</a>
    </header>

    @if($errors->any())
        <div class="academic-alert academic-alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form class="academic-form" method="POST" action="{{ route('admin.students.store') }}">
        @csrf
        <label for="name">اسم الطالب <span>*</span></label>
        <input id="name" name="name" value="{{ old('name') }}" required maxlength="255">

        <label for="email">البريد الإلكتروني <span>*</span></label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255">

        <label for="phone">رقم الهاتف</label>
        <input id="phone" name="phone" value="{{ old('phone') }}" maxlength="30">

        <label for="grade_id">الصف الدراسي <span>*</span></label>
        <select id="grade_id" name="grade_id" required>
            <option value="">اختر الصف</option>
            @foreach($grades as $grade)
                <option value="{{ $grade->id }}" @selected(old('grade_id') == $grade->id)>{{ $grade->stage?->name }} - {{ $grade->name }}</option>
            @endforeach
        </select>

        <label for="password">كلمة المرور <span>*</span></label>
        <input id="password" type="password" name="password" required autocomplete="new-password">

        <label for="password_confirmation">تأكيد كلمة المرور <span>*</span></label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <div class="academic-form-actions">
            <button class="academic-btn academic-btn-primary" type="submit">حفظ الطالب</button>
            <a class="academic-btn academic-btn-light" href="{{ route('admin.students.index') }}">إلغاء</a>
        </div>
    </form>
</div>
@endsection
