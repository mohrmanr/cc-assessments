<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Manage courses</h2>
            <a href="{{ route('admin.dashboard', ['tab' => 'courses']) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500">Admin dashboard</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <p class="text-sm text-gray-600">Edit pretest and posttest questions, choices, correct answers, and the course pass mark. Learners take these quizzes in the course workflow.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Course</th>
                                <th class="px-6 py-3">Pass mark</th>
                                <th class="px-6 py-3">Pretest</th>
                                <th class="px-6 py-3">Posttest</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($courses as $course)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-gray-900">{{ $course->title }}</p>
                                        <p class="text-xs text-gray-500">{{ $course->slug }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700">{{ $course->pass_percent }}%</td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.courses.quizzes.edit', [$course, 'pretest']) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
                                            Edit pretest
                                            <span class="font-normal text-gray-500">({{ count($course->pretest?->items ?? []) }})</span>
                                        </a>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.courses.quizzes.edit', [$course, 'posttest']) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">
                                            Edit posttest
                                            <span class="font-normal text-gray-500">({{ count($course->posttest?->items ?? []) }})</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-6 text-gray-500">No courses yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>