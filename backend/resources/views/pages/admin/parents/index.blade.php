<x-layouts.app title="គ្រប់គ្រងអាណាព្យាបាល">
    <div x-data="{ edit: { id: '', username: '', email: '', phone: '', status: 'ACTIVE', first_name: '', last_name: '', khmer_name: '', occupation: '', address: '' } }">
        <x-ui.data-table :paginator="$parents" searchPlaceholder="ស្វែងរកតាមឈ្មោះ លេខទូរស័ព្ទ ឬអ៊ីមែល..." emptyTitle="មិនទាន់មានទិន្នន័យអាណាព្យាបាលទេ">
            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-parent')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + បន្ថែមអាណាព្យាបាល
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">ឈ្មោះអាណាព្យាបាល</th>
                    <th class="px-4 py-3">មុខរបរ</th>
                    <th class="px-4 py-3">លេខទូរស័ព្ទ</th>
                    <th class="px-4 py-3">គណនី / អ៊ីមែល</th>
                    <th class="px-4 py-3">កូនៗដែលបានភ្ជាប់</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($parents as $parent)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $parent->khmer_name ?: ($parent->first_name.' '.$parent->last_name) }}</p>
                            <p class="text-xs text-slate-500">{{ $parent->first_name }} {{ $parent->last_name }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $parent->occupation ?: '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $parent->phone }}</td>
                        <td class="px-4 py-3">
                            <p>{{ $parent->user?->email }}</p>
                            <p class="text-xs text-slate-500">{{ '@'.$parent->user?->username }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @forelse ($parent->studentParents as $link)
                                @if ($link->student)
                                    <span class="mr-1 inline-block rounded-full bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700">
                                        {{ $link->student->khmer_name ?: $link->student->first_name }} ({{ $link->student->student_code }})
                                    </span>
                                @endif
                            @empty
                                <span class="text-xs text-slate-400">មិនទាន់មាន</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3">
                            @if ($parent->user?->status)
                                <x-ui.status-badge :label="$parent->user->status->labelKm()" :tone="$parent->user->status->tone()" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $parent->id, 'username' => $parent->user?->username, 'email' => $parent->user?->email, 'phone' => $parent->phone, 'status' => $parent->user?->status?->value ?? 'ACTIVE', 'first_name' => $parent->first_name, 'last_name' => $parent->last_name, 'khmer_name' => $parent->khmer_name ?? '', 'occupation' => $parent->occupation ?? '', 'address' => $parent->address ?? '']); $dispatch('open-modal', 'edit-parent')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.parents.destroy', $parent)), title: 'លុបអាណាព្យាបាល', message: 'តើអ្នកប្រាកដថាចង់លុបអាណាព្យាបាល ' + @js($parent->khmer_name ?: $parent->first_name) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <x-ui.form-modal name="create-parent" title="បន្ថែមអាណាព្យាបាលថ្មី" size="lg" :action="route('admin.parents.store')" submitLabel="បង្កើតអាណាព្យាបាល">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមខ្លួន</label>
                    <input type="text" name="first_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមត្រកូល</label>
                    <input type="text" name="last_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះជាភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">លេខទូរស័ព្ទ</label>
                    <input type="text" name="phone" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខរបរ</label>
                    <input type="text" name="occupation" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">អាសយដ្ឋាន</label>
                    <input type="text" name="address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.form-modal
            name="edit-parent"
            title="កែប្រែព័ត៌មានអាណាព្យាបាល"
            size="lg"
            actionBinding="'{{ url('/admin/parents') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមខ្លួន</label>
                    <input type="text" name="first_name" x-model="edit.first_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">នាមត្រកូល</label>
                    <input type="text" name="last_name" x-model="edit.last_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះជាភាសាខ្មែរ</label>
                    <input type="text" name="khmer_name" x-model="edit.khmer_name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">លេខទូរស័ព្ទ</label>
                    <input type="text" name="phone" x-model="edit.phone" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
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
                    <label class="mb-1 block text-sm font-medium text-slate-700">មុខរបរ</label>
                    <input type="text" name="occupation" x-model="edit.occupation" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
