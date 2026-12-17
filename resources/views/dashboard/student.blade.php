
@extends('layouts.student')

@section('title', 'لوحة تحكم الطالب')

@section('content')
    <h1 class="page-title">
        مرحباً {{ auth()->user()->name }}
    </h1>

    <div class="dashboard-card">
        <h3>بيانات الطالب</h3>

        <p>
            الاسم: {{ auth()->user()->name }}
        </p>

        <p>
            الصف الدراسي:
            {{ auth()->user()->grade?->name ?? 'لم يتم تحديد الصف' }}
        </p>
    </div>
@endsection
