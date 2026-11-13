<?php

use App\Enums\CourseQuizKind;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'video_url')) {
                $table->string('video_url', 500)->nullable()->after('video_placeholder');
            }
        });

        $now = now();
        $placeholderItems = [
            [
                'id' => 'q1',
                'prompt' => 'Cognitive Behavioral Therapy for substance use typically focuses on:',
                'choices' => [
                    'a' => 'Changing thoughts and behaviors that support substance use',
                    'b' => 'Only prescribing medication',
                    'c' => 'Avoiding all discussion of triggers',
                ],
                'correct' => 'a',
            ],
            [
                'id' => 'q2',
                'prompt' => 'A common CBT skill used with substance-using clients is:',
                'choices' => [
                    'a' => 'Identifying and coping with high-risk situations',
                    'b' => 'Ignoring cravings until they pass on their own',
                    'c' => 'Confronting the client about every slip immediately',
                ],
                'correct' => 'a',
            ],
            [
                'id' => 'q3',
                'prompt' => 'Placeholder item: select the keyed answer to pass.',
                'choices' => [
                    'a' => 'This is not the keyed answer',
                    'b' => 'This is the keyed answer',
                    'c' => 'Also not keyed',
                ],
                'correct' => 'b',
            ],
            [
                'id' => 'q4',
                'prompt' => 'Roleplays in this webinar are intended to help clinicians:',
                'choices' => [
                    'a' => 'Practice easy-to-use CBT methods with substance-using clients',
                    'b' => 'Replace clinical judgment entirely',
                    'c' => 'Avoid talking about substance use',
                ],
                'correct' => 'a',
            ],
        ];

        $coursePayload = [
            'title' => 'Essential Cognitive Behavioral Therapy for Substance Use Disorders',
            'description' => 'Cognitive Behavioral Therapy is one of the most effective and frequently used techniques to facilitate client growth and change. Video roleplays of easy-to-use methods for substance-using clients will assist you to improve your skills. This course has been updated for 2025 with the latest substance use and mental health information.',
            'price_cents' => 1,
            'requires_payment' => 1,
            'pass_percent' => 75,
            'video_placeholder' => 'Essential CBT for Substance Use Disorders webinar',
            'video_url' => 'https://www.connectionscounseling.org/bpti/Webinars/Essential Cognitive Behavioral Therapy for Substance Use Disorders/W_CBT.mp4',
            'is_active' => 1,
            'updated_at' => $now,
        ];

        $existing = DB::table('courses')->where('slug', 'essential-cbt-sud')->first(['id']);
        if ($existing) {
            DB::table('courses')->where('id', $existing->id)->update($coursePayload);
            $courseId = (int) $existing->id;
        } else {
            $courseId = (int) DB::table('courses')->insertGetId($coursePayload + [
                'slug' => 'essential-cbt-sud',
                'created_at' => $now,
            ]);
        }

        foreach ([
            CourseQuizKind::Pretest->value => 'Essential CBT pretest',
            CourseQuizKind::Posttest->value => 'Essential CBT posttest',
        ] as $kind => $title) {
            $quizPayload = [
                'title' => $title,
                'items' => json_encode($placeholderItems),
                'updated_at' => $now,
            ];
            $quiz = DB::table('course_quizzes')
                ->where('course_id', $courseId)
                ->where('kind', $kind)
                ->first(['id']);
            if ($quiz) {
                DB::table('course_quizzes')->where('id', $quiz->id)->update($quizPayload);
            } else {
                DB::table('course_quizzes')->insert($quizPayload + [
                    'course_id' => $courseId,
                    'kind' => $kind,
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $courseId = DB::table('courses')->where('slug', 'essential-cbt-sud')->value('id');
        if ($courseId !== null) {
            DB::table('course_quizzes')->where('course_id', $courseId)->delete();
            DB::table('course_accesses')->where('course_id', $courseId)->delete();
            DB::table('course_purchases')->where('course_id', $courseId)->delete();
            DB::table('course_progress')->where('course_id', $courseId)->delete();
            DB::table('course_quiz_submissions')->where('course_id', $courseId)->delete();
            DB::table('courses')->where('id', $courseId)->delete();
        }

        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'video_url')) {
                $table->dropColumn('video_url');
            }
        });
    }
};