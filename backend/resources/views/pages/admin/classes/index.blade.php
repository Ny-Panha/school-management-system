<x-layouts.app title="គ្រប់គ្រងថ្នាក់រៀន">
    <div x-data="{ edit: { id: '', academic_year_id: '', homeroom_teacher_id: '', code: '', name: '', grade_level: '', section: '', room: '', capacity: 40 } }">
        <x-ui.data-table
            :paginator="$classes"
            searchPlaceholder="ស្វែងរកតាមកូដ ឈ្មោះថ្នាក់ ឬបន្ទប់..."
            :hasFilters="request()->filled('academic_year_id') || request()->filled('grade_level')"
            emptyTitle="មិនទាន់មានថ្នាក់រៀនទេ"
        >
            <x-slot:filters>
                <select name="academic_year_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ឆ្នាំសិក្សាទាំងអស់</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) request('academic_year_id') === (string) $year->id)>
                            {{ $year->name }} {{ $year->is_current ? '(បច្ចុប្បន្ន)' : '' }}
                        </option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'create-class')"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    + បន្ថែមថ្នាក់រៀន
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">កូដ</th>
                    <th class="px-4 py-3">ឈ្មោះថ្នាក់</th>
                    <th class="px-4 py-3">ឆ្នាំសិក្សា</th>
                    <th class="px-4 py-3">គ្រូបន្ទុកថ្នាក់</th>
                    <th class="px-4 py-3">បន្ទប់</th>
                    <th class="px-4 py-3">សិស្ស / កំណត់</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($classes as $cls)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $cls->code }}</td>
                        <td class="px-4 py-3">{{ $cls->name }}</td>
                        <td class="px-4 py-3">{{ $cls->academicYear?->name }}</td>
                        <td class="px-4 py-3">{{ $cls->homeroomTeacher?->khmer_name ?: $cls->homeroomTeacher?->user?->full_name ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $cls->room ?: '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $cls->active_enrollments_count }} / {{ $cls->capacity }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $cls->id, 'academic_year_id' => $cls->academic_year_id, 'homeroom_teacher_id' => $cls->homeroom_teacher_id ?? '', 'code' => $cls->code, 'name' => $cls->name, 'grade_level' => $cls->grade_level, 'section' => $cls->section ?? '', 'room' => $cls->room ?? '', 'capacity' => $cls->capacity]); $dispatch('open-modal', 'edit-class')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.classes.destroy', $cls)), title: 'លុបថ្នាក់រៀន', message: 'តើអ្នកប្រាកដថាចង់លុបថ្នាក់ ' + @js($cls->name) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100"
                                >
                                    លុប
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-slot:body>
        </x-ui.data-table>

        <!-- Create Class -->
        <x-ui.form-modal name="create-class" title="បន្ថែមថ្នាក់រៀនថ្មី" :action="route('admin.classes.store')" submitLabel="បង្កើតថ្មី">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឆ្នាំសិក្សា</label>
                    <select name="academic_year_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($year->is_current)>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">គ្រូបន្ទុកថ្នាក់ (optional)</label>
                    <select name="homeroom_teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— គ្មាន —</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->khmer_name ?: $teacher->user?->full_name }} ({{ $teacher->teacher_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កូដថ្នាក់</label>
                    <input type="text" name="code" required placeholder="12B" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះថ្នាក់</label>
                    <input type="text" name="name" required placeholder="ថ្នាក់ទី ១២ B" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កម្រិតថ្នាក់</label>
                    <input type="text" name="grade_level" required placeholder="12" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ក្រុម / Section</label>
                    <input type="text" name="section" placeholder="B" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">បន្ទប់</label>
                    <input type="text" name="room" placeholder="B-202" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ចំនួនសិស្សអតិបរមា</label>
                    <input type="number" name="capacity" value="40" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <!-- Edit Class -->
        <x-ui.form-modal
            name="edit-class"
            title="កែប្រែព័ត៌មានថ្នាក់រៀន"
            actionBinding="'{{ url('/admin/classes') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឆ្នាំសិក្សា</label>
                    <select name="academic_year_id" x-model="edit.academic_year_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}">{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">គ្រូបន្ទុកថ្នាក់</label>
                    <select name="homeroom_teacher_id" x-model="edit.homeroom_teacher_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— គ្មាន —</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}">{{ $teacher->khmer_name ?: $teacher->user?->full_name }} ({{ $teacher->teacher_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កូដថ្នាក់</label>
                    <input type="text" name="code" x-model="edit.code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះថ្នាក់</label>
                    <input type="text" name="name" x-model="edit.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">កម្រិតថ្នាក់</label>
                    <input type="text" name="grade_level" x-model="edit.grade_level" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ក្រុម / Section</label>
                    <input type="text" name="section" x-model="edit.section" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">បន្ទប់</label>
                    <input type="text" name="room" x-model="edit.room" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ចំនួនសិស្សអតិបរមា</label>
                    <input type="number" name="capacity" x-model="edit.capacity" min="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
