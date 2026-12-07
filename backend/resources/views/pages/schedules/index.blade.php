<x-layouts.app title="កាលវិភាគសិក្សាប្រចាំសប្តាហ៍">
    <div class="space-y-5">
        <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('schedules.index') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់រៀនទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>
                            {{ $cls->name }} ({{ $cls->academicYear?->name }})
                        </option>
                    @endforeach
                </select>
                <select name="teacher_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">គ្រូបង្រៀនទាំងអស់</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                            {{ $teacher->khmer_name ?: $teacher->user?->full_name }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-3.5 py-2 text-sm font-medium text-white hover:bg-slate-700">
                    ត្រងកាលវិភាគ
                </button>
                @if (request()->filled('class_id') || request()->filled('teacher_id'))
                    <a href="{{ route('schedules.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">
                        សម្អាតតម្រង
                    </a>
                @endif
            </form>

            @if ($isAdmin)
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'create-schedule')"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    + បន្ថែមម៉ោងសិក្សា
                </button>
            @endif
        </div>

        <x-ui.timetable-grid :slots="$schedules->getCollection()" :editable="$isAdmin" />

        @if ($isAdmin)
            <x-ui.form-modal name="create-schedule" title="បន្ថែមម៉ោងសិក្សាថ្មី" :action="route('admin.schedules.store')" submitLabel="បង្កើតម៉ោងសិក្សា">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">ថ្នាក់រៀន</label>
                        <select name="class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($classes as $cls)
                                <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>
                                    {{ $cls->name }} ({{ $cls->academicYear?->name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">មុខវិជ្ជា</label>
                        <select name="subject_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">{{ $subject->khmer_name ?: $subject->name }} ({{ $subject->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">គ្រូបង្រៀន</label>
                        <select name="teacher_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->khmer_name ?: $teacher->user?->full_name }} ({{ $teacher->teacher_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃសិក្សា</label>
                        <select name="day_of_week" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ([1 => 'ច័ន្ទ', 2 => 'អង្គារ', 3 => 'ពុធ', 4 => 'ព្រហស្បតិ៍', 5 => 'សុក្រ', 6 => 'សៅរ៍', 7 => 'អាទិត្យ'] as $d => $lbl)
                                <option value="{{ $d }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">ម៉ោងចាប់ផ្តើម</label>
                        <input type="time" name="start_time" value="07:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">ម៉ោងបញ្ចប់</label>
                        <input type="time" name="end_time" value="08:00" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-sm font-medium text-slate-700">បន្ទប់ (optional)</label>
                        <input type="text" name="room" placeholder="B-201" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </x-ui.form-modal>

            <x-ui.confirm-dialog />
        @endif
    </div>
</x-layouts.app>
