<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    private const SECTIONS = [
        'students' => 'الطلاب',
        'teachers' => 'المعلمون',
        'stages' => 'المراحل الدراسية',
        'grades' => 'الصفوف الدراسية',
        'subjects' => 'المواد الدراسية',
        'books' => 'الكتب',
        'exams' => 'الامتحانات',
        'users' => 'المستخدمون',
        'roles' => 'تغييرات الأدوار',
        'grade_subjects' => 'ربط المواد بالصفوف',
        'authentication' => 'تسجيل الدخول والخروج',
    ];

    private const EVENTS = [
        'created' => 'إضافة',
        'updated' => 'تعديل',
        'deleted' => 'حذف',
        'attached' => 'ربط',
        'detached' => 'إلغاء ربط',
        'login_succeeded' => 'دخول ناجح',
        'login_failed' => 'فشل الدخول',
        'logout' => 'تسجيل خروج',
    ];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'user' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:150'],
            'event' => ['nullable', Rule::in(array_keys(self::EVENTS))],
            'section' => ['nullable', Rule::in(array_keys(self::SECTIONS))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $query = $this->filteredActivities($filters);
        $statistics = (clone $query)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN event = 'created' THEN 1 ELSE 0 END) AS created")
            ->selectRaw("SUM(CASE WHEN event = 'updated' THEN 1 ELSE 0 END) AS updated")
            ->selectRaw("SUM(CASE WHEN event = 'deleted' THEN 1 ELSE 0 END) AS deleted")
            ->first();

        $activities = $query
            ->with(['causer', 'subject'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Activity $activity): array => [
                'activity' => $activity,
                'causer_name' => $this->causerName($activity),
                'section_label' => $this->sectionLabel($activity->log_name),
                'event_label' => $this->eventLabel($activity->event),
                'event_class' => array_key_exists($activity->event, self::EVENTS)
                    ? $activity->event
                    : 'unknown',
                'target_label' => $this->targetLabel($activity),
            ]);

        $statistics = [
            'total' => (int) ($statistics->total ?? 0),
            'created' => (int) ($statistics->created ?? 0),
            'updated' => (int) ($statistics->updated ?? 0),
            'deleted' => (int) ($statistics->deleted ?? 0),
        ];

        $filterQuery = array_filter(
            $filters,
            static fn (mixed $value): bool => $value !== null && $value !== '',
        );
        $sections = self::SECTIONS;
        $events = self::EVENTS;

        return view('admin.activity-logs.index', compact(
            'activities',
            'filters',
            'filterQuery',
            'statistics',
            'sections',
            'events',
        ));
    }

    public function show(Activity $activityLog)
    {
        $activityLog->load(['causer', 'subject']);

        return view('admin.activity-logs.show', [
            'activity' => $activityLog,
            'causerName' => $this->causerName($activityLog),
            'eventLabel' => $this->eventLabel($activityLog->event),
            'sectionLabel' => $this->sectionLabel($activityLog->log_name),
            'eventClass' => array_key_exists($activityLog->event, self::EVENTS)
                ? $activityLog->event
                : 'unknown',
            'targetLabel' => $this->targetLabel($activityLog),
            'fieldRows' => $this->fieldRows($activityLog),
            'isAuthenticationEvent' => $activityLog->log_name === 'authentication',
            'filterQuery' => array_filter(
                request()->only(['user', 'search', 'event', 'section', 'from', 'to']),
                static fn (mixed $value): bool => $value !== null && $value !== '',
            ),
        ]);
    }

    public function dashboard(Request $request)
    {
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['today', '7days', '30days', 'month'])],
        ]);

        $period = $validated['period'] ?? '30days';
        $now = CarbonImmutable::now();
        $start = match ($period) {
            'today' => $now->startOfDay(),
            '7days' => $now->startOfDay()->subDays(6),
            'month' => $now->startOfMonth(),
            default => $now->startOfDay()->subDays(29),
        };
        $periodLabels = [
            'today' => 'اليوم',
            '7days' => 'آخر 7 أيام',
            '30days' => 'آخر 30 يوماً',
            'month' => 'هذا الشهر',
        ];
        $periodLabel = $periodLabels[$period];
        $periodQuery = Activity::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $now);

        $statisticsRow = (clone $periodQuery)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN event = 'created' THEN 1 ELSE 0 END) AS created")
            ->selectRaw("SUM(CASE WHEN event = 'updated' THEN 1 ELSE 0 END) AS updated")
            ->selectRaw("SUM(CASE WHEN event = 'deleted' THEN 1 ELSE 0 END) AS deleted")
            ->selectRaw("SUM(CASE WHEN event = 'login_failed' THEN 1 ELSE 0 END) AS login_failed")
            ->first();

        $statistics = [
            'total' => (int) ($statisticsRow->total ?? 0),
            'created' => (int) ($statisticsRow->created ?? 0),
            'updated' => (int) ($statisticsRow->updated ?? 0),
            'deleted' => (int) ($statisticsRow->deleted ?? 0),
            'login_failed' => (int) ($statisticsRow->login_failed ?? 0),
        ];

        $periodDuration = max(1, (int) $start->diffInSeconds($now));
        $previousStart = $start->subSeconds($periodDuration);
        $previousTotal = Activity::query()
            ->where('created_at', '>=', $previousStart)
            ->where('created_at', '<', $start)
            ->count();
        $activityChange = $statistics['total'] - $previousTotal;
        $activityChangePercent = $previousTotal > 0
            ? (int) round(($activityChange / $previousTotal) * 100)
            : null;

        $dailyCounts = (clone $periodQuery)
            ->selectRaw('DATE(created_at) AS activity_date, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'activity_date');
        $daysInPeriod = (int) $start->startOfDay()->diffInDays($now->startOfDay()) + 1;
        $dailySeries = [];

        for ($day = 0; $day < $daysInPeriod; $day++) {
            $date = $start->startOfDay()->addDays($day);
            $dailySeries[] = [
                'label' => $date->format('d/m'),
                'total' => (int) $dailyCounts->get($date->toDateString(), 0),
            ];
        }

        $maxDaily = max(1, max(array_column($dailySeries, 'total')));
        $chartWidth = 760;
        $chartHeight = 240;
        $chartLeft = 28;
        $chartRight = 732;
        $chartTop = 18;
        $chartBottom = 184;
        $chartPoints = [];

        foreach ($dailySeries as $index => $day) {
            $x = $chartLeft + ($index * (($chartRight - $chartLeft) / max(1, count($dailySeries) - 1)));
            $y = $chartBottom - (($day['total'] / $maxDaily) * ($chartBottom - $chartTop));
            $chartPoints[] = $day + [
                'x' => round($x, 2),
                'y' => round($y, 2),
            ];
        }

        $chartLine = implode(' ', array_map(
            static fn (array $point): string => $point['x'].','.$point['y'],
            $chartPoints,
        ));
        $chartLabelIndexes = array_unique([
            0,
            (int) floor((count($chartPoints) - 1) / 2),
            count($chartPoints) - 1,
        ]);
        $chartLabels = array_map(
            static fn (int $index): array => [
                'x' => $chartPoints[$index]['x'],
                'label' => $chartPoints[$index]['label'],
            ],
            $chartLabelIndexes,
        );

        $eventDistribution = (clone $periodQuery)
            ->select('event')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('event')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Activity $activity): array => [
                'label' => $this->eventLabel($activity->event),
                'total' => (int) $activity->total,
            ]);
        $maxEventCount = max(1, (int) $eventDistribution->max('total'));
        $eventDistribution = $eventDistribution
            ->map(fn (array $item): array => $item + [
                'width' => (int) round(($item['total'] / $maxEventCount) * 100),
            ]);

        $sectionDistribution = (clone $periodQuery)
            ->select('log_name')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('log_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (Activity $activity): array => [
                'label' => $this->sectionLabel($activity->log_name),
                'total' => (int) $activity->total,
            ]);
        $maxSectionCount = max(1, (int) $sectionDistribution->max('total'));
        $sectionDistribution = $sectionDistribution
            ->map(fn (array $item): array => $item + [
                'width' => (int) round(($item['total'] / $maxSectionCount) * 100),
            ]);

        $topUsers = (clone $periodQuery)
            ->where('causer_type', (new User)->getMorphClass())
            ->whereNotNull('causer_id')
            ->select('causer_id')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('causer_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();
        $topUserNames = User::query()
            ->whereIn('id', $topUsers->pluck('causer_id'))
            ->pluck('name', 'id');
        $maxUserCount = max(1, (int) $topUsers->max('total'));
        $topUsers = $topUsers->map(fn (Activity $activity): array => [
            'name' => $topUserNames->get($activity->causer_id)
                ?? 'مستخدم #'.$activity->causer_id,
            'total' => (int) $activity->total,
            'width' => (int) round(((int) $activity->total / $maxUserCount) * 100),
        ]);

        $recentActivities = (clone $periodQuery)
            ->with(['causer', 'subject'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Activity $activity): array => [
                'activity' => $activity,
                'causer_name' => $this->causerName($activity),
                'section_label' => $this->sectionLabel($activity->log_name),
                'event_label' => $this->eventLabel($activity->event),
                'event_class' => array_key_exists($activity->event, self::EVENTS)
                    ? $activity->event
                    : 'unknown',
                'target_label' => $this->targetLabel($activity),
                'details_url' => route('admin.activity-logs.show', [
                    'activityLog' => $activity->id,
                    'from' => $start->toDateString(),
                    'to' => $now->toDateString(),
                ]),
            ]);

        $alerts = [];

        if ($statistics['login_failed'] >= 2) {
            $alerts[] = 'تم رصد محاولات دخول فاشلة متعددة خلال الفترة المحددة.';
        }

        if ($statistics['deleted'] > 0) {
            $alerts[] = 'توجد عمليات حذف مسجلة خلال الفترة المحددة.';
        }

        if ($statistics['total'] >= 10) {
            if ($previousTotal > 0 && $statistics['total'] >= $previousTotal * 2) {
                $alerts[] = 'ارتفع النشاط إلى ضعفي الفترة السابقة على الأقل، مع تسجيل 10 عمليات أو أكثر.';
            } elseif ($previousTotal === 0) {
                $alerts[] = 'تم تسجيل نشاط ملحوظ بعد فترة سابقة لم تُسجل فيها أي عمليات.';
            }
        }

        $periodOptions = $periodLabels;
        $activityLogUrl = route('admin.activity-logs.index', [
            'from' => $start->toDateString(),
            'to' => $now->toDateString(),
        ]);

        return view('admin.activity-logs.dashboard', compact(
            'period',
            'periodLabel',
            'periodOptions',
            'statistics',
            'previousTotal',
            'activityChange',
            'activityChangePercent',
            'dailySeries',
            'chartPoints',
            'chartLabels',
            'chartLine',
            'chartWidth',
            'chartHeight',
            'chartTop',
            'chartBottom',
            'eventDistribution',
            'sectionDistribution',
            'topUsers',
            'recentActivities',
            'alerts',
            'activityLogUrl',
        ));
    }

    private function filteredActivities(array $filters): Builder
    {
        $query = Activity::query();

        if (filled($filters['user'] ?? null)) {
            $userSearch = trim($filters['user']);

            $query->whereHasMorph(
                'causer',
                [User::class],
                static fn (Builder $causerQuery) => $causerQuery
                    ->where('name', 'like', '%'.$userSearch.'%'),
            );
        }

        if (filled($filters['search'] ?? null)) {
            $targetSearch = trim($filters['search']);

            $query->where(function (Builder $activityQuery) use ($targetSearch): void {
                $activityQuery
                    ->whereHasMorph(
                        'subject',
                        [
                            Book::class,
                            BookFile::class,
                            Exam::class,
                            Grade::class,
                            GradeSubject::class,
                            Question::class,
                            QuestionOption::class,
                            Stage::class,
                            Subject::class,
                            User::class,
                        ],
                        function (Builder $subjectQuery, string $type) use ($targetSearch): void {
                            $pattern = '%'.$targetSearch.'%';
                            $column = match ($type) {
                                Book::class, Exam::class => 'title',
                                BookFile::class => 'file_type',
                                Grade::class, Stage::class, Subject::class, User::class => 'name',
                                Question::class => 'question_text',
                                QuestionOption::class => 'option_text',
                                default => null,
                            };

                            if ($column !== null) {
                                $subjectQuery->where($column, 'like', $pattern);
                            }

                            if ($type === BookFile::class) {
                                $subjectQuery->orWhereHas(
                                    'book',
                                    fn (Builder $bookQuery) => $bookQuery
                                        ->where('title', 'like', $pattern),
                                );
                            }

                            if ($type === GradeSubject::class) {
                                $subjectQuery
                                    ->whereHas(
                                        'grade',
                                        fn (Builder $gradeQuery) => $gradeQuery
                                            ->where('name', 'like', $pattern),
                                    )
                                    ->orWhereHas(
                                        'subject',
                                        fn (Builder $relatedSubjectQuery) => $relatedSubjectQuery
                                            ->where('name', 'like', $pattern),
                                    );
                            }

                            if ($type === Question::class) {
                                $subjectQuery->orWhereHas(
                                    'exam',
                                    fn (Builder $examQuery) => $examQuery
                                        ->where('title', 'like', $pattern),
                                );
                            }

                            if ($type === QuestionOption::class) {
                                $subjectQuery->orWhereHas(
                                    'question',
                                    fn (Builder $questionQuery) => $questionQuery
                                        ->where('question_text', 'like', $pattern),
                                );
                            }
                        },
                    )
                    ->orWhere('attribute_changes', 'like', '%'.$targetSearch.'%');
            });
        }

        if (filled($filters['event'] ?? null)) {
            $query->where('event', $filters['event']);
        }

        if (filled($filters['section'] ?? null)) {
            $query->where('log_name', $filters['section']);
        }

        if (filled($filters['from'] ?? null)) {
            $query->where(
                'created_at',
                '>=',
                CarbonImmutable::parse($filters['from'])->startOfDay(),
            );
        }

        if (filled($filters['to'] ?? null)) {
            $query->where(
                'created_at',
                '<',
                CarbonImmutable::parse($filters['to'])->addDay()->startOfDay(),
            );
        }

        return $query;
    }

    private function causerName(Activity $activity): string
    {
        $name = $activity->causer?->getAttribute('name');

        if (is_string($name) && trim($name) !== '') {
            return $name;
        }

        return $activity->causer_id
            ? 'مستخدم #'.$activity->causer_id
            : 'غير معروف';
    }

    private function sectionLabel(?string $logName): string
    {
        return self::SECTIONS[$logName] ?? 'غير محدد';
    }

    private function eventLabel(?string $event): string
    {
        return self::EVENTS[$event] ?? 'حدث غير معروف';
    }

    private function targetLabel(Activity $activity): string
    {
        $changes = $this->changesArray($activity);
        $snapshotKey = $activity->event === 'deleted' ? 'old' : 'attributes';
        $snapshot = $this->arrayValue($changes[$snapshotKey] ?? []);
        $label = $snapshot['name']
            ?? $snapshot['title']
            ?? $snapshot['question_text']
            ?? $snapshot['option_text']
            ?? null;

        if (is_string($label) && trim($label) !== '') {
            return $label;
        }

        if ($activity->log_name === 'authentication') {
            if ($activity->event === 'login_failed') {
                return 'محاولة تسجيل دخول';
            }

            $userName = $activity->subject?->getAttribute('name');

            return is_string($userName) && trim($userName) !== ''
                ? $userName
                : 'جلسة مستخدم';
        }

        if (
            $activity->log_name === 'grade_subjects'
            || $activity->subject_type === (new GradeSubject)->getMorphClass()
        ) {
            $subjectName = $snapshot['subject_name'] ?? null;
            $subjectName = is_string($subjectName) && trim($subjectName) !== ''
                ? trim($subjectName)
                : null;
            $gradeName = $snapshot['grade_name'] ?? null;
            $gradeName = is_string($gradeName) && trim($gradeName) !== ''
                ? trim($gradeName)
                : null;

            if ($subjectName !== null && $gradeName !== null) {
                return $subjectName.' — '.$gradeName;
            }

            $availableNames = array_values(array_filter(
                [$subjectName, $gradeName],
                static fn (?string $name): bool => $name !== null,
            ));
            $recordId = $activity->subject_id;

            if ($recordId !== null) {
                return $availableNames !== []
                    ? implode(' — ', $availableNames).' (#'.$recordId.')'
                    : 'ربط المادة بالصف #'.$recordId;
            }

            $subjectId = $snapshot['subject_id'] ?? null;
            $subjectId = is_int($subjectId) || (is_string($subjectId) && ctype_digit($subjectId))
                ? $subjectId
                : null;
            $gradeId = $snapshot['grade_id'] ?? null;
            $gradeId = is_int($gradeId) || (is_string($gradeId) && ctype_digit($gradeId))
                ? $gradeId
                : null;

            if ($subjectId !== null || $gradeId !== null) {
                return 'المادة #'.($subjectId ?? '?')
                    .' — الصف #'.($gradeId ?? '?');
            }

            return $availableNames !== []
                ? implode(' — ', $availableNames)
                : 'ربط المادة بالصف';
        }

        if ($activity->subject instanceof BookFile) {
            $bookId = $snapshot['book_id'] ?? $activity->subject->book_id;

            return $bookId ? 'مرفق للكتاب #'.$bookId : 'مرفق كتاب';
        }

        $subject = $activity->subject;
        $label = $subject?->getAttribute('name') ?? $subject?->getAttribute('title');

        return is_string($label) && trim($label) !== ''
            ? $label
            : 'عنصر غير متاح';
    }

    private function fieldRows(Activity $activity): array
    {
        $allowedFields = match ($activity->log_name) {
            'subjects' => [
                'name' => 'اسم المادة',
                'description' => 'الوصف',
            ],
            'books' => [
                'title' => 'عنوان الكتاب',
                'description' => 'الوصف',
                'grade_subject_id' => 'معرّف الصف والمادة',
                'teacher_id' => 'معرّف المعلم',
                'is_published' => 'حالة النشر',
                'book_id' => 'معرّف الكتاب',
                'file_type' => 'نوع الملف',
                'file_size' => 'حجم الملف',
            ],
            'stages' => [
                'name' => 'اسم المرحلة',
                'description' => 'الوصف',
            ],
            'grades' => [
                'stage_id' => 'معرّف المرحلة',
                'name' => 'اسم الصف',
                'description' => 'الوصف',
            ],
            'exams' => [
                'title' => 'عنوان الامتحان',
                'description' => 'الوصف',
                'grade_subject_id' => 'معرّف الصف والمادة',
                'teacher_id' => 'معرّف المعلم',
                'duration_minutes' => 'المدة بالدقائق',
                'total_marks' => 'الدرجة الكلية',
                'pass_marks' => 'درجة النجاح',
                'starts_at' => 'وقت البدء',
                'ends_at' => 'وقت الانتهاء',
                'is_published' => 'حالة النشر',
                'exam_id' => 'معرّف الامتحان',
                'question_text' => 'نص السؤال',
                'type' => 'نوع السؤال',
                'marks' => 'درجة السؤال',
                'sort_order' => 'ترتيب العرض',
                'question_id' => 'معرّف السؤال',
                'option_text' => 'نص الخيار',
                'is_correct' => 'الإجابة الصحيحة',
            ],
            'students', 'teachers', 'users', 'roles' => [
                'name' => 'اسم المستخدم',
                'role' => 'الدور',
                'is_active' => 'حالة الحساب',
                'grade_id' => 'معرّف الصف',
            ],
            'grade_subjects' => [
                'grade_id' => 'معرّف الصف',
                'subject_id' => 'معرّف المادة',
                'grade_name' => 'اسم الصف',
                'subject_name' => 'اسم المادة',
            ],
            default => [],
        };

        if (! in_array($activity->event, ['created', 'updated', 'deleted'], true)) {
            return [];
        }

        $changes = $this->changesArray($activity);
        $newValues = $this->allowedValues($changes['attributes'] ?? [], $allowedFields);
        $oldValues = $this->allowedValues($changes['old'] ?? [], $allowedFields);

        if ($activity->event === 'updated') {
            $fields = array_unique(array_merge(
                array_keys($oldValues),
                array_keys($newValues),
            ));

            return array_map(fn (string $field): array => [
                'label' => $allowedFields[$field],
                'old' => $this->displayValue($oldValues[$field] ?? null),
                'new' => $this->displayValue($newValues[$field] ?? null),
            ], $fields);
        }

        $values = $activity->event === 'deleted' ? $oldValues : $newValues;

        return array_map(fn (string $field, mixed $value): array => [
            'label' => $allowedFields[$field],
            'value' => $this->displayValue($value),
        ], array_keys($values), array_values($values));
    }

    private function changesArray(Activity $activity): array
    {
        $changes = $this->arrayValue($activity->attribute_changes);

        if (
            $this->arrayValue($changes['attributes'] ?? null) !== []
            || $this->arrayValue($changes['old'] ?? null) !== []
        ) {
            return $changes;
        }

        return $this->arrayValue($activity->properties);
    }

    private function allowedValues(mixed $values, array $allowedFields): array
    {
        return Arr::only(
            $this->arrayValue($values),
            array_keys($allowedFields),
        );
    }

    private function arrayValue(mixed $value): array
    {
        if ($value instanceof Collection) {
            $value = $value->all();
        }

        return is_array($value) ? $value : [];
    }

    private function displayValue(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'نعم' : 'لا';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        ) ?: '—';
    }
}
