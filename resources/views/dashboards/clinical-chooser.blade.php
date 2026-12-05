<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Clinical Assessment</h2>
            @if ($showHubLink)
                <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500">Back to Choose your work</a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <p class="text-sm text-gray-600">You have more than one clinical Role. Choose the workspace you need.</p>

            <div class="space-y-3">
                @foreach ($destinations as $destination)
                    <a href="{{ route($destination['route']) }}" class="block rounded-lg border border-gray-200 bg-white p-5 shadow-sm hover:border-indigo-300 hover:bg-indigo-50">
                        <h3 class="text-base font-semibold text-gray-900">{{ $destination['label'] }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $destination['description'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
