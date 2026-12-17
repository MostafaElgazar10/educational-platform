
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();

            $table->foreignId('exam_id')
                ->constrained('exams')
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->unsignedInteger('attempt_number')->default(1);

            $table->dateTime('started_at')->nullable();
            $table->dateTime('submitted_at')->nullable();

            $table->decimal('score', 8, 2)->default(0);
            $table->decimal('total_marks', 8, 2)->default(0);

            $table->enum('status', [
                'in_progress',
                'submitted',
                'graded',
            ])->default('in_progress');

            $table->timestamps();

            $table->unique([
                'exam_id',
                'student_id',
                'attempt_number',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_results');
    }
};
