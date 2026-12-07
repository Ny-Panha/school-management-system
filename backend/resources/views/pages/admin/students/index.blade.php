<x-layouts.app title="គ្រប់គ្រងសិស្ស">
    <div x-data="{
        edit: { id: '', username: '', email: '', phone: '', status: 'ACTIVE', student_code: '', first_name: '', last_name: '', khmer_name: '', gender: 'MALE', date_of_birth: '', emergency_phone: '', address: '' },
        linkTarget: { id: '', name: '' }
    }">
        <x-ui.data-table
            :paginator="$students"
            searchPlaceholder="ស្វែងរកតាមអត្តលេខ ឈ្មោះ ឬអ៊ីមែល..."
            :hasFilters="request()->filled('class_id') || request()->filled('gender')"
            emptyTitle="មិនទាន់មានទិន្នន័យសិស្សទេ"
        >
            <x-slot:filters>
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់ទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>
                            {{ $cls->name }} ({{ $cls->academicYear?->name }})
                        </option>
                    @endforeach
                </select>
                <select name="gender" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ភេទទាំងអស់</option>
                    @foreach (\App\Enums\GenderType::cases() as $g)
                        <option value="{{ $g->value }}" @selected(request('gender') === $g->value)>{{ $g->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-student')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បន្ថែមសិស្ស
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">អត្តលេខ</th>
                    <th class="px-4 py-3">ឈ្មោះសិស្ស</th>
                    <th class="px-4 py-3">ភេទ</th>
                    <th class="px-4 py-3">គណនី / អ៊ីមែល</th>
                    <th class="px-4 py-3">អាណាព្យាបាល</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($students as $student)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $student->student_code }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $student->khmer_name ?: ($student->first_name.' '.$student->last_name) }}</p>
                            <p class="text-xs text-slate-500">{{ $student->first_name }} {{ $student->last_name }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $student->gender?->labelKm() }}</td>
                        <td class="px-4 py-3">
                            <p>{{ $student->user?->email }}</p>
                            <p class="text-xs text-slate-500">{{ '@'.$student->user?->username }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @forelse ($student->studentParents as $link)
                                    @if ($link->parentProfile)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-700">
                                            {{ $link->parentProfile->khmer_name ?: $link->parentProfile->first_name }} ({{ $link->relationship?->labelKm() }})
                                            <form method="POST" action="{{ route('admin.students.parents.unlink', [$student, $link->parentProfile]) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-rose-500 hover:text-rose-700" title="ផ្តាច់">×</button>
                                            </form>
                                        </span>
                                    @endif
                                @empty
                                    <span class="text-xs text-slate-400">មិនទាន់ភ្ជាប់</span>
                                @endforelse
                                <button
                                    type="button"
                                    @click="linkTarget = { id: @js($student->id), name: @js($student->khmer_name ?: $student->first_name) }; $dispatch('open-modal', 'link-parent')"
                                    class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100"
                                >
                                    + ភ្ជាប់
                                </button>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            @if ($student->user?->status)
                                <x-ui.status-badge :label="$student->user->status->labelKm()" :tone="$student->user->status->tone()" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $student->id, 'username' => $student->user?->username, 'email' => $student->user?->email, 'phone' => $student->user?->phone ?? '', 'status' => $student->user?->status?->value ?? 'ACTIVE', 'student_code' => $student->student_code, 'first_name' => $student->first_name, 'last_name' => $student->last_name, 'khmer_name' => $student->khmer_name ?? '', 'gender' => $student->gender?->value ?? 'MALE', 'date_of_birth' => $student->date_of_birth?->format('Y-m-d'), 'emergency_phone' => $student->emergency_phone ?? '', 'address' => $student->address ?? '']); $dispatch('open-modal', 'edit-student')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.students.destroy', $student)), title: 'លុបសិស្ស', message: 'តើអ្នកប្រាកដថាចង់លុបសិស្ស ' + @js($student->khmer_name ?: $student->student_code) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <!-- Create Student -->
        <x-ui.form-modal name="create-student" title="បន្ថែមសិស្សថ្មី" size="lg" :action="route('admin.students.store')" submitLabel="បង្កើតសិស្ស">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អត្តលេខសិស្ស</label>
                    <input type="text" name="student_code" required placeholder="STU-2026-002" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះជាភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" placeholder="សុខ សំណាង" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមខ្លួន (First Name)</label>
                    <input type="text" name="first_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមត្រកូល (Last Name)</label>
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃខែឆ្នាំកំណើត</label>
                    <input type="date" name="date_of_birth" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">លេខទូរស័ព្ទ / សង្គ្រោះបន្ទាន់</label>
                    <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">អាសយដ្ឋាន</label>
                    <input type="text" name="address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <!-- Edit Student -->
        <x-ui.form-modal
            name="edit-student"
            title="កែប្រែព័ត៌មានសិស្ស"
            size="lg"
            actionBinding="'{{ url('/admin/students') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">អត្តលេខសិស្ស</label>
                    <input type="text" name="student_code" x-model="edit.student_code" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃខែឆ្នាំកំណើត</label>
                    <input type="date" name="date_of_birth" x-model="edit.date_of_birth" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">អាសយដ្ឋាន</label>
                    <input type="text" name="address" x-model="edit.address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <!-- Link Parent Modal -->
        <x-ui.form-modal
            name="link-parent"
            title="ភ្ជាប់អាណាព្យាបាល"
            actionBinding="'{{ url('/admin/students') }}/' + linkTarget.id + '/parents'"
            submitLabel="ភ្ជាប់ទំនាក់ទំនង"
        >
            <p class="text-sm text-slate-600">សិស្ស៖ <strong x-text="linkTarget.name"></strong></p>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ជ្រើសរើសអាណាព្យាបាល</label>
                <select name="parent_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->khmer_name ?: ($parent->first_name.' '.$parent->last_name) }} — {{ $parent->phone }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ទំនាក់ទំនង</label>
                <select name="relationship" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach (\App\Enums\RelationshipType::cases() as $rel)
                        <option value="{{ $rel->value }}">{{ $rel->labelKm() }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_primary" value="1" class="rounded border-slate-300 text-indigo-600">
                <span>ជាអាណាព្យាបាលចម្បង</span>
            </label>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
