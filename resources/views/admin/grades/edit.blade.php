@extends('layouts.admin')
@section('title', 'تعديل صف دراسي')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">@endpush
@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header"><div><h2>تعديل الصف: {{ $grade->name }}</h2><p>تغيير بيانات الصف أو نقله إلى مرحلة أخرى.</p></div><a class="academic-btn academic-btn-light" href="{{ route('admin.grades.index') }}">العودة للصفوف</a></header>
    @if($errors->any())<div class="academic-alert academic-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="academic-form" method="POST" action="{{ route('admin.grades.update', $grade) }}">@csrf @method('PUT')
        <label for="stage_id">المرحلة الدراسية <span>*</span></label>
        <select id="stage_id" name="stage_id" required>@foreach($stages as $stage)<option value="{{ $stage->id }}" @selected(old('stage_id', $grade->stage_id) == $stage->id)>{{ $stage->name }}</option>@endforeach</select>
        <label for="name">اسم الصف <span>*</span></label>
        <input id="name" name="name" value="{{ old('name', $grade->name) }}" maxlength="255" required>
        <label for="description">الوصف</label>
        <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $grade->description) }}</textarea>
        <div class="academic-form-actions"><a class="academic-btn academic-btn-light" href="{{ route('admin.grades.index') }}">إلغاء</a><button class="academic-btn academic-btn-primary" type="submit">حفظ التعديلات</button></div>
    </form>
</div>
@endsection
