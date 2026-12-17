
@extends('layouts.admin')

@section('title', 'لوحة تحكم المدير')

@section('content')
    <h1 class="page-title">
        مرحباً {{ auth()->user()->name }}
    </h1>

    <div class="dashboard-card">
        <h3>لوحة تحكم المدير</h3>
        <p>من هنا يمكنك إدارة المنصة التعليمية بالكامل.</p>
    </div>
@endsection
