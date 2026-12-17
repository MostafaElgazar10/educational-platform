
<header class="navbar">
    <div class="navbar-container">

        <a href="{{ url('/') }}" class="navbar-brand">
            Educational Platform
        </a>

        <nav class="navbar-links">
            @auth
                <span class="navbar-user">
                    مرحباً، {{ auth()->user()->name }}
                </span>

                @if(auth()->user()->role === 'admin' && auth()->user()->is_active)
                    <details class="admin-notifications-menu">
                        <summary
                            class="admin-notifications-trigger"
                            aria-label="الإشعارات{{ $adminUnreadNotificationsCount > 0 ? '، غير المقروءة: '.$adminUnreadNotificationsCount : '' }}"
                        >
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" />
                            </svg>
                            @if($adminUnreadNotificationsCount > 0)
                                <span class="admin-notifications-count">
                                    {{ $adminUnreadNotificationsCount > 99 ? '99+' : $adminUnreadNotificationsCount }}
                                </span>
                            @endif
                        </summary>

                        <div class="admin-notifications-dropdown">
                            <div class="admin-notifications-dropdown-heading">
                                <strong>الإشعارات</strong>
                                <span>{{ $adminUnreadNotificationsCount }} غير مقروء</span>
                            </div>

                            @forelse($adminNotifications as $notification)
                                <a
                                    class="admin-notification-preview{{ $notification->read_at === null ? ' is-unread' : '' }}"
                                    href="{{ route('admin.notifications.index') }}"
                                >
                                    <strong>
                                        {{ is_string(data_get($notification->data, 'title'))
                                            ? data_get($notification->data, 'title')
                                            : 'إشعار إداري' }}
                                    </strong>
                                    <span>
                                        {{ is_string(data_get($notification->data, 'message'))
                                            ? data_get($notification->data, 'message')
                                            : 'عرض تفاصيل الإشعار' }}
                                    </span>
                                    <time datetime="{{ $notification->created_at?->toIso8601String() }}">
                                        {{ $notification->created_at?->format('Y-m-d H:i') }}
                                    </time>
                                </a>
                            @empty
                                <p class="admin-notifications-empty">لا توجد إشعارات حالياً.</p>
                            @endforelse

                            <a class="admin-notifications-all" href="{{ route('admin.notifications.index') }}">
                                عرض جميع الإشعارات
                            </a>
                        </div>
                    </details>
                @endif

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-logout">
                        تسجيل الخروج
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}">تسجيل الدخول</a>
                <a href="{{ route('register') }}">إنشاء حساب</a>
            @endauth
        </nav>

    </div>
</header>
