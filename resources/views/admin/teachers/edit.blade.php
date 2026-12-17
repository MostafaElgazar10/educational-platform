@extends('layouts.admin')

@section('title', 'تعديل بيانات المعلم')

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header">
        <div><h2>تعديل بيانات المعلم</h2><p>تعديل بيانات {{ $teacher->name }} دون تغيير دوره أو محتواه التعليمي.</p></div>
        <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.index') }}">العودة للمعلمين</a>
    </header>

    @if($errors->any())
        <div class="academic-alert academic-alert-error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form class="academic-form" method="POST" action="{{ route('admin.teachers.update', $teacher) }}">
        @csrf
        @method('PUT')

        <label for="name">اسم المعلم <span>*</span></label>
        <input id="name" name="name" value="{{ old('name', $teacher->name) }}" required maxlength="255">

        <label for="email">البريد الإلكتروني <span>*</span></label>
        <input id="email" type="email" name="email" value="{{ old('email', $teacher->email) }}" required maxlength="255">

        <label for="phone">رقم الهاتف</label>
        <input id="phone" name="phone" value="{{ old('phone', $teacher->phone) }}" maxlength="30">

        <label for="password">كلمة مرور جديدة (اختياري)</label>
        <input id="password" type="password" name="password" autocomplete="new-password" placeholder="اتركها فارغة للاحتفاظ بكلمة المرور الحالية">

        <label for="password_confirmation">تأكيد كلمة المرور الجديدة</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password">

        <div class="academic-form-actions">
            <button class="academic-btn academic-btn-primary" type="submit">حفظ التعديلات</button>
            <a class="academic-btn academic-btn-light" href="{{ route('admin.teachers.index') }}">إلغاء</a>
        </div>
    </form>
</div>
@endsection
