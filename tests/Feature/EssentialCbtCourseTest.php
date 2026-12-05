<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EssentialCbtCourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_cbt_course_is_available_to_learners_with_video_url(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();
        $this->assertSame(1, $course->price_cents);
        $this->assertTrue($course->is_active);
        $this->assertStringContainsString('W_CBT.mp4', (string) $course->video_url);
        $this->assertNotNull($course->pretest);
        $this->assertNotNull($course->posttest);

        $learner = User::query()->where('email', 'learner@connectionscounseling.test')->firstOrFail();

        $this->actingAs($learner)->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Essential Cognitive Behavioral Therapy for Substance Use Disorders')
            ->assertSee('$0.01');

        $this->actingAs($learner)->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Pay $0.01');

        $this->actingAs($learner)->post(route('courses.pay', $course))
            ->assertRedirect(route('courses.show', $course));

        $this->actingAs($learner)->get(route('courses.quiz', [$course, 'pretest']))
            ->assertOk()
            ->assertSee('Cognitive Behavioral Therapy for substance use typically focuses on');

        $this->assertGreaterThanOrEqual(13, collect($course->posttest->items)->where('scored', true)->count());

        $this->actingAs($learner)
            ->post(route('courses.quiz.store', [$course, 'pretest']), [
                'q1' => 'A',
                'q2' => 'A',
                'q3' => 'B',
                'q4' => 'A',
            ])
            ->assertRedirect(route('courses.show', $course));

        $this->actingAs($learner)->get(route('courses.video', $course))
            ->assertOk()
            ->assertSee('W_CBT.mp4', false)
            ->assertSee('<video', false);
    }
}