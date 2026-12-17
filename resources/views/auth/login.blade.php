
@extends('layouts.auth')

@section('title', 'تسجيل الدخول')

@section('content')
<div class="auth-card">

    <h2 class="auth-title">تسجيل الدخول</h2>

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input
                type="email"
                name="email"
                id="email"
                class="form-control"
                value="{{ old('email') }}"
                required
                autofocus
            >
        </div>

        <div class="form-group">
            <label for="password">كلمة المرور</label>
            <input
                type="password"
                name="password"
                id="password"
                class="form-control"
                required
            >
        </div>

        <button type="submit" class="btn-primary">
            تسجيل الدخول
        </button>
    </form>

    <div class="auth-links">
        ليس لديك حساب؟
        <a href="{{ route('register') }}">إنشاء حساب جديد</a>
    </div>

</div>
@endsection
