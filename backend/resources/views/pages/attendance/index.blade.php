<x-layouts.app title="វត្តមានសិស្ស">
    <div class="space-y-6">
        <!-- Class & Date Selector -->
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <form method="GET" action="{{ route('attendance.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">ថ្នាក់រៀន</label>
                    <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($classes as $cls)
                            <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>
                                {{ $cls->name }} ({{ $cls->academicYear?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">កាលបរិច្ឆេទ</label>
                    <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">ម៉ោងសិក្សា (optional)</label>
                    <select name="schedule_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">វត្តមានប្រចាំថ្ងៃ (ទាំងមូល)</option>
                        @foreach ($schedules as $sch)
                            <option value="{{ $sch->id }}" @selected((int) $selectedScheduleId === (int) $sch->id)>
                                {{ $sch->subject?->khmer_name ?: $sch->subject?->name }} ({{ substr((string) $sch->start_time, 0, 5) }}–{{ substr((string) $sch->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">
                    បង្ហាញបញ្ជីឈ្មោះ
                </button>
            </form>
        </div>

        <!-- Batch Roll-Call Sheet -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-base font-bold text-slate-900">ស្រង់វត្តមានប្រចាំថ្ងៃទី {{ $selectedDate }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">សិស្សដែលមានស្ថានភាព «អវត្តមាន» ឬ «មកយឺត» នឹងផ្ញើសារជូនដំណឹងទៅអាណាព្យាបាលដោយស្វ័យប្រវត្តិ</p>
            </div>

            @if ($roster->isEmpty())
                <div class="px-6 py-10 text-center text-sm text-slate-500">
                    មិនទាន់មានសិស្សចុះឈ្មោះសកម្មក្នុងថ្នាក់នេះទេ
                </div>
            @else
                <form method="POST" action="{{ route('attendance.batch') }}">
                    @csrf
                    <input type="hidden" name="class_id" value="{{ $selectedClassId }}">
                    <input type="hidden" name="schedule_id" value="{{ $selectedScheduleId }}">
                    <input type="hidden" name="attendance_date" value="{{ $selectedDate }}">

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 text-left">លេខរៀង</th>
                                    <th class="px-4 py-3 text-left">សិស្ស</th>
                                    <th class="px-4 py-3 text-left">ស្ថានភាពវត្តមាន</th>
                                    <th class="px-4 py-3 text-left">កំណត់ចំណាំ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($roster as $idx => $row)
                                    @php
                                        $student = $row['student'];
                                        $currentStatus = $row['status'] ?? 'PRESENT';
                                    @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 tabular-nums">{{ $row['rollNumber'] ?: ($idx + 1) }}</td>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-900">{{ $student?->khmer_name ?: ($student?->first_name.' '.$student?->last_name) }}</p>
                                            <p class="text-xs text-slate-500">{{ $student?->student_code }}</p>
                                            <input type="hidden" name="records[{{ $idx }}][enrollment_id]" value="{{ $row['enrollmentId'] }}">
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-wrap gap-2">
                                                @foreach (\App\Enums\AttendanceStatus::cases() as $st)
                                                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-50">
                                                        <input type="radio" name="records[{{ $idx }}][status]" value="{{ $st->value }}" @checked($currentStatus === $st->value) class="text-indigo-600">
                                                        <span>{{ $st->labelKm() }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input
                                                type="text"
                                                name="records[{{ $idx }}][note]"
                                                value="{{ $row['note'] }}"
                                                placeholder="កំណត់ចំណាំ..."
                                                class="w-full min-w-[160px] rounded-lg border border-slate-300 px-2.5 py-1 text-xs"
                                            >
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex justify-end border-t border-slate-200 px-5 py-4">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            រក្សាទុកវត្តមាន
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <!-- Attendance History -->
        <div>
            <h2 class="mb-3 text-base font-bold text-slate-900">ប្រវត្តិវត្តមានថ្មីៗ</h2>
            <x-ui.data-table :paginator="$history" searchPlaceholder="ស្វែងរក..." emptyTitle="មិនទាន់មានកំណត់ត្រាវត្តមានទេ">
                <x-slot:head>
                    <tr>
                        <th class="px-4 py-3">កាលបរិច្ឆេទ</th>
                        <th class="px-4 py-3">សិស្ស</th>
                        <th class="px-4 py-3">ថ្នាក់</th>
                        <th class="px-4 py-3">ស្ថានភាព</th>
                        <th class="px-4 py-3">កំណត់ចំណាំ</th>
                        <th class="px-4 py-3">អ្នកស្រង់</th>
                    </tr>
                </x-slot:head>
                <x-slot:body>
                    @foreach ($history as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 tabular-nums">{{ $item->attendance_date?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">
                                {{ $item->enrollment?->student?->khmer_name ?: $item->enrollment?->student?->first_name }}
                            </td>
                            <td class="px-4 py-3">{{ $item->enrollment?->schoolClass?->name }}</td>
                            <td class="px-4 py-3">
                                <x-ui.status-badge :label="$item->status->labelKm()" :tone="$item->status->tone()" />
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->note ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-500">{{ $item->marker?->full_name }}</td>
                        </tr>
                    @endforeach
                </x-slot:body>
            </x-ui.data-table>
        </div>
    </div>
</x-layouts.app>
