<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $kind->value === 'pretest' ? 'Edit pretest' : 'Edit posttest' }}</h2>
                <p class="text-sm text-gray-500">{{ $course->title }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.dashboard', ['tab' => 'courses']) }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Back to Manage courses</a>
                <button type="submit" form="course-quiz-form" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save changes</button>
            </div>
        </div>
    </x-slot>

    <div class="py-8 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full space-y-4">
        @if (session('status'))
            <div class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-800">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('admin.courses.quizzes.update', [$course, $kind->value]) }}"
            id="course-quiz-form"
            class="space-y-4"
            x-data="{
                items: @js(old('items', $items)),
                nextId() {
                    return 'q' + (this.items.length + 1);
                },
                nextChoiceKey(choices) {
                    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
                    for (const letter of alphabet) {
                        if (!choices.some(c => String(c.key).toUpperCase() === letter)) {
                            return letter;
                        }
                    }
                    return 'X' + (choices.length + 1);
                },
                addItem() {
                    this.items.push({
                        id: this.nextId(),
                        prompt: '',
                        type: 'choice',
                        scored: true,
                        required: true,
                        choices: [
                            { key: 'A', label: '' },
                            { key: 'B', label: '' },
                        ],
                        correct: 'A',
                    });
                },
                onTypeChange(item) {
                    if (item.type !== 'choice') {
                        item.scored = false;
                        item.choices = [];
                        item.correct = '';
                        return;
                    }
                    if (!item.choices || item.choices.length < 2) {
                        item.choices = [
                            { key: 'A', label: '' },
                            { key: 'B', label: '' },
                        ];
                    }
                    if (!item.correct) {
                        item.correct = item.choices[0].key;
                    }
                },
                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },
                addChoice(item) {
                    const key = this.nextChoiceKey(item.choices);
                    item.choices.push({ key, label: '' });
                },
                removeChoice(item, choiceIndex) {
                    if (item.choices.length <= 2) {
                        return;
                    }
                    const removed = item.choices.splice(choiceIndex, 1)[0];
                    if (item.correct === removed.key) {
                        item.correct = item.choices[0].key;
                    }
                }
            }"
        >
            @csrf
            @method('PUT')

            <div class="bg-white shadow-sm rounded-lg p-4 space-y-4">
                <div>
                    <label for="title" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Quiz title</label>
                    <input id="title" name="title" type="text" maxlength="255" required value="{{ old('title', $quiz?->title ?? ($kind->value === 'pretest' ? $course->title.' pretest' : $course->title.' posttest')) }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                </div>
                <div>
                    <label for="pass_percent" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Pass mark (%)</label>
                    <input id="pass_percent" name="pass_percent" type="number" min="1" max="100" required value="{{ old('pass_percent', $course->pass_percent) }}" class="mt-1 block w-40 rounded-md border-gray-300 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Applied only to scored multiple-choice questions. Unscored items (code, email, feedback) are collected but do not affect Pass Mark.</p>
                </div>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Questions and answer key</h3>
                        <p class="mt-1 text-xs text-gray-500">Mark knowledge items as scored and set the correct choice key. Collect contact or feedback with unscored text/email/date/rating questions.</p>
                    </div>
                    <button type="button" class="rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50" @click="addItem()">Add question</button>
                </div>

                <template x-for="(item, index) in items" :key="index">
                    <div class="rounded-lg border border-gray-200 p-4 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <p class="text-sm font-semibold text-gray-900" x-text="'Question ' + (index + 1)"></p>
                            <button type="button" class="text-xs font-semibold text-red-600 hover:text-red-500" @click="removeItem(index)" x-show="items.length > 1">Remove</button>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-[8rem_1fr]">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500" :for="'item-id-' + index">Id</label>
                                <input :id="'item-id-' + index" type="text" required maxlength="64" pattern="[a-zA-Z0-9_]+" class="mt-1 block w-full rounded-md border-gray-300 text-sm" :name="'items[' + index + '][id]'" x-model="item.id">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500" :for="'item-prompt-' + index">Prompt</label>
                                <textarea :id="'item-prompt-' + index" rows="2" required maxlength="2000" class="mt-1 block w-full rounded-md border-gray-300 text-sm" :name="'items[' + index + '][prompt]'" x-model="item.prompt"></textarea>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500" :for="'item-type-' + index">Type</label>
                                <select :id="'item-type-' + index" class="mt-1 block w-full rounded-md border-gray-300 text-sm" :name="'items[' + index + '][type]'" x-model="item.type" @change="onTypeChange(item)">
                                    <option value="choice">Multiple choice</option>
                                    <option value="text">Short text</option>
                                    <option value="email">Email</option>
                                    <option value="date">Date</option>
                                    <option value="textarea">Long text</option>
                                </select>
                            </div>
                            <div class="flex items-end pb-1">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="hidden" :name="'items[' + index + '][required]'" value="0">
                                    <input type="checkbox" value="1" :name="'items[' + index + '][required]'" x-model="item.required" class="rounded border-gray-300">
                                    Required
                                </label>
                            </div>
                            <div class="flex items-end pb-1" x-show="item.type === 'choice'">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="hidden" :name="'items[' + index + '][scored]'" value="0">
                                    <input type="checkbox" value="1" :name="'items[' + index + '][scored]'" x-model="item.scored" class="rounded border-gray-300">
                                    Scored (counts toward pass mark)
                                </label>
                            </div>
                        </div>

                        <div class="space-y-2" x-show="item.type === 'choice'">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Choices</p>
                                <button type="button" class="text-xs font-semibold text-indigo-600 hover:text-indigo-500" @click="addChoice(item)">Add choice</button>
                            </div>
                            <template x-for="(choice, choiceIndex) in item.choices" :key="choiceIndex">
                                <div class="grid gap-2 sm:grid-cols-[5rem_1fr_auto] items-start">
                                    <div>
                                        <input type="text" maxlength="16" pattern="[a-zA-Z0-9_]+" class="mt-1 block w-full rounded-md border-gray-300 text-sm" :name="'items[' + index + '][choices][' + choiceIndex + '][key]'" x-model="choice.key" placeholder="A">
                                    </div>
                                    <div>
                                        <input type="text" maxlength="1000" class="mt-1 block w-full rounded-md border-gray-300 text-sm" :name="'items[' + index + '][choices][' + choiceIndex + '][label]'" x-model="choice.label" placeholder="Answer text">
                                    </div>
                                    <button type="button" class="mt-1 text-xs font-semibold text-red-600 hover:text-red-500" @click="removeChoice(item, choiceIndex)" x-show="item.choices.length > 2">Remove</button>
                                </div>
                            </template>

                            <div x-show="item.scored" class="rounded-md bg-amber-50 border border-amber-100 p-3 space-y-2">
                                <p class="text-xs font-semibold uppercase tracking-wide text-amber-900">Answer key (correct choice)</p>
                                <div class="flex flex-wrap gap-3">
                                    <template x-for="choice in item.choices" :key="'correct-' + index + '-' + choice.key">
                                        <label class="inline-flex items-center gap-2 text-sm text-amber-950">
                                            <input
                                                type="radio"
                                                class="border-amber-300 text-indigo-600"
                                                :name="'items[' + index + '][correct]'"
                                                :value="choice.key"
                                                x-model="item.correct"
                                            >
                                            <span x-text="choice.key"></span>
                                        </label>
                                    </template>
                                </div>
                                <p class="text-xs text-amber-800">
                                    Selected key:
                                    <span class="font-semibold" x-text="item.correct || '(none)'"></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </form>
    </div>
</x-app-layout>
