<x-layouts.app title="ព្រឹត្តិបត្រពិន្ទុសិស្ស">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs print:hidden">
            <form method="GET" action="{{ route('students.transcript', $student) }}" class="flex flex-wrap items-center gap-2.5">
                <select name="academic_year_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((int) $selectedYearId === (int) $year->id)>{{ $year->name }}</option>
                    @endforeach
                </select>
                <select name="term_code" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">គ្រប់ឆមាស</option>
                    @foreach (\App\Enums\TermCode::cases() as $t)
                        <option value="{{ $t->value }}" @selected($selectedTerm === $t->value)>{{ $t->labelKm() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                    បង្ហាញ
                </button>
            </form>

            <button type="button" onclick="window.print()" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                បោះពុម្ពព្រឹត្តិបត្រ
            </button>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-200 pb-4">
                <h2 class="text-lg font-bold text-slate-900">ព្រឹត្តិបត្រពិន្ទុសិស្ស</h2>
                <div class="mt-2 grid grid-cols-1 gap-2 text-sm text-slate-600 sm:grid-cols-3">
                    <p>ឈ្មោះសិស្ស៖ <strong class="text-slate-900">{{ $student->khmer_name ?: ($student->first_name.' '.$student->last_name) }}</strong></p>
                    <p>អត្តលេខ៖ <strong class="text-slate-900">{{ $student->student_code }}</strong></p>
                    <p>ថ្នាក់រៀន៖ <strong class="text-slate-900">{{ $transcript['class']['name'] ?? '—' }}</strong> ({{ $transcript['academicYearName'] ?? '—' }})</p>
                </div>
            </div>

            @if (empty($transcript['subjects']))
                <p class="py-10 text-center text-sm text-slate-500">មិនទាន់មានពិន្ទុសម្រាប់ឆ្នាំសិក្សានេះទេ</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left">កូដ</th>
                                <th class="px-4 py-3 text-left">មុខវិជ្ជា</th>
                                <th class="px-4 py-3 text-left">ក្រេឌីត</th>
                                <th class="px-4 py-3 text-left">មធ្យមភាគ (%)</th>
                                <th class="px-4 py-3 text-left">និទ្ទេស</th>
                                <th class="px-4 py-3 text-left">GPA</th>
                                <th class="px-4 py-3 text-left">លទ្ធផល</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transcript['subjects'] as $subj)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $subj['code'] }}</td>
                                    <td class="px-4 py-3">{{ $subj['khmerName'] ?: $subj['name'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $subj['credits'] }}</td>
                                    <td class="px-4 py-3 font-semibold tabular-nums">{{ number_format($subj['weightedAverage'], 2) }}%</td>
                                    <td class="px-4 py-3 font-bold">{{ $subj['letterGrade'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ number_format($subj['gpaPoint'], 2) }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-badge :label="$subj['passed'] ? 'ជាប់' : 'ធ្លាក់'" :tone="$subj['passed'] ? 'success' : 'danger'" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-slate-50 p-4 text-sm">
                    <div>
                        <span class="text-slate-600">មធ្យមភាគរួម៖</span>
                        <strong class="ml-1 text-base text-slate-900 tabular-nums">{{ number_format($transcript['overallWeightedAverage'], 2) }}%</strong>
                    </div>
                    <div>
                        <span class="text-slate-600">GPA រួម៖</span>
                        <strong class="ml-1 text-base text-slate-900 tabular-nums">{{ number_format($transcript['gpa'], 2) }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-600">និទ្ទេសរួម៖</span>
                        <strong class="ml-1 text-base text-indigo-700">{{ $transcript['letterGrade'] }} — {{ $transcript['labelKm'] }}</strong>
                    </div>
                    <x-ui.status-badge :label="$transcript['passed'] ? 'ជាប់' : 'ធ្លាក់'" :tone="$transcript['passed'] ? 'success' : 'danger'" size="md" />
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
