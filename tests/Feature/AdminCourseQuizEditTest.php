<?php

namespace Tests\Feature;

use App\Enums\CourseQuizKind;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminCourseQuizEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_course_posttest_questions(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Essential Cognitive Behavioral Therapy for Substance Use Disorders')
            ->assertSee('Edit posttest');

        $this->actingAs($admin)->get(route('admin.courses.quizzes.edit', [$course, 'posttest']))
            ->assertOk()
            ->assertSee('Edit posttest')
            ->assertSee('Pass mark');

        $payload = [
            'title' => 'Essential CBT posttest (updated)',
            'pass_percent' => 80,
            'items' => [
                [
                    'id' => 'q1',
                    'prompt' => 'Updated CBT focus question?',
                    'type' => 'choice',
                    'scored' => '1',
                    'required' => '1',
                    'correct' => 'B',
                    'choices' => [
                        ['key' => 'A', 'label' => 'Medication only'],
                        ['key' => 'B', 'label' => 'Thoughts and behaviors'],
                        ['key' => 'C', 'label' => 'Ignore triggers'],
                    ],
                ],
                [
                    'id' => 'q2',
                    'prompt' => 'Please enter your email address so we can match your pretest and posttest answers.',
                    'type' => 'email',
                    'scored' => '0',
                    'required' => '1',
                ],
                [
                    'id' => 'q3',
                    'prompt' => 'Second scored question?',
                    'type' => 'choice',
                    'scored' => '1',
                    'required' => '1',
                    'correct' => 'A',
                    'choices' => [
                        ['key' => 'A', 'label' => 'Correct'],
                        ['key' => 'B', 'label' => 'Wrong'],
                    ],
                ],
            ],
        ];

        $this->actingAs($admin)
            ->put(route('admin.courses.quizzes.update', [$course, 'posttest']), $payload)
            ->assertRedirect(route('admin.courses.quizzes.edit', [$course, 'posttest']));

        $course->refresh();
        $this->assertSame(80, $course->pass_percent);

        $quiz = CourseQuiz::query()
            ->where('course_id', $course->id)
            ->where('kind', CourseQuizKind::Posttest)
            ->firstOrFail();

        $this->assertSame('Essential CBT posttest (updated)', $quiz->title);
        $this->assertCount(3, $quiz->items);
        $this->assertSame('Updated CBT focus question?', $quiz->items[0]['prompt']);
        $this->assertSame('B', $quiz->items[0]['correct']);
        $this->assertTrue($quiz->items[0]['scored']);
        $this->assertSame('Thoughts and behaviors', $quiz->items[0]['choices']['B']);
        $this->assertSame('email', $quiz->items[1]['type']);
        $this->assertFalse($quiz->items[1]['scored']);
    }

    public function test_learner_cannot_edit_course_quizzes(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $learner = User::query()->where('email', 'learner@connectionscounseling.test')->firstOrFail();
        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();

        $this->actingAs($learner)->get(route('admin.courses.index'))->assertForbidden();
        $this->actingAs($learner)->get(route('admin.courses.quizzes.edit', [$course, 'posttest']))->assertForbidden();
    }
}