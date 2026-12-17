@extends('layouts.admin')

@section('title', 'سجل النشاط')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/activity-logs.css') }}?v=1">
@endpush

@section('content')
<div class="container py-4 activity-log-page" dir="rtl">
    <header class="activity-log-header">
        <div>
            <h1>سجل النشاط</h1>
            <p>متابعة عمليات الإدارة والتغييرات المهمة في المنصة التعليمية.</p>
        </div>
    </header>

    @if($errors->any())
        <div class="activity-log-alert" role="alert">
            <strong>تعذر تطبيق بعض الفلاتر:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="activity-log-stats" aria-label="إحصائيات سجل النشاط">
        <article class="activity-log-stat activity-log-stat--total">
            <span>إجمالي الأنشطة</span>
            <strong>{{ number_format($statistics['total']) }}</strong>
        </article>
        <article class="activity-log-stat activity-log-stat--created">
            <span>عمليات الإضافة</span>
            <strong>{{ number_format($statistics['created']) }}</strong>
        </article>
        <article class="activity-log-stat activity-log-stat--updated">
            <span>عمليات التعديل</span>
            <strong>{{ number_format($statistics['updated']) }}</strong>
        </article>
        <article class="activity-log-stat activity-log-stat--deleted">
            <span>عمليات الحذف</span>
            <strong>{{ number_format($statistics['deleted']) }}</strong>
        </article>
    </section>

    <section class="activity-log-filters">
        <div class="activity-log-section-heading">
            <div>
                <h2>البحث والتصفية</h2>
                <p>تُطبّق الفلاتر على الإحصائيات والنتائج معاً.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="activity-log-filter-form">
            <label>
                <span>اسم المستخدم</span>
                <input type="search" name="user" value="{{ $filters['user'] ?? '' }}"
                       maxlength="100" placeholder="ابحث باسم المنفذ">
            </label>

            <label>
                <span>المادة أو الكتاب</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                       maxlength="150" placeholder="ابحث باسم العنصر">
            </label>

            <label>
                <span>نوع العملية</span>
                <select name="event">
                    <option value="">كل العمليات</option>
                    @foreach($events as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['event'] ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>القسم</span>
                <select name="section">
                    <option value="">كل الأقسام</option>
                    @foreach($sections as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['section'] ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                <span>من تاريخ</span>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}">
            </label>

            <label>
                <span>إلى تاريخ</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}">
            </label>

            <div class="activity-log-filter-actions">
                <button type="submit" class="activity-log-button activity-log-button--primary">تطبيق الفلاتر</button>
                <a href="{{ route('admin.activity-logs.index') }}" class="activity-log-button activity-log-button--secondary">
                    مسح الفلاتر
                </a>
            </div>
        </form>
    </section>

    <section class="activity-log-table-card">
        <div class="activity-log-table-heading">
            <div>
                <h2>الأنشطة المسجلة</h2>
                <p>تُعرض أحدث العمليات أولاً.</p>
            </div>
            <span class="activity-log-count">{{ number_format($activities->total()) }} سجل</span>
        </div>

        <div class="activity-log-table-wrap">
            <table class="activity-log-table">
                <thead>
                    <tr>
                        <th scope="col">رقم السجل</th>
                        <th scope="col">المستخدم</th>
                        <th scope="col">العملية</th>
                        <th scope="col">القسم</th>
                        <th scope="col">العنصر</th>
                        <th scope="col">تاريخ العملية</th>
                        <th scope="col">التفاصيل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $entry)
                        @php($activity = $entry['activity'])
                        <tr>
                            <td class="activity-log-id">#{{ $activity->id }}</td>
                            <td>{{ $entry['causer_name'] }}</td>
                            <td>
                                <span class="activity-log-badge activity-log-badge--{{ $entry['event_class'] }}">
                                    {{ $entry['event_label'] }}
                                </span>
                            </td>
                            <td>{{ $entry['section_label'] }}</td>
                            <td class="activity-log-target">{{ $entry['target_label'] }}</td>
                            <td class="activity-log-date">
                                {{ $activity->created_at?->format('Y-m-d H:i') ?? '—' }}
                            </td>
                            <td>
                                <a class="activity-log-details-link"
                                   href="{{ route('admin.activity-logs.show', ['activityLog' => $activity->id] + $filterQuery) }}">
                                    عرض التفاصيل
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="activity-log-empty">
                                    <strong>لا توجد أنشطة مطابقة</strong>
                                    <span>جرّب تغيير الفلاتر أو مسحها لعرض جميع السجلات.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($activities->hasPages())
            <div class="activity-log-pagination">
                {{ $activities->links() }}
            </div>
        @endif
    </section>
</div>
@endsection
