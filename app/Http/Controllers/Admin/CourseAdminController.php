<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseQuizKind;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseQuiz;
use App\Services\CourseDefinitionService;
use App\Support\CourseQuizItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseAdminController extends Controller
{
    public function __construct(protected CourseDefinitionService $definitions) {}

    public function index(): View
    {
        $courses = Course::query()
            ->with(['pretest', 'posttest'])
            ->orderBy('title')
            ->get();

        return view('dashboards.admin-courses', compact('courses'));
    }

    public function export(Course $course): StreamedResponse
    {
        $payload = $this->definitions->export($course);
        $filename = $course->slug.'-course.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'course_file' => ['required', 'file', 'mimetypes:application/json,text/plain', 'max:1024'],
        ]);

        $json = file_get_contents($validated['course_file']->getRealPath());
        $payload = json_decode($json ?: '', true);

        if (! is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([
                'course_file' => 'Upload a valid JSON course file.',
            ]);
        }

        $course = $this->definitions->import($payload);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'courses'])
            ->with('status', "Imported course \"{$course->title}\" ({$course->slug}).")
            ->with('admin_tab', 'courses');
    }

    public function editQuiz(Course $course, string $kind): View
    {
        $quizKind = CourseQuizKind::from($kind);
        $quiz = $quizKind === CourseQuizKind::Pretest ? $course->pretest : $course->posttest;

        return view('dashboards.course-quiz-edit', [
            'course' => $course,
            'kind' => $quizKind,
            'quiz' => $quiz,
            'items' => $this->editableItems($quiz?->items ?? []),
            'itemTypes' => CourseQuizItem::TYPES,
        ]);
    }

    public function updateQuiz(Request $request, Course $course, string $kind): RedirectResponse
    {
        $quizKind = CourseQuizKind::from($kind);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'pass_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_]+$/'],
            'items.*.prompt' => ['required', 'string', 'max:2000'],
            'items.*.type' => ['required', Rule::in(CourseQuizItem::TYPES)],
            'items.*.scored' => ['sometimes', 'boolean'],
            'items.*.required' => ['sometimes', 'boolean'],
            'items.*.correct' => ['nullable', 'string', 'max:16'],
            'items.*.choices' => ['nullable', 'array'],
            'items.*.choices.*.key' => ['nullable', 'string', 'max:16', 'regex:/^[a-zA-Z0-9_]*$/'],
            'items.*.choices.*.label' => ['nullable', 'string', 'max:1000'],
        ]);

        $items = $this->normalizeItems($validated['items']);
        $this->assertUniqueIds($items);
        $this->assertScoredAnswerKeys($items);

        $course->update([
            'pass_percent' => (int) $validated['pass_percent'],
        ]);

        CourseQuiz::query()->updateOrCreate(
            ['course_id' => $course->id, 'kind' => $quizKind],
            [
                'title' => $validated['title'],
                'items' => $items,
            ]
        );

        $label = $quizKind === CourseQuizKind::Pretest ? 'Pretest' : 'Posttest';
        $scoredCount = collect($items)->filter(fn (array $item): bool => CourseQuizItem::isScored($item))->count();

        return redirect()
            ->route('admin.courses.quizzes.edit', [$course, $quizKind->value])
            ->with('status', "{$label} saved for {$course->title} ({$scoredCount} scored questions, pass mark {$course->fresh()->pass_percent}%).")
            ->with('admin_tab', 'courses');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function editableItems(array $items): array
    {
        $editable = [];

        foreach ($items as $item) {
            $type = CourseQuizItem::type($item);
            $choices = [];
            foreach (($item['choices'] ?? []) as $key => $label) {
                $choices[] = [
                    'key' => (string) $key,
                    'label' => (string) $label,
                ];
            }

            if ($type === 'choice' && $choices === []) {
                $choices = [
                    ['key' => 'A', 'label' => ''],
                    ['key' => 'B', 'label' => ''],
                ];
            }

            $editable[] = [
                'id' => (string) ($item['id'] ?? ''),
                'prompt' => (string) ($item['prompt'] ?? ''),
                'type' => $type,
                'scored' => CourseQuizItem::isScored($item),
                'required' => CourseQuizItem::isRequired($item),
                'choices' => $choices,
                'correct' => (string) ($item['correct'] ?? ($choices[0]['key'] ?? 'A')),
            ];
        }

        if ($editable === []) {
            $editable[] = [
                'id' => 'q1',
                'prompt' => '',
                'type' => 'choice',
                'scored' => true,
                'required' => true,
                'choices' => [
                    ['key' => 'A', 'label' => ''],
                    ['key' => 'B', 'label' => ''],
                ],
                'correct' => 'A',
            ];
        }

        return $editable;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeItems(array $rawItems): array
    {
        $items = [];

        foreach ($rawItems as $item) {
            $type = CourseQuizItem::type($item);
            $scored = $type === 'choice' && filter_var($item['scored'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $required = filter_var($item['required'] ?? true, FILTER_VALIDATE_BOOLEAN);
            $choices = [];

            if ($type === 'choice') {
                foreach (($item['choices'] ?? []) as $choice) {
                    $key = strtoupper(trim((string) ($choice['key'] ?? '')));
                    $label = trim((string) ($choice['label'] ?? ''));
                    if ($key === '') {
                        continue;
                    }
                    if (isset($choices[$key])) {
                        throw ValidationException::withMessages([
                            'items' => 'Each question needs unique choice keys (for example A, B, C).',
                        ]);
                    }
                    $choices[$key] = $label;
                }

                if (count($choices) < 2) {
                    throw ValidationException::withMessages([
                        'items' => 'Multiple-choice questions need at least two choices.',
                    ]);
                }
            }

            $correct = $scored
                ? strtoupper(trim((string) ($item['correct'] ?? '')))
                : null;

            $items[] = array_filter([
                'id' => strtolower(trim((string) $item['id'])),
                'prompt' => trim((string) $item['prompt']),
                'type' => $type,
                'scored' => $scored,
                'required' => $required,
                'choices' => $type === 'choice' ? $choices : null,
                'correct' => $correct,
            ], fn ($value) => $value !== null);
        }

        return $items;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function assertUniqueIds(array $items): void
    {
        $ids = array_column($items, 'id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'items' => 'Each question needs a unique id (for example q1, q2).',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function assertScoredAnswerKeys(array $items): void
    {
        foreach ($items as $index => $item) {
            if (! CourseQuizItem::isScored($item)) {
                continue;
            }

            $correct = (string) ($item['correct'] ?? '');
            $choices = $item['choices'] ?? [];
            if ($correct === '' || ! array_key_exists($correct, $choices)) {
                throw ValidationException::withMessages([
                    "items.{$index}.correct" => 'Scored questions need an answer-key choice that matches one of the choice keys.',
                ]);
            }
            if (trim((string) $choices[$correct]) === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.correct" => 'The answer-key choice needs choice text filled in.',
                ]);
            }
        }

        $scoredCount = collect($items)->filter(fn (array $item): bool => CourseQuizItem::isScored($item))->count();
        if ($scoredCount === 0) {
            throw ValidationException::withMessages([
                'items' => 'Add at least one scored multiple-choice question with an answer key (needed for Pass Mark).',
            ]);
        }
    }
}
