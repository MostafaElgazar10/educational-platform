@extends('layouts.admin')

@section('title', 'لوحة مراقبة النشاط')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/activity-dashboard.css') }}?v=1">
@endpush

@section('content')
<div class="activity-dashboard" dir="rtl">
    <header class="activity-dashboard-header">
        <div>
            <span class="activity-dashboard-eyebrow">مركز المتابعة الإدارية</span>
            <h1>لوحة مراقبة النشاط</h1>
            <p>ملخص للعمليات المسجلة ومحاولات الدخول خلال {{ $periodLabel }}.</p>
        </div>

        <form method="GET" action="{{ route('admin.activity-dashboard') }}" class="activity-dashboard-period">
            <label for="activity-period">الفترة</label>
            <select id="activity-period" name="period" onchange="this.form.submit()">
                @foreach($periodOptions as $value => $label)
                    <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript>
                <button type="submit">تطبيق</button>
            </noscript>
        </form>
    </header>

    @if($alerts)
        <section class="activity-dashboard-alerts" aria-label="تنبيهات النشاط">
            @foreach($alerts as $alert)
                <div class="activity-dashboard-alert" role="status">
                    <span class="activity-dashboard-alert-icon" aria-hidden="true">!</span>
                    <p>{{ $alert }}</p>
                </div>
            @endforeach
        </section>
    @else
        <div class="activity-dashboard-clear" role="status">
            لا توجد مؤشرات تنبيه للفترة المحددة.
        </div>
    @endif

    <section class="activity-dashboard-stats" aria-label="إحصائيات النشاط">
        <article class="activity-dashboard-stat activity-dashboard-stat--total">
            <span class="activity-dashboard-stat-label">إجمالي الأنشطة</span>
            <strong>{{ number_format($statistics['total']) }}</strong>
            <small>
                @if($previousTotal === 0)
                    لا نشاط في الفترة السابقة
                @elseif($activityChange > 0)
                    ↑ {{ number_format($activityChange) }}
                    @if($activityChangePercent !== null)
                        ({{ $activityChangePercent }}%)
                    @endif
                    مقارنة بالفترة السابقة
                @elseif($activityChange < 0)
                    ↓ {{ number_format(abs($activityChange)) }}
                    @if($activityChangePercent !== null)
                        ({{ abs($activityChangePercent) }}%)
                    @endif
                    مقارنة بالفترة السابقة
                @else
                    مماثل للفترة السابقة
                @endif
            </small>
        </article>
        <article class="activity-dashboard-stat activity-dashboard-stat--created">
            <span class="activity-dashboard-stat-label">عمليات الإضافة</span>
            <strong>{{ number_format($statistics['created']) }}</strong>
            <small>خلال {{ $periodLabel }}</small>
        </article>
        <article class="activity-dashboard-stat activity-dashboard-stat--updated">
            <span class="activity-dashboard-stat-label">عمليات التعديل</span>
            <strong>{{ number_format($statistics['updated']) }}</strong>
            <small>خلال {{ $periodLabel }}</small>
        </article>
        <article class="activity-dashboard-stat activity-dashboard-stat--deleted">
            <span class="activity-dashboard-stat-label">عمليات الحذف</span>
            <strong>{{ number_format($statistics['deleted']) }}</strong>
            <small>خلال {{ $periodLabel }}</small>
        </article>
        <article class="activity-dashboard-stat activity-dashboard-stat--failed">
            <span class="activity-dashboard-stat-label">محاولات الدخول الفاشلة</span>
            <strong>{{ number_format($statistics['login_failed']) }}</strong>
            <small>لا تُعرض بيانات الاعتماد</small>
        </article>
    </section>

    <section class="activity-dashboard-panel activity-dashboard-trend">
        <div class="activity-dashboard-panel-heading">
            <div>
                <h2>حركة النشاط اليومية</h2>
                <p>عدد الأنشطة حسب اليوم ضمن الفترة المختارة.</p>
            </div>
            <span class="activity-dashboard-period-badge">{{ $periodLabel }}</span>
        </div>

        <div class="activity-dashboard-chart-wrap">
            <svg class="activity-dashboard-line-chart"
                 viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                 role="img"
                 aria-label="مخطط النشاط اليومي خلال {{ $periodLabel }}">
                <title>عدد الأنشطة حسب اليوم</title>
                <desc>يعرض المخطط عدد الأنشطة المسجلة لكل يوم في الفترة المختارة.</desc>
                <line x1="28" y1="18" x2="732" y2="18"></line>
                <line x1="28" y1="73" x2="732" y2="73"></line>
                <line x1="28" y1="128" x2="732" y2="128"></line>
                <line x1="28" y1="184" x2="732" y2="184"></line>
                <polyline points="{{ $chartLine }}"></polyline>
                @foreach($chartPoints as $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3.5">
                        <title>{{ $point['label'] }}: {{ $point['total'] }} نشاط</title>
                    </circle>
                @endforeach
                @foreach($chartLabels as $label)
                    <text x="{{ $label['x'] }}" y="222">{{ $label['label'] }}</text>
                @endforeach
            </svg>
        </div>
    </section>

    <section class="activity-dashboard-analytics">
        <article class="activity-dashboard-panel">
            <div class="activity-dashboard-panel-heading">
                <div>
                    <h2>توزيع العمليات</h2>
                    <p>حسب نوع الحدث</p>
                </div>
            </div>
            @forelse($eventDistribution as $item)
                <div class="activity-dashboard-bar-row">
                    <div class="activity-dashboard-bar-label">
                        <span>{{ $item['label'] }}</span>
                        <strong>{{ number_format($item['total']) }}</strong>
                    </div>
                    <div class="activity-dashboard-bar-track" aria-hidden="true">
                        <span style="width: {{ $item['width'] }}%"></span>
                    </div>
                </div>
            @empty
                <p class="activity-dashboard-empty">لا توجد بيانات لهذه الفترة.</p>
            @endforelse
        </article>

        <article class="activity-dashboard-panel">
            <div class="activity-dashboard-panel-heading">
                <div>
                    <h2>توزيع الأقسام</h2>
                    <p>حسب القسم المسجل في النشاط</p>
                </div>
            </div>
            @forelse($sectionDistribution as $item)
                <div class="activity-dashboard-bar-row">
                    <div class="activity-dashboard-bar-label">
                        <span>{{ $item['label'] }}</span>
                        <strong>{{ number_format($item['total']) }}</strong>
                    </div>
                    <div class="activity-dashboard-bar-track activity-dashboard-bar-track--section" aria-hidden="true">
                        <span style="width: {{ $item['width'] }}%"></span>
                    </div>
                </div>
            @empty
                <p class="activity-dashboard-empty">لا توجد بيانات لهذه الفترة.</p>
            @endforelse
        </article>

        <article class="activity-dashboard-panel activity-dashboard-top-users">
            <div class="activity-dashboard-panel-heading">
                <div>
                    <h2>الأكثر تنفيذاً للعمليات</h2>
                    <p>أعلى 5 مستخدمين في الفترة المحددة</p>
                </div>
            </div>
            @forelse($topUsers as $user)
                <div class="activity-dashboard-bar-row">
                    <div class="activity-dashboard-bar-label">
                        <span>{{ $user['name'] }}</span>
                        <strong>{{ number_format($user['total']) }}</strong>
                    </div>
                    <div class="activity-dashboard-bar-track activity-dashboard-bar-track--users" aria-hidden="true">
                        <span style="width: {{ $user['width'] }}%"></span>
                    </div>
                </div>
            @empty
                <p class="activity-dashboard-empty">لا توجد أنشطة مرتبطة بمستخدمين في هذه الفترة.</p>
            @endforelse
        </article>
    </section>

    <section class="activity-dashboard-panel activity-dashboard-recent">
        <div class="activity-dashboard-panel-heading">
            <div>
                <h2>أحدث الأنشطة</h2>
                <p>آخر 10 عمليات في الفترة المحددة.</p>
            </div>
            <a class="activity-dashboard-view-all" href="{{ $activityLogUrl }}">عرض سجل النشاط</a>
        </div>

        <div class="activity-dashboard-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">المستخدم</th>
                        <th scope="col">العملية</th>
                        <th scope="col">القسم</th>
                        <th scope="col">العنصر</th>
                        <th scope="col">التاريخ والوقت</th>
                        <th scope="col">التفاصيل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentActivities as $entry)
                        @php($activity = $entry['activity'])
                        <tr>
                            <td>{{ $entry['causer_name'] }}</td>
                            <td>
                                <span class="activity-dashboard-event activity-dashboard-event--{{ $entry['event_class'] }}">
                                    {{ $entry['event_label'] }}
                                </span>
                            </td>
                            <td>{{ $entry['section_label'] }}</td>
                            <td class="activity-dashboard-target">{{ $entry['target_label'] }}</td>
                            <td>{{ $activity->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td><a href="{{ $entry['details_url'] }}">عرض التفاصيل</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="activity-dashboard-empty-row">
                                لا توجد أنشطة مسجلة خلال {{ $periodLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
