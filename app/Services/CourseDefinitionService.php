<?php

namespace App\Services;

use App\Enums\CourseQuizKind;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Support\CourseQuizItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourseDefinitionService
{
    public const FORMAT = 'assessment-portal.course';

    public const VERSION = 1;

    /**
     * @return array<string, mixed>
     */
    public function export(Course $course): array
    {
        $course->loadMissing(['pretest', 'posttest']);

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'course' => [
                'slug' => $course->slug,
                'title' => $course->title,
                'description' => $course->description,
                'price_cents' => (int) $course->price_cents,
                'requires_payment' => (bool) $course->requires_payment,
                'pass_percent' => (int) $course->pass_percent,
                'video_placeholder' => $course->video_placeholder,
                'video_url' => $course->video_url,
                'is_active' => (bool) $course->is_active,
            ],
            'quizzes' => [
                'pretest' => $this->exportQuiz($course->pretest),
                'posttest' => $this->exportQuiz($course->posttest),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function import(array $payload): Course
    {
        $this->assertEnvelope($payload);

        $courseData = $payload['course'];
        $quizzes = $payload['quizzes'] ?? [];

        $pretest = $this->normalizeImportedQuiz($quizzes['pretest'] ?? null, 'pretest');
        $posttest = $this->normalizeImportedQuiz($quizzes['posttest'] ?? null, 'posttest');

        if ($pretest === null && $posttest === null) {
            throw ValidationException::withMessages([
                'course_file' => 'Course JSON must include at least a pretest or posttest under quizzes.',
            ]);
        }

        return DB::transaction(function () use ($courseData, $pretest, $posttest): Course {
            $course = Course::query()->updateOrCreate(
                ['slug' => $courseData['slug']],
                [
                    'title' => $courseData['title'],
                    'description' => $courseData['description'] ?? null,
                    'price_cents' => (int) $courseData['price_cents'],
                    'requires_payment' => (bool) $courseData['requires_payment'],
                    'pass_percent' => (int) $courseData['pass_percent'],
                    'video_placeholder' => $courseData['video_placeholder'] ?? null,
                    'video_url' => $courseData['video_url'] ?? null,
                    'is_active' => (bool) ($courseData['is_active'] ?? true),
                ]
            );

            if ($pretest !== null) {
                CourseQuiz::query()->updateOrCreate(
                    ['course_id' => $course->id, 'kind' => CourseQuizKind::Pretest],
                    $pretest
                );
            }

            if ($posttest !== null) {
                CourseQuiz::query()->updateOrCreate(
                    ['course_id' => $course->id, 'kind' => CourseQuizKind::Posttest],
                    $posttest
                );
            }

            return $course->fresh(['pretest', 'posttest']);
        });
    }

    /**
     * @return array{title: string, items: list<array<string, mixed>>}|null
     */
    protected function exportQuiz(?CourseQuiz $quiz): ?array
    {
        if ($quiz === null) {
            return null;
        }

        return [
            'title' => $quiz->title,
            'items' => array_values($quiz->items ?? []),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function assertEnvelope(array $payload): void
    {
        if (($payload['format'] ?? null) !== self::FORMAT) {
            throw ValidationException::withMessages([
                'course_file' => 'Course JSON format must be "'.self::FORMAT.'".',
            ]);
        }

        $version = (int) ($payload['version'] ?? 0);
        if ($version !== self::VERSION) {
            throw ValidationException::withMessages([
                'course_file' => 'Unsupported course JSON version. Expected '.self::VERSION.'.',
            ]);
        }

        $course = $payload['course'] ?? null;
        if (! is_array($course)) {
            throw ValidationException::withMessages([
                'course_file' => 'Course JSON is missing the course object.',
            ]);
        }

        foreach (['slug', 'title', 'price_cents', 'requires_payment', 'pass_percent'] as $field) {
            if (! array_key_exists($field, $course)) {
                throw ValidationException::withMessages([
                    'course_file' => "Course JSON is missing course.{$field}.",
                ]);
            }
        }

        $slug = (string) $course['slug'];
        if ($slug === '' || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw ValidationException::withMessages([
                'course_file' => 'Course slug must be lowercase letters, numbers, and hyphens.',
            ]);
        }

        $pass = (int) $course['pass_percent'];
        if ($pass < 1 || $pass > 100) {
            throw ValidationException::withMessages([
                'course_file' => 'Course pass_percent must be between 1 and 100.',
            ]);
        }

        if ((int) $course['price_cents'] < 0) {
            throw ValidationException::withMessages([
                'course_file' => 'Course price_cents cannot be negative.',
            ]);
        }
    }

    /**
     * @param  mixed  $quiz
     * @return array{title: string, items: list<array<string, mixed>>}|null
     */
    protected function normalizeImportedQuiz(mixed $quiz, string $kind): ?array
    {
        if ($quiz === null) {
            return null;
        }

        if (! is_array($quiz)) {
            throw ValidationException::withMessages([
                'course_file' => "quizzes.{$kind} must be an object or null.",
            ]);
        }

        $title = trim((string) ($quiz['title'] ?? ''));
        $items = $quiz['items'] ?? null;

        if ($title === '') {
            throw ValidationException::withMessages([
                'course_file' => "quizzes.{$kind}.title is required.",
            ]);
        }

        if (! is_array($items) || $items === []) {
            throw ValidationException::withMessages([
                'course_file' => "quizzes.{$kind}.items must be a non-empty array.",
            ]);
        }

        $normalized = [];
        $ids = [];

        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    'course_file' => "quizzes.{$kind}.items[{$index}] must be an object.",
                ]);
            }

            $normalizedItem = $this->normalizeItem($item, $kind, $index);
            $id = $normalizedItem['id'];
            if (isset($ids[$id])) {
                throw ValidationException::withMessages([
                    'course_file' => "quizzes.{$kind} has duplicate question id \"{$id}\".",
                ]);
            }
            $ids[$id] = true;
            $normalized[] = $normalizedItem;
        }

        $scoredCount = collect($normalized)->filter(fn (array $item): bool => CourseQuizItem::isScored($item))->count();
        if ($scoredCount === 0 && $kind === 'posttest') {
            throw ValidationException::withMessages([
                'course_file' => 'Posttest must include at least one scored multiple-choice question.',
            ]);
        }

        return [
            'title' => $title,
            'items' => $normalized,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function normalizeItem(array $item, string $kind, int $index): array
    {
        $id = strtolower(trim((string) ($item['id'] ?? '')));
        $prompt = trim((string) ($item['prompt'] ?? ''));
        $type = CourseQuizItem::type($item);
        $required = array_key_exists('required', $item)
            ? (bool) $item['required']
            : true;
        $scored = $type === 'choice' && (
            array_key_exists('scored', $item)
                ? (bool) $item['scored']
                : filled($item['correct'] ?? null)
        );

        if ($id === '' || ! preg_match('/^[a-z0-9_]+$/', $id)) {
            throw ValidationException::withMessages([
                'course_file' => "quizzes.{$kind}.items[{$index}].id is invalid.",
            ]);
        }

        if ($prompt === '') {
            throw ValidationException::withMessages([
                'course_file' => "quizzes.{$kind}.items[{$index}].prompt is required.",
            ]);
        }

        $normalized = [
            'id' => $id,
            'prompt' => $prompt,
            'type' => $type,
            'scored' => $scored,
            'required' => $required,
        ];

        if ($type === 'choice') {
            $rawChoices = $item['choices'] ?? null;
            if (! is_array($rawChoices) || count($rawChoices) < 2) {
                throw ValidationException::withMessages([
                    'course_file' => "quizzes.{$kind}.items[{$index}] needs at least two choices.",
                ]);
            }

            $choices = [];
            foreach ($rawChoices as $key => $label) {
                $choiceKey = strtoupper(trim((string) $key));
                if ($choiceKey === '' || ! preg_match('/^[A-Z0-9_]+$/', $choiceKey)) {
                    throw ValidationException::withMessages([
                        'course_file' => "quizzes.{$kind}.items[{$index}] has an invalid choice key.",
                    ]);
                }
                $choices[$choiceKey] = trim((string) $label);
            }

            $normalized['choices'] = $choices;

            if ($scored) {
                $correct = strtoupper(trim((string) ($item['correct'] ?? '')));
                if ($correct === '' || ! array_key_exists($correct, $choices) || trim($choices[$correct]) === '') {
                    throw ValidationException::withMessages([
                        'course_file' => "quizzes.{$kind}.items[{$index}] scored question needs a valid answer key.",
                    ]);
                }
                $normalized['correct'] = $correct;
            }
        }

        return $normalized;
    }
}
