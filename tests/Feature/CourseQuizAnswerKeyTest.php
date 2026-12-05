<?php

namespace Tests\Feature;

use App\Enums\CourseQuizKind;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Models\User;
use App\Services\CourseWorkflow;
use App\Support\EssentialCbtPosttestItems;
use Database\Seeders\CourseSeeder;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CourseQuizAnswerKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_grading_uses_answer_key_and_ignores_unscored_items(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();
        $quiz = $course->posttest;
        $this->assertNotNull($quiz);
        $this->assertSame(EssentialCbtPosttestItems::all()[3]['correct'], $quiz->items[3]['correct']);

        $workflow = app(CourseWorkflow::class);

        $allCorrect = [];
        foreach ($quiz->items as $item) {
            $id = $item['id'];
            if (($item['scored'] ?? false) === true) {
                $allCorrect[$id] = $item['correct'];
            } elseif (($item['type'] ?? '') === 'email') {
                $allCorrect[$id] = 'learner@example.com';
            } elseif (($item['type'] ?? '') === 'date') {
                $allCorrect[$id] = '2026-12-05';
            } elseif (($item['type'] ?? '') === 'choice') {
                $allCorrect[$id] = array_key_first($item['choices']);
            } elseif (($item['type'] ?? '') === 'textarea') {
                $allCorrect[$id] = 'More trauma training';
            } else {
                $allCorrect[$id] = 'ABC123';
            }
        }

        $perfect = $workflow->grade($quiz, $allCorrect, 75);
        $this->assertSame(100.0, $perfect['score']);
        $this->assertTrue($perfect['passed']);
        $this->assertSame(13, $perfect['total']);

        $failing = $allCorrect;
        foreach ($quiz->items as $item) {
            if (($item['scored'] ?? false) === true) {
                $failing[$item['id']] = 'Z';
            }
        }
        $zero = $workflow->grade($quiz, $failing, 75);
        $this->assertSame(0.0, $zero['score']);
        $this->assertFalse($zero['passed']);
    }

    public function test_admin_edit_screen_shows_answer_key_controls(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();

        $q4 = collect($course->posttest->items)->firstWhere('id', 'q4');
        $this->assertSame('C', $q4['correct'] ?? null);

        $this->actingAs($admin)->get(route('admin.courses.quizzes.edit', [$course, 'posttest']))
            ->assertOk()
            ->assertSee('Answer key')
            ->assertSee('Scored (counts toward pass mark)')
            ->assertSee('Unscored items')
            ->assertSee('Selected key:')
            ->assertSee('x-model="item.correct"', false);
    }
}