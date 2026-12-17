@extends('layouts.admin')
@section('title', 'إضافة صف دراسي')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">@endpush
@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header"><div><h2>إضافة صف دراسي</h2><p>اختر المرحلة التابعة للصف ثم أدخل اسمه.</p></div><a class="academic-btn academic-btn-light" href="{{ route('admin.grades.index') }}">العودة للصفوف</a></header>
    @if($errors->any())<div class="academic-alert academic-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($stages->isEmpty())<div class="academic-alert academic-alert-error">يجب إضافة مرحلة دراسية أولًا قبل إضافة الصفوف. <a href="{{ route('admin.stages.create') }}">إضافة مرحلة</a></div>@endif
    <form class="academic-form" method="POST" action="{{ route('admin.grades.store') }}">@csrf
        <label for="stage_id">المرحلة الدراسية <span>*</span></label>
        <select id="stage_id" name="stage_id" required><option value="">اختر المرحلة</option>@foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(old('stage_id') == $stage->id)>{{ $stage->name }}</option>@endforeach</select>
        <label for="name">اسم الصف <span>*</span></label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required placeholder="مثال: الصف الأول">
        <label for="description">الوصف</label>
        <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description') }}</textarea>
        <div class="academic-form-actions"><a class="academic-btn academic-btn-light" href="{{ route('admin.grades.index') }}">إلغاء</a><button class="academic-btn academic-btn-primary" type="submit" @disabled($stages->isEmpty())>حفظ الصف</button></div>
    </form>
</div>
@endsection
