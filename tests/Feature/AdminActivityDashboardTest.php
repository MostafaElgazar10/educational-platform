<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminActivityDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_statistics_and_charts_for_the_selected_period(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير التحليلات');
        $teacher = $this->createUserOutsideDashboardPeriod('teacher', 'معلم التحليلات');
        $this->actingAs($admin);

        $now = CarbonImmutable::now();
        $this->recordActivity('subjects', 'created', $admin, $now->subHour(), [
            'attributes' => ['name' => 'مادة حديثة'],
        ]);
        $this->recordActivity('books', 'updated', $admin, $now->subHours(2), [
            'attributes' => ['title' => 'كتاب محدث'],
        ]);
        $this->recordActivity('authentication', 'login_failed', null, $now->subHours(3));
        $this->recordActivity('exams', 'deleted', $teacher, $now->subDays(2), [
            'old' => ['title' => 'امتحان محذوف'],
        ]);
        $this->recordActivity('stages', 'created', $teacher, $now->subDays(8), [
            'attributes' => ['name' => 'مرحلة قديمة'],
        ]);
        $this->recordActivity('books', 'updated', $admin, $now->subDays(15), [
            'attributes' => ['title' => 'كتاب أقدم'],
        ]);
        $this->recordActivity('users', 'updated', $admin, $now->subDays(40), [
            'attributes' => ['name' => 'خارج الفترة'],
        ]);

        $todayResponse = $this->get(route('admin.activity-dashboard', ['period' => 'today']))
            ->assertOk()
            ->assertSee('لوحة مراقبة النشاط')
            ->assertSee('محاولات الدخول الفاشلة');
        $this->assertSame(3, $todayResponse->viewData('statistics')['total']);
        $this->assertSame(1, $todayResponse->viewData('statistics')['created']);
        $this->assertSame(1, $todayResponse->viewData('statistics')['updated']);
        $this->assertSame(1, $todayResponse->viewData('statistics')['login_failed']);
        $this->assertCount(1, $todayResponse->viewData('dailySeries'));

        $sevenDaysResponse = $this->get(route('admin.activity-dashboard', ['period' => '7days']))
            ->assertOk();
        $this->assertSame(4, $sevenDaysResponse->viewData('statistics')['total']);
        $this->assertCount(7, $sevenDaysResponse->viewData('dailySeries'));

        $thirtyDaysResponse = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk()
            ->assertSee('عمليات الحذف')
            ->assertSee('الأكثر تنفيذاً للعمليات');
        $this->assertSame(6, $thirtyDaysResponse->viewData('statistics')['total']);
        $this->assertSame(1, $thirtyDaysResponse->viewData('statistics')['deleted']);
        $this->assertCount(30, $thirtyDaysResponse->viewData('dailySeries'));
        $this->assertCount(30, $thirtyDaysResponse->viewData('chartPoints'));
        $this->assertContains('إضافة', $thirtyDaysResponse->viewData('eventDistribution')->pluck('label'));
        $this->assertContains('المواد الدراسية', $thirtyDaysResponse->viewData('sectionDistribution')->pluck('label'));
        $this->assertSame('مدير التحليلات', $thirtyDaysResponse->viewData('topUsers')->first()['name']);

        $monthResponse = $this->get(route('admin.activity-dashboard', ['period' => 'month']))
            ->assertOk();
        $this->assertSame(6, $monthResponse->viewData('statistics')['total']);
        $this->assertCount((int) $now->startOfMonth()->diffInDays($now->startOfDay()) + 1, $monthResponse->viewData('dailySeries'));
    }

    public function test_dashboard_limits_recent_activities_and_links_to_existing_details(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير أحدث العمليات');
        $this->actingAs($admin);
        $now = CarbonImmutable::now();

        for ($index = 1; $index <= 12; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $now->subMinutes(12 - $index), [
                'attributes' => ['name' => 'عنصر حديث '.$index],
            ]);
        }

        $response = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk()
            ->assertSee('عرض سجل النشاط')
            ->assertSee(route('admin.activity-logs.index'), false);

        $recent = $response->viewData('recentActivities');
        $this->assertCount(10, $recent);
        $this->assertSame('عنصر حديث 12', $recent->first()['target_label']);
        $this->assertStringContainsString(
            route('admin.activity-logs.show', ['activityLog' => $recent->first()['activity']->id]),
            $recent->first()['details_url'],
        );
    }

    public function test_dashboard_uses_a_separate_alert_when_activity_follows_an_empty_period(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير النشاط الملحوظ');
        $this->actingAs($admin);
        $now = CarbonImmutable::now();

        for ($index = 0; $index < 10; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $now->subMinutes($index));
        }

        $response = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();

        $this->assertSame(0, $response->viewData('previousTotal'));
        $this->assertContains(
            'تم تسجيل نشاط ملحوظ بعد فترة سابقة لم تُسجل فيها أي عمليات.',
            $response->viewData('alerts'),
        );
        $this->assertNotContains(
            'ارتفع النشاط إلى ضعفي الفترة السابقة على الأقل، مع تسجيل 10 عمليات أو أكثر.',
            $response->viewData('alerts'),
        );
    }

    public function test_dashboard_alerts_when_current_activity_is_at_least_double_a_nonzero_baseline(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير مقارنة النشاط');
        $this->actingAs($admin);
        $now = CarbonImmutable::now();
        $start = $now->startOfDay()->subDays(29);
        $previousPeriodActivity = $start->subHour();

        for ($index = 0; $index < 2; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $previousPeriodActivity);
        }

        for ($index = 0; $index < 10; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $now->subMinutes($index));
        }

        $response = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();

        $this->assertSame(2, $response->viewData('previousTotal'));
        $this->assertContains(
            'ارتفع النشاط إلى ضعفي الفترة السابقة على الأقل، مع تسجيل 10 عمليات أو أكثر.',
            $response->viewData('alerts'),
        );
    }

    public function test_dashboard_does_not_alert_for_activity_below_threshold_or_double_ratio(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير عتبات النشاط');
        $this->actingAs($admin);
        $now = CarbonImmutable::now();
        $start = $now->startOfDay()->subDays(29);
        $previousPeriodActivity = $start->subHour();

        for ($index = 0; $index < 9; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $now->subMinutes($index));
        }

        $belowThreshold = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();
        $this->assertNotContains(
            'تم تسجيل نشاط ملحوظ بعد فترة سابقة لم تُسجل فيها أي عمليات.',
            $belowThreshold->viewData('alerts'),
        );

        for ($index = 0; $index < 6; $index++) {
            $this->recordActivity('subjects', 'created', $admin, $previousPeriodActivity);
        }
        $this->recordActivity('subjects', 'created', $admin, $now);

        $belowRatio = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();
        $this->assertSame(6, $belowRatio->viewData('previousTotal'));
        $this->assertSame(10, $belowRatio->viewData('statistics')['total']);
        $this->assertNotContains(
            'ارتفع النشاط إلى ضعفي الفترة السابقة على الأقل، مع تسجيل 10 عمليات أو أكثر.',
            $belowRatio->viewData('alerts'),
        );
    }

    public function test_dashboard_keeps_the_recent_deletion_alert_independent(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير تنبيهات الحذف');
        $this->actingAs($admin);
        $this->recordActivity('subjects', 'deleted', $admin, CarbonImmutable::now());

        $response = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();

        $this->assertContains(
            'توجد عمليات حذف مسجلة خلال الفترة المحددة.',
            $response->viewData('alerts'),
        );
        $this->assertNotContains(
            'تم تسجيل نشاط ملحوظ بعد فترة سابقة لم تُسجل فيها أي عمليات.',
            $response->viewData('alerts'),
        );
        $this->assertNotContains(
            'ارتفع النشاط إلى ضعفي الفترة السابقة على الأقل، مع تسجيل 10 عمليات أو أكثر.',
            $response->viewData('alerts'),
        );
    }

    public function test_dashboard_requires_an_admin_and_does_not_render_credentials(): void
    {
        $activity = Activity::query()->create([
            'log_name' => 'authentication',
            'description' => 'فشل تسجيل الدخول',
            'event' => 'login_failed',
            'attribute_changes' => [
                'attributes' => [
                    'email' => 'private-login@example.test',
                    'password' => 'dashboard-secret-password',
                    'api_token' => 'dashboard-secret-token',
                ],
            ],
        ]);

        $this->get(route('admin.activity-dashboard'))
            ->assertRedirect(route('login'));

        $teacher = $this->createUserOutsideDashboardPeriod('teacher', 'زائر غير مخول');
        $this->actingAs($teacher)
            ->get(route('admin.activity-dashboard'))
            ->assertForbidden();

        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير مخول');
        $this->actingAs($admin)
            ->get(route('admin.activity-dashboard'))
            ->assertOk()
            ->assertDontSee('private-login@example.test')
            ->assertDontSee('dashboard-secret-password')
            ->assertDontSee('dashboard-secret-token')
            ->assertDontSee((string) $activity->description);
    }

    public function test_dashboard_uses_database_aggregates_and_bounded_recent_rows_for_large_logs(): void
    {
        $admin = $this->createUserOutsideDashboardPeriod('admin', 'مدير الأداء');
        $this->actingAs($admin);
        $now = CarbonImmutable::now();
        $rows = [];

        for ($index = 0; $index < 300; $index++) {
            $createdAt = $now->subDays($index % 30)->subMinutes($index);
            $rows[] = [
                'log_name' => ['subjects', 'books', 'exams'][$index % 3],
                'description' => 'Synthetic audit event',
                'event' => ['created', 'updated', 'deleted'][$index % 3],
                'subject_type' => null,
                'subject_id' => null,
                'causer_type' => $admin->getMorphClass(),
                'causer_id' => $admin->id,
                'attribute_changes' => null,
                'properties' => null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        foreach (array_chunk($rows, 75) as $chunk) {
            DB::table('activity_log')->insert($chunk);
        }

        $activitySelects = 0;
        DB::listen(function (QueryExecuted $query) use (&$activitySelects): void {
            if (
                stripos($query->sql, 'select') === 0
                && stripos($query->sql, 'activity_log') !== false
            ) {
                $activitySelects++;
            }
        });

        $response = $this->get(route('admin.activity-dashboard', ['period' => '30days']))
            ->assertOk();

        $this->assertSame(300, $response->viewData('statistics')['total']);
        $this->assertCount(10, $response->viewData('recentActivities'));
        $this->assertLessThanOrEqual(10, $activitySelects);
    }

    private function createUserOutsideDashboardPeriod(string $role, string $name): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => $role,
            'is_active' => true,
        ]);

        Activity::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->id)
            ->where('event', 'created')
            ->update([
                'created_at' => now()->subYear(),
                'updated_at' => now()->subYear(),
            ]);

        return $user;
    }

    private function recordActivity(
        string $logName,
        string $event,
        ?User $causer,
        CarbonImmutable $createdAt,
        array $changes = [],
    ): Activity {
        return Activity::query()->create([
            'log_name' => $logName,
            'description' => 'Synthetic dashboard activity',
            'event' => $event,
            'subject_type' => null,
            'subject_id' => null,
            'causer_type' => $causer?->getMorphClass(),
            'causer_id' => $causer?->id,
            'attribute_changes' => $changes,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }
}
