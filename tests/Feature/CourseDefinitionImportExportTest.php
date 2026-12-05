<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Services\CourseDefinitionService;
use Database\Seeders\CourseSeeder;
use Database\Seeders\EvaluationPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CourseDefinitionImportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_and_reimport_course_json(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();
        $definitions = app(CourseDefinitionService::class);
        $payload = $definitions->export($course);

        $this->actingAs($admin)->get(route('admin.courses.export', $course))
            ->assertOk()
            ->assertHeader('content-disposition');

        $payload['course']['title'] = 'Essential CBT (imported)';
        $payload['course']['pass_percent'] = 80;
        $payload['quizzes']['posttest']['title'] = 'Imported posttest';

        $file = UploadedFile::fake()->createWithContent(
            'essential-cbt-sud-course.json',
            json_encode($payload, JSON_PRETTY_PRINT)
        );

        $this->actingAs($admin)
            ->post(route('admin.courses.import'), ['course_file' => $file])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'courses']));

        $course->refresh();
        $this->assertSame('Essential CBT (imported)', $course->title);
        $this->assertSame(80, $course->pass_percent);
        $this->assertSame('Imported posttest', $course->posttest->title);
        $this->assertGreaterThan(10, count($course->posttest->items));
    }

    public function test_import_rejects_invalid_format(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $admin = User::query()->where('email', 'admin@connectionscounseling.test')->firstOrFail();
        $file = UploadedFile::fake()->createWithContent(
            'bad.json',
            json_encode(['format' => 'wrong', 'version' => 1, 'course' => []])
        );

        $this->actingAs($admin)
            ->from(route('admin.dashboard', ['tab' => 'courses']))
            ->post(route('admin.courses.import'), ['course_file' => $file])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'courses']))
            ->assertSessionHasErrors('course_file');
    }

    public function test_learner_cannot_export_or_import_courses(): void
    {
        Notification::fake();
        $this->seed(EvaluationPortalSeeder::class);
        $this->seed(CourseSeeder::class);

        $learner = User::query()->where('email', 'learner@connectionscounseling.test')->firstOrFail();
        $course = Course::query()->where('slug', 'essential-cbt-sud')->firstOrFail();

        $this->actingAs($learner)->get(route('admin.courses.export', $course))->assertForbidden();
        $this->actingAs($learner)->post(route('admin.courses.import'), [])->assertForbidden();
    }
}