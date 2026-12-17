@extends('layouts.admin')

@section('title', 'تفاصيل سجل النشاط')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/activity-logs.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 activity-log-page activity-log-detail" dir="rtl">
    <header class="activity-log-header">
        <div>
            <h1>تفاصيل سجل النشاط</h1>
            <p>عرض سجل للقراءة فقط مع إظهار الحقول المسجلة فقط.</p>
        </div>
        <a href="{{ route('admin.activity-logs.index', $filterQuery) }}"
           class="activity-log-button activity-log-button--secondary">
            العودة إلى السجل
        </a>
    </header>

    <section class="activity-log-detail-card">
        <div class="activity-log-detail-top">
            <span class="activity-log-badge activity-log-badge--{{ $eventClass }}">
                {{ $eventLabel }}
            </span>
            <span class="activity-log-detail-id">سجل رقم #{{ $activity->id }}</span>
        </div>

        <dl class="activity-log-meta">
            <div>
                <dt>المستخدم المنفذ</dt>
                <dd>{{ $causerName }}</dd>
            </div>
            <div>
                <dt>القسم</dt>
                <dd>{{ $sectionLabel }}</dd>
            </div>
            <div>
                <dt>العنصر المستهدف</dt>
                <dd>{{ $targetLabel }}</dd>
            </div>
            <div>
                <dt>تاريخ ووقت العملية</dt>
                <dd>{{ $activity->created_at?->format('Y-m-d H:i:s') ?? '—' }}</dd>
            </div>
        </dl>
    </section>

    <section class="activity-log-detail-card activity-log-changes">
        <div class="activity-log-table-heading">
            <div>
                <h2>القيم المسجلة</h2>
                <p>
                    @if($activity->event === 'updated')
                        مقارنة القيم القديمة والجديدة للحقول التي تغيّرت.
                    @elseif($activity->event === 'deleted')
                        البيانات المتاحة قبل حذف العنصر.
                    @elseif($activity->event === 'created')
                        بيانات العنصر عند إنشائه.
                    @elseif($isAuthenticationEvent)
                        حدث مصادقة آمن؛ لا تُعرض بيانات اعتماد أو كلمات مرور.
                    @else
                        تفاصيل الحدث المسجلة.
                    @endif
                </p>
            </div>
        </div>

        @if($fieldRows)
            <div class="activity-log-table-wrap">
                <table class="activity-log-table activity-log-changes-table">
                    <thead>
                        <tr>
                            <th scope="col">الحقل</th>
                            @if($activity->event === 'updated')
                                <th scope="col">القيمة القديمة</th>
                                <th scope="col">القيمة الجديدة</th>
                            @else
                                <th scope="col">القيمة المسجلة</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($fieldRows as $row)
                            <tr>
                                <th scope="row">{{ $row['label'] }}</th>
                                @if($activity->event === 'updated')
                                    <td><pre>{{ $row['old'] }}</pre></td>
                                    <td><pre>{{ $row['new'] }}</pre></td>
                                @else
                                    <td><pre>{{ $row['value'] }}</pre></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="activity-log-empty">
                <strong>لا توجد تفاصيل متاحة لهذا السجل</strong>
                <span>قد تكون بيانات التغييرات فارغة أو غير صالحة أو لا تحتوي حقولاً مسموحاً بعرضها.</span>
            </div>
        @endif
    </section>
</div>
@endsection
