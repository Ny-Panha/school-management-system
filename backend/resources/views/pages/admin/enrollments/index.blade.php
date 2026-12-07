<x-layouts.app title="គ្រប់គ្រងការចុះឈ្មោះចូលថ្នាក់">
    <div x-data="{ edit: { id: '', class_id: '', roll_number: '', status: 'ACTIVE' } }">
        <x-ui.data-table
            :paginator="$enrollments"
            searchPlaceholder="ស្វែងរកតាមលេខរៀង អត្តលេខសិស្ស ឬថ្នាក់..."
            :hasFilters="request()->filled('academic_year_id') || request()->filled('class_id') || request()->filled('status')"
            emptyTitle="មិនទាន់មានការចុះឈ្មោះចូលថ្នាក់ទេ"
        >
            <x-slot:filters>
                <select name="academic_year_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ឆ្នាំសិក្សាទាំងអស់</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected((string) request('academic_year_id') === (string) $year->id)>{{ $year->name }}</option>
                    @endforeach
                </select>
                <select name="class_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ថ្នាក់ទាំងអស់</option>
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}" @selected((string) request('class_id') === (string) $cls->id)>{{ $cls->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">ស្ថានភាពទាំងអស់</option>
                    @foreach (\App\Enums\EnrollmentStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->labelKm() }}</option>
                    @endforeach
                </select>
            </x-slot:filters>

            <x-slot:actions>
                <button type="button" @click="$dispatch('open-modal', 'create-enrollment')" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    + ចុះឈ្មោះសិស្ស
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">សិស្ស</th>
                    <th class="px-4 py-3">ថ្នាក់រៀន</th>
                    <th class="px-4 py-3">ឆ្នាំសិក្សា</th>
                    <th class="px-4 py-3">លេខរៀង</th>
                    <th class="px-4 py-3">ថ្ងៃចុះឈ្មោះ</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($enrollments as $enr)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $enr->student?->khmer_name ?: ($enr->student?->first_name.' '.$enr->student?->last_name) }}</p>
                            <p class="text-xs text-slate-500">{{ $enr->student?->student_code }}</p>
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $enr->schoolClass?->name }} ({{ $enr->schoolClass?->code }})</td>
                        <td class="px-4 py-3">{{ $enr->academicYear?->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $enr->roll_number ?: '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $enr->enrolled_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3">
                            @if ($enr->status)
                                <x-ui.status-badge :label="$enr->status->labelKm()" :tone="$enr->status->tone()" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $enr->id, 'class_id' => $enr->class_id, 'roll_number' => $enr->roll_number ?? '', 'status' => $enr->status?->value ?? 'ACTIVE']); $dispatch('open-modal', 'edit-enrollment')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.enrollments.destroy', $enr)), title: 'លុបការចុះឈ្មោះ', message: 'តើអ្នកប្រាកដថាចង់លុបការចុះឈ្មោះរបស់សិស្សនេះមែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <!-- Create Single Enrollment -->
        <x-ui.form-modal name="create-enrollment" title="ចុះឈ្មោះសិស្សចូលថ្នាក់" :action="route('admin.enrollments.store')" submitLabel="ចុះឈ្មោះ">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">សិស្ស</label>
                <select name="student_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->khmer_name ?: ($student->first_name.' '.$student->last_name) }} ({{ $student->student_code }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ថ្នាក់រៀន</label>
                <select name="class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }} — {{ $cls->academicYear?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">លេខរៀង (optional)</label>
                    <input type="text" name="roll_number" placeholder="01" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចុះឈ្មោះ</label>
                    <input type="date" name="enrolled_at" value="{{ now()->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
        </x-ui.form-modal>

        <!-- Edit Enrollment -->
        <x-ui.form-modal
            name="edit-enrollment"
            title="កែប្រែការចុះឈ្មោះចូលថ្នាក់"
            actionBinding="'{{ url('/admin/enrollments') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ថ្នាក់រៀន</label>
                <select name="class_id" x-model="edit.class_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }} — {{ $cls->academicYear?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">លេខរៀង</label>
                    <input type="text" name="roll_number" x-model="edit.roll_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ស្ថានភាព</label>
                    <select name="status" x-model="edit.status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Enums\EnrollmentStatus::cases() as $st)
                            <option value="{{ $st->value }}">{{ $st->labelKm() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
