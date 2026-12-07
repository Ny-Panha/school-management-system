<x-layouts.app title="ការប្រគល់កិច្ចការផ្ទះ៖ {{ $assignment->title }}">
    <div class="space-y-6" x-data="{ gradeAction: '', maxScore: @js((float) $assignment->max_score), currentScore: '', currentFeedback: '' }">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 class="text-lg font-bold text-slate-900">{{ $assignment->title }}</h2>
                        <x-ui.status-badge :label="$assignment->status->labelKm()" :tone="$assignment->status->tone()" />
                    </div>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ $assignment->schoolClass?->name }} • {{ $assignment->subject?->khmer_name ?: $assignment->subject?->name }} • ផុតកំណត់៖ {{ $assignment->due_at?->format('Y-m-d H:i') }} • ពិន្ទុពេញ៖ {{ $assignment->max_score }}
                    </p>
                    @if ($assignment->description)
                        <p class="mt-3 text-sm text-slate-700">{{ $assignment->description }}</p>
                    @endif
                </div>
                <a href="{{ route('assignments.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    ← ត្រឡប់ក្រោយ
                </a>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-base font-bold text-slate-900">បញ្ជីការប្រគល់កិច្ចការរបស់សិស្ស ({{ $submissions->count() }})</h3>
            </div>

            @if ($submissions->isEmpty())
                <p class="px-6 py-10 text-center text-sm text-slate-500">មិនទាន់មានសិស្សប្រគល់កិច្ចការនៅឡើយទេ</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">សិស្ស</th>
                                <th class="px-4 py-3 text-left">ចម្លើយ / ឯកសារ</th>
                                <th class="px-4 py-3 text-left">ប្រគល់នៅ</th>
                                <th class="px-4 py-3 text-left">ស្ថានភាព</th>
                                <th class="px-4 py-3 text-left">ពិន្ទុ</th>
                                <th class="px-4 py-3 text-right">ដាក់ពិន្ទុ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($submissions as $sub)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $sub->student?->khmer_name ?: $sub->student?->first_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $sub->student?->student_code }}</p>
                                    </td>
                                    <td class="px-4 py-3 max-w-md">
                                        @if ($sub->note_text)
                                            <p class="text-slate-700">{{ $sub->note_text }}</p>
                                        @endif
                                        @if ($sub->attachment_url)
                                            <a href="{{ $sub->attachment_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-medium text-indigo-600 hover:underline">
                                                មើលឯកសារភ្ជាប់ ↗
                                            </a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 tabular-nums text-xs text-slate-600">
                                        {{ $sub->submitted_at?->format('Y-m-d H:i') ?: '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-badge :label="$sub->status->labelKm()" :tone="$sub->status->tone()" />
                                    </td>
                                    <td class="px-4 py-3 tabular-nums">
                                        @if ($sub->score !== null)
                                            <span class="font-bold text-slate-900">{{ $sub->score }} / {{ $assignment->max_score }}</span>
                                            @if ($sub->feedback)
                                                <p class="text-xs text-slate-500">{{ $sub->feedback }}</p>
                                            @endif
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <button
                                            type="button"
                                            @click="gradeAction = @js(route('submissions.grade', $sub)); currentScore = @js($sub->score ?? ''); currentFeedback = @js($sub->feedback ?? ''); $dispatch('open-modal', 'grade-submission')"
                                            class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
                                        >
                                            ដាក់ពិន្ទុ
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <x-ui.form-modal name="grade-submission" title="ដាក់ពិន្ទុកិច្ចការផ្ទះ" actionBinding="gradeAction" submitLabel="រក្សាទុកពិន្ទុ">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុ (អតិបរមា {{ $assignment->max_score }})</label>
                <input type="number" step="0.01" min="0" :max="maxScore" name="score" x-model="currentScore" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">មតិយោបល់គ្រូ</label>
                <textarea name="feedback" rows="3" x-model="currentFeedback" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            </div>
        </x-ui.form-modal>
    </div>
</x-layouts.app>
