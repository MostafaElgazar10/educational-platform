@extends('layouts.admin')
@section('title', 'إضافة مرحلة دراسية')
@push('styles')<link rel="stylesheet" href="{{ asset('assets/css/admin/academic-management.css') }}?v=1">@endpush
@section('content')
<div class="container py-4 academic-management" dir="rtl">
    <header class="academic-header"><div><h2>إضافة مرحلة دراسية</h2><p>أدخل اسم المرحلة ووصفها الاختياري.</p></div><a class="academic-btn academic-btn-light" href="{{ route('admin.stages.index') }}">العودة للمراحل</a></header>
    @if($errors->any())<div class="academic-alert academic-alert-error"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="academic-form" method="POST" action="{{ route('admin.stages.store') }}">@csrf
        <label for="name">اسم المرحلة <span>*</span></label>
        <input id="name" name="name" value="{{ old('name') }}" maxlength="255" required autofocus placeholder="مثال: المرحلة الابتدائية">
        <label for="description">الوصف</label>
        <textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description') }}</textarea>
        <div class="academic-form-actions"><a class="academic-btn academic-btn-light" href="{{ route('admin.stages.index') }}">إلغاء</a><button class="academic-btn academic-btn-primary" type="submit">حفظ المرحلة</button></div>
    </form>
</div>
@endsection
