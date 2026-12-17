
@extends('layouts.auth')

@section('title', 'إنشاء حساب')

@section('content')
<div class="auth-card">

    <h2 class="auth-title">إنشاء حساب طالب</h2>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form">
        @csrf

        <div class="form-group">
            <label for="name">الاسم بالكامل</label>
            <input
                type="text"
                name="name"
                id="name"
                class="form-control"
                value="{{ old('name') }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input
                type="email"
                name="email"
                id="email"
                class="form-control"
                value="{{ old('email') }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="phone">رقم الهاتف</label>
            <input
                type="text"
                name="phone"
                id="phone"
                class="form-control"
                value="{{ old('phone') }}"
            >
        </div>

        <div class="form-group">
            <label for="grade_id">الصف الدراسي</label>
            <select name="grade_id" id="grade_id" class="form-control" required>
                <option value="">اختر الصف الدراسي</option>

                @foreach($grades as $grade)
                    <option
                        value="{{ $grade->id }}"
                        @selected(old('grade_id') == $grade->id)
                    >
                        {{ $grade->stage->name }} - {{ $grade->name }}
                    </option>
                @endforeach
            </select>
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

        <div class="form-group">
            <label for="password_confirmation">تأكيد كلمة المرور</label>
            <input
                type="password"
                name="password_confirmation"
                id="password_confirmation"
                class="form-control"
                required
            >
        </div>

        <button type="submit" class="btn-primary">
            إنشاء الحساب
        </button>
    </form>

    <div class="auth-links">
        لديك حساب بالفعل؟
        <a href="{{ route('login') }}">تسجيل الدخول</a>
    </div>

</div>
@endsection
