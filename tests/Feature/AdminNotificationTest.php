<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_open_the_notifications_page(): void
    {
        $this->get(route('admin.notifications.index'))
            ->assertRedirect(route('login'));

        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $this->actingAs($teacher)
            ->get(route('admin.notifications.index'))
            ->assertForbidden();

        $inactiveAdmin = User::factory()->create([
            'role' => 'admin',
            'is_active' => false,
        ]);
        $this->actingAs($inactiveAdmin)
            ->get(route('admin.notifications.index'))
            ->assertForbidden();

        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('الإشعارات الإدارية')
            ->assertSee('لا توجد إشعارات حالياً');
    }

    public function test_admin_can_only_view_and_mark_their_own_notifications(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $ownNotification = $this->createNotification($admin, 'إشعار خاص بي');
        $otherNotification = $this->createNotification($otherAdmin, 'إشعار خاص بإدارة أخرى');

        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('إشعار خاص بي')
            ->assertDontSee('إشعار خاص بإدارة أخرى');

        $this->patch(route('admin.notifications.read', $otherNotification->id))
            ->assertNotFound();

        $this->assertNull($otherNotification->fresh()->read_at);
        $this->assertNull($ownNotification->fresh()->read_at);
    }

    public function test_unread_count_updates_and_one_notification_can_be_marked_read(): void
    {
        $admin = $this->createAdmin();
        $notification = $this->createNotification($admin, 'إشعار غير مقروء');
        $this->createNotification($admin, 'إشعار آخر غير مقروء');
        $this->createNotification($admin, 'إشعار مقروء', read: true);

        $this->actingAs($admin);
        $before = $this->get(route('admin.notifications.index'))->assertOk();
        $this->assertUnreadBadgeCount($before->getContent(), '2');

        $this->patch(route('admin.notifications.read', $notification->id))
            ->assertRedirect(route('admin.notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $after = $this->get(route('admin.notifications.index'))->assertOk();
        $this->assertUnreadBadgeCount($after->getContent(), '1');
    }

    public function test_marking_all_read_is_scoped_to_the_current_admin(): void
    {
        $admin = $this->createAdmin();
        $otherAdmin = $this->createAdmin();
        $first = $this->createNotification($admin, 'إشعار الأول');
        $second = $this->createNotification($admin, 'إشعار الثاني');
        $alreadyRead = $this->createNotification($admin, 'إشعار مقروء مسبقاً', read: true);
        $otherAdminNotification = $this->createNotification($otherAdmin, 'إشعار الأدمن الآخر');

        $this->actingAs($admin)
            ->patch(route('admin.notifications.read-all'))
            ->assertRedirect(route('admin.notifications.index'));

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNotNull($alreadyRead->fresh()->read_at);
        $this->assertNull($otherAdminNotification->fresh()->read_at);

        $response = $this->get(route('admin.notifications.index'))->assertOk();
        $this->assertUnreadBadgeCount($response->getContent(), null);
        $response->assertSee('0');
    }

    public function test_empty_notifications_render_without_a_badge_or_errors(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('لا توجد إشعارات حالياً');

        $this->assertUnreadBadgeCount($response->getContent(), null);
    }

    public function test_navbar_dropdown_shows_only_the_five_newest_notifications(): void
    {
        $admin = $this->createAdmin();
        $firstCreatedAt = CarbonImmutable::now()->subMinutes(6);

        for ($index = 1; $index <= 6; $index++) {
            $this->createNotification(
                $admin,
                'إشعار رقم '.$index,
                createdAt: $firstCreatedAt->addMinutes($index),
            );
        }

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('إشعار رقم 6')
            ->assertSee('إشعار رقم 2')
            ->assertDontSee('إشعار رقم 1')
            ->assertSee(route('admin.notifications.index'));
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createNotification(
        User $user,
        string $title,
        bool $read = false,
        ?CarbonImmutable $createdAt = null,
    ): DatabaseNotification {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'tests.admin-notification',
            'data' => [
                'type' => 'test',
                'title' => $title,
                'message' => 'رسالة اختبار للإشعار',
            ],
            'read_at' => $read ? now() : null,
            'created_at' => $createdAt ?? now(),
            'updated_at' => $createdAt ?? now(),
        ]);
    }

    private function assertUnreadBadgeCount(string $html, ?string $count): void
    {
        if ($count === null) {
            $this->assertDoesNotMatchRegularExpression(
                '/class="admin-notifications-count"/',
                $html,
            );

            return;
        }

        $this->assertMatchesRegularExpression(
            '/class="admin-notifications-count">\s*'.preg_quote($count, '/').'\s*<\/span>/',
            $html,
        );
    }
}
