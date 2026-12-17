<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Educational Platform')</title>

    <meta name="description" content="@yield('description', 'منصة تعليمية متكاملة')">

    {{-- CSS Files --}}
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/responsive.css') }}">
    @auth
        @if(auth()->user()->role === 'admin' && auth()->user()->is_active)
            <link rel="stylesheet" href="{{ asset('assets/css/admin/notifications.css') }}">
        @endif
    @endauth

    @stack('styles')
</head>

<body>

    {{-- Navbar --}}
    @include('components.navbar')

    <div class="app-wrapper">

        {{-- Sidebar --}}
        @hasSection('sidebar')
            <aside class="app-sidebar">
                @yield('sidebar')
            </aside>
        @endif

        {{-- Main Content --}}
        <main class="app-content">

            @include('components.alert')

            @yield('content')

        </main>

    </div>

    {{-- Footer --}}
    @include('components.footer')

    {{-- JavaScript Files --}}
    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    <script src="{{ asset('assets/js/dashboard.js') }}" defer></script>

    @stack('scripts')

</body>
</html>