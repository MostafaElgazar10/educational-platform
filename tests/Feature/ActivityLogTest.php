<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Grade;
use App\Models\GradeSubject;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_subject_lifecycle_is_logged_with_only_relevant_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $subject = Subject::create([
            'name' => 'Mathematics',
            'description' => 'Original description',
        ]);

        $this->assertActivityLogEntry(
            $subject,
            $admin,
            'subjects',
            'created',
            [
                'attributes' => [
                    'name' => 'Mathematics',
                    'description' => 'Original description',
                ],
            ],
        );

        $subject->update(['name' => 'Geometry']);

        $this->assertActivityLogEntry(
            $subject,
            $admin,
            'subjects',
            'updated',
            [
                'attributes' => ['name' => 'Geometry'],
                'old' => ['name' => 'Mathematics'],
            ],
        );

        $activityCount = Activity::query()->count();
        $subject->updated_at = now()->addMinute();
        $subject->save();
        $this->assertSame($activityCount, Activity::query()->count());

        $subject->delete();

        $this->assertActivityLogEntry(
            $subject,
            $admin,
            'subjects',
            'deleted',
            [
                'old' => [
                    'name' => 'Geometry',
                    'description' => 'Original description',
                ],
            ],
        );
    }

    public function test_book_lifecycle_is_logged_with_only_relevant_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $stage = Stage::create(['name' => 'Secondary']);
        $grade = Grade::create([
            'stage_id' => $stage->id,
            'name' => 'Grade 10',
        ]);
        $gradeSubject = GradeSubject::create([
            'grade_id' => $grade->id,
            'subject_id' => Subject::create(['name' => 'Science'])->id,
        ]);

        $book = Book::create([
            'title' => 'Physics',
            'description' => 'Introduction to physics',
            'grade_subject_id' => $gradeSubject->id,
            'teacher_id' => $admin->id,
            'cover_image' => 'covers/physics.jpg',
            'is_published' => false,
        ]);

        $this->assertActivityLogEntry(
            $book,
            $admin,
            'books',
            'created',
            [
                'attributes' => [
                    'title' => 'Physics',
                    'description' => 'Introduction to physics',
                    'grade_subject_id' => $gradeSubject->id,
                    'teacher_id' => $admin->id,
                    'is_published' => false,
                ],
            ],
        );

        $book->update([
            'title' => 'Advanced Physics',
            'is_published' => true,
        ]);

        $this->assertActivityLogEntry(
            $book,
            $admin,
            'books',
            'updated',
            [
                'attributes' => [
                    'title' => 'Advanced Physics',
                    'is_published' => true,
                ],
                'old' => [
                    'title' => 'Physics',
                    'is_published' => false,
                ],
            ],
        );

        $activityCount = Activity::query()->count();
        $book->updated_at = now()->addMinute();
        $book->save();
        $this->assertSame($activityCount, Activity::query()->count());

        $book->delete();

        $this->assertActivityLogEntry(
            $book,
            $admin,
            'books',
            'deleted',
            [
                'old' => [
                    'title' => 'Advanced Physics',
                    'description' => 'Introduction to physics',
                    'grade_subject_id' => $gradeSubject->id,
                    'teacher_id' => $admin->id,
                    'is_published' => true,
                ],
            ],
        );
    }

    private function assertActivityLogEntry(
        Model $subject,
        User $causer,
        string $logName,
        string $event,
        array $expectedChanges,
    ): void {
        $activity = Activity::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('event', $event)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($logName, $activity->log_name);
        $this->assertSame($event, $activity->event);
        $this->assertSame($subject->getMorphClass(), $activity->subject_type);
        $this->assertSame($subject->getKey(), $activity->subject_id);
        $this->assertSame($causer->getMorphClass(), $activity->causer_type);
        $this->assertSame($causer->getKey(), $activity->causer_id);
        $this->assertSame(
            $this->normalizeJsonObjectKeyOrder($expectedChanges),
            $this->normalizeJsonObjectKeyOrder($activity->attribute_changes->toArray()),
        );
    }

    private function normalizeJsonObjectKeyOrder(array $value): array
    {
        foreach ($value as $key => $nestedValue) {
            if (is_array($nestedValue)) {
                $value[$key] = $this->normalizeJsonObjectKeyOrder($nestedValue);
            }
        }

        // MySQL JSON objects do not preserve insertion order for their keys.
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
