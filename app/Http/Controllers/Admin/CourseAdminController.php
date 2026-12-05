<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseQuizKind;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseQuiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseAdminController extends Controller
{
    public function index(): View
    {
        $courses = Course::query()
            ->with(['pretest', 'posttest'])
            ->orderBy('title')
            ->get();

        return view('dashboards.admin-courses', compact('courses'));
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
        ]);
    }

    public function updateQuiz(Request $request, Course $course, string $kind): RedirectResponse
    {
        $quizKind = CourseQuizKind::from($kind);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'pass_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/'],
            'items.*.prompt' => ['required', 'string', 'max:2000'],
            'items.*.correct' => ['required', 'string', 'max:16'],
            'items.*.choices' => ['required', 'array', 'min:2'],
            'items.*.choices.*.key' => ['required', 'string', 'max:16', 'regex:/^[a-z0-9_]+$/'],
            'items.*.choices.*.label' => ['required', 'string', 'max:1000'],
        ]);

        $items = $this->normalizeItems($validated['items']);
        $this->assertUniqueIds($items);
        $this->assertCorrectKeysExist($items);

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

        return redirect()
            ->route('admin.courses.quizzes.edit', [$course, $quizKind->value])
            ->with('status', "{$label} saved for {$course->title}.")
            ->with('admin_tab', 'courses');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{id: string, prompt: string, choices: array<int, array{key: string, label: string}>, correct: string}>
     */
    protected function editableItems(array $items): array
    {
        $editable = [];

        foreach ($items as $item) {
            $choices = [];
            foreach (($item['choices'] ?? []) as $key => $label) {
                $choices[] = [
                    'key' => (string) $key,
                    'label' => (string) $label,
                ];
            }

            if ($choices === []) {
                $choices = [
                    ['key' => 'a', 'label' => ''],
                    ['key' => 'b', 'label' => ''],
                ];
            }

            $editable[] = [
                'id' => (string) ($item['id'] ?? ''),
                'prompt' => (string) ($item['prompt'] ?? ''),
                'choices' => $choices,
                'correct' => (string) ($item['correct'] ?? ($choices[0]['key'] ?? 'a')),
            ];
        }

        if ($editable === []) {
            $editable[] = [
                'id' => 'q1',
                'prompt' => '',
                'choices' => [
                    ['key' => 'a', 'label' => ''],
                    ['key' => 'b', 'label' => ''],
                ],
                'correct' => 'a',
            ];
        }

        return $editable;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<int, array{id: string, prompt: string, choices: array<string, string>, correct: string}>
     */
    protected function normalizeItems(array $rawItems): array
    {
        $items = [];

        foreach ($rawItems as $item) {
            $choices = [];
            foreach ($item['choices'] as $choice) {
                $key = strtolower(trim((string) $choice['key']));
                if ($key === '' || isset($choices[$key])) {
                    throw ValidationException::withMessages([
                        'items' => 'Each question needs unique choice keys (for example a, b, c).',
                    ]);
                }
                $choices[$key] = trim((string) $choice['label']);
            }

            $items[] = [
                'id' => strtolower(trim((string) $item['id'])),
                'prompt' => trim((string) $item['prompt']),
                'choices' => $choices,
                'correct' => strtolower(trim((string) $item['correct'])),
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, array{id: string, prompt: string, choices: array<string, string>, correct: string}>  $items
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
     * @param  array<int, array{id: string, prompt: string, choices: array<string, string>, correct: string}>  $items
     */
    protected function assertCorrectKeysExist(array $items): void
    {
        foreach ($items as $index => $item) {
            if (! array_key_exists($item['correct'], $item['choices'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.correct" => 'The correct answer must match one of the choice keys for that question.',
                ]);
            }
        }
    }
}
