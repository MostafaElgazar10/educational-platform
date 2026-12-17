
@extends('layouts.teacher')

@section('title', 'لوحة تحكم المعلم')

@section('content')
    <h1 class="page-title">
        مرحباً أستاذ {{ auth()->user()->name }}
    </h1>

    <div class="dashboard-card">
        <h3>لوحة تحكم المعلم</h3>
        <p>من هنا يمكنك إدارة الكتب والامتحانات ومتابعة الطلاب.</p>
    </div>
@endsection
