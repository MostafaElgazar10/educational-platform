<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_grade_subject', function (Blueprint $table) {
            $table->id();

            $table->foreignId('teacher_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('grade_subject_id')
                ->constrained('grade_subject')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['teacher_id', 'grade_subject_id']);
            $table->index('grade_subject_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_grade_subject');
    }
};
