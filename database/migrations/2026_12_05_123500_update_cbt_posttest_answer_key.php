<?php

use App\Enums\CourseQuizKind;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Support\EssentialCbtPosttestItems;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $course = Course::query()->where('slug', 'essential-cbt-sud')->first();
        if ($course === null) {
            return;
        }

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $course->id, 'kind' => CourseQuizKind::Posttest],
            [
                'title' => 'Essential CBT posttest',
                'items' => EssentialCbtPosttestItems::all(),
            ]
        );
    }

    public function down(): void
    {
        // Intentionally left blank: answer-key content is not restored automatically.
    }
};
