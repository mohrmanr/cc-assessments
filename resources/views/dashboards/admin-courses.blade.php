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

            <div class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                <div>
                    <h3 class="font-semibold text-lg text-gray-900">Import course JSON</h3>
                    <p class="mt-1 text-sm text-gray-600">Create or replace a course by slug. Learner access and submissions are not changed.</p>
                </div>
                <form method="POST" action="{{ route('admin.courses.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="course_file" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Course JSON file</label>
                        <input id="course_file" name="course_file" type="file" accept="application/json,.json" required class="mt-1 block w-full text-sm text-gray-700">
                    </div>
                    <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Import course</button>
                </form>
            </div>

            <div class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <p class="text-sm text-gray-600">Edit pretest and posttest questions, or export JSON for offline content management.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Course</th>
                                <th class="px-6 py-3">Pass mark</th>
                                <th class="px-6 py-3">Pretest</th>
                                <th class="px-6 py-3">Posttest</th>
                                <th class="px-6 py-3">JSON</th>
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
                                    <td class="px-6 py-4">
                                        <a href="{{ route('admin.courses.export', $course) }}" class="font-semibold text-indigo-600 hover:text-indigo-500">Export</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-gray-500">No courses yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>