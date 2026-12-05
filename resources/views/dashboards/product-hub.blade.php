<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Choose your work</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <p class="text-sm text-gray-600">This account can use more than one part of the Assessment Portal. Pick where you want to work.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                @if ($hasClinical)
                    <a href="{{ route($clinicalRoute) }}" class="block rounded-lg border border-gray-200 bg-white p-6 shadow-sm hover:border-indigo-300 hover:bg-indigo-50">
                        <h3 class="text-lg font-semibold text-gray-900">Clinical Assessment</h3>
                        <p class="mt-2 text-sm text-gray-600">Screenings, surveys, caseload, and admin tools for care.</p>
                    </a>
                @endif

                @if ($hasCourses)
                    <a href="{{ route('courses.index') }}" class="block rounded-lg border border-gray-200 bg-white p-6 shadow-sm hover:border-indigo-300 hover:bg-indigo-50">
                        <h3 class="text-lg font-semibold text-gray-900">Courses</h3>
                        <p class="mt-2 text-sm text-gray-600">Continuing-education webinars, quizzes, and certificates.</p>
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
