<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EducationSeeder extends Seeder
{
    public function run(): void
    {
        $stages = [
            'المرحلة الابتدائية' => [
                'الصف الأول الابتدائي',
                'الصف الثاني الابتدائي',
                'الصف الثالث الابتدائي',
                'الصف الرابع الابتدائي',
                'الصف الخامس الابتدائي',
                'الصف السادس الابتدائي',
            ],

            'المرحلة الإعدادية' => [
                'الصف الأول الإعدادي',
                'الصف الثاني الإعدادي',
                'الصف الثالث الإعدادي',
            ],

            'المرحلة الثانوية' => [
                'الصف الأول الثانوي',
                'الصف الثاني الثانوي',
                'الصف الثالث الثانوي',
            ],
        ];

        $timestamps = [];

        if (Schema::hasColumn('stages', 'created_at')) {
            $timestamps['created_at'] = now();
        }

        if (Schema::hasColumn('stages', 'updated_at')) {
            $timestamps['updated_at'] = now();
        }

        foreach ($stages as $stageName => $grades) {

            $stageId = DB::table('stages')
                ->where('name', $stageName)
                ->value('id');

            if (!$stageId) {
                $stageId = DB::table('stages')->insertGetId(
                    array_merge([
                        'name' => $stageName,
                    ], $timestamps)
                );
            }

            foreach ($grades as $gradeName) {

                $exists = DB::table('grades')
                    ->where('stage_id', $stageId)
                    ->where('name', $gradeName)
                    ->exists();

                if (!$exists) {
                    $gradeTimestamps = [];

                    if (Schema::hasColumn('grades', 'created_at')) {
                        $gradeTimestamps['created_at'] = now();
                    }

                    if (Schema::hasColumn('grades', 'updated_at')) {
                        $gradeTimestamps['updated_at'] = now();
                    }

                    DB::table('grades')->insert(
                        array_merge([
                            'stage_id' => $stageId,
                            'name' => $gradeName,
                        ], $gradeTimestamps)
                    );
                }
            }
        }
    }
}
