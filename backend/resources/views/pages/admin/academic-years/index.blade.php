<x-layouts.app title="គ្រប់គ្រងឆ្នាំសិក្សា">
    <div x-data="{ edit: { id: '', name: '', start_date: '', end_date: '', is_current: false } }">
        <x-ui.data-table
            :paginator="$academicYears"
            searchPlaceholder="ស្វែងរកឆ្នាំសិក្សា (ឧ. 2026-2027)..."
            emptyTitle="មិនទាន់មានឆ្នាំសិក្សាទេ"
            emptyDescription="សូមបង្កើតឆ្នាំសិក្សាដំបូង ដើម្បីចាប់ផ្តើមរៀបចំថ្នាក់រៀន"
        >
            <x-slot:actions>
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'create-academic-year')"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    + បន្ថែមឆ្នាំសិក្សា
                </button>
            </x-slot:actions>

            <x-slot:head>
                <tr>
                    <th class="px-4 py-3">ឆ្នាំសិក្សា</th>
                    <th class="px-4 py-3">ថ្ងៃចាប់ផ្តើម</th>
                    <th class="px-4 py-3">ថ្ងៃបញ្ចប់</th>
                    <th class="px-4 py-3">ថ្នាក់ / ការចុះឈ្មោះ</th>
                    <th class="px-4 py-3">ស្ថានភាព</th>
                    <th class="px-4 py-3 text-right">សកម្មភាព</th>
                </tr>
            </x-slot:head>

            <x-slot:body>
                @foreach ($academicYears as $year)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $year->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $year->start_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $year->end_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $year->classes_count }} ថ្នាក់ / {{ $year->enrollments_count }} នាក់</td>
                        <td class="px-4 py-3">
                            @if ($year->is_current)
                                <x-ui.status-badge label="បច្ចុប្បន្ន" tone="success" />
                            @else
                                <x-ui.status-badge label="អសកម្ម" tone="neutral" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex items-center gap-2">
                                @if (! $year->is_current)
                                    <form method="POST" action="{{ route('admin.academic-years.set-current', $year) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-100">
                                            កំណត់ជាបច្ចុប្បន្ន
                                        </button>
                                    </form>
                                @endif
                                <button
                                    type="button"
                                    @click="edit = @js(['id' => $year->id, 'name' => $year->name, 'start_date' => $year->start_date?->format('Y-m-d'), 'end_date' => $year->end_date?->format('Y-m-d'), 'is_current' => (bool) $year->is_current]); $dispatch('open-modal', 'edit-academic-year')"
                                    class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    កែប្រែ
                                </button>
                                <button
                                    type="button"
                                    @click="$dispatch('open-confirm', { action: @js(route('admin.academic-years.destroy', $year)), title: 'លុបឆ្នាំសិក្សា', message: 'តើអ្នកប្រាកដថាចង់លុបឆ្នាំសិក្សា ' + @js($year->name) + ' មែនទេ?', confirmLabel: 'បញ្ជាក់ការលុប' })"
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

        <!-- Create Modal -->
        <x-ui.form-modal name="create-academic-year" title="បន្ថែមឆ្នាំសិក្សាថ្មី" :action="route('admin.academic-years.store')" submitLabel="បង្កើតថ្មី">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះឆ្នាំសិក្សា</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="2026-2027" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចាប់ផ្តើម</label>
                    <input type="date" name="start_date" value="{{ old('start_date') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃបញ្ចប់</label>
                    <input type="date" name="end_date" value="{{ old('end_date') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_current" value="1" class="rounded border-slate-300 text-indigo-600">
                <span>កំណត់ជាឆ្នាំសិក្សាបច្ចុប្បន្ន</span>
            </label>
        </x-ui.form-modal>

        <!-- Edit Modal -->
        <x-ui.form-modal
            name="edit-academic-year"
            title="កែប្រែឆ្នាំសិក្សា"
            actionBinding="'{{ url('/admin/academic-years') }}/' + edit.id"
            method="PATCH"
            submitLabel="រក្សាទុកការកែប្រែ"
        >
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">ឈ្មោះឆ្នាំសិក្សា</label>
                <input type="text" name="name" x-model="edit.name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃចាប់ផ្តើម</label>
                    <input type="date" name="start_date" x-model="edit.start_date" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">ថ្ងៃបញ្ចប់</label>
                    <input type="date" name="end_date" x-model="edit.end_date" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="is_current" value="1" x-model="edit.is_current" class="rounded border-slate-300 text-indigo-600">
                <span>កំណត់ជាឆ្នាំសិក្សាបច្ចុប្បន្ន</span>
            </label>
        </x-ui.form-modal>

        <x-ui.confirm-dialog />
    </div>
</x-layouts.app>
