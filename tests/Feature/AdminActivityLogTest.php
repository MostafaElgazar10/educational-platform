<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_subject_and_book_activities_with_translated_labels(): void
    {
        $admin = User::factory()->create([
            'name' => 'مدير سجل النشاط',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->actingAs($admin);
        $this->assertSame('admin', auth()->user()->role);

        $subject = Subject::create(['name' => 'مادة لوحة السجل']);
        $book = $this->createBook($admin, 'كتاب لوحة السجل');
        $book->update(['title' => 'كتاب السجل بعد التعديل']);

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('سجل النشاط')
            ->assertSee('مدير سجل النشاط')
            ->assertSee('إضافة')
            ->assertSee('تعديل')
            ->assertSee('المواد الدراسية')
            ->assertSee('الكتب')
            ->assertSee($subject->name)
            ->assertSee('كتاب السجل بعد التعديل')
            ->assertSee('إجمالي الأنشطة')
            ->assertSee('عمليات الإضافة')
            ->assertSee('عمليات التعديل')
            ->assertSee('عمليات الحذف');
    }

    public function test_activity_log_routes_are_restricted_to_admins(): void
    {
        $this->get(route('admin.activity-logs.index'))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();
    }

    public function test_activity_log_details_are_restricted_to_admins(): void
    {
        $activity = Activity::query()->create([
            'log_name' => 'subjects',
            'description' => 'Activity details access test',
            'event' => 'created',
            'attribute_changes' => ['attributes' => ['name' => 'Access test subject']],
        ]);
        $url = route('admin.activity-logs.show', $activity);

        $this->get($url)->assertRedirect(route('login'));

        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $this->actingAs($teacher)->get($url)->assertForbidden();

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->get($url)
            ->assertOk()
            ->assertSee('Access test subject');
    }

    public function test_filters_search_user_subject_event_section_and_date_range(): void
    {
        $admin = User::factory()->create([
            'name' => 'مسؤول الفلاتر',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $this->createBook($admin, 'كتاب مميز للبحث');
        $book = Book::query()->where('title', 'كتاب مميز للبحث')->firstOrFail();
        $book->update(['title' => 'كتاب مميز بعد التعديل']);

        $response = $this->get(route('admin.activity-logs.index', [
            'user' => 'مسؤول الفلاتر',
            'search' => 'كتاب مميز بعد التعديل',
            'event' => 'updated',
            'section' => 'books',
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('كتاب مميز بعد التعديل')
            ->assertSee('مسؤول الفلاتر')
            ->assertDontSee('activity-log-badge--created', false)
            ->assertDontSee('<td>المواد الدراسية</td>', false);
    }

    public function test_filter_validation_rejects_unknown_events_and_sections(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.activity-logs.index', [
                'event' => 'restore',
                'section' => 'invalid-section',
            ]))
            ->assertSessionHasErrors(['event', 'section']);
    }

    public function test_details_render_created_updated_and_deleted_values_safely(): void
    {
        $admin = User::factory()->create([
            'name' => 'مدير التفاصيل',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $subject = Subject::create([
            'name' => 'مادة قبل التعديل',
            'description' => 'وصف قديم',
        ]);
        $created = Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->id)
            ->where('event', 'created')
            ->firstOrFail();

        $subject->update([
            'name' => 'مادة بعد التعديل',
            'description' => 'وصف جديد',
        ]);
        $updated = Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->id)
            ->where('event', 'updated')
            ->firstOrFail();

        $this->get(route('admin.activity-logs.show', $created))
            ->assertOk()
            ->assertSee('مادة قبل التعديل')
            ->assertSee('القيمة المسجلة');

        $this->get(route('admin.activity-logs.show', $updated))
            ->assertOk()
            ->assertSee('القيمة القديمة')
            ->assertSee('القيمة الجديدة')
            ->assertSee('مادة قبل التعديل')
            ->assertSee('مادة بعد التعديل');

        $subject->delete();
        $deleted = Activity::query()
            ->where('subject_type', Subject::class)
            ->where('subject_id', $subject->id)
            ->where('event', 'deleted')
            ->firstOrFail();

        $this->get(route('admin.activity-logs.show', $deleted))
            ->assertOk()
            ->assertSee('البيانات المتاحة قبل حذف العنصر')
            ->assertSee('مادة بعد التعديل');

        $book = $this->createBook($admin, 'كتاب تفاصيل السجل');
        $bookCreated = Activity::query()
            ->where('subject_type', $book->getMorphClass())
            ->where('subject_id', $book->id)
            ->where('event', 'created')
            ->firstOrFail();

        $this->get(route('admin.activity-logs.show', $bookCreated))
            ->assertOk()
            ->assertSee('عنوان الكتاب')
            ->assertSee('كتاب تفاصيل السجل');
    }

    public function test_deleted_grade_subject_snapshot_names_render_without_changing_history(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $stage = Stage::create(['name' => 'مرحلة Snapshot']);
        $grade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'صف Snapshot',
        ]);
        $subject = Subject::create(['name' => 'مادة Snapshot']);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);

        $subject->delete();

        $activity = Activity::query()
            ->where('log_name', 'grade_subjects')
            ->where('event', 'deleted')
            ->where('subject_type', $gradeSubject->getMorphClass())
            ->where('subject_id', $gradeSubject->id)
            ->firstOrFail();
        $this->assertNull($activity->subject);
        $this->assertSame('مادة Snapshot', $activity->attribute_changes['old']['subject_name']);
        $this->assertSame('صف Snapshot', $activity->attribute_changes['old']['grade_name']);

        $activityBeforeViews = DB::table('activity_log')
            ->where('id', $activity->id)
            ->first([
                'log_name',
                'description',
                'event',
                'subject_type',
                'subject_id',
                'causer_type',
                'causer_id',
                'attribute_changes',
                'properties',
                'created_at',
                'updated_at',
            ]);
        $targetLabel = 'مادة Snapshot — صف Snapshot';

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee($targetLabel);

        $this->get(route('admin.activity-logs.show', $activity))
            ->assertOk()
            ->assertSee($targetLabel)
            ->assertSee('اسم المادة')
            ->assertSee('اسم الصف');

        $dashboard = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();
        $this->assertContains(
            $targetLabel,
            $dashboard->viewData('recentActivities')->pluck('target_label')->all(),
        );

        $this->assertEquals(
            $activityBeforeViews,
            DB::table('activity_log')->where('id', $activity->id)->first([
                'log_name',
                'description',
                'event',
                'subject_type',
                'subject_id',
                'causer_type',
                'causer_id',
                'attribute_changes',
                'properties',
                'created_at',
                'updated_at',
            ]),
        );

        $legacyPivotActivity = Activity::query()->create([
            'log_name' => 'legacy_import',
            'description' => 'Legacy pivot without names',
            'event' => 'deleted',
            'subject_type' => $gradeSubject->getMorphClass(),
            'subject_id' => 987654,
            'attribute_changes' => ['old' => []],
        ]);

        $this->get(route('admin.activity-logs.show', $legacyPivotActivity))
            ->assertOk()
            ->assertSee('ربط المادة بالصف #987654');
    }

    public function test_subject_details_use_the_name_field_and_preserve_historical_values(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $activity = Activity::query()->create([
            'log_name' => 'subjects',
            'description' => 'Historical subject name',
            'event' => 'deleted',
            'subject_type' => Subject::class,
            'subject_id' => 98765,
            'attribute_changes' => [
                'old' => [
                    'name' => 'audit=',
                    'audit' => 'not-a-subject-name',
                ],
            ],
        ]);
        $recordBeforeView = DB::table('activity_log')
            ->where('id', $activity->id)
            ->first();

        $this->get(route('admin.activity-logs.show', $activity))
            ->assertOk()
            ->assertSee('audit=')
            ->assertDontSee('not-a-subject-name');

        $this->assertEquals(
            $recordBeforeView,
            DB::table('activity_log')->where('id', $activity->id)->first(),
        );
    }

    public function test_missing_causers_and_empty_or_missing_changes_are_handled(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $activityWithoutCauser = $this->recordActivity(
            logName: 'subjects',
            event: 'created',
            causer: null,
            changes: [],
        );
        $activityWithMissingCauser = $this->recordActivity(
            logName: 'books',
            event: 'updated',
            causer: null,
            changes: [],
            causerId: 98765,
        );

        $activityWithMissingChanges = Activity::query()->create([
            'log_name' => 'subjects',
            'description' => 'Missing changes activity',
            'event' => 'updated',
            'attribute_changes' => null,
        ]);

        $this->get(route('admin.activity-logs.index'))
            ->assertOk()
            ->assertSee('غير معروف')
            ->assertSee('مستخدم #98765');

        foreach ([$activityWithoutCauser, $activityWithMissingCauser, $activityWithMissingChanges] as $activity) {
            $this->get(route('admin.activity-logs.show', $activity))
                ->assertOk()
                ->assertSee('لا توجد تفاصيل متاحة لهذا السجل');
        }
    }

    public function test_legacy_properties_are_used_as_safe_details_fallback(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);

        $activity = Activity::query()->create([
            'log_name' => 'subjects',
            'description' => 'Legacy property format',
            'event' => 'created',
            'attribute_changes' => ['unrecognized' => 'empty structure'],
            'properties' => [
                'attributes' => [
                    'name' => 'مادة من سجل قديم',
                    'description' => 'وصف قديم متوافق',
                    'password' => 'legacy-password-secret',
                    'password_confirmation' => 'legacy-confirmation-secret',
                    'remember_token' => 'legacy-remember-token',
                    'api_token' => 'legacy-api-token',
                ],
            ],
        ]);

        $this->get(route('admin.activity-logs.show', $activity))
            ->assertOk()
            ->assertSee('مادة من سجل قديم')
            ->assertSee('وصف قديم متوافق')
            ->assertDontSee('legacy-password-secret')
            ->assertDontSee('legacy-confirmation-secret')
            ->assertDontSee('legacy-remember-token')
            ->assertDontSee('legacy-api-token');
    }

    public function test_pagination_keeps_validated_filters(): void
    {
        $admin = User::factory()->create([
            'name' => 'مسؤول الصفحات',
            'role' => 'admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);
        $subject = Subject::create(['name' => 'مادة الصفحات']);

        for ($index = 1; $index <= 16; $index++) {
            $this->recordActivity(
                logName: 'subjects',
                event: 'created',
                causer: $admin,
                subject: $subject,
                changes: ['attributes' => ['name' => 'مادة الصفحات '.$index]],
            );
        }

        $filters = [
            'user' => 'مسؤول الصفحات',
            'search' => 'مادة الصفحات',
            'event' => 'created',
            'section' => 'subjects',
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
        ];

        $this->get(route('admin.activity-logs.index', $filters))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('section=subjects', false)
            ->assertSee('user=', false)
            ->assertSee('search=', false);

        $this->get(route('admin.activity-logs.index', $filters + ['page' => 2]))
            ->assertOk()
            ->assertSee('مادة الصفحات');
    }

    private function createBook(User $teacher, string $title): Book
    {
        $stage = Stage::create(['name' => 'مرحلة '.$title]);
        $grade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'صف '.$title,
        ]);
        $subject = Subject::create(['name' => 'مادة '.$title]);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => $subject->id,
        ]);

        return Book::create([
            'title' => $title,
            'description' => 'وصف '.$title,
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $teacher->id,
            'is_published' => false,
        ]);
    }

    private function recordActivity(
        string $logName,
        string $event,
        ?User $causer,
        array $changes,
        ?Subject $subject = null,
        ?int $causerId = null,
    ): Activity {
        return Activity::query()->create([
            'log_name' => $logName,
            'description' => $event,
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->id,
            'causer_type' => $causer ? $causer->getMorphClass() : ($causerId ? User::class : null),
            'causer_id' => $causer?->id ?? $causerId,
            'attribute_changes' => $changes,
        ]);
    }
}
