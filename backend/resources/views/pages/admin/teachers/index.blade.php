<x-layouts.app title="គ្រប់គ្រងគ្រូបង្រៀន">
    <div x-data="{ edit: { id: '', username: '', email: '', phone: '', status: 'ACTIVE', teacher_code: '', first_name: '', last_name: '', khmer_name: '', gender: 'MALE', specialization: '', hire_date: '', address: '' } }">
        <x-ui.data-table :paginator="$teachers" searchPlaceholder="ស្វែងរកតាមអត្តលេខ ឈ្មោះ ឬជំនាញ..." emptyTitle="មិនទាន់មានទិន្នន័យគ្រូបង្រៀនទេ">
            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-teacher')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បន្ថែមគ្រូបង្រៀន
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">អត្តលេខ</th>
                    <th class="px-4 py-3">ឈ្មោះគ្រូ</th>
                    <th class="px-4 py-3">ភេទ</th>
                    <th class="px-4 py-3">ជំនាញ</th>
                    <th class="px-4 py-3">គណនី / អ៊ីមែល</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($teachers as $teacher)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $teacher->teacher_code }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $teacher->khmer_name ?: ($teacher->first_name.' '.$teacher->last_name) }}</p>
                            <p class="text-xs text-slate-500">{{ $teacher->first_name }} {{ $teacher->last_name }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $teacher->gender?->labelKm() }}</td>
                        <td class="px-4 py-3">{{ $teacher->specialization ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <p>{{ $teacher->user?->email }}</p>
                            <p class="text-xs text-slate-500">{{ '@'.$teacher->user?->username }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($teacher->user?->status)
                                <x-ui.status-badge :label="$teacher->user->status->labelKm()" :tone="$teacher->user->status->tone()" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $teacher->id, 'username' => $teacher->user?->username, 'email' => $teacher->user?->email, 'phone' => $teacher->user?->phone ?? '', 'status' => $teacher->user?->status?->value ?? 'ACTIVE', 'teacher_code' => $teacher->teacher_code, 'first_name' => $teacher->first_name, 'last_name' => $teacher->last_name, 'khmer_name' => $teacher->khmer_name ?? '', 'gender' => $teacher->gender?->value ?? 'MALE', 'specialization' => $teacher->specialization ?? '', 'hire_date' => $teacher->hire_date?->format('Y-m-d'), 'address' => $teacher->address ?? '']); $dispatch('open-modal', 'edit-teacher')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.teachers.destroy', $teacher)), title: 'លុបគ្រូបង្រៀន', message: 'តើអ្នកប្រាកដថាចង់លុបគ្រូ ' + @js($teacher->khmer_name ?: $teacher->teacher_code) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <x-ui.form-modal name="create-teacher" title="បន្ថែមគ្រូបង្រៀនថ្មី" size="lg" :action="route('admin.teachers.store')" submitLabel="បង្កើតគ្រូ">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អត្តលេខគ្រូ</label>
                    <input type="text" name="teacher_code" required placeholder="TCH-2026-002" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះជាភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមខ្លួន</label>
                    <input type="text" name="first_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមត្រកូល</label>
                    <input type="text" name="last_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ភេទ</label>
                    <select name="gender" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\GenderType::cases() as $g)
                            <option value="{{ $g->value }}">{{ $g->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខវិជ្ជាជំនាញ</label>
                    <input type="text" name="specialization" placeholder="Mathematics" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <input type="text" name="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អ៊ីមែល</label>
                    <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពាក្យសម្ងាត់</label>
                    <input type="password" name="password" required minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចូលបម្រើការងារ</label>
                    <input type="date" name="hire_date" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.form-modal
            name="edit-teacher"
            title="កែប្រែព័ត៌មានគ្រូបង្រៀន"
            size="lg"
            actionBinding="'{{ url('/admin/teachers') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អត្តលេខគ្រូ</label>
                    <input type="text" name="teacher_code" x-model="edit.teacher_code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះជាភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" x-model="edit.khmer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមខ្លួន</label>
                    <input type="text" name="first_name" x-model="edit.first_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមត្រកូល</label>
                    <input type="text" name="last_name" x-model="edit.last_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ភេទ</label>
                    <select name="gender" x-model="edit.gender" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\GenderType::cases() as $g)
                            <option value="{{ $g->value }}">{{ $g->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខវិជ្ជាជំនាញ</label>
                    <input type="text" name="specialization" x-model="edit.specialization" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <input type="text" name="username" x-model="edit.username" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អ៊ីមែល</label>
                    <input type="email" name="email" x-model="edit.email" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ពាក្យសម្ងាត់ថ្មី (ទុកទទេបើមិនប្តូរ)</label>
                    <input type="password" name="password" minlength="8" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ស្ថានភាពគណនី</label>
                    <select name="status" x-model="edit.status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\UserStatus::cases() as $st)
                            <option value="{{ $st->value }}">{{ $st->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
