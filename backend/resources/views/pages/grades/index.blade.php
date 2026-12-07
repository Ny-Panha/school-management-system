<x-layouts.app title="ពិន្ទុ និងព្រឹត្តិបត្រពិន្ទុ">
    <div class="space-y-5">
        <x-ui.data-table
            :paginator="$grades"
            searchPlaceholder="ស្វែងរក..."
            :hasFilters="request()->filled('class_id') || request()->filled('subject_id') || request()->filled('term_code')"
            emptyTitle="មិនទាន់មានទិន្នន័យពិន្ទុទេ"
        >
            <x-slot:filters>
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់ទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="subject_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">មុខវិជ្ជាទាំងអស់</option>
                    @foreach ($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected((string) request('subject_id') === (string) $subject->id)>{{ $subject->khmer_name ?: $subject->name }}</option>
                    @endforeach
                </select>
                <select name="term_code" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ឆមាសទាំងអស់</option>
                    @foreach (\App\Enums\TermCode::cases() as $t)
                        <option value="{{ $t->value }}" @selected(request('term_code') === $t->value)>{{ $t->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-grade')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បញ្ចូលពិន្ទុ
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">សិស្ស</th>
                    <th class="px-4 py-3">ថ្នាក់</th>
                    <th class="px-4 py-3">មុខវិជ្ជា</th>
                    <th class="px-4 py-3">ឆមាស / ប្រភេទ</th>
                    <th class="px-4 py-3">ពិន្ទុ</th>
                    <th class="px-4 py-3">និទ្ទេស / GPA</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">ព្រឹត្តិបត្រ</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($grades as $grade)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-900">
                            {{ $grade->enrollment?->student?->khmer_name ?: $grade->enrollment?->student?->first_name }}
                        </td>
                        <td class="px-4 py-3">{{ $grade->enrollment?->schoolClass?->name }}</td>
                        <td class="px-4 py-3">{{ $grade->subject?->khmer_name ?: $grade->subject?->name }}</td>
                        <td class="px-4 py-3 text-xs">
                            {{ $grade->term_code->labelKm() }} — {{ $grade->assessment_type->labelKm() }}
                            @if ($grade->assessment_label)
                                ({{ $grade->assessment_label }})
                            @endif
                        </td>
                        <td class="px-4 py-3 font-semibold tabular-nums">{{ $grade->score }} / {{ $grade->max_score }}</td>
                        <td class="px-4 py-3 tabular-nums">
                            <span class="font-bold">{{ $grade->letter_grade }}</span> ({{ $grade->gpa_point }})
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <x-ui.status-badge :label="$grade->is_published ? 'បានផ្សព្វផ្សាយ' : 'ព្រាង'" :tone="$grade->is_published ? 'success' : 'warning'" />
                                @if ($grade->is_locked)
                                    <x-ui.status-badge label="ចាក់សោ" tone="danger" />
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($grade->enrollment?->student)
                                <a
                                    href="{{ route('students.transcript', $grade->enrollment->student) }}"
                                    class="rounded-lg border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100"
                                >
                                    មើលព្រឹត្តិបត្រ
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-ui.data-table>

        <!-- Record Grade Modal -->
        <x-ui.form-modal name="create-grade" title="បញ្ចូល / កែប្រែពិន្ទុសិស្ស" size="lg" :action="route('grades.batch')" submitLabel="រក្សាទុកពិន្ទុ">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">សិស្ស (ការចុះឈ្មោះសកម្ម)</label>
                    <select name="enrollment_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($enrollments as $enr)
                            <option value="{{ $enr->id }}">
                                {{ $enr->student?->khmer_name ?: $enr->student?->first_name }} ({{ $enr->student?->student_code }}) — {{ $enr->schoolClass?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខវិជ្ជា</label>
                    <select name="subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($subjects as $subject)
                            <option value="{{ $subject->id }}">{{ $subject->khmer_name ?: $subject->name }} (ពេញ {{ $subject->max_score }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឆមាស</label>
                    <select name="term_code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\TermCode::cases() as $t)
                            <option value="{{ $t->value }}">{{ $t->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ប្រភេទប្រឡង / វាយតម្លៃ</label>
                    <select name="assessment_type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\AssessmentType::cases() as $at)
                            <option value="{{ $at->value }}">{{ $at->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ស្លាក (ឧ. ខែមករា)</label>
                    <input type="text" name="assessment_label" placeholder="ប្រចាំខែមករា" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពិន្ទុទទួលបាន</label>
                    <input type="number" step="0.01" min="0" name="score" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ទម្ងន់ពិន្ទុ (%)</label>
                    <input type="number" step="0.01" min="1" max="100" name="weight" value="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">មតិយោបល់គ្រូ</label>
                    <input type="text" name="remark" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>
    </div>
</x-layouts.app>
