@extends('layouts.admin')

@section('title', 'الإشعارات الإدارية')

@section('content')
    <section class="admin-notifications-page" dir="rtl">
        <header class="admin-notifications-page-header">
            <div>
                <span class="admin-notifications-eyebrow">مركز المتابعة</span>
                <h1>الإشعارات الإدارية</h1>
                <p>أحدث الإشعارات الموجهة إلى حسابك الإداري.</p>
            </div>

            @if($unreadCount > 0)
                <form action="{{ route('admin.notifications.read-all') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button class="admin-notifications-mark-all" type="submit">
                        تعليم الكل كمقروء
                    </button>
                </form>
            @endif
        </header>

        <div class="admin-notifications-summary">
            <span>غير المقروءة</span>
            <strong>{{ number_format($unreadCount) }}</strong>
        </div>

        @if($notifications->isEmpty())
            <div class="admin-notifications-empty-state" role="status">
                <span class="admin-notifications-empty-icon" aria-hidden="true">✓</span>
                <h2>لا توجد إشعارات حالياً</h2>
                <p>ستظهر هنا الإشعارات الإدارية الموجهة إلى حسابك.</p>
            </div>
        @else
            <div class="admin-notifications-list">
                @foreach($notifications as $notification)
                    @php
                        $title = data_get($notification->data, 'title');
                        $message = data_get($notification->data, 'message');
                        $type = data_get($notification->data, 'type');
                        $title = is_string($title) && trim($title) !== '' ? $title : 'إشعار إداري';
                        $message = is_string($message) ? $message : '';
                        $type = is_string($type) && trim($type) !== '' ? $type : 'عام';
                    @endphp

                    <article class="admin-notification-card{{ $notification->read_at === null ? ' is-unread' : '' }}">
                        <div class="admin-notification-card-indicator" aria-hidden="true"></div>
                        <div class="admin-notification-card-content">
                            <div class="admin-notification-card-heading">
                                <span class="admin-notification-type">{{ $type }}</span>
                                <time datetime="{{ $notification->created_at?->toIso8601String() }}">
                                    {{ $notification->created_at?->format('Y-m-d H:i') }}
                                </time>
                            </div>
                            <h2>{{ $title }}</h2>
                            @if($message !== '')
                                <p>{{ $message }}</p>
                            @endif
                        </div>

                        <div class="admin-notification-card-action">
                            @if($notification->read_at === null)
                                <form
                                    action="{{ route('admin.notifications.read', $notification->id) }}"
                                    method="POST"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit">تعليم كمقروء</button>
                                </form>
                            @else
                                <span class="admin-notification-read-label">مقروء</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="admin-notifications-pagination">
                {{ $notifications->links() }}
            </div>
        @endif
    </section>
@endsection
